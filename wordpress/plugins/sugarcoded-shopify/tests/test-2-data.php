<?php
function scs_test_reset(array $body = null): void {
    $GLOBALS['scs_options'] = ['scs_shop_domain' => 'x.myshopify.com'];
    $GLOBALS['scs_transients'] = []; $GLOBALS['scs_transient_ttl'] = []; $GLOBALS['scs_http_calls'] = [];
    $GLOBALS['scs_http'] = $body === null ? new WP_Error() : ['code' => 200, 'body' => json_encode(['data' => $body])];
}
t('data: second identical call makes no second request', function () {
    scs_test_reset(fixture('products'));
    $a = scs_get_products(null, 8); $b = scs_get_products(null, 8);
    same(3, count($a)); same($a, $b); same(1, count($GLOBALS['scs_http_calls']));
    same([600], array_values($GLOBALS['scs_transient_ttl']));
});
t('data: failure returns [] and is held for 60 seconds at most', function () {
    scs_test_reset(null);
    same([], scs_get_products(null, 8));
    ok(max($GLOBALS['scs_transient_ttl']) <= 60, 'failure must not be cached for the full lifetime');
    same([], scs_get_products(null, 8)); same(1, count($GLOBALS['scs_http_calls']), 'no hammering while Shopify is down');
});
t('data: different handle or limit use different cache entries', function () {
    scs_test_reset(fixture('products'));
    scs_get_products(null, 8); scs_get_products(null, 4); scs_get_products('tops', 8);
    same(3, count($GLOBALS['scs_http_calls'])); same(3, count($GLOBALS['scs_transients']));
});
t('data: collection handle is sent as a variable', function () {
    scs_test_reset(['collection' => fixture('products')]);
    same(3, count(scs_get_products('new-arrivals', 8)));
    $sent = json_decode($GLOBALS['scs_http_calls'][0][1]['body'], true);
    same('new-arrivals', $sent['variables']['handle']); same(8, $sent['variables']['first']);
});
t('data: unknown collection gives []', function () {
    scs_test_reset(['collection' => null]);
    same([], scs_get_products('nope', 8));
});
t('data: limit is clamped to 1..50', function () {
    scs_test_reset(fixture('products'));
    scs_get_products(null, 0); scs_get_products(null, 999);
    same(1, json_decode($GLOBALS['scs_http_calls'][0][1]['body'], true)['variables']['first']);
    same(50, json_decode($GLOBALS['scs_http_calls'][1][1]['body'], true)['variables']['first']);
});
t('data: collections are cached too', function () {
    scs_test_reset(fixture('collections'));
    same(2, count(scs_get_collections(6))); scs_get_collections(6);
    same(1, count($GLOBALS['scs_http_calls']));
});
t('data: flush forces a fresh request', function () {
    scs_test_reset(fixture('products'));
    scs_get_products(null, 8); scs_flush_cache(); scs_get_products(null, 8);
    same(2, count($GLOBALS['scs_http_calls']));
});
t('data: changing the shop domain does not serve the old shop from cache', function () {
    scs_test_reset(fixture('products'));
    scs_get_products(null, 8);
    $GLOBALS['scs_options']['scs_shop_domain'] = 'y.myshopify.com';
    scs_get_products(null, 8);
    same(2, count($GLOBALS['scs_http_calls']));
});
