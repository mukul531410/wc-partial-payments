<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://wpserviceshub.com/
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments/includes
 */



/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments/includes
 * @author     WP Services Hub <wpserviceshub.cse@gmail.com>
 */



// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}



class wpshpp_partial_features_init{
	protected $loader;
	protected $plugin_name;
	protected $plugin_version;



	public function __construct() {



		if ( defined( 'WPSHPP_VERSION' ) ) {

			$this->plugin_version = WPSHPP_VERSION;

		} else {

			$this->plugin_version = '1.0.0';

		}



		$this->plugin_name = 'wc-partial-payments';

		$this->load_dependencies();

		$this->define_wpshpp_partial_admin_hooks();

		$this->define_wpshpp_partial_admin_global_settings_hooks();

		$this->define_wpshpp_partial_frontend_payment_processing_hooks();

		$this->define_wpshpp_partial_email_settings_hook();

		$this->define_wpshpp_partial_customer_dashboard_hook();



	}





	

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */

	private function load_dependencies() {


		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once WPSHPP_DIR . 'includes/class-wpshpp-partial-loader.php';



		/**
		 * WP Partial Payments plugin helper functions
		 */
		require_once WPSHPP_DIR . 'includes/wpshpp-helpers-deposit.php';



		/**
		 * The class responsible for defining deposits settings admin.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-deposit-admin.php';





		/**
		 * The class responsible for defining deposits global settings.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-deposit-global-settings-admin.php';



		/**
		 * The class responsible for creating order status.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-order-status.php';



		/**
		 * The class responsible for defining deposits.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-deposit.php';



		/**
		 * The class responsible for defining deposit frontend settings.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-deposit-frontend.php';





		/**
		 * The class responsible for defining deposit payment settings.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-deposit-payments.php';



		/**
		 * The class responsible for defining deposit email settings.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-register-emails.php';




		/**
		 * The class responsible for defining deposits settings admin.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-deposit-admin-product-ui.php';





		/**
		 * The class responsible for defining customer dashboard.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-customer-dashboard.php';



		/**
		 * The class responsible for getting manual payment.
		 */
		require_once WPSHPP_DIR . 'includes/module/class-wpshpp-partial-get-manual-payment.php';


		$this->loader = new WPSHPP_partial_loader();


	}







	/**
	 * Register all of the hooks related to the admin functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	public function define_wpshpp_partial_admin_hooks(){

		$wpshpp_partial_admin = new WPSHPP_partial_deposit_admin( $this->get_plugin_name(), $this->get_version() );



		// Admin menu
		$this->loader->add_action( 'admin_menu', $wpshpp_partial_admin, 'wpshpp_partial_add_admin_menu' );



		// Load instalment fields
		$this->loader->add_action( 'wp_ajax_wpshpp_partial_schedule_field_callback', $wpshpp_partial_admin, 'wpshpp_partial_schedule_field_callback' );



		// save instalment plan data
		$this->loader->add_action( 'wp_ajax_wpshpp_instalment_plan_save_callback', $wpshpp_partial_admin, 'wpshpp_instalment_plan_save_callback' );



		// edit instalment plan data
		$this->loader->add_action( 'wp_ajax_wpshpp_edit_plan_popup_modal_open_callback', $wpshpp_partial_admin, 'wpshpp_edit_plan_popup_modal_open_callback' );



		// Update instalment plan data
		$this->loader->add_action( 'wp_ajax_wpshpp_instalment_plan_update_callback', $wpshpp_partial_admin, 'wpshpp_instalment_plan_update_callback' );



		// Remove instalment plan
		$this->loader->add_action( 'wp_ajax_wpshpp_delete_schedule_plan_callback', $wpshpp_partial_admin, 'wpshpp_delete_schedule_plan_callback' );



		// Bulk delete
		$this->loader->add_action( 'wp_ajax_wpshpp_bulk_action_delete_callback', $wpshpp_partial_admin, 'wpshpp_bulk_action_delete_callback' );

	}









	/**
	 * Register all of the hooks related to the admin global settings functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_wpshpp_partial_admin_global_settings_hooks() {
		$global_settings = new WPSHPP_partial_admin_global_settings( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $global_settings, 'wpshpp_partial_enqueue_admin_styles' );


		// Load global data fields
		$this->loader->add_action( 'wp_ajax_wpshpp_load_global_settings_options', $global_settings, 'wpshpp_load_global_settings_options' );


		// Load fields by type
		$this->loader->add_action( 'wp_ajax_wpshpp_load_fields_based_on_type', $global_settings, 'wpshpp_load_fields_based_on_type' );


		// Save global data
		$this->loader->add_action( 'wp_ajax_wpshpp_submission_global_data_callback', $global_settings, 'wpshpp_submission_global_data_callback' );


		// Save reminder data
		$this->loader->add_action( 'wp_ajax_wpshpp_submission_reminder_data_callback', $global_settings, 'wpshpp_submission_reminder_data_callback' );




	   /**
		* Deposit order status
		*/
	   	$order_statuses = new WPSHPP_Order_Statuses();
		$order_statuses->register();



		/**
		* Deposit admin product ui
		*/
		if ( is_admin() ) {

			$deposit_admin_ui  = new WPSHPP_partial_deposit_admin_Product_UI();

			$get_manual_payment = new WPSHPP_Get_Manual_Payment();

			$this->loader->add_action( 'woocommerce_product_data_tabs', $deposit_admin_ui, 'wpshpp_add_product_data_tab' );


			$this->loader->add_action( 'woocommerce_product_data_panels', $deposit_admin_ui, 'wpshpp_render_product_data_panel' );


			$this->loader->add_action( 'woocommerce_admin_process_product_object', $deposit_admin_ui, 'wpshpp_save_product_meta' );


			$this->loader->add_action( 'woocommerce_product_after_variable_attributes', $deposit_admin_ui, 'wpshpp_render_product_variation_fields', 10, 3 );


			$this->loader->add_action( 'woocommerce_save_product_variation', $deposit_admin_ui, 'wpshpp_save_deposit_override_meta' );


			$this->loader->add_action( 'admin_enqueue_scripts', $deposit_admin_ui, 'wpshpp_enqueue_admin_product_ui_scripts' );


			
			$this->loader->add_filter( 'woocommerce_order_actions', $get_manual_payment, 'wpshpp_add_manual_charge_action' );

			$this->loader->add_action( 'woocommerce_order_action_wpshpp_charge_next_installment', $get_manual_payment, 'wpshpp_handle_manual_charge' );

		}

	}


	/**
	 * Register all of the hooks related to the frontend payment processing
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_wpshpp_partial_frontend_payment_processing_hooks() {
		/**
		* Frontend deposit logic
		*/
		$deposit_frontend = new WPSHPP_partial_deposit_frontend();


		// Apply deposit adjustments to cart item prices before totals are calculated
		$this->loader->add_action( 'woocommerce_before_calculate_totals', $deposit_frontend, 'wpshpp_apply_deposit_to_cart_items', 20, 1 );

		$this->loader->add_filter( 'woocommerce_cart_item_price', $deposit_frontend, 'wpshpp_filter_cart_item_price', 10, 3 );

		$this->loader->add_filter( 'woocommerce_cart_item_subtotal', $deposit_frontend, 'wpshpp_filter_cart_item_subtotal', 10, 3 );


		// Cart totals modification
		$this->loader->add_action( 'woocommerce_cart_totals_after_order_total', $deposit_frontend, 'wpshpp_cart_totals_rows' );


		// Checkout totals modification
		$this->loader->add_action( 'woocommerce_review_order_after_order_total', $deposit_frontend, 'wpshpp_checkout_totals_rows' );


		// When parent order is created, create child orders
		$this->loader->add_action( 'woocommerce_checkout_create_order', $deposit_frontend, 'wpshpp_on_checkout_create_order', 20, 2 );


		// Deposit/Partial Order Status Management
		$this->loader->add_action( 'woocommerce_payment_complete', $deposit_frontend, 'wpshpp_partial_manage_order_status_on_successful_payment' );



		// Update parent order status when child orders are paid
		$this->loader->add_action( 'woocommerce_order_status_changed', $deposit_frontend, 'wpshpp_update_parent_status', 10, 3 );


		// Display payment schedule on order details page
		$this->loader->add_action( 'woocommerce_order_details_after_order_table', $deposit_frontend, 'wpshpp_display_payment_schedule' );


		// Display payment schedule in admin order view
		// $this->loader->add_action( 'woocommerce_admin_order_data_after_order_details', $deposit_frontend, 'wpshpp_display_payment_schedule' );

		
		// WP Partial Payments partial order meta box
		$this->loader->add_action( 'add_meta_boxes', $deposit_frontend, 'wpshpp_partial_order_metabox' );


		// Add meta box for partial orders
		$this->loader->add_action( 'add_meta_boxes', $deposit_frontend, 'wpshpp_add_partial_orders_meta_box' );


		// Filter orders for new Orders screen
		$this->loader->add_filter( 'woocommerce_order_list_table_prepare_items_query_args', $deposit_frontend, 'wpshpp_filter_wc_orders_screen', 10, 1 );

    


		// Display payment schedule on frontend
		// $this->loader->add_action( 'woocommerce_order_details_after_order_table', $deposit_frontend, 'wpshpp_display_payment_schedule' );

		$this->loader->add_action( 'wp_enqueue_scripts', $deposit_frontend, 'wpshpp_enqueue_deposit_payment_scripts' );
		
	}
	

	/**
	 * Register all of the hooks related to the email settings functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_wpshpp_partial_email_settings_hook(){
		$wpsh_pppartial_emails = new WPSHPP_partial_deposit_email_settings( $this->get_plugin_name(), $this->get_version() );


		// Load deposit woocommerce email
		$this->loader->add_action( 'plugins_loaded', $wpsh_pppartial_emails, 'wpshpp_partial_load_woocommerce_email' );


		// Deposit email trigger
		$this->loader->add_action( 'woocommerce_order_status_completed', $wpsh_pppartial_emails, 'wpshpp_partial_deposit_email_trigger', 10, 1 );

		// Schedule installment reminder
		$this->loader->add_action( 'wp', $wpsh_pppartial_emails, 'wpshpp_partial_remider_email_trigger' );

	}


	

	/**
	 * Register all of the hooks customer dashboard functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	public function define_wpshpp_partial_customer_dashboard_hook(){
		$customer_dashboard = new WPSHPP_partial_customer_dashboard_modify( $this->get_plugin_name(), $this->get_version() );


		$this->loader->add_action( 'wp_enqueue_scripts', $customer_dashboard, 'wpshpp_partial_frontend_enqueue_styles' );


		// Load woocommerce template
		$this->loader->add_action( 'woocommerce_locate_template', $customer_dashboard, 'wpshpp_partial_load_woocommerce_template', 10, 3 );


		// Customize order item totals
		$this->loader->add_action( 'woocommerce_get_order_item_totals', $customer_dashboard, 'wpshpp_partial_customize_order_item_totals', 10, 3 );

		
		// Filter customer dashboard order
		$this->loader->add_action( 'woocommerce_my_account_my_orders_query', $customer_dashboard, 'wpshpp_partial_filter_customer_orders', 10, 2 );

		
		// Filter customer dashboard order actions
		$this->loader->add_filter( 'woocommerce_my_account_my_orders_actions', $customer_dashboard, 'wpshpp_partial_filter_customer_orders_actions', 10, 2 );
	}



	

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}



	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since    1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}



	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since    1.0.0
	 * @return   Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}



	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since    1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->plugin_version;
	}

}