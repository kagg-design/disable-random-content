# Disable Random Content

Disable Random Content turns off WordPress 7.2’s built-in `/random/` and other random post redirects as soon as you activate it. You can keep random links for selected archives, including WooCommerce product categories. The plugin works with WPML, Polylang, and Multisite.

[Install from WordPress.org](https://wordpress.org/plugins/disable-random-content/) or [try the WordPress 7.2 demo](https://playground.wordpress.net/?wp=7.2&url=%2F&blueprint-url=https%3A%2F%2Fwordpress.org%2Fplugins%2Fwp-json%2Fplugins%2Fv1%2Fplugin%2Fdisable-random-content%2Fblueprint.json). The demo opens on a page where you can try the site-wide URLs and compare an allowed category with a disabled one.

Composer autoloads the classes in `src/php/`. Run `composer install` before activating the plugin from a source checkout.

For a WordPress project that already uses [WP Packages](https://wp-packages.org/docs), run `composer require wp-plugin/disable-random-content`. If your project uses [WPackagist](https://wpackagist.org/), run `composer require wpackagist-plugin/disable-random-content`. Deploy the updated `composer.json` and `composer.lock` together, then activate the plugin in WordPress or with `wp plugin activate disable-random-content`.

In **Settings → Disable Random Content**, choose **Selected archives only** to allow individual categories, tags, other public taxonomy terms, or eligible post type archives. An allowed archive works both with a random URL such as `/random/category/blog/` and with `?random` on its regular archive URL. The site-wide `/random/` stays disabled in this mode. Selections belong to each site in Multisite.

When WPML translates the WooCommerce product category base, add `?random=1` to the category's regular URL. For example, `/fr/categorie-boutique/vedettes-fr/?random=1` opens a product from that French category when it is selected.

The plugin clears a site's saved rewrite rules after its settings change. On a multisite network, an activation change clears the rules on each affected site. WordPress regenerates the rules in each site's own context on its next request.

The **Check** tab compares the saved mode with WordPress's effective mode and can inspect the public responses for `/random/`, `/?random=1`, and the configured random base. Other filters can change the effective mode. Refresh rewrite rules after changing such an override. On a local HTTPS site, WordPress must trust the site's certificate to run the HTTP check.

For a walkthrough in Japanese, see [ThinkTrust’s guide to testing and disabling random redirects in WordPress 7.2](https://thinktrust.co.jp/wordpress-7-2-update-check/#toc5).

## WP-CLI and Abilities API

```sh
wp random-content status
wp random-content status --format=json
wp random-content status --check-http --format=json
wp random-content disable
wp random-content enable
wp random-content enable --category=news,guides --product-category=sale
```

The default status lists selected archives by name and slug, for example `Blog (category:blog)`. JSON status lists taxonomy archives under `allowed_taxonomy_archives`, with `id`, `taxonomy`, and `slug` for each selection. An archive that can no longer be resolved retains its saved ID and has `null` for its taxonomy and slug. Post type keys appear in `allowed_types`.

Use category slugs. When you supply one or both category options, the command replaces the selected archives with those categories. A site-wide enable or disable keeps saved selections for later. On Multisite, add `--url=<site-url>` to target a specific site.

The read-only ability `disable-random-content/get-status` reports the saved mode, effective mode, allowed archive IDs and types, and whether the modes disagree. It requires the `manage_options` capability and is available via an authenticated `GET /wp-json/wp-abilities/v1/abilities/disable-random-content/get-status/run`.

### WordPress MCP Adapter

To make the status ability discoverable through the [WordPress MCP Adapter](https://wordpress.org/plugins/mcp-adapter/), save the following as `wp-content/mu-plugins/enable-drc-mcp.php`:

```php
<?php
add_filter(
	'wp_register_ability_args',
	static function ( array $args, string $name ): array {
		if ( 'disable-random-content/get-status' === $name ) {
			$args['meta']['mcp']['public'] = true;
		}
		return $args;
	},
	10,
	2
);
```

On the default MCP server, call `mcp-adapter-execute-ability` with `ability_name` set to `disable-random-content/get-status` and `parameters` set to `{}`. Connected users can discover the name, and reading the status still requires `manage_options`. Verified with MCP Adapter 0.7.3 on WordPress 7.2.

## Integration tests

The tests use the WordPress PHPUnit test suite, following the setup used by Cyr-To-Lat. They require a **dedicated disposable database**: the WordPress test bootstrap installs tables and clears test data.

1. Run `composer install`.
2. Copy `tests/php/integration/_config/params.example.php` to `params.local.php` and set the WordPress root and dedicated database credentials. The local file is ignored by Git. Alternatively, point `DRC_TEST_PARAMS` to a private PHP config file.
3. Run `composer test`. This checks PHPCS and runs the WordPress tests in single-site and Multisite modes.

The individual commands are:

```text
composer phpcs
composer integration
composer integration:multisite
```

`phpunit.integration.xml` runs the ordinary site tests, and `phpunit.multisite.xml` enables Multisite. The local PhpStorm project has run configurations for both suites.

## Coding standards

`phpcs.xml` checks the plugin and tests against WordPress Coding Standards and PHP 7.4 compatibility:

```text
composer phpcs
```

## CI and WordPress.org distribution

`.github/workflows/ci.yml` installs WordPress 7.2 and runs the checks against a disposable MySQL database. The deploy and Plugin Check workflows run `composer install --no-dev` before packaging. The WordPress.org package includes `plugin.php`, `src/`, `assets/`, `vendor/`, `readme.txt`, and `LICENSE`. `.distignore` excludes development files.

The WordPress.org icon and banners are in `.wordpress-org/`. The SVG icon has 128 px and 256 px PNG fallbacks. `design/kagg-compatibility-background.png` is the background layer extracted from the KAGG Compatibility `banner.psd`; `design/wordpress-org-banner.svg` contains the icon and text overlay. Regenerate the banners with ImageMagick:

```text
magick design/kagg-compatibility-background.png -background none design/wordpress-org-banner.svg -compose over -composite .wordpress-org/banner-1544x500.png
magick .wordpress-org/banner-1544x500.png -filter Lanczos -resize 772x250 .wordpress-org/banner-772x250.png
```

The deploy workflow places `.wordpress-org/` in the WordPress.org SVN `assets` directory.

Publishing a non-prerelease GitHub release triggers `.github/workflows/deploy.yml`. Use an unprefixed release tag matching the `Version` header in `plugin.php` and `Stable tag` in `readme.txt` (for example, `1.0.0`). WordPress.org deployment requires the `disable-random-content` slug to be approved and `SVN_USERNAME` and `SVN_PASSWORD` to be configured as GitHub repository secrets. No release is created by the CI workflow.
