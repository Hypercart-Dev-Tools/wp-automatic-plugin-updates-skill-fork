<?php
/**
 * Lets WP-CLI reach the update servers on a site that blocks outside
 * connections (WP_HTTP_BLOCK_EXTERNAL), as staging copies often do.
 *
 * It works only for commands started with: wp --require=<path to this file>
 * The website never loads it, so the block stays on for the site itself.
 *
 * Keep it in the workdir, never in the website's folders.
 * When to use it: references/troubleshooting.md, "A site that blocks the
 * update servers".
 */

if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

if ( defined( 'WP_ACCESSIBLE_HOSTS' ) ) {
	WP_CLI::error( 'allow-update-hosts.php: something else already set WP_ACCESSIBLE_HOSTS.' );
}

// wp-config.php often defines the same constant again. The first definition
// counts; without this, every command would print a warning into its output.
set_error_handler(
	static function ( $level, $message ) {
		return 0 === strpos( $message, 'Constant WP_ACCESSIBLE_HOSTS already defined' );
	},
	E_WARNING | E_NOTICE
);

// Exact host names. Only servers that updates come from; never a payment,
// shipping, email or marketing service.
define(
	'WP_ACCESSIBLE_HOSTS',
	implode(
		',',
		array(
			'api.wordpress.org',            // update checks
			'downloads.wordpress.org',      // plugins and core
			'wpe-api.wpengine.com',         // the same on WP Engine: update checks
			'plugin-updates.wpengine.com',  // plugins
			'wpe-plugin-updates.wpengine.com', // WP Engine's own plugins
			'wpe-downloads.wpengine.com',   // core
			'woocommerce.com',              // extensions from WooCommerce.com
			'woothemes-products.s3.amazonaws.com', // their ZIP files
		)
	)
);
