<?php
/**
 * Settings > SugarCoded Shopify.
 */
if (!defined('ABSPATH')) {
    exit;
}

function scs_sanitize_domain($value): string
{
    $value = strtolower(trim((string) $value));
    $value = preg_replace('#^https?://#', '', $value);
    $host = explode('/', (string) $value)[0];
    return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host) ? $host : '';
}

function scs_sanitize_token($value): string
{
    return preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string) $value));
}

add_action('admin_init', function () {
    register_setting('scs_settings', 'scs_shop_domain', [
        'type' => 'string',
        'sanitize_callback' => 'scs_sanitize_domain',
        'default' => '',
    ]);
    register_setting('scs_settings', 'scs_storefront_token', [
        'type' => 'string',
        'sanitize_callback' => 'scs_sanitize_token',
        'default' => '',
    ]);
    register_setting('scs_settings', 'scs_preview_links', [
        'type' => 'string',
        'sanitize_callback' => function ($value) {
            return $value ? '1' : '';
        },
        'default' => '',
    ]);
});

// A new domain or token must never be answered from the old cache.
add_action('update_option_scs_shop_domain', 'scs_flush_cache', 10, 0);
add_action('update_option_scs_storefront_token', 'scs_flush_cache', 10, 0);
add_action('update_option_scs_preview_links', 'scs_flush_cache', 10, 0);

add_action('admin_menu', function () {
    add_options_page(
        'SugarCoded Shopify',
        'SugarCoded Shopify',
        'manage_options',
        'sugarcoded-shopify',
        'scs_render_settings_page'
    );
});

add_action('admin_post_scs_flush_cache', function () {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do that.', 'sugarcoded-shopify'), 403);
    }
    check_admin_referer('scs_flush_cache');
    scs_flush_cache();
    wp_safe_redirect(add_query_arg(
        ['page' => 'sugarcoded-shopify', 'scs_refreshed' => '1'],
        admin_url('options-general.php')
    ));
    exit;
});

function scs_render_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1>SugarCoded Shopify</h1>
        <?php if (isset($_GET['scs_refreshed'])) : ?>
            <div class="notice notice-success is-dismissible"><p>Products and collections will be re-read from Shopify on the next page view.</p></div>
        <?php endif; ?>

        <form method="post" action="options.php">
            <?php settings_fields('scs_settings'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="scs_shop_domain">Shopify store domain</label></th>
                    <td>
                        <input name="scs_shop_domain" id="scs_shop_domain" type="text" class="regular-text"
                               value="<?php echo esc_attr(get_option('scs_shop_domain', '')); ?>"
                               placeholder="your-store.myshopify.com">
                        <p class="description">Domain only, without https://.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="scs_storefront_token">Storefront access token</label></th>
                    <td>
                        <input name="scs_storefront_token" id="scs_storefront_token" type="password" class="regular-text"
                               autocomplete="off"
                               value="<?php echo esc_attr(get_option('scs_storefront_token', '')); ?>">
                        <p class="description">Optional. Leave empty to read products and collections without a token.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Preview links</th>
                    <td>
                        <label for="scs_preview_links">
                            <input name="scs_preview_links" id="scs_preview_links" type="checkbox" value="1"
                                <?php checked(get_option('scs_preview_links', ''), '1'); ?>>
                            Show items that have no live store link yet
                        </label>
                        <p class="description">For building before launch. Shopify gives no live link while the store is password-protected, so items are normally hidden. With this on, links are built from the product handle and will land on the password page. Turn it off once the store is open.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>

        <h2>Last check with Shopify</h2>
        <?php $status = get_option('scs_last_status', null); ?>
        <?php if (!is_array($status)) : ?>
            <p>Nothing has been requested yet. View a page that uses one of the shortcodes.</p>
        <?php elseif (empty($status['ok'])) : ?>
            <p><strong>Shopify did not answer the last <?php echo esc_html($status['kind']); ?> request</strong>
                (<?php echo esc_html(human_time_diff((int) $status['time'])); ?> ago).
                <?php if (!empty($status['error'])) : ?>Reason: <code><?php echo esc_html($status['error']); ?></code>.<?php endif; ?>
                Check the store domain, and add a Storefront access token if the store requires one.</p>
        <?php else : ?>
            <p>Last <?php echo esc_html($status['kind']); ?> request (<?php echo esc_html(human_time_diff((int) $status['time'])); ?> ago):
                Shopify returned <strong><?php echo (int) $status['received']; ?></strong>, of which <strong><?php echo (int) $status['shown']; ?></strong> are shown.
                <?php if ((int) $status['received'] > (int) $status['shown']) : ?>
                    The rest have no live store link (store password on, or not published to the Online Store).
                <?php endif; ?></p>
        <?php endif; ?>

        <h2>Refresh</h2>
        <p>Product data is re-read from Shopify every <?php echo (int) (SCS_CACHE_TTL / 60); ?> minutes. Use this after changing a price or stock level if you want it to show sooner.</p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="scs_flush_cache">
            <?php wp_nonce_field('scs_flush_cache'); ?>
            <?php submit_button('Refresh products now', 'secondary'); ?>
        </form>

        <h2>Shortcodes</h2>
        <p><code>[sc_products collection="new-arrivals" limit="8" columns="4"]</code> (leave out <code>collection</code> for the newest products)</p>
        <p><code>[sc_collections limit="6" columns="3"]</code></p>
    </div>
    <?php
}
