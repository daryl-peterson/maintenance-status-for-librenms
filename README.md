# LibreNMS Maintenance for WordPress

Display the public notices from librenms-maint v0.0.4 or later. Requires WordPress 6.3+ and PHP 8.1+. No LibreNMS login, token or database connection is needed.

1. Install the `wp-librenms-maint` directory under `wp-content/plugins` and activate **LibreNMS Maintenance**.
2. Copy the JSON feed URL from **Maintenance → Branding** in LibreNMS. In WordPress, open **Settings → LibreNMS Maintenance**, enter the HTTPS URL ending in `/maintenance-status/json` and select **Save and check feed**.
3. Add a Shortcode block containing `[librenms_maintenance]` to a page. Use the page title for your heading. Remove any earlier example shortcode using this same name.

WordPress fetches the feed server-side. Use a public HTTPS hostname with no redirects. For local development only, `http://local-wp.org` also accepts `http://local-libre.org/maintenance-status/json`. The feed URL is set by administrators, never by shortcode attributes.

The maintenance block uses the feed’s time zone and optional branding. It shows current work, scheduled maintenance, and recently completed notices, with expandable progress history. All times use the WordPress date and time formats. Manage notices and publication in LibreNMS.

Successful responses are cached for 55 seconds and failures for 15 seconds. The browser checks the WordPress REST route `/wp-json/wp-librenms-maint/v1/notices` every minute. Exclude the page and this route from full-page caching so withdrawn notices disappear promptly. If the feed is unavailable or invalid, visitors see an unavailable message.

Deactivation leaves your page and feed setting in place. Remove the shortcode when retiring the plugin.

## Feed and branding settings

In **Settings → LibreNMS Maintenance**, set the public JSON feed URL, then choose which parts of the LibreNMS branding to display. Company name, logo and colors are enabled by default. Click **Save and check feed** to reload the feed and review the saved appearance.

The plugin accepts the embedded PNG supplied by LibreNMS and uses nine colors for the background, cards, text, secondary text, accent, company name, borders, links and timeline. These colors apply only inside the shortcode. Missing names or logos are hidden. Invalid colors fall back to the plugin defaults.

To change the source branding, open **Maintenance → Branding** in LibreNMS. You do not need to upload the logo to WordPress. Changes appear on the next feed refresh.

## Composer and development

Composer package name: **daryl-peterson/wp-librenms-maint**. This is a WordPress plugin for sites using Composer Installers. The plugin runs directly from a WordPress plugins directory without a Composer autoloader. A consuming Composer project needs to allow the composer/installers plugin and configure its WordPress plugin installation path.

Run the following from this repository. The smoke tests load an existing development WordPress site with this plugin activated. The default WordPress root is /opt/wordpress. Set WP_ROOT to use another installation.

    composer validate --strict
    composer lint
    composer test

The tests use sample notices in memory. They do not post to LibreNMS or publish sample content to WordPress.
