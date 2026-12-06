<?php
function scs_np(): array { return scs_normalise_products(fixture('products')); }

t('render: empty input returns empty string', function () {
    same('', scs_render_products([], 4)); same('', scs_render_collections([], 3));
});
t('render: title is escaped', function () {
    $html = scs_render_products([scs_np()[2]], 4);
    has('Tom&#039;s &lt;b&gt;&quot;Top&quot;&lt;/b&gt;', $html); lacks('<b>', $html);
});
t('render: sold out badge only when unavailable', function () {
    has('Sold out', scs_render_products([scs_np()[2]], 4));
    lacks('Sold out', scs_render_products([scs_np()[0]], 4));
});
t('render: From prefix only for ranged prices', function () {
    has('From $24.50', scs_render_products([scs_np()[1]], 4));
    lacks('From', scs_render_products([scs_np()[0]], 4));
});
t('render: compare-at shows old price struck through', function () {
    $html = scs_render_products([scs_np()[1]], 4);
    has('<s class', $html); has('$30.00', $html); has('$24.50', $html);
    lacks('<s class', scs_render_products([scs_np()[0]], 4));
});
t('render: no image gives placeholder and no img', function () {
    $html = scs_render_products([scs_np()[2]], 4);
    has('scs-card__placeholder', $html); lacks('<img', $html);
});
t('render: image is lazy with dimensions and alt', function () {
    $html = scs_render_products([scs_np()[0]], 4);
    has('<img', $html); has('loading="lazy"', $html); has('width="600"', $html); has('height="800"', $html); has('alt="Blouse"', $html);
});
t('render: each card is exactly one link to the product url', function () {
    $html = scs_render_products(scs_np(), 4);
    same(3, substr_count($html, '<a ')); same(3, substr_count($html, '</a>'));
    has('href="https://shop.example/products/sheer-chevron"', $html);
});
t('render: a non-http url is never emitted as a link', function () {
    $p = scs_np()[0]; $p['url'] = 'javascript:alert(1)';
    same('', scs_render_products([$p], 4));
});
t('render: columns outside 1..6 fall back to 4', function () {
    has('--scs-columns:4', scs_render_products(scs_np(), 0));
    has('--scs-columns:4', scs_render_products(scs_np(), 9));
    has('--scs-columns:3', scs_render_products(scs_np(), 3));
});
t('render: collections link to collection url, image optional', function () {
    $html = scs_render_collections(scs_normalise_collections(fixture('collections')), 3);
    same(2, substr_count($html, '<a ')); has('href="https://shop.example/collections/tops"', $html);
    has('Pants', $html); has('--scs-columns:3', $html); same(1, substr_count($html, '<img'));
});
t('shortcode: products renders from cached data and passes attributes through', function () {
    scs_test_reset(['collection' => fixture('products')]);
    $html = scs_shortcode_products(['collection' => 'new-arrivals', 'limit' => '2', 'columns' => '2']);
    has('--scs-columns:2', $html);
    $sent = json_decode($GLOBALS['scs_http_calls'][0][1]['body'], true);
    same('new-arrivals', $sent['variables']['handle']); same(2, $sent['variables']['first']);
});
t('shortcode: no attributes at all still works', function () {
    scs_test_reset(fixture('products'));
    has('scs-grid', scs_shortcode_products(''));
    scs_test_reset(fixture('collections'));
    has('scs-grid', scs_shortcode_collections(''));
});
t('shortcode: Shopify down renders nothing', function () {
    scs_test_reset(null);
    same('', scs_shortcode_products([])); same('', scs_shortcode_collections([]));
});
