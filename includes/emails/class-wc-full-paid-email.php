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


if ( ! defined( 'ABSPATH' ) ) {
    exit;
}



class WC_Full_Payment_Email extends WC_Email {


    public function __construct() {
        $this->id          = 'wc_full_payment_email';
        $this->title       = 'Full Payment Received';
        $this->description = 'This email is sent when an order is fully paid.';
        
        // Template base path - ADD THIS LINE
        $this->template_base = KCGPARTIAL_DIR . 'includes/emails/templates/';

        // Template files
        $this->template_html  = 'full-payment-email.php';
        $this->template_plain = 'plain/full-payment-email.php';
        
        // Default subject & heading
        $this->subject = 'Full Payment Received';
        $this->heading = 'Full Payment Received';
        
        // Send to customer
        $this->customer_email = true;


        // Call parent constructor BEFORE adding action
        parent::__construct();


        // Add trigger action
        // add_action( 'wc_full_payment_email_notification', [ $this, 'trigger' ], 10, 1 );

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