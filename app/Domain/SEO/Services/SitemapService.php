<?php

namespace App\Domain\SEO\Services;

use App\Models\Category;
use App\Models\CategorySeoSetting;
use App\Models\CommunityRequest;
use App\Models\Location;
use App\Support\ListingUrl;
use App\Support\MergedCategoryFilters;
use App\Models\Offer;
use App\Models\Post;
use App\Models\ServiceProvider;
use Illuminate\Support\Facades\URL as UrlFacade;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapService
{
    /**
     * Generate the XML sitemap and write it to public/sitemap.xml.
     *
     * URLs are derived from Laravel's route() helper, which reads its base from
     * the URL generator's root URL. In CLI (Artisan) context there is no HTTP
     * request, so the generator falls back to config('app.url'). We explicitly
     * force the root URL here to guarantee production-correct output regardless
     * of the environment the command runs in.
     *
     * @param  string|null  $baseUrl  Override the base URL (e.g. 'https://speeda.ca').
     *                                Falls back to config('app.url').
     * @return int  The number of <url> entries written.
     */
    public function generate(?string $baseUrl = null): int
    {
        // -----------------------------------------------------------------
        // Force the URL generator to use the production domain so that every
        // call to route() inside this method produces https://speeda.ca/...
        // instead of http://localhost/...
        // -----------------------------------------------------------------
        $originalGenerator = UrlFacade::getFacadeRoot();
        UrlFacade::swap(clone $originalGenerator);
        $rootUrl = rtrim($baseUrl ?? config('app.url'), '/');
        UrlFacade::forceRootUrl($rootUrl);

        // Always generate HTTPS URLs for production sitemaps.
        if (str_starts_with($rootUrl, 'https://')) {
            UrlFacade::forceScheme('https');
        }

        try {
            $sitemap = Sitemap::create();
            $locales = array_keys(config('app.supported_locales', ['en' => [], 'ar' => [], 'fr' => []]));
            $urlCount = 0;

            // 1. Homepage (Canonical)
            $sitemap->add($this->createCanonicalEntry(route('home'), 1.0, Url::CHANGE_FREQUENCY_DAILY, $locales));
            $urlCount++;

            // 2. Core Public Static Pages (Canonical 200 OK)
            $staticRoutes = [
                ['name' => 'categories', 'priority' => 0.9, 'freq' => Url::CHANGE_FREQUENCY_WEEKLY],
                ['name' => 'service-providers.index', 'priority' => 0.9, 'freq' => Url::CHANGE_FREQUENCY_DAILY],
                ['name' => 'blogs.index', 'priority' => 0.8, 'freq' => Url::CHANGE_FREQUENCY_DAILY],
                ['name' => 'offers.index', 'priority' => 0.8, 'freq' => Url::CHANGE_FREQUENCY_DAILY],
                ['name' => 'requests.index', 'priority' => 0.8, 'freq' => Url::CHANGE_FREQUENCY_DAILY],
                ['name' => 'about-us', 'priority' => 0.7, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY],
                ['name' => 'help-center', 'priority' => 0.6, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY],
                ['name' => 'legal-affairs', 'priority' => 0.5, 'freq' => Url::CHANGE_FREQUENCY_MONTHLY],
                ['name' => 'privacy-policy', 'priority' => 0.4, 'freq' => Url::CHANGE_FREQUENCY_YEARLY],
                ['name' => 'terms-of-service', 'priority' => 0.4, 'freq' => Url::CHANGE_FREQUENCY_YEARLY],
            ];

            foreach ($staticRoutes as $routeInfo) {
                if (\Illuminate\Support\Facades\Route::has($routeInfo['name'])) {
                    $sitemap->add($this->createCanonicalEntry(
                        route($routeInfo['name']),
                        $routeInfo['priority'],
                        $routeInfo['freq'],
                        $locales
                    ));
                    $urlCount++;
                }
            }

            // 3. Active categories with providers (prevents soft 404 / thin
            // content), each followed by its city pages that are pages of
            // their own and have providers (see CityPages). Members of a
            // merged group are listed once, as the group's page. Every language
            // has its own entry, with the URL its canonical names.
            $cityPages = app(CityPages::class);
            $mergedListed = [];
            Category::where('is_active', true)
                ->where(function ($query) {
                    $query->whereHas('serviceProviders', fn ($q) => $q->publiclyVisible())
                          ->orWhereHas('children.serviceProviders', fn ($q) => $q->publiclyVisible())
                          ->orWhereHas('children.children.serviceProviders', fn ($q) => $q->publiclyVisible());
                })
                ->chunk(100, function ($categories) use ($sitemap, $cityPages, &$urlCount, &$mergedListed) {
                    foreach ($categories as $category) {
                        $url = ListingUrl::fromQuery(['category' => $category->slug]);
                        if (isset($mergedListed[$url])) {
                            continue;
                        }
                        $mergedListed[$url] = true;

                        $slug = ListingUrl::categorySlug($category->slug);
                        $page = MergedCategoryFilters::isMergedKey($slug) ? $slug : $category;
                        $own = $cityPages->own($page);
                        $cityPages->rememberQualified($page, $own);

                        $urls = [CategorySeoSetting::ALL_CITIES => $url];
                        foreach (array_keys(array_filter($own)) as $cityKey) {
                            $urls[$cityKey] = ListingUrl::fromQuery(['category' => $slug, 'location' => $cityKey]);
                        }
                        // A page without a date lists no provider: it is noindex.
                        $dates = $cityPages->lastModified($page);
                        foreach (array_intersect_key($urls, $dates) as $key => $listUrl) {
                            $languageLinks = ListingUrl::languageLinks($listUrl);
                            foreach (array_unique($languageLinks) as $languageUrl) {
                                $sitemap->add($this->createEntry(
                                    $languageUrl,
                                    0.8,
                                    Url::CHANGE_FREQUENCY_WEEKLY,
                                    $languageLinks,
                                    $dates[$key]
                                ));
                                $urlCount++;
                            }
                        }
                    }
                });

            // 4. Publicly Visible Service Providers (Active owner & active listing)
            ServiceProvider::publiclyVisible()
                ->with(['user'])
                ->chunk(100, function ($providers) use ($sitemap, $locales, &$urlCount) {
                    foreach ($providers as $provider) {
                        $sitemap->add($this->createCanonicalEntry(
                            route('service-providers.show', $provider),
                            0.7,
                            Url::CHANGE_FREQUENCY_WEEKLY,
                            $locales,
                            $provider->updated_at
                        ));
                        $urlCount++;
                    }
                });

            // 5. Published Blog Posts
            Post::query()->published()->chunk(100, function ($posts) use ($sitemap, $locales, &$urlCount) {
                foreach ($posts as $post) {
                    // A sitemap lists only pages that ask to be indexed under their own URL.
                    if (! $post->isIndexable()
                        || str_contains(strtolower((string) $post->meta_robots), 'noindex')
                        || (filled($post->canonical_url) && rtrim($post->canonical_url, '/') !== rtrim(route('blogs.show', $post), '/'))) {
                        continue;
                    }

                    // One entry per translated language, each listing all of them
                    // with the same URLs the page's canonical and hreflang use.
                    $postLocales = $post->translatedLocales();
                    foreach ($postLocales as $locale) {
                        $tag = Url::create($post->localeUrl($locale))
                            ->setPriority(0.7)
                            ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                            ->setLastModificationDate($post->updated_at);
                        foreach ($postLocales as $altLocale) {
                            $tag->addAlternate($post->localeUrl($altLocale), $altLocale);
                        }
                        $tag->addAlternate($post->localeUrl(config('app.fallback_locale')), 'x-default');
                        $sitemap->add($tag);
                        $urlCount++;
                    }
                }
            });

            // 6. Live Local Offers (drafts, scheduled and ended offers are left out)
            Offer::live()->chunk(100, function ($offers) use ($sitemap, $locales, &$urlCount) {
                foreach ($offers as $offer) {
                    $sitemap->add($this->createCanonicalEntry(
                        route('offers.show', $offer->slug),
                        0.7,
                        Url::CHANGE_FREQUENCY_DAILY,
                        $locales,
                        $offer->updated_at
                    ));
                    $urlCount++;
                }
            });

            // 7. Community requests worth a Google result. One URL each, no
            // alternates: a request exists only in the language it was written in.
            CommunityRequest::indexable()->withMax('publicReplies', 'updated_at')->chunk(100, function ($requests) use ($sitemap, &$urlCount) {
                foreach ($requests as $request) {
                    $sitemap->add(Url::create(route('requests.show', $request))
                        ->setPriority(0.6)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setLastModificationDate(\Illuminate\Support\Carbon::parse($request->public_replies_max_updated_at)));
                    $urlCount++;
                }
            });

            $sitemap->writeToFile(public_path('sitemap.xml'));

            return $urlCount;
        } finally {
            // Restore the original URL generator state
            UrlFacade::swap($originalGenerator);
        }
    }

    /**
     * Build a single canonical <url> tag with hreflang alternates for every supported locale.
     */
    protected function createCanonicalEntry(
        string $canonicalUrl,
        float $priority,
        string $changeFrequency,
        array $locales,
        ?\DateTimeInterface $lastModified = null
    ): Url {
        $separator = str_contains($canonicalUrl, '?') ? '&' : '?';

        $alternates = [];
        foreach ($locales as $altLocale) {
            $alternates[$altLocale] = $canonicalUrl . $separator . 'lang=' . $altLocale;
        }

        // x-default points to the canonical base URL
        return $this->createEntry($canonicalUrl, $priority, $changeFrequency, $alternates + ['x-default' => $canonicalUrl], $lastModified);
    }

    /** @param  array<string, string>  $alternates  hreflang => URL */
    private function createEntry(
        string $canonicalUrl,
        float $priority,
        string $changeFrequency,
        array $alternates,
        ?\DateTimeInterface $lastModified = null
    ): Url {
        $tag = Url::create($canonicalUrl)
            ->setPriority($priority)
            ->setChangeFrequency($changeFrequency);

        if ($lastModified) {
            $tag->setLastModificationDate($lastModified);
        }

        foreach ($alternates as $altLocale => $altUrl) {
            $tag->addAlternate($altUrl, $altLocale);
        }

        return $tag;
    }
}
