# Tools for WooCommerce

[Deutsch](README-de.md)

![Tools for WooCommerce](docs/artwork/github-banner-en-1280x640.png)

Practical, modular WooCommerce tools for store owners, shop managers and site builders. Enable the modules that help with your everyday store work.

**Version 1.1.1 · WordPress 7.0+ · PHP 8.3+ · WooCommerce 11.1.2+**

Successfully tested with WordPress 7.2.

[Website](https://deckerwebplugins.com/en/plugins/tools-for-woocommerce/) · [Wiki](https://github.com/deckerweb/tools-for-woocommerce/wiki) · [User guide](https://github.com/deckerweb/tools-for-woocommerce/wiki/User-guide) · [Downloads](https://github.com/deckerweb/tools-for-woocommerce/releases)

[Installation](#section-0) · [Features](#section-1) · [Requirements and limits](#section-2) · [FAQ](#section-3) · [Screenshots](#section-4) · [Changelog](#section-5) · [About the project](#section-6) · [Help and security](#section-7)

## At a glance

A modular toolkit for everyday WooCommerce work. Simplify store administration, design emails, find customers and purchases, and set up notices, reports and product feeds. Built for store owners, shop managers and site builders. Enable the modules your store needs.

<a id="section-0"></a>

## Installation

1. Download the installable **tools-for-woocommerce-1.1.1.zip** from [Releases](https://github.com/deckerweb/tools-for-woocommerce/releases).
2. Upload it under **Plugins → Add New → Upload Plugin** and activate it.
3. Open **WooCommerce → Tools for WooCommerce**. Without WooCommerce, use **Settings → Tools for WooCommerce**.
4. Configure the required modules, preview where available, then enable and save deliberately.
5. Check a staging order, mail delivery and any builder-specific checkout before using new shop behavior.

Updates retain existing settings. For older Purify installations, deactivate the earlier plugin or snippet first; do not run both implementations together.

<a id="section-1"></a>

## Feature highlights

- **Simplify store administration:** Organize menus, reduce recommendations and reach important areas through QuickNav.
- **Design emails:** Edit presentation and copy, check previews and publish designs deliberately.
- **Understand customers and purchases:** Find buyers by product or category and compare purchased quantities and orders.
- **Use cart notices purposefully:** Set conditions, schedules and priorities, then preview the output.
- **Review store data:** Keep track of orders and stock, export filtered CSVs and print purchase reports.
- **Provide product data for Google:** Build an XML feed, check identifiers and inspect the complete output before enabling public access.

![Choose useful modules, then configure each separately.](docs/screenshots/en/modules.png)

Choose useful modules, then configure each separately.

![Edit an email draft beside its live preview.](docs/screenshots/en/email-designer.png)

Edit an email draft beside its live preview.

![Find product buyers directly in Customer overview.](docs/screenshots/en/inline-product-search.png)

Find product buyers directly in Customer overview.

The full [user guide](https://github.com/deckerweb/tools-for-woocommerce/wiki/User-guide) explains setup, daily use and limits. The [screenshot gallery](https://github.com/deckerweb/tools-for-woocommerce/wiki/Screenshots) shows the main features.

### All modules

- **Tidy shop.** Reduce recommendations and promotional clutter individually. Keep security notices, sales and payment gateways working.
- **Menus and QuickNav.** Arrange or hide shop menu items, separate shop work from management, and keep useful products, settings and favorites close.
- **Email Designer.** Choose a base style, edit branding and text, insert dynamic tags, preview desktop/mobile output and publish deliberately. WooCommerce still controls notification delivery.
- **Cart notices.** Create useful notices with conditions, dates and priorities. Preview a sample cart and show target progress without changing prices or shipping.
- **Customers and purchased products.** Find accounts or guests, open addresses and orders, and search directly for buyers of a product or category. Compare purchased units and matching orders.
- **Shop tools and reports.** Review older orders, inspect low stock, export filtered CSVs and save purchase reports as PDF through the browser print dialog.
- **Free products.** Guard zero-price physical orders or virtual downloads. Optional support information can link to an external page; it collects no payment.
- **Catalog mode and cart rules.** Present a catalog with a contact link, or set quantity/value limits for sales, including exactly one unit per order.
- **Google product feed.** Build a Google XML source for physical products, including Books identifiers. Check issues and the complete private XML before enabling public access.
- **Germanized PDF design.** Share branding with native template copies and inspect PDF previews. Requires the supported Germanized Pro/StoreaBill integration.
- **Settings transfer.** Export all TfWC settings or only the Email Designer. Imports require review; products, orders and WooCommerce setup are not included.

<a id="section-2"></a>

## Requirements and limits

All modules apply per website. Cart notices do not change prices, discounts or shipping methods. Free-offer and catalog modes need suitable products and WooCommerce configuration. Classic checkout fields and captions can differ in Blocks or builders.

Customer/purchase reports use native WooCommerce indexes and bound large queries; narrower filters may be needed. The Google source covers physical simple products and variations, manages no ads and does not guarantee Merchant approval. Germanized PDF actions require Germanized Pro 4.3.10+ with StoreaBill 3.7.3+ and the relevant native document feature.

Without compatible dependencies, dependent effects pause and saved values remain available.

<a id="section-3"></a>

## FAQ

### What does the plugin require?

WordPress 7.0+, PHP 8.3+ and WooCommerce 11.1.2+ for shop features. Without compatible WooCommerce, those features pause and safe TfWC configuration remains available.

### Can the store keep selling normally?

Yes. Modules are optional. Hiding an admin payment menu does not disable a payment gateway. Catalog mode and free-offer modes change purchasing deliberately and must be configured separately.

### Do cart notices grant a discount or free shipping?

No. They communicate existing conditions. Native free-shipping eligibility is shown only when supported conditions are unambiguous; unknown addresses or extension rules can prevent confirmation.

### Can I find buyers and export their purchases?

Yes. Customer overview has inline product/category filters. Separate purchase reports offer filtered CSV and a private print view for saving as PDF. Reports do not create invoices or contact customers.

### Why can a test email work while customer emails do not arrive?

The designer controls presentation, not WooCommerce notification switches. Check that the native email is enabled, uses HTML, is selected in the published design and has working WordPress mail delivery.

### Where do ISBN/EAN values come from?

Map the native product identifier or an explicit meta field/attribute. Hyphens and whitespace are removed for feed validation without changing saved products. Books need a valid edition-specific ISBN-13. Google approval is separate.

### What happens to addresses and data?

Single-site account address edits never rewrite past orders. Multisite displays this shop’s order addresses and blocks editing shared account addresses here. Deactivation retains data; settings remain on uninstall unless explicit deletion is selected. Products and orders remain untouched.

[Complete FAQ by topic](https://github.com/deckerweb/tools-for-woocommerce/wiki/FAQ)

<a id="section-4"></a>

## Screenshots

[Explore the main features](https://github.com/deckerweb/tools-for-woocommerce/wiki/Screenshots). All images use a neutral sample installation with fictional data.

<a id="section-5"></a>

## Changelog

### 1.1.1 — 2026-12-23

* **Improved:** Updated English and German banners, product summaries and feature highlights to reflect the modular toolkit.

### 1.1.0 — 2026-12-22

* **New:** Cart notices with conditions, scheduling, progress, sample previews and dynamic classic/block Cart and Checkout output.
* **New:** Customer overview with contact/address details and inline product/category purchase filters, unit counts and matching orders.
* **New:** Shop tools for product buyers, filtered CSV exports, printable purchase reports, order review and a shop summary with optional scheduled email.
* **New:** Google product XML feed with Books/general profiles, identifier checks, private complete XML preview and deliberate public activation.
* **New:** Germanized PDF design with shared branding, protected draft copies and separate native/design previews.
* **New:** Shop menu editor, QuickNav shortcuts and favorites, visual icon selectors and contextual settings links.
* **New:** Separate WordPress.com/Jetpack user-column, promotion and new-connection controls.
* **Improved:** Email design, sample/order previews, dynamic tags, delivery checks and supported PDF settings links.
* **Improved:** Consistent module layouts, compact customer filters, guided setup and clearer free-offer/catalog captions.
* **Fixed:** Prevented overlapping introduction text in supported Germanized emails using TfWC design.
* **Fixed:** Guest orders are included reliably in customer-list order metrics.
* **Fixed:** Changing the sample cart preview no longer marks unchanged notice settings as unsaved.
* **Fixed:** Abandoned writers no longer leave a permanent settings lock.
* **Fixed:** Feed generation reports success only after the complete snapshot has been stored and checked.
* **Fixed:** Email draft and publish actions require a current revision to prevent stale overwrites.
* **Fixed:** Multisite customer details use this shop’s order addresses and prevent editing shared account addresses.
* **Fixed:** Customer lists batch order metrics and report database limits instead of incomplete results.
* **Fixed:** PDF design saves verify all template parts together and protect interrupted drafts.

### 1.0.0 — 2026-11-13

* **New:** Email Designer with base styles, dynamic tags, branding, live previews and separate draft/publication controls.
* **New:** Tidy shop controls, free physical/download offers, catalog mode and cart/order rules.
* **New:** Shop settings overview with direct links and practical shop checks.
* **New:** Settings and email-design JSON transfer, optional support information and guarded uninstall cleanup.
* **Improved:** Website-local configuration and compatibility with supported WooCommerce workflows.

<a id="section-6"></a>

## About the project

Developed and published by David Decker – DECKERWEB. Focused cleanup tools have grown into a modular toolkit for everyday WooCommerce work.

<a id="section-7"></a>

## Help and security

[Issues](https://github.com/deckerweb/tools-for-woocommerce/issues) · [Discussions](https://github.com/deckerweb/tools-for-woocommerce/discussions) · [Security](SECURITY.md) · [Ko-fi](https://ko-fi.com/deckerweb) · [Newsletter](https://deckerwebplugins.com/newsletter/?source=tools-for-woocommerce&platform=github&lang=en)

© 2026 David Decker – DECKERWEB. Plugin: [GPL v2 or later](LICENSE).

Bundled third-party files retain their notices and licenses: [Lucide](assets/quicknav/LICENSE.txt), [DejaVu fonts](assets/fonts/LICENSE). WooCommerce and optional extensions are separate products.
