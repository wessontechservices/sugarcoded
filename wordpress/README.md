# WordPress (www.sugarcoded.store)

Custom code that runs on the WordPress site. WordPress is the homepage and blog; the shop, checkout, accounts and memberships are on Shopify (the.sugarcoded.store).

## plugins/sugarcoded-shopify

Shows Shopify products and collections on WordPress through the Storefront API. Cards link to Shopify; there is no cart or checkout on WordPress.

- Version on the live site: 1.0.2
- Shortcodes: `[sc_products collection="new-arrivals" limit="8" columns="4"]`, `[sc_collections limit="6" columns="3"]`
- Settings: Settings > SugarCoded Shopify (store domain, optional Storefront token, preview links, refresh)
- Tests: `php wordpress/plugins/sugarcoded-shopify/tests/run.php`
- To install: zip the `sugarcoded-shopify` folder (without `tests/`) and upload under Plugins > Add New > Upload Plugin.

## Not in this repository

The Divi layouts (homepage, header, footer), WPCode snippets and media live in the WordPress database and uploads folder. They need a site backup (host backup or a backup plugin), not Git.
