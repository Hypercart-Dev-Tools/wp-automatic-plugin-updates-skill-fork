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

if ( 'cli' !== PHP_SAPI || ! defined( 'WP_CLI' ) ) {
	exit;
}

// Exact host names. Only servers that updates come from; never a payment,
// shipping, email or marketing service.
$wppu_update_hosts = array(
	'api.wordpress.org',                  // update checks
	'downloads.wordpress.org',            // plugins and core
	'wpe-api.wpengine.com',               // the same two, on WP Engine
	'wpe-downloads.wpengine.com',
	'woocommerce.com',                    // extensions from WooCommerce.com
	'woothemes-products.s3.amazonaws.com',
);

// wp-config.php often defines the same constant again. The first definition
// counts; without this, every command would print a warning into its output.
set_error_handler(
	static function ( $level, $message ) {
		if ( false === strpos( $message, 'Constant WP_ACCESSIBLE_HOSTS already defined' ) ) {
			return false; // Everything else: PHP's normal handling.
		}
		restore_error_handler();
		return true;
	}
);

define( 'WP_ACCESSIBLE_HOSTS', implode( ',', $wppu_update_hosts ) );
unset( $wppu_update_hosts );
