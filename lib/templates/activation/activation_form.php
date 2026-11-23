<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
if(!function_exists("wc_rs_activation_form")):
	function wc_rs_activation_form() {
		$userEmail 		= get_option("wc_cr_purchase_email");
		$purchaseCode 	= get_option("wc_cr_purchase_code");

		$output = '<div class="purchase_verification_alert"></div>';

		$output .= '<form method="post" id="purchaseVerifiction">
					<div class="purchase_form_wrap" id="purchase_box_update">';
		$output .= '<div class="grid-x grid-margin-x">';

		$output .= wc_rs_purchase_details();

		$output .= '<div class="cell medium-offset-3 medium-6">';
		$output .= '<label for="userEmail">'.esc_html__( "Email Address", "computer-repair-shop" );
		$output .= '<input name="userEmail" type="text" 
		class="form-control login-field" value="'. esc_html( $userEmail ) .'" 
		required="" id="userEmail">';
		$output .= '</label>';
		$output .= '</div><!-- Column End /-->';

		$output .= '<div class="cell medium-offset-3 medium-6">';
		$output .= '<label for="purchaseCode">'.esc_html__("Purchase Code", "computer-repair-shop");
		$output .= '<input name="purchaseCode" type="password" 
		class="form-control login-field" value="'. esc_html( $purchaseCode ) .'" 
		required="" id="purchaseCode">';
		$output .= '</label>';
		$output .= '</div><!-- Column End /-->';

		$output .= '<div class="cell medium-offset-3 medium-6">';
		$output .= '<input type="submit" class="button button-primary" value="'.esc_html__("Verify Purchase", "computer-repair-shop").'" />';
		$output .= '</div><!-- Column End /-->';

		$output .= wc_cr_new_purchase_link("license");

		$output .= '</div><!-- Row end /-->';
		$output .= '</div><!-- purchase form end /-->';
		$output .= wp_nonce_field( 'wcrb_nonce_activation', 'wcrb_nonce_activation_field', true, false );
		$output .= "</form>";

		//$response = get_option( 'wcrb_activation_response' );
		//$output .= '<pre>' . print_r( $response, true ) . '</pre>';

		return $output;
	}
endif;

/**
 * Verify purchase 
 * and save
 */
if ( ! function_exists( 'wcrb_license_normalize_site_url' ) ) {
	/**
	 * Normalize a site URL for license domain comparison.
	 * Keeps host + optional sub-directory path (+ non-standard port), strips www.
	 */
	function wcrb_license_normalize_site_url( $url ) {
		$url = trim( (string) $url );
		if ( empty( $url ) ) {
			return '';
		}
		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $url ) ) {
			$url = 'http://' . $url;
		}
		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) ) {
			return '';
		}
		$host = strtolower( $parts['host'] );
		$host = preg_replace( '/^www\./', '', $host );
		$path = ( isset( $parts['path'] ) ) ? rtrim( $parts['path'], '/' ) : '';
		$port = ( isset( $parts['port'] ) && ! in_array( (int) $parts['port'], array( 80, 443 ), true ) ) ? ':' . (int) $parts['port'] : '';
		return $host . $port . $path;
	}
}

if ( ! function_exists( 'wcrb_license_site_url' ) ) {
	/**
	 * Language-independent URL of this licensed installation.
	 *
	 * home_url() / get_home_url() are filtered by multilingual plugins (WPML,
	 * Polylang, TranslatePress, ...) so their value changes with the language being
	 * viewed (/de/, /en/, /fr/ ...). A license identifies an *installation*, not the
	 * language a visitor happens to read it in, so the license code must never use
	 * those filtered URLs:
	 *
	 *  - sending /de/ to the license server made it answer "domain_mismatch";
	 *  - comparing /de/ with the stored domain invalidated the license locally.
	 *
	 * This reads the raw options instead, which no multilingual plugin rewrites:
	 *  - single site / subdirectory install -> "https://example.com/shop"
	 *  - multisite subsite                  -> "https://example.com/shop-a"
	 *  - multisite main site                -> "https://example.com"
	 *
	 * Because the subdirectory path comes from the stored option, "one license, one
	 * location" keeps working: each subfolder install and each multisite subsite
	 * still resolves to its own distinct URL and therefore still needs its own key.
	 *
	 * @return string Canonical site URL without a trailing slash.
	 */
	function wcrb_license_site_url() {
		// Unfiltered, per-site options (on multisite these are the subsite's own).
		$home    = get_option( 'home' );
		$siteurl = get_option( 'siteurl' );

		// Standard installs: home_url() is siteurl + the home path.
		$url = ( ! empty( $home ) ) ? $home : $siteurl;

		// Non-standard layout (WordPress in a subdirectory but served from the root,
		// i.e. home points inside wp-content): the siteurl is the real install root.
		if ( ! empty( $siteurl ) && ! empty( $home ) && false !== strpos( (string) $home, '/wp-content' ) ) {
			$url = $siteurl;
		}

		if ( empty( $url ) ) {
			// Last resort: behaves exactly like the previous code.
			return untrailingslashit( home_url() );
		}

		$parts = wp_parse_url( $url );

		if ( empty( $parts['host'] ) ) {
			// Option stores only a path: combine it with siteurl's host.
			$base  = wp_parse_url( (string) $siteurl );
			$host  = isset( $base['host'] ) ? $base['host'] : '';
			$path  = ( isset( $parts['path'] ) ) ? $parts['path'] : '';
			$port  = ( isset( $base['port'] ) && ! in_array( (int) $base['port'], array( 80, 443 ), true ) ) ? ':' . (int) $base['port'] : '';
			$maybe = ( isset( $base['scheme'] ) ) ? $base['scheme'] : 'http';

			return untrailingslashit( $maybe . '://' . $host . $port . $path );
		}

		$scheme = ( ! empty( $parts['scheme'] ) ) ? $parts['scheme'] : 'http';

		// Follow the request protocol so an install that has just moved to HTTPS is
		// not compared (or registered) against its old http:// value.
		if ( is_ssl() ) {
			$scheme = 'https';
		}

		$port = ( isset( $parts['port'] ) && ! in_array( (int) $parts['port'], array( 80, 443 ), true ) ) ? ':' . (int) $parts['port'] : '';
		$path = ( isset( $parts['path'] ) ) ? $parts['path'] : '';

		return untrailingslashit( $scheme . '://' . $parts['host'] . $port . $path );
	}
}

if ( ! function_exists( 'wcrb_license_is_dev_host' ) ) {
	/**
	 * Whether the given site url/domain is a local/dev/staging host.
	 */
	function wcrb_license_is_dev_host( $url ) {
		$host = wcrb_license_normalize_site_url( $url );
		$host = preg_replace( '#[:/].*$#', '', $host );
		$host = preg_replace( '/^www\./', '', strtolower( $host ) );
		if ( empty( $host ) ) {
			return false;
		}
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1', '0.0.0.0' ), true ) ) {
			return true;
		}
		// phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Host patterns matched with preg_match() below to detect local/staging sites; no asset is loaded from them.
		$patterns = array(
			'*.local', '*.test', '*.localhost', '*.invalid',
			'*.wpengine.com', '*.wpenginepowered.com', '*.kinsta.cloud',
			'*.pantheonsite.io', '*.myftpupload.com', '*.cloudwaysapps.com',
			'*.flywheelsites.com', '*.loca.lt', '*.trycloudflare.com',
		);
		// phpcs:enable PluginCheck.CodeAnalysis.Offloading.OffloadedContent
		foreach ( $patterns as $pattern ) {
			$regex = '/^' . str_replace( '\*', '[^.]+', preg_quote( $pattern, '/' ) ) . '$/i';
			if ( preg_match( $regex, $host ) ) {
				return true;
			}
		}
		return (bool) preg_match( '/^(staging|dev|test|local)\./i', $host );
	}
}

if(!function_exists("wc_rs_verify_purchase")):
function wc_rs_verify_purchase( $userEmail, $purchaseCode ) {

	$purchase_arr = get_option( 'wc_cr_license_details' );

	// Force an immediate re-check (bypassing the 2-day cache) whenever the locally stored
	// registered domain does not match this site. This covers both a site that moved to a
	// new domain AND a domain that has never been registered on the license server yet
	// (empty registered_domain). Without this an unregistered domain would only be sent
	// again after the full 2-day interval. Forced checks are themselves throttled so a
	// license genuinely locked to another domain cannot hit the server on every load.
	// Language-independent: home_url() follows WPML/Polylang's current language.
	$current_domain  = wcrb_license_normalize_site_url( wcrb_license_site_url() );
	$stored_domain   = ( is_array( $purchase_arr ) && ! empty( $purchase_arr['registered_domain'] ) ) ? $purchase_arr['registered_domain'] : '';
	$stored_domain   = wcrb_license_normalize_site_url( $stored_domain );
	$has_credentials = ! empty( get_option( 'wc_cr_purchase_code' ) ) || ( is_array( $purchase_arr ) && ! empty( $purchase_arr['purchase_code'] ) );

	if ( ! wcrb_license_is_dev_host( $current_domain ) && $has_credentials && $stored_domain !== $current_domain ) {
		$last_force = (int) get_option( '_last_license_force_checked' );
		if ( empty( $last_force ) || ( time() - $last_force ) > 2 * HOUR_IN_SECONDS ) {
			update_option( '_last_license_checked', '' );
			update_option( '_last_license_force_checked', time() );
		}
	}

	$checked_today = 'no';
	$_last_checked = get_option( '_last_license_checked' );
	if ( ! empty( $_last_checked ) ) {
		$_today     = time();
		$datediff   = $_today - $_last_checked;
		$difference = round( $datediff / (60 * 60 * 24) );

		if ( $difference <= 2 ) {
			$checked_today = 'yes';
		}
	}

	if ( $checked_today == 'yes' ) {
		return 'No need to check';
	}

	if ( empty( $userEmail ) ) {
		$userEmail = get_option( "wc_cr_purchase_email" );
	}
	if ( empty( $purchaseCode ) ) {
		$purchaseCode = get_option("wc_cr_purchase_code");
	}
	if ( ! empty( $purchaseCode ) ) {
		$purchase_code = $purchaseCode;
		update_option("wc_cr_purchase_code", $purchase_code);
	}
	if ( ! empty( $userEmail ) ) {
		$user_email = $userEmail;
		update_option("wc_cr_purchase_email", $user_email);
	}
	
	if ( ! empty( $user_email ) && ! empty( $purchase_code ) ) {
		$url = 'https://www.webfulcreations.com/members/licensecheck.php';

		$args = array(
			'method'      => 'POST',
			'timeout'     => 60,
			'redirection' => 5,
			'httpversion' => '1.1',
			'blocking'    => true,
			'headers' 	  => array(),
			'body'        => array(
				'user_email'     	=> $user_email,
				'purchase_code' 	=> $purchase_code,
				'domain'			=> wcrb_license_site_url(),
			),
			'cookies'     => array()
		);

		$response = wp_remote_post( $url, $args );
		update_option( 'wcrb_activation_response', $response );

		// error check
		if ( is_wp_error( $response ) ) {
			$error_message = $response->get_error_message();
			return "Something is wrong with your submission!" . ' ' . esc_html( $error_message );
		} else {
			$body = wp_remote_retrieve_body( $response );
			$response = json_decode( $body );

			$product_id 	= (empty($response->product_id)) ? "" : $response->product_id;
			$support_until 	= (empty($response->support_until)) ? "" : $response->support_until;
			$license_state 	= (empty($response->license_state)) ? "" : $response->license_state; 
			$registered_url = ( isset( $response->registered_url ) ) ? sanitize_text_field( $response->registered_url ) : '';
			$reason         = ( isset( $response->reason ) ) ? sanitize_text_field( $response->reason ) : '';
			$grace          = ( isset( $response->grace ) ) ? (bool) $response->grace : false;

			if($license_state == "valid" && $product_id != "21") {
				$license_state = esc_html__("Invalid Product", "computer-repair-shop");
			}

			// A key that is valid but locked to a different site (including another
			// multisite subsite) must not be stored as valid on this domain.
			if ( ! wcrb_license_is_dev_host( $current_domain ) ) {
				$normalized_registered = wcrb_license_normalize_site_url( $registered_url );
				if ( 'domain_mismatch' === $reason || ( ! empty( $normalized_registered ) && $normalized_registered !== $current_domain ) ) {
					$license_state = 'invalid';
				}
			}

			$args = array(
				"product_id" 		=> $product_id,
				"support_until" 	=> $support_until,
				"license_state" 	=> $license_state,
				"user_email" 		=> $user_email,
				"purchase_code" 	=> $purchase_code,
				"registered_domain" => $registered_url
			);
			update_option("wc_cr_license_details", $args);
			// Remember when we last hit the license server, valid or not, so a blocked
			// domain does not trigger a remote request on every page load.
			update_option( '_last_license_checked', time() );

			// License is locked to another domain.
			if ( 'domain_mismatch' === $reason && ! empty( $registered_url ) ) {
				return sprintf(
					/* translators: 1: registered domain, 2: license release page URL */ esc_html__( 'This license is already registered to %1$s. Please log in at %2$s and release the license, then verify again.', 'computer-repair-shop' ),
					$registered_url,
					'https://www.webfulcreations.com/members/'
				);
			}

			return 'YES';
		}
	}
	//return $output;
}
endif;

/*
	* WC Update Tax or Status 
	* 
	* Helps to update the record
*/
if(!function_exists("wc_check_and_verify_purchase")) {
	function wc_check_and_verify_purchase() {
		global $wpdb;
	
		if ( isset( $_POST['wcrb_nonce_activation_field'] ) && wp_verify_nonce( $_POST['wcrb_nonce_activation_field'], 'wcrb_nonce_activation' ) ) {
			if ( isset( $_POST["purchaseCode"] ) && isset( $_POST["userEmail"] ) ) {
				$userEmail 		= sanitize_email($_POST["userEmail"]);
				$purchaseCode 	= sanitize_text_field($_POST["purchaseCode"]);

				update_option( '_last_license_checked', '' );

				$returned = wc_rs_verify_purchase( $userEmail, $purchaseCode );
				$message = ( $returned == 'YES' ) ? esc_html__("Your purchase details updated.", "computer-repair-shop") : $returned;	
			} else {
				$message = esc_html__("Record updated!", "computer-repair-shop");	
			}
		} else {
			$theHTML = esc_html__( 'Something is wrong with your submission!', 'computer-repair-shop' );
		}

		$values['message'] = $message;
		$values['success'] = "YES";

		wp_send_json($values);
		wp_die();
	}
	add_action( 'wp_ajax_wc_check_and_verify_purchase', 'wc_check_and_verify_purchase');
}

/**
 * Prints purchase details
 * 
 * Support Until, Product ID etc.
 */
if(!function_exists("wc_rs_purchase_details")):
	function wc_rs_purchase_details() {
		//Get purchase data.
		$purchase_arr = get_option("wc_cr_license_details");	

		if(empty($purchase_arr)) {
			return "";
		}

		if(!is_array($purchase_arr)) {
			return "";
		}

		$userEmail 		= (isset($purchase_arr["user_email"]) && !empty($purchase_arr["user_email"])) ? $purchase_arr["user_email"] : "";
		$licenseExpiry 	= (isset($purchase_arr["support_until"]) && !empty($purchase_arr["support_until"])) ? $purchase_arr["support_until"] : "";
		$licenseExpiry 	= (!empty($licenseExpiry)) ? date_i18n(get_option('date_format'), strtotime($licenseExpiry)) : "";
		$licenseState 	= (isset($purchase_arr["license_state"]) && !empty($purchase_arr["license_state"])) ? ucfirst($purchase_arr["license_state"]) : "";
		$registeredDomain = (isset($purchase_arr["registered_domain"]) && !empty($purchase_arr["registered_domain"])) ? $purchase_arr["registered_domain"] : "";

		$output = '<div class="cell medium-offset-3 medium-6"><div class="callout success">';
		$output .= "<table>";
		$output .= "<tr>
						<th>".esc_html__("Licensed to", "computer-repair-shop")."</th>
						<td>".esc_html($userEmail)."</td>
					</tr>";
		$output .= "<tr>
					<th>".esc_html__("License Expiry", "computer-repair-shop")."</th>
					<td>".esc_html($licenseExpiry)."</td>
				</tr>";
		$output .= "<tr>
					<th>".esc_html__("License State", "computer-repair-shop")."</th>
					<td>".esc_html($licenseState)."</td>
				</tr>";
		$output .= "<tr>
					<th>".esc_html__("Registered Domain", "computer-repair-shop")."</th>
					<td>".esc_html($registeredDomain)."</td>
				</tr>";
		$output .= "</table>";

		if ( ! empty( $registeredDomain ) ) {
			$output .= '<p class="description" style="margin:10px 0 0;">' . sprintf(
				/* translators: %s: license release page link */ esc_html__( 'This license is locked to the domain above. To move it to another domain, log in at %s, release the license, then verify again.', 'computer-repair-shop' ),
				'<a href="https://www.webfulcreations.com/members/" target="_blank">webfulcreations.com/members</a>'
			) . '</p>';
		}

		$output .= '</div></div>';

		return $output;
	}
endif;