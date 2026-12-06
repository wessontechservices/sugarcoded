<?php
function scs_fail_with($http): string {
    scs_test_reset(fixture('products')); $GLOBALS['scs_http'] = $http;
    scs_get_products(null, 8);
    return (string) ($GLOBALS['scs_options']['scs_last_status']['error'] ?? 'MISSING');
}
t('reason: success records an empty reason', function () {
    scs_test_reset(fixture('products')); scs_get_products(null, 8);
    same('', $GLOBALS['scs_options']['scs_last_status']['error']);
});
t('reason: HTTP status is recorded', fn() => same('HTTP 403', scs_fail_with(['code' => 403, 'body' => 'no'])));
t('reason: redirect target is recorded', fn() => same('HTTP 302 to /password', scs_fail_with(['code' => 302, 'body' => '', 'headers' => ['location' => 'https://x.myshopify.com/password']])));
t('reason: transport error message is recorded', fn() => same('Could not connect: cURL error 28: timed out', scs_fail_with(new WP_Error_Msg())));
t('reason: first GraphQL error message is recorded', fn() => same('Shopify error: Field x does not exist', scs_fail_with(['code' => 200, 'body' => '{"errors":[{"message":"Field x does not exist"}]}'])));
t('reason: non-JSON body is recorded', fn() => same('Unreadable response from Shopify', scs_fail_with(['code' => 200, 'body' => '<html>'])));
t('reason: missing domain is recorded', function () {
    scs_test_reset(fixture('products')); $GLOBALS['scs_options'] = [];
    scs_get_products(null, 8);
    same('No store domain is set', $GLOBALS['scs_options']['scs_last_status']['error']);
});
t('reason: long or HTML messages are trimmed and stripped', function () {
    $r = scs_fail_with(['code' => 200, 'body' => json_encode(['errors' => [['message' => '<b>' . str_repeat('a', 500) . '</b>']]])]);
    ok(strlen($r) <= 220, 'too long'); ok(strpos($r, '<') === false, 'html kept');
});
