=== Dpeterson Maintenance Status for LibreNMS ===
Contributors: dpeterson1971
Donate link: https://buymeacoffee.com/daryl.peterson
Tags: maintenance, status page, librenms, network monitoring, shortcode
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.4.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show scheduled maintenance, live progress updates and recently completed work from a public LibreNMS Maintenance feed.

== Description ==

Add [librenms_maintenance] to a Shortcode block on your WordPress status page. Customers can see affected services, planned windows, latest updates and an expandable timeline. Time stamps use your site's date and time formats and the feed's time zone.

* Show current work, upcoming maintenance and notices completed in the past seven days.
* See service impact and completion messages from LibreNMS Maintenance 0.0.5. Late work is flagged until completion or a revised finish.
* Choose whether to display the feed's company name, embedded logo and colors.
* Test a connection before saving it. Preview the saved settings in the dashboard.
* Refresh open pages every 30 seconds or every 1, 2, 5, 10 or 15 minutes, or only on page load.

This independent integration requires a public version 1 JSON feed from [LibreNMS Maintenance](https://github.com/daryl-peterson/librenms-maint) 0.0.4 or later. It is not affiliated with the LibreNMS project. WordPress displays published information only. Do not configure an internal endpoint or include secrets in public updates.

Choose Maintenance calendar for a mobile month grid with daily event counts. Select a day to see public progress updates. Use [librenms_maintenance view="calendar"] to open on the calendar first. Both views use the same public JSON feed, branding, time zone and refresh settings.

Share a single published event with View event or Copy link. The page shows a live countdown, the affected area and estimated restoration when available. Add to calendar downloads an iCalendar file for the planned window. These interactive controls use JavaScript. The page remains read-only.

== Installation ==

1. Activate Dpeterson Maintenance Status for LibreNMS in Plugins.
2. In LibreNMS, open Maintenance > Branding and copy the JSON feed URL ending in /maintenance-status/json.
3. Open Settings > Dpeterson Maintenance Status for LibreNMS. Paste the public HTTPS URL without credentials, query parameters or redirects.
4. Select Test Connection. Choose the refresh interval and branding options, then save changes.
5. Add a Shortcode block with [librenms_maintenance] to a page and publish it. Remove any older snippet registering the same shortcode.

== External services ==

The plugin contacts the public LibreNMS server selected by your administrator. Testing sends a single server-side GET request to the entered URL. Saving enables requests when a preview, page or refresh needs fresh data. Nothing is sent before configuration unless you select Test Connection.

The remote server receives the requested path, WordPress server IP and standard HTTP headers. The WordPress HTTP user agent may include the site URL. The plugin does not forward visitor IP addresses, cookies, user accounts or API tokens to LibreNMS. Visitors request updates from your WordPress site. Public notices and branding are cached temporarily in WordPress. Logo data is embedded. Support links contact external sites only if clicked.

The feed is self-hosted. Consult the operator of your selected endpoint for its terms and privacy policy. [Feed documentation](https://github.com/daryl-peterson/librenms-maint#public-json-feed-for-wordpress).

== Frequently Asked Questions ==

= Does this change alert schedules? =

No. Publish updates and manage alert suppression in LibreNMS. No LibreNMS API token is needed.

= Why does the page say status is unavailable? =

Use Test Connection. Verify that the WordPress server can reach the HTTPS URL directly, the certificate is valid, and the response is version 1 JSON smaller than 2 MB. Exclude the status page and /wp-json/dpeterson-maintenance-status-for-librenms/v1/notices from full-page caching.

= What happens when I uninstall? =

Deactivation keeps settings. Deleting the plugin removes its settings and temporary feed cache. Remove the shortcode from any pages you retain. LibreNMS records are unaffected.

== Screenshots ==

1. A customer status page with active, scheduled and completed work.
2. A scheduled maintenance window and affected service.
3. An expanded progress timeline.
4. Completed maintenance with a finish time.
5. Connection, refresh and branding settings.

== Support development ==

[GitHub Sponsors](https://github.com/sponsors/daryl-peterson) · [Buy Me a Coffee](https://buymeacoffee.com/daryl.peterson)

== Changelog ==

= 1.4.2 =
* Fixed a fatal error in the saved appearance preview after saving a feed URL.

= 1.4.1 =
* Updated the plugin name, directory slug, translation domain and contributor credit.

= 1.4.0 =
* Browse a mobile-friendly public calendar with daily event counts and links to published progress updates.
* Open the calendar first with [librenms_maintenance view="calendar"] or use the calendar link on the existing status page.
* Preserve the selected month or day during automatic refresh. Use the feed time zone for overnight maintenance and daylight saving changes.
* Keep existing version 1 feeds, branding and settings. No database migration is required.

= 1.3.0 =
* Show the affected service separately from the maintenance title and area in lists and individual events.
* Support LibreNMS Maintenance 0.0.11 and earlier version 1 feeds without changing the shortcode.

= 1.2.0 =
* Added individual event views, copy links, countdowns and calendar downloads.
* Display optional affected areas and restoration estimates from LibreNMS Maintenance 0.0.7.
* Retained support for older version 1 feeds.

= 1.1.0 =
* Follow timestamped updates with color-coded status markers and expandable history.
* See the service impact reported for each update and the final message when work is complete.
* See an overdue warning when an open notice passes its published finish time.
* Existing feeds and settings remain supported. Use LibreNMS Maintenance 0.0.5 or newer to publish impact and completion messages.

= 1.0.0 =
* First directory release with a published maintenance feed, optional branding, connection testing and configurable refresh.
