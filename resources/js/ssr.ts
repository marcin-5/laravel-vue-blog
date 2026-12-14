import type { Page } from '@inertiajs/core';
import { createInertiaApp } from '@inertiajs/vue3';
import { renderToString } from '@vue/server-renderer';
import type { IncomingMessage, ServerResponse } from 'http';
import { createServer as createHttpServer } from 'http';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { App, DefineComponent } from 'vue';
import { createSSRApp, h, Suspense } from 'vue';
import { createI18n } from 'vue-i18n';
import AppFontScope from './components/shared/AppFontScope.vue';
import type { AppPageProps, Translations } from './types';

// Constants for default values to avoid magic strings and duplication
const DEFAULT_LOCALE = 'en';
const SSR_PORT = Number(process.env.PORT || 13714);
type SsrPageProps = AppPageProps<{ locale?: string; translations?: Translations }>;

function getErrorDetails(error: unknown): unknown {
    return error instanceof Error ? error.stack || error.message : error;
}

const HTTP_STATUS = {
    OK: 200,
    BAD_REQUEST: 400,
    NOT_FOUND: 404,
    METHOD_NOT_ALLOWED: 405,
    INTERNAL_SERVER_ERROR: 500,
} as const;

const ROUTES = {
    HEALTH: '/health',
    SHUTDOWN: '/shutdown',
    RENDER: '/render',
} as const;

/**
 * Sets up global process error handlers for better SSR error visibility.
 */
function setupProcessErrorHandling(): void {
    process.on('unhandledRejection', (reason: unknown) => {
        console.error('SSR unhandledRejection:', getErrorDetails(reason));
    });
    process.on('uncaughtException', (error: Error) => {
        console.error('SSR uncaughtException:', getErrorDetails(error));
    });
}

/**
 * Configures Vue-specific error and warning handlers for the app instance.
 */
function configureVueErrorHandlers(app: App): void {
    app.config.errorHandler = (err, _instance, info) => {
        console.error('SSR Vue errorHandler:', info, getErrorDetails(err));
        throw err;
    };
    app.config.warnHandler = (msg, _instance, trace) => {
        console.warn('SSR Vue warnHandler:', msg, trace);
    };
}

/**
 * Creates a minimal, SSR-safe i18n instance.
 */
function createSsrI18nInstance(pageProps: SsrPageProps) {
    const initialLocale = pageProps.locale || DEFAULT_LOCALE;
    const provided = pageProps.translations;
    const locale = provided?.locale || initialLocale;
    const messages = provided?.messages
        ? { [locale]: provided.messages }
        : {};

    return createI18n({
        legacy: false,
        locale,
        fallbackLocale: DEFAULT_LOCALE,
        messages: messages as never,
    });
}


// ── HTTP helpers ────────────────────────────────────────────────────────────

/**
 * Sends a JSON response with the given status code and payload.
 */
function sendJson(response: ServerResponse, statusCode: number, data: unknown): void {
    response.writeHead(statusCode);
    response.end(JSON.stringify(data));
}

/**
 * Reads the full body of an incoming HTTP request as a string.
 */
function readRequestBody(req: IncomingMessage): Promise<string> {
    return new Promise((resolve, reject) => {
        let data = '';
        req.on('data', (chunk) => (data += chunk));
        req.on('end', () => resolve(data));
        req.on('error', (err) => reject(err));
    });
}

// ── Route handlers ──────────────────────────────────────────────────────────

function handleHealth(response: ServerResponse): void {
    sendJson(response, HTTP_STATUS.OK, { status: 'OK', timestamp: Date.now() });
}

function handleShutdown(response: ServerResponse): void {
    sendJson(response, HTTP_STATUS.OK, { status: 'SHUTTING_DOWN' });
    setTimeout(() => process.exit(0), 10);
}

async function handleRender(request: IncomingMessage, response: ServerResponse, renderPage: (page: Page) => Promise<unknown>): Promise<void> {
    if (request.method !== 'POST') {
        sendJson(response, HTTP_STATUS.METHOD_NOT_ALLOWED, { error: 'METHOD_NOT_ALLOWED' });
        return;
    }

    let body = '';
    try {
        body = await readRequestBody(request);
    } catch (e) {
        console.error('SSR read body failed:', e);
    }

    if (!body) {
        sendJson(response, HTTP_STATUS.BAD_REQUEST, { error: 'EMPTY_BODY' });
        return;
    }

    let page: Page;
    try {
        page = JSON.parse(body) as Page;
    } catch (e) {
        console.error('SSR JSON parse failed:', e);
        sendJson(response, HTTP_STATUS.BAD_REQUEST, { error: 'INVALID_JSON' });
        return;
    }

    try {
        const result = await renderPage(page);
        sendJson(response, HTTP_STATUS.OK, result);
    } catch (error) {
        console.error(`SSR render failed for ${page.url}:`, getErrorDetails(error));
        sendJson(response, HTTP_STATUS.INTERNAL_SERVER_ERROR, {
            error: 'RENDER_FAILED',
            message: error instanceof Error ? error.message : undefined,
        });
    }
}

function handleNotFound(response: ServerResponse): void {
    sendJson(response, HTTP_STATUS.NOT_FOUND, { status: 'NOT_FOUND', timestamp: Date.now() });
}

// ── Server bootstrap ────────────────────────────────────────────────────────

function startSafeSsrServer(renderPage: (page: Page) => Promise<unknown>, port: number = SSR_PORT): void {
    console.log(`Starting SSR server on port ${port}...`);

    const server = createHttpServer(async (request, response) => {
        response.setHeader('Content-Type', 'application/json');
        response.setHeader('Server', 'Inertia.js SSR (safe)');

        try {
            const url = request.url || '/';

            switch (url) {
                case ROUTES.HEALTH:
                    handleHealth(response);
                    break;
                case ROUTES.SHUTDOWN:
                    handleShutdown(response);
                    break;
                case ROUTES.RENDER:
                    await handleRender(request, response, renderPage);
                    break;
                default:
                    handleNotFound(response);
            }
        } catch (e) {
            console.error('SSR request handler error:', e);
            try {
                sendJson(response, HTTP_STATUS.INTERNAL_SERVER_ERROR, { error: 'INTERNAL_ERROR' });
            } catch {
                // ignore – response may already be sent
            }
        }
    });

    server.listen(port, () => console.log('Inertia SSR server started.'));
}

// ── Entry point ─────────────────────────────────────────────────────────────

setupProcessErrorHandling();

/**
 * The main render function required by Inertia v3's Vite plugin.
 * This function is used by Vite in development mode to handle SSR.
 */
export default function render(page: Page) {
    return createInertiaApp({
        page,
        render: renderToString,
        resolve: (name: string) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
        setup({ App, props, plugin }) {
            const app = createSSRApp({
                render: () =>
                    h(Suspense, null, {
                        default: () => h(AppFontScope, null, { default: () => h(App, props) }),
                    }),
            });
            const pageProps = page.props as unknown as SsrPageProps;

            configureVueErrorHandlers(app);

            const i18n = createSsrI18nInstance(pageProps);
            app.use(plugin).use(i18n);

            return app;
        },
    });
}

/**
 * Standalone SSR server start.
 * In production (standalone), we need to explicitly start the HTTP server.
 * In development, Vite handles this automatically via the exported render function.
 */
const isProduction = process.env.NODE_ENV === 'production';

if (isProduction) {
    startSafeSsrServer(render);
}
