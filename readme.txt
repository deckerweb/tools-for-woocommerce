=== Tools for WooCommerce ===
Contributors: deckerweb
Tags: woocommerce, catalog, cart, checkout, cleanup
Requires at least: 7.0
Tested up to: 7.1.4
Requires PHP: 8.3
Stable tag: 1.1.0-rc.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce tools for a calmer store, free offers, catalog mode and cart rules.

== Description ==

Plugin website
https://deckerwebplugins.com/en/plugins/tools-for-woocommerce/

Tools for WooCommerce adds a calmer workspace and clearly configurable store features to WooCommerce. Regular sales, free offers, a presentation catalog and order limits can be configured for each store.

* Reduce advertising and recommendations while retaining important notices.
* Guard free physical orders or virtual downloads.
* Optional voluntary donation/tip information with an external link.
* Present products as a catalog with a contact link.
* Enforce exactly one item or flexible minimum/maximum rules.
* Website-local settings, previous configuration support and JSON transfer.

Optional Germanized PDF design: share branding with email drafts and apply it to native invoice, cancellation and packing-slip template copies. Requires Germanized Pro 4.3.10+ / StoreaBill 3.7.3+; actions pause without them. Original templates and archived PDFs are preserved.

== Installation ==

1. Use PHP 8.3+, WordPress 7.0+ and WooCommerce 11.1.2+.
2. Deactivate a previous cleanup snippet or the earlier Purify WooCommerce test build.
3. Upload the ZIP through Plugins → Add New → Upload Plugin and activate it.
4. Open WooCommerce → Tools for WooCommerce. Without active WooCommerce, find it under Settings; store features pause while configuration remains available.
5. Apply a suitable starting point, then save individual adjustments.

When manually switching to the new plugin folder, previous website settings are read until a new configuration is saved. Products and orders are not migrated. Do not run the old and new implementations together.

== Frequently Asked Questions ==

= Can the store still sell normally? =
Yes. Tidy shop retains regular sales and gateways.

= How do I allow exactly one book or item? =
Enable Cart Rules and select Exactly one item. One unit in total is allowed.

= Are donations charged at checkout? =
No. The notice is voluntary information; an optional link leads to an external support service.

= Can free downloads and shipped products be mixed? =
Free variants are separate. Regular order mode retains WooCommerce functionality.

= Does the catalog provide an inquiry form? =
It provides a configurable link to an existing contact page or form.

= What happens on uninstall? =
The new build reads the old configuration until new settings are saved. Deactivate the previous plugin and snippet first.
Settings remain by default. Only the opt-in deletion setting removes this plugin’s website configuration; products and orders remain.


= Can I disable WordPress.com and Jetpack integration? =
Tidy shop provides three separate, off-by-default controls: hide the WordPress.com user column, suppress supported Jetpack promotions and connection invitations, and prevent new site registrations, account links and reconnections. The promotions option also removes the Jetpack promotional tooltip from the user list. Security and connection errors and connection management remain visible.
Existing tokens and connections are neither deleted nor disconnected. Blocking new connections does not shut down all existing connected services. WooPayments, Shipping, Tax, Google for WooCommerce and the app may need connection access for setup or reconnection. The separate WooCommerce.com connection for extension updates is unaffected. Settings apply to the current site; turning the switch off or deactivating TfWC restores access.

== Changelog ==

= 1.1.0-rc.1 — 2026-12-22 =

* Fixed: Multisite customer details use shop order addresses and prevent editing shared account addresses.
* Fixed: Customer lists batch order metrics and report database limits instead of incomplete results.
* Fixed: PDF design saves verify all template parts together and protect interrupted drafts.

* New: Complete private XML preview of the current Google feed before public activation.
* New: Optional review queue for older pending, held and processing orders, with configurable thresholds and safe review steps.
* New: Google product XML source with identifier checks, product/category filters, preview, scheduled generation and explicit publication.
* New: Product buyer view with REST-powered order and customer links.
* New: Filtered order and customer CSV exports with selectable columns and protected text cells.
* New: Optional dashboard summary and explicitly activated daily/weekly summary emails.
* New: Optional cart notices with six templates, cart conditions, scheduling, sample previews and dynamic classic/block Cart and Checkout output.

* New: Site-wide shop menu editor with Shop/Management assignment, hiding, ordering, source explanations and preview; also works without split menus.

* New: Administrator-only System & Diagnostics links, including native subpages and scheduled-action filters, with a separate toolbar toggle.

* New: Optional customer overview for accounts and guests, with configurable columns, address details, account address editing and direct order links.

* New: Optional Germanized PDF design with shared email branding, protected native draft copies, PDF preview and deliberate application for invoices, cancellations and packing slips.
* New: Separate controls for the WordPress.com user column, Jetpack connection promotions and preventing new connections, while preserving WooCommerce.com updates.

* New: See configured WP Overnight PDF attachments in the Email Designer and open PDF document settings from the shop overview.

* New: QuickNav provides order status filters and shortcuts for viewing and editing shop pages.

* New: QuickNav with Lucide icons, a customizable toolbar entry, important products, and grouped shop and extension links.
* New: WooCommerce QuickNav and per-site favorites.
* New: Recovery email branding and sample preview.

* New: Payment-state previews, order item display options and order number lookup.
* New: Decorator migration report for published mail settings and draft import.

* Improved: Slimmer, always-visible product buyer filters with shorter labels, compact actions and accessible help.
* Improved: Inline product and category filtering in the customer overview, with purchased units, matching orders, quantity ranking and date/status filters without leaving the page.
* Improved: Clearer tool setup and disclosure spacing, visual menu icon selection and book symbols for the toolbar.
* Improved: Direct links to menu hiding options and restrained, clearly identified TfWC cross-references in the settings overview and WooCommerce settings.
* Improved: Guided sample previews and understandable condition explanations without saving or activating settings.
* Improved: Optional zero-price product and classic checkout captions and catalog price replacement text.
* Improved: Consistent shop tool setup, return navigation, spacing and compact footer links.
* Improved: Product search by name or SKU and purchase reports with separate units and order counts in both directions.
* Improved: Customer and purchase exports with contextual columns and a browser print view for saving PDF reports.
* Improved: Cart notices support progress bars, target messages and conservative native free-shipping eligibility.
* Improved: Menu editor with a consistent return arrow to the module overview, compact setup area and collapsible explanations.

* Improved: Email previews show complete fictional sample data or explicitly authorised order data; missing required address fields are identified only in the editor.
* Improved: Menu editor with separate drop areas, visible drag handles and insertion markers, clearer row backgrounds and custom labels for the left admin menu only.

* Improved: Stronger alternating and hover backgrounds in customer and order lists.

* Improved: Customer overview with sortable column headers, distinct account badges, phone links, copy confirmation and accessible sticky address save actions.

* Improved: Shiptastic subpages in QuickNav and source icons distinguishing standard and extension cards in the shop overview.

* Improved: QuickNav shows only populated order statuses with native counts and a shorter Shop settings label.

* Improved: Clear PDF preview and editing areas, explicit confirmations for design replacement, native Germanized settings links and PDF module placement below the Email Designer.

* Improved: QuickNav has a dedicated page for personal menu favorites and can open product pages and previews in a new tab.
* Improved: Compact, searchable QuickNav favorites and nested settings links for WooCommerce, Germanized, and PDF invoices.
* Improved: Modules and Management separate configuration from settings transfer.
* Fixed: Save locks are released when the owning connection or process ends, preventing permanently blocked saves.
* Fixed: Feed XML and successful build status are saved together and verified before reporting success.
* Fixed: Saving and publishing email designs require a valid current revision.
* Fixed: Directly accessible admin workspaces show the correct page title without PHP warnings.
* Fixed: Empty native menu entries are skipped without PHP warnings.
* Fixed: Germanized salutations no longer contain a dangling space before the comma.
* Fixed: Grouped Analytics reports retain the chosen menu area and correctly highlight Analytics when placed under Management.
* Fixed: Changelog entries consistently follow New, Improved, Fixed, Misc order.
* Fixed: Preserve packing-slip email designs across Germanized Pro 4.x/5.x and resolve relocated shipment settings through the native API.
* Fixed: QuickNav and the shop overview preserve the active settings section when reading navigation links, keeping WooCommerce settings pages visible.
* Fixed: WordPress.com connection restrictions also cover REST routes with different letter casing.
* Fixed: QuickNav uses native toolbar colors for the main icon and muted, consistently aligned submenu icons.

= 1.0.0 — 2026-11-13 =

* New: Shop settings overview with direct links and checks for shop pages and shipping zones.
* New: Email Designer with nine base styles, dynamic tags and support for Germanized templates.
* Improved: Purchase, coupon and order status checks, plus split admin navigation.
* Improved: Import WooCommerce branding into a draft and save preview preferences persistently.
* Fixed: Handle failed and overlapping writes when saving or importing settings.
* Fixed: Add missing German labels to the settings overview.

= 0.3.0 — 2026-11-10 =
* New: Download diagnostics on orders, a free-offer check and delivery status in the Email Designer.
* New: Optional support messages in free completion emails, product details in catalog inquiries, and printable packing lists.
* New: Transfer all settings, general settings or the Email Designer separately. Review imports before applying them.
* New: Bring supported cxThemes texts and branding into a draft and review individual email previews before publishing.
* New: Catalog mode with optional hidden prices, an explanatory message and a contact link.
* New: Cart Rules for exactly one item, minimum/maximum quantities, product values and quantity increments.
* New: Optional voluntary support messages for free physical products and downloads.
* New: Settings export/import and opt-in deletion of website settings.
* Improved: Renamed to Tools for WooCommerce with a new plugin folder, textdomain and code prefixes; earlier settings remain readable.
* Improved: Updated shared update and plugin-library components; requires PHP 8.3.
* Fixed: Preserved regular sales by default and displayed one settings-save confirmation.

= 0.2.0 — 2026-10-06 =
* New: Tidy shop, Free offers and Individual presets, with separate physical-shipping and download variants.
* Improved: Separate advertising, admin screens, names, icons and order boxes; preserve earlier configuration.
* Improved: Validate free-product types, configured downloads, shipping and nonzero fees.

= 0.1.0 — 2026-10-06 =
* New: Reversible WooCommerce cleanup and guarded free physical orders.
* New: Site settings, optional classic checkout text and shared deckerweb integrations.
