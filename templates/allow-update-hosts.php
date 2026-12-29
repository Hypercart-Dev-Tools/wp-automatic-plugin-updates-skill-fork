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

// wp-config.php often defines the same constant again. The first definition
// counts; without this, every command would print a warning into its output.
$wppu_handler = static function ( $level, $message ) {
	return 0 === strpos( $message, 'Constant WP_ACCESSIBLE_HOSTS already defined' );
};

WP_CLI::add_hook(
	'before_wp_config_load',
	static function () use ( $wppu_handler ) {
		if ( defined( 'WP_ACCESSIBLE_HOSTS' ) ) {
			WP_CLI::error( 'allow-update-hosts.php: something else already set WP_ACCESSIBLE_HOSTS.' );
		}

		// Exact host names. Only servers that updates come from; never a
		// payment, shipping, email or marketing service.
		$hosts = array(
			'api.wordpress.org',            // update checks
			'downloads.wordpress.org',      // plugins and core
			'wpe-api.wpengine.com',         // the same on WP Engine: update checks
			'plugin-updates.wpengine.com',  // plugins
			'wpe-downloads.wpengine.com',   // core
			'woocommerce.com',              // extensions from WooCommerce.com
			'woothemes-products.s3.amazonaws.com',
		);
		define( 'WP_ACCESSIBLE_HOSTS', implode( ',', $hosts ) );
		set_error_handler( $wppu_handler, E_WARNING | E_NOTICE );
	}
);

// Only while wp-config.php loads. A handler that wp-config.php set itself stays.
WP_CLI::add_hook(
	'after_wp_config_load',
	static function () use ( $wppu_handler ) {
		$current = set_error_handler( $wppu_handler );
		restore_error_handler();
		if ( $current === $wppu_handler ) {
			restore_error_handler();
		}
	}
);
