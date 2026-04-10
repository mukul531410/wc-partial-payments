<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.0.0
 * @package    kcg-partial-payment
 * @subpackage kcg-partial-payment/includes
 */



/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.0.0
 * @package    kcg-partial-payment
 * @subpackage kcg-partial-payment/includes
 * @author     Kings Crest Global <info@kingscrestglobal.com>
 */



// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}



class kcgpartial_features_init{
	protected $loader;
	protected $plugin_name;
	protected $plugin_version;



	public function __construct() {



		if ( defined( 'KCGPARTIAL_VERSION' ) ) {

			$this->plugin_version = KCGPARTIAL_VERSION;

		} else {

			$this->plugin_version = '1.0.0';

		}



		$this->plugin_name = 'kcg-partial-payment';

		$this->load_dependencies();

		$this->define_kcgpartial_admin_hooks();

		$this->define_kcgpartial_admin_global_settings_hooks();

		$this->define_kcgpartial_frontend_payment_processing_hooks();

		$this->define_kcgpartial_email_settings_hook();

		$this->define_kcgpartial_customer_dashboard_hook();



	}





	

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - kcgred_loader. Orchestrates the hooks of the plugin.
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
		require_once KCGPARTIAL_DIR . 'includes/class-kcgpartial-loader.php';



		/**
		 * KCG Partial Payment plugin helper functions
		 */
		require_once KCGPARTIAL_DIR . 'includes/kcg-helpers-deposit.php';



		/**
		 * The class responsible for defining deposits settings admin.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-deposit-admin.php';





		/**
		 * The class responsible for defining deposits global settings.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-deposit-global-settings-admin.php';



		/**
		 * The class responsible for creating order status.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-order-status.php';



		/**
		 * The class responsible for defining deposits.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-deposit.php';



		/**
		 * The class responsible for defining deposit frontend settings.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-deposit-frontend.php';





		/**
		 * The class responsible for defining deposit payment settings.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-deposit-payments.php';



		/**
		 * The class responsible for defining deposit email settings.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-register-emails.php';




		/**
		 * The class responsible for defining deposits settings admin.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-deposit-admin-product-ui.php';





		/**
		 * The class responsible for defining customer dashboard.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-customer-dashboard.php';



		/**
		 * The class responsible for getting manual payment.
		 */
		require_once KCGPARTIAL_DIR . 'includes/module/class-kcgpartial-get-manual-payment.php';


		$this->loader = new kcgpartial_loader();


	}







	/**
	 * Register all of the hooks related to the admin functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	public function define_kcgpartial_admin_hooks(){

		$kcgpartial_admin = new kcgpartial_deposit_admin( $this->get_plugin_name(), $this->get_version() );



		// Admin menu
		$this->loader->add_action( 'admin_menu', $kcgpartial_admin, 'kcgpartial_add_admin_menu' );



		// Load instalment fields
		$this->loader->add_action( 'wp_ajax_kcgpartial_schedule_field_callback', $kcgpartial_admin, 'kcgpartial_schedule_field_callback' );



		// save instalment plan data
		$this->loader->add_action( 'wp_ajax_kcgpartial_instalment_plan_save_callback', $kcgpartial_admin, 'kcgpartial_instalment_plan_save_callback' );



		// edit instalment plan data
		$this->loader->add_action( 'wp_ajax_kcgpartial_edit_plan_popup_modal_open_callback', $kcgpartial_admin, 'kcgpartial_edit_plan_popup_modal_open_callback' );



		// Update instalment plan data
		$this->loader->add_action( 'wp_ajax_kcgpartial_instalment_plan_update_callback', $kcgpartial_admin, 'kcgpartial_instalment_plan_update_callback' );



		// Remove instalment plan
		$this->loader->add_action( 'wp_ajax_kcgpartial_delete_schedule_plan_callback', $kcgpartial_admin, 'kcgpartial_delete_schedule_plan_callback' );



		// Bulk delete
		$this->loader->add_action( 'wp_ajax_kcgpartial_bulk_action_delete_callback', $kcgpartial_admin, 'kcgpartial_bulk_action_delete_callback' );

	}









	/**
	 * Register all of the hooks related to the admin global settings functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_kcgpartial_admin_global_settings_hooks() {
		$global_settings = new kcgpartial_admin_global_settings( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $global_settings, 'kcgpartial_enqueue_admin_styles' );


		// Load global data fields
		$this->loader->add_action( 'wp_ajax_kcgpartial_load_global_settings_options', $global_settings, 'kcgpartial_load_global_settings_options' );


		// Load fields by type
		$this->loader->add_action( 'wp_ajax_kcgpartial_load_fields_based_on_type', $global_settings, 'kcgpartial_load_fields_based_on_type' );


		// Save global data
		$this->loader->add_action( 'wp_ajax_kcgpartial_submission_global_data_callback', $global_settings, 'kcgpartial_submission_global_data_callback' );


		// Save reminder data
		$this->loader->add_action( 'wp_ajax_kcgpartial_submission_reminder_data_callback', $global_settings, 'kcgpartial_submission_reminder_data_callback' );




	   /**
		* Deposit order status
		*/
	   	$order_statuses = new KCGPartial_Order_Statuses();
		$order_statuses->register();



		/**
		* Deposit admin product ui
		*/
		if ( is_admin() ) {

			$deposit_admin_ui  = new KCGPartial_Deposit_Admin_Product_UI();

			$get_manual_payment = new KCGPartial_Get_Manual_Payment();

			$this->loader->add_action( 'woocommerce_product_data_tabs', $deposit_admin_ui, 'add_product_data_tab' );


			$this->loader->add_action( 'woocommerce_product_data_panels', $deposit_admin_ui, 'render_product_data_panel' );


			$this->loader->add_action( 'woocommerce_admin_process_product_object', $deposit_admin_ui, 'save_product_meta' );


			$this->loader->add_action( 'woocommerce_product_after_variable_attributes', $deposit_admin_ui, 'render_product_variation_fields', 10, 3 );


			$this->loader->add_action( 'woocommerce_save_product_variation', $deposit_admin_ui, 'save_deposit_override_meta' );


			$this->loader->add_action( 'admin_enqueue_scripts', $deposit_admin_ui, 'enqueue_admin_product_ui_scripts' );


			
			$this->loader->add_filter(
				'woocommerce_order_actions',
				$get_manual_payment,
				'add_manual_charge_action'
			);

			$this->loader->add_action(
				'woocommerce_order_action_kcg_charge_next_installment',
				$get_manual_payment,
				'handle_manual_charge'
			);

		}

	}


	/**
	 * Register all of the hooks related to the frontend payment processing
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_kcgpartial_frontend_payment_processing_hooks() {
		/**
		* Frontend deposit logic
		*/
		$deposit_frontend = new KCGPartial_Deposit_Frontend();


		// Apply deposit adjustments to cart item prices before totals are calculated
		$this->loader->add_action( 'woocommerce_before_calculate_totals', $deposit_frontend, 'apply_deposit_to_cart_items', 20, 1 );

		$this->loader->add_filter( 'woocommerce_cart_item_price', $deposit_frontend, 'filter_cart_item_price', 10, 3 );

		$this->loader->add_filter( 'woocommerce_cart_item_subtotal', $deposit_frontend, 'filter_cart_item_subtotal', 10, 3 );


		// Cart totals modification
		$this->loader->add_action( 'woocommerce_cart_totals_after_order_total', $deposit_frontend, 'cart_totals_rows' );


		// Checkout totals modification
		$this->loader->add_action( 'woocommerce_review_order_after_order_total', $deposit_frontend, 'checkout_totals_rows' );


		// When parent order is created, create child orders
		$this->loader->add_action( 'woocommerce_checkout_create_order', $deposit_frontend, 'on_checkout_create_order', 20, 2 );


		// Deposit/Partial Order Status Management
		$this->loader->add_action( 'woocommerce_payment_complete', $deposit_frontend, 'kcgpartial_manage_order_status_on_successful_payment' );



		// Update parent order status when child orders are paid
		$this->loader->add_action( 'woocommerce_order_status_changed', $deposit_frontend, 'update_parent_status', 10, 3 );


		// Display payment schedule on order details page
		$this->loader->add_action( 'woocommerce_order_details_after_order_table', $deposit_frontend, 'display_payment_schedule' );


		// Display payment schedule in admin order view
		// $this->loader->add_action( 'woocommerce_admin_order_data_after_order_details', $deposit_frontend, 'display_payment_schedule' );

		
		// KCG Partial Payment partial order meta box
		$this->loader->add_action( 'add_meta_boxes', $deposit_frontend, 'kcgpartial_partial_order_metabox' );


		// Add meta box for partial orders
		$this->loader->add_action( 'add_meta_boxes', $deposit_frontend, 'add_partial_orders_meta_box' );


		// Filter orders for new Orders screen
		$this->loader->add_filter( 'woocommerce_order_list_table_prepare_items_query_args', $deposit_frontend, 'filter_wc_orders_screen', 10, 1 );

    


		// Display payment schedule on frontend
		// $this->loader->add_action( 'woocommerce_order_details_after_order_table', $deposit_frontend, 'display_payment_schedule' );

		$this->loader->add_action( 'wp_enqueue_scripts', $deposit_frontend, 'enqueue_deposit_payment_scripts' );
		
	}
	

	/**
	 * Register all of the hooks related to the email settings functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_kcgpartial_email_settings_hook(){
		$kcgpartial_emails = new kcgpartial_deposit_email_settings( $this->get_plugin_name(), $this->get_version() );


		// Load deposit woocommerce email
		$this->loader->add_action( 'plugins_loaded', $kcgpartial_emails, 'kcgpartial_load_woocommerce_email' );


		// Deposit email trigger
		$this->loader->add_action( 'woocommerce_order_status_completed', $kcgpartial_emails, 'kcgpartial_deposit_email_trigger', 10, 1 );

		// Schedule installment reminder
		$this->loader->add_action( 'wp', $kcgpartial_emails, 'kcgpartial_remider_email_trigger' );

	}


	

	/**
	 * Register all of the hooks customer dashboard functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	public function define_kcgpartial_customer_dashboard_hook(){
		$customer_dashboard = new kcgpartial_customer_dashboard_modify( $this->get_plugin_name(), $this->get_version() );


		$this->loader->add_action( 'wp_enqueue_scripts', $customer_dashboard, 'kcgpartial_frontend_enqueue_styles' );


		// Load woocommerce template
		$this->loader->add_action( 'woocommerce_locate_template', $customer_dashboard, 'kcgpartial_load_woocommerce_template', 10, 3 );


		// Customize order item totals
		$this->loader->add_action( 'woocommerce_get_order_item_totals', $customer_dashboard, 'kcgpartial_customize_order_item_totals', 10, 3 );

		
		// Filter customer dashboard order
		$this->loader->add_action( 'woocommerce_my_account_my_orders_query', $customer_dashboard, 'kcgpartial_filter_customer_orders', 10, 2 );

		
		// Filter customer dashboard order actions
		$this->loader->add_filter( 'woocommerce_my_account_my_orders_actions', $customer_dashboard, 'kcgpartial_filter_customer_orders_actions', 10, 2 );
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
	 * @return    kcgred_loader Orchestrates the hooks of the plugin.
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