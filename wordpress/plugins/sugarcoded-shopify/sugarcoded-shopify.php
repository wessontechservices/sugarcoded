<?php
/**
 * Plugin Name: SugarCoded Shopify
 * Description: Shows products and collections from the Sugar Coded Shopify store on this site. Every card links to Shopify; there is no cart or checkout here.
 * Version: 1.0.2
 * Author: Wesson Tech Services
 * Requires PHP: 8.0
 */
if (!defined('ABSPATH')) {
    exit;
}

define('SCS_VERSION', '1.0.2');
define('SCS_API_VERSION', '2026-10');
define('SCS_CACHE_TTL', 600);

require_once __DIR__ . '/includes/normalise.php';
require_once __DIR__ . '/includes/client.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/render.php';
require_once __DIR__ . '/includes/settings.php';

add_action('wp_enqueue_scripts', function () {
    // Registered here, enqueued by the shortcodes only on pages that use them.
    wp_register_style(
        'sugarcoded-shopify',
        plugins_url('assets/sugarcoded-shopify.css', __FILE__),
        [],
        SCS_VERSION
    );
});
