# Tools for WooCommerce

[Deutsch](README-de.md)

Tools for WooCommerce adds a calmer workspace and clearly configurable store features to WooCommerce. Regular sales, free offers, a presentation catalog and order limits can be configured for each store.

Version 1.1.0-rc.1 · WordPress 7.0+ · PHP 8.3+ · WooCommerce 11.1.2+

![Email Designer](docs/screenshots/designer.png)

![Nine base styles](docs/screenshots/styles.png)

![Shop settings overview](docs/screenshots/matrix.png)

[At a glance](#section-0) · [Installation and first steps](#section-1) · [Features and usage](#section-2) · [Requirements and limits](#section-3) · [FAQ](#section-4) · [Changelog](#section-5) · [About the project](#section-6) · [Help and security](#section-7)

<a id="section-0"></a>

## At a glance

- Show target progress and explain native free-shipping eligibility conservatively.
- Open product buyers, export filtered CSVs and monitor a compact shop summary with optional scheduled emails.


- Share email branding with native Germanized PDF template copies, preview and apply it deliberately.
- Tidy WooCommerce menus and optionally split everyday shop tasks from management.
- Design WooCommerce core emails with base styles, dynamic tags, live previews and test sends.
- Set up free shipping offers or free downloads and optionally link to a way to support your work.
- Present products as a catalog with a direct way to get in touch.
- Limit carts and orders to one unit or set your own quantity and value limits.
- Transfer settings and email designs together or separately between TfWC installations.

- Open settings, payment methods and email templates directly from the overview. Check shop pages, shipping zones, products, coupons and orders.

### Feature highlights

- **Control WordPress.com and Jetpack integration.** Manage the user column, promotional prompts and new connections separately while keeping WooCommerce.com extension updates.

- **Shop emails in your own design.** Choose a base style, customize the header and footer, and insert relevant dynamic tags directly in text fields. Previewing, test sends and publishing are separate steps.
- **A checkout for free offers.** Ship materials or provide downloads at zero cost. An optional support message can link to an external page.
- **Exactly one copy per order.** One rule limits the entire cart to one unit. Use quantity and value limits for other offers.
- **Shorter paths in shop admin.** Reduce recommendations and optionally split the WooCommerce menu into everyday tasks and management.

<a id="section-1"></a>

The optional **Customer overview** module adds a compact WooCommerce customer list with search, filters and selectable columns. Details show contact information, billing/shipping addresses and linked orders. Authorized shop staff can edit account addresses without changing past orders. Guests are grouped by billing email, with addresses attributed to their source order.

## Installation and first steps

1. Use PHP 8.3+, WordPress 7.0+ and WooCommerce 11.1.2+.
2. Deactivate a previous cleanup snippet or the earlier Purify WooCommerce test build.
3. Upload the ZIP through Plugins → Add New → Upload Plugin and activate it.
4. Open WooCommerce → Tools for WooCommerce. Without active WooCommerce, find it under Settings; store features pause while configuration remains available.
5. Apply a suitable starting point, then save individual adjustments.

When manually switching to the new plugin folder, previous website settings are read until a new configuration is saved. Products and orders are not migrated. Do not run the old and new implementations together.

<a id="section-2"></a>

## Features and usage

Without permission to use real orders, the email preview uses complete sample data. When real order data is enabled, it shows the selected order’s available names, addresses and item details. Missing required address fields are identified outside the email preview. Order data remains unchanged, and these notices are not sent to customers.

### Tidy shop

Three new, off-by-default switches control the WordPress.com user column, supported Jetpack promotions including the user-list tooltip, and new site registrations, account links and reconnections. Stored connections are neither disconnected nor deleted. Existing services remain connected; this is not a global network blocker. WooPayments and other dependent services may require connection access for setup or reconnection. Security and connection errors remain visible. The separate WooCommerce.com update connection is unaffected.

Reduce advertising recommendations, marketing/survey notes, onboarding tasks and review prompts individually. Defaults preserve regular purchases, gateways and admin entry points. Menu visibility is separate: hiding payment menus does not disable gateways. Customers and the shared WooCommerce app remain accessible.

### Free offers

The Free offers preset has physical-shipping and download variants. Applying it deliberately replaces all plugin switches; Individual retains saved values. The admin name is editable for a material-distribution service, for example.

Physical products need explicit price 0, nonvirtual/nondownloadable product settings and a real free shipping method without conditions. Shipping lines and addresses are checked; phone and account settings remain. WooCommerce normally sets these orders to Processing until dispatch.

Downloads need price 0, virtual/downloadable flags and configured files. Native download administration remains accessible. WooCommerce handles completion, permissions and delivery. Configure protection, login requirements, download limits and expiry in WooCommerce. Free variants do not allow mixed carts.

### Voluntary support

Optionally enter donation/tip information and an external link. Classic shop, product, cart, checkout and order confirmation templates can display it. Native Cart/Checkout blocks also receive the selected notice; use `[twc_support_notice]` in a Shortcode block for custom layouts. The plugin collects no payment and adds no order fee.

### Catalog

Catalog mode shows products but blocks new storefront purchases, including Store API purchases and administrators. Prices can remain visible or be hidden. An optional explanation and contact link can point to an existing contact page or inquiry form. Use `[twc_catalog_notice]` for custom layouts. No new inquiry form or archive is created. Existing orders and customer accounts remain. Clear page caches after switching modes.

### Cart Rules

Enable cart and order limits. For exactly one copy, also select Exactly one item. This allows one unit in total and overrides the other quantity/value rules.

Alternatively set minimum/maximum total order quantity, minimum/maximum quantity per product or variation, quantity increment and minimum/maximum product value. Zero means no limit; increments start at 1. The same variation split into multiple cart rows is aggregated for product limits. Amounts use product value after discounts, excluding tax, shipping and fees, in the shop currency. Minimums apply at checkout; maximum quantities/increments also apply when adding/updating items. Native quantity inputs may reflect the chosen bounds.

### Multiple websites and data

Configuration is website-local, including network activation. JSON transfer includes only plugin settings, not WooCommerce setup, products or orders. Import replaces the current configuration and requires administrator access and nonce verification. Deactivation retains all data. Uninstall retains plugin settings by default; an opt-in per-site setting removes them. Products, orders and other plugins’ data are always retained.

<a id="section-3"></a>

## Requirements and limits

Order rules apply to classic WooCommerce checkout and Store API. Admin imports, custom order APIs and subscription/bundle extensions are outside a general enforcement guarantee. Test complex composite products separately.

Company-field removal and modified checkout captions target classic checkout. Block fields/captions and custom builder layouts can require their own configuration. Third-party advertising and all remote requests are not globally blocked. Late failures introduced by other plugins can leave pending orders or reservations.

The add-on remains activatable without WooCommerce: dependent store features pause and the safe settings screen remains accessible. Tested environments and limits are in the local validation report; no untested multisite or hosting guarantee.

<a id="section-4"></a>

## FAQ

### Can the store still sell normally?
Yes. Tidy shop retains regular sales and gateways.

### How do I allow exactly one book or item?
Enable Cart Rules and select Exactly one item. One unit in total is allowed.

### Are donations charged at checkout?
No. The notice is voluntary information; an optional link leads to an external support service.

### Can free downloads and shipped products be mixed?
Free variants are separate. Regular order mode retains WooCommerce functionality.

### Does the catalog provide an inquiry form?
It provides a configurable link to an existing contact page or form.

### What happens to earlier settings?
The new build reads the old configuration until new settings are saved. Deactivate the previous plugin and snippet first.

### What happens on uninstall?
Settings remain by default. Only the opt-in deletion setting removes this plugin’s website configuration; products and orders remain.

<a id="section-5"></a>

## Changelog

### 1.0.0-rc.4 — 2026-11-13

- **New:** Shop settings overview with direct links and checks for shop pages and shipping zones.
- **New:** Email Designer with nine base styles, dynamic tags and support for Germanized templates.
- **Improved:** Purchase, coupon and order status checks, plus split admin navigation.
- **Improved:** Import WooCommerce branding into a draft and save preview preferences persistently.
- **Fixed:** Handle failed and overlapping writes when saving or importing settings.
- **Fixed:** Add missing German labels to the settings overview.

### 0.3.0 — 2026-11-10
- **New:** Catalog mode with optional hidden prices, an explanatory message and a contact link.
- **New:** Cart Rules for exactly one item, minimum/maximum quantities, product values and quantity increments.
- **New:** Optional voluntary support messages for free physical products and downloads.
- **New:** Settings export/import and opt-in deletion of website settings.
- **Improved:** Renamed to Tools for WooCommerce with a new plugin folder, textdomain and code prefixes; earlier settings remain readable.
- **Improved:** Updated shared update and plugin-library components; requires PHP 8.3.
- **Fixed:** Preserved regular sales by default and displayed one settings-save confirmation.

### 0.2.0 — 2026-10-06
- **New:** Tidy shop, Free offers and Individual presets, with separate physical-shipping and download variants.
- **Improved:** Separate advertising, admin screens, names, icons and order boxes; preserve earlier configuration.
- **Improved:** Validate free-product types, configured downloads, shipping and nonzero fees.

### 0.1.0 — 2026-10-06
- **New:** Reversible WooCommerce cleanup and guarded free physical orders.
- **New:** Site settings, optional classic checkout text and shared deckerweb integrations.


<a id="section-6"></a>

## About the project

Developed and published by David Decker – DECKERWEB. Tools for WooCommerce combines targeted store cleanup with optional tools for different sales and free-offer models.

<a id="section-7"></a>

## Help and security

[Issues](https://github.com/deckerweb/tools-for-woocommerce/issues) · [Discussions](https://github.com/deckerweb/tools-for-woocommerce/discussions) · [Security](https://github.com/deckerweb/tools-for-woocommerce/blob/main/SECURITY.md) · [Ko-fi](https://ko-fi.com/deckerweb)

© 2026 David Decker – DECKERWEB. Plugin: GPL v2 or later / GPL-2.0-or-later.

[Plugin website](https://deckerwebplugins.com/en/plugins/tools-for-woocommerce/) · [LICENSE](LICENSE)

### Extending WooCommerce QuickNav

Use `tfwc_quicknav_products_links` or `tfwc_quicknav_taxonomies_links` to add links below Products or Categories, brands & attributes. Return entries keyed by a unique identifier, each with a plain-text `label`, a same-site absolute `url`, and the WordPress `capability` required at the destination. The target must still enforce its own permissions.

### Germanized PDF design

Open Modules → Germanized PDF design. The optional integration requires Germanized Pro 4.3.10+ with StoreaBill 3.7.3+. Invoice previews require active native invoicing. Packing slips also depend on invoicing in Pro 4.x; Pro 5.x provides a separate shipment-document package. Packing-slip previews require the native Shiptastic integration. Without these dependencies, PDF actions pause while the saved profile remains editable.

Save a shared PNG/JPEG logo, accent and text colors, and a sans-serif or serif style. Choose a clean or accent-rule layout, regular or compact item-table spacing, and 10–30 mm page margins. PDF fonts are bundled locally under their included free license; no external font service is used. Email uses appropriate system-font fallbacks.

1. Choose a document template in **View a PDF**. The selection does not activate it. **Open PDF preview** shows the saved template with sample data in a new tab; no template or real document is changed.
2. **Preview with TfWC design** is a separate, prospective preview using the design values saved above. Save changed values first. This also does not apply anything to the template.
3. Under **Create and edit a template copy**, create a new draft copy. On that copy, apply the saved TfWC design only after confirming which values will be replaced.
4. Open the Germanized editor to review all pages and fields. Publish and select a default there deliberately after checking. The native settings links above open invoice, cancellation and packing-slip configuration directly.
5. The optional email branding section is initially collapsed. Each transfer explains its direction, destination and replaced values, and requires confirmation. The published email design stays unchanged.

Original and published templates are protected. Existing dynamic blocks are retained; only existing logo blocks are replaced. If a template has no logo block, add one in the native editor. SVG requires a separate PNG/JPEG copy. Inspect first-page variants, long addresses, line items, taxes, discounts and shipping before use. Native editor typography may differ from the final PDF preview.

Branding can be imported from the effective email design or transferred to an email draft. The published email design is unchanged until deliberately published in the Email Designer. The PDF is not a conversion of email HTML.

Applied PDF designs use a saved snapshot: later profile changes need another deliberate application to a draft. Archived PDFs are not regenerated. Invoice numbering, calculation, finalization, order processing and delivery timing are unchanged. Existing document/template data, including module-created copies, remain on uninstall. Settings transfer does not include document templates or media: select the destination site's logo again after import.

## Cart notices

Enable the optional **Cart notices** module from the module overview. Its workspace lets administrators and shop managers create paused notices from six templates, search, duplicate and delete them, preview sample carts, and save conditions and activation together. Notices can depend on merchandise value, products or categories, a daily deadline, or the current referring hostname. A general notice is also available. Product/category selection uses names; categories include their descendants.

Choose Cart, Checkout or Shortcode placement, an optional date range in the shop timezone, priority (lower first), and an exclusive group if only one matching message should appear. At most three messages appear per placement. The preview simulates the selected products/categories, amount and quantity; it never changes a real cart. Dynamic values include remaining/target amounts, product/category names, quantity and time remaining. Optional buttons use a normal link.

Both classic and block Cart/Checkout are supported. Output refreshes from the current WooCommerce session after cart changes; `[tfwc_cart_notices]` or `[tfwc_cart_notices id="notice-id"]` provides manual placement. Keep Shortcode placement checked for those notices. Manual placements load dynamically to avoid cached cart-specific HTML.

Amounts mean merchandise value after discounts, with tax according to the cart display, excluding shipping and fees. Configure thresholds deliberately: notices do not grant discounts, configure shipping, or guarantee dispatch. Referrer matching uses the current direct page entry, depends on browser referrer policy, and adds no tracking cookie. No messages appear for an empty cart. Rules remain saved while the module or WooCommerce is inactive; JSON settings transfer includes them. Product/category IDs and links must be checked after transfer to another site.

[Newsletter](https://deckerwebplugins.com/newsletter/?source=tools-for-woocommerce&platform=github&lang=en)

## Product buyers, CSV exports and shop summary

Open **Shop tools** from the TfWC module overview. Product buyers, CSV exports and Shop summary have independent switches; all start off. Configuration remains available without the supported WooCommerce version, while shop operations pause.

**Product buyers:** search by product name or SKU and select a product or variant. Results group purchases by customer, with separate unit and order counts, last order and order links. From Customer overview, open **Purchased products** to see a customer's products and variants with aggregated quantities. Select a creation-date range and status; defaults are Processing and Completed. Item quantity refunds reduce units; amount-only refunds do not. Accounts and guests remain separate. Product-based reports rely on the native Analytics index, and missing entries may require its native rebuild. Reports are bounded to 5,000 source orders and 20 seconds; a product with more than 5,000 indexed candidate orders requires a narrower variant or customer report.

**Exports:** select Orders or Customers, date range (inclusive, shop time), status, delimiter and columns. Customer overview's **Export customers** action carries name/email/city search, account/guest selection and sort settings into the export form. The customer export contains customers with matching orders, grouped separately by account or guest email and currency; account contact data uses the current customer index where available, guests use the matching order data. Columns include name/email/city, order count, total and first/last order in the selected period. Orders export includes products and a row per order. Defaults cover Processing and Completed. Totals include tax and shipping minus refunds. Files use UTF-8 BOM and protect formula-looking text. At most 5,000 source orders and 20 seconds per export; narrower filters are required for larger selections. Errors produce no partial CSV file. Exports do not change orders or generate invoices.

**Shop summary:** the dashboard widget and Shop tools page show today's matching orders, order totals separately by currency and a current low-stock list (first 50 products/variations). Statuses are Processing and Completed, based on creation date. Totals include tax/shipping minus refunds; this is an operational summary, not an accounting report. The optional email is off by default and needs a recipient plus deliberate activation. It summarizes the previous complete day or Monday–Sunday week around 08:00 shop time; WP-Cron can delay delivery. It contains aggregate figures and product stock, no customer identities. Previewing/saving never sends an email. Importing settings switches scheduled email off until explicitly enabled again.

**Notice progress:** amount notices can show an accessible progress bar and a separate message at the target. An empty target message preserves the existing behavior (hide at the target). The native free-shipping goal ignores the manually entered threshold and uses a single matching native shipping method and known delivery address. It accounts for native coupon/discount conditions. Unknown addresses, ambiguous methods/packages or unsupported extension filters give a neutral explanation without a shipping promise. The shipping confirmation says a free rate is available; it does not select it or change shipping costs. Native shipping goals cannot be verified with the sample cart alone.


### Customer and purchase report exports

Use **Export customers** in Customer overview to carry the current filters into the export form. **Export this customer** in a customer detail restricts the export to that identity. These exports contain customers with matching orders, not accounts with no matching purchases. Columns and help adapt to the selected template; each template retains its column selection while switching.

Product/customer purchase reports offer CSV for all filtered result groups, independently of the visible page. **Print / save as PDF** opens a private print view; use the browser print dialog to save a PDF. This is a report, not an invoice, and requires no invoice extension. No files containing customer data are stored on the server.

Shop tools separates setup from daily use: enable the desired tools, save, then use **Open tool**. Each tool explains its use case and has a return arrow to setup.


## Order review and guided setup

Open **Shop tools** and enable **Orders to review** to find older pending-payment, on-hold and processing orders. Set separate hour thresholds, save, then open the queue. It reads the 200 oldest candidates and shows up to 20 matches; the dashboard widget links to the full view. Age starts at order creation, or payment time for processing orders. Reasons and suggested review steps are advisory: the tool does not cancel orders, refund money, change stock or send messages. Processing alone does not establish whether an order has shipped.

**Cart Rules**, **Free offers** and **Catalog** use a shared setup pattern: configure, preview current form values, deliberately enable and save. Sample previews never save or activate settings. Cart-rule samples use the same checker as checkout; quantities are grouped by product or variant and amounts are after discounts, excluding tax/shipping/fees. The exactly-one option overrides the other limits. Native stock, payment, shipping and third-party restrictions can still apply. Cart notice previews explain the evaluated gates; a simulated notice is treated as enabled and never confirms actual free shipping.

Free modes support optional captions for zero-price products, product buttons and the classic checkout button. Blank fields retain existing captions; the checkout caption requires matching checkout texts. Catalog mode can replace hidden prices with a short text. Captions change presentation only. Blocks/builders may use their own labels; check actual storefront output.

## Google product feed

Open **Google product feed** in the module overview. The source supports physical simple products and individual variations in the native shop currency and one existing product language. It does not translate products, connect a Google account, manage ads or add tracking.

1. Choose the Books or general profile, condition, description source and category/product filters. Category filters include children; excluding a parent excludes its variations. The selected condition applies to every included item.
2. Map existing identifiers: native WooCommerce GTIN/EAN/ISBN, an explicit product meta field or a product attribute. Books require their own valid ISBN-13, including variations; an ISBN is never invented or inherited from a parent edition. ISBN-10 is not silently converted. Optional brand/publisher and MPN mappings and a real brand fallback are available. Choose a default Google category and optional named shop-category overrides; the most specific override wins.
3. Save, then **Check and build saved configuration**. Review counts, issue links and sample rows. Invalid products are excluded with reasons; the first 100 issue rows and three valid products are shown. Checks cover identifier format/checksum, duplicate GTIN/condition, required public fields, price, image format/dimensions and supported availability. They do not prove identifier ownership or guarantee Google approval.
4. Deliberately enable public access and save. Add the displayed URL in Merchant Center as a file source with scheduled fetch. Configure shipping, returns and matching target-country/currency settings there. The feed does not submit products by itself.

Publication is off by default and after a settings import. Disabling it closes the endpoint immediately. The XML cache contains public product data only and is stored per website with autoload disabled. WP-Cron rebuilds hourly and schedules refresh after product/stock/tax/store changes; Google fetches separately. Anonymous requests never generate a feed. Changed, missing or more than two-hour-old snapshots return HTTP503 until refreshed; disabled or paused dependencies return404. No incomplete XML replaces a successful snapshot after a failed build.

This feed stage checks at most 5,000 published source product/variation records across the catalog, with 20 seconds and 8 MiB XML limits; filters do not remove this source-scan ceiling. Hidden, private, password-protected, virtual and downloadable products are excluded, as are backorders without a supported availability date. General products require an existing valid GTIN; products genuinely without a GTIN are outside this first scope. Base-store taxes are included except for US/CA. Active native sale prices are used as the current price. Dynamic regional/role pricing, multilingual/currency extensions, custom visibility and landing-page structured data need storefront checks. Catalog and free-offer modes pause the source.

[Google product data specification](https://support.google.com/merchants/answer/7052112?hl=en) · [GTIN and ISBN](https://support.google.com/merchants/answer/6324461?hl=en) · [Scheduled fetch](https://support.google.com/merchants/answer/14991445?hl=en)

The **Open complete XML preview** action opens the entire current snapshot as XML text in a new tab, even before public activation. Only authorized administrators can open it. Unsaved form values are not included; save and rebuild after product or configuration changes. Hyphens and whitespace in identifiers are removed before check-digit validation without modifying saved product data.

Menu and toolbar symbols use a visual selector with text labels, preserving existing values. The toolbar also offers book symbols. Hidden-menu explanations link directly to the responsible TfWC options. The settings overview adds selected contextual TfWC links with activation status. Native general product settings and email settings provide compact cross-references; each setting remains editable in its own module only.

With Product buyers enabled, the **Customer overview** supports inline product/variant search and a category filter including child categories. Results stay on the page and show units after quantity refunds, matching order counts and the last matching purchase separately. Date range, order status, minimum units and the usual customer/type filters refine the report. Processing and completed orders are included by default, ranked by highest unit count. Customer details continue to show the full order history. **Reset product filter** removes the purchase selection. Normal customer listing and product suggestions do not aggregate purchases. Limits are5,000 indexed source orders before date filtering,1,000 products per category,20seconds and20 customer groups per page. Matching orders remain accessible when no customer index entry exists. The general customer export action is hidden while purchase filtering is active to avoid suggesting an export with matching scope; existing separate purchase report exports remain available under Shop tools. Searching never contacts customers, sends coupons or changes orders.

The purchase selection remains visible as a compact filter bar: product/category above, followed by dates, status, minimum units and actions. **Help** shows or hides the full explanations by keyboard or click without collapsing the filters. Control heights and font sizes remain unchanged.
