<?php
/**
 * Turns Storefront API responses into plain arrays the renderer can trust.
 */
if (!defined('ABSPATH')) {
    exit;
}

function scs_format_money(string $amount, string $currency): string
{
    if (!is_numeric($amount)) {
        return '';
    }
    $formatted = number_format((float) $amount, 2, '.', ',');
    return $currency === 'USD' ? '$' . $formatted : $formatted . ' ' . $currency;
}

/**
 * The live store URL, or (preview mode only) one built from the handle.
 * Shopify returns no live URL while the store is password-protected or the item is unpublished.
 */
function scs_resolve_url(array $node, string $path, ?string $fallback_domain): ?string
{
    $url = $node['onlineStoreUrl'] ?? null;
    if (is_string($url) && $url !== '') {
        return $url;
    }
    $handle = $node['handle'] ?? null;
    if ($fallback_domain && is_string($handle) && preg_match('/^[a-z0-9][a-z0-9_-]*$/i', $handle)) {
        return 'https://' . $fallback_domain . '/' . $path . '/' . $handle;
    }
    return null;
}

/** How many items Shopify sent back, before any are filtered out. */
function scs_count_nodes(array $response): int
{
    $nodes = $response['products']['nodes']
        ?? $response['collection']['products']['nodes']
        ?? $response['collections']['nodes']
        ?? [];
    return is_array($nodes) ? count($nodes) : 0;
}

/**
 * @return array<int, array{title:string,url:string,image:?string,image_alt:string,image_w:?int,image_h:?int,price:string,compare_at:?string,from:bool,available:bool}>
 */
function scs_normalise_products(array $response, ?string $fallback_domain = null): array
{
    $nodes = $response['products']['nodes']
        ?? $response['collection']['products']['nodes']
        ?? [];
    if (!is_array($nodes)) {
        return [];
    }

    $out = [];
    foreach ($nodes as $node) {
        if (!is_array($node)) {
            continue;
        }
        $title = $node['title'] ?? null;
        $url = scs_resolve_url($node, 'products', $fallback_domain);
        $min = $node['priceRange']['minVariantPrice'] ?? null;
        // No live URL means the product is not reachable on the store: never link to it.
        if (!is_string($title) || !is_string($url) || $url === '' || !is_array($min)) {
            continue;
        }
        $currency = (string) ($min['currencyCode'] ?? 'USD');
        $min_amount = (string) ($min['amount'] ?? '');
        $price = scs_format_money($min_amount, $currency);
        if ($price === '') {
            continue;
        }
        $max_amount = (string) ($node['priceRange']['maxVariantPrice']['amount'] ?? $min_amount);
        $compare_amount = (string) ($node['compareAtPriceRange']['minVariantPrice']['amount'] ?? '');
        $compare_at = null;
        if (is_numeric($compare_amount) && (float) $compare_amount > (float) $min_amount) {
            $compare_at = scs_format_money($compare_amount, $currency);
        }
        $image = $node['featuredImage'] ?? null;
        $image_url = is_array($image) && !empty($image['url']) ? (string) $image['url'] : null;

        $out[] = [
            'title' => $title,
            'url' => $url,
            'image' => $image_url,
            'image_alt' => is_array($image) && !empty($image['altText']) ? (string) $image['altText'] : $title,
            'image_w' => $image_url !== null && !empty($image['width']) ? (int) $image['width'] : null,
            'image_h' => $image_url !== null && !empty($image['height']) ? (int) $image['height'] : null,
            'price' => $price,
            'compare_at' => $compare_at,
            'from' => is_numeric($max_amount) && (float) $max_amount > (float) $min_amount,
            'available' => !empty($node['availableForSale']),
        ];
    }
    return $out;
}

/**
 * @return array<int, array{title:string,url:string,image:?string}>
 */
function scs_normalise_collections(array $response, ?string $fallback_domain = null): array
{
    $nodes = $response['collections']['nodes'] ?? [];
    if (!is_array($nodes)) {
        return [];
    }

    $out = [];
    foreach ($nodes as $node) {
        if (!is_array($node)) {
            continue;
        }
        $title = $node['title'] ?? null;
        $url = scs_resolve_url($node, 'collections', $fallback_domain);
        if (!is_string($title) || !is_string($url) || $url === '') {
            continue;
        }
        $out[] = [
            'title' => $title,
            'url' => $url,
            'image' => !empty($node['image']['url']) ? (string) $node['image']['url'] : null,
        ];
    }
    return $out;
}
