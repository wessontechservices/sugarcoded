<?php
/**
 * Cached access to products and collections.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Empty or failed results are retried after this many seconds instead of the full lifetime. */
const SCS_EMPTY_TTL = 60;

function scs_clamp_limit(int $limit): int
{
    return max(1, min(50, $limit));
}

/** The shop domain when preview links are switched on, otherwise null. */
function scs_preview_domain(): ?string
{
    return get_option('scs_preview_links', '') ? (scs_shop_domain() ?: null) : null;
}

/** Remembered for the settings page, so an empty grid can be explained. */
function scs_record_status(string $kind, ?array $data, int $shown): void
{
    update_option('scs_last_status', [
        'time' => time(),
        'ok' => $data !== null,
        'kind' => $kind,
        'received' => $data === null ? 0 : scs_count_nodes($data),
        'shown' => $shown,
        'error' => $data === null ? scs_last_error() : '',
    ], false);
}

function scs_cache_key(string $kind, string $handle, int $limit): string
{
    $version = (int) get_option('scs_cache_version', 1);
    return 'scs_' . md5(implode('|', [$version, scs_shop_domain(), SCS_API_VERSION, (string) scs_preview_domain(), $kind, $handle, $limit]));
}

/**
 * @param callable():array $fetch
 */
function scs_cached(string $key, callable $fetch): array
{
    $cached = get_transient($key);
    if (is_array($cached) && isset($cached['items']) && is_array($cached['items'])) {
        return $cached['items'];
    }
    $items = $fetch();
    set_transient($key, ['items' => $items], $items ? SCS_CACHE_TTL : SCS_EMPTY_TTL);
    return $items;
}

function scs_get_products(?string $collection_handle, int $limit): array
{
    $limit = scs_clamp_limit($limit);
    $handle = trim((string) $collection_handle);

    return scs_cached(scs_cache_key('products', $handle, $limit), function () use ($handle, $limit) {
        $data = $handle === ''
            ? scs_storefront_query(SCS_QUERY_PRODUCTS, ['first' => $limit])
            : scs_storefront_query(SCS_QUERY_COLLECTION_PRODUCTS, ['handle' => $handle, 'first' => $limit]);
        $items = $data === null ? [] : scs_normalise_products($data, scs_preview_domain());
        scs_record_status('products', $data, count($items));
        return $items;
    });
}

function scs_get_collections(int $limit): array
{
    $limit = scs_clamp_limit($limit);

    return scs_cached(scs_cache_key('collections', '', $limit), function () use ($limit) {
        $data = scs_storefront_query(SCS_QUERY_COLLECTIONS, ['first' => $limit]);
        $items = $data === null ? [] : scs_normalise_collections($data, scs_preview_domain());
        scs_record_status('collections', $data, count($items));
        return $items;
    });
}

/** Old entries are simply never read again and expire on their own. */
function scs_flush_cache(): void
{
    update_option('scs_cache_version', (int) get_option('scs_cache_version', 1) + 1);
}
