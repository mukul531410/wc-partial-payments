<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPSHPP_partial_deposit_frontend {

    public function __construct() {
        // When order is paid (optional) you may want to mark deposits; not implemented here.
    }

    /**
     * Determine applicable deposit settings for a product/variation.
     * Priority:
     * 1) Variation override (if enabled)
     * 2) Product-level setting
     * 3) Global setting (wpshpp_partial_global_settings)
     *
     * Returns array:
     *  [
     *    'enabled' => bool,
     *    'type'    => 'fixed'|'percentage'|'plan'|'',
     *    'value'   => numeric or '',
     *    'plan_id' => plan id or ''
     *  ]
     */
    public function get_applicable_deposit_settings( WC_Product $product, $cart_item = array() ) {

        $product_id = (int) $product->get_id();
        $parent_id = (method_exists($product, 'get_parent_id') ? (int) $product->get_parent_id() : 0);

        // 1) Variation override (use distinct variation meta keys)
        if ($product->is_type('variation')) {
            $v_enabled = get_post_meta($product_id, '_wpshpp_partial_enable_deposit_override', true);
            if ($v_enabled === 'yes') {
                return array(
                    'enabled' => true,
                    'type'    => get_post_meta( $product_id, '_wpshpp_partial_deposit_override_type', true ),
                    'value'   => get_post_meta( $product_id, '_wpshpp_partial_deposit_override_value', true ),
                    'plan_id' => get_post_meta( $product_id, '_wpshpp_partial_payment_override_plan', true ),
                    'source'  => 'variation',
                );
            }
        }

        // 2) Parent product-level (if variation has no override)
        if ($parent_id > 0) {
            $p_enabled = get_post_meta($parent_id, '_wpshpp_partial_enable_deposit', true);
            if ($p_enabled === 'yes') {
                return array(
                    'enabled' => true,
                    'type'    => get_post_meta( $parent_id, '_wpshpp_partial_deposit_type', true ),
                    'value'   => get_post_meta( $parent_id, '_wpshpp_partial_deposit_value', true ),
                    'plan_id' => get_post_meta( $parent_id, '_wpshpp_partial_payment_plan', true ),
                    'source'  => 'parent',
                );
            }
        }

        // 3) Simple product-level (if not variation case above)
        $p_enabled = get_post_meta( $product_id, '_wpshpp_partial_enable_deposit', true );
        if ( $p_enabled === 'yes' ) {
            return array(
                'enabled' => true,
                'type'    => get_post_meta( $product_id, '_wpshpp_partial_deposit_type', true ),
                'value'   => get_post_meta( $product_id, '_wpshpp_partial_deposit_value', true ),
                'plan_id' => get_post_meta( $product_id, '_wpshpp_partial_payment_plan', true ),
                'source'  => 'product',
            );
        }

        // 4) Global fallback
        $global = get_option('wpshpp_partial_global_settings', array());
        if (!empty($global) && is_string($global)) {
            $global = json_decode($global, true);
        }
        if (!empty($global) && is_array($global) && isset($global['wpshpp-partial-deposit-global-status']) && $global['wpshpp-partial-deposit-global-status'] == '1') {
            return array(
                'enabled' => true,
                'type'    => ( isset( $global['wpshpp-partial-deposit-global-type'] ) ? $global['wpshpp-partial-deposit-global-type'] : '' ),
                'value'   => ( isset( $global['wpshpp-partial-deposit-global-value'] ) ? $global['wpshpp-partial-deposit-global-value'] : '' ),
                'plan_id' => '',
                'source'  => 'global',
            );
        }

        return array('enabled' => false);
    }

    /**
     * Calculate deposit amount per unit.
     * $unit_price should be the original unit price (float).
     */
    public function calculate_deposit_amount( $unit_price, $settings ) {

        $type = isset( $settings['type'] ) ? $settings['type'] : '';
        $value = isset( $settings['value'] ) ? $settings['value'] : '';

        if ( $type === 'fixed' ) {
            $amount = floatval( $value );
            if ( $amount > $unit_price ) {
                $amount = $unit_price;
            }
            return round( (float) $amount, wc_get_price_decimals() );
        }

        if ( $type === 'percentage' ) {
            $pct = floatval( $value );
            if ( $pct <= 0 ) return 0;
            if ( $pct > 100 ) $pct = 100;
            $amount = ( $unit_price * ( $pct / 100 ) );
            return round( (float) $amount, wc_get_price_decimals() );
        }

        if ( $type === 'plan' ) {
            $plan_id = isset( $settings['plan_id'] ) ? $settings['plan_id'] : '';
            if ( empty( $plan_id ) ) {
                return 0;
            }
            $plans = get_option( 'wpshpp_partial_get_plan_lists', array() );
            if ( is_string( $plans ) ) $plans = json_decode( $plans, true );
            if ( empty( $plans ) || ! isset( $plans[ $plan_id ] ) ) return 0;
            $plan = $plans[ $plan_id ];
            // We consider that schedule-data is an array of installments; first element is initial payment percentage or amount
            if ( ! empty( $plan['schedule-data'] ) && is_array( $plan['schedule-data'] ) ) {
                // take first instalment_value
                $first = $plan['schedule-data'][0];
                if ( isset( $first['instalment_value'] ) ) {
                    $iv = floatval( $first['instalment_value'] );
                    // assuming percentage if value <= 100 else treat as absolute? We'll assume percentage
                    $amount = ( $unit_price * ( $iv / 100 ) );
                    return round( (float) $amount, wc_get_price_decimals() );
                }
            }
            return 0;
        }

        return 0;
    }

    /**
     * Core cart modification — called by hook woocommerce_before_calculate_totals (registered in init).
     * We change product price to deposit amount per unit where applicable.
     */
    public function wpshpp_apply_deposit_to_cart_items( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        if ( did_action( 'woocommerce_before_calculate_totals' ) > 1 ) {
            // avoid running multiple times in same request
            return;
        }


        if ( empty( $cart ) || empty( $cart->get_cart() ) ) return;

        // foreach ( $cart->get_applied_coupons() as $coupon_code ) {
        //     $coupon = new WC_Coupon( $coupon_code );
        //     var_dump($coupon);
        // }

        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            if (empty($cart_item['data']) || !$cart_item['data'] instanceof WC_Product) continue;
            $product = $cart_item['data'];

            // Skip subscription product types (preserve subscription renewals)
            if ( class_exists( 'WC_Subscriptions_Product' ) && WC_Subscriptions_Product::is_subscription( $product ) ) {
                continue;
            }

            // Resolve deposit settings for this product (variation or simple)
            $settings = $this->get_applicable_deposit_settings( $product, $cart_item );

            if ( empty( $settings ) || empty( $settings['enabled'] ) ) {
                // if previously modified, restore original
                if ( isset( $cart_item['wpshpp_original_price'] ) ) {
                    $product->set_price( floatval( $cart_item['wpshpp_original_price'] ) );
                }
                continue;
            }

            // Get original unit price (store it once on the cart item)
            if ( isset( $cart_item['wpshpp_original_price'] ) ) {
                $original_unit_price = floatval( $cart_item['wpshpp_original_price'] );
            } else {
                // Use product->get_price() as base
                $original_unit_price = floatval( $product->get_price() );
                $cart->cart_contents[ $cart_item_key ]['wpshpp_original_price'] = $original_unit_price;
            }

            // Calculate deposit per unit
            $deposit_per_unit = $this->calculate_deposit_amount( $original_unit_price, $settings );

            // Edge cases: deposit 0 or >= original price -> treat as no-op
            if ( $deposit_per_unit <= 0 || $deposit_per_unit >= $original_unit_price ) {
                $product->set_price( $original_unit_price );
                continue;
            }

            // Apply deposit as item price
            // $product->set_price( (float) $deposit_per_unit );

            // var_dump($deposit_per_unit);

            // Save helpful metadata onto cart item for order creation
            $cart->cart_contents[ $cart_item_key ]['wpshpp_is_deposit'] = 'yes';
            $cart->cart_contents[ $cart_item_key ]['wpshpp_deposit_settings'] = $settings;
            $cart->cart_contents[ $cart_item_key ]['wpshpp_deposit_original_price'] = $original_unit_price;
            $cart->cart_contents[ $cart_item_key ]['wpshpp_deposit_per_unit'] = $deposit_per_unit;
            $cart->cart_contents[ $cart_item_key ]['wpshpp_deposit_remaining_per_unit'] = round( $original_unit_price - $deposit_per_unit, wc_get_price_decimals() );
        }
    }
    
    /**
     * Show original price in cart item row (cart & checkout item row).
     */
    public function wpshpp_filter_cart_item_price( $price_html, $cart_item, $cart_item_key ) {

        if ( isset( $cart_item['wpshpp_is_deposit'] ) && $cart_item['wpshpp_is_deposit'] === 'yes' ) {
            $orig = isset( $cart_item['wpshpp_deposit_original_price'] ) ? floatval( $cart_item['wpshpp_deposit_original_price'] ) : ( isset( $cart_item['data'] ) ? floatval( $cart_item['data']->get_price() ) : 0 );

            return wc_price( $orig );
        }

        return $price_html;
    }

    /**
     * Show original subtotal in cart row.
     */
    public function wpshpp_filter_cart_item_subtotal( $subtotal, $cart_item, $cart_item_key ) {

        if ( isset( $cart_item['wpshpp_is_deposit'] ) && $cart_item['wpshpp_is_deposit'] === 'yes' ) {
            $orig_unit = isset( $cart_item['wpshpp_deposit_original_price'] ) ? floatval( $cart_item['wpshpp_deposit_original_price'] ) : ( isset( $cart_item['data'] ) ? floatval( $cart_item['data']->get_price() ) : 0 );

            $qty = isset( $cart_item['quantity'] ) ? intval( $cart_item['quantity'] ) : 1;
            return wc_price( $orig_unit * $qty );
            
        }
        return $subtotal;
    }

    /**
     * Check if cart has deposit items
     */
    private function cart_has_deposit_items() {
        $cart = WC()->cart;
        if ( ! $cart || empty( $cart->get_cart() ) ) {
            return false;
        }

        foreach ( $cart->get_cart() as $cart_item ) {
            if (
                isset( $cart_item['wpshpp_is_deposit'] ) &&
                $cart_item['wpshpp_is_deposit'] === 'yes'
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cart totals modification — show Subtotal, Total, To Pay, Pending.
     */
    public function wpshpp_cart_totals_rows() {
        if ( ! $this->cart_has_deposit_items() ) {
            return;
        }

        $cart = WC()->cart;
        if ( ! $cart || empty( $cart->get_cart() ) ) {
            return;
        }

        $to_pay_amount = 0.0;
        $pending       = 0.0;
        $cart_subtotal = 0.0;

        // STEP 1: Calculate product subtotal, deposit, and pending
        foreach ( $cart->get_cart() as $cart_item ) {
            $qty = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
            $price = (float) $cart_item['data']->get_price() * $qty;

            $cart_subtotal += $price;

            if ( ! empty( $cart_item['wpshpp_is_deposit'] ) && $cart_item['wpshpp_is_deposit'] === 'yes' ) {
                $deposit_unit   = isset( $cart_item['wpshpp_deposit_per_unit'] ) ? (float) $cart_item['wpshpp_deposit_per_unit'] : 0;
                $remaining_unit = isset( $cart_item['wpshpp_deposit_remaining_per_unit'] ) ? (float) $cart_item['wpshpp_deposit_remaining_per_unit'] : 0;

                $to_pay_amount += $deposit_unit * $qty;
                $pending       += $remaining_unit * $qty;
            } else {
                $to_pay_amount += $price;
            }
        }

        // STEP 2: Get WooCommerce totals
        $cart_totals    = $cart->get_totals();
        $discount_total = isset( $cart_totals['discount_total'] ) ? (float) $cart_totals['discount_total'] : 0;
        $shipping_total = isset( $cart_totals['shipping_total'] ) ? (float) $cart_totals['shipping_total'] : 0;
        $tax_total      = isset( $cart_totals['total_tax'] ) ? (float) $cart_totals['total_tax'] : 0;


        // STEP 3: Allocate proportionally
        $deposit_fraction = $cart_subtotal > 0 ? $to_pay_amount / $cart_subtotal : 1;
        $pending_fraction = $cart_subtotal > 0 ? $pending / $cart_subtotal : 0;

        $to_pay_now     = $to_pay_amount - ($discount_total * $deposit_fraction)
                                    + ($tax_total * $deposit_fraction)
                                    + ($shipping_total * $deposit_fraction);

        $pending_total  = $pending - ($discount_total * $pending_fraction)
                                    + ($tax_total * $pending_fraction)
                                    + ($shipping_total * $pending_fraction);

        // STEP 4: Round
        $decimals     = wc_get_price_decimals();
        $to_pay_now   = round( $to_pay_now, $decimals );
        $pending_total = round( $pending_total, $decimals );
        $deposit_breakdown_html = $this->wpshpp_render_deposit_breakdown();

        // STEP 5: Output
        ?>
        <table cellpadding="0" cellspacing="0" class="shop_table shop_table_responsive wpshpp-partial-details">
            <tbody>
				<tr class="wpshpp-cart-to-pay">
					<th>
						<strong>To pay (Deposit)</strong>
						<span class="wpshpp-deposit-tooltip"><span class="tooltip-icon">?</span><?php echo $deposit_breakdown_html; ?></span>
					</th>
					<td><strong><?php echo wc_price( $to_pay_now ); ?></strong></td>
				</tr>

				<?php if ( $pending_total > 0 ) : ?>
				<tr class="wpshpp-cart-pending">
					<th><?php esc_html_e( 'Pending Total', 'wc-partial-payments' ); ?></th>
					<td><?php echo wc_price( $pending_total ); ?></td>
				</tr>
				<?php endif; ?>
            </tbody>
        </table>
        <?php
    }


    /**
     * Checkout totals modification — show Subtotal, Total, To Pay, Pending.
     */
    public function wpshpp_checkout_totals_rows() {
        $this->wpshpp_cart_totals_rows();
    }

    /**
     * Deposit brekdown tooltip
     */
    private function wpshpp_render_deposit_breakdown() {

        $cart = WC()->cart;
        if ( ! $cart ) {
            return '';
        }

        $cart_items = $cart->get_cart();
        if ( empty( $cart_items ) ) {
            return '';
        }

        $totals          = $cart->get_totals();
        $discount_total  = (float) ( $totals['discount_total'] ?? 0 );
        $shipping_total  = (float) ( $totals['shipping_total'] ?? 0 );
        $tax_total       = (float) ( $totals['total_tax'] ?? 0 );

        // STEP 1: Calculate cart subtotal (raw)
        $cart_subtotal = 0;
        foreach ( $cart_items as $item ) {
            $qty   = (int) $item['quantity'];
            $price = (float) $item['data']->get_price();
            $cart_subtotal += $price * $qty;
        }

        if ( $cart_subtotal <= 0 ) {
            return '';
        }

        $rows = [];
        $grand_total = 0;

        // STEP 2: Distribute per item
        foreach ( $cart_items as $item ) {

            if (
                empty( $item['wpshpp_is_deposit'] ) ||
                $item['wpshpp_is_deposit'] !== 'yes'
            ) {
                continue;
            }

            $qty            = (int) $item['quantity'];
            $price          = (float) $item['data']->get_price();
            $item_subtotal  = $price * $qty;

            // Item weight
            $item_ratio = $item_subtotal / $cart_subtotal;

            // Allocate coupon/tax/shipping to this item
            $item_discount = $discount_total * $item_ratio;
            $item_tax      = $tax_total * $item_ratio;
            $item_shipping = $shipping_total * $item_ratio;

            // Deposit vs remaining (raw)
            $deposit_raw   = (float) $item['wpshpp_deposit_per_unit'] * $qty;
            $remaining_raw = (float) $item['wpshpp_deposit_remaining_per_unit'] * $qty;

            $item_total_raw = $deposit_raw + $remaining_raw;

            if ( $item_total_raw <= 0 ) {
                continue;
            }

            // Split discount proportionally
            $deposit_ratio   = $deposit_raw / $item_total_raw;
            $remaining_ratio = $remaining_raw / $item_total_raw;

            $deposit_final = $deposit_raw
                - ( $item_discount * $deposit_ratio )
                + ( $item_tax * $deposit_ratio )
                + ( $item_shipping * $deposit_ratio );

            $remaining_final = $remaining_raw
                - ( $item_discount * $remaining_ratio )
                + ( $item_tax * $remaining_ratio )
                + ( $item_shipping * $remaining_ratio );

            $deposit_final   = round( $deposit_final, wc_get_price_decimals() );
            $remaining_final = round( $remaining_final, wc_get_price_decimals() );
            $item_discount   = round( $item_discount, wc_get_price_decimals() );

            $grand_total += ( $deposit_final + $remaining_final );

            $rows[] = [
                'deposit'   => $deposit_final,
                'remaining' => $remaining_final,
                'discount'  => $item_discount,
            ];
        }

        // STEP 3: Render HTML
        ob_start();
        ?>
        <div class="wpshpp-deposit-tooltip-content">
            <div class="wpshpp-deposit-breakdown-details">
                <strong><?php esc_html_e( 'This includes:', 'wc-partial-payments' ); ?></strong><br>
                <ul>
                    <?php foreach ( $rows as $row ) : ?>
                        <li>
                            <span>
                                <?php esc_html_e( 'First Deposit', 'wc-partial-payments' ); ?>
                                <?php echo wc_price( $row['deposit'] ); ?><br>

                                <?php esc_html_e( 'Remaining', 'wc-partial-payments' ); ?>
                                <?php echo wc_price( $row['remaining'] ); ?><br>

                                <?php if ( $row['discount'] > 0 ) : ?>
                                    (<?php esc_html_e( 'Discount:', 'wc-partial-payments' ); ?>
                                    <?php echo wc_price( $row['discount'] ); ?>)
                                <?php endif; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>

                    <li>
                        <span>
                            <?php esc_html_e( 'Total:', 'wc-partial-payments' ); ?>
                            <?php echo wc_price( $grand_total ); ?>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
        <?php

        return ob_get_clean();
    }

    /**
     * Create parent order and child orders when initial order is created.
     * Hook: woocommerce_checkout_create_order
     */
    public function wpshpp_on_checkout_create_order( $parent_order, $data ) {
        $cart = WC()->cart;
        if ( ! $cart ) return;

        $deposit_items = [];
        $normal_items = [];
        $has_payment_plan = false;

        // Separate deposit items from normal items
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            $product = $cart_item['data'];
            $qty = (int) $cart_item['quantity'];

            // Original price
            $original_unit_price = isset( $cart_item['wpshpp_original_price'] ) 
                ? floatval( $cart_item['wpshpp_original_price'] ) 
                : floatval( $product->get_price() );

            if ( isset( $cart_item['wpshpp_is_deposit'] ) && $cart_item['wpshpp_is_deposit'] === 'yes' ) {
                // Deposit item
                $item_data = [
                    'cart_item_key' => $cart_item_key,
                    'product_id'    => $cart_item['product_id'],
                    'variation_id'  => $cart_item['variation_id'] ?? 0,
                    'qty'           => $qty,
                    'original_unit_price' => $original_unit_price,
                    'deposit_per_unit' => $cart_item['wpshpp_deposit_per_unit'] ?? 0,
                    'balance_per_unit' => $cart_item['wpshpp_deposit_remaining_per_unit'] ?? 0,
                    'settings'      => $cart_item['wpshpp_deposit_settings'],
                ];

                // Calculate totals
                $item_data['deposit'] = $item_data['deposit_per_unit'] * $qty;
                $item_data['balance'] = $item_data['balance_per_unit'] * $qty;
                $item_data['full_amount'] = $item_data['deposit'] + $item_data['balance'];

                $deposit_items[] = $item_data;

                if ( isset($cart_item['wpshpp_deposit_settings']['type']) && 
                    $cart_item['wpshpp_deposit_settings']['type'] === 'plan' ) {
                    $has_payment_plan = true;
                }
            } else {
                // Normal item
                $normal_items[] = [
                    'cart_item_key' => $cart_item_key,
                    'product_id'    => $cart_item['product_id'],
                    'variation_id'  => $cart_item['variation_id'] ?? 0,
                    'qty'           => $qty,
                    'original_unit_price' => $original_unit_price,
                    'full_amount'   => $original_unit_price * $qty,
                ];
            }
        }

        // Return if no deposit items
        if ( empty( $deposit_items ) ) return;

        // Totals BEFORE coupons
        $normal_total_before_coupons = 0;
        $deposit_total_before_coupons = 0;
        $deposit_amount_before_coupons = 0;
        $balance_amount_before_coupons = 0;

        foreach ( $normal_items as $item ) {
            $normal_total_before_coupons += $item['original_unit_price'] * $item['qty'];
        }

        foreach ( $deposit_items as $item ) {
            $item_total = $item['original_unit_price'] * $item['qty'];
            $deposit_total_before_coupons += $item_total;
            $deposit_amount_before_coupons += $item['deposit'];
            $balance_amount_before_coupons += $item['balance'];
        }

        $cart_total_before_coupons = $normal_total_before_coupons + $deposit_total_before_coupons;
        $cart_total_after_coupons = $cart->get_total( 'edit' );


        $coupon_factor = ( $cart_total_before_coupons > 0 ) 
            ? $cart_total_after_coupons / $cart_total_before_coupons 
            : 1;

        // Apply coupon factor
        $normal_total = $normal_total_before_coupons * $coupon_factor;
        $deposit_total = $deposit_amount_before_coupons * $coupon_factor;
        $balance_total = $balance_amount_before_coupons * $coupon_factor;

        $parent_total = $normal_total + $deposit_total + $balance_total;

        // Store parent meta
        $parent_order->update_meta_data( '_wpshpp_payment_role', 'parent' );
        $parent_order->update_meta_data( '_wpshpp_normal_total', $normal_total );
        $parent_order->update_meta_data( '_wpshpp_deposit_total', $deposit_total );
        $parent_order->update_meta_data( '_wpshpp_balance_total', $balance_total );
        $parent_order->update_meta_data( '_wpshpp_has_payment_plan', $has_payment_plan ? 'yes' : 'no' );
        $parent_order->update_meta_data( '_wpshpp_coupon_factor', $coupon_factor );
        $parent_order->update_meta_data( '_wpshpp_parent_total', $parent_total );

        // Store deposit items with coupon applied
        $stored_deposit_items = [];
        foreach ( $deposit_items as $item ) {
            $deposit_per_unit = $item['deposit_per_unit'] * $coupon_factor;
            $balance_per_unit = $item['balance_per_unit'] * $coupon_factor;
            $original_unit_price = $item['original_unit_price'] * $coupon_factor;


            $stored_item = [
                'cart_item_key' => $item['cart_item_key'],
                'product_id'    => $item['product_id'],
                'variation_id'  => $item['variation_id'],
                'qty'           => $item['qty'],
                'deposit'       => $deposit_per_unit * $item['qty'],
                'balance'       => $balance_per_unit * $item['qty'],
                'deposit_per_unit' => $deposit_per_unit,
                'balance_per_unit' => $balance_per_unit,
                'original_price' => $original_unit_price,
                'full_amount'   => ($deposit_per_unit + $balance_per_unit) * $item['qty'],
                'settings'      => $item['settings'],
                'coupon_factor' => $coupon_factor,
            ];

            $stored_deposit_items[] = $stored_item;
        }

        $parent_order->update_meta_data( '_wpshpp_deposit_items', wp_json_encode( $stored_deposit_items ) );

        // Capture selected payment gateway from checkout (source of truth)
        if ( ! empty( $data['payment_method'] ) ) {
            $parent_order->update_meta_data( '_wpshpp_selected_gateway', sanitize_text_field( $data['payment_method'] ) );
        }

        $parent_order->set_total( $parent_total );
        $parent_order->save();
        $parent_id = $parent_order->get_id();

        // Create child orders
        if ( $has_payment_plan ) {
			$child_orders = $this->create_payment_plan_orders( $parent_order, $stored_deposit_items, $normal_items, $parent_id, $coupon_factor );
		} else {
			$child_orders = $this->create_deposit_orders( $parent_order, $stored_deposit_items, $normal_items, $parent_id, $coupon_factor );
		}

        // Update parent with child IDs
        $parent_order->update_meta_data( '_wpshpp_child_order_ids', $child_orders );
        $parent_order->update_meta_data( '_wpshpp_total_children', count( $child_orders ) );

        // CHECK CHILD 1 PAYMENT STATUS
		$first_child_payment = $parent_order->get_meta( '_wpshpp_first_child_payment_status' );

		if ( $first_child_payment === 'failed' ) {
			// Set parent as real failed order
			$parent_order->set_total( $parent_total );
			$parent_order->update_status( 'failed', 'First installment payment failed.' );
			$parent_order->save();
			throw new Exception( '' );
		}
        
        // Setting order amount to 0 to prevent parent order payout
        $parent_order->set_total(0);
        $parent_order->save();
    }

    /**
     * Create child orders for fixed/percentage deposits (2 payments)
     */
    private function create_deposit_orders( $parent_order, $deposit_items, $normal_items, $parent_id, $coupon_factor = 1 ) {
        $child_orders = [];
        $gateway_id = $parent_order->get_meta( '_wpshpp_selected_gateway' );

        // === CHILD 1: Normal items FULL + Deposit DEPOSIT portion ===
        $child1 = wc_create_order([
            'customer_id' => $parent_order->get_customer_id(),
            'created_via' => 'checkout',
            'status'      => 'pending', // First child needs payment
        ]);

        $this->setup_child_order( $child1, $parent_id, 1, 'deposit' );
		
		$child1->set_parent_id( $parent_id );

        $child1_total = 0;

        // Add NORMAL items
        foreach ( $normal_items as $item ) {
            $product = wc_get_product( $item['product_id'] );
            if ( ! $product ) continue;

            $order_item = new WC_Order_Item_Product();
            $order_item->set_product( $product );
            $order_item->set_quantity( $item['qty'] );

            $unit_price = $item['original_unit_price'] * $coupon_factor;
            $line_total = $unit_price * $item['qty'];

            $order_item->set_subtotal( $line_total );
            $order_item->set_total( $line_total );

            $order_item->add_meta_data( '_wpshpp_is_normal_item', 'yes' );
            $order_item->add_meta_data( '_wpshpp_cart_item_key', $item['cart_item_key'] );
            $order_item->add_meta_data( '_wpshpp_coupon_factor', $coupon_factor );
            $order_item->add_meta_data( '_wpshpp_original_price', $item['original_unit_price'] );

            $child1->add_item( $order_item );
            $child1_total += $line_total;
        }

        // Add DEPOSIT items (deposit portion)
        foreach ( $deposit_items as $item ) {
            $product = wc_get_product( $item['product_id'] );
            if ( ! $product ) continue;

            $order_item = new WC_Order_Item_Product();
            $order_item->set_product( $product );
            $order_item->set_quantity( $item['qty'] );

            $deposit_amount = $item['deposit'];
            $order_item->set_subtotal( $deposit_amount );
            $order_item->set_total( $deposit_amount );

            $order_item->add_meta_data( '_wpshpp_is_deposit_item', 'yes' );
            $order_item->add_meta_data( '_wpshpp_original_price', $item['original_price'] );
            $order_item->add_meta_data( '_wpshpp_deposit_type', $item['settings']['type'] ?? '' );
            $order_item->add_meta_data( '_wpshpp_cart_item_key', $item['cart_item_key'] );
            $order_item->add_meta_data( '_wpshpp_coupon_factor', $coupon_factor );
            $order_item->add_meta_data( '_wpshpp_deposit_portion', 'deposit' );
            $order_item->add_meta_data( '_wpshpp_deposit_amount', $item['deposit_per_unit'] );
            $order_item->add_meta_data( '_wpshpp_balance_amount', $item['balance_per_unit'] );

            $child1->add_item( $order_item );
            $child1_total += $deposit_amount;
        }

        $child1->set_total( $child1_total );

        if ( $gateway_id ) {
            $child1->set_payment_method( $gateway_id );
        }

        $child1->save();

        // ONLY FIRST INSTALLMENT CHARGES
        $first_child_payment_status = 'pending';
        if ( $gateway_id ) {
            WC()->payment_gateways();
            $gateways = WC()->payment_gateways->get_available_payment_gateways();

            if ( isset( $gateways[ $gateway_id ] ) ) {
                $result = $gateways[ $gateway_id ]->process_payment( $child1->get_id() );

                if ( isset($result['result']) && $result['result'] === 'success' ) {
                    $first_child_payment_status = 'paid';
                } elseif ( isset($result['result']) && $result['result'] === 'failure' ) {
                    $first_child_payment_status = 'failed';
                }
            }
        }

        $parent_order->update_meta_data( '_wpshpp_first_child_payment_status', $first_child_payment_status );

//         $this->save_parent_child_relationship( $child1->get_id(), $parent_id );
        $this->hide_child_from_orders_screen( $child1 );
        $child_orders[] = $child1->get_id();

        // === CHILD 2: Balance portion ONLY ===
        $child2 = wc_create_order([
            'customer_id' => $parent_order->get_customer_id(),
            'created_via' => 'checkout',
            'status'      => 'wc-installment-pending',
        ]);

        $this->setup_child_order( $child2, $parent_id, 2, 'balance' );
		
		$child2->set_parent_id( $parent_id );

        $child2_total = 0;

        foreach ( $deposit_items as $item ) {
            $product = wc_get_product( $item['product_id'] );
            if ( ! $product ) continue;

            $order_item = new WC_Order_Item_Product();
            $order_item->set_product( $product );
            $order_item->set_quantity( $item['qty'] );

            $balance_amount = $item['balance'];
            $order_item->set_subtotal( $balance_amount );
            $order_item->set_total( $balance_amount );

            $order_item->add_meta_data( '_wpshpp_is_deposit_item', 'yes' );
            $order_item->add_meta_data( '_wpshpp_original_price', $item['original_price'] );
            $order_item->add_meta_data( '_wpshpp_deposit_type', $item['settings']['type'] ?? '' );
            $order_item->add_meta_data( '_wpshpp_cart_item_key', $item['cart_item_key'] );
            $order_item->add_meta_data( '_wpshpp_coupon_factor', $coupon_factor );
            $order_item->add_meta_data( '_wpshpp_deposit_portion', 'balance' );
            $order_item->add_meta_data( '_wpshpp_deposit_amount', $item['deposit_per_unit'] );
            $order_item->add_meta_data( '_wpshpp_balance_amount', $item['balance_per_unit'] );

            $child2->add_item( $order_item );
            $child2_total += $balance_amount;
        }

        $child2->set_total( $child2_total );
        $child2->save();

//         $this->save_parent_child_relationship( $child2->get_id(), $parent_id );
        $this->hide_child_from_orders_screen( $child2 );
        $child_orders[] = $child2->get_id();

        return $child_orders;
    }

    /**
     * Create child orders for payment plans (N installments)
     */
    private function create_payment_plan_orders( $parent_order, $deposit_items, $normal_items, $parent_id, $coupon_factor = 1 ) {
        $child_orders = [];

        $gateway_id = $parent_order->get_meta('_wpshpp_selected_gateway');

        $plan_items = [];
        $regular_deposit_items = [];

        foreach ($deposit_items as $item) {
            if (isset($item['settings']['type']) && $item['settings']['type'] === 'plan') {
                $plan_items[] = $item;
            } else {
                $regular_deposit_items[] = $item;
            }
        }

        if (empty($plan_items)) {
            return $this->create_deposit_orders($parent_order, $deposit_items, $normal_items, $parent_id, $coupon_factor);
        }

        // Prepare per-product installment schedules
        $all_installments = []; // installment_index => [ item, amount ]
        $max_installments = 0;

        foreach ($plan_items as $item) {
            $plan_id = $item['settings']['plan_id'] ?? '';
            $plans = get_option('wpshpp_partial_get_plan_lists', array());
            if (is_string($plans)) $plans = json_decode($plans, true);
            $plan = $plans[$plan_id] ?? [];
            $installments = $plan['schedule-data'] ?? [];

            if (empty($installments)) continue;

            $max_installments = max($max_installments, count($installments));

            foreach ($installments as $idx => $inst) {
                $inst_percentage = floatval($inst['instalment_value'] ?? 0);
                if ($inst_percentage <= 0) continue;

                $amount = ($item['full_amount'] * $inst_percentage) / 100;
                $all_installments[$idx][] = [
                    'item'   => $item,
                    'amount' => $amount,
                    'percentage' => $inst_percentage
                ];
            }
        }

        // Sum regular deposit totals for first installment
        $regular_deposit_upfront = 0;
        $regular_deposit_balance = 0;
        foreach ($regular_deposit_items as $item) {
            $regular_deposit_upfront += $item['deposit'];
            $regular_deposit_balance += $item['balance'];
        }

        // Create child orders per installment index
        for ($installment_index = 1; $installment_index <= $max_installments; $installment_index++) {

            $child = wc_create_order([
                'customer_id' => $parent_order->get_customer_id(),
                'created_via' => 'checkout',
                'status'      => $installment_index === 1 ? 'pending' : 'wc-installment-pending',
            ]);

            $this->setup_child_order($child, $parent_id, $installment_index, 'installment');
			
			$child->set_parent_id( $parent_id );

            $child_total = 0;

            // Normal items only in first installment
            if ($installment_index === 1) {
                foreach ($normal_items as $item) {
                    $product = wc_get_product($item['product_id']);
                    if (!$product) continue;

                    $order_item = new WC_Order_Item_Product();
                    $order_item->set_product($product);
                    $order_item->set_quantity($item['qty']);

                    $item_total = ($item['original_unit_price'] * $coupon_factor) * $item['qty'];
                    $order_item->set_subtotal($item_total);
                    $order_item->set_total($item_total);

                    $order_item->add_meta_data('_wpshpp_is_normal_item', 'yes');
                    $order_item->add_meta_data('_wpshpp_cart_item_key', $item['cart_item_key']);
                    $order_item->add_meta_data('_wpshpp_coupon_factor', $coupon_factor);
                    $order_item->add_meta_data('_wpshpp_installment_index', $installment_index);

                    $child->add_item($order_item);
                    $child_total += $item_total;
                }

                // Regular deposit items deposit portion
                foreach ($regular_deposit_items as $item) {
                    $product = wc_get_product($item['product_id']);
                    if (!$product) continue;

                    $order_item = new WC_Order_Item_Product();
                    $order_item->set_product($product);
                    $order_item->set_quantity($item['qty']);

                    $deposit_amount = $item['deposit'];
                    $order_item->set_subtotal($deposit_amount);
                    $order_item->set_total($deposit_amount);

                    $order_item->add_meta_data('_wpshpp_is_deposit_item', 'yes');
                    $order_item->add_meta_data('_wpshpp_original_price', $item['original_price']);
                    $order_item->add_meta_data('_wpshpp_deposit_type', $item['settings']['type'] ?? '');
                    $order_item->add_meta_data('_wpshpp_cart_item_key', $item['cart_item_key']);
                    $order_item->add_meta_data('_wpshpp_coupon_factor', $coupon_factor);
                    $order_item->add_meta_data('_wpshpp_installment_index', $installment_index);
                    $order_item->add_meta_data('_wpshpp_deposit_portion', 'deposit');

                    $child->add_item($order_item);
                    $child_total += $deposit_amount;
                }
            }

            // Add plan items for this installment index
            $idx = $installment_index - 1;
            if (!empty($all_installments[$idx])) {
                foreach ($all_installments[$idx] as $data) {
                    $item = $data['item'];
                    $amount = $data['amount'];
                    $inst_percentage = $data['percentage'];

                    $product = wc_get_product($item['product_id']);
                    if (!$product) continue;

                    $order_item = new WC_Order_Item_Product();
                    $order_item->set_product($product);
                    $order_item->set_quantity($item['qty']);

                    $order_item->set_subtotal($amount);
                    $order_item->set_total($amount);

                    $order_item->add_meta_data('_wpshpp_is_deposit_item', 'yes');
                    $order_item->add_meta_data('_wpshpp_original_price', $item['original_price']);
                    $order_item->add_meta_data('_wpshpp_deposit_type', 'plan');
                    $order_item->add_meta_data('_wpshpp_installment_percent', $inst_percentage);
                    $order_item->add_meta_data('_wpshpp_cart_item_key', $item['cart_item_key']);
                    $order_item->add_meta_data('_wpshpp_coupon_factor', $coupon_factor);
                    $order_item->add_meta_data('_wpshpp_installment_index', $installment_index);
                    $order_item->add_meta_data('_wpshpp_item_full_amount', $item['full_amount']);

                    $child->add_item($order_item);
                    $child_total += $amount;
                }
            }

            $child->set_total($child_total);
            $child->save();

            // Only first installment charges
            if ($installment_index === 1 && $gateway_id) {
                $first_child_payment_status = 'pending';
                WC()->payment_gateways();
                $gateways = WC()->payment_gateways->get_available_payment_gateways();

                if ( isset( $gateways[ $gateway_id ] ) ) {
                    $result = $gateways[ $gateway_id ]->process_payment( $child->get_id() );

                    if ( isset($result['result']) && $result['result'] === 'success' ) {
                        $first_child_payment_status = 'paid';
                    } elseif ( isset($result['result']) && $result['result'] === 'failure' ) {
                        $first_child_payment_status = 'failed';
                    }
                }

                $parent_order->update_meta_data( '_wpshpp_first_child_payment_status', $first_child_payment_status );
            }

//             $this->save_parent_child_relationship($child->get_id(), $parent_id);
            $this->hide_child_from_orders_screen($child);
            $child_orders[] = $child->get_id();
        }

        // Separate child for regular deposit balances (Pay Later)
        if ($regular_deposit_balance > 0) {
            $balance_order = wc_create_order([
                'customer_id' => $parent_order->get_customer_id(),
                'created_via' => 'checkout',
                'status'      => 'wc-installment-pending',
            ]);

            $this->setup_child_order($balance_order, $parent_id, $max_installments + 1, 'deposit-balance');
			
			$balance_order->set_parent_id( $parent_id );

            $balance_total = 0;
            foreach ($regular_deposit_items as $item) {
                $product = wc_get_product($item['product_id']);
                if (!$product) continue;

                $order_item = new WC_Order_Item_Product();
                $order_item->set_product($product);
                $order_item->set_quantity($item['qty']);
                $order_item->set_subtotal($item['balance']);
                $order_item->set_total($item['balance']);
                $order_item->add_meta_data('_wpshpp_is_deposit_item', 'yes');
                $order_item->add_meta_data('_wpshpp_original_price', $item['original_price']);
                $order_item->add_meta_data('_wpshpp_deposit_type', $item['settings']['type'] ?? '');
                $order_item->add_meta_data('_wpshpp_cart_item_key', $item['cart_item_key']);
                $order_item->add_meta_data('_wpshpp_coupon_factor', $coupon_factor);
                $order_item->add_meta_data('_wpshpp_installment_index', $max_installments + 1);
                $order_item->add_meta_data('_wpshpp_deposit_portion', 'balance');

                $balance_order->add_item($order_item);
                $balance_total += $item['balance'];
            }

            $balance_order->set_discount_total(0);
            $balance_order->set_cart_tax(0);
            $balance_order->set_shipping_tax(0);
            $balance_order->set_total($balance_total);
            $balance_order->save();

//             $this->save_parent_child_relationship($balance_order->get_id(), $parent_id);
            $this->hide_child_from_orders_screen($balance_order);
            $child_orders[] = $balance_order->get_id();
        }

        return $child_orders;
    }

    /**
     * Setup common child order properties
     */
    private function setup_child_order( $child_order, $parent_id, $index, $type ) {
        // Copy addresses from parent
        if ( $parent_order = wc_get_order( $parent_id ) ) {
            $child_order->set_address( $parent_order->get_address( 'billing' ), 'billing' );
            $child_order->set_address( $parent_order->get_address( 'shipping' ), 'shipping' );
        }
        
        $child_order->update_meta_data( '_wpshpp_payment_role', 'child' );
        $child_order->update_meta_data( '_wpshpp_parent_order_id', $parent_id );
        $child_order->update_meta_data( '_wpshpp_installment_index', $index );
        $child_order->update_meta_data( '_wpshpp_installment_type', $type );
        
        // Set customer note explaining this is a partial payment
        $note = sprintf( 
            __( 'Partial payment %d of order #%d', 'wc-partial-payments' ), 
            $index, 
            $parent_id 
        );
        $child_order->set_customer_note( $note );
    }

    /**
     * Save parent-child relationship in wc_orders table
     */
    private function save_parent_child_relationship( $child_order_id, $parent_order_id ) {
        global $wpdb;
        
        // Update the parent_order_id column in wc_orders table
        $wpdb->update(
            $wpdb->prefix . 'wc_orders',
            array( 'parent_order_id' => $parent_order_id ),
            array( 'id' => $child_order_id ),
            array( '%d' ),
            array( '%d' )
        );
    }

    /**
     * Mark child orders to be hidden from new Orders screen (wc-orders)
     */
    private function hide_child_from_orders_screen( $child_order ) {
        $child_order->update_meta_data( '_hide_from_orders_screen', 'yes' );
        $child_order->save_meta_data();
    }

    /**
     * Filter orders for new Orders screen (wc-orders)
     */
    public function wpshpp_filter_wc_orders_screen( $query_args ) {

		// $query_args['parent'] = 0;
        
        // Hide child orders from the orders screen
        if ( ! isset( $query_args['meta_query'] ) ) {
            $query_args['meta_query'] = array();
        }
        
        $query_args['meta_query'][] = array(
            'relation' => 'OR',
            array(
                'key' => '_hide_from_orders_screen',
                'compare' => 'NOT EXISTS'
            ),
            array(
                'key' => '_hide_from_orders_screen',
                'value' => 'yes',
                'compare' => '!='
            )
        );


        return $query_args;
    }

	



    /**
     * Deposit/Partial Order Status Management
     */
    public function wpshpp_partial_manage_order_status_on_successful_payment( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order || $order->get_meta( '_wpshpp_payment_role' ) !== 'parent' ) {
            return;
        }
        
        // Setting total amount of order
        $order_total = (float) $order->get_meta( '_wpshpp_parent_total' );

        // $deposit_amout = $order->get_meta('_wpshpp_deposit_total');
        // $balance_total = $order->get_meta('_wpshpp_balance_total');
        $order->set_total( $order_total );
        $order->set_status( 'wc-partially-paid' );
        $order->save();

        $child_ids = (array) $order->get_meta( '_wpshpp_child_order_ids' );
        if ( empty( $child_ids ) ) return;

        $first_child = wc_get_order( $child_ids[0] );
        if ( ! $first_child ) return;

        $first_child->set_status( 'wc-partially-paid' );
        $first_child->set_status( 'wc-processing' );
        $first_child->save();

        if ( function_exists( 'wcs_get_subscriptions_for_order' ) ) {
            $subscriptions = wcs_get_subscriptions_for_order( $order_id );

            if ( ! empty( $subscriptions ) ) {
                $keys_to_remove = [
                    '_wpshpp_payment_role',
                    '_wpshpp_normal_total',
                    '_wpshpp_deposit_total',
                    '_wpshpp_balance_total',
                    '_wpshpp_has_payment_plan',
                    '_wpshpp_coupon_factor',
                    '_wpshpp_parent_total',
                    '_wpshpp_deposit_items',
                    '_wpshpp_selected_gateway',
                    '_wpshpp_child_order_ids',
                    '_wpshpp_total_children',
                    '_wpshpp_first_child_payment_status',
                ];

                foreach ( $subscriptions as $subscription ) {
                    foreach ( $keys_to_remove as $key ) {
                        $subscription->delete_meta_data( $key );
                    }
                    $subscription->save();
                }
            }
        }
    }



    /**
     * Update parent order status when child order is paid
     * Hook: woocommerce_order_status_changed
     */
    public function wpshpp_update_parent_status( $order_id, $old_status, $new_status ) {
        // Only process when order is completed or processing (paid)
        if ( ! in_array( $new_status, array( 'completed', 'processing' ) ) ) {
            return;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order || $order->get_meta( '_wpshpp_payment_role' ) !== 'child' ) {
            return;
        }

        $parent_id = $order->get_meta( '_wpshpp_parent_order_id' );
        $parent = wc_get_order( $parent_id );
        if ( ! $parent ) return;

        // Get all child orders
        $child_ids = (array) $parent->get_meta( '_wpshpp_child_order_ids' );
        $total_children = (int) $parent->get_meta( '_wpshpp_total_children' );
        
        if ( empty( $child_ids ) || $total_children === 0 ) {
            return;
        }

        // Check how many children are paid
        $paid_children = 0;
        foreach ( $child_ids as $child_id ) {
            $child = wc_get_order( $child_id );
            if ( $child && $child->is_paid() ) {
                $paid_children++;
            }
        }

        // Update parent meta with payment progress
        $parent->update_meta_data( '_wpshpp_paid_children', $paid_children );
        $parent->update_meta_data( '_wpshpp_payment_progress', round( ( $paid_children / $total_children ) * 100, 2 ) );

        // Update parent status based on payment progress
        if ( $paid_children === $total_children ) {
            // All children paid
            $parent->set_status( 'completed' );
            $parent->add_order_note( __( 'All partial payments have been completed.', 'wc-partial-payments' ) );
        } elseif ( $paid_children > 0 ) {
            // Some payments made
            $parent->set_status( 'wc-partially-paid' );
            $parent->add_order_note( 
                sprintf( 
                    __( 'Partial payment received. %d of %d installments paid.', 'wc-partial-payments' ),
                    $paid_children,
                    $total_children
                )
            );
        }
        
        $parent->save();
    }

    /**
     * Add meta box to parent order for child orders
     */
    public function wpshpp_add_partial_orders_meta_box() {
        add_meta_box(
            'wpshpp-partial-orders',
            __( 'Partial Payments', 'wc-partial-payments' ),
            array( $this, 'wpshpp_render_partial_orders_meta_box' ),
            'shop_order',
            'side',
            'high'
        );
    }

    /**
     * Render meta box content
     */
    public function wpshpp_render_partial_orders_meta_box( $post ) {
        $order = wc_get_order( $post->ID );
        if ( ! $order || $order->get_meta( '_wpshpp_payment_role' ) !== 'parent' ) {
            echo '<p>' . __( 'This is not a partial payment order.', 'wc-partial-payments' ) . '</p>';
            return;
        }

        $child_ids = (array) $order->get_meta( '_wpshpp_child_order_ids' );
        if ( empty( $child_ids ) ) {
            echo '<p>' . __( 'No partial payments found.', 'wc-partial-payments' ) . '</p>';
            return;
        }

        echo '<div class="wpshpp-partial-orders-list">';
        echo '<table class="widefat">';
        echo '<thead><tr>';
        echo '<th>' . __( 'Installment', 'wc-partial-payments' ) . '</th>';
        echo '<th>' . __( 'Amount', 'wc-partial-payments' ) . '</th>';
        echo '<th>' . __( 'Status', 'wc-partial-payments' ) . '</th>';
        echo '</tr></thead><tbody>';

        foreach ( $child_ids as $index => $child_id ) {
            $child = wc_get_order( $child_id );
            if ( ! $child ) continue;

            $installment_no = $index + 1;
            $amount = wc_price( $child->get_total() );
            $status = wc_get_order_status_name( $child->get_status() );
            $status_class = sanitize_html_class( $child->get_status() );
            
            echo '<tr>';
            echo '<td><a href="' . admin_url( 'admin.php?page=wc-orders&id=' . $child_id . '&action=edit' ) . '">' . sprintf( __( '#%d', 'wc-partial-payments' ), $installment_no ) . '</a></td>';
            echo '<td>' . $amount . '</td>';
            echo '<td><span class="order-status status-' . $status_class . '">' . esc_html( $status ) . '</span></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        
        // Show payment progress
        $paid_children = (int) $order->get_meta( '_wpshpp_paid_children' );
        $total_children = (int) $order->get_meta( '_wpshpp_total_children' );
        $progress = $total_children > 0 ? round( ( $paid_children / $total_children ) * 100, 1 ) : 0;
        
        echo '<div class="wpshpp-payment-progress" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">';
        echo '<p><strong>' . __( 'Payment Progress:', 'wc-partial-payments' ) . '</strong></p>';
        echo '<div style="background: #f1f1f1; height: 20px; border-radius: 10px; overflow: hidden;">';
        echo '<div style="background: #46b450; height: 100%; width: ' . $progress . '%; transition: width 0.3s;"></div>';
        echo '</div>';
        echo '<p style="text-align: center; margin: 5px 0 0;">' . $paid_children . '/' . $total_children . ' ' . __( 'payments completed', 'wc-partial-payments' ) . ' (' . $progress . '%)</p>';
        echo '</div>';
        
        echo '</div>';
    }

    /**
     * Display payment schedule on frontend order details page
     */
    public function wpshpp_display_payment_schedule( $order ) {
        // $order = wc_get_order( $order_id );
        if ( ! $order || $order->get_meta( '_wpshpp_payment_role' ) !== 'parent' ) {
            return;
        }

        foreach ( $order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            $instalments_data = $this->get_applicable_deposit_settings($product, $item);
            if($instalments_data['enabled'] == true) {
                if($instalments_data['type'] == 'plan') {
                    $plan_id = $instalments_data['plan_id'];
                    break;
                } else {
                    $plan_id = '';
                }
            }
        }


        if(!empty($plan_id)) {
            $payment_plans = get_option('wpshpp_partial_get_plan_lists', array());
            $payment_plans = json_decode($payment_plans, true);
            $plan_data = $payment_plans[$plan_id];
            $plan_data = $plan_data['schedule-data'];
            // var_dump($plan_data);
        }

        $child_ids = (array) $order->get_meta( '_wpshpp_child_order_ids' );
        if ( empty( $child_ids ) ) return;

		// var_dump($order->get_id());

        echo '<div class="wpshpp-payment-schedule">';
            echo '<h3>' . __( 'Payment Schedule', 'wc-partial-payments' ) . '</h3>';
            echo '<table class="woocommerce-table woocommerce-table--payment-schedule shop_table payment_schedule">';
                echo '<thead>';
                    echo '<tr>';
                        echo '<th>' . __( 'Installment', 'wc-partial-payments' ) . '</th>';
                        echo '<th>' . __( 'Amount', 'wc-partial-payments' ) . '</th>';
                        echo '<th>' . __( 'Status', 'wc-partial-payments' ) . '</th>';
                        echo '<th>' . __( 'Actions', 'wc-partial-payments' ) . '</th>';
                        echo '<th>' . __( 'Installment Date', 'wc-partial-payments' ) . '</th>';
                        echo '<th></th>';
                    echo '</tr>';
                echo '</thead>';
                echo '<tbody>';

                foreach ( $child_ids as $index => $child_id ) {
                    $child = wc_get_order( $child_id );
                    if ( ! $child ) continue;

					// if($order->get_id() != $child->get_parent_id()) continue;

                    $product_lists = $this->wpshpp_partial_display_products_lists_by_id( $child );

                    $inst_key = array_search($child_id, $child_ids);
                    $inst_item = isset($plan_data[$inst_key]) ? $plan_data[$inst_key] : '';

                    $order_time = $child->get_date_created()->getTimestamp();
                    $order_created = date( 'Y-m-d', $order_time );
                    $interval_value = isset($inst_item['interval_value']) ? $inst_item['interval_value'] : '';
                    $interval_time = isset($inst_item['interval_time']) ? $inst_item['interval_time'] : '';
                    $scheduled_time = wpshpp_partial_get_installment_date_from_period($order_created, $interval_value, $interval_time);

                    if($scheduled_time === false){
                        $scheduled_time = 'N/A';
                    }
                    

                    $installment_no = $index + 1;
                    $amount = wc_price( $child->get_total() );
                    $status = wc_get_order_status_name( $child->get_status() );
                    $order_number = $child->get_order_number();
                    $order_number = !empty($order_number) ? $child->get_order_number() : $child->get_id();
                    
                    echo '<tr>';
                        echo '<td>' . sprintf( __( 'Installment #%d', 'wc-partial-payments' ), $installment_no ) . $product_lists .'</td>';
                        echo '<td>' . $amount . '</td>';
                        echo '<td><span class="status-' . esc_attr( $child->get_status() ) . '">' . esc_html( $status ) . '</span></td>';
                        
                        if ( $child->needs_payment() ) {
                            echo '<td><a href="' . esc_url( $child->get_checkout_payment_url() ) . '" class="button pay"><span class="wrapper"><span class="label">' . __( 'Pay Early', 'wc-partial-payments' ) . '</span></span></a></td>';
                        } else {
                            echo '<td><span class="paid">' . __( 'Paid', 'wc-partial-payments' ) . '</span></td>';
                        }
                        echo '<td>'.$scheduled_time.'</td>';
                        echo '<td><a href="' . get_edit_post_link( $child_id ) . '">#' . esc_html($order_number) . '</a></td>';
                    echo '</tr>';
                }

                echo '</tbody>';
            echo '</table>';
        echo '</div>';
    }





    /**
     * WP Partial Payments get products list by id
     */
    public function wpshpp_partial_display_products_lists_by_id( $order ){
        $product_lists = '';
        $items = $order->get_items();
        
        $product_lists .= '<table>';
            foreach ($items as $item_id => $item) {
                $product_lists .= '<tr>';
                    $product_name = $item->get_name();
                    $product_price = $item->get_total(); 
                    $product_lists .= '<td>'.esc_html($product_name).' ('.wc_price($product_price).')</td>';
                $product_lists .= '</tr>';
            }
        $product_lists .= '</table>';

        return $product_lists;
    }


    

    /**
     * WP Partial Payments Order Edit page Partial Meta Box
     */
    public function wpshpp_partial_order_metabox(){
        add_meta_box(
            'wpshpp_partial_partial_order_data',            // Unique ID
            __( 'Payment Schedule', 'wc-partial-payments' ), // Title
            array($this, 'wpshpp_partial_display_partial_order_data_callback'), // Callback function
            'woocommerce_page_wc-orders',                   // Post type
            'normal',                         // Context (normal, side, advanced)
            'high'                          // Priority (high, core, default, low)
        );
    }


    
    /**
     * WP Partial Payments Order Edit page display partial order data
     */
    public function wpshpp_partial_display_partial_order_data_callback(){
        $order_id = isset($_GET['id']) ? absint($_GET['id']) : 0;
        $order = wc_get_order( $order_id );
        if ( ! $order || $order->get_meta( '_wpshpp_payment_role' ) !== 'parent' ) {
            return;
        }

        foreach ( $order->get_items() as $item_id => $item ) {
            $product = $item->get_product();
            $instalments_data = $this->get_applicable_deposit_settings($product, $item);
            if($instalments_data['enabled'] == true) {
                if($instalments_data['type'] == 'plan') {
                    $plan_id = $instalments_data['plan_id'];
                    break;
                } else {
                    $plan_id = '';
                }
            }
        }


        if(!empty($plan_id)) {
            $payment_plans = get_option('wpshpp_partial_get_plan_lists', array());
            $payment_plans = json_decode($payment_plans, true);
            $plan_data = $payment_plans[$plan_id];
            $plan_data = $plan_data['schedule-data'];
            // var_dump($plan_data);
        }

		// $child_orders = $this->wpshpp_partial_get_child_orders_by_parent( $order_id );
        $child_ids = (array) $order->get_meta( '_wpshpp_child_order_ids' );
        if ( empty( $child_ids ) ) return;

		// if( !empty($child_orders) ) {
		echo '<div class="wpshpp-payment-schedule-admin-panel">';
			echo '<table class="woocommerce-table woocommerce-table--payment-schedule shop_table payment_schedule">';
				echo '<thead>';
					echo '<tr>';
						echo '<th>' . __( 'Installment', 'wc-partial-payments' ) . '</th>';
						echo '<th>' . __( 'Amount', 'wc-partial-payments' ) . '</th>';
						echo '<th>' . __( 'Status', 'wc-partial-payments' ) . '</th>';
						echo '<th>' . __( 'Actions', 'wc-partial-payments' ) . '</th>';
						echo '<th>' . __( 'Installment Date', 'wc-partial-payments' ) . '</th>';
						echo '<th>Order Number</th>';
					echo '</tr>';
				echo '</thead>';

				echo '<tbody>';
				
					foreach ( $child_ids as $index => $child_id ) {
						$child = wc_get_order( $child_id );
						if ( ! $child ) continue;

						$inst_key = array_search($child_id, $child_ids);
						$inst_item = isset($plan_data[$inst_key]) ? $plan_data[$inst_key] : '';

						$order_time = $child->get_date_created()->getTimestamp();
						$order_created = date( 'Y-m-d', $order_time );
						$interval_value = isset($inst_item['interval_value']) ? $inst_item['interval_value'] : '';
						$interval_time = isset($inst_item['interval_time']) ? $inst_item['interval_time'] : '';
						$scheduled_time = wpshpp_partial_get_installment_date_from_period($order_created, $interval_value, $interval_time);

						if($scheduled_time === false){
							$scheduled_time = 'N/A';
						}
						

						$installment_no = $index + 1;
						$amount = wc_price( $child->get_total() );
						$status = wc_get_order_status_name( $child->get_status() );
						$order_number = $child->get_order_number();
						
						
						echo '<tr>';
							echo '<td>' . sprintf( __( 'Installment #%d', 'wc-partial-payments' ), $installment_no ) .' ('. $child_id .')</td>';
							echo '<td>' . $amount . '</td>';
							echo '<td><span class="status-' . esc_attr( $child->get_status() ) . '">' . esc_html( $status ) . '</span></td>';
							
							if ( $child->needs_payment() ) {
								echo '<td><a href="' . esc_url( $child->get_checkout_payment_url() ) . '" class="button pay"><span class="wrapper"><span class="label">' . __( 'Pay Early', 'wc-partial-payments' ) . '</span></span></a></td>';
							} else {
								echo '<td><span class="paid">' . __( 'Paid', 'wc-partial-payments' ) . '</span></td>';
							}
							echo '<td>'.$scheduled_time.'</td>';
							echo '<td><a href="' . get_edit_post_link( $child_id ) . '">#' . esc_html($order_number) . '</a></td>';
						echo '</tr>';
					}
				
				echo '</tbody>';
			echo '</table>';
		echo '</div>';
		// }
        
    }



	
	/**
	 * WP Partial Payments get partial orders by parent id
	 *
     * @since      1.0.0
	 */
    public function wpshpp_partial_get_child_orders_by_parent( $parent_id ){
		$partials = wc_get_orders( [
			'parent'   => $parent_id,
			'orderby'  => 'ID',
			'order'    => 'ASC',
			'limit'    => -1,
		] );


        return $partials;
    }



    public function wpshpp_enqueue_deposit_payment_scripts() {
        wp_enqueue_script( 'wpshpp-deposit-payment-frontent-ui', WPSHPP_URL . 'assets/js/deposit-payment-frontent-ui.js', array('jquery'), '1.0',  true );

        wp_enqueue_style( 'wpshpp-deposit-payment-frontent-ui', WPSHPP_URL . 'assets/css/deposit-payment-frontent-ui.css', );
    }

}