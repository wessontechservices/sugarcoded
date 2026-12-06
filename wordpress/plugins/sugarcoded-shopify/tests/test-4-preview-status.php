<?php
t('preview: off by default, unpublished product is skipped', function () {
    same(3, count(scs_normalise_products(fixture('products'))));
});
t('preview: with a fallback domain, link is built from the handle', function () {
    $all = scs_normalise_products(fixture('products'), 'x.myshopify.com');
    same(4, count($all));
    same('https://x.myshopify.com/products/unpublished', $all[2]['url']);
    same('https://shop.example/products/sheer-chevron', $all[0]['url'], 'a real url always wins');
    $c = scs_normalise_collections(fixture('collections'), 'x.myshopify.com');
    same(3, count($c)); same('https://x.myshopify.com/collections/hidden', $c[1]['url']);
});
t('preview: handle with unsafe characters is not turned into a link', function () {
    $r = ['products' => ['nodes' => [['title' => 'X', 'handle' => 'a/../b?x', 'onlineStoreUrl' => null,
        'priceRange' => ['minVariantPrice' => ['amount' => '1', 'currencyCode' => 'USD']]]]]];
    same([], scs_normalise_products($r, 'x.myshopify.com'));
});
t('preview: option switches it on in the data layer and uses its own cache entry', function () {
    scs_test_reset(fixture('products'));
    same(3, count(scs_get_products(null, 8)));
    $GLOBALS['scs_options']['scs_preview_links'] = '1';
    same(4, count(scs_get_products(null, 8)));
    same(2, count($GLOBALS['scs_http_calls']));
});
t('status: records what Shopify returned and how many are shown', function () {
    scs_test_reset(fixture('products'));
    scs_get_products(null, 8);
    $s = $GLOBALS['scs_options']['scs_last_status'];
    same(true, $s['ok']); same('products', $s['kind']); same(4, $s['received']); same(3, $s['shown']); ok($s['time'] > 0);
});
t('status: records a failed request', function () {
    scs_test_reset(null);
    scs_get_collections(6);
    $s = $GLOBALS['scs_options']['scs_last_status'];
    same(false, $s['ok']); same('collections', $s['kind']); same(0, $s['received']); same(0, $s['shown']);
});
