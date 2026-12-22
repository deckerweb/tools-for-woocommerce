# Changelog

[Deutsch](Changelog-de)

### 1.1.0-rc.1 — 2026-12-22

* Fixed: Multisite customer details use shop order addresses and prevent editing shared account addresses.
* Fixed: Customer lists batch order metrics and report database limits instead of incomplete results.
* Fixed: PDF design saves verify all template parts together and protect interrupted drafts.

* New: Complete private XML preview of the current Google feed before public activation.
* New: Optional review queue for older pending, held and processing orders, with configurable thresholds and safe review steps.
* New: Google product XML source with identifier checks, product/category filters, preview, scheduled generation and explicit publication.
* New: Product buyer view with REST-powered order and customer links.
* New: Filtered order and customer CSV exports with selectable columns and protected text cells.
* New: Optional dashboard summary and explicitly activated daily/weekly summary emails.
* New: Optional cart notices with templates, conditions, scheduling, sample previews and classic/block Cart and Checkout output.

- **New:** Site-wide shop menu editor with Shop/Management assignment, hiding, ordering, source explanations and preview; also works without split menus.

- **New:** Administrator-only System & Diagnostics links, including native subpages and scheduled-action filters, with a separate toolbar toggle.

- **New:** Optional customer overview for accounts and guests, with configurable columns, address details, account address editing and direct order links.

- **New:** Optional Germanized PDF design with shared email branding, native draft copies, PDF preview and deliberate application for invoices, cancellations and packing slips.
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

- **Improved:** Menu editor with a consistent return arrow to the module overview, compact setup area and collapsible explanations.

- **Improved:** Email previews show complete fictional sample data or explicitly authorised order data; missing required address fields are identified only in the editor.

- **Improved:** Menu editor with separate drop areas, visible drag handles and insertion markers, clearer row backgrounds and custom labels for the left admin menu only.
- **Improved:** Stronger alternating and hover backgrounds in customer and order lists.
- **Improved:** Customer overview with sortable column headers, distinct account badges, phone links, copy confirmation and accessible sticky address save actions.

- **Improved:** Shiptastic subpages in QuickNav and source icons distinguishing standard and extension cards in the shop overview.
- **Improved:** QuickNav shows only populated order statuses with native counts and a shorter Shop settings label.

- **Improved:** Clear PDF preview and editing areas, explicit confirmations, native settings links and module placement below the Email Designer.
* Fixed: Save locks are released when the owning connection or process ends, preventing permanently blocked saves.
* Fixed: Feed XML and successful build status are saved together and verified before reporting success.
* Fixed: Saving and publishing email designs require a valid current revision.
* Fixed: Directly accessible admin workspaces show the correct page title without PHP warnings.
- **Fixed:** Empty native menu entries are skipped without PHP warnings.

- **Fixed:** Germanized salutations no longer contain a dangling space before the comma.
- **Fixed:** Grouped Analytics reports retain the chosen menu area and correctly highlight Analytics when placed under Management.

- **Fixed:** Changelog categories consistently follow the prescribed order.

- **Fixed:** Preserve packing-slip email designs across Germanized Pro 4.x/5.x and resolve relocated shipment settings through the native API.

### 1.0.0 — 2026-11-13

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

