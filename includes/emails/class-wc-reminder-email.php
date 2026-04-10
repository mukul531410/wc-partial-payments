<?php
/**
 * Fired during plugin core functions
 *
 * @link       https://kingscrestglobal.com/
 * @since      1.0.0
 * @package    kcg-partial-payment
 * @subpackage kcg-partial-payment/includes/emails
 */
/**
 * Fired during plugin run.
 *
 * This class defines all code necessary to run during the plugin's features.
 *
 * @since      1.0.0
 * @package    kcg-partial-payment
 * @subpackage kcg-partial-payment/includes/emails
 * @author     Kings Crest Global <info@kingscrestglobal.com>
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class WC_Reminder_Email extends WC_Email {
    
    public function __construct() {

        // Email ID (unique)
        $this->id = 'wc_reminder_email';
        
        // Title shown in WooCommerce > Settings > Emails
        $this->title = 'Woocommerce Reminder Email';
        
        // Description shown under email settings
        $this->description = 'This email is sent when Reminder a order for partial payment.';
        
        // Template base path - ADD THIS LINE
        $this->template_base = KCGPARTIAL_DIR . 'includes/emails/templates/';
        
        // Email template path
        $this->template_html  = 'wc-reminder-email.php';
        $this->template_plain = 'plain/wc-reminder-email.php';
        
        // Default subject & heading
        $this->subject = 'Woocommerce Reminder Payment';
        $this->heading = 'Woocommerce Reminder Payment';
        
        // Send to customer
        $this->customer_email = true;
        
        // Call parent constructor BEFORE adding action
        parent::__construct();
        
        // Triggers
        // add_action('kcgpartial_send_reminder_email_notification', [$this, 'trigger'], 10, 2);
    }
    
    // Trigger email
    public function trigger($order_id, $user_email) {   
        $this->object = wc_get_order($order_id);
        
        $this->recipient = $user_email;
        
        
        if (!$this->is_enabled()) {
            return;
        }
        
        if (!$this->get_recipient()) {
            return;
        }
        
        $result = $this->send(
            $this->get_recipient(),
            $this->get_subject(),
            $this->get_content(),
            $this->get_headers(),
            $this->get_attachments()
        );
    }
    
    // HTML content
    public function get_content_html() {
        return wc_get_template_html(
            $this->template_html,
            [
                'order'         => $this->object,
                'email_heading' => $this->get_heading(),
                'sent_to_admin' => false,
                'plain_text'    => false,
                'email'         => $this
            ],
            '',
            $this->template_base
        );
    }
    
    // Plain content
    public function get_content_plain() {
        return wc_get_template_html(
            $this->template_plain,
            [
                'order'         => $this->object,
                'email_heading' => $this->get_heading(),
                'sent_to_admin' => false,
                'plain_text'    => true,
                'email'         => $this
            ],
            '',
            $this->template_base
        );
    }
}