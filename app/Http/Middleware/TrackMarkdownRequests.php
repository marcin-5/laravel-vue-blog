<?php

namespace App\Http\Middleware;

use App\Models\Blog;
use App\Models\MarkdownView;
use App\Models\Post;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackMarkdownRequests
{
    /**
     * @throws Throwable
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $contentType = $response->headers->get('Content-Type', '');

        if (str_contains($contentType, 'text/markdown')) {
            $this->logMarkdownRequest($request);
        }

        return $response;
    }

    /**
     * @throws Throwable
     */
    protected function logMarkdownRequest(Request $request): void
    {
        /** @var Route|null $route */
        $route = $request->route();

        if (!$route) {
            return;
        }

        $name = $route->getName();
        $viewable = null;

        if ($name === 'blog.public.landing') {
            /** @var Blog|null $blog */
            $blog = $route->parameter('blog');
            if ($blog instanceof Blog) {
                $viewable = $blog;
            }
        }

        if ($name === 'blog.public.post') {
            /** @var Blog|null $blog */
            $blog = $route->parameter('blog');
            $postSlug = $route->parameter('postSlug');

            if ($blog instanceof Blog && is_string($postSlug)) {
                $post = $blog->posts()->where('slug', $postSlug)->first();
                if ($post instanceof Post) {
                    $viewable = $post;
                }
            }
        }

        if ($viewable) {
            $occurredAt = now();

            DB::transaction(static function () use ($occurredAt, $request, $viewable): void {
                $eventInserted = DB::table('markdown_view_events')->insertOrIgnore([
                    'viewable_type' => $viewable->getMorphClass(),
                    'viewable_id' => $viewable->getKey(),
                    'idempotency_key' => (string) Str::uuid(),
                    'created_at' => $occurredAt,
                    'updated_at' => $occurredAt,
                ]);

                if ($eventInserted === 0) {
                    return;
                }

                $view = MarkdownView::firstOrNew([
                    'viewable_type' => $viewable->getMorphClass(),
                    'viewable_id' => $viewable->getKey(),
                    'ip_address' => $request->ip(),
                ]);

                $view->hits = $view->exists ? $view->hits + 1 : 1;
                $view->user_agent = substr((string) $request->header('User-Agent', ''), 0, 255);
                $view->last_seen_at = $occurredAt;
                $view->updated_at = $occurredAt;

                if (!$view->exists) {
                    $view->created_at = $occurredAt;
                }

                $view->save();
            });
        }
    }
}
