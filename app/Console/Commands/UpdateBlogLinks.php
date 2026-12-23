<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\ServiceProvider;
use App\Support\ListingUrl;
use Illuminate\Console\Command;

/**
 * Points links inside blog posts at the current /services and /pro links
 * instead of old ones that redirect, and drops the utm_source=chatgpt.com
 * that pasted text left on our own links (it hides the real traffic source).
 * Shows the plan only, unless --apply.
 */
class UpdateBlogLinks extends Command
{
    private const COLUMNS = ['content', 'content_en', 'content_ar', 'content_fr'];

    protected $signature = 'blog:update-links {--apply : Save the changes}';

    protected $description = 'Replace old and tagged Speeda links inside blog posts';

    public function handle(): int
    {
        $links = 0;
        $posts = 0;

        foreach (Post::orderBy('id')->get() as $post) {
            $changes = [];
            foreach (self::COLUMNS as $column) {
                $html = $post->getAttributes()[$column] ?? null;
                if (! is_string($html)) {
                    continue;
                }

                $updated = preg_replace_callback('/(\shref=)(["\'])(.*?)\2/i', function (array $m) use (&$changes) {
                    $old = html_entity_decode($m[3], ENT_QUOTES | ENT_HTML5);
                    $new = $this->currentUrl($old);
                    if ($new === $old) {
                        return $m[0];
                    }
                    $changes[] = [$old, $new];

                    return $m[1].$m[2].e($new).$m[2];
                }, $html);

                if ($updated === null) {
                    $this->error("Post {$post->id} ({$column}) could not be read; left as it is.");
                } elseif ($updated !== $html) {
                    $post->setAttribute($column, $updated);
                }
            }

            if ($changes === []) {
                continue;
            }

            $posts++;
            $links += count($changes);
            $this->info("Post {$post->id}: {$post->slug} (".count($changes).' links)');
            foreach (array_unique($changes, SORT_REGULAR) as [$old, $new]) {
                $this->line("  {$old}\n    -> {$new}");
            }

            if ($this->option('apply')) {
                // The article itself did not change, so its "last updated" date stays.
                $post->timestamps = false;
                $post->saveQuietly();
            }
        }

        $this->info($this->option('apply')
            ? "Updated {$links} links in {$posts} posts."
            : "{$links} links in {$posts} posts would change. Run again with --apply to save.");

        return self::SUCCESS;
    }

    private function currentUrl(string $url): string
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $ownHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if ($parts === false || ! in_array($host, [$ownHost, "www.{$ownHost}"], true)) {
            return $url;
        }

        parse_str($parts['query'] ?? '', $query);
        if (($query['utm_source'] ?? null) === 'chatgpt.com') {
            unset($query['utm_source']);
        }

        $path = '/'.trim($parts['path'] ?? '', '/');
        $target = null;
        if (preg_match('#^/service-providers/(\d+)$#', $path, $m) && $provider = ServiceProvider::find($m[1])) {
            $target = route('service-providers.show', $provider);
        } elseif (preg_match('#^/(?:services|categories)/([A-Za-z0-9-]+)(/[A-Za-z0-9-]+)?$#', $path, $m) && $slug = ListingUrl::categorySlug(strtolower($m[1]))) {
            $target = route('service-providers.index', ['category' => $slug]).strtolower($m[2] ?? '');
        } elseif ($path === '/service-providers') {
            if (is_string($query['category'] ?? null)) {
                $query['category'] = ListingUrl::categorySlug($query['category']) ?? $query['category'];
            }
            $target = ListingUrl::fromQuery($query);
            $query = [];
        }

        $target ??= strtok($url, '?#');
        if ($query !== []) {
            $target .= '?'.http_build_query($query);
        }

        return $target.(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
