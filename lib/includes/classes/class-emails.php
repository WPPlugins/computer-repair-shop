<?php
/**
 * The file contains the functions related to Shortcode Pages
 *
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7947
 */

defined( 'ABSPATH' ) || exit;

class WCRB_EMAILS {
    public $HEADERS = array('Content-Type: text/html; charset=UTF-8');


	function send_user_logins_after_register( $user_id, $password ) {
		if ( empty( $user_id ) ) {
			return;
		}
		if ( empty( $password ) ) {
			$passMessage = esc_html__( 'Please reset your password if you do not have your password.', 'computer-repair-shop' ) . "/r/n/r/n";	
		} else {
			$passMessage = sprintf( esc_html__( 'Password: %s', 'computer-repair-shop' ), $password );
		}
		
		$user = get_user_by( 'id', $user_id );

		$user_login = stripslashes( $user->user_login );
		$user_email = stripslashes( $user->user_email );
		if ( empty( $user_email ) ) {
			return;
		}

		$blogname	= get_option( 'blogname' );

		$loginURL = ( ! empty( get_option( 'wc_rb_my_account_page_id' ) ) ) ? get_the_permalink( get_option( 'wc_rb_my_account_page_id' ) ) : wp_login_url();

		$message  = '<p>' . esc_html__( 'Hi there,', 'computer-repair-shop' ) . '<br><br>';
		$message .= sprintf( __( "Welcome to %s! Here's how to log in:", 'computer-repair-shop' ), esc_html( $blogname ) ) . "<br><br>";
		$message .= esc_url( $loginURL ) . "<br><br>";
		$message .= sprintf( esc_html__( 'Username: %s', 'computer-repair-shop' ), $user_login ) . "<br>";
		$message .= sprintf( esc_html__( 'Email: %s', 'computer-repair-shop' ), $user_email ) . "<br>";
		$message .= $passMessage . '<br><br>';
		$message .= sprintf( esc_html__( 'If you have any problems, please contact us at %s.', 'computer-repair-shop' ), get_option('admin_email') ) . "<br><br>";
		$message .= esc_html__( 'Thank You!', 'computer-repair-shop' ) . '<br>';

		$subject = sprintf( esc_html__( '[%s] Your credentials.', 'computer-repair-shop' ), $blogname );

		$body_output = wc_rs_get_email_head();
		$body_output .= $message;
		$body_output .= wc_rs_get_email_footer();

		wp_mail( $user_email, $subject, $body_output, $this->HEADERS );
	}
}