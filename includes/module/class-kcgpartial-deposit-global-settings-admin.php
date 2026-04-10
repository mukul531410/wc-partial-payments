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


class kcgpartial_admin_global_settings{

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
	 * Register the stylesheets for the admin area.
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_enqueue_admin_styles() {
		// wp_enqueue_style( 'jquery-ui-css', '//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css' );
	    wp_enqueue_style( $this->plugin_name, KCGPARTIAL_URL . 'assets/css/kcgpartial-global-settings.css', array(), $this->plugin_version, 'all' );
        
		// wp_enqueue_script( 'jquery-ui-datepicker' );
		wp_enqueue_script( $this->plugin_name, KCGPARTIAL_URL . 'assets/js/kcgpartial-global-settings.js', array(), $this->plugin_version, true);
		wp_enqueue_script( 'kcg-partial-plan', KCGPARTIAL_URL . 'assets/js/kcg-partial-plan.js', array( $this->plugin_name ), $this->plugin_version, true);

		
		// Localize the script with new data
	    $siteurl = array(
	        'ajax_url' 	=> admin_url('admin-ajax.php'),
			'nonce'     => wp_create_nonce('kcgpartial_ajax_nonce_action')
	    );

	    wp_localize_script( $this->plugin_name, 'object_kcgpartial', $siteurl );
    }


	/**
	 * KCG Partial Payment global settings init
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_admin_global_settings_init(){
		$settings_data = get_option('kcg_partial_global_settings');
		$settings_data = json_decode($settings_data , true);
		$status = isset($settings_data['kcg-partial-deposit-global-status']) ? $settings_data['kcg-partial-deposit-global-status'] : '';
		if(!empty($settings_data)):
			$fields_data = $this->kcgpartial_global_settings_data_load( $settings_data );
			?>
			<div class="kcg-partial-global-settings-wrapper">
				<h1 class="kcg-partial-heading">Global Settings</h1>
				<div class="kcg-partial-payment-global-settings">
					<form method="post">
						<div class="kcg-partial-payment-field">
							<label>Enable Partial Payment Globally</label>
							<div class="kcg-partial-switch-button">
								<label class="kcg-partial-switch-checkbox">
									<input type="checkbox" name="kcg-partial-deposit-global-status" value="yes" <?php echo ($status == 1) ? esc_attr('checked') : ''; ?>>
									<span class="switch-slider"></span>
								</label>
							</div>
						</div>
						<div class="kcg-partial-payment-additional-fields"><?php echo $fields_data; ?></div>
						<div class="kcg-partial-payment-field-submission">
							<button type="submit" class="kcg-partial-deposit-global-save"><span class="dashicons dashicons-external"></span> Save</button>
						</div>
					</form>
				</div>
			</div>
			<?php else: ?>
			<div class="kcg-partial-global-settings-wrapper">
				<h1 class="kcg-partial-heading">Global Settings</h1>
				<div class="kcg-partial-payment-global-settings">
					<form method="post">
						<div class="kcg-partial-payment-field">
							<label>Enable Partial Payment Globally</label>
							<div class="kcg-partial-switch-button">
								<label class="kcg-partial-switch-checkbox">
									<input type="checkbox" name="kcg-partial-deposit-global-status" value="yes" <?php echo ($status == 1) ? esc_attr('checked') : ''; ?>>
									<span class="switch-slider"></span>
								</label>
							</div>
						</div>
						<div class="kcg-partial-payment-additional-fields"></div>
						<div class="kcg-partial-payment-field-submission">
							<button type="submit" class="kcg-partial-deposit-global-save"><span class="dashicons dashicons-external"></span> Save</button>
						</div>
					</form>
				</div>
			</div>
			<?php
		endif;


		$reminder_data = get_option('kcg_partial_reminder_settings');
		$reminder_data = json_decode($reminder_data , true);
		$re_status = isset($reminder_data['kcg-partial-reminder-status']) ? $reminder_data['kcg-partial-reminder-status'] : '';
		$re_days = isset($reminder_data['kcg-partial-reminder-days']) ? $reminder_data['kcg-partial-reminder-days'] : '';
		?>
		<div class="kcg-partial-reminder-settings-wrapper">
			<h1 class="kcg-partial-heading">Reminder Configuration</h1>
			<div class="kcg-partial-reminder-configuration-settings">
				<form method="post">
					<div class="kcg-partial-payment-field">
						<label>Enable Instalment Reminder</label>
						<div class="kcg-partial-switch-button">
							<label class="kcg-partial-switch-checkbox">
								<input type="checkbox" name="kcg-partial-reminder-status" value="yes" <?php echo ($re_status == 1) ? esc_attr('checked') : ''; ?>>
								<span class="switch-slider"></span>
							</label>
						</div>
					</div>
					<div class="kcg-partial-payment-field">
						<label>Days before Second Payment is due</label>
						<input class="kcg-partial-input" type="text" name="kcg-partial-reminder-days" placeholder="Reminder Days" value="<?php echo esc_attr($re_days); ?>">
					</div>
					<div class="kcg-partial-payment-field-submission">
						<button type="submit" class="kcg-partial-reminder-configuration-save"><span class="dashicons dashicons-external"></span> Save</button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}



	/**
	 * KCG Partial Payment global settings save store data
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_global_settings_data_load( $data ){
		$fields = '';
		if(array_key_exists('kcg-partial-deposit-global-type', $data)) {
			$type = $data['kcg-partial-deposit-global-type'];
			$type_title = !empty($type) ? str_replace('-', ' ', ucfirst($type)) : '';
			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Global Deposit Type</label>';
				$fields .= '<select class="kcg-partial-input" name="kcg-partial-deposit-global-type">';
					$fields .= !empty($type) ? '<option value="'.esc_attr($type).'">'.esc_html($type_title).'</option>' : '';
					$fields .= '<option value="">Select Type</option>';
					$fields .= '<option value="down-payment">Down payment</option>';
					$fields .= '<option value="percentage">Percentage</option>';
					$fields .= '<option value="instalment">Instalment</option>';
				$fields .= '</select>';
			$fields .= '</div>';
		}
		
		if(array_key_exists('kcg-partial-deposit-global-value', $data)) {
			$partial_data = $data['kcg-partial-deposit-global-value'];
			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Global Deposit Type/Value</label>';
				$fields .= '<input class="kcg-partial-input" type="text" name="kcg-partial-deposit-global-value" placeholder="Global Deposit Value" value="'.esc_attr($partial_data).'">';
			$fields .= '</div>';
		}

		if(array_key_exists('kcg-partial-deposit-global-plan', $data)) {
			$save_plan = $data['kcg-partial-deposit-global-plan'];
			$get_plans = get_option('kcgpartial_get_plan_lists');
			$plan_data = json_decode($get_plans, true);

			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Payment Plans</label>';
				$fields .= '<select class="kcg-partial-input" name="kcg-partial-deposit-global-plan">';
					$fields .= '<option value="">Select Type</option>';
					if(!empty($plan_data)) {
						foreach ($plan_data as $plan_id => $plan){ 
							$selected = ($save_plan == $plan_id) ? 'selected' : '';
							$fields .= '<option value="'.esc_attr($plan_id).'" '.esc_attr($selected).'>'.esc_html($plan['plan-name']).'</option>';
						}
					}
				$fields .= '</select>';
			$fields .= '</div>';
		}

		return $fields;
	}



	/**
	 * KCG Partial Payment global settings options field load callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_load_global_settings_options(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
        $status = isset($_REQUEST['status']) ? sanitize_text_field($_REQUEST['status']) : false;
		$fields = '';

		$get_plans = get_option('kcgpartial_get_plan_lists');
		$plan_data = json_decode($get_plans, true);

		if($status == true) {
			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Global Deposit Type</label>';
				$fields .= '<select class="kcg-partial-input" name="kcg-partial-deposit-global-type">';
					$fields .= '<option value="">Select Type</option>';
					$fields .= '<option value="down-payment">Down payment</option>';
					$fields .= '<option value="percentage">Percentage</option>';
					$fields .= '<option value="instalment">Instalment</option>';
				$fields .= '</select>';
			$fields .= '</div>';
			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Global Deposit Type/Value</label>';
				$fields .= '<input class="kcg-partial-input" type="text" name="kcg-partial-deposit-global-value" placeholder="Global Deposit Value">';
			$fields .= '</div>';
			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Payment Plans</label>';
				$fields .= '<select class="kcg-partial-input" name="kcg-partial-deposit-global-plan">';
					$fields .= '<option value="">Select Type</option>';
					if(!empty($plan_data)) {
						foreach ($plan_data as $plan_id => $plan){ 
							$fields .= '<option value="'.esc_attr($plan_id).'">'.esc_html($plan['plan-name']).'</option>';
						}
					}
				$fields .= '</select>';
			$fields .= '</div>';

			$args = array(
				'status'	=> true,
				'fields'  	=> $fields,
			);
		} else {
			$args = array(
				'status'	=> false,
				'fields'  	=> $fields,
			);
		}

		wp_send_json($args);
		wp_die();
	}



	/**
	 * KCG Partial Payment load fields by type
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_load_fields_based_on_type(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
        $type = isset($_REQUEST['type']) ? sanitize_text_field(wp_unslash($_REQUEST['type'])) : '';
		$fields = '';

		$get_plans = get_option('kcgpartial_get_plan_lists');
		$plan_data = json_decode($get_plans, true);


		if($type == 'instalment') {
			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Payment Plans</label>';
				$fields .= '<select class="kcg-partial-input" name="kcg-partial-deposit-global-plan">';
					$fields .= '<option value="">Select Type</option>';
					if(!empty($plan_data)) {
						foreach ($plan_data as $plan_id => $plan){ 
							$fields .= '<option value="'.esc_attr($plan_id).'">'.esc_html($plan['plan-name']).'</option>';
						}
					}
				$fields .= '</select>';
			$fields .= '</div>';
		} else {
			$fields .= '<div class="kcg-partial-payment-field">';
				$fields .= '<label>Global Deposit Type/Value</label>';
				$fields .= '<input class="kcg-partial-input" type="text" name="kcg-partial-deposit-global-value" placeholder="Global Deposit Value" value="">';
			$fields .= '</div>';
		}

		$args = array(
			'status'	=> true,
			'fields'  	=> $fields,
		);

		wp_send_json($args);
		wp_die();
	}


	/**
	 * KCG Partial Payment global settings data save callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_submission_global_data_callback(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
		$data_array = array();
        $formdata = isset($_REQUEST) ? array_map('sanitize_text_field', wp_unslash($_REQUEST)) : '';


		if(isset($formdata['status']) && !empty($formdata['status'])) {
			$data_array['kcg-partial-deposit-global-status'] = sanitize_text_field($formdata['status']);
		} else {
			$data_array['kcg-partial-deposit-global-status'] = 0;
		}

		if(isset($formdata['kcg-partial-deposit-global-type']) && !empty($formdata['kcg-partial-deposit-global-type'])) {
			$data_array['kcg-partial-deposit-global-type'] = sanitize_text_field($formdata['kcg-partial-deposit-global-type']);
		}

		if(isset($formdata['kcg-partial-deposit-global-value']) && !empty($formdata['kcg-partial-deposit-global-value'])) {
			$data_array['kcg-partial-deposit-global-value'] = sanitize_text_field($formdata['kcg-partial-deposit-global-value']);
		}

		if(isset($formdata['kcg-partial-deposit-global-plan']) && !empty($formdata['kcg-partial-deposit-global-plan'])) {
			$data_array['kcg-partial-deposit-global-plan'] = sanitize_text_field($formdata['kcg-partial-deposit-global-plan']);
		}
		
		
		if(!empty($data_array)) {
			$settings_data = json_encode($data_array);
			delete_option('kcg_partial_global_settings');
			add_option('kcg_partial_global_settings', $settings_data);
	
			$args = array(
				'status'	=> true,
				'message'  	=> 'Save successfully',
			);
		} else {
			$args = array(
				'status'	=> true,
				'message'  	=> 'Invalid data format.',
			);
		}
		wp_send_json($args);
		wp_die();
	}


	/**
	 * KCG Partial Payment global settings options field load callback
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_submission_reminder_data_callback(){
		// Check for nonce security      
        check_ajax_referer('kcgpartial_ajax_nonce_action', 'nonce');
		$data_array = array();
        $formdata = isset($_REQUEST) ? array_map('sanitize_text_field', wp_unslash($_REQUEST)) : '';


		if(isset($formdata['status']) && !empty($formdata['status'])) {
			$data_array['kcg-partial-reminder-status'] = sanitize_text_field($formdata['status']);
		} else {
			$data_array['kcg-partial-reminder-status'] = 0;
		}

		if(isset($formdata['kcg-partial-reminder-days']) && !empty($formdata['kcg-partial-reminder-days'])) {
			$data_array['kcg-partial-reminder-days'] = sanitize_text_field($formdata['kcg-partial-reminder-days']);
		}
		
		
		if(!empty($data_array)) {
			$reminder_data = json_encode($data_array);
			delete_option('kcg_partial_reminder_settings');
			add_option('kcg_partial_reminder_settings', $reminder_data);
	
			$args = array(
				'status'	=> true,
				'message'  	=> 'Save successfully',
			);
		} else {
			$args = array(
				'status'	=> true,
				'message'  	=> 'Invalid data format.',
			);
		}
		
		wp_send_json($args);
		wp_die();
	}
}