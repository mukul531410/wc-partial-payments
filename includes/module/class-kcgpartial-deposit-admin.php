<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.0.0
 * @package    kcg-partial-payment
 * @subpackage kcg-partial-payment/includes/module
 */

/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.0.0
 * @package    kcg-partial-payment
 * @subpackage kcg-partial-payment/includes/module
 * @author     Kings Crest Global <info@kingscrestglobal.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}


class kcgpartial_deposit_admin{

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
	 * Add KCG Partial Payment navigation
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_add_admin_menu() {
        add_menu_page( 
            'KCG Partial Payment',        // Page title
            'KCG Partial Payment',        // Menu title
            'manage_options',
            'kcg-partial-payment',                // Menu slug
            [$this, 'kcgpartial_admin_navigation'], // Callback function
            'dashicons-buddicons-groups'
        );
		
		add_submenu_page(
			'kcg-partial-payment', 
			'Instalment Plan', 
			'Instalment Plan', 
			'manage_options', 
			'kcg-partial-instalment-plan', 
			[$this, 'kcgpartial_admin_instalment_plan_navigation']
		);
	}



	/**
	 * KCG Partial Payment navigation Callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_admin_navigation(){
        $nonce = wp_create_nonce('kcgpartial_tab_nonce');
            
        // Verify nonce
        if(isset($_GET['tab'])){
            if (!isset($_GET['_wpnonce']) && !wp_verify_nonce(sanitize_key($_GET['_wpnonce']), 'kcgpartial_tab_nonce')) {
                echo '<div class="notice notice-error"><p>Security check failed.</p></div>';
                return;
            }
        }

		$global_settings = new kcgpartial_admin_global_settings( $this->plugin_name, $this->plugin_version );
		?>
		<div class="kcg-partial-payment-container">
			<?php $global_settings->kcgpartial_admin_global_settings_init(); ?>
		</div>
		<?php
    }



	/**
	 * KCG Partial Payment navigation instalment plan Callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_admin_instalment_plan_navigation(){
        $nonce = wp_create_nonce('kcgpartial_tab_nonce');
            
        // Verify nonce
        if(isset($_GET['tab'])){
            if (!isset($_GET['_wpnonce']) && !wp_verify_nonce(sanitize_key($_GET['_wpnonce']), 'kcgpartial_tab_nonce')) {
                echo '<div class="notice notice-error"><p>Security check failed.</p></div>';
                return;
            }
        }
		?>
		<div class="kcg-partial-payment-container">
			<h1 class="kcg-partial-heading">Add Plan</h1>
			<div class="kcg-partial-plan-create-form-wrapper">
				<form method="post">
					<div class="kcg-partial-add-plan-form-wrapper">
						<div class="kcg-partial-payment-field">
							<label>Plan Name</label>
							<input type="text" name="kcg-partial-plan-name" class="kcg-partial-input" placeholder="Plan name" required>
						</div>
						
						<div class="kcg-partial-payment-field">
							<label>Number of instalments</label>
							<input type="text"  name="kcg-partial-plan-instalment" class="kcg-partial-input" placeholder="Number of instalment" required>
						</div>

						<div class="kcg-partial-payment-plan-schedule-wrap">Add number of instalments to schedule instalment</div>
					</div>
					
					<div class="kcg-partial-payment-field-submission">
						<button type="submit" class="button button-primary button-large kcg-partial-plan-save"> <span class="dashicons dashicons-plus-alt"></span> Add Plan</button>
					</div>
				</form>
			</div>
		</div>
		<div class="kcg-partial-payment-container">
			<h1 class="kcg-partial-heading">Plan Lists</h1>
			<div class="kcg-partial-plan-list-wrapper">
				<?php 
				$plan_list = get_option('kcgpartial_get_plan_lists');
				$plan_data = json_decode($plan_list, true);
				// delete_option('kcgpartial_get_plan_lists');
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
							<th width="2%" style="padding: 0 2px;"><input type="checkbox" name="kcgpartial_select_all"></th>
							<th width="50%">Plan Name</th>
							<th width="18%">Instalments</th>
							<th width="30%">Actions</th>
						</tr>
					</thead>
					<tbody id="kcg-partial-plan-list">
						<?php foreach ($plan_data as $plan_id => $plan){ ?>
						<tr data-id="<?php echo esc_html($plan_id); ?>">
							<td><input type="checkbox" name="kcgpartial_plan_ids[]" value="<?php echo esc_attr($plan_id); ?>"></td>
							<td class="kcg-partial-plan-name">
								<strong><?php echo esc_html($plan['plan-name']); ?></strong>
							</td>
							<td class="kcg-partial-instalments">
								<strong><?php echo esc_html($plan['instalment']); ?></strong>
							</td>
							<td>
								<button class="button button-small kcg-partial-edit-plan" data-id="<?php echo esc_attr($plan_id); ?>">
									<span class="dashicons dashicons-edit"></span> Edit
								</button>
								<button class="button button-small kcg-partial-delete-plan" data-id="<?php echo esc_attr($plan_id); ?>">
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
		<div class="kcg-partial-payment-editplan-popup-wrapper">
			<div class="kcg-partial-popup-content">
				<span class="close-modal">&times;</span>
				<h2>Edit Plan</h2>
				<div class="kcg-partial-plan-create-form-wrapper">
					<form method="post">
						<input type="hidden" name="kcgpartial_plan_id" required="">
						<div class="kcg-partial-add-plan-form-wrapper">
							<div class="kcg-partial-payment-field">
								<label>Plan Name</label>
								<input type="text" name="kcg-partial-plan-name" class="kcg-partial-input" placeholder="Plan name" required="">
							</div>
							
							<div class="kcg-partial-payment-field">
								<label>Number of instalments</label>
								<input type="text" name="kcg-partial-plan-instalment" class="kcg-partial-input" placeholder="Number of instalment" required="">
							</div>

							<div class="kcg-partial-payment-plan-schedule-wrap">Add number of instalments to schedule instalment</div>
						</div>
						
						<div class="kcg-partial-payment-field-submission">
							<button type="submit" class="button button-primary button-large kcg-partial-update-plan">Update plan</button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}




	/**
	 * KCG Partial Payment load delete plan callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_delete_schedule_plan_callback(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
        $plan_id = isset($_REQUEST['plan_id']) ? sanitize_text_field($_REQUEST['plan_id']) : '';
		$get_plans = get_option('kcgpartial_get_plan_lists');
		$get_plans = json_decode($get_plans, true);
		unset($get_plans[$plan_id]); 

		$updated_plans = json_encode($get_plans);

		delete_option('kcgpartial_get_plan_lists');
		add_option('kcgpartial_get_plan_lists', $updated_plans);

		$args = array(
			'status'		=> true,
			'plan-id'		=> $plan_id,
		);

		wp_send_json($args);
		wp_die();
	}



	

	/**
	 * KCG Partial Payment bulk action delete callback
	 *
     * @since      1.0.0
	 */
    public function kcgpartial_bulk_action_delete_callback() {
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        
        global $wpdb;
        
        $plan_ids = isset($_REQUEST['form-data']) ? array_map('sanitize_text_field', wp_unslash($_REQUEST['form-data'])) : array();

        if(!empty($plan_ids)) {
			$get_plans = get_option('kcgpartial_get_plan_lists');
			$get_plans = json_decode($get_plans, true);

            foreach($plan_ids as $id) {
				unset($get_plans[$id]); 
            }
			
	
			$updated_plans = json_encode($get_plans);
	
			delete_option('kcgpartial_get_plan_lists');
			add_option('kcgpartial_get_plan_lists', $updated_plans);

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
	 * KCG Partial Payment load popup modal to edit plan callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_edit_plan_popup_modal_open_callback(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
        $plan_id = isset($_REQUEST['plan-id']) ? sanitize_text_field($_REQUEST['plan-id']) : '';
		$get_plans = get_option('kcgpartial_get_plan_lists');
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
				$shedule_data .= '<div class="kcg-partial-instalment-row">';
					$shedule_data .= '<div class="kcg-partial-payment-field">';
						$shedule_data .= '<label>Installment Percentage</label>';
						$shedule_data .= '<input type="text" name="kcg-partial-plan-value[]" class="kcg-partial-input" placeholder="Installment Percentage" value="'.esc_html($data['instalment_value']).'" required>';
					$shedule_data .= '</div>';
					
					if($count > 1):
						$shedule_data .= '<div class="kcg-partial-payment-field">';
							$shedule_data .= '<label>Interval Time</label>';
							$shedule_data .= '<input type="text" name="kcg-partial-interval-value[]" class="kcg-partial-input" placeholder="Installment Value" value="'.esc_html($data['interval_value']).'" required>';
						$shedule_data .= '</div>';

						$shedule_data .= '<div class="kcg-partial-payment-field">';
							$shedule_data .= '<select class="kcg-partial-input" name="kcg-partial-plan-interval-time[]" required="required">';
								foreach($time_slot as $time_key => $time_value) {
									$time_selected = ($data['interval_time'] == $time_key) ? 'selected' : '';
									$shedule_data .= '<option value="'.esc_attr($time_key).'" '.esc_attr($time_selected).'>'.esc_html($time_value).'</option>';
								}
							$shedule_data .= '</select>';
						$shedule_data .= '</div>';
					endif;

					// if($count > 1):
					// $shedule_data .= '<div class="kcg-partial-payment-field">';
					// 	$shedule_data .= '<label>Interval</label>';
					// 	$shedule_data .= '<div class="kcg-partial-plan-datepicker-wrap">';
					// 		$shedule_data .= '<input type="text"  name="kcg-partial-plan-interval[]" class="kcg-partial-input datepicker" placeholder="2025-12-19" value="'.esc_html($data['interval_value']).'" required readonly>';
					// 		$shedule_data .= '<button type="button" class="kcg-partial-clear-date" class="btn btn-secondary">Clear</button>';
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
	 * KCG Partial Payment update plan data callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_instalment_plan_update_callback(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
		$get_plans = get_option('kcgpartial_get_plan_lists');
		$get_plans = json_decode($get_plans, true);
		
        $plan_id = isset($_REQUEST['plan_id']) ? sanitize_text_field($_REQUEST['plan_id']) : '';
        $formdata = isset($_REQUEST['form-data']) ? $this->kcgpartial_recursive_sanitize_text_field( $_REQUEST['form-data'] ) : '';
		$get_plans[$plan_id] = $formdata;
		$plan_data = json_encode($get_plans);
		
		delete_option('kcgpartial_get_plan_lists');
		add_option('kcgpartial_get_plan_lists', $plan_data);


		$args = array(
			'status'	=> true,
			'message'  	=> 'Successfully update plan.',
		);

		wp_send_json($args);
		wp_die();
	}



	/**
	 * KCG Partial Payment instalment data save callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_instalment_plan_save_callback(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');

		if (!get_option('kcgpartial_get_plan_lists')) {
			$plan_id = 10000001;
			$get_plans = array();
		} else {
			$get_plans = get_option('kcgpartial_get_plan_lists');
			$get_plans = json_decode($get_plans, true);
			$count_plan = array_key_last($get_plans);
			$plan_id = $count_plan + 1;
		}
		
        $formdata = isset($_REQUEST['form-data']) ? $this->kcgpartial_recursive_sanitize_text_field( $_REQUEST['form-data'] ) : '';
		$get_plans[$plan_id] = $formdata;
		$plan_data = json_encode($get_plans);
		
		delete_option('kcgpartial_get_plan_lists');
		add_option('kcgpartial_get_plan_lists', $plan_data);


		$args = array(
			'status'	=> true,
			'message'  	=> 'Successfully save plan.',
		);

		wp_send_json($args);
		wp_die();
	}



	/**
	 * KCG Partial Payment sanitize multidimentional array values
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_recursive_sanitize_text_field( $array ) {
		foreach ( $array as $key => &$value ) {
			if ( is_array( $value ) ) {
				$value = $this->kcgpartial_recursive_sanitize_text_field( $value );
			} else {
				$value = sanitize_text_field( $value );
			}
		}
		return $array;
	}




	/**
	 * KCG Partial Payment instalment fields callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_schedule_field_callback(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');

        $instalment = isset($_REQUEST['instalment']) ? sanitize_text_field($_REQUEST['instalment']) : '';


		$fields = '';
		for($i = 0; $i < $instalment; $i++) {
			$fields .= '<div class="kcg-partial-instalment-row">';
				$fields .= '<div class="kcg-partial-payment-field">';
					$fields .= '<label>Installment Percentage</label>';
					$fields .= '<input type="text"  name="kcg-partial-plan-value[]" class="kcg-partial-input" placeholder="Installment Percentage" required>';
				$fields .= '</div>';
					
				if($i > 0):
					$fields .= '<div class="kcg-partial-payment-field">';
						$fields .= '<label>Interval Time</label>';
						$fields .= '<input type="text" name="kcg-partial-interval-value[]" class="kcg-partial-input" placeholder="Installment Value" required>';
					$fields .= '</div>';

					$fields .= '<div class="kcg-partial-payment-field">';
						$fields .= '<select class="kcg-partial-input" name="kcg-partial-plan-interval-time[]" required="required">';
								$fields .= '<option value="day">Day(s)</option>';
								$fields .= '<option value="week">Week(s)</option>';
								$fields .= '<option value="month">Month(s)</option>';
								$fields .= '<option value="year">Year(s)</option>';
						$fields .= '</select>';
					$fields .= '</div>';
				endif;
				
				// if($i > 0):
				// $fields .= '<div class="kcg-partial-payment-field">';
				// 	$fields .= '<label>Interval</label>';
				// 	$fields .= '<div class="kcg-partial-plan-datepicker-wrap">';
				// 		$fields .= '<input type="text"  name="kcg-partial-plan-interval[]" class="kcg-partial-input datepicker" placeholder="2025-12-19" required readonly>';
				// 		$fields .= '<button type="button" class="kcg-partial-clear-date" class="btn btn-secondary">Clear</button>';
				// 	$fields .= '</div>';
				// $fields .= '</div>';
				// endif;

			$fields .= '</div>';
		}

		$fields .= '<div class="kcg-partial-instalment-percentage"><span>Total = </span><span class="kcg-partial-instalment-statistics">0%</span></div>';


		$args = array(
			'status'	=> true,
			'fields'  	=> $fields,
		);

		wp_send_json($args);
		wp_die();

	}
}