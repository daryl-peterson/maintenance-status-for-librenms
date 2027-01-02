# Dpeterson Maintenance Status for LibreNMS

Display scheduled work, active maintenance, progress timelines and recent completions on a WordPress page. Requires WordPress 6.3+, PHP 8.1+ and the public version 1 JSON feed from [librenms-maint](https://github.com/daryl-peterson/librenms-maint) v0.0.4 or newer.

## Version 1.4.2

[Release notes and upgrade instructions](releases/v1.4.2.md) · Fixed the settings preview after saving a feed URL.

## Version 1.4.1

Updated the plugin name and slug for WordPress.org. Deactivate the previous build before activating this one. Existing shortcodes and settings are unchanged.

## Version 1.4.0

[Release notes](releases/v1.4.0.md) · Browse a [public calendar](#public-calendar) with daily event counts and progress updates. Existing shortcodes open the list with a calendar link. Use `[librenms_maintenance view="calendar"]` to open the calendar first. Your existing version 1 feed and settings continue to work.

## Version 1.3.0

[Release notes](releases/v1.3.0.md) · Lists and event pages show the published maintenance title, affected service and area. Set these on the notice in LibreNMS Maintenance v0.0.11, then publish a customer update. Existing feeds and shortcodes still work.

## Version 1.2.0

[Release notes](releases/v1.2.0.md) · Use **View event** to share a page such as `/maintenance-status/?maintenance_event=125`. Visitors can copy the link, watch a countdown and download the planned window to their calendar. JavaScript powers these controls. LibreNMS Maintenance v0.0.7 supplies optional area and restoration details. Event links work while the event is in the public feed. Exclude the page and query strings from page caching. Email and technician assignments are managed in LibreNMS.

## Version 1.1.0

[Read the v1.1.0 release notes](releases/v1.1.0.md)

With LibreNMS Maintenance 0.0.5, visitors see service impact, a timestamped color-coded timeline and final customer messages. Open notices past the published finish show an overdue warning until the window changes or completion is confirmed. Older feeds remain supported. Import schedules and post quick updates in LibreNMS. WordPress remains read-only.

## Install and configure

1. Upload `dpeterson-maintenance-status-for-librenms.zip` under **Plugins → Add New → Upload Plugin** and activate it. For a checkout of `dpeterson-maintenance-status-for-librenms`, link the checkout to `wp-content/plugins/dpeterson-maintenance-status-for-librenms`.
2. Copy the public feed URL from **Maintenance → Branding** in LibreNMS. Open **Settings → Dpeterson Maintenance Status for LibreNMS** and enter the direct HTTPS URL ending in `/maintenance-status/json`.
3. Click **Test Connection** to check the proposed feed without saving. A valid empty feed reports zero notices. Choose the refresh interval and optional company name, embedded logo and colors, then save.
4. Add `[librenms_maintenance]` to a Shortcode block. Publish the page and check it while signed out.

Upgrading from the original GitHub version? Deactivate the old plugin before switching directories. Activate the new copy. The shortcode, feed URL and branding options are retained. Avoid running both copies together.

## Public calendar

The existing `[librenms_maintenance]` shortcode opens the notice list. Choose **Maintenance calendar** to see counts by day. To open the calendar first, use `[librenms_maintenance view="calendar"]` in a Shortcode block. No separate feed, API key or WordPress page is needed.

- Select a date to see matching notices and their public progress timelines, or **No events scheduled**. Select **Month view**, **Today** or **All maintenance** to navigate.
- Share a month with `/maintenance-status/?maintenance_calendar=2027-01` or a day with `/maintenance-status/?maintenance_calendar=2027-01-15`. Replace the page path with your own permalink.
- The month grid counts each notice once per day covered by the published window, using the feed time zone. A midnight finish excludes the following day. WordPress displays only what is available in the public version 1 feed, including recent completions.
- Branding and automatic refresh follow the existing plugin settings. Exclude the page and its query parameters from full-page caches.

## Refresh and privacy

The default is 60 seconds. Choose 30 seconds, 1, 2, 5, 10 or 15 minutes, or refresh only on page load. Reload open tabs after changing the interval. Automatic refresh pauses in hidden tabs. Successful responses are cached for five seconds less than the interval (55 seconds in page-load mode). Failures are cached for 15 seconds. Exclude the page and `/wp-json/dpeterson-maintenance-status-for-librenms/v1/notices` from full-page caching.

WordPress fetches the configured public feed server-side. No API credentials are needed. Only publish information intended for everyone. See [readme.txt](readme.txt) for external service details and uninstall behavior. Development HTTP exceptions belong in local configuration and must be restricted to a trusted endpoint.

## Development and distribution

Run `composer validate --strict` and `WP_ROOT=/path/to/wordpress composer test` with the plugin active in an English WordPress installation. Tests use in-memory fixtures. Regenerate translations with `wp i18n make-pot . languages/dpeterson-maintenance-status-for-librenms.pot --exclude=tests --domain=dpeterson-maintenance-status-for-librenms`.

Run `bash scripts/build.sh` from the project root with zip installed. Supply an existing output directory as the first argument if desired. Check the extracted plugin with WordPress Plugin Check before uploading the plugin ZIP. The separate assets ZIP contains the contents of `.wordpress-org/` for the directory's SVN assets folder. The banner and icon sources are in `artwork/`.

## Support development

[GitHub Sponsors](https://github.com/sponsors/daryl-peterson) · [Buy Me a Coffee](https://buymeacoffee.com/daryl.peterson)

GPL-2.0-or-later · [Daryl Peterson](https://github.com/daryl-peterson)
