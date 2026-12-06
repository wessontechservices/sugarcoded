<?php
t('money: pads to two decimals', fn() => same('$24.50', scs_format_money('24.5', 'USD')));
t('money: non-USD shows code', fn() => same('24.50 EUR', scs_format_money('24.5', 'EUR')));
t('money: non-numeric gives empty string', fn() => same('', scs_format_money('abc', 'USD')));

t('products: normal product has full shape, from false', function () {
    $p = scs_normalise_products(fixture('products'))[0];
    same(['title','url','image','image_alt','image_w','image_h','price','compare_at','from','available'], array_keys($p));
    same('Sheer Chevron Long Sleeve Blouse', $p['title']);
    same('https://shop.example/products/sheer-chevron', $p['url']);
    same('https://cdn.example/a.jpg', $p['image']);
    same('Blouse', $p['image_alt']);
    same('$17.68', $p['price']);
    same(null, $p['compare_at']);
    same(false, $p['from']);
    same(true, $p['available']);
});
t('products: differing min/max gives from true and minimum price', function () {
    $p = scs_normalise_products(fixture('products'))[1];
    same(true, $p['from']); same('$24.50', $p['price']);
});
t('products: compare_at set only when greater than price', function () {
    $all = scs_normalise_products(fixture('products'));
    same('$30.00', $all[1]['compare_at']);
    same(null, $all[2]['compare_at'], 'equal compare-at is not a sale');
});
t('products: null onlineStoreUrl is skipped', function () {
    $titles = array_column(scs_normalise_products(fixture('products')), 'title');
    same(3, count($titles)); ok(!in_array('Unpublished Pants', $titles, true));
});
t('products: null image gives image null, alt falls back to title', function () {
    $p = scs_normalise_products(fixture('products'))[2];
    same(null, $p['image']); same(false, $p['available']);
    $q = scs_normalise_products(fixture('products'))[1];
    same('Ranged Sweater', $q['image_alt']);
});
t('products: reads nodes under collection.products too', function () {
    $r = ['collection' => fixture('products')];
    same(3, count(scs_normalise_products($r)));
});
t('products: empty, missing-collection or malformed response gives []', function () {
    same([], scs_normalise_products([]));
    same([], scs_normalise_products(['collection' => null]));
    same([], scs_normalise_products(['products' => ['nodes' => 'nope']]));
    same([], scs_normalise_products(['products' => ['nodes' => [['title' => 'x']]]]));
});
t('collections: shape, skips null url, image optional', function () {
    $c = scs_normalise_collections(fixture('collections'));
    same(2, count($c));
    same(['title' => 'Tops', 'url' => 'https://shop.example/collections/tops', 'image' => 'https://cdn.example/tops.jpg'], $c[0]);
    same(null, $c[1]['image']);
    same([], scs_normalise_collections([]));
});

t('client: returns data on 200', function () {
    $GLOBALS['scs_options'] = ['scs_shop_domain' => 'x.myshopify.com'];
    $GLOBALS['scs_http_calls'] = [];
    $GLOBALS['scs_http'] = ['code' => 200, 'body' => '{"data":{"a":1}}'];
    same(['a' => 1], scs_storefront_query('{a}', []));
    [$url, $args] = $GLOBALS['scs_http_calls'][0];
    same('https://x.myshopify.com/api/2026-10/graphql.json', $url);
    same(5, $args['timeout']);
    ok(!isset($args['headers']['X-Shopify-Storefront-Access-Token']), 'no token header when no token set');
});
t('client: sends token header when a token is saved', function () {
    $GLOBALS['scs_options'] = ['scs_shop_domain' => 'x.myshopify.com', 'scs_storefront_token' => 'tok'];
    $GLOBALS['scs_http_calls'] = [];
    $GLOBALS['scs_http'] = ['code' => 200, 'body' => '{"data":{}}'];
    scs_storefront_query('{a}', []);
    same('tok', $GLOBALS['scs_http_calls'][0][1]['headers']['X-Shopify-Storefront-Access-Token']);
});
t('client: null on transport error, non-200, GraphQL errors, bad JSON, no domain', function () {
    $GLOBALS['scs_options'] = ['scs_shop_domain' => 'x.myshopify.com'];
    $GLOBALS['scs_http'] = new WP_Error();                              same(null, scs_storefront_query('{a}', []));
    $GLOBALS['scs_http'] = ['code' => 500, 'body' => '{"data":{}}'];    same(null, scs_storefront_query('{a}', []));
    $GLOBALS['scs_http'] = ['code' => 200, 'body' => '{"errors":[{}],"data":{"a":1}}']; same(null, scs_storefront_query('{a}', []));
    $GLOBALS['scs_http'] = ['code' => 200, 'body' => '<html>'];         same(null, scs_storefront_query('{a}', []));
    $GLOBALS['scs_options'] = []; $GLOBALS['scs_http_calls'] = [];
    $GLOBALS['scs_http'] = ['code' => 200, 'body' => '{"data":{"a":1}}'];
    same(null, scs_storefront_query('{a}', [])); same(0, count($GLOBALS['scs_http_calls']), 'no request without a domain');
});
