export interface CrossHostNavigationClick {
    href: string;
    currentUrl: string;
    mainDomain: string;
    linkTarget: string;
    hasDownload: boolean;
    button: number;
    altKey: boolean;
    ctrlKey: boolean;
    metaKey: boolean;
    shiftKey: boolean;
    defaultPrevented: boolean;
}

function normalizeHostname(hostname: string): string {
    try {
        const url = new URL(hostname.includes('://') ? hostname : `http://${hostname}`);

        return url.hostname.toLowerCase().replace(/\.$/, '');
    } catch {
        return '';
    }
}

function isWithinDomain(hostname: string, domain: string): boolean {
    return hostname === domain || hostname.endsWith(`.${domain}`);
}

export function isCrossHostNavigation(click: CrossHostNavigationClick): boolean {
    if (
        click.defaultPrevented ||
        click.button !== 0 ||
        click.altKey ||
        click.ctrlKey ||
        click.metaKey ||
        click.shiftKey ||
        click.hasDownload ||
        (click.linkTarget !== '' && click.linkTarget.toLowerCase() !== '_self')
    ) {
        return false;
    }

    const mainDomain = normalizeHostname(click.mainDomain);

    if (!mainDomain) {
        return false;
    }

    try {
        const currentUrl = new URL(click.currentUrl);
        const destinationUrl = new URL(click.href, currentUrl);

        if (!['http:', 'https:'].includes(destinationUrl.protocol) || currentUrl.hostname === destinationUrl.hostname) {
            return false;
        }

        const currentHostname = normalizeHostname(currentUrl.hostname);
        const destinationHostname = normalizeHostname(destinationUrl.hostname);

        return isWithinDomain(currentHostname, mainDomain) && isWithinDomain(destinationHostname, mainDomain);
    } catch {
        return false;
    }
}
