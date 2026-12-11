=== Disable Random Content ===
Contributors: kaggdesign, ernest35
Tags: random content, random posts, redirects, random redirect, multisite
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Disable Random Content turns off /random/ and random post redirects in WordPress 7.2. Keep links for selected archives. Works with WPML and Polylang.

== Description ==

WordPress 7.2 adds built-in random redirects, including `/random/`, which can send visitors to a randomly selected published post. Disable Random Content turns these redirects off as soon as you activate it. You can still link to random posts from selected categories, tags, and other archives, including on sites that use **WPML** or **Polylang**. For example, on a WPML site you can allow a random link for your English Blog category while keeping random redirects disabled on its translated archives and at the site-wide `/random/` URL.

**WooCommerce and Multisite.** Keep a random link for a selected WooCommerce product category or brand. On Multisite, each site has its own archive selection.

In [Live Preview](https://wordpress.org/plugins/disable-random-content/?preview=1), click **Open demo homepage** to compare the disabled site-wide `/random/` and `/?random=1` redirects with a working random link for the Blog category. If Playground opens on an older WordPress version, [launch the WordPress 7.2 demo](https://playground.wordpress.net/?wp=7.2&url=%2F&blueprint-url=https%3A%2F%2Fwordpress.org%2Fplugins%2Fwp-json%2Fplugins%2Fv1%2Fplugin%2Fdisable-random-content%2Fblueprint.json).

Choose **Selected archives only** under **Settings > Disable Random Content** and select the archives you want to allow. For example, selecting Blog enables its random URL, such as `/random/category/blog/`. The **Check** tab shows the effective WordPress mode and checks the public site-wide random URLs. With selected archives, it also tests one allowed archive on the same origin when available.

Run `wp random-content status --check-http` to check the public URLs from WP-CLI. You can also use WP-CLI to change the redirect mode and choose allowed post and WooCommerce product categories.

**Page caching.** You can keep page caching enabled with Breeze, WP Super Cache, W3 Total Cache, Jetpack Boost, FlyingPress, WP Rocket, WP Fastest Cache, and WP-Optimize. We tested PHP and static caching with WP Fastest Cache and file-based page caching with WP-Optimize. We also tested LiteSpeed Cache on OpenLiteSpeed. If you allow random links for Blog, visitors can browse the cached archive at `/category/blog/` or open a random post from that category using `/random/category/blog/` or `/category/blog/?random=1`. When the redirect policy changes, the plugin asks LiteSpeed Cache to purge affected URLs and tagged random requests. LiteSpeed also purges the ordinary archive when it clears the `?random=1` variant of that path. We tested immediate purging from WP-CLI with LiteSpeed Cache 7.9.4. This requires a working loopback request to the site's `wp-admin/admin-ajax.php`. If you use custom query string rules, let requests with the `random` parameter bypass the page cache.

You can activate the plugin on WordPress 7.1 ahead of the upgrade, either for one site or across a Multisite network. It starts controlling random redirects when the site runs WordPress 7.2 or later.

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

To try the same demo on a local site, [open its Blueprint in WordPress Studio](https://wp.com/open?deep_link=add-site%3Fblueprint_url%3Dhttps%253A%252F%252Fwordpress.org%252Fplugins%252Fwp-json%252Fplugins%252Fv1%252Fplugin%252Fdisable-random-content%252Fblueprint.json).

See the [setup guide](https://kagg.eu/how-to-disable-random-in-wordpress-7-2/) for screenshots and Multisite instructions.

== Screenshots ==

1. Settings > Disable Random Content with random redirects allowed for the Blog category.
2. The demo homepage lets you try `/random/` and compare the Blog and Updates categories. Use the Settings link to switch the allowed category.
3. The site-wide /random/ URL returns a 404 on the demo site while the plugin is active.
4. The allowed Blog category's random link opens one of its published posts.
5. The Check tab shows both site-wide random redirects disabled and a working redirect for the selected category. The two site-wide URLs return 404 and 200 without redirecting, and the selected category's random link returns 302.

== Frequently Asked Questions ==

= How do I disable random redirects in WordPress 7.2? =

Activate Disable Random Content. It turns off the default `/random/` URL, random redirects on archive URLs, and redirects triggered by the `random` query parameter. It uses the `wp_enable_random_content_redirect` filter and supports a custom Random base set in Settings > Permalinks, such as `/shuffle/`.

= Can I disable random post redirects and keep my random post lists? =

Yes. Random post lists and widgets that use their own random-order query still work. For example, [Display Posts](https://wordpress.org/plugins/display-posts-shortcode/) can keep showing a random list from a category while the site-wide `/random/` redirect is disabled.

= What happens to `/random/` after activation? =

WordPress serves a published page or post that has `/random/` as its permalink. If no other route handles the address, WordPress usually returns a 404.

= What do search engines see at `/random/`? =

When WordPress finds an eligible post, `/random/` returns a temporary `302` redirect with an `X-Robots-Tag: noindex, follow` header. Crawlers can follow the redirect to the published post.

= Can a random link open private or password-protected content? =

WordPress chooses from eligible published posts without a password. A random link can help visitors discover content that is already public, including entries from eligible custom post types.

= Does disabling random redirects reduce database work? =

Disabling random redirects skips the random post selection for those requests. With redirects enabled, WordPress may query the database for candidates or reuse a pool of candidate IDs from the object cache.

= Does it change my posts, pages, or menus? =

No. It does not edit content or menus. Published content remains available at its usual URLs.

= Do I need to resave my permalinks? =

No. The plugin refreshes permalink rules when activated or deactivated on an individual site. Changing the allowed archives or the plugin's network activation clears the affected sites' saved rules, and WordPress rebuilds them on the next request.

If a page cache or CDN keeps serving an earlier response after a change, clear the cached response for the affected URL and test again.

= Can I disable random redirects across a WordPress Multisite network? =

Yes. Activate the plugin across the network to disable the built-in random redirects on all sites. For a rollout to selected sites, activate it individually on each site. Each site can allow random links for its own archives.

If No Random Posts is already network-active, network-activate Disable Random Content in its default **Disabled** mode first. Then network-deactivate No Random Posts and configure any archive exceptions on the individual sites. We verified this order on WordPress 7.2 Multisite, with the site-wide random redirects staying off throughout the switch.

= Can I disable random redirects except for one category? =

Yes. In **Settings > Disable Random Content**, choose **Selected archives only** and select just that category. For example, selecting Blog lets visitors open a random post from that category at `/random/category/blog/` or `/category/blog/?random=1`. The site-wide `/random/` stays disabled.

With Polylang and languages in directories, add `?random=1` to the archive's normal URL. For example, `/fr/category/journal/?random=1` redirects to a post in the selected French Journal category. With [a different domain for each language](https://polylang.pro/documentation/support/guides/url-modifications/), both `/random/category/journal/` and `/category/journal/?random=1` work on the French domain when Journal is selected.

With TranslatePress and languages in directories, the archive selection applies to every language. For example, allowing Guides lets `/fr/category/guides/?random=1` open a random Guides post under `/fr/`, while the site-wide random redirects stay disabled.

With Bogo, add `?random=1` to the archive's normal language-specific URL. For example, `/ja/category/guides/?random=1` opens a Japanese post from Guides when that category is selected.

WordPress can pick posts from subcategories when choosing from a parent category. To enable a subcategory's own random link, select that subcategory separately.

You can select categories and tags independently, even when they share the same slug. For example, you can allow random posts from the News category while keeping the News tag's random link disabled.

On a WooCommerce site, select only the Blog category to keep its random link and stop `/random/shop/` from choosing a product. Visitors can browse the store at its usual shop and product URLs.

To keep a random link for one product category, select it under **Product categories** and leave the **Products** post type archive unselected. The selected category can open a random product while the shop and other categories continue to open as usual.

To keep a random link for one brand, select it under **Brands** and leave the **Products** post type archive unselected. With the default URL bases, `/random/brand/northwind/` can open a Northwind product. Customers can still browse all brand archives and product pages at their usual addresses.

For a custom post type, select its archive under **Post type archives**. For example, with the default random base, allowing an eligible Projects archive with the slug `projects` enables `/random/projects/` and `/projects/?random=1`. A post type appears in the list when it is publicly queryable, has an archive, and supports random selection in WordPress.

= Can a published post marked `noindex` still appear in a random redirect? =

Yes. WordPress can still pick an eligible `noindex` post from an allowed archive. For example, a post in both Blog and Reference may be picked from Blog when you allow only Blog. To keep that post out of random picks, leave random redirects disabled or allow only archives that exclude the post.

The destination page keeps its existing `noindex` directive.

With Visibility 3.5.0 and Disable Random Content active on WordPress 7.2, we verified that random links for an allowed category skip posts marked `noindex` in Visibility. [Plugin details](https://wordpress.org/plugins/native-aeo-pack/).

= Why isn't a selected archive redirecting? =

Open **Check** and compare **Saved mode** with **Effective WordPress mode**. If the saved mode is **Selected archives only** and WordPress reports **Disabled**, turn off the setting or code snippet that disables random redirects site-wide.

Run the HTTP check to see whether a public request to one allowed archive redirects. Other plugins can change the public response even when the effective WordPress mode matches your saved setting.

In Admin Optimizer, turn off **Disable Random Content Redirect** under **Content Controls**. In Admin and Site Enhancements (ASE), clear the random content redirect checkbox under **Disable Components > Disable Smaller Components**.

In Perfmatters 2.7.3 or later, turn off [**Disable Random Content**](https://perfmatters.io/docs/disable-random-content/) under **General** to keep random links for selected archives.

In VK All in One Expansion Unit (ExUnit), clear **Disable Random Redirect** under **ExUnit > Active Setting** and save. Then save **Settings > Permalinks** once and check the selected archive again.

In The Off Switch, turn off **Random Content Redirects** under **WordPress 7.x**.

In WP Ghost, leave **Disable Random Post URL** off under **Tweaks > Hide Options** to keep random links for selected archives. See [WP Ghost's compatibility test](https://wpghost.com/compatibility/wp-ghost-disable-random-content/).

If the pretty random URL works but Yoast SEO removes `?random=1` from the archive URL, allow the `random` parameter in [Yoast's Advanced URL cleanup settings](https://yoast.com/help/advanced-crawl-settings-permalink-cleanup/) and retest while logged out.

With [Cache Enabler](https://www.keycdn.com/support/wordpress-cache-enabler-plugin#settings), add the configured random base under **Cache Exclusions > Page Paths** and the `random` parameter under **Query Strings**. Keep your existing exclusions. This keeps both random URLs working when they carry tracking parameters or when a previously cached URL starts redirecting.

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

= 1.5.0 =
* The Check tab and `wp random-content status --check-http` now test one allowed archive on the current site alongside the site-wide random URLs. They flag unexpected responses even when the saved and effective modes match.
* Fixed selected archive redirects when Yoast SEO's Advanced URL cleanup strips `?random=1`.
* Added Bogo compatibility for random links on language-specific archives that use `?random=1`.
* Updated Live Preview to demonstrate both site-wide random URL formats and keep the demo links working across site languages. The Check tab directs Playground visitors to the demo links. Added a link to import the demo into WordPress Studio.
* Verified compatibility with WP Fastest Cache and WP-Optimize and documented the cache exclusions for Cache Enabler.
* Documented WooCommerce brand archives, TranslatePress behavior, and how to switch from No Random Posts on Multisite.
* Documented Composer installation and opt-in access to the existing status ability through the WordPress MCP Adapter.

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
