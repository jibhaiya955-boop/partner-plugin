<?php
/**
 * Custom Roles and Capabilities.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Roles
 *
 * Registers and manages partner roles and capabilities.
 */
class PPM_Roles {

	/**
	 * Partner capabilities list.
	 *
	 * @var array
	 */
	public static $partner_caps = array(
		'read'                          => true,
		'read_partner_dashboard'        => true,
		'manage_own_leads'              => true,
		'manage_own_customers'          => true,
		'manage_own_documents'          => true,
		'manage_own_invoices'           => true,
		'view_own_reports'              => true,
		'request_lms_access'            => true,
		// CPT caps — singular.
		'read_partner_lead'             => true,
		'edit_partner_lead'             => true,
		'delete_partner_lead'           => true,
		'read_partner_customer'         => true,
		'edit_partner_customer'         => true,
		'delete_partner_customer'       => true,
		'read_partner_document'         => true,
		'edit_partner_document'         => true,
		'delete_partner_document'       => true,
		'read_partner_invoice'          => true,
		'edit_partner_invoice'          => false,
		'delete_partner_invoice'        => false,
		'read_partner_report'           => true,
		'read_partner_lms_request'      => true,
		// CPT caps — plural.
		'edit_partner_leads'            => true,
		'edit_others_partner_leads'     => false,
		'delete_partner_leads'          => true,
		'publish_partner_leads'         => true,
		'read_private_partner_leads'    => false,
		'edit_partner_customers'        => false,
		'edit_others_partner_customers' => false,
		'delete_partner_customers'      => false,
		'publish_partner_customers'     => false,
		'edit_partner_documents'        => false,
		'edit_others_partner_documents' => false,
		'delete_partner_documents'      => false,
		'publish_partner_documents'     => false,
		'edit_partner_invoices'         => false,
		'edit_others_partner_invoices'  => false,
		'delete_partner_invoices'       => false,
		'publish_partner_invoices'      => false,
		'read_partner_reports'          => true,
		'read_partner_lms_requests'     => true,
	);

	/**
	 * Register partner roles. Called on 'init' and during activation.
	 */
	public function register_roles() {
		// Clean up deprecated roles if they exist
		remove_role( 'partner_manager' );
		remove_role( 'partner_staff' );

		// gold — full partner access.
		if ( ! get_role( 'gold' ) ) {
			add_role(
				'gold',
				__( 'Gold Partner', 'partner-portal-manager' ),
				self::$partner_caps
			);
		} else {
			// Ensure caps are up to date on plugin update.
			$role = get_role( 'gold' );
			foreach ( self::$partner_caps as $cap => $grant ) {
				if ( $grant ) {
					$role->add_cap( $cap );
				} else {
					$role->remove_cap( $cap );
				}
			}
		}

		// referral — full partner access.
		if ( ! get_role( 'referral' ) ) {
			add_role(
				'referral',
				__( 'Referral Partner', 'partner-portal-manager' ),
				self::$partner_caps
			);
		} else {
			$role = get_role( 'referral' );
			foreach ( self::$partner_caps as $cap => $grant ) {
				if ( $grant ) {
					$role->add_cap( $cap );
				} else {
					$role->remove_cap( $cap );
				}
			}
		}

		// silver — full partner access.
		if ( ! get_role( 'silver' ) ) {
			add_role(
				'silver',
				__( 'Silver Partner', 'partner-portal-manager' ),
				self::$partner_caps
			);
		} else {
			$role = get_role( 'silver' );
			foreach ( self::$partner_caps as $cap => $grant ) {
				if ( $grant ) {
					$role->add_cap( $cap );
				} else {
					$role->remove_cap( $cap );
				}
			}
		}

		// Grant admins all partner caps.
		$admin_role = get_role( 'administrator' );
		if ( $admin_role ) {
			foreach ( self::$partner_caps as $cap => $grant ) {
				$admin_role->add_cap( $cap );
			}
			// Admins can see others' data.
			$admin_role->add_cap( 'edit_others_partner_leads' );
			$admin_role->add_cap( 'read_private_partner_leads' );
			$admin_role->add_cap( 'edit_others_partner_customers' );
			$admin_role->add_cap( 'edit_others_partner_documents' );
			$admin_role->add_cap( 'edit_others_partner_invoices' );

		}
	}

	/**
	 * Remove partner roles on plugin uninstall.
	 */
	public static function remove_roles() {
		remove_role( 'gold' );
		remove_role( 'referral' );
		remove_role( 'silver' );
		remove_role( 'partner_manager' );
		remove_role( 'partner_staff' );
	}
}
