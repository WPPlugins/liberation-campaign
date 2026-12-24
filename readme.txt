=== Liberation Campaign ===
Contributors: liberationtekdev
Tags: email, smtp, transactional email, newsletter, woocommerce
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Send your site's emails through Liberation Campaign, and add newsletter signup forms and a WooCommerce checkout opt-in for your Campaign lists.

== Description ==

Liberation Campaign is the email marketing platform from Liberation Technology Services. This plugin connects your WordPress site to your Liberation Campaign account.

**Site emails (transactional email)**

* Sends every email your site creates through your Liberation Campaign account instead of the web server: WooCommerce order and account emails, password resets, contact form notifications and anything else that uses `wp_mail()`.
* Emails are sent from your own domain, using the sending setup already in place for your Campaign account.
* Supports HTML and plain-text emails, Reply-To, CC, BCC and attachments (up to 10 MB per email).
* Optional fallback to the site's normal mail method if Campaign can't be reached.
* Test email button and a log of recent errors.

**Signup forms**

* "Liberation Campaign Signup Form" block and `[liberation_campaign_form]` shortcode.
* Adds new subscribers straight to the Campaign list you choose. Confirmation emails follow your list's own settings.
* Spam protection with a hidden honeypot field and signed list IDs.

**WooCommerce checkout opt-in**

* Adds a "subscribe" checkbox to the classic checkout and the block checkout.
* Customers who tick it are added to your chosen list once their order is paid or on hold.

A Liberation Campaign account is required. [Learn more about Liberation Campaign](https://liberationtek.com/email-marketing-platform/).

== External services ==

This plugin connects to the Liberation Campaign API, provided by Liberation Technology Services, at `https://liberationtekcampaign.com/api` (or the API URL entered on the settings screen). It needs the API to do its job: nothing is sent until you enter your own API key on the Settings > Liberation Campaign screen.

What is sent, and when:

* **Site emails** (only when "Send all site emails through Liberation Campaign" is turned on): each time your site sends an email, the recipient's name and email address, the sender name and address, Reply-To, the subject, the message body and any attachments are sent to the API so the email can be delivered.
* **Signup forms**: when a visitor submits a signup form, the email address and first name they entered are sent to the API to add them to your list.
* **WooCommerce checkout opt-in** (only when turned on): when a customer who ticked the checkbox has a paid or on-hold order, their billing email, first name and last name are sent to the API to add them to your list.
* **Settings screen**: when an administrator opens the settings screen, the plugin asks the API for the names of the account's lists.

Your API key is sent with every request so the API knows which account it is for.

Liberation Technology Services [Terms of Service](https://liberationtek.com/policies/terms-of-service/) and [Privacy Policy](https://liberationtek.com/policies/privacy-policy/).

== Installation ==

1. Install and activate the plugin.
2. In your Liberation Campaign account, open **API Keys** and create a key.
3. In WordPress, go to **Settings > Liberation Campaign**, paste the key and save.
4. To send your site's emails through Campaign: tick **Send all site emails through Liberation Campaign**, enter a From email at your Campaign sending domain, save, and use **Send a test email**. Turn off any other SMTP or email-sending plugin (including the "send all site emails" option of newsletter plugins).
5. For signup forms: choose a default list, then add the **Liberation Campaign Signup Form** block or the `[liberation_campaign_form]` shortcode to a page.
6. For WooCommerce: tick **Show a subscribe checkbox at checkout** and choose the list.

== Frequently Asked Questions ==

= Do I need a Liberation Campaign account? =

Yes. The plugin connects your site to your own account. Your domain must be set up for sending in your account first; Liberation Technology Services support does this with you when your account is created.

= Can I keep my other SMTP plugin? =

Only one plugin should send your site's emails. Turn off the other plugin's sending (or deactivate it) before turning on **Send all site emails** here.

= How quickly are site emails delivered? =

Emails are queued in your Campaign account and usually go out within a minute or two. New accounts go through a warm-up period during which the daily sending limit starts low and increases each day.

= Does it track opens and clicks on site emails? =

No. Order, password and other site emails are delivered as they are, without tracking.

= How do I use a different list for one form? =

Use the shortcode's list option, for example `[liberation_campaign_form list="ab123cd456"]`, or set the List UID in the block's settings. List UIDs are shown on the settings screen next to each list name.

= Can developers change what is sent? =

Yes. Filters: `libcamp_use_for_message` (skip Campaign for a particular email), `libcamp_transactional_email` (change the fields sent for each recipient), `libcamp_api_request_args` (change HTTP arguments) and `libcamp_verify_form_nonce` (turn off the form nonce check on sites with long full-page caching).

== Screenshots ==

1. Settings screen: connect your account, site emails, signup forms and the WooCommerce checkout opt-in.
2. Signup form on a page, after a visitor subscribes.

== Changelog ==

= 1.0.1 =
* Fix: site emails now send their message body in the format the Liberation Campaign API expects.

= 1.0.0 =
* First release: site emails through Liberation Campaign, signup form block and shortcode, WooCommerce checkout opt-in.

== Upgrade Notice ==

= 1.0.1 =
Fixes site emails sent through Liberation Campaign. Please update.

= 1.0.0 =
First release.
