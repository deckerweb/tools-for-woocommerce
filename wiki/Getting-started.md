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

## Product buyers, CSV exports and shop summary

Open **Shop tools** from the TfWC module overview. Product buyers, CSV exports and Shop summary have independent switches; all start off. Configuration remains available without the supported WooCommerce version, while shop operations pause.

**Product buyers:** use the product list row action or the product editor side box. The REST-powered view lists one matching order per row, including variations; the default statuses are Processing and Completed, with an explicit status selector. Follow the order or the independently indexed customer to the existing Customer overview. Guest orders never become account orders solely because their email matches. The view relies on the native Analytics index; missing entries may require its native rebuild. A missing independent customer index entry leaves the order link available.

**CSV exports:** select Orders or Customers, date range (inclusive, shop time), status, delimiter and columns. Customer overview's CSV action carries name/email/city search, account/guest selection and sort settings into the export form. The customer export contains customers with matching orders, grouped separately by account or guest email and currency; account contact data uses the current customer index where available, guests use the matching order data. Columns include name/email/city, order count, total and first/last order in the selected period. Orders export includes products and a row per order. Defaults cover Processing and Completed. Totals include tax and shipping minus refunds. Files use UTF-8 BOM and protect formula-looking text. At most 5,000 source orders and 20 seconds per export; narrower filters are required for larger selections. Errors produce no partial CSV file. Exports do not change orders or generate invoices.

**Shop summary:** the dashboard widget and Shop tools page show today's matching orders, order totals separately by currency and a current low-stock list (first 50 products/variations). Statuses are Processing and Completed, based on creation date. Totals include tax/shipping minus refunds; this is an operational summary, not an accounting report. The optional email is off by default and needs a recipient plus deliberate activation. It summarizes the previous complete day or Monday–Sunday week around 08:00 shop time; WP-Cron can delay delivery. It contains aggregate figures and product stock, no customer identities. Previewing/saving never sends an email. Importing settings switches scheduled email off until explicitly enabled again.

**Notice progress:** amount notices can show an accessible progress bar and a separate message at the target. An empty target message preserves the existing behavior (hide at the target). The native free-shipping goal ignores the manually entered threshold and uses a single matching native shipping method and known delivery address. It accounts for native coupon/discount conditions. Unknown addresses, ambiguous methods/packages or unsupported extension filters give a neutral explanation without a shipping promise. The shipping confirmation says a free rate is available; it does not select it or change shipping costs. Native shipping goals cannot be verified with the sample cart alone.
