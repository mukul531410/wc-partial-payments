<?php
/**
 * Fired during plugin deactivation
 *
 * @link       https://wpserviceshub.com/
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    wc-partial-payments
 * @subpackage wc-partial-payments
 * @author     WP Services Hub <wpserviceshub.cse@gmail.com>
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

class wpshpp_partial_deactivate_init {

	public static function wpshpp_partial_deactivate() {
        
	}
}