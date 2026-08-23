<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://wpserviceshub.com/
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments/includes/module
 */


 

/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments/includes/module
 * @author     WP Services Hub <wpserviceshub.cse@gmail.com>
 */

 
// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}




class WPSHPP_partial_deposit_email_settings{
	
	/**
	 * The ID of this plugin.
	 *
     * @since      1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;



	
	/**
	 * The version of this plugin.
	 *
     * @since      1.0.0
	 * @access   private
	 * @var      string    $plugin_version    The current version of this plugin.
	 */
	private $plugin_version;


	
	/**
	 * Initialize the class and set its properties.
	 *
     * @since      1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $plugin_version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $plugin_version ) {
		$this->plugin_name = $plugin_name;
		$this->plugin_version = $plugin_version;
	}




	

	/**
	 * WP Partial Payments load woocommerce deposit email
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_load_woocommerce_email(){

		if (class_exists('WooCommerce')) {
			// Deposit email registration
			add_action( 'woocommerce_email_classes', [$this, 'wpshpp_partial_register_deposit_woocommerce_email'] );


			// Full paid email registration
			add_action( 'woocommerce_email_classes', [$this, 'wpshpp_partial_register_full_paid_woocommerce_email'] );


			// Payment overdue email registration
			add_action( 'woocommerce_email_classes', [$this, 'wpshpp_partial_register_new_order_woocommerce_email'] );


			// Reminder email registration
			add_action( 'woocommerce_email_classes', [$this, 'wpshpp_partial_register_reminder_woocommerce_email'] );


			// Load email template
			add_action( 'woocommerce_locate_template', [$this, 'wpshpp_partial_load_email_template'], 10, 3 );


			// Trigger deposit email trigger
			// add_action( 'woocommerce_order_status_partially-paid', [$this, 'wpshpp_partial_deposit_email_trigger'], 10, 1 );


			// Trigger full paid email trigger
			add_action( 'woocommerce_order_status_completed', [$this, 'wpshpp_partial_full_payment_email_trigger'], 10, 1 );


			// Trigger payment overdue email trigger
			// add_action( 'woocommerce_order_status_pending', [$this, 'wpshpp_partial_new_order_email_trigger'], 10, 1 );


			// Stop Processing Email for Multiple Conditions
			add_filter('woocommerce_email_enabled_customer_processing_order', [$this, 'wpshpp_partial_deposit_woocommerce_email_conditionally_trigger'], 10, 2);


			// Stop completed Email for Multiple Conditions
			add_filter('woocommerce_email_enabled_customer_completed_order', [$this, 'wpshpp_partial_disable_completed_email_conditionally'], 10, 2);
			

			// Stop New Order Email for Multiple Conditions
			add_filter('woocommerce_email_enabled_new_order', [$this, 'wpshpp_partial_disable_new_order_email_conditionally'], 10, 2);
			

			// Trigger reminder email
			add_action('wpshpp_partial_check_installment_reminders', [$this, 'wpshpp_partial_check_and_send_installment_reminders']);
			

			// add_action('init', [$this, 'wpshpp_partial_check_cron_job_reminder_email']);
		}

    }


	

	/**
	 * WP Partial Payments deposit email init
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_register_deposit_woocommerce_email( $email_classes ){
		require_once WPSHPP_DIR . 'includes/emails/class-wc-deposit-email.php';
		
        $email_classes['WC_deposit_Email'] = new WC_Deposit_Email();
		
        return $email_classes;
    }


	

	/**
	 * WP Partial Payments Full Paid email init
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_register_full_paid_woocommerce_email( $email_classes ){
		require_once WPSHPP_DIR . 'includes/emails/class-wc-full-paid-email.php';

        $email_classes['WC_fullpaid_Email'] = new WC_Full_Payment_Email();

        return $email_classes;

    }



	

	/**
	 * WP Partial Payments Payment overdue email init
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_register_new_order_woocommerce_email( $email_classes ){
		require_once WPSHPP_DIR . 'includes/emails/class-wc-new-order-email.php';

        $email_classes['wc_admin_new_order_email'] = new WC_admin_new_order_Email();

        return $email_classes;
    }




	/**
	 * WP Partial Payments Reminder email init
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_register_reminder_woocommerce_email( $email_classes ){
		require_once WPSHPP_DIR . 'includes/emails/class-wc-reminder-email.php';
		
        $email_classes['wc_reminder_email'] = new WC_Reminder_Email();

        return $email_classes;
	}


	

	/**
	 * WP Partial Payments load email template
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_load_email_template( $template, $template_name, $template_path ){
		$template_path = WPSHPP_DIR . 'includes/emails/';

		if ( file_exists( $template_path . $template_name ) ) {
			$template = $template_path . $template_name;
		}

		return $template;
	}




	/**
	 * WP Partial Payments deposit email trigger
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_deposit_email_trigger( $order_id ){
        $order = wc_get_order( $order_id );

        if ( $order->get_status() == 'completed' ) {
            return false;
        }

        // Use WooCommerce's email system
	    $mailer = WC()->mailer();
	    $emails = $mailer->get_emails();

	    if (isset($emails['WC_deposit_Email'])) {
	        $emails['WC_deposit_Email']->trigger($order_id, $order->get_billing_email());
	    }
    }




	/**
	 * WP Partial Payments Stop Processing Email Based on Order Meta/Status
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_deposit_woocommerce_email_conditionally_trigger( $enabled, $order ) {
	    if (!$order) {
	        return $enabled;
	    }

	    $parent_order_id = $order->get_parent_id();
    	$schedule_data = $order->get_meta( '_wpshpp_child_order_ids' );

		$logger = wc_get_logger();
		$context = array('source' => 'wpshpp-processing-email-off');
		
    	$order_role = $order->get_meta( '_wpshpp_payment_role' );

	    if($order_role == 'parent' || $order_role == 'child') {
	    	if($parent_order_id) {
        		$parent_order = wc_get_order( $parent_order_id );
    			$schedule_data = $parent_order->get_meta( '_wpshpp_child_order_ids' );
	    	}

			if(!empty($schedule_data)) {
		        // Use WooCommerce's email system
			    $mailer = WC()->mailer();
			    $emails = $mailer->get_emails();


				// $firstKey = array_key_first($schedule_data);
				$last_key = array_key_last($schedule_data);

				if(in_array($order->get_id(), $schedule_data)) {
					$index = array_search($order->get_id(), $schedule_data); 

		            if( $last_key != $index ) {
					    if ( isset($emails['WC_deposit_Email']) && $order->is_paid() ) {
					        $emails['WC_deposit_Email']->trigger($parent_order_id, $parent_order->get_billing_email());
					    }
		            }
				} else {
				    if ( isset($emails['WC_deposit_Email']) && $order->is_paid() ) {
				        $emails['WC_deposit_Email']->trigger($order->get_id(), $order->get_billing_email());
				    }
				}
			}

    		return false;
	    }

	    return $enabled; // Send email normally for other orders
	}




	/**
	 * WP Partial Payments Full Payment email trigger
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_full_payment_email_trigger( $order_id ){
        $order = wc_get_order( $order_id );

        // Use WooCommerce's email system
	    $mailer = WC()->mailer();
	    $emails = $mailer->get_emails();
	    $schedule_data = $order->get_meta( '_wpshpp_child_order_ids' );

		if ( function_exists( 'wcs_order_contains_renewal' ) && wcs_order_contains_renewal( $order ) ) {
			return;
		}

	    if ( isset($emails['WC_fullpaid_Email']) && !empty($schedule_data) ) {
	        $emails['WC_fullpaid_Email']->trigger($order_id, $order->get_billing_email());
	    }
    }




	/**
	 * WP Partial Payments Stop Completed Email Based on Order Meta/Status
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_disable_completed_email_conditionally( $enabled, $order ) {
	    if (!$order) {
	        return $enabled;
	    }

		// $logger = wc_get_logger();
		// $context = array('source' => 'wpshpp-complete-email-off');

	    $schedule_data = $order->get_meta( '_wpshpp_child_order_ids' );

	    if( !empty($schedule_data) ) {
        	if( $order->get_status() === 'completed' ) {
		        return false;
        	}
	    }

	    return $enabled; // Send email normally for other orders
    }





	/**
	 * WP Partial Payments Payment Overdue email trigger
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_new_order_email_trigger( $order_id ){
        $order = wc_get_order( $order_id );

        // Use WooCommerce's email system
	    $mailer = WC()->mailer();
	    $emails = $mailer->get_emails();

	    if (isset($emails['wc_admin_new_order_email'])) {
	        $emails['wc_admin_new_order_email']->trigger( $order_id );
	    }
	}




	/**
	 * WP Partial Payments Stop Admin New Order Email Based on Order Meta/Status
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_disable_new_order_email_conditionally( $enabled, $order ){
	    if (!$order) {
	        return $enabled;
	    }

	    $parent_order_id = $order->get_parent_id();
    	$schedule_data = $order->get_meta( '_wpshpp_child_order_ids' );

		// $logger = wc_get_logger();
		// $context = array('source' => 'wpshpp-processing-email-off');


    	$order_role = $order->get_meta( '_wpshpp_payment_role' );

	    if($order_role == 'parent' || $order_role == 'child') {
	    	if($parent_order_id) {
        		$parent_order = wc_get_order( $parent_order_id );
    			$schedule_data = $parent_order->get_meta( '_wpshpp_child_order_ids' );
	    	}

			if(!empty($schedule_data)) {
		        // Use WooCommerce's email system
			    $mailer = WC()->mailer();
			    $emails = $mailer->get_emails();

				if(in_array($order->get_id(), $schedule_data)) {
				    if ( isset($emails['wc_admin_new_order_email']) ) {
			        	$emails['wc_admin_new_order_email']->trigger($parent_order_id);
				    }
				} else {
				    if ( isset($emails['wc_admin_new_order_email']) ) {
			        	$emails['wc_admin_new_order_email']->trigger($order->get_id());
				    }
				}
			}

    		return false;
	    }

	    return $enabled; // Send email normally for other orders
	}





	/**
	 * WP Partial Payments schedule reminder email
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_remider_email_trigger(){
		if (!wp_next_scheduled('wpshpp_partial_check_installment_reminders')) {
			wp_schedule_event( time(), 'hourly', 'wpshpp_partial_check_installment_reminders' );
		}
	}




	/**
	 * WP Partial Payments customer reminder email trigger
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_check_and_send_installment_reminders(){
		// Use WooCommerce's email system
		$mailer = WC()->mailer();
		$emails = $mailer->get_emails();

    
		// $logger = wc_get_logger();
		// $context = array('source' => 'installment-reminders');

		
		// Get reminder days before due date (default 3 days)
		$reminder_data = get_option('wpshpp_partial_reminder_settings');
		$reminder_data = !empty($reminder_data) ? json_decode($reminder_data, true) : '';
		$reminder_status = !empty($reminder_data) ? $reminder_data['wpshpp-partial-reminder-status'] : 0;


		if($reminder_status == true) {
			$reminder_days = !empty($reminder_data) ? $reminder_data['wpshpp-partial-reminder-days'] : '';

			// Calculate target date (today + reminder days)
			$target_date = date('Y-m-d', strtotime("+{$reminder_days} days"));
			// $logger->info('Checking for installments due on: ' . $target_date, $context);

			// Query for child orders
			$args = array(
				'post_type'   	=> 'shop_order',
				'status' 		=> 'wc-pending', // without wc-
				'orderby'		=> 'id',
				'order'			=> 'ASC',
				'limit'  		=> -1,          // get all orders
			);

			$installments = wc_get_orders( $args );

			if(!empty($installments)) {
				$payment_plans = get_option('wpshpp_partial_get_plan_lists');
				$payment_plans = !empty($payment_plans) ? json_decode($payment_plans, true) : '';

				foreach ($installments as $installment) {
					$order_id = $installment->get_id();

					if($installment->get_parent_id()) {
						$parent = wc_get_order( $installment->get_parent_id() );
						$deposit_plan = $parent->get_meta('_wpshpp_has_payment_plan');
						$child_ids = (array) $parent->get_meta( '_wpshpp_child_order_ids' );

						foreach ( $parent->get_items() as $key => $line_item ) {
							$product_id = $line_item->get_product_id();
							$variation_id = $line_item->get_variation_id();

							if($deposit_plan == 'yes') {
								$prod_status = get_post_meta($product_id, '_wpshpp_partial_enable_deposit', true);
								$override_status = get_post_meta($variation_id, '_wpshpp_partial_enable_deposit_override', true);

								if($override_status == 'yes') {
									$selected_plan = get_post_meta($variation_id, '_wpshpp_partial_payment_override_plan', true);
								} else if($prod_status == 'yes') {
									$selected_plan = get_post_meta($product_id, '_wpshpp_partial_payment_plan', true);
								} else {
									$settings_data = get_option('wpshpp_partial_global_settings');
									$settings_data = json_decode($settings_data, true);
									$selected_plan = isset($settings_data['wpshpp-partial-deposit-global-plan']) ? $settings_data['wpshpp-partial-deposit-global-plan'] : '';
								}

								$plan_details = $payment_plans[$selected_plan];
								$plan_details = isset($plan_details['schedule-data']) ? $plan_details['schedule-data'] : '';
								$inst_key = array_search($installment->get_id(), $child_ids);
								$inst_item = isset($plan_details[$inst_key]) ? $plan_details[$inst_key] : '';
								$interval_value = isset($inst_item['interval_value']) ? $inst_item['interval_value'] : '';
								$interval_time = isset($inst_item['interval_time']) ? $inst_item['interval_time'] : '';
								$reminder_email_status = get_post_meta($installment->get_id(), 'wpshpp-partial_reminder_email_status', true);
								$order_time = $installment->get_date_created()->getTimestamp();
								$order_created = date( 'Y-m-d', $order_time );
								$scheduled_time = $this->wpshpp_partial_calculate_date_from_period($order_created, $interval_value, $interval_time);

								if ( isset($emails['wc_reminder_email']) && ($reminder_email_status !== 'yes') && ($scheduled_time == $target_date) ) {
									$emails['wc_reminder_email']->trigger($installment->get_id(), $parent->get_billing_email());
									update_post_meta($installment->get_id(), 'wpshpp-partial_reminder_email_status', 'yes');
									// $logger->info('Reminder email trigger: ' . $installment->get_id(), $context);
								}
							}
						}
					}
				}
			}
		}
	}




	public function wpshpp_partial_check_cron_job_reminder_email(){
		// Use WooCommerce's email system
		$mailer = WC()->mailer();
		$emails = $mailer->get_emails();

		$logger = wc_get_logger();
		$context = array('source' => 'installment-reminders');

		
		// Get reminder days before due date (default 3 days)
		$reminder_data = get_option('wpshpp_partial_reminder_settings');
		$reminder_data = !empty($reminder_data) ? json_decode($reminder_data, true) : '';
		$reminder_status = !empty($reminder_data) ? $reminder_data['wpshpp-partial-reminder-status'] : 0;

		if($reminder_status == true) {
			$reminder_days = !empty($reminder_data) ? $reminder_data['wpshpp-partial-reminder-days'] : '';

			// Calculate target date (today + reminder days)
			$target_date = date('Y-m-d', strtotime("+{$reminder_days} days"));
			$logger->info('Checking for installments due on: ' . $target_date, $context);

			// Query for child orders
			$args = array(
				'post_type'   	=> 'shop_order',
				'status' 		=> 'wc-pending', // without wc-
				'orderby'		=> 'id',
				'order'			=> 'ASC',
				'limit'  		=> -1,          // get all orders
			);

			$installments = wc_get_orders( $args );

			if(!empty($installments)) {
				$payment_plans = get_option('wpshpp_partial_get_plan_lists');
				$payment_plans = !empty($payment_plans) ? json_decode($payment_plans, true) : '';

				foreach ($installments as $installment) {
					$order_id = $installment->get_id();

					if($installment->get_parent_id()) {
						$parent = wc_get_order( $installment->get_parent_id() );
						$deposit_plan = $parent->get_meta('_wpshpp_has_payment_plan');
						$child_ids = (array) $parent->get_meta( '_wpshpp_child_order_ids' );

						foreach ( $parent->get_items() as $key => $line_item ) {
							$product_id = $line_item->get_product_id();
							$variation_id = $line_item->get_variation_id();

							if($deposit_plan == 'yes') {
								$prod_status = get_post_meta($product_id, '_wpshpp_partial_enable_deposit', true);
								$override_status = get_post_meta($variation_id, '_wpshpp_partial_enable_deposit_override', true);

								if($override_status == 'yes') {
									$selected_plan = get_post_meta($variation_id, '_wpshpp_partial_payment_override_plan', true);
								} else if($prod_status == 'yes') {
									$selected_plan = get_post_meta($product_id, '_wpshpp_partial_payment_plan', true);
								} else {
									$settings_data = get_option('wpshpp_partial_global_settings');
									$settings_data = json_decode($settings_data, true);
									$selected_plan = $settings_data['wpshpp-partial-deposit-global-plan'];
								}

								$plan_details = $payment_plans[$selected_plan];
								$plan_details = $plan_details['schedule-data'];
								$inst_key = array_search($installment->get_id(), $child_ids);
								$inst_item = $plan_details[$inst_key];
								$interval_value = $inst_item['interval_value'];
								$interval_time = $inst_item['interval_time'];
								$reminder_email_status = get_post_meta($installment->get_id(), 'wpshpp-partial_reminder_email_status', true);
								$order_time = $installment->get_date_created()->getTimestamp();
								$order_created = date( 'Y-m-d', $order_time );
								$scheduled_time = $this->wpshpp_partial_calculate_date_from_period($order_created, $interval_value, $interval_time);

								if ( isset($emails['wc_reminder_email']) && ($reminder_email_status !== 'yes') && ($scheduled_time == $target_date) ) {
									$emails['wc_reminder_email']->trigger($installment->get_id(), $parent->get_billing_email());
									update_post_meta($installment->get_id(), 'wpshpp-partial_reminder_email_status', 'yes');
									$logger->info('Reminder email trigger: ' . $installment->get_id(), $context);
								}
							}
						}
					}
				}
			}
		}
	}





	/**
	 * WP Partial Payments calculate time from period
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_calculate_date_from_period($start_date, $duration, $period = 'day', $format = 'Y-m-d') {
		// Convert start date to DateTime object
		// Handle different date formats
		if (strpos($start_date, '-') !== false) {
			$parts = explode('-', $start_date);
			// Check if it's d-m-y or Y-m-d format
			if (strlen($parts[0]) == 2) {
				// d-m-y format
				$date = DateTime::createFromFormat('d-m-y', $start_date);
			} else {
				// Y-m-d format
				$date = new DateTime($start_date);
			}
		} else {
			$date = new DateTime($start_date);
		}

		// Calculate based on period type
		switch (strtolower($period)) {
			case 'day':
				$date->modify("+{$duration} day");
				break;

			case 'week':
				$days = $duration * 7;
				$date->modify("+{$days} day");
				break;
				
			case 'month':
				$date->modify("+{$duration} month");
				break;
				
			case 'year':
				$date->modify("+{$duration} year");
				break;
				
			default:
				return false;
		}
		
		return $date->format($format);
	}
	
}