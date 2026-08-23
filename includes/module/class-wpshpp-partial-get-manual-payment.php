<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPSHPP_Get_Manual_Payment {

    /**
     * Add admin order action
     */
    public function wpshpp_add_manual_charge_action( $actions ) {
        $actions['wpshpp_charge_next_installment'] = __( 'Charge Manually (Stripe)', 'wc-partial-payments' );
        return $actions;
    }

    /**
     * Handle admin action
     */
    public function wpshpp_handle_manual_charge( $parent_order ) {

        if ( $parent_order->get_meta( '_wpshpp_payment_role' ) !== 'parent' ) {
            $parent_order->add_order_note( 'Not a parent order.' );
            return;
        }

        // Use the Stripe handler
        $stripe = new WPSHPP_partial_stripe();
        $stripe->charge_next_child_order( $parent_order );
    }
}

/**
 * Stripe handler for child orders
 */
class WPSHPP_partial_stripe {

    public function charge_next_child_order( WC_Order $parent_order ) {

        $child_ids = (array) $parent_order->get_meta( '_wpshpp_child_order_ids' );

        if ( empty( $child_ids ) ) {
            $parent_order->add_order_note( 'No child orders found.' );
            return;
        }

        $child_order = null;

        foreach ( $child_ids as $child_id ) {
            $order = wc_get_order( $child_id );

            if ( $order && $order->has_status( [ 'pending', 'wc-installment-pending' ] ) ) {
                $child_order = $order;
                break;
            }
        }

        if ( ! $child_order ) {
            $parent_order->add_order_note( 'No unpaid installment found.' );
            return;
        }

        $this->charge_child_order( $parent_order, $child_order );
    }

    protected function charge_child_order( WC_Order $parent, WC_Order $child ) {

        if ( ! class_exists( 'WC_Stripe_API' ) ) {
            $parent->add_order_note( 'Stripe plugin not active.' );
            return;
        }

        $amount   = $child->get_total();
        $currency = strtolower( $child->get_currency() );

        $child_ids = (array) $parent->get_meta('_wpshpp_child_order_ids');
        $customer_id = null;

        foreach ( $child_ids as $child_id ) {
            $first_child = wc_get_order($child_id);
            if ( $first_child && $first_child->get_meta('_stripe_customer_id') ) {
                $customer_id = $first_child->get_meta('_stripe_customer_id');
                break;
            }
        }

        if ( ! $customer_id ) {
            $parent->add_order_note('Stripe customer not found on any child order.');
            return;
        }

        $parent_order = $parent->get_order_number();
        $installment_index = (int) $child->get_meta('_wpshpp_installment_index', true);
        $description = get_bloginfo('name') . ' - Order ' . $parent_order;
        if ($installment_index > 0) {
            $description .= '-' . $installment_index . ' (Manual)';
        }

        try {
            // 1. First verify the customer exists
            $customer = WC_Stripe_API::request([], "customers/$customer_id", 'GET');
            
            if (isset($customer->error)) {
                $parent->add_order_note("Customer retrieval failed: " . $customer->error->message);
                return;
            }

            // 2. Check for default payment method
            if (empty($customer->invoice_settings->default_payment_method)) {
                $parent->add_order_note("Customer has no default payment method.");
                return;
            }

            $payment_method = $customer->invoice_settings->default_payment_method;

            $intent = WC_Stripe_API::request( [
                'amount'        => wc_add_number_precision( $amount, $currency ),
                'currency'      => $currency,
                'customer'      => $customer_id,
                'payment_method' => $payment_method,
                'confirm'       => 'true',
                'off_session'   => 'true',
                'description'   => $description,
                'metadata'      => [
                    'parent_order_id' => $parent->get_id(),
                    'child_order_id'  => $child->get_id(),
                ],
            ], 'payment_intents' );

            if ( ! empty( $intent->error ) ) {
                throw new Exception( $intent->error->message );
            }

            if ( $intent->status === 'succeeded' ) {
                // Mark child as paid
                $child->payment_complete( $intent->id );
                $child->add_order_note( 'Installment manually charged successfully.' );

                // Log on parent order
                $parent->add_order_note(
                    sprintf(
                        'Installment #%d charged (%s) manually.',
                        $child->get_meta( '_wpshpp_installment_index' ),
                        wc_price( $amount )
                    )
                );

                // ===== Check if all child orders are completed =====
                $child_ids = (array) $parent->get_meta( '_wpshpp_child_order_ids' );
                $all_completed = true;

                foreach ( $child_ids as $child_id ) {
                    $child_order = wc_get_order( $child_id );
                    if ( $child_order && $child_order->has_status( [ 'pending', 'wc-installment-pending' ] ) ) {
                        $all_completed = false;
                        break;
                    }
                }

                // If all child orders are completed, mark parent as completed
                if ( $all_completed ) {
                    $parent->set_status( 'completed' );
                }
            }

        } catch ( Exception $e ) {
            $child->add_order_note( 'Stripe error: ' . $e->getMessage() );
            $parent->add_order_note( 'Stripe error: ' . $e->getMessage() );
        }
    }
}
