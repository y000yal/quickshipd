=== QuickShipD - Estimated Delivery Date for WooCommerce ===
Contributors: y0000el
Tags: estimated delivery date, delivery date, estimated delivery, delivery time, order cutoff
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
WC requires at least: 7.0.2
WC tested up to: 10.9.4
Stable tag: 1.0.11
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
 
Estimated delivery date for WooCommerce. Show delivery date, estimated delivery, delivery time & order cutoff on product, cart & checkout.
 
== Description ==
 
Add an estimated delivery date to your WooCommerce store with clear, accurate shipping estimates.
 
[QuickShipD](https://quickshipd.com/) is a powerful yet lightweight WooCommerce shipping and delivery date plugin that helps you show **estimated delivery dates, shipping timelines, and order cutoff time** directly on your store. Instead of leaving customers guessing, you can display messages like:
 
* "Get it by Tue, Apr 22"
* "Arrives Apr 21 - Apr 23"
* "Order within 5h 30m 23s for same-day dispatch"
 
This improves transparency, builds trust, and helps customers make faster buying decisions.
 
https://youtu.be/bjN8RIzE6SY
 
Whether you run a dropshipping store, local delivery business, or standard WooCommerce shop, QuickShipD makes it easy to **add delivery date functionality without coding or complex setup**.
 
Set your delivery rules once and automatically show an accurate WooCommerce delivery date across product pages, cart, and checkout.
 
= Key Features =
 
= Estimated Delivery Dates =
 
Show an estimated delivery date based on your shipping schedule:
 
* Minimum and maximum delivery days
* Automatic business day calculations
* Clean delivery date ranges
 
Example:
 
"Get it Tue, Apr 22 - Wed, Apr 23"
 
QuickShipD automatically calculates the delivery date estimate based on your configured delivery schedule.
 
= Shipping-Aware Estimates =
 
Delivery dates update based on the selected shipping method:
 
* Standard shipping
* Express shipping
* Variable delivery speeds
 
Customers instantly see faster delivery options when switching methods, helping provide a more accurate WooCommerce delivery date for their selected shipping option.
 
= Countdown Timer (Order Cutoff) =
 
Create real urgency with a live timer:
 
* "Order within Xh Ym Zs"
* Based on your actual cutoff time
* Updates in real time
 
= Display Across Your Store =
 
Control where your estimated delivery date appears:
 
* Product pages
* Cart (per item)
* Checkout
* Order emails
* My Account
 
Maintain delivery visibility throughout the buying journey.
 
= Smart Holidays & Non-Dispatch Days =
 
Handle real-world shipping constraints automatically:
 
* Exclude weekends or any other custom non-dispatch days
* Add single dates or same-year date ranges with date pickers
* Mark holidays to repeat every year
* Ensure delivery dates remain accurate without manual updates
 
No need to constantly adjust your schedule - QuickShipD handles it for you.
 
= Custom Text & Styling =
 
Match delivery messages to your store design:
 
* Custom text templates such as "Get it by {date}"
* Flexible date formats
* Color and style controls
 
No coding required.
 
= How It Works =
 
QuickShipD uses a simple setup system:
 
1. Install and activate the plugin
2. Set delivery days and cutoff time
3. Choose where to display delivery dates
4. Save your settings
 
Your estimated delivery date will appear automatically across your selected WooCommerce pages.
 
= Easy Setup & Management =
 
Manage your delivery settings without complexity:
 
* Update delivery schedule anytime
* Adjust cutoff times easily
* Enable or disable display per page
* Clean interface focused on quick setup
 
No technical knowledge required.
 
= What You Can Do with QuickShipD =
 
QuickShipD is designed for practical WooCommerce use cases:
 
* Show an estimated delivery date on product pages -> help customers decide faster
* Add urgency with a countdown timer -> increase conversions
* Display delivery information in cart and checkout -> maintain trust
* Set realistic delivery ranges -> provide a more accurate delivery date estimate
* Automatically handle holidays and non-working days -> keep estimates accurate
 
= Who Is It For? =
 
QuickShipD is ideal for:
 
* WooCommerce store owners
* Dropshipping businesses
* Stores with variable delivery times
* Local delivery businesses
* Anyone wanting to improve conversions with better delivery visibility
 
= Why Delivery Dates Matter =
 
When customers don't know when their order will arrive, they hesitate.
 
QuickShipD helps you:
 
* Reduce cart abandonment
* Build trust with clear delivery expectations
* Improve conversion rates
* Provide a better shopping experience
* Give customers a clear estimated delivery date before they complete their purchase
 
= Built for WooCommerce =
 
* Designed specifically for WooCommerce
* Works with product, cart, and checkout pages
* Compatible with modern WooCommerce setups
* Lightweight and performance-friendly
 
= AI & MCP Ready =
 
On WordPress 6.9 and later, QuickShipD registers abilities that AI assistants and MCP clients can discover and call:
 
* Get the estimated delivery date for a product or variation
* Read and update store-wide delivery settings
* Read and update per-product delivery overrides
 
Settings abilities require the same permissions as the admin screens.
 
= Video Tutorial =
 
Watch the QuickShipD setup and walkthrough video:
 
https://youtu.be/bjN8RIzE6SY
 
== Installation ==
 
1. Install and activate **WooCommerce** (this plugin depends on it). If WooCommerce is not installed, WordPress will prompt you to install it when you activate QuickShipD.
2. Install **QuickShipD**: upload the `quickshipd` folder to `/wp-content/plugins/`, or install from the plugin zip via **Plugins → Add New → Upload Plugin**.
3. Activate **QuickShipD** through the **Plugins** screen.
4. Go to **WooCommerce → QuickShipD** and set your minimum/maximum delivery days, cutoff time, and any holidays or excluded weekdays.
 
== Frequently Asked Questions ==

= Can I show the soonest delivery date on product pages? =

Yes. Under WooCommerce → QuickShipD → Display → Product delivery date, choose Soonest date, Latest date, or Delivery range. This applies to product pages, variations, and shop estimates. Cart and checkout follow the selected shipping method.

Enable Use fastest available shipping to calculate the product estimate from eligible WooCommerce shipping rates for one unit and the customer destination. Local pickup is excluded. If the destination is unknown or no shipping rates are available, store and product delivery settings are used. Rates can change with quantity, coupons, and the final cart. The live admin preview uses your timing settings because it has no product or customer destination.

 
= Does QuickShipD work without WooCommerce? =
 
No. QuickShipD is built only for WooCommerce. It declares WooCommerce as a required plugin (WordPress 6.5+). If WooCommerce is inactive, QuickShipD shows an admin notice with a link to install WooCommerce and does not load its storefront features.
 
= Is there a shortcode? =
 
Yes. `[quickshipd]` renders the estimate wherever you place it, which is useful for Elementor, Divi, and other builders that do not fire the standard WooCommerce hooks.
 
Without `product_id` it needs a product in context, so it works on product pages, in a builder's product template, and inside product loops. On a normal page, post, or widget there is no product to read and it prints nothing, so pass one: `[quickshipd product_id="123"]`. Add `context="shop"` for the compact style with no countdown. The Help tab in the plugin settings has the full table.
 
= Can I keep the estimate out of order emails? =
 
Yes. Go to **WooCommerce → QuickShipD → Display → Orders & Emails**. Turn off "Save on the order" to store nothing at all, or leave it on and untick individual emails under "Show in these emails". Developers can also use the `quickshipd_save_order_item_date` and `quickshipd_show_in_email` filters.
 
= Does QuickShipD work with WooCommerce Blocks (block-based checkout)? =
 
Yes. The delivery estimate and countdown appear in the order summary of both the Cart and Checkout blocks, and update when the shipping method or address changes.
 
= Does it slow down my store? =
 
No. The delivery date is calculated in PHP on page load — no external API calls, no database queries beyond standard wp_options reads. Frontend assets (CSS + JS) are under 2 KB combined and are only loaded on pages where the delivery estimate is shown.
 
= Can I show a single estimated delivery date instead of a range? =
 
Yes — set Min delivery days and Max delivery days to the same value in **WooCommerce → QuickShipD → Delivery**. The plugin automatically switches to the single-date template ("Get it by {date}").
 
= How does QuickShipD calculate the delivery date estimate? =
 
QuickShipD calculates the delivery date estimate using your delivery days, shipping method, cutoff time, holidays, and non-dispatch days.
 
= How do I add public holidays? =
 
Go to **WooCommerce → QuickShipD → Delivery → Holidays**. Add a **single date** or a **date range** with the date pickers, optionally enable **Repeats every year** for annual holidays, then click Add. Ranges must stay within the same calendar year.
 
= How can I customize the estimated delivery date wording? =
 
Yes — go to **WooCommerce → QuickShipD → Style → Text Templates**. Three templates are available: single-date text, date-range text, and countdown text. Each supports simple placeholders: `{date}`, `{start}`, `{end}`, `{countdown}`.
 
= Can I disable the estimate for a specific product? =
 
Yes — open the product in the WooCommerce product editor, go to the **Shipping** tab, and check "Disable delivery estimate for this product". You can also set per-product minimum/maximum days in the same tab.
 
= Does it support variable products? =
 
Yes. The delivery date is hidden until a variation is selected; then a lightweight AJAX request fetches the correct estimate for that variation. Minimum and maximum days set on the parent product apply to all its variations.
 
= Does QuickShipD work with AI assistants and MCP? =
 
Yes, on WordPress 6.9 or later. QuickShipD registers its abilities with the WordPress Abilities API, so MCP clients can read delivery estimates and manage settings. Changing settings requires the WooCommerce shop manager capability.
 
= How do I set up same-day delivery? =
 
Set **Minimum delivery days** to 0 in **WooCommerce → QuickShipD → Delivery**, and set the **Order cutoff time** to your last dispatch run of the day. Delivery days are counted after dispatch, so 0 means the parcel arrives on the day it goes out. Use 0 and 0 for a single same-day date, or 0 and 1 if a late order might slip to tomorrow. Orders placed after the cutoff, or on a non-dispatch day, automatically move to the next dispatch day.
 
= Does the countdown use JavaScript? =
 
Yes — a small vanilla JS script (no jQuery) ticks the countdown every second and hides it when it reaches zero. If JavaScript is disabled, the static delivery date text remains visible; only the countdown is affected.
 
= The estimate is printing on my packing slips or PDF invoices =
 
PDF invoice and packing slip plugins read the order line meta directly, so unticking an email under **WooCommerce → QuickShipD → Display → Orders & Emails** will not remove it from a printed slip. Turn off **Save on the order** to stop storing it altogether, or use the `quickshipd_save_order_item_date` filter to skip it for specific orders. Existing orders keep whatever they were given at checkout.
 
= Will QuickShipD add nag banners or notices asking me to upgrade? =
 
No. QuickShipD will always have a complete free version.
 
= Is it GDPR/CCPA compliant? =
 
Yes. QuickShipD makes no external HTTP requests, stores no personal data, and sets no cookies.
 
= I changed the timezone in WordPress settings but dates are wrong. =
 
QuickShipD reads the WordPress timezone setting (Settings → General) and uses it for all calculations. After changing your timezone, you may need to clear any page-caching plugins.
 
= Does it work with multi-currency / multi-language plugins? =
 
The plugin uses WordPress's `date_i18n()` function, so day and month names are automatically translated to your active locale. It is compatible with WPML, Polylang, and similar translation plugins.
 
== Screenshots ==
 
1. **Product page** — estimated delivery date with optional countdown timer below the Add to Cart button.
2. **Admin settings — Delivery tab** — minimum/maximum days, cutoff time, excluded weekdays, and holiday management.
3. **Cart page** — per-item estimated delivery dates displayed as a cart item data row.
4. **Shipping method integration** — QuickShipD minimum/maximum day fields added to a flat rate shipping method instance inside WooCommerce Shipping Zones.
 
== Changelog ==
 
= 1.0.11  - 13/12/2026 =
* Fix     - "Est. Delivery:" label left without a date in the classic cart and checkout.
* Tweak   - CartFlows checkout on phones shows the delivery estimate and countdown below the shipping section.
* Tweak   - Loading placeholder for that estimate while the shipping method or address updates.

= 1.0.10  - 07/12/2026 =
* Feature - Order countdown and delivery estimate in the cart and checkout summary, for both block and classic layouts.
* Tweak   - Per-item delivery date is hidden in cart and checkout when every item shares the same date.
* Tweak   - Loading placeholder in the block summary while the shipping method or address updates.

= 1.0.9   - 20/11/2026 =
* Fix     - Per-product minimum and maximum delivery days ignored on variable products.
* Feature - Abilities API support so AI assistants and MCP clients can read estimates and manage settings.
 
= 1.0.8   - 05/10/2026 =
* Feature - Choose soonest, latest, or range delivery dates on product and shop pages.
* Feature - Estimate product delivery using the fastest shipping rate available for the customer.
* Tweak   - Product countdown dates and live previews follow the selected delivery date display.
* Tweak   - Show a shorter shipping note only when fastest shipping is enabled.
* Tweak   - Help tab explains product date options, shipping availability, and fallback estimates.

= 1.0.7   - 11/09/2026 =
* Fix     - Countdown timer ran faster the more variations a shopper selected, skipping seconds on variable products.
* Fix     - Switching variations quickly could leave the delivery date of the previous variation on screen.
* Fix     - Selecting a variation requested the delivery date twice.
* Fix     - Checkout loading placeholder could stay on screen when the shipping method was reselected or the checkout refresh failed.
* Fix     - Checkout loading placeholder stopped appearing after the first checkout refresh on the classic checkout.

= 1.0.6   - 19/08/2026 =
* Fix     - Per shipping method delivery days ignored on the storefront. Introduced in 1.0.5.
* Feature - Control whether the estimate is saved on orders, and which emails show it.
* Feature - Filters `quickshipd_save_order_item_date` and `quickshipd_show_in_email`.
* Feature - Help tab rebuilt, with a same-day delivery guide and more troubleshooting.
* Tweak   - Non-dispatch days and email chooser are now multi-selects.
* Fix     - Admin styles now load after WooCommerce's.
* Fix     - Help tab Copy buttons failed silently on http admin.
 
= 1.0.5   - 17/08/2026 =
* Feature - `[quickshipd]` shortcode works anywhere, supports `product_id` and `context`.
* Feature - Help tab added to settings.
* Fix     - Orders on non-dispatch days now estimate from dispatch day.
* Fix     - Styles/scripts load only where estimate displays.
* Fix     - Icons keep size even if stylesheet missing.
* Fix     - Countdown timer does not run on non-dispatch days, or after cutoff in preview.
* Tweak   - "Exclude weekends" merged into "Non-dispatch days", with auto-migration.
* Tweak   - Only calculator/display code loads on storefront.
 
= 1.0.4   - 14/08/2026 =
* Fix     - Delivery dates showed one day early on sites in UTC+ timezones.
* Fix     - Uninstall now removes the style options and shipping method overrides it previously left behind.
 
= 1.0.3   - 04/08/2026 =
* Feature - Delivery estimate now shows in order emails, admin orders, and My Account.
 
= 1.0.2   - 04/08/2026 =
* Feature - Holidays UI: add single dates or same-year ranges with optional yearly recurring (replaces textarea).
* Fix     - Live admin preview now respects holidays and excluded weekdays.
 
= 1.0.1   - 08/07/2026 =
* Fix     - Exclude weekends and non delivery days data not saving.
 
= 1.0.0   - 08/07/2026 =
* Initial release.
* Declares **WooCommerce** as a required plugin (`Requires Plugins: woocommerce`). Requires **WordPress 6.5+** so the dependency UI is available.
* Product page, cart, and checkout display.
* Countdown timer (vanilla JS, no jQuery).
* Shipping method–aware delivery dates (free tier differentiator).
* Per-product min/max days and disable flag.
* Recurring yearly holiday support.
* Custom excluded weekdays.
* Order cutoff time with hour and minute precision.
* Live admin preview.
* Full REST API endpoint.
* HPOS and block checkout compatibility declarations.
* WordPress.org–compliant: no tracking, no external requests, GPLv3 or later.
 
== Upgrade Notice ==
 
= 1.0.11 =
Fixes an empty "Est. Delivery:" label in cart and checkout, and shows the countdown outside the collapsed order summary on CartFlows mobile checkout.

= 1.0.10 =
Adds the order countdown to the cart and checkout, including block layouts. It follows your existing countdown, cart and checkout settings.

= 1.0.9 =
Fixes per-product delivery days being ignored on variable products. Adds AI abilities for WordPress 6.9+. Recommended for all users.

= 1.0.8 =
Adds soonest and latest product date options and optional fastest available shipping estimates. Existing settings keep the delivery range; enable the new options on the Display tab.

= 1.0.7 =
Fixes the countdown timer skipping seconds on variable products, and a stuck loading placeholder at checkout. Recommended for all users.

= 1.0.6 =
Fixes per shipping method delivery days being ignored on the storefront in 1.0.5. Adds control over the estimate on orders and emails. Update as soon as you can.
 
= 1.0.5 =
Fixes delivery dates being a day early for orders placed on days you do not dispatch on. Adds the `[quickshipd]` shortcode for page builders, and fixes missing styles outside the standard WooCommerce pages. "Exclude weekends" is merged into "Non-dispatch days". Recommended for all users.
 
= 1.0.4 =
Fixes delivery dates showing one day early on sites in UTC+ timezones. Recommended for all users.
 
= 1.0.3 =
Adds the delivery estimate to order emails, admin orders, and My Account.
 
= 1.0.2 =
Adds the holidays date picker with yearly recurring ranges. Recommended for all users.
 
= 1.0.1 =
Fixes weekend / non-delivery-day settings not saving. Recommended for all users.
 
= 1.0.0 =
Initial release. No upgrade needed.