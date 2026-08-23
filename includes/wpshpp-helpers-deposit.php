<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://wpserviceshub.com/
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments/includes
 */


/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments/includes
 * @author     WP Services Hub <wpserviceshub.cse@gmail.com>
 */


// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}



/**
 * WP Partial Payments get partial orders by parent id
 *
 * @since      1.0.0
 */
if (!function_exists('wpshpp_partial_get_partial_orders_by_parent')) {
	function wpshpp_partial_get_partial_orders_by_parent( $parent_id ) {
		$partials = array();

		// Query for child orders
		$child_order_ids = get_posts( array(
			'post_parent' => $parent_id,
			'post_type'   => 'shop_order',
			'post_status' => 'any', // Adjust status as needed (e.g., 'wc-completed')
			'fields'      => 'ids', // Return only order IDs
		) );


		// Process the child order IDs
		if ( ! empty( $child_order_ids ) ) {
			foreach ( $child_order_ids as $order_id ) {
				$partials[] = $order_id;
			}
		}

		return $partials;
	}
}




/**
 * WP Partial Payments get partial get last partial completed order
 *
 * @since      1.0.0
 */
if (!function_exists('wpshpp_partial_get_last_completed_child_order')) {
	function wpshpp_partial_get_last_completed_child_order( $parent_order_id ) {
		$orders = wc_get_orders( [
			'parent'   => $parent_order_id,
			'status'   => array('completed', 'processing'),
			'order'    => 'DESC',
			'limit'    => 1,
		] );

		return $orders ? $orders[0] : false;
	}
}





/**
 * WP Partial Payments get partial get last partial completed order
 *
 * @since      1.0.0
 */
if (!function_exists('wpshpp_partial_get_total_completed_child_order')) {
	function wpshpp_partial_get_total_completed_child_order( $parent_order_id ) {
		$orders = wc_get_orders( [
			'parent'   => $parent_order_id,
			'status'   => array('completed', 'processing'),
			'order'    => 'DESC',
		] );

		$total = count($orders);

		return $orders ? esc_html($total) : false;
	}
}




/**
 * WP Partial Payments function for number to ordinal
 */
if (!function_exists('wpshpp_partial_number_to_ordinal')) {
	function wpshpp_partial_number_to_ordinal($number)
	{
		$number = (int) $number;

		if ($number <= 0) {
			return 'Zero';
		}

		// Direct lookup for numbers 1-20
		$ordinals = [
			1 => 'First',
			2 => 'Second',
			3 => 'Third',
			4 => 'Fourth',
			5 => 'Fifth',
			6 => 'Sixth',
			7 => 'Seventh',
			8 => 'Eighth',
			9 => 'Ninth',
			10 => 'Tenth',
			11 => 'Eleventh',
			12 => 'Twelfth',
			13 => 'Thirteenth',
			14 => 'Fourteenth',
			15 => 'Fifteenth',
			16 => 'Sixteenth',
			17 => 'Seventeenth',
			18 => 'Eighteenth',
			19 => 'Nineteenth',
			20 => 'Twentieth'
		];


		// For numbers 1-20, return directly
		if ($number <= 20) {
			return $ordinals[$number];
		}


		// For larger numbers, use suffix approach
		$tens = [
			30 => 'Thirtieth',
			40 => 'Fortieth',
			50 => 'Fiftieth',
			60 => 'Sixtieth',
			70 => 'Seventieth',
			80 => 'Eightieth',
			90 => 'Ninetieth'
		];


		if ($number % 10 == 0 && $number <= 90) {
			return $tens[$number];
		}



		// For compound numbers (21-99)
		if ($number < 100) {
			$ten_part = floor($number / 10) * 10;
			$unit_part = $number % 10;

			$ten_names = [
				20 => 'Twenty',
				30 => 'Thirty',
				40 => 'Forty',
				50 => 'Fifty',
				60 => 'Sixty',
				70 => 'Seventy',
				80 => 'Eighty',
				90 => 'Ninety'
			];

			return $ten_names[$ten_part] . '-' . strtolower($ordinals[$unit_part]);
		}


		// For 100 and above, use number + suffix
		return wpshpp_partial_number_to_cardinal_word($number) . 'th';
	}
}





if (!function_exists('wpshpp_partial_number_to_cardinal_word')) {
	function wpshpp_partial_number_to_cardinal_word($number)
	{
		$number = (int) $number;

		if ($number <= 0) {
			return 'Zero';
		}


		// Basic cardinal numbers
		$cardinals = [
			1 => 'One',
			2 => 'Two',
			3 => 'Three',
			4 => 'Four',
			5 => 'Five',
			6 => 'Six',
			7 => 'Seven',
			8 => 'Eight',
			9 => 'Nine',
			10 => 'Ten',
			11 => 'Eleven',
			12 => 'Twelve',
			13 => 'Thirteen',
			14 => 'Fourteen',
			15 => 'Fifteen',
			16 => 'Sixteen',
			17 => 'Seventeen',
			18 => 'Eighteen',
			19 => 'Nineteen',
			20 => 'Twenty'
		];


		if ($number <= 20) {
			return $cardinals[$number];
		}


		$tens = [
			30 => 'Thirty',
			40 => 'Forty',
			50 => 'Fifty',
			60 => 'Sixty',
			70 => 'Seventy',
			80 => 'Eighty',
			90 => 'Ninety'
		];


		if ($number < 100) {
			$ten_part = floor($number / 10) * 10;
			$unit_part = $number % 10;

			if ($unit_part == 0) {
				return $tens[$ten_part];
			} else {
				return $tens[$ten_part] . '-' . $cardinals[$unit_part];
			}
		}


		if ($number == 100) {
			return 'One Hundred';
		}


		// Simple fallback for larger numbers
		return (string) $number;
	}
}






/**
 * WP Partial Payments calculate time from period
 *
 * @since      1.0.0
 */
function wpshpp_partial_get_installment_date_from_period($start_date, $duration, $period = 'day', $format = 'Y-m-d') {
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