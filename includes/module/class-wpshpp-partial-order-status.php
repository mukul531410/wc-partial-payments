<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class WPSHPP_Order_Statuses {

    public function register() {
        add_action( 'init', array( $this, 'register_status' ) );
        add_filter( 'wc_order_statuses', array( $this, 'add_to_wc_statuses' ) );
    }

    public function register_status() {
        register_post_status( 'wc-partially-paid', array(
            'label'                     => _x( 'Partially Paid', 'Order status', 'wc-partial-payments' ),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop(
                'Partially Paid (%s)',
                'Partially Paid (%s)',
                'wc-partial-payments'
            ),
        ) );
    }

    public function add_to_wc_statuses( $statuses ) {
        $statuses['wc-partially-paid'] = _x( 'Partially Paid', 'Order status', 'wc-partial-payments' );
        return $statuses;
    }
}
