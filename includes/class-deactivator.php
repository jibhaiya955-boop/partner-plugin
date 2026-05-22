<?php
/**
 * Plugin Deactivator class.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Deactivator
 */
class PPM_Deactivator {

	/**
	 * Run deactivation routines.
	 *
	 * Does NOT delete data — that is handled by uninstall.php.
	 *
	 * @since 1.0.0
	 */
	public static function deactivate() {
		// Flush rewrite rules so CPT slugs are removed.
		flush_rewrite_rules();
	}
}
