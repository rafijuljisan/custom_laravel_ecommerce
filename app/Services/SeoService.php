<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class SeoService
{
    public static function forPage(
        string $title = null,
        string $description = null,
        string $ogImage = null,
        string $ogType = 'website',
        string $url = null,
        bool $noindex = false,
        string $keywords = null,
    ): array {
        $siteName    = Setting::get('store_name', config('app.name'));
        $defaultDesc = Setting::get('seo_default_description', '');
        $defaultImg  = Setting::get('seo_default_og_image', asset('images/og-default.jpg'));

        return [
            'title'       => $title ? "{$title} — {$siteName}" : $siteName,
            'description' => $description ?: $defaultDesc,
            'keywords'    => $keywords ?: '',
            'og_image'    => $ogImage ?: $defaultImg,
            'og_type'     => $ogType,
            // Explicitly strip query strings (sort/page/filters) so paginated and
            // filtered views of the same listing always canonicalize to the clean URL.
            // Do NOT change this to fullUrl() — that would reintroduce duplicate content.
            'og_url'      => $url ?: url()->current(),
            'site_name'   => $siteName,
            'noindex'     => $noindex,
        ];
    }

    public static function forProduct(\App\Models\Product $product): array
    {
        return self::forPage(
            title:       $product->meta_title ?: $product->name,
            description: $product->meta_description ?: $product->short_description,
            ogImage:     $product->og_image ?: $product->primary_image_url,
            ogType:      'product',
            url:         route('product.detail', $product->slug), // ← fixed
            keywords:    $product->meta_keywords ?: null,
        );
    }

    public static function forCategory(\App\Models\Category $category): array
    {
        return self::forPage(
            title:       $category->meta_title ?: $category->name,
            description: $category->meta_description ?: $category->description,
            ogImage:     $category->og_image,
            ogType:      'website',
            url:         route('category', $category->slug), // ← fixed
            keywords:    $category->meta_keywords ?: null,
        );
    }
    public static function schemaOrganization(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => Setting::get('store_name', config('app.name')),
            'url'      => url('/'),
            'logo'     => Setting::get('store_logo') ? url(Storage::url(Setting::get('store_logo'))) : null,
            'contactPoint' => [
                '@type'             => 'ContactPoint',
                'telephone'         => Setting::get('store_phone', ''),
                'contactType'       => 'customer service',
                'availableLanguage' => 'Bengali, English',
            ],
            'address' => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => Setting::get('store_address', ''),
                'addressCountry'  => 'BD',
            ],
            'email' => Setting::get('store_email', ''),
        ];
    }

    public static function schemaWebSite(): array
    {
        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            'name'            => Setting::get('store_name', config('app.name')),
            'url'             => url('/'),
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => url('/shop') . '?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    public static function schemaProduct(\App\Models\Product $product): array
    {
        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $product->name,
            'description' => $product->short_description,
            'url'         => route('product.detail', $product->slug),
            'sku'         => (string) $product->id,
            'brand'       => [
                '@type' => 'Brand',
                'name'  => Setting::get('store_name', config('app.name')),
            ],
            'offers' => [
                '@type'         => 'Offer',
                'price'         => number_format($product->effective_price, 2, '.', ''),
                'priceCurrency' => 'BDT',
                'availability'  => $product->isInStock()
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'url'           => route('product.detail', $product->slug),
            ],
        ];

        // Add image if available
        if ($product->primary_image_url) {
            $schema['image'] = $product->primary_image_url;
        }

        // Add aggregate rating if reviews exist
        if ($product->review_count > 0) {
            $schema['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => $product->average_rating,
                'reviewCount' => $product->review_count,
                'bestRating'  => 5,
                'worstRating' => 1,
            ];
        }

        return $schema;
    }

    public static function schemaBreadcrumb(array $items): array
    {
        $listItems = [];
        foreach ($items as $position => $item) {
            $listItems[] = [
                '@type'    => 'ListItem',
                'position' => $position + 1,
                'name'     => $item['name'],
                'item'     => $item['url'],
            ];
        }

        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }
}
