# FAQ by topic

[Deutsch](FAQ-de)

## Setup and everyday work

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

## Design, data and extensions

### Do changes to a draft affect published emails?

No. Save and preview first; publish deliberately for selected templates. Test sends use WordPress mail and do not activate WooCommerce notifications.

### Does exporting create invoices?

No. CSV and print/PDF purchase reports are operational reports. Native invoice extensions continue to own invoice numbering and finalization.

### Is the feed public as soon as I configure it?

No. Save and build first, inspect the private complete XML, then explicitly enable public access. A settings import disables publication again.

### Can free downloads and shipped products be mixed?

Free-offer variants are separate. Normal order mode retains WooCommerce’s regular product behavior.

### Can I extend QuickNav links?

The tfwc_quicknav_products_links and tfwc_quicknav_taxonomies_links filters accept uniquely keyed entries with a plain label, same-site absolute URL and required capability. The destination must enforce its own permissions.
