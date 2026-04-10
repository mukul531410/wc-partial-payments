<?php
/*
Plugin Name: KCG Partial Payment
Plugin URI: https://kingscrestglobal.com/kcg-partial-payment
Description: Manage and accept partial payments for your products effortlessly, giving your customers flexible payment options.
Version: 1.0.0
Author: Kings Crest Global
Author URI:  https://kingscrestglobal.com
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: kcg-partial-payment
Domain Path: /languages
Requires PHP: 7.0
Requires at least: 6.4
*/


// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}



// Plugin version.
if ( ! defined( 'KCGPARTIAL_VERSION' ) ) {
    define( 'KCGPARTIAL_VERSION', '1.0.0' );
}

// Plugin Folder Path.
if ( ! defined( 'KCGPARTIAL_DIR' ) ) {
    define( 'KCGPARTIAL_DIR', plugin_dir_path( __FILE__ ) );
}

// Plugin Folder URL.
if ( ! defined( 'KCGPARTIAL_DIR_URL' ) ) {
    define( 'KCGPARTIAL_DIR_URL', plugin_dir_url( __DIR__ ) );
}

// Plugin Root File URL.
if ( ! defined( 'KCGPARTIAL_URL' ) ) {
    define( 'KCGPARTIAL_URL', plugins_url( '/', __FILE__ ) );
}

// Plugin Root File Path.
if ( ! defined( 'KCGPARTIAL_PATH' ) ) {
    define( 'KCGPARTIAL_PATH', plugin_basename( __FILE__ ) );
}


/**
 * The code that runs during plugin activation.
 * This action is documented in class-kcgpartial-activation.php
 */
if (!function_exists('kcgpartial_activation_function')) {
    function kcgpartial_activation_function() {
        if (!is_plugin_active('woocommerce/woocommerce.php')) {
            deactivate_plugins(plugin_basename(__FILE__));
        } else {
            require_once KCGPARTIAL_DIR . 'class-kcgpartial-activation.php';
            kcgpartial_activations_init::kcgpartial_activate();
        }
    }
    register_activation_hook( __FILE__, 'kcgpartial_activation_function' );
}



/**
 * The code that runs during plugin deactivation.
 * This action is documented in class-kcgpartial-deactivator.php
 */
if (!function_exists('kcgpartial_deactivator_plugin')) {
    function kcgpartial_deactivator_plugin() {
        require_once KCGPARTIAL_DIR. 'class-kcgpartial-deactivator.php';
        kcgpartial_deactivate_init::kcgpartial_deactivate();
    }
    register_deactivation_hook( __FILE__, 'kcgpartial_deactivator_plugin' );
}



/**
 * The code that runs during plugin uninstall.
 * This action is documented in uninstall.php
 */
if (!function_exists('kcgpartial_uninstall_plugin')) {
    function kcgpartial_uninstall_plugin() {
        require_once KCGPARTIAL_DIR. 'uninstall.php';
    }
    register_uninstall_hook( __FILE__, 'kcgpartial_uninstall_plugin' );
}




/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-kcgpartial-init.php
 */
require_once KCGPARTIAL_DIR . 'includes/class-kcgpartial-init.php';






// Looking to send emails in production? Check out our Email API/SMTP product!
function mailtrap($phpmailer) {
	$phpmailer->isSMTP();
	$phpmailer->Host = 'sandbox.smtp.mailtrap.io';
	$phpmailer->SMTPAuth = true;
	$phpmailer->Port = 2525;
	$phpmailer->Username = 'd8dd725ecb6f09';
	$phpmailer->Password = '****5bd6';
}
add_action('phpmailer_init', 'mailtrap');



/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function kcgpartial_run() {
    $plugin = new kcgpartial_features_init();
    $plugin->run();
}
kcgpartial_run();
