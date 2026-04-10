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



class WC_admin_new_order_Email extends WC_Email {

    public function __construct() {
        $this->id          = 'wc_admin_new_order_email';
        $this->title       = 'Admin New Order';
        $this->description = 'This email is sent when an order complete.';
        
        // Template base path - ADD THIS LINE
        $this->template_base = KCGPARTIAL_DIR . 'includes/emails/templates/';

        // Template files
        $this->template_html  = 'new-order-email.php';
        $this->template_plain = 'plain/new-order-email.php';
        
        // Default subject & heading
        $this->subject = 'New Order';
        $this->heading = 'New Order';
        


        // Call parent constructor BEFORE adding action
        parent::__construct();


        // Load recipient from settings (supports multiple emails)
        $this->recipient = $this->get_option(
            'recipient',
            get_option( 'admin_email' )
        );


        // Add trigger action
        // add_action( 'wc_new_order_email_notification', [ $this, 'trigger' ], 10, 1 );

    }


    public function init_form_fields() {

        $this->form_fields = array(
            'enabled' => array(
                'title'   => __( 'Enable/Disable', 'woocommerce' ),
                'type'    => 'checkbox',
                'label'   => __( 'Enable this email notification', 'woocommerce' ),
                'default' => 'yes',
            ),

            'recipient' => array(
                'title'       => __( 'Recipient(s)', 'woocommerce' ),
                'type'        => 'text',
                'description' => __( 'Comma separated list of email addresses.', 'woocommerce' ),
                'placeholder' => get_option( 'admin_email' ),
                'default'     => get_option( 'admin_email' ),
            ),

            'subject' => array(
                'title'       => __( 'Subject', 'woocommerce' ),
                'type'        => 'text',
                'description' => __( 'Email subject.', 'woocommerce' ),
                'default'     => $this->subject,
            ),

            'heading' => array(
                'title'       => __( 'Email heading', 'woocommerce' ),
                'type'        => 'text',
                'description' => __( 'Email heading.', 'woocommerce' ),
                'default'     => $this->heading,
            ),

            'email_type' => array(
                'title'       => __( 'Email type', 'woocommerce' ),
                'type'        => 'select',
                'description' => __( 'Choose email format.', 'woocommerce' ),
                'default'     => 'html',
                'class'       => 'email_type wc-enhanced-select',
                'options'     => $this->get_email_type_options(),
            ),
        );
    }



    // Trigger email
    public function trigger( $order_id ) {   
        $this->object = wc_get_order($order_id);
        
        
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