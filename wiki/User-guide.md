# User guide

[Deutsch](User-guide-de)

### Tidy shop


![Tidy shop](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/tidy-shop.png)


Reduce advertising recommendations, marketing/survey notes, onboarding tasks and review prompts individually. Defaults preserve regular purchases, gateways and admin entry points. Menu visibility is separate: hiding payment menus does not disable gateways. Customers and the shared WooCommerce app remain accessible.

Under **Tidy shop → Navigation**, you can split the WooCommerce menu. Orders, customers, available payments and subscriptions, analytics and products appear in the main menu. Shop settings, classic reports and other tools appear under Management.

### Email Designer


![Email Designer](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/email-designer.png)


Open the designer from the card above the TfWC settings tabs. Select an email template and a base style, insert dynamic tags in text fields and customize the header and footer under **Branding**. The preview uses sample data or order data depending on the template. Save the draft, check the desktop and smartphone previews and send a test email if needed. **Publish design** activates the design for the selected templates. WooCommerce still controls which notifications are enabled and when they are sent.

Under **Branding → Import from WooCommerce**, select saved colors, header logo, logo width, alignment and footer text to copy to the draft. The header and footer logos have separate widths. **Reset palette to base style** clears the draft’s color overrides. The preview shows the sender configured in WooCommerce. The address confirmation preview uses sample data. WooCommerce generates the confirmation link for actual notifications.

### WordPress integration

The WordPress command palette finds TfWC settings and the Email Designer when the corresponding menu is available to the signed-in account. Under **Tools → Site Health → Info**, the TfWC section lists versions, connection status, enabled shop features and whether an email design has been published.

### Transfer settings


![Transfer settings](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/transfer.png)


Under **Management → Transfer settings**, choose all TfWC settings, general settings only or Email Designer only. Paste the JSON in the destination installation and review the import. Check imported email designs in the designer before publishing them. Review logos and fixed links on the destination site. The designer offers cxThemes migration assistance when it detects a suitable source.

### Free offers


![Free offers](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/free-offers.png)


The Free offers preset has physical-shipping and download variants. Applying it deliberately replaces all plugin switches; Individual retains saved values. The admin name is editable for a material-distribution service, for example.

Physical products need explicit price 0, nonvirtual/nondownloadable product settings and a real free shipping method without conditions. Shipping lines and addresses are checked; phone and account settings remain. WooCommerce normally sets these orders to Processing until dispatch.

Downloads need price 0, virtual/downloadable flags and configured files. Native download administration remains accessible. WooCommerce handles completion, permissions and delivery. Configure protection, login requirements, download limits and expiry in WooCommerce. Free variants do not allow mixed carts.

### Voluntary support

Optionally enter donation/tip information and an external link. Classic shop, product, cart, checkout and order confirmation templates can display it. Native Cart/Checkout blocks also receive the selected notice; use `[twc_support_notice]` in a Shortcode block for custom layouts. The plugin collects no payment and adds no order fee.

### Catalog


![Catalog](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/catalog.png)


Catalog mode shows products but blocks new storefront purchases, including Store API purchases and administrators. Prices can remain visible or be hidden. An optional explanation and contact link can point to an existing contact page or inquiry form. Use `[twc_catalog_notice]` for custom layouts. No new inquiry form or archive is created. Existing orders and customer accounts remain. Clear page caches after switching modes.

### Cart Rules


![Cart Rules](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/cart-rules.png)


Enable cart and order limits. For exactly one copy, also select Exactly one item. This allows one unit in total and overrides the other quantity/value rules.

Alternatively set minimum/maximum total order quantity, minimum/maximum quantity per product or variation, quantity increment and minimum/maximum product value. Zero means no limit; increments start at 1. The same variation split into multiple cart rows is aggregated for product limits. Amounts use product value after discounts, excluding tax, shipping and fees, in the shop currency. Minimums apply at checkout; maximum quantities/increments also apply when adding/updating items. Native quantity inputs may reflect the chosen bounds.

### Multiple websites and data

Configuration is website-local, including network activation. JSON transfer includes only plugin settings, not WooCommerce setup, products or orders. Import replaces the current configuration and requires administrator access and nonce verification. Deactivation retains all data. Uninstall retains plugin settings by default; an opt-in per-site setting removes them. Products, orders and other plugins’ data are always retained.

Order rules apply to classic WooCommerce checkout and Store API. Admin imports, custom order APIs and subscription/bundle extensions are outside a general enforcement guarantee. Test complex composite products separately.

Company-field removal and modified checkout captions target classic checkout. Block fields/captions and custom builder layouts can require their own configuration. Third-party advertising and all remote requests are not globally blocked. Late failures introduced by other plugins can leave pending orders or reservations.

The add-on remains activatable without WooCommerce: dependent store features pause and the safe settings screen remains accessible. Check the requirements and module-specific limits before use.

### Germanized PDF design


![Germanized PDF design](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/pdf-design.png)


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

## Customer overview


![Customer overview](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/customers.png)


Enable Tools for WooCommerce → Modules → Customer overview. The workspace then appears in the WooCommerce submenu and QuickNav → Customers, including for shop managers with the required order permissions.

Search by name, email or city and filter accounts/guests. Choose visible columns; preferences stay in this browser for the current user. Click a name to open directly linkable details.

On single sites, choose Edit addresses for an account and explicitly save. This changes saved account addresses only, never past orders. Reload if another edit has occurred. Guest orders are grouped by billing email; this does not prove a shared identity. Guest addresses come from the latest accessible order, linked as their source. Correct an individual order using its order link.

The list uses WooCommerce’s native customer index, not a separate customer database. Missing entries may require updating native Analytics customer data. Disabling the module preserves customers, orders and addresses.

### Customer overview: sorting and editing

Click a column heading to sort the entire matching customer set; click again to reverse it. Arrows and the top sort controls show the same state. Order counts and latest-order dates are evaluated before pagination. Account and guest badges use muted blue and sand backgrounds as well as text labels. Customer and order rows have alternating, hover and keyboard-focus backgrounds.

Copy link visibly confirms success. When clipboard access is unavailable, a selectable field allows manual copying. Contact fields are labeled Email and Phone. Phone links normalize unambiguous German numbers when the billing country is Germany, preserving display text. Unclear numbers do not receive a guessed country prefix.

Save and Cancel remain accessible in a sticky action bar. Unsaved changes are indicated; discarding requires confirmation. Related short address fields share a row where space allows. Validation errors appear at the affected field and move keyboard focus there.

### Shipping navigation and settings sources

QuickNav → Shiptastic (Shipping) lists available native subpages, with bounded section lists at the third level. Missing/inactive extensions are not offered as available subpages. The shop settings overview labels each card with a package (WooCommerce standard) or puzzle (extension) source icon in its top-right corner; the tooltip is keyboard-accessible. Source refers to the card, not every link inside it.

## Manage shop menus

Open Tools for WooCommerce → Modules → Shop menus → Configure. This is a site-wide administrator configuration, not a user-profile setting. Scope covers WooCommerce menus, their registered children and TfWC-supported shop extensions; other WordPress menus are unchanged.

With split menus, assign entries to Shop, Management or Hidden. Analytics subviews may remain grouped under Analytics. Without split menus, the original parents remain; visibility and order within those parents still apply. Shop/Management assignments are remembered for later mode changes.

Drag entries or use Up/Down. Preview the resulting structure before saving. Source and purpose distinguish operational orders from analytics reports, and the original customer report from TfWC Customer overview. The TfWC settings entry remains available for recovery. Hiding here does not change page permissions, QuickNav or direct links.

Restore standard layout resets only this editor’s assignments, ordering and hidden entries. New entries use standard placement and are marked new when a custom layout exists. Unavailable extensions retain their preferences. Layout is included in TfWC settings JSON and follows the existing uninstall deletion preference.

Existing menu suppression in Tidy shop is retained. Suppressed/unregistered entries become available after changing those options, with a contextual notice when suppression is enabled. Those older options may also affect redirects; this new editor changes navigation only.

## System & Diagnostics

For administrators, the toolbar exposes registered WooCommerce status tabs, including System status, Tools, Logs and available extension tabs. Scheduled actions include another level of native filters, including Past-due. The shop overview provides the same destinations in a dedicated card.

The Toolbar & QuickNav module can separately disable this toolbar entry; the card remains available to administrators. Links open native views and never directly execute tools or scheduled actions. Existing target-page permissions are unchanged.

### Move and rename menu entries

With split menus, Shop and Management are separate drop areas. Drag a handle across the divider to change an entry’s destination; insertion markers show its position. Placement selectors and Up/Down buttons provide keyboard alternatives. Hidden entries live in a collapsible area. Without split menus, native menu areas are shown and entries can be reordered within their original area.

Use Rename to enter a custom label (up to 80 characters). It applies only to the left admin menu; page titles and the toolbar stay unchanged. The original name remains visible inside the rename area. Use original name clears the field. Changes apply only after Save shop menus. Restore standard layout also removes custom labels.

Reports grouped under Analytics follow the main Analytics entry into Shop or Management. Grouping does not change its destination area.

### Order data and address notices in email previews

Without saved permission to use real orders, previews use complete fictional names and addresses. Once enabled, users with the required permissions see the selected order’s available names, addresses and item/variation details. Missing required address fields are listed by name outside the email. These editor notices are not included in customer emails. Missing order values are neither filled in nor changed. Preview links remain inactive; preview requests do not send emails.

Use the return arrow next to Shop menus to open the module overview. Additional explanations are available under About menu management. When areas are suppressed by existing cleanup settings, a separate note links to those options.


### Customer and purchase report exports

Use **Export customers** in Customer overview to carry the current filters into the export form. **Export this customer** in a customer detail restricts the export to that identity. These exports contain customers with matching orders, not accounts with no matching purchases. Columns and help adapt to the selected template; each template retains its column selection while switching.

Product/customer purchase reports offer CSV for all filtered result groups, independently of the visible page. **Print / save as PDF** opens a private print view; use the browser print dialog to save a PDF. This is a report, not an invoice, and requires no invoice extension. No files containing customer data are stored on the server.

Shop tools separates setup from daily use: enable the desired tools, save, then use **Open tool**. Each tool explains its use case and has a return arrow to setup.


## Order review and guided setup

Open **Shop tools** and enable **Orders to review** to find older pending-payment, on-hold and processing orders. Set separate hour thresholds, save, then open the queue. It reads the 200 oldest candidates and shows up to 20 matches; the dashboard widget links to the full view. Age starts at order creation, or payment time for processing orders. Reasons and suggested review steps are advisory: the tool does not cancel orders, refund money, change stock or send messages. Processing alone does not establish whether an order has shipped.

**Cart Rules**, **Free offers** and **Catalog** use a shared setup pattern: configure, preview current form values, deliberately enable and save. Sample previews never save or activate settings. Cart-rule samples use the same checker as checkout; quantities are grouped by product or variant and amounts are after discounts, excluding tax/shipping/fees. The exactly-one option overrides the other limits. Native stock, payment, shipping and third-party restrictions can still apply. Cart notice previews explain the evaluated gates; a simulated notice is treated as enabled and never confirms actual free shipping.

Free modes support optional captions for zero-price products, product buttons and the classic checkout button. Blank fields retain existing captions; the checkout caption requires matching checkout texts. Catalog mode can replace hidden prices with a short text. Captions change presentation only. Blocks/builders may use their own labels; check actual storefront output.

## Google product feed


![Google product feed](https://raw.githubusercontent.com/deckerweb/tools-for-woocommerce/main/docs/screenshots/en/google-feed.png)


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


## Addresses, large lists and safe PDF drafts

In Multisite, addresses and phone numbers come from authorized orders in this shop. Shared account addresses cannot be edited here, including by super administrators. Authorized account address editing remains available on single sites; historical orders are unchanged.

Normal customer lists load order metrics in batches for the displayed page. Database limits produce an error instead of an incomplete list. Narrow large selections using search or purchase criteria where needed. Global order-count/date sorting still depends on the store data size.

PDF design saves verify the root template, first page and profile together. Failed saves are rolled back where possible. An interrupted, unverified draft is blocked from use and publication: create a fresh copy from the original template. Transactional template storage is required.
