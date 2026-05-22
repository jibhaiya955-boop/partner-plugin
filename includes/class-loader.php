<?php
/**
 * The core plugin Loader class.
 *
 * Registers all hooks, loads all modules, and initialises the plugin.
 *
 * @package PartnerPortalManager
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PPM_Loader
 *
 * Orchestrates all plugin modules via the hook system.
 */
class PPM_Loader {

	/**
	 * Array of actions registered with WordPress.
	 *
	 * @var array
	 */
	protected $actions = array();

	/**
	 * Array of filters registered with WordPress.
	 *
	 * @var array
	 */
	protected $filters = array();

	/**
	 * Constructor. Loads dependencies, sets locale, defines hooks.
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->set_locale();
		$this->define_hooks();
	}

	/**
	 * Load all required class files.
	 */
	private function load_dependencies() {
		require_once PPM_PLUGIN_DIR . 'includes/helpers.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-license-manager.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-security.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-roles.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-permissions.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-post-types.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-dashboard.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-shortcodes.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-admin-menu.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-ajax.php';
		require_once PPM_PLUGIN_DIR . 'api/zoho-api.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-zoho-sync.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-documents.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-pdf-generator.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-invoices.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-reports.php';
		require_once PPM_PLUGIN_DIR . 'includes/class-lead-conversion.php';
	}

	/**
	 * Load plugin textdomain for translations.
	 */
	private function set_locale() {
		$this->add_action(
			'plugins_loaded',
			null,
			function () {
				load_plugin_textdomain(
					'partner-portal-manager',
					false,
					dirname( PPM_PLUGIN_BASENAME ) . '/languages/'
				);
			}
		);
	}

	/**
	 * Register all hooks for the plugin modules.
	 */
	private function define_hooks() {
		// Security layer — runs first.
		$security = new PPM_Security();
		$this->add_action( 'init', $security, 'init' );
		$this->add_action( 'template_redirect', $security, 'block_direct_cpt_access' );
		$this->add_filter( 'rest_authentication_errors', $security, 'restrict_rest_api' );

		// Custom roles.
		$roles = new PPM_Roles();
		$this->add_action( 'init', $roles, 'register_roles' );

		// Custom post types.
		$post_types = new PPM_Post_Types();
		$this->add_action( 'init', $post_types, 'register_post_types' );

		// License manager (hierarchical CPT)
		$licenses = new PPM_License_Manager();
		$this->add_action( 'init', $licenses, 'register_licenses' );

		// Admin menus.
		$admin_menu = new PPM_Admin_Menu();
		$this->add_action( 'admin_menu', $admin_menu, 'register_menus' );
		$this->add_action( 'admin_init', $admin_menu, 'register_settings' );
		$this->add_action( 'admin_enqueue_scripts', $admin_menu, 'enqueue_assets' );
		$this->add_action( 'show_user_profile', $admin_menu, 'render_user_tier_field' );
		$this->add_action( 'edit_user_profile', $admin_menu, 'render_user_tier_field' );
		$this->add_action( 'personal_options_update', $admin_menu, 'save_user_tier_field' );
		$this->add_action( 'edit_user_profile_update', $admin_menu, 'save_user_tier_field' );

		// Frontend dashboard.
		$dashboard = new PPM_Dashboard();
		$this->add_action( 'wp_enqueue_scripts', $dashboard, 'enqueue_assets' );

		// Shortcodes.
		$shortcodes = new PPM_Shortcodes();
		$this->add_action( 'init', $shortcodes, 'register_shortcodes' );

		// AJAX handlers.
		$ajax = new PPM_Ajax();
		$ajax->register_handlers( $this );

		$this->add_action( 'wp_ajax_ppm_download_opportunity_pdf', 'PPM_PDF_Generator', 'download_opportunity_pdf' );

		// Documents module.
		$documents = new PPM_Documents();
		$this->add_action( 'init', $documents, 'init' );

		// Invoices module.
		$invoices = new PPM_Invoices();
		$this->add_action( 'init', $invoices, 'init' );



		// Reports module.
		$reports = new PPM_Reports();
		$this->add_action( 'init', $reports, 'init' );

		// Zoho CRM lead sync module.
		$zoho_sync = new PPM_Zoho_Sync();
		$this->add_action( 'init', $zoho_sync, 'init' );

		// Opportunity conversion module.
		$lead_conversion = new PPM_Lead_Conversion();
		$this->add_action( 'init', $lead_conversion, 'init' );

		// Pre-get-posts: enforce data isolation sitewide.
		$permissions = new PPM_Permissions();
		$this->add_action( 'pre_get_posts', $permissions, 'enforce_data_isolation' );
		$this->add_filter( 'map_meta_cap', $permissions, 'map_meta_caps', 10, 4 );
	}

	// -----------------------------------------------------------------------
	// Hook registration helpers
	// -----------------------------------------------------------------------

	/**
	 * Register an action hook.
	 *
	 * @param string      $hook          The name of the WordPress action hook.
	 * @param object|null $component     The object containing the callback, or null for closure.
	 * @param mixed       $callback      Method name (string) or closure.
	 * @param int         $priority      Hook priority (default 10).
	 * @param int         $accepted_args Number of accepted arguments (default 1).
	 */
	public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->actions[] = compact( 'hook', 'component', 'callback', 'priority', 'accepted_args' );
	}

	/**
	 * Register a filter hook.
	 *
	 * @param string      $hook          The name of the WordPress filter hook.
	 * @param object|null $component     The object containing the callback.
	 * @param mixed       $callback      Method name (string) or closure.
	 * @param int         $priority      Hook priority (default 10).
	 * @param int         $accepted_args Number of accepted arguments (default 1).
	 */
	public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
		$this->filters[] = compact( 'hook', 'component', 'callback', 'priority', 'accepted_args' );
	}

	/**
	 * Execute all registered actions and filters.
	 */
	public function run() {
		foreach ( $this->filters as $filter ) {
			$cb = is_callable( $filter['callback'] )
				? $filter['callback']
				: array( $filter['component'], $filter['callback'] );
			add_filter( $filter['hook'], $cb, $filter['priority'], $filter['accepted_args'] );
		}

		foreach ( $this->actions as $action ) {
			$cb = is_callable( $action['callback'] )
				? $action['callback']
				: array( $action['component'], $action['callback'] );
			add_action( $action['hook'], $cb, $action['priority'], $action['accepted_args'] );
		}
	}
}
