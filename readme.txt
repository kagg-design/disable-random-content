=== Disable Random Content ===
Contributors: kaggdesign, ernest35
Tags: random content, random posts, random redirect, redirects, seo
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn off the WordPress 7.2 /random/ redirect: no 302 crawl loops, no random posts exposed. Keep random links only for categories you choose.

== Description ==

WordPress 7.2 adds a built-in `/random/` URL. It answers with a 302 redirect to a randomly chosen public post, and the same behaviour is available on archive URLs and through the `random` query parameter. On a live site this can expose content you did not plan to show, such as public custom post types. It also lets search engines and crawlers follow the redirect again and again and land on a different page each time, and every request runs an extra database query.

Disable Random Content turns this off as soon as you activate it, so these URLs stop redirecting and usually return a 404 instead. You can then keep random links only for the categories, tags and archives you choose.

Disable Random Content turns off WordPress 7.2's built-in random redirects as soon as you activate it. You can keep random links for selected categories, tags, and other archives, including on sites that use **WPML** or **Polylang**. For example, on a WPML site you can allow a random link for your English Blog category while keeping random redirects disabled on its translated archives and at the site-wide `/random/` URL.

**WooCommerce and Multisite.** Keep a random link for a selected WooCommerce product category. On Multisite, each site has its own archive selection.

Choose **Selected archives only** under **Settings > Disable Random Content** and select the archives you want to allow. For example, selecting Blog enables its random URL, such as `/random/category/blog/`. The **Check** tab shows the effective WordPress mode and checks the public site-wide random URLs.

Run `wp random-content status --check-http` to check the public URLs from WP-CLI. You can also use WP-CLI to change the redirect mode and choose allowed post and WooCommerce product categories.

**Page caching.** You can keep page caching enabled with Breeze, WP Super Cache, W3 Total Cache, Jetpack Boost, FlyingPress, and WP Rocket. We also tested LiteSpeed Cache on OpenLiteSpeed. If you allow random links for Blog, visitors can browse the cached archive at `/category/blog/` or open a random post from that category using `/random/category/blog/` or `/category/blog/?random=1`. When the redirect policy changes, the plugin asks LiteSpeed Cache to purge affected URLs and tagged random requests. LiteSpeed also purges the ordinary archive when it clears the `?random=1` variant of that path. We tested immediate purging from WP-CLI with LiteSpeed Cache 7.9.4. This requires a working loopback request to the site's `wp-admin/admin-ajax.php`. If you use custom query string rules, let requests with the `random` parameter bypass the page cache.

You can activate the plugin on WordPress 7.1 ahead of the upgrade, either for one site or across a Multisite network. It starts controlling random redirects when the site runs WordPress 7.2 or later.

Start the [Live Preview](https://wordpress.org/plugins/disable-random-content/?preview=1) and click **Open demo homepage** to try both links. The [setup guide](https://kagg.eu/how-to-disable-random-in-wordpress-7-2/) covers installation and Multisite.

If the demo says random redirects require a newer WordPress version, [open the WordPress 7.2 demo directly](https://playground.wordpress.net/?wp=7.2&url=%2F&blueprint-url=https%3A%2F%2Fwordpress.org%2Fplugins%2Fwp-json%2Fplugins%2Fv1%2Fplugin%2Fdisable-random-content%2Fblueprint.json).

=== What it does ===

* Stops redirects from WordPress's random URLs, such as `/random/` and random archive routes.
* Prevents requests using the `random` query parameter from selecting and redirecting to a random post. The underlying archive or search request continues normally.
* Lets you allow random redirects for individual category, tag, public taxonomy, or eligible post type archives.
* Leaves your published content available at its usual URLs.
* Handles permalink rules automatically on individual sites and Multisite networks.

It does not affect unrelated random-order queries in themes or other plugins.

== Installation ==

1. On a self-hosted WordPress site, go to Plugins > Add New Plugin and enter `slug:disable-random-content` in the keyword search field.
2. Install and activate the plugin. On Multisite, activate it for one site or across the network.

On WordPress.com, open the [Disable Random Content listing](https://wordpress.com/plugins/disable-random-content) or search for **Disable Random Content** in your site's Plugins screen. Plugin installation is available on WordPress.com paid plans.

No settings or manual permalink changes are required.

With WP-CLI, run `wp plugin install disable-random-content --activate` for a single site or `wp plugin install disable-random-content --activate-network` for a Multisite network.

== Screenshots ==

1. Settings > Disable Random Content with random redirects allowed for the Blog category.
2. The demo homepage shows the three test links and how to switch the allowed category.
3. The site-wide /random/ URL returns a 404 on the demo site while the plugin is active.
4. The allowed Blog category's random link opens one of its published posts.

== Frequently Asked Questions ==

= How do I disable random redirects in WordPress 7.2? =

Activate Disable Random Content. It turns off the default `/random/` URL, random redirects on archive URLs, and redirects triggered by the `random` query parameter. It uses the `wp_enable_random_content_redirect` filter and supports a custom Random base set in Settings > Permalinks, such as `/shuffle/`.

= Is the /random/ redirect bad for SEO? =

It can be. Crawlers that find `/random/` receive a 302 redirect to a different public post each time, so the same address points to changing content. The redirect can also be appended to other URLs, such as a category archive. Disabling the redirect removes this behaviour. Ordinary posts, pages, and archives stay available at their usual URLs.

= Can /random/ expose private or internal content? =

It can reach any public post type that has an archive. Plugins often register types such as invoices, documents or applications, and if these are publicly accessible they may be picked for a random redirect. Disable Random Content stops the site-wide redirect, and in Selected archives only mode you choose exactly which archives may be used.

= Does it reduce database load from random requests? =

A random redirect needs a database query to choose a post. With the redirect disabled, requests to `/random/` and the `random` query parameter no longer run that selection.

= Does it disable random ordering in themes or other plugins? =

No. Unrelated queries that explicitly request random ordering are unaffected.

= What happens to `/random/` after activation? =

WordPress serves a published page or post that has `/random/` as its permalink. If no other route handles the address, WordPress usually returns a 404.

= Does it change my posts, pages, or menus? =

No. It does not edit content or menus. Published content remains available at its usual URLs.

= Do I need to resave my permalinks? =

No. The plugin refreshes permalink rules when activated or deactivated on an individual site. Changing the allowed archives or the plugin's network activation clears the affected sites' saved rules, and WordPress rebuilds them on the next request.

If a page cache or CDN keeps serving an earlier response after a change, clear the cached response for the affected URL and test again.

= Can I disable random redirects across a WordPress Multisite network? =

Yes. Activate the plugin across the network to disable the built-in random redirects on all sites. For a rollout to selected sites, activate it individually on each site. Each site can allow random links for its own archives.

= Can I keep a random link for just one category? =

Yes. In Settings > Disable Random Content, choose **Selected archives only** and select the category you want to allow. For example, selecting Blog enables `/random/category/blog/` and `/category/blog/?random`. The site-wide `/random/` stays disabled.

With Polylang, you can add `?random=1` to the archive's normal language-specific URL. For example, `/fr/category/journal/?random=1` redirects to a post in the selected French Journal category.

WordPress can pick posts from subcategories when choosing from a parent category. To enable a subcategory's own random link, select that subcategory separately. You can also allow links for specific tags and other eligible archives.

On a WooCommerce site, select only the Blog category to keep its random link and stop `/random/shop/` from choosing a product. Visitors can browse the store at its usual shop and product URLs.

To keep a random link for one product category, select it under **Product categories** and leave the **Products** post type archive unselected. The selected category can open a random product while the shop and other categories continue to open as usual.

For a custom post type, select its archive under **Post type archives**. For example, with the default random base, allowing an eligible Projects archive with the slug `projects` enables `/random/projects/` and `/projects/?random=1`. A post type appears in the list when it is publicly queryable, has an archive, and supports random selection in WordPress.

= Can a published post marked `noindex` still appear in a random redirect? =

Yes. WordPress can still pick an eligible `noindex` post from an allowed archive. For example, a post in both Blog and Reference may be picked from Blog when you allow only Blog. To keep that post out of random picks, leave random redirects disabled or allow only archives that exclude the post.

The destination page keeps its existing `noindex` directive.

= Why isn't a selected archive redirecting? =

If a code snippet or another plugin disables random redirects across the site, turn off that snippet or setting. In Admin Optimizer, turn off **Disable Random Content Redirect** under **Content Controls**. In Admin and Site Enhancements (ASE), clear the random content redirect checkbox under **Disable Components > Disable Smaller Components**.

Try the selected archive's random URL again. If the redirect is still missing, go to Settings > Permalinks and click **Save Changes** to rebuild the rewrite rules.

= Why does /?random=1 still redirect with Jetpack or on WordPress.com? =

Jetpack 16.4 can redirect `/?random=1` through its own handler. On WordPress 7.2, [Jetpack 16.5 uses the WordPress core handler](https://github.com/Automattic/jetpack/pull/54665), so Disable Random Content can block the redirect or keep it for selected archives.

Sites still using the legacy WordPress.com handler can also redirect `/?random=1` separately. After activating Disable Random Content, test both `/random/` and `/?random=1` as a logged-out visitor.

Jetpack applies the `jetpack_random_redirect_enabled` filter to core redirects too. If a custom snippet returns false for this filter, it also switches off random links for selected archives.

= Can I restore all of WordPress's built-in random redirects? =

Deactivate the plugin to restore the core behavior. Other code on your site may still disable the feature.

= Does the plugin contact external services or store data? =

The plugin makes no requests to third-party services and adds no tracking. The redirect mode and archive selections are stored in a WordPress option for the current site. WordPress rebuilds the site's permalink rules after settings change.

Running a check in the admin requests the site's public random URLs. The plugin caches the check time, HTTP statuses, redirect destinations, and error messages for up to 15 minutes in a WordPress transient. Users with permission to manage the site's options can see the results.

== Changelog ==

= 1.4.1 =
* Added targeted LiteSpeed Cache purging for both pretty and query-string random URLs when redirect settings change in the admin or via WP-CLI.

= 1.4.0 =
* Added `wp random-content` commands to check status, enable or disable site-wide redirects, and allow redirects for selected post and WooCommerce product categories.
* Added the read-only `disable-random-content/get-status` ability.
* Added a redirect mode selector for site-wide blocking, selected archives, or site-wide redirects. Archive selections are kept when switching modes.
* The Check tab now respects published content at `/random/`. WP-CLI text output flags unexpected HTTP responses.
* Improved design of admin pages.
* Tested both random URL formats for selected categories with Breeze, WP Super Cache, W3 Total Cache, Jetpack Boost, FlyingPress, and WP Rocket.

= 1.3.5 =
* Fixed an issue where WPML archive random links returned a 404 after changing the allowed archives.
* Made archive settings available on WordPress 7.1 so selections can be saved before upgrading.

= 1.3.4 =
* Added WPML compatibility.
* Added Polylang compatibility.
* Added compatibility for global random redirect settings from other plugins, including Admin and Site Enhancements.
* Added a Live Preview walkthrough for testing the links before and after changing the allowed category.

= 1.3.3 =
* Fixed stale `/random/` routes after updating an active plugin. Version 1.3.3 clears saved rewrite rules once per site so WordPress can rebuild them using the site's existing archive selections.

= 1.3.2 =
* Fixed stale rewrite rules when a remote tool such as MainWP activates or deactivates the plugin before WordPress finishes loading.
* Preserved saved archive selections when a site temporarily returns to WordPress 7.1.
* Added a link to the working demo and instructions for switching versions when Playground starts on WordPress 7.1.

= 1.3.1 =
* Added an interactive WordPress Playground demo for the WordPress.org Live Preview button.

= 1.3.0 =
* Added an optional settings page under Settings > Disable Random Content to allow random redirects for selected archives.

= 1.2.0 =
* Tested with WordPress 7.2.

= 1.1.0 =
* Keep random content redirects disabled after deactivation and reactivation in the same request.

= 1.0.0 =
* Disable random content redirects and their rewrite rules.
* Refresh site and network rewrite rules when activation status changes.
