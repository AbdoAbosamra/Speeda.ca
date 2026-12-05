<?php

namespace App\Domain\SEO\Builders;

use App\Domain\SEO\DTOs\SeoData;
use App\Models\Post;
use Illuminate\Support\Str;

class BlogPostSeoBuilder extends BaseSeoBuilder
{
    public function build(?object $model = null): SeoData
    {
        /** @var Post|null $post */
        $post = $model instanceof Post ? $model : null;

        if (!$post) {
            return new SeoData(title: config('app.name'));
        }

        // Built from the route and the page language, never the visitor's URL:
        // this result is cached per post and locale, so tracking parameters
        // (utm_*, fbclid) can never reach the canonical. Each translated
        // language is canonical to itself; an untranslated one shows the
        // default text, so it points at the default-language URL.
        $locales = $post->translatedLocales();
        $default = config('app.fallback_locale');
        $current = in_array(app()->getLocale(), $locales, true) ? app()->getLocale() : $default;

        $hreflangs = [];
        foreach ($locales as $locale) {
            $hreflangs[$locale] = $post->localeUrl($locale);
        }
        $hreflangs['x-default'] = $post->localeUrl($default);

        $description = $post->localized_seo_description
            ?: Str::limit(strip_tags($post->localized_excerpt ?: $post->localized_content), 160);

        // Some saved SEO titles already end with the site name.
        $title = $post->localized_seo_title;
        if (! Str::endsWith(trim($title), config('app.name'))) {
            $title .= ' | ' . config('app.name');
        }

        return new SeoData(
            title: $title,
            description: $description,
            keywords: $post->localized_seo_keywords,
            ogImage: $post->image_url,
            ogType: 'article',
            canonical: $post->canonical_url ?: $post->localeUrl($current),
            hreflangs: $hreflangs,
            robots: $post->isIndexable() ? ($post->meta_robots ?: 'index, follow') : 'noindex, nofollow'
        );
    }
}
