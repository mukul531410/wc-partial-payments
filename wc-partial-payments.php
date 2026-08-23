<?php
/*
Plugin Name: WP Partial Payments
Plugin URI: https://wpserviceshub.com/wc-partial-payments
Description: Manage and accept partial payments for your products effortlessly, giving your customers flexible payment options.
Version: 1.0.0
Author: WP Services Hub
Author URI: https://wpserviceshub.com/
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: wc-partial-payments
Domain Path: /languages
Requires PHP: 7.0
Requires at least: 6.4
*/


// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}



// Plugin version.
if ( ! defined( 'WPSHPP_VERSION' ) ) {
    define( 'WPSHPP_VERSION', '1.0.0' );
}

// Plugin Folder Path.
if ( ! defined( 'WPSHPP_DIR' ) ) {
    define( 'WPSHPP_DIR', plugin_dir_path( __FILE__ ) );
}

// Plugin Folder URL.
if ( ! defined( 'WPSHPP_DIR_URL' ) ) {
    define( 'WPSHPP_DIR_URL', plugin_dir_url( __DIR__ ) );
}

// Plugin Root File URL.
if ( ! defined( 'WPSHPP_URL' ) ) {
    define( 'WPSHPP_URL', plugins_url( '/', __FILE__ ) );
}

// Plugin Root File Path.
if ( ! defined( 'WPSHPP_PATH' ) ) {
    define( 'WPSHPP_PATH', plugin_basename( __FILE__ ) );
}


/**
 * The code that runs during plugin activation.
 * This action is documented in class-wpshpp-partial-activation.php
 */
if (!function_exists('wpshpp_activation_function')) {
    function wpshpp_activation_function() {
        if (!is_plugin_active('woocommerce/woocommerce.php')) {
            deactivate_plugins(plugin_basename(__FILE__));
        } else {
            require_once WPSHPP_DIR . 'class-wpshpp-partial-activation.php';
            wpshpp_artial_activations_init::wpshpp_artial_activate();
        }
    }
    register_activation_hook( __FILE__, 'wpshpp_activation_function' );
}



/**
 * The code that runs during plugin deactivation.
 * This action is documented in class-wpshpp-partial-deactivator.php
 */
if (!function_exists('wpshpp_deactivator_plugin')) {
    function wpshpp_deactivator_plugin() {
        require_once WPSHPP_DIR. 'class-wpshpp-partial-deactivator.php';
        wpshpp_partial_deactivate_init::wpshpp_partial_deactivate();
    }
    register_deactivation_hook( __FILE__, 'wpshpp_deactivator_plugin' );
}



/**
 * The code that runs during plugin uninstall.
 * This action is documented in uninstall.php
 */
if (!function_exists('wpshpp_partial_uninstall_plugin')) {
    function wpshpp_partial_uninstall_plugin() {
        require_once WPSHPP_DIR. 'uninstall.php';
    }
    register_uninstall_hook( __FILE__, 'wpshpp_partial_uninstall_plugin' );
}




/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-wpshpp-partial-init.php
 */
require_once WPSHPP_DIR . 'includes/class-wpshpp-partial-init.php';






// Looking to send emails in production? Check out our Email API/SMTP product!
// function mailtrap($phpmailer) {
// 	$phpmailer->isSMTP();
// 	$phpmailer->Host = 'sandbox.smtp.mailtrap.io';
// 	$phpmailer->SMTPAuth = true;
// 	$phpmailer->Port = 2525;
// 	$phpmailer->Username = 'd8dd725ecb6f09';
// 	$phpmailer->Password = '****5bd6';
// }
// add_action('phpmailer_init', 'mailtrap');



/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function wpshpp_partial_run() {
    $plugin = new wpshpp_partial_features_init();
    $plugin->run();
}
wpshpp_partial_run();
