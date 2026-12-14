=== ImageToTextTool Contact Form ===
Contributors: imagetotexttool
Tags: contact form, contact, email, simple form, spam protection
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple contact form that sends visitor messages to your chosen email address. No account, paid API, or external service required.

== Description ==
ImageToTextTool Contact Form adds a responsive contact form to your WordPress website. Visitors can send a message without creating an account or logging in. The site administrator chooses the email address that receives submissions.

Features:
* Name, email, optional subject, and message fields
* Configurable notification recipient
* Reply directly to visitors using the email Reply-To header
* Responsive form styling and configurable button color
* Nonce verification, a honeypot field, and short rate limiting
* No external APIs, tracking, or paid services
* Does not save contact form messages in the WordPress database
* Shortcode: [imagetotexttool_contact_form]

== Installation ==

1. Install and activate the plugin through the Plugins screen in WordPress.
2. Add the shortcode `[imagetotexttool_contact_form]` to any page, post, or widget (messages automatically go to your WordPress site admin email by default).
3. (Optional) Go to Settings > ImageToTextTool Contact Form in your WordPress admin sidebar to change the recipient email address, form title, success message, or button color.


== Frequently Asked Questions ==

= Do visitors need an account? =
No. Visitors can submit the form without registering or logging in.

= Where are messages sent? =
Messages are emailed to the recipient address configured under Settings > ImageToTextTool Contact Form.

= Are messages stored in WordPress? =
No. The plugin sends the form contents by email and does not store submissions in the WordPress database.

= Are emails unlimited? =
The plugin does not impose a per-email fee or submission quota. Actual email sending limits and delivery depend on your web host and mail provider.

= Why are emails not arriving? =
Email delivery depends on your hosting provider and WordPress mail configuration. If messages do not arrive, ask your host about outgoing email or configure authenticated SMTP with a reputable SMTP provider/plugin.

= Can I change the form title? =
Yes. Use [imagetotexttool_contact_form title="Contact our team"] or change the default title in the plugin settings.

== Privacy ==

When a visitor submits the form, their name, email address, optional subject, and message are sent by email to the site administrator's configured recipient. The plugin does not save message contents or contact details in the WordPress database. For basic abuse prevention, a hashed combination of the visitor IP address and email address is temporarily stored in a WordPress transient for up to 20 seconds. Site owners should disclose this processing in their privacy policy.

== Support ==

For plugin information and website contact details, visit https://theimagetotexttool.com/.

== Screenshots ==
1. Responsive contact form displayed on the frontend using the [imagetotexttool_contact_form] shortcode.
2. Plugin settings page under Settings > ImageToTextTool Contact Form to customize the notification email, form title, success message, and button color.


== Changelog ==
= 1.0.5 =
* Renamed the plugin to ImageToTextTool Contact Form and updated its WordPress.org slug-related identifiers.
* Introduced the [imagetotexttool_contact_form] shortcode.
* Improved readme section formatting.

= 1.0.3 =
* Renamed the plugin to MessageBridge Contact Form.
* Introduced the [messagebridge_contact_form] shortcode.
* Migrated existing Free Contact Form settings automatically when available.
* Updated plugin identifiers, settings labels, and documentation.

= 1.0.2 =
* Escaped the form action URL at output.
* Removed reliance on an untrusted posted redirect URL.
* Documented the display-only status query parameter for static analysis.
* Added the Tested up to readme header.

= 1.0.1 =
* Corrected author and project details.
* Improved rate limiting so visitors sharing an IP address are less likely to block one another.
* Added a privacy policy disclosure helper.
* Made form field IDs unique when multiple forms appear on the same page.
* Expanded installation, privacy, and troubleshooting documentation.

= 1.0.0 =
* Initial release.
