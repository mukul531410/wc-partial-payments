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




class kcgpartial_customer_dashboard_modify {
	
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
	 * KCG Partial Payment enqueue front-end css and script
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_frontend_enqueue_styles(){
		if(is_account_page()) {
			wp_enqueue_style( 'partial-dashboard', KCGPARTIAL_URL . 'assets/css/partial-dashboard.css', array(), $this->plugin_version, 'all' );	
		}
	}

	


	/**
	 * KCG Partial Payment load woocommerce template
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_load_woocommerce_template( $template, $template_name, $template_path ){
		// $template_path = KCGPARTIAL_DIR . 'template/';

		
		// if ( file_exists( $template_path . $template_name ) ) {
		// 	$template = $template_path . $template_name;
		// }

		$plugin_template = KCGPARTIAL_DIR . 'templates/' . $template_name;
	    $theme_template  = locate_template( [
	        $template_path . $template_name,
	        $template_name
	    ] );

	    if ( ! empty( $theme_template ) ) {
	        return $template; // theme wins
	    }

	    if ( file_exists( $plugin_template ) ) {
	        return $plugin_template;
	    }

		return $template;
	}


	

	/**
	 * KCG Partial Payment customize customer dashaboard totals.
	 *
     * @since      1.0.0
	 */
    public function kcgpartial_customize_order_item_totals( $total_rows, $order, $tax_display ){
		// $logger = wc_get_logger();
		// $context = array('source' => 'kcg-customize-order-item-totals');
	    $parent_order_id = $order->get_parent_id();

	    if($parent_order_id) {
        	$child_order = $this->kcgpartial_get_partial_orders_by_parent( $parent_order_id );
    		$order = wc_get_order( $parent_order_id );
	    } else {
        	$child_order = $this->kcgpartial_get_partial_orders_by_parent( $order->get_id() );
	    }

		$deposit_amount = 0;

		
		if(!empty($child_order)) {
        	$order_total = (float) $order->get_meta( '_kcg_parent_total' );

			foreach($child_order as $child) {
				if($child->is_paid()) {
					$deposit_amount = number_format( ((float)wc_format_decimal($deposit_amount) + (float)wc_format_decimal($child->get_total())), 2);
				}
			}


			$total_rows['order_total'] = array(
				'type'	=> 'total',
				'label'	=> 'Total',
				'value'	=> wc_price(wc_format_decimal( $order_total ))
			);


			$total_rows['partial-info'] = array(
				'type'	=> 'deposit',
				'label'	=> 'Total Deposit',
				'value'	=> wc_price(wc_format_decimal( $deposit_amount ))
			);


			if((float)wc_format_decimal($order_total) > (float)wc_format_decimal( $deposit_amount )) {
				$pending_amount = number_format( ((float)wc_format_decimal($order_total) - (float)wc_format_decimal( $deposit_amount )), 2);

				$total_rows['pending-info'] = array(
					'type'	=> 'pending-payment',
					'label'	=> 'Pending Total',
					'value'	=> wc_price(wc_format_decimal( $pending_amount ))
				);

				if( (float)wc_format_decimal( $order_total ) != (float)wc_format_decimal( $deposit_amount ) ) {
					$final_deposit = $child_order[0];
					$instalment_number = count($child_order);
					$instalment_text = kcgpartial_number_to_ordinal($instalment_number);

					$total_rows['last-payment-info'] = array(
						'type'	=> 'last-payment',
						'label'	=> $instalment_text.' Deposit',
						'value'	=> wc_price(wc_format_decimal($final_deposit->get_total()))
					);
				}
			}


			if( (float)wc_format_decimal( $order_total ) == (float)wc_format_decimal( $deposit_amount ) ) {
				$total_rows['order_total']['label'] = $total_rows['order_total']['label'].' <small>(Fully Paid)</small>';
				$final_deposit = $child_order[0];


				$total_rows['final-info'] = array(
					'type'	=> 'final-payment',
					'label'	=> 'Final Payment',
					'value'	=> wc_price(wc_format_decimal($final_deposit->get_total()))
				);
			}
		}



        // Customize total label
        if(!empty($total_rows)) {
            foreach( $total_rows as $key => $value ) {
                $total_rows[$key]['label'] = str_replace(':', '', $total_rows[$key]['label']);
            }
        }

        return $total_rows;
    }





	/**
	 * KCG Partial Payment get partial orders by parent id
	 *
     * @since      1.0.0
	 */
    public function kcgpartial_get_partial_orders_by_parent( $parent_id ){
		$partials = wc_get_orders( [
			'parent'   => $parent_id,
			'status'   => array('completed', 'processing'),
			'orderby'  => 'ID',
			'order'    => 'DESC',
			'limit'    => -1,
		] );


        return $partials;
    }



	

	/**
	 * KCG Partial Payment filter customer orders on customer dashboard
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_filter_customer_orders( $args ) {
		// Only parent orders (exclude child orders)
		$args['parent'] = 0;
		
		return $args;
	}


	

	/**
	 * KCG Partial Payment filter customer orders actions on customer dashboard
	 *
     * @since      1.0.0
	 */
	public function kcgpartial_filter_customer_orders_actions( $actions, $order ){
        $child_order = $this->kcgpartial_get_partial_pending_orders_by_parent( $order->get_id() );

		if(!empty($child_order)) {
			foreach($child_order as $child) {
				if ( $child->needs_payment() ) {
					$actions['instalment_payment'] = [
						'url'  => esc_url( $child->get_checkout_payment_url() ),
						'name' => __( 'Pay Now', 'kcg-partial-payment' ),
					];

					break;
				}
			}
		}

		return $actions;
	}





	/**
	 * KCG Partial Payment get partial pending orders by parent id
	 *
     * @since      1.0.0
	 */
    public function kcgpartial_get_partial_pending_orders_by_parent( $parent_id ){
		$partials = wc_get_orders( [
			'parent'   => $parent_id,
			// 'status'   => array('wc-pending', 'pending'),
			'orderby'  => 'ID',
			'order'    => 'ASC',
		] );


        return $partials;
    }

}