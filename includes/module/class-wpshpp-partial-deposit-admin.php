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


class WPSHPP_partial_deposit_admin{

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
	 * Add WP Partial Payments navigation
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_add_admin_menu() {
        add_menu_page( 
            'WP Partial Payments',        // Page title
            'WP Partial Payments',        // Menu title
            'manage_options',
            'wc-partial-payments',                // Menu slug
            [$this, 'wpshpp_partial_admin_navigation'], // Callback function
            'dashicons-buddicons-groups'
        );
		
		add_submenu_page(
			'wc-partial-payments', 
			'Instalment Plan', 
			'Instalment Plan', 
			'manage_options', 
			'wpshpp-partial-instalment-plan', 
			[$this, 'wpshpp_partial_admin_instalment_plan_navigation']
		);
	}



	/**
	 * WP Partial Payments navigation Callback
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_admin_navigation(){
        $nonce = wp_create_nonce('wpshpp_partial_tab_nonce');
            
        // Verify nonce
        if(isset($_GET['tab'])){
            if (!isset($_GET['_wpnonce']) && !wp_verify_nonce(sanitize_key($_GET['_wpnonce']), 'wpshpp_partial_tab_nonce')) {
                echo '<div class="notice notice-error"><p>Security check failed.</p></div>';
                return;
            }
        }

		$global_settings = new WPSHPP_partial_admin_global_settings( $this->plugin_name, $this->plugin_version );
		?>
		<div class="wc-partial-payments-container">
			<?php $global_settings->WPSHPP_partial_admin_global_settings_init(); ?>
		</div>
		<?php
    }



	/**
	 * WP Partial Payments navigation instalment plan Callback
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_admin_instalment_plan_navigation(){
        $nonce = wp_create_nonce('wpshpp_partial_tab_nonce');
            
        // Verify nonce
        if(isset($_GET['tab'])){
            if (!isset($_GET['_wpnonce']) && !wp_verify_nonce(sanitize_key($_GET['_wpnonce']), 'wpshpp_partial_tab_nonce')) {
                echo '<div class="notice notice-error"><p>Security check failed.</p></div>';
                return;
            }
        }
		?>
		<div class="wc-partial-payments-container">
			<h1 class="wpshpp-partial-heading">Add Plan</h1>
			<div class="wpshpp-partial-plan-create-form-wrapper">
				<form method="post">
					<div class="wpshpp-partial-add-plan-form-wrapper">
						<div class="wc-partial-payments-field">
							<label>Plan Name</label>
							<input type="text" name="wpshpp-partial-plan-name" class="wpshpp-partial-input" placeholder="Plan name" required>
						</div>
						
						<div class="wc-partial-payments-field">
							<label>Number of instalments</label>
							<input type="text"  name="wpshpp-partial-plan-instalment" class="wpshpp-partial-input" placeholder="Number of instalment" required>
						</div>

						<div class="wc-partial-payments-plan-schedule-wrap">Add number of instalments to schedule instalment</div>
					</div>
					
					<div class="wc-partial-payments-field-submission">
						<button type="submit" class="button button-primary button-large wpshpp-partial-plan-save"> <span class="dashicons dashicons-plus-alt"></span> Add Plan</button>
					</div>
				</form>
			</div>
		</div>
		<div class="wc-partial-payments-container">
			<h1 class="wpshpp-partial-heading">Plan Lists</h1>
			<div class="wpshpp-partial-plan-list-wrapper">
				<?php 
				$plan_list = get_option('wpshpp_partial_get_plan_lists');
				$plan_data = json_decode($plan_list, true);
				// delete_option('wpshpp_partial_get_plan_lists');
				if(!empty($plan_data)):
				?>
				<div class="alignleft actions bulkactions" style="margin-bottom: 10px;">
					<form method="get">
						<label for="bulk-action-selector-top">Select bulk action</label><br/>
						<select name="action" id="bulk-action-selector-top">
							<option value="-1">Bulk actions</option>
							<option value="delete">Delete</option>
						</select>
						<input type="submit" name="bulk_action" id="doaction" class="button action" value="Apply">
					</form>
				</div>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th width="2%" style="padding: 0 2px;"><input type="checkbox" name="wpshpp_partial_select_all"></th>
							<th width="50%">Plan Name</th>
							<th width="18%">Instalments</th>
							<th width="30%">Actions</th>
						</tr>
					</thead>
					<tbody id="wpshpp-partial-plan-list">
						<?php foreach ($plan_data as $plan_id => $plan){ ?>
						<tr data-id="<?php echo esc_html($plan_id); ?>">
							<td><input type="checkbox" name="wpshpp_partial_plan_ids[]" value="<?php echo esc_attr($plan_id); ?>"></td>
							<td class="wpshpp-partial-plan-name">
								<strong><?php echo esc_html($plan['plan-name']); ?></strong>
							</td>
							<td class="wpshpp-partial-instalments">
								<strong><?php echo esc_html($plan['instalment']); ?></strong>
							</td>
							<td>
								<button class="button button-small wpshpp-partial-edit-plan" data-id="<?php echo esc_attr($plan_id); ?>">
									<span class="dashicons dashicons-edit"></span> Edit
								</button>
								<button class="button button-small wpshpp-partial-delete-plan" data-id="<?php echo esc_attr($plan_id); ?>">
									<span class="dashicons dashicons-trash"></span> Delete
								</button>
							</td>
						</tr>
						<?php } ?>
					</tbody>
				</table>
				<?php else: ?>
					<p>No plans exists.</p>
				<?php endif; ?>
			</div>
		</div>
		<div class="wc-partial-payments-editplan-popup-wrapper">
			<div class="wpshpp-partial-popup-content">
				<span class="close-modal">&times;</span>
				<h2>Edit Plan</h2>
				<div class="wpshpp-partial-plan-create-form-wrapper">
					<form method="post">
						<input type="hidden" name="wpshpp_partial_plan_id" required="">
						<div class="wpshpp-partial-add-plan-form-wrapper">
							<div class="wc-partial-payments-field">
								<label>Plan Name</label>
								<input type="text" name="wpshpp-partial-plan-name" class="wpshpp-partial-input" placeholder="Plan name" required="">
							</div>
							
							<div class="wc-partial-payments-field">
								<label>Number of instalments</label>
								<input type="text" name="wpshpp-partial-plan-instalment" class="wpshpp-partial-input" placeholder="Number of instalment" required="">
							</div>

							<div class="wc-partial-payments-plan-schedule-wrap">Add number of instalments to schedule instalment</div>
						</div>
						
						<div class="wc-partial-payments-field-submission">
							<button type="submit" class="button button-primary button-large wpshpp-partial-update-plan">Update plan</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}




	/**
	 * WP Partial Payments load delete plan callback
	 *
     * @since      1.0.0
	 */
	public function wpshpp_delete_schedule_plan_callback(){
		// Check for nonce security      
        check_ajax_referer('wpshpp_partial_ajax_nonce_action', 'nonce');
        $plan_id = isset($_REQUEST['plan_id']) ? sanitize_text_field($_REQUEST['plan_id']) : '';
		$get_plans = get_option('wpshpp_partial_get_plan_lists');
		$get_plans = json_decode($get_plans, true);
		unset($get_plans[$plan_id]); 

		$updated_plans = json_encode($get_plans);

		delete_option('wpshpp_partial_get_plan_lists');
		add_option('wpshpp_partial_get_plan_lists', $updated_plans);

		$args = array(
			'status'		=> true,
			'plan-id'		=> $plan_id,
		);

		wp_send_json($args);
		wp_die();
	}



	

	/**
	 * WP Partial Payments bulk action delete callback
	 *
     * @since      1.0.0
	 */
    public function wpshpp_bulk_action_delete_callback() {
		// Check for nonce security      
        check_ajax_referer('wpshpp_partial_ajax_nonce_action', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        global $wpdb;
        
        $plan_ids = isset($_REQUEST['form-data']) ? array_map('sanitize_text_field', wp_unslash($_REQUEST['form-data'])) : array();

        if(!empty($plan_ids)) {
			$get_plans = get_option('wpshpp_partial_get_plan_lists');
			$get_plans = json_decode($get_plans, true);

            foreach($plan_ids as $id) {
				unset($get_plans[$id]); 
            }
			
	
			$updated_plans = json_encode($get_plans);
	
			delete_option('wpshpp_partial_get_plan_lists');
			add_option('wpshpp_partial_get_plan_lists', $updated_plans);

            $args = array(
                'status'	=> true,
                'message'  	=> 'Delete selected plan successfully.',
            );
        } else {
            $args = array(
                'status'	=> false,
                'message'  	=> 'Something is wrong to delete plan',
            );
        }

		wp_send_json($args);
		wp_die();
    }



	/**
	 * WP Partial Payments load popup modal to edit plan callback
	 *
     * @since      1.0.0
	 */
	public function wpshpp_edit_plan_popup_modal_open_callback(){
		// Check for nonce security      
        check_ajax_referer('wpshpp_partial_ajax_nonce_action', 'nonce');
        $plan_id = isset($_REQUEST['plan-id']) ? sanitize_text_field($_REQUEST['plan-id']) : '';
		$get_plans = get_option('wpshpp_partial_get_plan_lists');
		$get_plans = json_decode($get_plans, true);
		$plan_data = $get_plans[$plan_id];
		$schedule = $plan_data['schedule-data'];

		$time_slot = array(
			'day'	=> 'Day(s)',
			'week'	=> 'Week(s)',
			'month'	=> 'Month(s)',
			'year'	=> 'Year(s)',
		);

		$shedule_data = '';
		if(!empty($schedule)) {
			$count = 1;
			foreach($schedule as $data){
				// var_dump($data);
				$shedule_data .= '<div class="wpshpp-partial-instalment-row">';
					$shedule_data .= '<div class="wc-partial-payments-field">';
						$shedule_data .= '<label>Installment Percentage</label>';
						$shedule_data .= '<input type="text" name="wpshpp-partial-plan-value[]" class="wpshpp-partial-input" placeholder="Installment Percentage" value="'.esc_html($data['instalment_value']).'" required>';
					$shedule_data .= '</div>';
					
					if($count > 1):
						$shedule_data .= '<div class="wc-partial-payments-field">';
							$shedule_data .= '<label>Interval Time</label>';
							$shedule_data .= '<input type="text" name="wpshpp-partial-interval-value[]" class="wpshpp-partial-input" placeholder="Installment Value" value="'.esc_html($data['interval_value']).'" required>';
						$shedule_data .= '</div>';

						$shedule_data .= '<div class="wc-partial-payments-field">';
							$shedule_data .= '<select class="wpshpp-partial-input" name="wpshpp-partial-plan-interval-time[]" required="required">';
								foreach($time_slot as $time_key => $time_value) {
									$time_selected = ($data['interval_time'] == $time_key) ? 'selected' : '';
									$shedule_data .= '<option value="'.esc_attr($time_key).'" '.esc_attr($time_selected).'>'.esc_html($time_value).'</option>';
								}
							$shedule_data .= '</select>';
						$shedule_data .= '</div>';
					endif;

					// if($count > 1):
					// $shedule_data .= '<div class="wc-partial-payments-field">';
					// 	$shedule_data .= '<label>Interval</label>';
					// 	$shedule_data .= '<div class="wpshpp-partial-plan-datepicker-wrap">';
					// 		$shedule_data .= '<input type="text"  name="wpshpp-partial-plan-interval[]" class="wpshpp-partial-input datepicker" placeholder="2025-12-19" value="'.esc_html($data['interval_value']).'" required readonly>';
					// 		$shedule_data .= '<button type="button" class="wpshpp-partial-clear-date" class="btn btn-secondary">Clear</button>';
					// 	$shedule_data .= '</div>';
					// $shedule_data .= '</div>';
					// endif;
					
				$shedule_data .= '</div>';

				$count++;
			}
		}

		$args = array(
			'status'		=> true,
			'plan-name'		=> $plan_data['plan-name'],
			'instalments'	=> $plan_data['instalment'],
			'schdule-data'	=> $shedule_data,
		);

		wp_send_json($args);
		wp_die();
	}


	/**
	 * WP Partial Payments update plan data callback
	 *
     * @since      1.0.0
	 */
	public function wpshpp_instalment_plan_update_callback(){
		// Check for nonce security      
        check_ajax_referer('wpshpp_partial_ajax_nonce_action', 'nonce');
		$get_plans = get_option('wpshpp_partial_get_plan_lists');
		$get_plans = json_decode($get_plans, true);
		
        $plan_id = isset($_REQUEST['plan_id']) ? sanitize_text_field($_REQUEST['plan_id']) : '';
        $formdata = isset($_REQUEST['form-data']) ? $this->wpshpp_partial_recursive_sanitize_text_field( $_REQUEST['form-data'] ) : '';
		$get_plans[$plan_id] = $formdata;
		$plan_data = json_encode($get_plans);
		
		delete_option('wpshpp_partial_get_plan_lists');
		add_option('wpshpp_partial_get_plan_lists', $plan_data);


		$args = array(
			'status'	=> true,
			'message'  	=> 'Successfully update plan.',
		);

		wp_send_json($args);
		wp_die();
	}



	/**
	 * WP Partial Payments instalment data save callback
	 *
     * @since      1.0.0
	 */
	public function wpshpp_instalment_plan_save_callback(){
		// Check for nonce security      
        check_ajax_referer('wpshpp_partial_ajax_nonce_action', 'nonce');

		if (!get_option('wpshpp_partial_get_plan_lists')) {
			$plan_id = 10000001;
			$get_plans = array();
		} else {
			$get_plans = get_option('wpshpp_partial_get_plan_lists');
			$get_plans = json_decode($get_plans, true);
			$count_plan = array_key_last($get_plans);
			$plan_id = $count_plan + 1;
		}
		
        $formdata = isset($_REQUEST['form-data']) ? $this->wpshpp_partial_recursive_sanitize_text_field( $_REQUEST['form-data'] ) : '';
		$get_plans[$plan_id] = $formdata;
		$plan_data = json_encode($get_plans);
		
		delete_option('wpshpp_partial_get_plan_lists');
		add_option('wpshpp_partial_get_plan_lists', $plan_data);


		$args = array(
			'status'	=> true,
			'message'  	=> 'Successfully save plan.',
		);

		wp_send_json($args);
		wp_die();
	}



	/**
	 * WP Partial Payments sanitize multidimentional array values
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_recursive_sanitize_text_field( $array ) {
		foreach ( $array as $key => &$value ) {
			if ( is_array( $value ) ) {
				$value = $this->wpshpp_partial_recursive_sanitize_text_field( $value );
			} else {
				$value = sanitize_text_field( $value );
			}
		}
		return $array;
	}




	/**
	 * WP Partial Payments instalment fields callback
	 *
     * @since      1.0.0
	 */
	public function wpshpp_partial_schedule_field_callback(){
		// Check for nonce security      
        check_ajax_referer('wpshpp_partial_ajax_nonce_action', 'nonce');

        $instalment = isset($_REQUEST['instalment']) ? sanitize_text_field($_REQUEST['instalment']) : '';


		$fields = '';
		for($i = 0; $i < $instalment; $i++) {
			$fields .= '<div class="wpshpp-partial-instalment-row">';
				$fields .= '<div class="wc-partial-payments-field">';
					$fields .= '<label>Installment Percentage</label>';
					$fields .= '<input type="text"  name="wpshpp-partial-plan-value[]" class="wpshpp-partial-input" placeholder="Installment Percentage" required>';
				$fields .= '</div>';
					
				if($i > 0):
					$fields .= '<div class="wc-partial-payments-field">';
						$fields .= '<label>Interval Time</label>';
						$fields .= '<input type="text" name="wpshpp-partial-interval-value[]" class="wpshpp-partial-input" placeholder="Installment Value" required>';
					$fields .= '</div>';

					$fields .= '<div class="wc-partial-payments-field">';
						$fields .= '<select class="wpshpp-partial-input" name="wpshpp-partial-plan-interval-time[]" required="required">';
								$fields .= '<option value="day">Day(s)</option>';
								$fields .= '<option value="week">Week(s)</option>';
								$fields .= '<option value="month">Month(s)</option>';
								$fields .= '<option value="year">Year(s)</option>';
						$fields .= '</select>';
					$fields .= '</div>';
				endif;
				
				// if($i > 0):
				// $fields .= '<div class="wc-partial-payments-field">';
				// 	$fields .= '<label>Interval</label>';
				// 	$fields .= '<div class="wpshpp-partial-plan-datepicker-wrap">';
				// 		$fields .= '<input type="text"  name="wpshpp-partial-plan-interval[]" class="wpshpp-partial-input datepicker" placeholder="2025-12-19" required readonly>';
				// 		$fields .= '<button type="button" class="wpshpp-partial-clear-date" class="btn btn-secondary">Clear</button>';
				// 	$fields .= '</div>';
				// $fields .= '</div>';
				// endif;

			$fields .= '</div>';
		}

		$fields .= '<div class="wpshpp-partial-instalment-percentage"><span>Total = </span><span class="wpshpp-partial-instalment-statistics">0%</span></div>';


		$args = array(
			'status'	=> true,
			'fields'  	=> $fields,
		);

		wp_send_json($args);
		wp_die();

	}
}