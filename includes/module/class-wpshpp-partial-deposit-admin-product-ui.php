<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPSHPP_partial_deposit_admin_Product_UI {

    public function __construct() {}

    /**
     * Add new tab to product data section
     */
    public function wpshpp_add_product_data_tab( $tabs ) {

        $tabs['wpshpp_partial_deposit'] = array(
            'label'    => __( 'Partial/Deposit Payment', 'wc-partial-payments' ),
            'target'   => 'wpshpp_partial_deposit_panel',
            'class'    => array(),
            'priority' => 80,
        );

        return $tabs;
    }

    /**
     * Render product data panel
     */
    public function wpshpp_render_product_data_panel() {
        global $post;

        $payment_plans = get_option('wpshpp_partial_get_plan_lists', array());
        $payment_plan_options = array('' => __('Select a plan', 'wc-partial-payments'));

        if (!empty($payment_plans) && is_string($payment_plans)) {
            $payment_plans = json_decode($payment_plans, true);
            foreach($payment_plans as $payment_plan_id => $payment_plan) {
                $payment_plan_options[$payment_plan_id] = esc_html($payment_plan['plan-name']);
            }
        }

        ?>
        <div id="wpshpp_partial_deposit_panel" class="panel woocommerce_options_panel hidden">
            <div class="options_group">
                <?php
                // Enable deposit
                woocommerce_wp_checkbox(array(
                    'id'    => '_wpshpp_partial_enable_deposit',
                    'label' => __( 'Enable Deposit', 'wc-partial-payments' )
                ));

                // Deposit type
                woocommerce_wp_select(array(
                    'id'      => '_wpshpp_partial_deposit_type',
                    'label'   => __( 'Deposit Type', 'wc-partial-payments' ),
                    'options' => array(
                        'fixed'      => __( 'Down payment', 'wc-partial-payments' ),
                        'percentage' => __( 'Percentage', 'wc-partial-payments' ),
                        'plan'       => __( 'Payment Plan', 'wc-partial-payments' ),
                    ),
                ));

                // Deposit value
                woocommerce_wp_text_input(array(
                    'id'          => '_wpshpp_partial_deposit_value',
                    'label'       => __( 'Deposit Amount / Percentage', 'wc-partial-payments' ),
                    'desc_tip'    => true,
                    'description' => __( 'Enter a fixed amount or percentage.', 'wc-partial-payments' ),
                ));

                // Payment plan selector
                woocommerce_wp_select(array(
                    'id'      => '_wpshpp_partial_payment_plan',
                    'label'   => __( 'Select Payment Plan', 'wc-partial-payments' ),
                    'options' => $payment_plan_options,
                ));
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Add deposit override fields to each variation
     */
    public function wpshpp_render_product_variation_fields( $loop, $variation_data, $variation ) {

        // Payment plans
        $payment_plans = get_option('wpshpp_partial_get_plan_lists', array());
        $payment_plan_options = array('' => __('Select a plan', 'wc-partial-payments'));
        if (!empty($payment_plans) && is_string($payment_plans)) {
            $payment_plans = json_decode($payment_plans, true);
            foreach($payment_plans as $payment_plan_id => $payment_plan) {
                $payment_plan_options[$payment_plan_id] = esc_html($payment_plan['plan-name']);
            }
        }

        ?>
        <div class="wpshpp-partial-variation-fields">
            <h4><?php _e('Deposit Settings (Override)', 'wc-partial-payments'); ?></h4>

            <!-- Enable override -->
            <p class="form-row form-row-full">
                <label>
                    <input type="checkbox" class="wpshpp-partial-enable-override" name="wpshpp_partial_enable_deposit_override[<?php echo $variation->ID; ?>]"
                        <?php checked(get_post_meta($variation->ID, '_wpshpp_partial_enable_deposit_override', true), 'yes'); ?>>
                    <?php _e('Enable Deposit Override for This Variation', 'wc-partial-payments'); ?>
                </label>
            </p>

            <!-- Deposit Type -->
            <p class="form-row form-row-first wpshpp-partial-override-field">
                <label><?php _e('Deposit Type', 'wc-partial-payments'); ?></label>
                <select name="wpshpp_partial_deposit_override_type[<?php echo $variation->ID; ?>]">
                    <option value="fixed" <?php selected(get_post_meta($variation->ID, '_wpshpp_partial_deposit_override_type', true), 'fixed'); ?>>
                        <?php _e('Down payment', 'wc-partial-payments'); ?>
                    </option>
                    <option value="percentage" <?php selected(get_post_meta($variation->ID, '_wpshpp_partial_deposit_override_type', true), 'percentage'); ?>>
                        <?php _e('Percentage', 'wc-partial-payments'); ?>
                    </option>
                    <option value="plan" <?php selected(get_post_meta($variation->ID, '_wpshpp_partial_deposit_override_type', true), 'plan'); ?>>
                        <?php _e('Payment Plan', 'wc-partial-payments'); ?>
                    </option>
                </select>
            </p>

            <!-- Deposit Value -->
            <p class="form-row form-row-last wpshpp-partial-override-field wpshpp-partial-deposit-value-field">
                <label><?php _e('Deposit Amount / Percentage', 'wc-partial-payments'); ?></label>
                <input type="text"
                    name="wpshpp_partial_deposit_override_value[<?php echo $variation->ID; ?>]"
                    value="<?php echo esc_attr(get_post_meta($variation->ID, '_wpshpp_partial_deposit_override_value', true)); ?>">
            </p>

            <!-- Payment Plan Selector -->
            <p class="form-row form-row-full wpshpp-partial-override-field wpshpp-partial-payment-plan-field">
                <label><?php _e('Select Payment Plan', 'wc-partial-payments'); ?></label>
                <select name="wpshpp_partial_payment_override_plan[<?php echo $variation->ID; ?>]">
                    <?php foreach ($payment_plan_options as $id => $label): ?>
                        <option value="<?php echo esc_attr($id); ?>"
                            <?php selected(get_post_meta($variation->ID, '_wpshpp_partial_payment_override_plan', true), $id); ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

        </div>
        <?php
    }

    /**
     * Save product meta
     */
    public function wpshpp_save_product_meta( $product ) {

        $enable  = isset($_POST['_wpshpp_partial_enable_deposit']) ? 'yes' : 'no';
        $type    = isset($_POST['_wpshpp_partial_deposit_type']) ? sanitize_text_field($_POST['_wpshpp_partial_deposit_type']) : '';
        $value   = isset($_POST['_wpshpp_partial_deposit_value']) ? wc_clean($_POST['_wpshpp_partial_deposit_value']) : '';
        $plan = isset($_POST['_wpshpp_partial_payment_plan']) ? sanitize_text_field($_POST['_wpshpp_partial_payment_plan']) : '';

        $product->update_meta_data('_wpshpp_partial_enable_deposit', $enable);
        $product->update_meta_data('_wpshpp_partial_deposit_type', $type);
        $product->update_meta_data('_wpshpp_partial_deposit_value', $value);
        $product->update_meta_data('_wpshpp_partial_payment_plan', $plan);
    }

    /**
     * Save variation-level deposit settings
     */
    public function wpshpp_save_deposit_override_meta( $variation_id ) {

        $enable = isset($_POST['wpshpp_partial_enable_deposit_override'][$variation_id]) ? 'yes' : 'no';
        $type   = $_POST['wpshpp_partial_deposit_override_type'][$variation_id] ?? '';
        $value  = $_POST['wpshpp_partial_deposit_override_value'][$variation_id] ?? '';
        $plan   = $_POST['wpshpp_partial_payment_override_plan'][$variation_id] ?? '';

        update_post_meta($variation_id, '_wpshpp_partial_enable_deposit_override', $enable);
        update_post_meta($variation_id, '_wpshpp_partial_deposit_override_type', sanitize_text_field($type));
        update_post_meta($variation_id, '_wpshpp_partial_deposit_override_value', wc_clean($value));
        update_post_meta($variation_id, '_wpshpp_partial_payment_override_plan', sanitize_text_field($plan));
    }

    public function wpshpp_enqueue_admin_product_ui_scripts() {
        wp_enqueue_script( 'wpshpp-partial-admin-product-ui', WPSHPP_URL . 'assets/js/admin-product-ui.js', array('jquery'), '1.0', true );

        wp_enqueue_style( 'wpshpp-partial-admin-product-ui-css', WPSHPP_URL . 'assets/css/admin-product-ui.css', );
    }
}
