<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Prevent direct access.
}

function wc_comp_repair_shop_main() {
    if ( ! current_user_can('manage_options') ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'computer-repair-shop' ) );
	}

	$pages_setup_status 	 = get_option( 'wc_rb_setup_pages_once' );
	$wcrb_first_installation = get_option( 'wcrb_first_installation' );
	$wcrb_timelog_job_status = get_option( 'wcrb_timelog_job_status' );

	if ( $wcrb_first_installation != 'YES' ) {
		wc_computer_repair_shop_install();
	}
	if ( $pages_setup_status != 'YES' ) {
		wc_rb_create_default_pages();
	}
	if ( empty( $wcrb_timelog_job_status ) ) {
		$default_statuses = array( 'new', 'inprocess', 'inservice' );
		update_option( 'wcrb_timelog_job_status', serialize( $default_statuses ) );
	}
	//Setup tabs for > Timelog
?>
	<div class="main-container computer-repair">
		<div class="grid-x grid-container grid-margin-x grid-padding-y fluid" style="width:100%;">
			<div class="small-12 cell">
				<div class="form-update-message"></div>
			</div>
			<div class="large-12 medium-12 small-12 cell">
				
				<div class="team-wrap grid-x" data-equalizer data-equalize-on="medium">
					<?php
						if ( isset( $_GET["update_status"] ) && ! empty( $_GET["update_status"] ) ) :
							$class_settings = "";
							$class_activation = '';
							$class_status 	= " is-active";
						else: 
							$class_settings = " is-active";
							$class_status 	= "";
							$class_activation = '';
						endif;

						$class_general_settings = ( isset( $_POST['wc_rep_settings'] ) && $_POST['wc_rep_settings'] == '1' ) ? ' is-active' : '';
						$class_settings 		= ( empty( $class_general_settings ) ) ? $class_settings : '';

						$class_invoices_settings = ( isset( $_POST['wc_rep_labels_submit'] ) && $_POST['wc_rep_labels_submit'] == '1' ) ? ' is-active' : '';
						$class_settings 		= ( empty( $class_invoices_settings ) ) ? $class_settings : '';

						$class_currency_settings = ( isset( $_POST['wc_rep_currency_submit'] ) && $_POST['wc_rep_currency_submit'] == '1' ) ? ' is-active' : '';
						$class_settings 		= ( empty( $class_currency_settings ) ) ? $class_settings : '';

						if ( isset( $_GET['update_payment_status'] ) && ! empty ( $_GET['update_payment_status'] ) ) {
							$class_settings = "";
							$class_status 	= "";
						}
						if ( isset( $_GET['unselect'] ) && ! empty ( $_GET['unselect'] ) ) {
							$class_settings = "";
							$class_status 	= "";
						}
					?>
					<div class="cell medium-2 thebluebg sidebarmenu">
						<div class="the-brand-logo">
							<?php
								$logoURL = ( ! defined( 'REPAIRBUDDY_PRO_URL' ) ) ? esc_url( 'https://repairbuddycrm.com/pricing/' ) : REPAIRBUDDY_PRO_URL;
								$logolink = ( ! defined( 'REPAIRBUDDY_LOGO_URL' ) ) ? esc_url( WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/images/repair-buddy-logo.png' ) : REPAIRBUDDY_LOGO_URL;
							?>
							<a href="<?php echo esc_url( $logoURL ); ?>" target="_blank">
								<img src="<?php echo esc_url( $logolink ); ?>" alt="RepairBuddy CRM Logo" />
							</a>
						</div>
						<ul class="vertical tabs thebluebg" data-tabs="82ulyt-tabs" id="example-tabs">
							<li class="tabs-title<?php echo esc_attr( $class_settings ); ?>" role="presentation">
								<a href="#main_page" role="tab" aria-controls="main_page" aria-selected="false" id="main_page-label">
									<h2><?php echo esc_html__( 'Dashboard', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<li class="tabs-title<?php echo esc_attr( $class_general_settings ); ?>" role="presentation">
								<a href="#panel1" role="tab" aria-controls="panel1" aria-selected="false" id="panel1-label">
									<h2><?php echo esc_html__( 'General Settings', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<li class="tabs-title<?php echo esc_attr( $class_currency_settings ); ?>" role="presentation">
								<a href="#currencyFormatting" role="tab" aria-controls="currencyFormatting" aria-selected="true" id="currencyFormatting-label">
									<h2><?php echo esc_html__( 'Currency', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<li class="tabs-title<?php echo esc_attr( $class_invoices_settings ); ?>" role="presentation">
								<a href="#reportsAInvoices" role="tab" aria-controls="reportsAInvoices" aria-selected="true" id="reportsAInvoices-label">
									<h2><?php echo esc_html__( 'Reports & Invoices', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<li class="tabs-title<?php echo esc_attr($class_status); ?>" role="presentation">
								<a href="#panel3" role="tab" aria-controls="panel3" aria-selected="true" id="panel3-label">
									<h2><?php echo esc_html__("Job Status", "computer-repair-shop"); ?></h2>
								</a>
							</li>
							<?php
								do_action( 'wc_rb_settings_tab_menu_item' );
							?>
							<li class="tabs-title<?php echo esc_attr($class_activation); ?>" role="presentation">
								<a href="#panel4" role="tab" aria-controls="panel4" aria-selected="true" id="panel4-label">
									<h2><?php echo esc_html__("Activation", "computer-repair-shop"); ?></h2>
								</a>
							</li>
							<li class="thespacer"><hr></li>
							<li class="tabs-title" role="presentation">
								<a href="#documentation" role="tab" aria-controls="documentation" aria-selected="true" id="documentation-label">
									<h2><?php echo esc_html__( 'Shortcodes & Support', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<?php if ( ! defined( 'REPAIRBUDDY_WHITELABEL' ) ) : ?>
							<li class="tabs-title" role="presentation">
								<a href="#addons" role="tab" aria-controls="addons" aria-selected="true" id="addons-label">
									<h2><?php echo esc_html__( 'Addons', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<?php endif; ?>
							<li class="thespacer"><hr></li>
							<li class="external-title">
								<?php $contactURL = ( ! defined( 'REPAIRBUDDY_CONTACT_URL' ) ) ? 'https://www.webfulcreations.com/contact-us/' : REPAIRBUDDY_CONTACT_URL; ?>
								<a href="<?php echo esc_url( $contactURL ); ?>" target="_blank">
									<h2><span class="dashicons dashicons-buddicons-pm"></span> <?php echo esc_html__( 'Contact Us', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<?php if ( ! defined( 'REPAIRBUDDY_WHITELABEL' ) ) : ?>
							<li class="external-title">
								<a href="https://www.facebook.com/WebfulCreations" target="_blank">
									<h2><span class="dashicons dashicons-facebook"></span> <?php echo esc_html__( 'Chat With Us', 'computer-repair-shop' ); ?></h2>
								</a>
							</li>
							<?php endif; ?>
						</ul>
					</div>
                    
					<div class="cell medium-10 thewhitebg contentsideb">
						<div class="tabs-content vertical" data-tabs-content="example-tabs">
						
							<div class="tabs-panel team-wrap<?php echo esc_attr($class_settings); ?>" id="main_page" role="tabpanel" aria-hidden="true" aria-labelledby="main_page-label">
							<?php 
								$MAINPAGEOUTPUT = new WCRB_DASHBOARD;
								$dashoutput 	= $MAINPAGEOUTPUT->output_main_page( 'admin' ); 
								$allowedHTML 	= wc_return_allowed_tags();
								echo wp_kses( $dashoutput, $allowedHTML );
							?>
							</div>
							<!-- Main page ends /-->

							<div class="tabs-panel team-wrap<?php echo esc_attr($class_general_settings); ?>" id="panel1" role="tabpanel" aria-hidden="true" aria-labelledby="panel1-label">
							<?php
								//must check that the user has the required capability 
								$menu_name_p 			= get_option( 'menu_name_p' );
								$wc_rb_business_name	= get_option( 'wc_rb_business_name' );
								$wc_rb_business_phone	= get_option( 'wc_rb_business_phone' );
								$wc_rb_business_address	= get_option( 'wc_rb_business_address' );
								
								$wc_rb_business_name	= (empty($wc_rb_business_name)) ? get_bloginfo( 'name' ) : $wc_rb_business_name; 

								//Processing Logo
								$computer_repair_logo = get_option("computer_repair_logo");

								if(empty($computer_repair_logo)) {
									$custom_logo_id 		= get_theme_mod( 'custom_logo' );
									if(!empty($custom_logo_id)) : 
										$image 					= wp_get_attachment_image_src( $custom_logo_id , 'full' );

										$computer_repair_logo	= $image[0];	
									endif;
								}

								$computer_repair_email = get_option( 'computer_repair_email' );
								$computer_repair_email = ( empty( $computer_repair_email ) ) ? get_option( 'admin_email' ) : $computer_repair_email;

								$wc_rb_gdpr_acceptance_link   = ( empty( get_option( 'wc_rb_gdpr_acceptance_link' ) ) ) ? '' : get_option( 'wc_rb_gdpr_acceptance_link' );
								$wc_rb_gdpr_acceptance_link_label = ( empty( get_option( 'wc_rb_gdpr_acceptance_link_label' ) ) ) ? esc_html__( 'Privacy policy', 'computer-repair-shop' ) : get_option( 'wc_rb_gdpr_acceptance_link_label' );
								$wc_rb_gdpr_acceptance 		  = ( empty( get_option( 'wc_rb_gdpr_acceptance' ) ) ) ? esc_html__( 'I understand that I will be contacted by a representative regarding this request and I agree to the privacy policy.', 'computer-repair-shop' ) : get_option( 'wc_rb_gdpr_acceptance' );
								
								$case_number_length = empty( get_option( 'case_number_length' ) ) ? 6 : get_option( 'case_number_length' );
								$case_number_prefix = empty( get_option( 'case_number_prefix' ) ) ? 'WC_' : get_option( 'case_number_prefix' );

								$wc_primary_country	= get_option("wc_primary_country");

								//Use Woo Products
								$wc_enable_woo_products = get_option( 'wc_enable_woo_products' );
								$useWooProducts 		= ( $wc_enable_woo_products == 'on' ) ? 'checked="checked"' : '';

								$wcrb_disable_statuscheck_serial   = get_option( 'wcrb_disable_statuscheck_serial' );
								$disableStatusCheckSerial 		   = ( $wcrb_disable_statuscheck_serial == 'on' ) ? 'checked="checked"' : '';
								
								$wcrb_next_service_date   = get_option( 'wcrb_next_service_date' );
								$disableNextServiceDate   = ( $wcrb_next_service_date == 'on' ) ? 'checked="checked"' : '';

								//Email Notice
								$wc_send_cr_notice 	= get_option( 'wc_job_status_cr_notice' );
								$send_notice 		= ( $wc_send_cr_notice == 'on' ) ? 'checked="checked"' : '';

								// Weekly analytics report email. On by default: an unset option
								// must read as enabled, so only an explicit '' turns it off.
								$wcrb_weekly_report_email = get_option( 'wcrb_weekly_report_email', 'on' );
								$weekly_report_email      = ( $wcrb_weekly_report_email !== '' ) ? 'checked="checked"' : '';

								$wcrb_pdf_attachment = get_option( 'wcrb_attach_pdf_in_customer_emails' );
								$attach_pdf 		 = ( $wcrb_pdf_attachment == 'on' ) ? 'checked="checked"' : '';
								?>
		
								<div class="wrap">
									<h2><?php esc_html_e( 'Settings', 'computer-repair-shop' ); ?></h2>

									<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".main_setting_success_class">
										<table cellpadding="5" cellspacing="5" class="form-table">
											<tr>
												<td>
													<label for="menu_name"><?php esc_html_e("Menu Name e.g Computer Repair", "computer-repair-shop"); ?>
													<input 
														name="menu_name" 
														id="menu_name" 
														class="regular-text" 
														value="<?php echo esc_html( wp_unslash( $menu_name_p ) ); ?>" 
														type="text" 
														placeholder="<?php esc_html_e("Enter Menu Name Default Computer Repair", "computer-repair-shop"); ?>"/></label>
												</td>
												<td>
													<label for="wc_rb_business_name">
														<?php esc_html_e("Business Name", "computer-repair-shop"); ?>
														<small><?php echo esc_html__("Name will be used in reports/invoices", "computer-repair-shop"); ?></small>
													<input 
														name="wc_rb_business_name" 
														id="wc_rb_business_name" 
														class="regular-text" 
														value="<?php echo esc_html( wp_unslash( $wc_rb_business_name ) ); ?>" 
														type="text" /></label>
												</td>
											</tr>

											<tr>
												<td>
													<label for="wc_rb_business_phone">
														<?php esc_html_e("Business Phone", "computer-repair-shop"); ?>
														<small><?php echo esc_html__("Phone will be used in reports/invoices", "computer-repair-shop"); ?></small>
													<input 
														name="wc_rb_business_phone" 
														id="wc_rb_business_phone" 
														class="regular-text" 
														value="<?php echo esc_html($wc_rb_business_phone); ?>" 
														type="text" /></label>
												</td>
												<td>
													<label for="wc_rb_business_address">
														<?php esc_html_e("Business Address", "computer-repair-shop"); ?>
														<small><?php echo esc_html__("Address will be used in reports/invoices", "computer-repair-shop"); ?></small>
													<input 
														name="wc_rb_business_address" 
														id="wc_rb_business_address" 
														class="regular-text" 
														value="<?php echo esc_html($wc_rb_business_address); ?>" 
														type="text" /></label>
												</td>
											</tr>

											<tr>
												<td>
													<label for="menu_name"><?php esc_html_e("Logo to use", "computer-repair-shop"); ?>
													<input 
														name="computer_repair_logo" 
														id="computer_repair_logo" 
														class="regular-text" 
														value="<?php echo esc_url($computer_repair_logo); ?>" 
														type="text" 
														placeholder="<?php esc_html_e("Enter url of logo", "computer-repair-shop"); ?>"/></label>
												</td>
												<td>
													<label for="menu_name"><?php esc_html_e("Email", "computer-repair-shop"); ?><small> <?php esc_html_e("Where quote forms and other admin emails would be sent.", "computer-repair-shop"); ?></small>
													<input 
														name="computer_repair_email" 
														id="computer_repair_email" 
														class="regular-text" 
														value="<?php echo esc_html($computer_repair_email); ?>" 
														type="text" 
														placeholder="<?php esc_html_e("Where to send emails like Quote and other stuff.", "computer-repair-shop"); ?>"/></label>
												</td>
											</tr>
											<tr>
												<td>
													<label for="case_number_prefix"><?php echo esc_html( sprintf( /* translators: %s: case number label from Settings */ esc_html__( "%s prefix", "computer-repair-shop" ), wcrb_get_label( 'casenumber', 'first' ) ) ); ?>
													<input 
														name="case_number_prefix" 
														id="case_number_prefix" 
														class="regular-text" 
														value="<?php echo esc_html( $case_number_prefix ); ?>" 
														type="text" 
														placeholder="<?php echo esc_attr( sprintf( /* translators: %s: case number label from Settings */ esc_html__( "%s prefix e.g CHM_ or WC_", "computer-repair-shop" ), wcrb_get_label( 'casenumber', 'first' ) ) ); ?>"/></label>
												</td>
												<td>
													<label for="case_number_length"><?php echo esc_html( sprintf( /* translators: 1: case number label from Settings, 2: case number label from Settings (lowercase) */ esc_html__( "%1\$s Length for string in %2\$s before timestamp", "computer-repair-shop" ), wcrb_get_label( 'casenumber', 'first' ), wcrb_get_label( 'casenumber', 'none' ) ) ); ?>
													<input 
														name="case_number_length" 
														id="case_number_length" 
														class="regular-text" 
														value="<?php echo esc_html( $case_number_length ); ?>" 
														type="number" 
														value="6" 
														min="1" 
														/></label>
												</td>
											</tr>
											</table>

											<table cellpadding="5" cellspacing="5" class="form-table">
											<tr>
												<th scope="row"><label for="wc_job_status_cr_notice"><?php echo esc_html__( 'Email Customer', 'computer-repair-shop' ); ?></label></th>
												<td><input type="checkbox" <?php echo esc_html( $send_notice ); ?> name="wc_job_status_cr_notice" id="wc_job_status_cr_notice" /><p class="description"><?php echo esc_html__( 'Email customer everytime job status is changed.', 'computer-repair-shop' ); ?></p></td>
											</tr>
											<tr>
												<th scope="row"><label for="wcrb_weekly_report_email"><?php echo esc_html__( 'Weekly Analytics Report', 'computer-repair-shop' ); ?></label></th>
												<td><input type="checkbox" <?php echo esc_html( $weekly_report_email ); ?> name="wcrb_weekly_report_email" id="wcrb_weekly_report_email" />
												<p class="description"><?php echo esc_html__( 'Email a weekly analytics report every Friday. Sent to the shop email address.', 'computer-repair-shop' ); ?></p>
												<?php
												$wcrb_weekly_last_sent = get_option( 'wcrb_weekly_report_last_sent' );
												$wcrb_weekly_next      = function_exists( 'wcrb_weekly_report_is_scheduled' ) ? wcrb_weekly_report_is_scheduled() : false;
												?>
												<p class="description">
													<?php
													if ( $wcrb_weekly_next ) {
														echo esc_html( sprintf(
															/* translators: %s: date and time of the next scheduled email. */
															__( 'Next report: %s.', 'computer-repair-shop' ),
															wp_date( get_option( 'date_format', 'F j, Y' ) . ' ' . get_option( 'time_format', 'H:i' ), $wcrb_weekly_next )
														) );
													} elseif ( $weekly_report_email ) {
														echo esc_html__( 'The report is enabled but not queued yet. It is scheduled on the next page load.', 'computer-repair-shop' );
													}
													?>
													<?php if ( ! empty( $wcrb_weekly_last_sent ) ) : ?>
														<?php echo esc_html( sprintf(
															/* translators: %s: date of the last report. */
															__( 'Last sent: %s.', 'computer-repair-shop' ),
															$wcrb_weekly_last_sent
														) ); ?>
													<?php endif; ?>
												</p></td>
											</tr>
											<tr>
												<th scope="row"><label for="wcrb_attach_pdf_in_customer_emails"><?php echo esc_html__( 'Attach PDF', 'computer-repair-shop' ); ?></label></th>
												<td><input type="checkbox" <?php echo esc_html( $attach_pdf ); ?> name="wcrb_attach_pdf_in_customer_emails" id="wcrb_attach_pdf_in_customer_emails" />
												<p class="description"><?php echo esc_html__( 'Attach PDF with emails to customer about jobs and estimates.', 'computer-repair-shop' ); ?></p></td>
											</tr>
											<tr>
												<th scope="row"><label for="wcrb_next_service_date"><?php echo esc_html__( 'Next service date', 'computer-repair-shop' ); ?></label></th>
												<td><input type="checkbox" <?php echo esc_html( $disableNextServiceDate ); ?> name="wcrb_next_service_date" 
													id="wcrb_next_service_date" />
													<p class="description"><?php echo esc_html__( 'Turn on if you want to see jobs in calendar for next service date.', 'computer-repair-shop' ); ?></p></td>
											</tr>
											<!-- Work here. -->

											<tr>
												<th scope="row">
													<label for="wc_rb_gdpr_acceptance"><?php esc_html_e( 'GDPR Acceptance on Book and Quote forms', 'computer-repair-shop' ); ?></label>
												</th>
												<td>
													<table class="form-table no-padding-table">
														<tr>
															<td>
															<input 
																name="wc_rb_gdpr_acceptance" 
																id="wc_rb_gdpr_acceptance" 
																class="regular-text" 
																value="<?php echo esc_html( wp_unslash( $wc_rb_gdpr_acceptance ) ); ?>" 
																type="text" 
																placeholder="<?php esc_html_e( 'GDPR Acceptance text label for booking and quote', 'computer-repair-shop' ); ?>" />
															</td>
															<td>
															<input 
																name="wc_rb_gdpr_acceptance_link_label" 
																id="wc_rb_gdpr_acceptance_link_label" 
																class="regular-text" 
																value="<?php echo esc_html( wp_unslash( $wc_rb_gdpr_acceptance_link_label ) ); ?>" 
																type="text" 
																placeholder="<?php esc_html_e( 'Privacy policy', 'computer-repair-shop' ); ?>" />
															</td>
															<td>
															<input 
																name="wc_rb_gdpr_acceptance_link" 
																id="wc_rb_gdpr_acceptance_link" 
																class="regular-text" 
																value="<?php echo esc_html( $wc_rb_gdpr_acceptance_link ); ?>" 
																type="text" 
																placeholder="<?php esc_html_e( 'Privacy policy or terms link', 'computer-repair-shop' ); ?>" />
															</td>
														</tr>
													</table>	
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wc_primary_country"><?php echo esc_html__("Default Country", 'computer-repair-shop'); ?></label>
												</th>
												<td>
													<select name="wc_primary_country" id="wc_primary_country" class="form-control">
														<?php 
															$allowed_html = wc_return_allowed_tags();
															$optionsGenerated = wc_cr_countries_dropdown( $wc_primary_country, 'return' );
															echo wp_kses($optionsGenerated, $allowed_html);
														?>
													</select>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wcrb_default_customer"><?php echo esc_html__("Default Customer", 'computer-repair-shop'); ?></label>
												</th>
												<td>
													<small>Default customer like Walk-in will be auto selected in repair jobs</small>
													<?php 
														$_default_customer = get_option( 'wcrb_default_customer' );
														$_customer_select = wcrb_return_customer_select_options( $_default_customer, 'wcrb_default_customer', 'updatecustomer' );
														echo wp_kses( $_customer_select, $allowed_html ); 
													?>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wcrb_walkin_customer_devices">
														<?php echo sprintf( /* translators: %s: plural device label from Settings */ esc_html__( 'Load %s for Walk-in customer', 'computer-repair-shop' ), esc_html( $wc_device_label_plural ?? __( 'Devices', 'computer-repair-shop' ) ) ); ?>
													</label>
												</th>
												<td>
													<input type="checkbox" <?php echo ( 'on' === get_option( 'wcrb_walkin_customer_devices' ) ) ? 'checked="checked"' : ''; ?>
														name="wcrb_walkin_customer_devices" id="wcrb_walkin_customer_devices" />
													<br />
													<small>
														<?php echo esc_html__( 'When ticked, the Default Customer (e.g. Walk-in) also gets the customer devices dropdown in jobs and estimates. Leave it unticked to hide that dropdown for the default customer.', 'computer-repair-shop' ); ?>
													</small>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wcrb_default_technician"><?php echo esc_html__("Default Technician", 'computer-repair-shop'); ?></label>
												</th>
												<td>
													<?php 
														$_default_technician = get_option( 'wcrb_default_technician' );

														$_techhtml = wcrb_dropdown_users_multiple_roles( array(
															'show_option_all' => esc_html__('Default Technician', 'computer-repair-shop'),
															'name' 		  => 'wcrb_default_technician',
															'role__in' 	  => array( 'technician', 'store_manager', 'administrator' ),
															'selected' 	  => $_default_technician,
															'multiple' 	  => false,
															'placeholder' => esc_html__( 'Default Technician', 'computer-repair-shop' ),
															'show_roles'  => true) 
														);
														echo wp_kses( $_techhtml, $allowed_html );
													?>
												</td>
											</tr>


											

											<tr>
												<th scope="row">
													<label for="wc_enable_woo_products">
														<?php echo esc_html__("Disable Parts and Use WooCommerce Products", 'computer-repair-shop'); ?>
													</label>
												</th>
												<td>
													<?php
														if( rb_is_woocommerce_activated() == false ) {
															echo esc_html__("Please install and activate WooCommerce to use it. Otherwise you can rely on parts by our plugin.", "computer-repair-shop");
														} else { ?>
															<input type="checkbox" <?php echo esc_html( $useWooProducts ); ?> name="wc_enable_woo_products" id="wc_enable_woo_products" />
													<?php	}
													?>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wcrb_disable_statuscheck_serial">
														<?php echo esc_html__("Disable status check by device serial number", 'computer-repair-shop'); ?>
													</label>
												</th>
												<td>
													<input type="checkbox" <?php echo esc_html( $disableStatusCheckSerial ); ?> name="wcrb_disable_statuscheck_serial" 
													id="wcrb_disable_statuscheck_serial" />
												</td>
											</tr>

											<tr>
												<td>
													<input 
														class="button button-primary" 
														type="Submit"  
														value="<?php echo esc_html__("Save Changes", "computer-repair-shop"); ?>"/>
												</td>
												<td>
													<?php wp_nonce_field( 'wcrb_main_setting_nonce', 'wcrb_main_setting_nonce_field', true, true ); ?>
													<input type="hidden" name="form_type" value="wcrb_main_setting_form" />
													<input type="hidden" name="wc_rep_settings" value="1" />
													&nbsp;
												</td>
											</tr>
										</table>
										<div class="main_setting_success_class"></div>
									</form>
								</div>
							</div><!-- tab 1 ends -->
						
							<div class="tabs-panel team-wrap<?php echo esc_attr( $class_currency_settings ); ?>" id="currencyFormatting" 
							role="tabpanel" aria-hidden="true" aria-labelledby="panel1-label">
								<?php
									$wc_cr_selected_currency = get_option( 'wc_cr_selected_currency' );
									$wc_cr_currency_position = get_option( 'wc_cr_currency_position' );
									$wc_cr_thousand_separator = get_option( 'wc_cr_thousand_separator' );
									$wc_cr_thousand_separator = ( empty ( $wc_cr_thousand_separator ) ) ? ',' : $wc_cr_thousand_separator;

									$wc_cr_decimal_separator = get_option( 'wc_cr_decimal_separator' );
									$wc_cr_decimal_separator = ( empty ( $wc_cr_decimal_separator ) ) ? '.' : $wc_cr_decimal_separator;

									$wc_cr_number_of_decimals = get_option( 'wc_cr_number_of_decimals' );
									$wc_cr_number_of_decimals = ( empty ( $wc_cr_number_of_decimals ) ) ? '0' : $wc_cr_number_of_decimals;
								?>
								<div class="wrap">
									<h2>
										<?php echo esc_html__( 'Currency Settings', 'computer-repair-shop' ); ?>
									</h2>

									<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".currency_setting_success_class">
									<table class="form-table">
									<tbody>
										<tr valign="top">
											<th scope="row" class="titledesc">
												<label for="wc_cr_selected_currency"><?php echo esc_html__( 'Currency', 'computer-repair-shop'); ?></label>
											</th>
											<td class="forminp forminp-select">
												<select name="wc_cr_selected_currency" id="wc_cr_selected_currency">
												<?php 
													$allowed_html = wc_return_allowed_tags();
													$optionsGenerated = wc_cr_return_currency_options( $wc_cr_selected_currency );
													echo wp_kses( $optionsGenerated, $allowed_html );
												?>
												</select>
											</td>
										</tr>
										<tr valign="top">
											<th scope="row" class="titledesc">
												<label for="wc_cr_currency_position">
													<?php echo esc_html__( 'Currency position', 'computer-repair-shop' ); ?>
												</label>
											</th>
											<td class="forminp forminp-select">
												<select name="wc_cr_currency_position" id="wc_cr_currency_position">
													<?php
														$position_currency_arr = array(
															'left' 			=> __( 'Left', 'computer-repair-shop' ),
															'right' 		=> __( 'Right', 'computer-repair-shop' ),
															'left_space' 	=> __( 'Left with space', 'computer-repair-shop' ),
															'right_space' 	=> __( 'Right with space', 'computer-repair-shop' ),
														);

														$output_postion = '';

														foreach( $position_currency_arr as $curr_po_key => $curr_po_label ) {
															$selected_position = ( ! empty( $wc_cr_currency_position ) && $wc_cr_currency_position == $curr_po_key ) ? 'selected' : '';
															$output_postion .= '<option value="' . $curr_po_key . '" ' . $selected_position . '>' . $curr_po_label . '</option>';
														}
														echo wp_kses( $output_postion, $allowed_html );
													?>
												</select>
											</td>
										</tr>
										<tr valign="top">
											<th scope="row" class="titledesc">
												<label for="wc_cr_thousand_separator">
													<?php echo esc_html__( 'Thousand separator', 'computer-repair-shop' ); ?>
												</label>
											</th>
											<td class="forminp forminp-text">
												<input name="wc_cr_thousand_separator" id="wc_cr_thousand_separator" type="text" 
												style="width:50px;" value="<?php echo esc_attr( $wc_cr_thousand_separator ); ?>"> 							
											</td>
										</tr>
										<tr valign="top">
											<th scope="row" class="titledesc">
												<label for="wc_cr_decimal_separator">
													<?php echo esc_html__( 'Decimal separator', 'computer-repair-shop' ); ?>
												</label>
											</th>
											<td class="forminp forminp-text">
												<input name="wc_cr_decimal_separator" id="wc_cr_decimal_separator" type="text" style="width:50px;" 
												value="<?php echo esc_attr( $wc_cr_decimal_separator ); ?>"> 							
											</td>
										</tr>
										<tr valign="top">
											<th scope="row" class="titledesc">
												<label for="wc_cr_number_of_decimals">
													<?php echo esc_html__( 'Number of decimals', 'computer-repair-shop' ); ?>
												</label>
											</th>
											<td class="forminp forminp-number">
												<input name="wc_cr_number_of_decimals" id="wc_cr_number_of_decimals" type="number" style="width:50px;" 
												value="<?php echo esc_attr( $wc_cr_number_of_decimals ); ?>" min="0" step="1"> 							
											</td>
										</tr>
										<tr>
											<td>
												<input 
													class="button button-primary" 
													type="Submit"  
													value="<?php echo esc_html__( 'Save Changes', 'computer-repair-shop' ); ?>"/>
											</td>
											<td>
												<div class="currency_setting_success_class"></div>
												<?php wp_nonce_field( 'wcrb_currency_setting_nonce', 'wcrb_currency_setting_nonce_field', true, true ); ?>
												<input type="hidden" name="form_type" value="wcrb_currency_setting_form" />
												<input type="hidden" name="wc_rep_currency_submit" value="1" />
											</td>
										</tr>
									</tbody>
									</table>
									</form>
								</div>
							</div><!-- tab CurrencyFormatting -->

							<div class="tabs-panel team-wrap<?php echo esc_attr( $class_invoices_settings ); ?>" id="reportsAInvoices" role="tabpanel" aria-hidden="true" aria-labelledby="panel1-label">
								<?php
									$wc_repair_order_print_size = get_option( 'wc_repair_order_print_size' );
									$repair_order_type 			= get_option( 'repair_order_type' );
									$wb_rb_invoice_type 		= get_option( 'wb_rb_invoice_type' );

									$business_terms 			= get_option( 'wc_business_terms' );
									$wc_rb_ro_thanks_msg 		= get_option( 'wc_rb_ro_thanks_msg' );
									$wc_rb_io_thanks_msg 		= get_option( 'wc_rb_io_thanks_msg' );
									
									$wc_rb_cr_display_add_on_ro 	= ( get_option( 'wc_rb_cr_display_add_on_ro' ) == "on" ) ? 'checked="checked"' : '';
									$wc_rb_cr_display_add_on_ro_cu  = ( get_option( 'wc_rb_cr_display_add_on_ro_cu' ) == "on" ) ? 'checked="checked"' : '';
									$wcrb_add_invoice_qr_code       = ( get_option( 'wcrb_add_invoice_qr_code' ) == 'on' ) ? 'checked="checked"' : '';
									$wcrb_disable_payments_on_invoice = ( get_option( 'wcrb_disable_payments_on_invoice' ) == 'on' ) ? 'checked="checked"' : '';
								?>
								<div class="wrap">
									<h2><?php esc_html_e("Reports & Invoices Settings", "computer-repair-shop"); ?></h2>

									<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".report_setting_success_class">
										<?php
											$WCRB_SUPPORT_DOCS = WCRB_SUPPORT_DOCS::getInstance();
											$_thelink 		   = $WCRB_SUPPORT_DOCS->return_helpful_link_invoices_estimates();
											echo wp_kses_post( $_thelink );
										?>
										<table cellpadding="5" cellspacing="5" class="form-table">
											<tr>
												<th scrope="row" colspan="2">
													<h3><?php esc_html_e( 'Print Invoice Settings', 'computer-repair-shop' ); ?></h3>
												</th>
											</tr>
											<?php
												$wcrb_disable_signatures_on_invoice = get_option( 'wcrb_disable_signatures_on_invoice' );
												$wcrb_disable_signatures_on_invoice = ( $wcrb_disable_signatures_on_invoice == 'on' ) ? 'checked="checked"' : '';
											?>
											<tr>
												<th scope="row"><label for="wcrb_disable_signatures_on_invoice"><?php echo esc_html__( "Disable Signatures on invoice", 'computer-repair-shop'); ?></label></th>
												<td><input type="checkbox" <?php echo esc_attr( $wcrb_disable_signatures_on_invoice ); ?> name="wcrb_disable_signatures_on_invoice" id="wcrb_disable_signatures_on_invoice" />
													<p class="description"><?php echo esc_html__( "Disable signatures on invoice.", "computer-repair-shop"); ?></p>
												</td>
											</tr>
											
											
												<tr><th scope="row"><label for="wcrb_add_invoice_qr_code"><?php echo esc_html__( "Add QR Code to invoice", 'computer-repair-shop'); ?></label></th>
													<td><input type="checkbox" <?php echo esc_attr( $wcrb_add_invoice_qr_code ); ?> name="wcrb_add_invoice_qr_code" id="wcrb_add_invoice_qr_code" />
														<p class="description"><?php echo esc_html__( "Add a QR code below invoice for status or history check page later.", "computer-repair-shop"); ?></p>
													</td></tr>

												<tr><th scope="row"><label for="wcrb_disable_payments_on_invoice"><?php echo esc_html__( "Disable Payments Table from Invoice", 'computer-repair-shop'); ?></label></th>
													<td><input type="checkbox" <?php echo esc_attr( $wcrb_disable_payments_on_invoice ); ?> name="wcrb_disable_payments_on_invoice" id="wcrb_disable_payments_on_invoice" />
														<p class="description"><?php echo esc_html__( "Disable the payments received table shown on the invoice.", "computer-repair-shop"); ?></p>
													</td></tr>

											<tr>
												<th scope="row">
													<label for="wc_rb_io_thanks_msg"><?php echo esc_html__("Footer message on Print Invoice", "computer-repair-shop"); ?></label>
												</th>
												<td>
													<input 
														name="wc_rb_io_thanks_msg" 
														id="wc_rb_io_thanks_msg" 
														class="regular-text" 
														value="<?php echo esc_html( wp_unslash( $wc_rb_io_thanks_msg ) ); ?>" 
														type="text" 
														placeholder="<?php esc_html_e( 'Thanks for your business!', 'computer-repair-shop' ); ?>"
														/>
												</td>
											</tr>
											<tr>
												<th scope="row">
													<label for="wb_rb_invoice_type">
														<?php echo esc_html__("Invoice Print By", 'computer-repair-shop'); ?>
													</label>
												</th>
												<td>
													<select name="wb_rb_invoice_type" id="wb_rb_invoice_type" class="form-control">
														<option <?php echo ( isset( $wb_rb_invoice_type ) && $wb_rb_invoice_type == 'default' ) ? 'selected' : ''; ?> value="default"><?php echo esc_html__( 'Default (By Items)', 'computer-repair-shop' ); ?></option>
														<option <?php echo ( isset( $wb_rb_invoice_type ) && $wb_rb_invoice_type == 'by_device' ) ? 'selected' : ''; ?> value="by_device"><?php echo esc_html__( 'By Devices', 'computer-repair-shop' ); ?></option>
														<option <?php echo ( isset( $wb_rb_invoice_type ) && $wb_rb_invoice_type == 'by_items' ) ? 'selected' : ''; ?> value="by_items"><?php echo esc_html__( 'By Items', 'computer-repair-shop' ); ?></option>
														<option <?php echo ( isset( $wb_rb_invoice_type ) && $wb_rb_invoice_type == 'thermal' ) ? 'selected' : ''; ?> value="thermal"><?php echo esc_html__( 'Thermal Size', 'computer-repair-shop' ); ?></option>
													</select>
												</td>
											</tr>
											<tr>
												<th scope="row">
													<label for="wcrb_display_dates_on_invoices">
														<?php echo esc_html__( 'Display dates on invoices', 'computer-repair-shop' ); ?>
													</label>
												</th>
												<td>
													<?php
														$_deliverydate = get_option( 'show_deliverydate' );
														$_nextservicedate = get_option( 'show_nextservicedate' );
														$_pickupdate = get_option( 'show_pickupdate' );

														if ( empty( $_deliverydate ) && empty( $_nextservicedate ) && empty( $_pickupdate ) ) {	
															update_option( 'show_pickupdate', 'show' );
															$_pickupdate = 'show';
														}
													?>
													<fieldset class="large-12 cell">
														<input name="pickupdate" id="pickupdate" <?php echo ( ( $_pickupdate == 'show' ) ? 'checked' : '' ); ?> type="checkbox" value="show" />
														<label for="pickupdate"><?php echo esc_html( sprintf( /* translators: %s: pickup date label from Settings */ esc_html__( 'Show %s as created', 'computer-repair-shop' ), wcrb_get_label( 'pickup_date', 'none' ) ) ); ?> </label>
														<input name="deliverydate" id="deliverydate" <?php echo ( ( $_deliverydate == 'show' ) ? 'checked' : '' ); ?> type="checkbox" value="show" />
														<label for="deliverydate"><?php echo esc_html( sprintf( /* translators: %s: delivery date label from Settings */ esc_html__( 'Show %s', 'computer-repair-shop' ), wcrb_get_label( 'delivery_date', 'none' ) ) ); ?> </label>
														<input name="nextservicedate" id="nextservicedate" <?php echo ( ( $_nextservicedate == 'show' ) ? 'checked' : '' ); ?> type="checkbox" value="show" />
														<label for="nextservicedate"><?php echo esc_html( sprintf( /* translators: %s: next service date label from Settings */ esc_html__( 'Show %s', 'computer-repair-shop' ), wcrb_get_label( 'nextservice_date', 'none' ) ) ); ?> </label>
													</fieldset>
												</td>
											</tr>

											<!-- Disclaimer /-->
											<tr>
												<th scope="row">
													<label for="wcrb_invoice_disclaimer">
														<?php echo esc_html__( 'Terms and Conditions or Disclaimer of service prints below invoice in a new page', 'computer-repair-shop' ); ?>
													</label>
												</th>
												<td>
													<?php
														$content   = wp_kses_post( wp_unslash( get_option( 'wcrb_invoice_disclaimer' ) ) );
														$editor_id = 'wcrb_invoice_disclaimer';
														$settings  = array( 'media_buttons' => false );

														wp_editor( $content, $editor_id, $settings );
													?>
												</td>
											</tr>
											<!-- Disclaimer /-->


											<tr>
												<th scrope="row" colspan="2" style="position:relative;">
													<h3><?php esc_html_e( 'Repair Order Settings', 'computer-repair-shop' ); ?></h3>
													<?php
														$WCRB_SUPPORT_DOCS = WCRB_SUPPORT_DOCS::getInstance();
														$_thelink 		   = $WCRB_SUPPORT_DOCS->return_helpful_link_workorder();
														echo wp_kses_post( $_thelink );
													?>
												</th>
											</tr>

											<tr>
												<th scope="row">
													<label for="repair_order_type">
														<?php echo esc_html__("Repair Order Type", 'computer-repair-shop'); ?>
													</label>
												</th>
												<td>
													<select name="repair_order_type" id="repair_order_type" class="form-control">
														<option <?php echo ( isset( $repair_order_type ) && $repair_order_type == 'pos_type' ) ? 'selected' : ''; ?> value="pos_type"><?php echo esc_html__( 'With Terms & Conditions QR code to sign by customer', 'computer-repair-shop' ); ?></option>
														<option <?php echo ( isset( $repair_order_type ) && $repair_order_type == 'invoice_type' ) ? 'selected' : ''; ?> value="invoice_type"><?php echo esc_html__( 'Invoice Type without amounts', 'computer-repair-shop' ); ?></option>
													</select>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="business_terms"><?php echo esc_html__("Terms & Conditions for Repair Order", "computer-repair-shop"); ?></label>
												</th>
												<td>
													<input 
														name="business_terms" 
														id="business_terms" 
														class="regular-text" 
														value="<?php echo esc_html($business_terms); ?>" 
														type="text" 
														placeholder="<?php echo esc_html__("On Repair Order QR Code would be generated with this link.", "computer-repair-shop"); ?>"/>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="repair_order_print_size">
														<?php echo esc_html__("Repair Order Print Size", 'computer-repair-shop'); ?>
													</label>
												</th>
												<td>
													<select name="wc_repair_order_print_size" id="repair_order_print_size" class="form-control">
														<option <?php echo ( isset( $wc_repair_order_print_size ) && $wc_repair_order_print_size == 'default' ) ? 'selected' : ''; ?> value="default"><?php echo esc_html__( 'Default (POS Size)', 'computer-repair-shop' ); ?></option>
														<option <?php echo ( isset( $wc_repair_order_print_size ) && $wc_repair_order_print_size == 'a4' ) ? 'selected' : ''; ?> value="a4"><?php echo esc_html__( 'A4', 'computer-repair-shop' ); ?></option>
														<option <?php echo ( isset( $wc_repair_order_print_size ) && $wc_repair_order_print_size == 'a5' ) ? 'selected' : ''; ?> value="a5"><?php echo esc_html__( 'A5', 'computer-repair-shop' ); ?></option>
													</select>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wc_rb_cr_display_add_on_ro"><?php echo esc_html__("Display Business Address Details", 'computer-repair-shop'); ?></label>
												</th>
												<td>
													<input type="checkbox" <?php echo esc_attr( $wc_rb_cr_display_add_on_ro ); ?> name="wc_rb_cr_display_add_on_ro" id="wc_rb_cr_display_add_on_ro" />
													<p class="description"><?php echo esc_html__("Show business address, email and phone details on repair order.", "computer-repair-shop"); ?></p>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wc_rb_cr_display_add_on_ro_cu"><?php echo esc_html__("Display Customer Email & Address Details", 'computer-repair-shop'); ?></label>
												</th>
												<td>
													<input type="checkbox" <?php echo esc_attr( $wc_rb_cr_display_add_on_ro_cu ); ?> name="wc_rb_cr_display_add_on_ro_cu" id="wc_rb_cr_display_add_on_ro_cu" />
													<p class="description"><?php echo esc_html__("Show customer address, email and phone details on repair order.", "computer-repair-shop"); ?></p>
												</td>
											</tr>

											<tr>
												<th scope="row">
													<label for="wc_rb_ro_thanks_msg"><?php echo esc_html__("Footer message on Repair Order", "computer-repair-shop"); ?></label>
												</th>
												<td>
													<input 
														name="wc_rb_ro_thanks_msg" 
														id="wc_rb_ro_thanks_msg" 
														class="regular-text" 
														value="<?php echo esc_html( wp_unslash( $wc_rb_ro_thanks_msg ) ); ?>" 
														type="text" 
														placeholder="Thanks for your business!"
														/>
												</td>
											</tr>

											<tr><td><?php if ( wc_rs_license_state() ) : ?><input 
														class="button button-primary" 
														type="Submit"  
														<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wcrb_pro_required_notice() returns escaped markup.
														echo wcrb_pro_required_notice();  ?><?php endif; ?>
												</td>
												<td>
													<div class="report_setting_success_class"></div>
													<?php wp_nonce_field( 'wcrb_report_setting_nonce', 'wcrb_report_setting_nonce_field', true, true ); ?>
													<input type="hidden" name="form_type" value="wcrb_report_setting_form" />
													<input type="hidden" name="wc_rep_labels_submit" value="1" />
												</td>
											</tr>
										</table>
									</form>
								</div>

								<?php
									// Label printer presets (used by the front-end label printer).
									$wcrb_label_printers = wcrb_get_label_printers();
								?>
								<div class="wrap">
									<h2><?php esc_html_e( 'Label Printing', 'computer-repair-shop' ); ?></h2>
									<p class="description"><?php esc_html_e( 'Printers available on the front-end label screen (Job Actions &rarr; Print Label). Each printer stores the label media size in inches.', 'computer-repair-shop' ); ?></p>

									<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".label_printer_setting_success_class">
										<table cellpadding="5" cellspacing="5" class="form-table">
											<thead>
												<tr>
													<th scope="col"><?php esc_html_e( 'Printer name', 'computer-repair-shop' ); ?></th>
													<th scope="col"><?php esc_html_e( 'Width (in)', 'computer-repair-shop' ); ?></th>
													<th scope="col"><?php esc_html_e( 'Height (in)', 'computer-repair-shop' ); ?></th>
													<th scope="col"></th>
												</tr>
											</thead>
											<tbody id="wcrb_label_printers_rows">
												<?php foreach ( $wcrb_label_printers as $wcrb_printer_id => $wcrb_printer ) : ?>
													<tr class="wcrb_label_printer_row">
														<td>
															<input type="hidden" name="wcrb_printer_id[]" value="<?php echo esc_attr( $wcrb_printer_id ); ?>" />
															<input type="text" class="regular-text" name="wcrb_printer_name[]" value="<?php echo esc_attr( $wcrb_printer['name'] ); ?>" placeholder="<?php esc_attr_e( 'Printer name', 'computer-repair-shop' ); ?>" />
														</td>
														<td><input type="number" step="0.001" min="0.1" class="small-text" name="wcrb_printer_width[]" value="<?php echo esc_attr( $wcrb_printer['width'] ); ?>" /></td>
														<td><input type="number" step="0.001" min="0.1" class="small-text" name="wcrb_printer_height[]" value="<?php echo esc_attr( $wcrb_printer['height'] ); ?>" /></td>
														<td><button type="button" class="button wcrb_label_printer_remove"><?php esc_html_e( 'Remove', 'computer-repair-shop' ); ?></button></td>
													</tr>
												<?php endforeach; ?>
											</tbody>
										</table>

										<p>
											<button type="button" class="button" id="wcrb_label_printer_add"><?php esc_html_e( '+ Add printer', 'computer-repair-shop' ); ?></button>
										</p>

										<table cellpadding="5" cellspacing="5" class="form-table">
											<tr>
												<td><input class="button button-primary" type="Submit" value="<?php echo esc_html__( 'Save Changes', 'computer-repair-shop' ); ?>"/></td>
												<td>
													<div class="label_printer_setting_success_class"></div>
													<?php wp_nonce_field( 'wcrb_label_printers_nonce', 'wcrb_label_printers_nonce_field', true, true ); ?>
													<input type="hidden" name="form_type" value="wcrb_label_printers_form" />
												</td>
											</tr>
										</table>
									</form>

									<script type="text/javascript">
										( function () {
											var body = document.getElementById( 'wcrb_label_printers_rows' );
											var add  = document.getElementById( 'wcrb_label_printer_add' );
											if ( ! body || ! add ) {
												return;
											}

											add.addEventListener( 'click', function () {
												var row = document.createElement( 'tr' );
												row.className = 'wcrb_label_printer_row';
												row.innerHTML = '<td><input type="hidden" name="wcrb_printer_id[]" value="" />'
													+ '<input type="text" class="regular-text" name="wcrb_printer_name[]" value="" placeholder="<?php echo esc_js( __( 'Printer name', 'computer-repair-shop' ) ); ?>" /></td>'
													+ '<td><input type="number" step="0.001" min="0.1" class="small-text" name="wcrb_printer_width[]" value="3" /></td>'
													+ '<td><input type="number" step="0.001" min="0.1" class="small-text" name="wcrb_printer_height[]" value="2" /></td>'
													+ '<td><button type="button" class="button wcrb_label_printer_remove"><?php echo esc_js( __( 'Remove', 'computer-repair-shop' ) ); ?></button></td>';
												body.appendChild( row );
											} );

											body.addEventListener( 'click', function ( event ) {
												if ( event.target && event.target.classList.contains( 'wcrb_label_printer_remove' ) ) {
													var row = event.target.closest( 'tr' );
													if ( row ) {
														row.parentNode.removeChild( row );
													}
												}
											} );
										} )();
									</script>
								</div>
							</div><!-- tab reportsAInvoices -->
							
							<div class="tabs-panel team-wrap<?php echo esc_attr($class_status); ?>" id="panel3" role="tabpanel" aria-hidden="false" aria-labelledby="panel3-label">
								
								<p class="help-text">
									<a class="button button-primary button-small" data-open="statusFormReveal">
										<?php echo esc_html__("Add New Status", "computer-repair-shop") ?>
									</a>
								</p>
								<?php add_filter( 'admin_footer','wc_add_status_form' ); ?>

								<div id="job_status_wrapper">
									<?php
										$WCRB_SUPPORT_DOCS = WCRB_SUPPORT_DOCS::getInstance();
										$_thelink 		   = $WCRB_SUPPORT_DOCS->return_helpful_link_job_status();
										echo wp_kses_post( $_thelink );
									?>
									<table id="status_poststuff" class="wp-list-table widefat fixed striped posts">
										<thead>
											<tr>
												<th  class="column-id"><?php echo esc_html__("ID", "computer-repair-shop"); ?></th>
												<th><?php echo esc_html__("Name", "computer-repair-shop"); ?></th>
												<th><?php echo esc_html__("Slug", "computer-repair-shop"); ?></th>
												<th><?php echo esc_html__("Stage", "computer-repair-shop"); ?></th>
												<th><?php echo esc_html__("Description", "computer-repair-shop"); ?></th>
												<th><?php echo esc_html__("Invoice Label", "computer-repair-shop"); ?></th>
												<th class="column-id"><?php echo esc_html__("Signature Request", "computer-repair-shop"); ?></th>
												<th class="column-id"><?php echo esc_html__("Notification", "computer-repair-shop"); ?></th>

												<?php
													if(wc_inventory_management_status() == true) :
												?>
												<th><?php echo esc_html__("Manage Woo Stock", "computer-repair-shop"); ?></th>
												<?php 
													endif;
												?>
												<th class="column-id"><?php echo esc_html__("Status", "computer-repair-shop"); ?></th>
												<th class="column-id"><?php echo esc_html__("Actions", "computer-repair-shop"); ?></th>
											</tr>
										</thead>

										<tbody>
											<?php
												global $wpdb;
												
												$computer_repair_job_status = $wpdb->prefix.'wc_cr_job_status';

												$select_query 	= "SELECT * FROM `".$computer_repair_job_status."`";
												$select_results = $wpdb->get_results( $select_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
												
												$output = '';
												foreach($select_results as $result) {
																								
													$output .= '<tr><td>'.esc_html( $result->status_id ).'</td>';

													$output .= '<td><strong>'.esc_html( $result->status_name ).'</strong></td>';
													$output .= '<td>'.esc_html( $result->status_slug ).'</td>';

													$wcrb_stages      = wcrb_repair_flow_stages();
													$wcrb_stage_key   = ! empty( $result->stage ) ? $result->stage : 'inprocess';
													$wcrb_stage_label = isset( $wcrb_stages[ $wcrb_stage_key ] ) ? $wcrb_stages[ $wcrb_stage_key ]['label'] : $wcrb_stage_key;
													$output .= '<td>' . esc_html( $wcrb_stage_label ) . '</td>';
													$output .= '<td>'.esc_html( $result->status_description ).'</td>';

													$invoice_label = ( empty( $result->invoice_label ) ) ? 'Invoice' : $result->invoice_label;
													$output .= '<td>' . esc_html( $invoice_label ) . '</td>';

													// Signature Request column — empty is treated as inactive
													$sig_status = ! empty( $result->signature_request_status ) ? $result->signature_request_status : 'inactive';
													if ( $sig_status === 'active' ) {
														$sig_label = '<span style="color:#46b450;font-weight:600;">' . esc_html__( 'Active', 'computer-repair-shop' ) . '</span>';
													} elseif ( $sig_status === 'pending' ) {
														$sig_label = '<span style="color:#f0ad4e;font-weight:600;">' . esc_html__( 'Pending', 'computer-repair-shop' ) . '</span>';
													} else {
														$sig_label = '<span style="color:#999;">' . esc_html__( 'Inactive', 'computer-repair-shop' ) . '</span>';
													}
													$output .= '<td>' . $sig_label . '</td>';

													// Notification column
													$status_notification = ! empty( $result->status_notification ) ? $result->status_notification : 'email_sms';
													switch ( $status_notification ) {
														case 'disable_email':
															$notification_label = '<span style="color:#0073aa;font-weight:600;">' . esc_html__( 'Disable Email', 'computer-repair-shop' ) . '</span>';
															break;
														case 'disable_sms':
															$notification_label = '<span style="color:#0073aa;font-weight:600;">' . esc_html__( 'Disable SMS', 'computer-repair-shop' ) . '</span>';
															break;
														case 'disable_email_sms':
															$notification_label = '<span style="color:#dc3232;font-weight:600;">' . esc_html__( 'Disable Email and SMS', 'computer-repair-shop' ) . '</span>';
															break;
														default:
															$notification_label = '<span style="color:#46b450;font-weight:600;">' . esc_html__( 'Active Email & SMS', 'computer-repair-shop' ) . '</span>';
													}
													$output .= '<td>' . $notification_label . '</td>';
													
													if(wc_inventory_management_status() == true) :
														if(empty($result->inventory_count) || $result->inventory_count == "off"): 
															$labelCount = "OFF";
														else:
															$labelCount = "ON";	
														endif;

														$output .= '<td><a href="#" class="change_tax_status"  data-security="' . wp_create_nonce( 'request_statusupdates_security' ) . '" data-type="inventory_count" data-value="'.esc_attr($result->status_id).'">'.$labelCount.'</a></td>';
													endif;
													
													$output .= '<td><a href="#" title="'.esc_html__("Change Status", "computer-repair-shop").'"  data-security="' . wp_create_nonce( 'request_statusupdates_security' ) . '" class="change_tax_status" data-type="status" data-value="'.esc_attr($result->status_id).'">'.$result->status_status.'</a></td>';
													$output .= '<td><a href="'.esc_url( add_query_arg( 'update_status', $result->status_id, remove_query_arg( 'update_payment_status' ) ) ).'" class="update_tax_status" data-type="status" data-value="'.esc_attr($result->status_id).'">'.esc_html__("Edit", "computer-repair-shop").'</a>';
													$output .= '</td></tr>';
												}

												echo wp_kses_post($output);
											?>	
										</tbody>
									</table>
									<!-- Let's produce the form for status to consider completed and cancelled /-->
								</div><!-- Post Stuff/-->

								<div class="grid-x grid-margin-x" style="margin-top:20px;">

									<!-- LEFT: Repair Flow columns -->
									<div class="cell medium-6">
										<?php
											// Repair Flow settings: rename the workflow columns, pick a
											// default status per column (used when a job is dropped) and
											// how long completed jobs stay on the board.
											global $wpdb;
											$wcrb_flow_stages    = wcrb_repair_flow_stages();
											$wcrb_flow_defaults  = get_option( 'wcrb_repair_flow_default_status', array() );
											$wcrb_flow_defaults  = is_array( $wcrb_flow_defaults ) ? $wcrb_flow_defaults : array();
											$wcrb_flow_done_days = get_option( 'wcrb_repair_flow_done_days', 10 );
											$wcrb_active_rows    = $wpdb->get_results( "SELECT status_slug, status_name, stage FROM `" . $wpdb->prefix . "wc_cr_job_status` WHERE `status_status` = 'active' ORDER BY `status_id` ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
										?>
										<div class="wc-rb-grey-bg-box" style="height:100%;">
											<h2><?php echo esc_html__( 'Repair Flow', 'computer-repair-shop' ); ?></h2>
											<p class="help-text"><?php echo esc_html__( 'Group your job statuses into the workflow columns, and choose which status is applied when a job is dropped into a column on the board.', 'computer-repair-shop' ); ?></p>
											<form data-async data-abide class="needs-validation" method="post" data-success-class=".wcrb_flow_form_message">
												<div class="form-message wcrb_flow_form_message"></div>
												<table class="wp-list-table widefat fixed striped" style="margin-bottom:16px;">
													<thead>
														<tr>
															<th style="width:90px;"><?php echo esc_html__( 'Key', 'computer-repair-shop' ); ?></th>
															<th><?php echo esc_html__( 'Column name', 'computer-repair-shop' ); ?></th>
															<th><?php echo esc_html__( 'Default status on drop', 'computer-repair-shop' ); ?></th>
														</tr>
													</thead>
													<tbody>
													<?php foreach ( $wcrb_flow_stages as $wcrb_stage_key => $wcrb_stage ) : ?>
														<tr>
															<td><code><?php echo esc_html( $wcrb_stage_key ); ?></code></td>
															<td>
																<input type="text" name="wcrb_stage_label[<?php echo esc_attr( $wcrb_stage_key ); ?>]" value="<?php echo esc_attr( $wcrb_stage['label'] ); ?>" style="width:100%;" />
															</td>
															<td>
																<?php if ( 'cancelled' === $wcrb_stage_key ) : ?>
																	<span class="description"><?php echo esc_html__( 'Cancelled lane has no default.', 'computer-repair-shop' ); ?></span>
																<?php else : ?>
																	<select name="wcrb_stage_default[<?php echo esc_attr( $wcrb_stage_key ); ?>]" style="width:100%;">
																		<?php
																			$wcrb_has_option = false;
																			foreach ( $wcrb_active_rows as $wcrb_row ) {
																				if ( $wcrb_row->stage !== $wcrb_stage_key ) {
																					continue;
																				}
																				$wcrb_has_option = true;
																				$wcrb_selected   = ( isset( $wcrb_flow_defaults[ $wcrb_stage_key ] ) && $wcrb_flow_defaults[ $wcrb_stage_key ] === $wcrb_row->status_slug ) ? 'selected="selected"' : '';
																				echo '<option value="' . esc_attr( $wcrb_row->status_slug ) . '" ' . esc_attr( $wcrb_selected ) . '>' . esc_html( $wcrb_row->status_name ) . '</option>';
																			}
																			if ( ! $wcrb_has_option ) {
																				echo '<option value="">' . esc_html__( 'No active status in this column', 'computer-repair-shop' ) . '</option>';
																			}
																		?>
																	</select>
																<?php endif; ?>
															</td>
														</tr>
													<?php endforeach; ?>
													</tbody>
												</table>
												<p>
													<label for="wcrb_done_days"><?php echo esc_html__( 'Hide completed jobs from the Done column after (days):', 'computer-repair-shop' ); ?></label>
													<input type="number" min="0" step="1" id="wcrb_done_days" name="wcrb_done_days" value="<?php echo esc_attr( $wcrb_flow_done_days ); ?>" style="width:90px;" />
													<span class="help-text"><?php echo esc_html__( '0 = never hide.', 'computer-repair-shop' ); ?></span>
												</p>
												<input type="hidden" name="form_type" value="wcrb_repair_flow_form" />
												<?php wp_nonce_field( 'wcrb_repair_flow_nonce', 'wcrb_repair_flow_nonce_field' ); ?>
												<button class="button button-primary" type="submit"><?php echo esc_html__( 'Save Repair Flow', 'computer-repair-shop' ); ?></button>
											</form>
										</div>
									</div>

									<!-- RIGHT: Status settings (completed / cancelled) -->
									<div class="cell medium-6">
										<div class="wc-rb-grey-bg-box" style="height:100%;">
									<h2><?php esc_html_e( 'Status settings', 'computer-repair-shop' ); ?></h2>
									<div class="job_status_settings_msg"></div>

									<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".job_status_settings_msg">
										<?php
											$job_status_delivered = ( ! empty( get_option( 'wcrb_job_status_delivered' ) ) ) ? get_option( 'wcrb_job_status_delivered' ) : 'delivered';
											$job_status_cancelled = ( ! empty( get_option( 'wcrb_job_status_cancelled' ) ) ) ? get_option( 'wcrb_job_status_cancelled' ) : 'cancelled';
										?>
										<table class="form-table border">
											<tbody>
												<tr>
													<th scope="row">
														<label for="wcrb_job_status_delivered"><?php echo esc_html__( 'Job status to consider job completed', 'computer-repair-shop' ); ?></label>
													</th>
													<td>
														<select class="form-select" name="wcrb_job_status_delivered" id="wcrb_job_status_delivered">
														<?php
															$optionsGenerated = wc_generate_status_options( $job_status_delivered );
															echo wp_kses( $optionsGenerated, $allowedHTML );
														?>
														</select>
													</td>
												</tr>
												<tr>
													<th scope="row">
														<label for="wcrb_job_status_cancelled"><?php echo esc_html__( 'Job status to consider job cancelled', 'computer-repair-shop' ); ?></label>
													</th>
													<td>
														<select class="form-select" name="wcrb_job_status_cancelled" id="wcrb_job_status_cancelled">
														<?php
															$optionsGenerated = wc_generate_status_options( $job_status_cancelled );
															echo wp_kses( $optionsGenerated, $allowedHTML );
														?>
														</select>
													</td>
												</tr>
											</tbody>
										</table>
										
										<input type="hidden" name="form_action" value="wcrb_update_job_status_consideration" />
										<input type="hidden" name="form_type" value="wcrb_update_job_status_consideration" />
										<?php wp_nonce_field( 'wcrb_nonce_delivered_status', 'wcrb_nonce_delivered_status_field' ); ?>

										<button type="submit" class="button button-primary" data-type="rbssubmitdevices"><?php echo esc_html__( 'Update', 'computer-repair-shop' ); ?></button>
									</form>
								</div><!-- wc rb Devices /-->
									</div><!-- /RIGHT cell -->
								</div><!-- /grid-x -->

							</div><!-- tab 3 Ends -->

							<?php do_action( 'wc_rb_settings_tab_body' ); ?>

							<div class="tabs-panel team-wrap<?php echo esc_attr($class_activation); ?>" id="panel4" role="tabpanel" aria-hidden="false" 
							aria-labelledby="panel4-label">
								
								<div id="license_activation">
									<?php 
										$theOutPut = wc_rs_activation_form();
										$allowedHTML = wc_return_allowed_tags();
										echo wp_kses($theOutPut, $allowedHTML);
									?>
								</div><!-- Post Stuff/-->

							</div><!-- tab 4 Ends -->

							<div class="tabs-panel team-wrap" id="documentation" role="tabpanel" aria-hidden="false" 
							aria-labelledby="documentation-label">
								<h1><?php esc_html_e("Shortcodes", "computer-repair-shop"); ?></h1>
								<p><?php echo esc_html__( 'RepairBuddy WordPress Plugin provides various shortcodes to use in different pages. Just copy a shortcode you need and paste in a page to use it. Please check Page Setup for some default created pages.', 'computer-repair-shop' ); ?></p>
								
								<div class="documentation-section">
									<h2><?php echo esc_html__( 'Check Repair Status', 'computer-repair-shop' ); ?></h2>
								<p><?php echo esc_html__("To add check case status form create a page and insert shortcode", "computer-repair-shop"); ?></p>
								<pre>[wc_order_status_form]</pre></div>
									
								<div class="documentation-section">
									<h2><?php esc_html_e( 'Book Device / Book Service', 'computer-repair-shop'); ?></h2>
									<p><?php echo esc_html__("Book the service with brand, device, and service selection.", "computer-repair-shop"); ?></p>
									<p><?php echo esc_html__( 'New Booking Form', 'computer-repair-shop' ); ?></p>
									<pre>[wcrb_booking_system hidetypes="no" hidebrands="YES" hidedevices="YES" selectedtype="" selectedbrand="" selecteddevice="" show_popular="YES" selectedservice="" selectedtechnician_id="" hide_search="NO" groupedservices="NO" wcrb_book_warranty="NO" wcrb_warranty_label="Claim Warranty" search_input_label="" search_section_heading="" search_section_description="" enter_device_details_label=""]</pre>
									<p><?php echo esc_html__("Doesn't include device type or grouped services.", "computer-repair-shop"); ?></p>
									<pre>[wc_book_my_service]</pre>

									<p><?php echo esc_html__("Grouped services with device type, brands, devices.", "computer-repair-shop"); ?></p>
									<pre>[wc_book_type_grouped_service]</pre>

									<p><?php echo esc_html__("To add start new job by device on front end for loged in users only", "computer-repair-shop"); ?></p> 
									<pre>[wc_start_job_with_device]</pre></div>

								<div class="documentation-section">
									<h2><?php esc_html_e( 'Search and Book Device Box', 'computer-repair-shop'); ?></h2>
									<p><?php echo esc_html__( 'Provides you a search box to find and book devices.', 'computer-repair-shop' ); ?> </p>
									<pre>[wcrb_search_and_book placeholder="Find your smartphone, tablet or laptop..." show_button="yes" button_text="Find Device"]</pre>
								</div>

								<div class="documentation-section">
									<h2><?php esc_html_e( 'Get feedback on job page', 'computer-repair-shop'); ?></h2>
									<p><?php echo esc_html__( 'Using this shortcode you can get the feedback from customers on jobs you performed for them. For auto feedback request check reviews settings.', 'computer-repair-shop' ); ?> </p>
									<pre>[wc_get_order_feedback]</pre>
									<h2><?php esc_html_e( 'Display Reviews on Page', 'computer-repair-shop'); ?></h2>
									<p><?php echo esc_html__( 'Using the following shortcode you can display reviews in a page, widget or post. Columns 1, 2, 3', 'computer-repair-shop' ); ?> </p>
									<pre>[wcrb_display_reviews columns="2" hide_below_rating="3"]</pre>
								</div>

								<div class="documentation-section">
									<h2><?php esc_html_e( 'My Account Page', 'computer-repair-shop'); ?></h2>
									<p><?php echo esc_html__( 'Note: If you are using WooCommerce then WooCommerce My Account page can list Repair Orders and Request quote section, You do not need to add separate account page in that case.', 'computer-repair-shop' ); ?> </p>
									<p><?php echo esc_html__("To add user account page into front end create a page and use", "computer-repair-shop"); ?></p>
									<pre>[wc_cr_my_account]</pre>
								</div>	

								<div class="documentation-section">
									<h2><?php esc_html_e( 'For Warranty Claim', 'computer-repair-shop'); ?></h2>

									<p><?php echo esc_html__( "Warranty claim can be done for WooCommerce products or Devices.", "computer-repair-shop"); ?></p>

									<p><?php echo esc_html__("Following Shortcode let customers book their device for warranty claim. Doesn't require services to be included.", "computer-repair-shop"); ?></p>
									<pre>[wcrb_booking_system hidetypes="no" hidebrands="no" hidedevices="no" selectedtype="" selectedbrand="" selecteddevice="" show_popular="YES" selectedservice="" selectedtechnician_id="" hide_search="NO" groupedservices="no" wcrb_book_warranty="YES" wcrb_warranty_label="Claim Warranty" search_input_label="" search_section_heading="" search_section_description="" enter_device_details_label=""]</pre>

									<p><?php echo esc_html__("Classic Warranty Booking Form", "computer-repair-shop"); ?></p>
									<pre>[wc_book_my_warranty]</pre>
								</div>	
								
								<div class="documentation-section">
									<h2><?php esc_html_e( 'Simple Quote Form', 'computer-repair-shop'); ?></h2>
								<p><?php echo esc_html__("To add simple request quote form into front end use", "computer-repair-shop"); ?></p> 
								<pre>[wc_request_quote_form]</pre></div>

								<div class="documentation-section">
									<h2><?php esc_html_e( 'Services Page', 'computer-repair-shop'); ?></h2>
								<p><?php echo esc_html__("To populate services create a page and insert shortcode", "computer-repair-shop"); ?></p>
								<pre>[wc_list_services]</pre></div>

								<div class="documentation-section"><h2><?php esc_html_e( 'Parts Page', 'computer-repair-shop'); ?></h2>
								<p><?php echo esc_html__("To populate parts/products create a page and insert shortcode", "computer-repair-shop"); ?></p> 
								<pre>[wc_list_products]</pre></div>
							</div><!-- tab Documentation Ends -->

							<?php if ( ! defined( 'REPAIRBUDDY_WHITELABEL' ) ) : ?>
							<div class="tabs-panel team-wrap" id="addons" role="tabpanel" aria-hidden="false" 
							aria-labelledby="addons-label">
								<h1><?php esc_html_e("Addons", "computer-repair-shop"); ?></h1>
								<p><?php echo esc_html__( 'We have some addons which you can use to extend the features of your RepairBuddy WordPress Plugin.', 'computer-repair-shop' ); ?></p>
								
								<div class="theaddons-container grid-x grid-margin-x grid-container fluid">
									<?php if ( ! defined( 'RB_MS_VERSION' ) ) : ?>
									<div class="large-4 medium-4 medium-6 cell">
										<div class="documentation-section theaddon">
												<h2><?php echo esc_html__( 'MultiStore - RepairBuddy', 'computer-repair-shop' ); ?></h2>
											<p><?php echo esc_html__( "Multistore RepairBuddy addon extends your CRM with features to have more than one stores, filter jobs based on stores. Technicians can access jobs only they have access to, Managers can access only store they have access to. Invoices can also have address of selected store on that job and much more ...", "computer-repair-shop" ); ?></p>
											<a href="https://www.webfulcreations.com/products/multi-store-addon-repairbuddy/" class="button button-primary" target="_blank"><?php echo esc_html__( 'Learn More', 'computer-repair-shop' ); ?></a>
										</div>
									</div> <!-- Column Ends /-->
									<?php endif; ?>

									<?php if ( ! defined( 'RB_QB_VERSION' ) ) : ?>
									<div class="large-4 medium-4 medium-6 cell">
										<div class="documentation-section theaddon">
												<h2><?php echo esc_html__( 'QuickBooks Addon – RepairBuddy', 'computer-repair-shop' ); ?></h2>
											<p><?php echo esc_html__( "QuickBooks Addon – RepairBuddy is another great addon to expand features of your RepairBuddy supported website. Using QuickBooks addon you can easily fetch your customers from QuickBooks and also send invoices to QuickBooks from RepairBuddy. While you can manually send invoices to QuickBooks clicking button but also on status change automatically job can be sent to QuickBooks as invoice. ", "computer-repair-shop" ); ?></p>
											<a href="https://www.webfulcreations.com/products/quickbooks-addon-repairbuddy/" class="button button-primary" target="_blank"><?php echo esc_html__( 'Learn More', 'computer-repair-shop' ); ?></a>
										</div>
									</div> <!-- Column Ends /-->
									<?php endif; ?>

								</div><!-- End container /-->
									
							</div><!-- Addons Ends -->
							<?php endif; ?>

						</div><!-- tabs content ends -->
					</div>

                </div>
			
			</div><!-- Main Content Div Ends /-->
		</div><!-- Row Ends /-->
	</div>
<?php
}
	if ( ! function_exists( 'wc_cr_submit_currency_options' ) ) {
		function wc_cr_submit_currency_options() {
			global $wpdb;
			$values = array();

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => 'Unauthorized' ) );
				wp_die();
			}

			if ( ! isset( $_POST['wcrb_currency_setting_nonce_field'] ) || ! wp_verify_nonce( $_POST['wcrb_currency_setting_nonce_field'], 'wcrb_currency_setting_nonce' ) ) {
				$message = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
			} else {
				$wc_cr_selected_currency 	= ( ! isset( $_POST['wc_cr_selected_currency'] ) ) ? 'USD' : sanitize_text_field( $_POST['wc_cr_selected_currency'] );
				$wc_cr_currency_position 	= ( ! isset( $_POST['wc_cr_currency_position'] ) ) ? 'left' : sanitize_text_field( $_POST['wc_cr_currency_position'] );
				$wc_cr_thousand_separator 	= ( ! isset( $_POST['wc_cr_thousand_separator'] ) ) ? ',' : wp_filter_nohtml_kses( $_POST['wc_cr_thousand_separator'] );
				$wc_cr_decimal_separator 	= ( ! isset( $_POST['wc_cr_decimal_separator'] ) ) ? '.' : wp_filter_nohtml_kses( $_POST['wc_cr_decimal_separator'] );
				$wc_cr_number_of_decimals	= ( ! isset( $_POST['wc_cr_number_of_decimals'] ) ) ? '0' : sanitize_text_field( $_POST['wc_cr_number_of_decimals'] );

				update_option( 'wc_cr_selected_currency', $wc_cr_selected_currency );
				update_option( 'wc_cr_currency_position', $wc_cr_currency_position );
				update_option( 'wc_cr_thousand_separator', $wc_cr_thousand_separator );
				update_option( 'wc_cr_decimal_separator', $wc_cr_decimal_separator );
				update_option( 'wc_cr_number_of_decimals', $wc_cr_number_of_decimals );

				$message = esc_html__( 'Settings saved!', 'computer-repair-shop' );
			}
			$values['message'] = $message;
			$values['success'] = '';

			wp_send_json( $values );
			wp_die();
		}
		add_action( 'wp_ajax_wc_cr_submit_currency_options', 'wc_cr_submit_currency_options' );
	}

	/**
	 * Save the shop-wide label printer list.
	 *
	 * Deliberately NOT part of the Pro-gated report settings handler so label
	 * printing keeps working on installs without the Pro plugin.
	 */
	if ( ! function_exists( 'wcrb_save_label_printers' ) ) {
		function wcrb_save_label_printers() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json( array( 'message' => esc_html__( 'Unauthorized', 'computer-repair-shop' ), 'success' => '' ) );
				wp_die();
			}

			if ( ! isset( $_POST['wcrb_label_printers_nonce_field'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wcrb_label_printers_nonce_field'] ) ), 'wcrb_label_printers_nonce' ) ) {
				wp_send_json( array( 'message' => esc_html__( 'Something is wrong with your submission!', 'computer-repair-shop' ), 'success' => '' ) );
				wp_die();
			}

			$ids     = ( isset( $_POST['wcrb_printer_id'] ) && is_array( $_POST['wcrb_printer_id'] ) ) ? wp_unslash( $_POST['wcrb_printer_id'] ) : array();
			$names   = ( isset( $_POST['wcrb_printer_name'] ) && is_array( $_POST['wcrb_printer_name'] ) ) ? wp_unslash( $_POST['wcrb_printer_name'] ) : array();
			$widths  = ( isset( $_POST['wcrb_printer_width'] ) && is_array( $_POST['wcrb_printer_width'] ) ) ? wp_unslash( $_POST['wcrb_printer_width'] ) : array();
			$heights = ( isset( $_POST['wcrb_printer_height'] ) && is_array( $_POST['wcrb_printer_height'] ) ) ? wp_unslash( $_POST['wcrb_printer_height'] ) : array();

			$printers = array();

			foreach ( $names as $index => $name ) {
				$name = sanitize_text_field( $name );
				if ( '' === $name ) {
					continue;
				}

				$printer_id = isset( $ids[ $index ] ) ? sanitize_key( $ids[ $index ] ) : '';
				if ( '' === $printer_id ) {
					// sanitize_key() keeps dashes, so a title slug makes readable ids.
					$printer_id = sanitize_key( sanitize_title( $name ) );
				}

				// Never let a duplicate id overwrite an earlier printer.
				if ( '' === $printer_id || isset( $printers[ $printer_id ] ) ) {
					$suffix = 2;
					$base   = ( '' === $printer_id ) ? 'printer' : $printer_id;
					while ( isset( $printers[ $base . '_' . $suffix ] ) ) {
						$suffix++;
					}
					$printer_id = $base . '_' . $suffix;
				}

				$width  = isset( $widths[ $index ] ) ? (float) $widths[ $index ] : 3;
				$height = isset( $heights[ $index ] ) ? (float) $heights[ $index ] : 2;

				$printers[ $printer_id ] = array(
					'name'   => $name,
					'width'  => ( $width > 0 ) ? $width : 3,
					'height' => ( $height > 0 ) ? $height : 2,
				);
			}

			if ( empty( $printers ) ) {
				// Fall back to the built-in presets.
				delete_option( 'wcrb_label_printers' );
			} else {
				update_option( 'wcrb_label_printers', $printers );
			}

			wp_send_json( array( 'message' => esc_html__( 'Settings saved!', 'computer-repair-shop' ), 'success' => 'YES' ) );
			wp_die();
		}
		add_action( 'wp_ajax_wcrb_save_label_printers', 'wcrb_save_label_printers' );
	}

	if ( ! function_exists( 'wc_rep_shop_report_labels_submission' ) ) {
		function wc_rep_shop_report_labels_submission() {
			global $wpdb;

			if ( ! wc_rs_license_state() ) {
				$values['message'] = esc_html__( 'Pro feature! Plugin activation required.', 'computer-repair-shop' );
				$values['success'] = '';
				wp_send_json( $values );
				wp_die();
			}

			if ( ! isset( $_POST['wcrb_report_setting_nonce_field'] ) || ! wp_verify_nonce( $_POST['wcrb_report_setting_nonce_field'], 'wcrb_report_setting_nonce' ) ) {
				$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
			} else {

				$wc_repair_order_print_size = ( ! isset( $_POST['wc_repair_order_print_size'] ) ) ? '' : sanitize_text_field( $_POST['wc_repair_order_print_size'] );
				$repair_order_type			= ( ! isset( $_POST['repair_order_type'] ) ) ? '' : sanitize_text_field( $_POST['repair_order_type'] );
				$wb_rb_invoice_type			= ( ! isset( $_POST['wb_rb_invoice_type'] ) ) ? '' : sanitize_text_field( $_POST['wb_rb_invoice_type'] );
				$wcrb_invoice_disclaimer	= ( ! isset( $_POST['wcrb_invoice_disclaimer'] ) ) ? '' : wp_kses_post( $_POST['wcrb_invoice_disclaimer'] );

				$_pickupdate		= ( ! isset( $_POST['pickupdate'] ) ) ? '' : sanitize_text_field( $_POST['pickupdate'] );
				$_deliverydate		= ( ! isset( $_POST['deliverydate'] ) ) ? '' : sanitize_text_field( $_POST['deliverydate'] );
				$_nextservicedate   = ( ! isset( $_POST['nextservicedate'] ) ) ? '' : sanitize_text_field( $_POST['nextservicedate'] );

				$business_terms				= ( ! isset( $_POST['business_terms'] ) ) ? "" : sanitize_text_field($_POST['business_terms']);
				$wc_rb_cr_display_add_on_ro = ( ! isset( $_POST['wc_rb_cr_display_add_on_ro'] ) ) ? '' : sanitize_text_field( $_POST['wc_rb_cr_display_add_on_ro'] );
				$wcrb_add_invoice_qr_code   = ( ! isset( $_POST['wcrb_add_invoice_qr_code'] ) || empty( $_POST['wcrb_add_invoice_qr_code'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_add_invoice_qr_code'] );
				$wcrb_disable_payments_on_invoice = ( ! isset( $_POST['wcrb_disable_payments_on_invoice'] ) || empty( $_POST['wcrb_disable_payments_on_invoice'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_disable_payments_on_invoice'] );
				$wcrb_disable_signatures_on_invoice = ( ! isset( $_POST['wcrb_disable_signatures_on_invoice'] ) || empty( $_POST['wcrb_disable_signatures_on_invoice'] ) ) ? '' : sanitize_text_field( $_POST['wcrb_disable_signatures_on_invoice'] );
				$wc_rb_cr_display_add_on_ro_cu = ( ! isset( $_POST['wc_rb_cr_display_add_on_ro_cu'] ) ) ? '' : sanitize_text_field( $_POST['wc_rb_cr_display_add_on_ro_cu'] );
				$wc_rb_ro_thanks_msg		= ( ! isset( $_POST['wc_rb_ro_thanks_msg'] ) ) ? '' : sanitize_text_field( $_POST['wc_rb_ro_thanks_msg'] );
				$wc_rb_io_thanks_msg		= ( ! isset( $_POST['wc_rb_io_thanks_msg'] ) ) ? '' : sanitize_text_field( $_POST['wc_rb_io_thanks_msg'] );
				
				update_option( 'show_pickupdate', $_pickupdate );
				update_option( 'show_deliverydate', $_deliverydate );
				update_option( 'show_nextservicedate', $_nextservicedate );

				update_option( 'wcrb_invoice_disclaimer', $wcrb_invoice_disclaimer );
				update_option( 'wcrb_disable_signatures_on_invoice', $wcrb_disable_signatures_on_invoice );
				update_option( 'wb_rb_invoice_type', $wb_rb_invoice_type );
				update_option( 'wc_repair_order_print_size', $wc_repair_order_print_size);
				update_option( 'repair_order_type', $repair_order_type );
				update_option( 'wc_business_terms', $business_terms);
				update_option( 'wc_rb_ro_thanks_msg', $wc_rb_ro_thanks_msg );
				update_option( 'wc_rb_io_thanks_msg', $wc_rb_io_thanks_msg );
				update_option( 'does_this_workd', 'yes worked' );
				update_option( 'wcrb_add_invoice_qr_code', $wcrb_add_invoice_qr_code );
				update_option( 'wcrb_disable_payments_on_invoice', $wcrb_disable_payments_on_invoice );
				update_option( 'wc_rb_cr_display_add_on_ro', $wc_rb_cr_display_add_on_ro);
				update_option( 'wc_rb_cr_display_add_on_ro_cu', $wc_rb_cr_display_add_on_ro_cu);

				$message = esc_html__( 'Settings saved!', 'computer-repair-shop' );
			}
			$values['message'] = $message;
			$values['success'] = '';

			wp_send_json( $values );
			wp_die();
		}
		add_action( 'wp_ajax_wc_rep_shop_report_labels_submission', 'wc_rep_shop_report_labels_submission' );
	}

	//Function to save data. 
	if ( ! function_exists( 'wc_rep_shop_settings_submission' ) ) :
		function wc_rep_shop_settings_submission() { 
			global $wpdb; //to use database functions inside function.
			$values = array();

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'message' => 'Unauthorized' ) );
				wp_die();
			}


			if ( ! isset( $_POST['wcrb_main_setting_nonce_field'] ) || ! wp_verify_nonce( $_POST['wcrb_main_setting_nonce_field'], 'wcrb_main_setting_nonce' ) ) {
					$message = esc_html__("Something is wrong with your submission!", "computer-repair-shop");
			} else {
				$wcrb_disable_statuscheck_serial = ! isset( $_POST['wcrb_disable_statuscheck_serial'] ) ? "" : 	sanitize_text_field( $_POST['wcrb_disable_statuscheck_serial'] );
				$wcrb_next_service_date 		 = ! isset( $_POST['wcrb_next_service_date'] ) ? "" : 	sanitize_text_field( $_POST['wcrb_next_service_date'] );
				$wc_enable_woo_products 	 	 = ! isset( $_POST['wc_enable_woo_products'] ) ? "" : 	sanitize_text_field($_POST['wc_enable_woo_products']);
				$wc_job_status_cr_notice 	 	 = ! isset($_POST['wc_job_status_cr_notice'])? "" : 	sanitize_text_field($_POST['wc_job_status_cr_notice']);

				$wcrb_attach_pdf_in_customer_emails = ! isset($_POST['wcrb_attach_pdf_in_customer_emails'])? "" : 	sanitize_text_field($_POST['wcrb_attach_pdf_in_customer_emails']);

				// Weekly report email: ticked posts 'on', unticked posts nothing.
				$wcrb_weekly_report_email 		 = ! isset( $_POST['wcrb_weekly_report_email'] ) ? "" : sanitize_text_field( $_POST['wcrb_weekly_report_email'] );

				$menu_name					 	 = ( ! isset($_POST['menu_name'])) ? "" : sanitize_text_field($_POST['menu_name']);
				$wc_rb_business_name		 	 = ( ! isset($_POST['wc_rb_business_name'])) ? "" : 	sanitize_text_field($_POST['wc_rb_business_name']);
				$wc_rb_business_phone		 	 = ( ! isset($_POST['wc_rb_business_phone'])) ? "" : 	sanitize_text_field($_POST['wc_rb_business_phone']);
				$wc_rb_business_address		 	 = ( ! isset($_POST['wc_rb_business_address'])) ? "" : sanitize_text_field($_POST['wc_rb_business_address']);
				$computer_repair_logo		 	 = ( ! isset($_POST['computer_repair_logo'])) ? "" : 	esc_url_raw($_POST['computer_repair_logo']);
				$computer_repair_email		 	 = ( ! isset($_POST['computer_repair_email'])) ? "" :  sanitize_email($_POST['computer_repair_email']);
				$wc_rb_gdpr_acceptance 	 	 	 = ( !isset( $_POST['wc_rb_gdpr_acceptance'] ) ) ? "" : sanitize_text_field( $_POST['wc_rb_gdpr_acceptance'] );
				$wc_rb_gdpr_acceptance_link  	 = ( ! isset($_POST['wc_rb_gdpr_acceptance_link'])) ? "" : 	esc_url_raw($_POST['wc_rb_gdpr_acceptance_link']);
				$wc_rb_gdpr_acceptance_link_label = ( ! isset($_POST['wc_rb_gdpr_acceptance_link_label'])) ? "" : 	sanitize_text_field($_POST['wc_rb_gdpr_acceptance_link_label']);
				$wc_primary_country				 = ( ! isset($_POST['wc_primary_country'])) ? "" : 	sanitize_text_field($_POST['wc_primary_country']);
				$wcrb_default_customer			 = ( ! isset( $_POST['wcrb_default_customer'] ) ) ? "" : 	sanitize_text_field( $_POST['wcrb_default_customer'] );
				// Unticked checkboxes are not posted at all, so this must be a plain isset test.
				$wcrb_walkin_customer_devices	 = ( ! isset( $_POST['wcrb_walkin_customer_devices'] ) ) ? "" : sanitize_text_field( $_POST['wcrb_walkin_customer_devices'] );
				$wcrb_default_technician			 = ( ! isset( $_POST['wcrb_default_technician'] ) ) ? "" : 	sanitize_text_field( $_POST['wcrb_default_technician'] );
				$case_number_prefix 			 = ( ! isset($_POST['case_number_prefix'])) ? "" : 	sanitize_text_field($_POST['case_number_prefix']);
				$case_number_length				 = ( ! isset($_POST['case_number_length'])) ? "" : 	sanitize_text_field($_POST['case_number_length']);

				update_option( 'wcrb_next_service_date', $wcrb_next_service_date );
				update_option( 'wcrb_disable_statuscheck_serial', $wcrb_disable_statuscheck_serial );
				update_option('wc_enable_woo_products', 	$wc_enable_woo_products);// Enable Woo Prouducts Replace Parts
				update_option('menu_name_p', 				$menu_name);
				update_option('wc_rb_business_name', 		$wc_rb_business_name);
				update_option('wc_rb_business_phone', 		$wc_rb_business_phone);
				update_option('wc_rb_business_address', 	$wc_rb_business_address);
				update_option("computer_repair_logo", 		$computer_repair_logo);
				update_option( 'wc_rb_gdpr_acceptance', 	 $wc_rb_gdpr_acceptance );
				update_option( 'wc_rb_gdpr_acceptance_link', $wc_rb_gdpr_acceptance_link );
				update_option( 'wc_rb_gdpr_acceptance_link_label', $wc_rb_gdpr_acceptance_link_label );
				update_option("computer_repair_email", 		$computer_repair_email);
				
				//update_option('wc_add_admin_to_technician', strip_tags($_POST['add_admin_to_technician']));
				update_option( 'wcrb_attach_pdf_in_customer_emails', 	$wcrb_attach_pdf_in_customer_emails );
				update_option( 'wc_job_status_cr_notice', 	$wc_job_status_cr_notice );
				update_option( 'wcrb_weekly_report_email', 	$wcrb_weekly_report_email );
				// Schedule/unschedule the Friday email to match the new setting.
				if ( class_exists( 'WCRB_WEEKLY_ANALYTICS' ) ) {
					WCRB_WEEKLY_ANALYTICS::reschedule( $wcrb_weekly_report_email );
				}
				update_option( 'wc_primary_country', 		$wc_primary_country);
				update_option( 'wcrb_default_customer', 	$wcrb_default_customer );
				update_option( 'wcrb_walkin_customer_devices', $wcrb_walkin_customer_devices );
				update_option( 'wcrb_default_technician', 	$wcrb_default_technician );
				update_option( 'case_number_prefix', 		$case_number_prefix);
				update_option( 'case_number_length', 		$case_number_length);
				
				$message = esc_html__( 'Settings saved!', 'computer-repair-shop' );
			}
			$values['message'] = $message;
			$values['success'] = '';

			wp_send_json( $values );
			wp_die();
		}//End of wc_rep_shop_settings_submission()
		add_action( 'wp_ajax_wc_rep_shop_settings_submission', 'wc_rep_shop_settings_submission' );
	endif;

	if(!function_exists("wc_main_settings_saved")):
		function wc_main_settings_saved() {
			$content = '<div class="updated">';
			$content .= '<p>' . esc_html__( 'Settings saved!', 'computer-repair-shop' ) . '</p>';
			$content .= '</div>';

			echo wp_kses_post( $content );	
		}
	endif;