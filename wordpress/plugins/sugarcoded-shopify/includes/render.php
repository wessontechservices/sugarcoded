<?php
/**
 * Card markup and the two shortcodes.
 */
if (!defined('ABSPATH')) {
    exit;
}

function scs_columns(int $columns): int
{
    return ($columns >= 1 && $columns <= 6) ? $columns : 4;
}

function scs_render_products(array $products, int $columns): string
{
    $cards = '';
    foreach ($products as $p) {
        $url = esc_url($p['url'] ?? '');
        if ($url === '') {
            continue;
        }

        if (!empty($p['image'])) {
            $size = (!empty($p['image_w']) && !empty($p['image_h']))
                ? sprintf(' width="%d" height="%d"', $p['image_w'], $p['image_h'])
                : '';
            $media = sprintf(
                '<img class="scs-card__image" src="%s" alt="%s" loading="lazy" decoding="async"%s>',
                esc_url($p['image']),
                esc_attr($p['image_alt'] ?? ''),
                $size
            );
        } else {
            $media = '<span class="scs-card__placeholder" aria-hidden="true"></span>';
        }
        $badge = empty($p['available']) ? '<span class="scs-card__badge">Sold out</span>' : '';

        $price = (!empty($p['from']) ? 'From ' : '') . esc_html($p['price'] ?? '');
        if (!empty($p['compare_at'])) {
            $price .= ' <s class="scs-card__compare">' . esc_html($p['compare_at']) . '</s>';
        }

        $cards .= sprintf(
            '<a class="scs-card%s" href="%s"><span class="scs-card__media">%s%s</span>'
            . '<span class="scs-card__title">%s</span><span class="scs-card__price">%s</span></a>',
            empty($p['available']) ? ' scs-card--soldout' : '',
            $url,
            $media,
            $badge,
            esc_html($p['title'] ?? ''),
            $price
        );
    }

    if ($cards === '') {
        return '';
    }
    return sprintf('<div class="scs-grid scs-products" style="--scs-columns:%d">%s</div>', scs_columns($columns), $cards);
}

function scs_render_collections(array $collections, int $columns): string
{
    $tiles = '';
    foreach ($collections as $c) {
        $url = esc_url($c['url'] ?? '');
        if ($url === '') {
            continue;
        }
        $media = !empty($c['image'])
            ? sprintf('<img class="scs-tile__image" src="%s" alt="" loading="lazy" decoding="async">', esc_url($c['image']))
            : '<span class="scs-tile__placeholder" aria-hidden="true"></span>';

        $tiles .= sprintf(
            '<a class="scs-tile" href="%s"><span class="scs-tile__media">%s</span><span class="scs-tile__title">%s</span></a>',
            $url,
            $media,
            esc_html($c['title'] ?? '')
        );
    }

    if ($tiles === '') {
        return '';
    }
    return sprintf('<div class="scs-grid scs-collections" style="--scs-columns:%d">%s</div>', scs_columns($columns), $tiles);
}

/** [sc_products collection="new-arrivals" limit="8" columns="4"] */
function scs_shortcode_products($atts): string
{
    $a = shortcode_atts(['collection' => '', 'limit' => 8, 'columns' => 4], $atts);
    $html = scs_render_products(
        scs_get_products(sanitize_title((string) $a['collection']), (int) $a['limit']),
        (int) $a['columns']
    );
    if ($html !== '') {
        wp_enqueue_style('sugarcoded-shopify');
    }
    return $html;
}

/** [sc_collections limit="6" columns="3"] */
function scs_shortcode_collections($atts): string
{
    $a = shortcode_atts(['limit' => 6, 'columns' => 3], $atts);
    $html = scs_render_collections(scs_get_collections((int) $a['limit']), (int) $a['columns']);
    if ($html !== '') {
        wp_enqueue_style('sugarcoded-shopify');
    }
    return $html;
}

add_shortcode('sc_products', 'scs_shortcode_products');
add_shortcode('sc_collections', 'scs_shortcode_collections');
