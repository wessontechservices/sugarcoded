<?php
/**
 * Talks to the Shopify Storefront GraphQL API. Read-only.
 */
if (!defined('ABSPATH')) {
    exit;
}

const SCS_PRODUCT_FIELDS = '
    title
    handle
    onlineStoreUrl
    availableForSale
    featuredImage { url(transform: {maxWidth: 800}) altText width height }
    priceRange {
        minVariantPrice { amount currencyCode }
        maxVariantPrice { amount currencyCode }
    }
    compareAtPriceRange { minVariantPrice { amount currencyCode } }
';

const SCS_QUERY_PRODUCTS = 'query ScsProducts($first: Int!) {
    products(first: $first, sortKey: CREATED_AT, reverse: true) { nodes {' . SCS_PRODUCT_FIELDS . '} }
}';

const SCS_QUERY_COLLECTION_PRODUCTS = 'query ScsCollectionProducts($handle: String!, $first: Int!) {
    collection(handle: $handle) { products(first: $first) { nodes {' . SCS_PRODUCT_FIELDS . '} } }
}';

const SCS_QUERY_COLLECTIONS = 'query ScsCollections($first: Int!) {
    collections(first: $first) { nodes { title handle onlineStoreUrl image { url(transform: {maxWidth: 800}) altText } } }
}';

/**
 * Bare host from whatever was saved ("https://x.myshopify.com/" becomes "x.myshopify.com").
 */
function scs_shop_domain(): string
{
    $raw = strtolower(trim((string) get_option('scs_shop_domain', '')));
    $raw = preg_replace('#^https?://#', '', $raw);
    $host = explode('/', (string) $raw)[0];
    return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host) ? $host : '';
}

/** Why the most recent request failed; empty string after a success. */
function scs_last_error(?string $set = null): string
{
    static $error = '';
    if ($set !== null) {
        $error = substr(trim(strip_tags($set)), 0, 200);
    }
    return $error;
}

/**
 * @return array|null Decoded "data", or null on any transport, HTTP or GraphQL error.
 */
function scs_storefront_query(string $query, array $variables): ?array
{
    scs_last_error('');
    $domain = scs_shop_domain();
    if ($domain === '') {
        scs_last_error('No store domain is set');
        return null;
    }

    $headers = ['Content-Type' => 'application/json'];
    $token = trim((string) get_option('scs_storefront_token', ''));
    if ($token !== '') {
        $headers['X-Shopify-Storefront-Access-Token'] = $token;
    }

    $response = wp_remote_post(
        'https://' . $domain . '/api/' . SCS_API_VERSION . '/graphql.json',
        [
            'timeout' => 5,
            // A locked store redirects to its password page; report that instead of following it.
            'redirection' => 0,
            'headers' => $headers,
            'body' => wp_json_encode(['query' => $query, 'variables' => (object) $variables]),
        ]
    );
    if (is_wp_error($response)) {
        scs_last_error('Could not connect: ' . $response->get_error_message());
        return null;
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code !== 200) {
        $location = (string) wp_remote_retrieve_header($response, 'location');
        $path = $location !== '' ? (string) parse_url($location, PHP_URL_PATH) : '';
        scs_last_error('HTTP ' . $code . ($path !== '' ? ' to ' . $path : ''));
        return null;
    }

    $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
    if (is_array($decoded) && !empty($decoded['errors'])) {
        $first = is_array($decoded['errors']) ? ($decoded['errors'][0]['message'] ?? '') : '';
        scs_last_error('Shopify error: ' . (is_string($first) && $first !== '' ? $first : 'unknown'));
        return null;
    }
    if (!is_array($decoded) || !isset($decoded['data']) || !is_array($decoded['data'])) {
        scs_last_error('Unreadable response from Shopify');
        return null;
    }
    return $decoded['data'];
}
