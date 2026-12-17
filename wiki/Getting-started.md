# Getting-started

[Deutsch](Getting-started-de)

![Shop settings overview](../blob/main/docs/screenshots/matrix.png?raw=true)

1. Use PHP 8.3+, WordPress 7.0+ and WooCommerce 11.1.2+.
2. Deactivate a previous cleanup snippet or the earlier Purify WooCommerce test build.
3. Upload the ZIP through Plugins → Add New → Upload Plugin and activate it.
4. Open WooCommerce → Tools for WooCommerce. Without active WooCommerce, find it under Settings; store features pause while configuration remains available.
5. Apply a suitable starting point, then save individual adjustments.

When manually switching to the new plugin folder, previous website settings are read until a new configuration is saved. Products and orders are not migrated. Do not run the old and new implementations together.

## Cart notices

Enable the optional **Cart notices** module from the module overview. Its workspace lets administrators and shop managers create paused notices from six templates, search, duplicate and delete them, preview sample carts, and save conditions and activation together. Notices can depend on merchandise value, products or categories, a daily deadline, or the current referring hostname. A general notice is also available. Product/category selection uses names; categories include their descendants.

Choose Cart, Checkout or Shortcode placement, an optional date range in the shop timezone, priority (lower first), and an exclusive group if only one matching message should appear. At most three messages appear per placement. The preview simulates the selected products/categories, amount and quantity; it never changes a real cart. Dynamic values include remaining/target amounts, product/category names, quantity and time remaining. Optional buttons use a normal link.

Both classic and block Cart/Checkout are supported. Output refreshes from the current WooCommerce session after cart changes; `[tfwc_cart_notices]` or `[tfwc_cart_notices id="notice-id"]` provides manual placement. Keep Shortcode placement checked for those notices. Manual placements load dynamically to avoid cached cart-specific HTML.

Amounts mean merchandise value after discounts, with tax according to the cart display, excluding shipping and fees. Configure thresholds deliberately: notices do not grant discounts, configure shipping, or guarantee dispatch. Referrer matching uses the current direct page entry, depends on browser referrer policy, and adds no tracking cookie. No messages appear for an empty cart. Rules remain saved while the module or WooCommerce is inactive; JSON settings transfer includes them. Product/category IDs and links must be checked after transfer to another site.

[Newsletter](https://deckerwebplugins.com/newsletter/?source=tools-for-woocommerce&platform=github&lang=en)
