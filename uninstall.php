<?php
/**
 * Uninstall: remove plugin settings and per-product overrides.
 *
 * @package ReturnDeadlineLabel
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'rdlfw_settings' );
delete_post_meta_by_key( '_rdlfw_days' );
