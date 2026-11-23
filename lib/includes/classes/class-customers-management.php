<?php
/**
 * Customers Management
 * RepairBuddy customers management options
 *
 * @package computer-repair-shop
 * @version 4.1111
 */

defined( 'ABSPATH' ) || exit;

class WCRB_CUSTOMERS_MANAGEMENT {

    private static $instance = NULL;
    private $TABID = "wcrb_customersmanagement_options";
    private $success_class = 'customersmanagement_options_msg';

    static public function getInstance() {
        if ( self::$instance === NULL )
            self::$instance = new self();
        return self::$instance;
    }

    function __construct() {
        add_action( 'wc_rb_settings_tab_menu_item', [ $this, 'add_tab_in_settings_menu' ], 10, 2 );
        add_action( 'wc_rb_settings_tab_body', [ $this, 'add_tab_in_settings_body' ], 10, 2 );
        add_action( 'wp_ajax_wcrb_update_customersmanagement', [ $this, 'wcrb_update_settings' ] );
    }

    function add_tab_in_settings_menu() {
        $active = '';
        $menu_output = '<li class="tabs-title' . esc_attr($active) . '" role="presentation">';
        $menu_output .= '<a href="#' . esc_attr( $this->TABID ) . '" role="tab" aria-controls="' . esc_attr( $this->TABID ) . '" aria-selected="true" id="' . esc_attr( $this->TABID ) . '-label">';
        $menu_output .= '<h2>' . esc_html__( 'Customer Options', 'computer-repair-shop' ) . '</h2>';
        $menu_output .= '</a>';
        $menu_output .= '</li>';
        echo wp_kses_post( $menu_output );
    }

    function add_tab_in_settings_body() {
        $active = '';
        $setting_body = '<div class="tabs-panel team-wrap' . esc_attr( $active ) . '" 
        id="' . esc_attr( $this->TABID ) . '" 
        role="tabpanel" 
        aria-hidden="true" 
        aria-labelledby="' . esc_attr( $this->TABID ) . '-label">';

        $setting_body .= '<div class="wc-rb-manage-devices">';
        $setting_body .= '<h2>' . esc_html__( 'Customer Options', 'computer-repair-shop' ) . '</h2>';
        $setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".' . esc_html( $this->success_class ) . '">';

        // Default Customer Fields
        $setting_body .= '<div class="wc-rb-payment-methods">';
        $setting_body .= '<h3>' . esc_html__( 'Default Customer Fields', 'computer-repair-shop' ) . '</h3>';
        $setting_body .= '<div class="wcrb_default_customer_fields_wrap clearfix">';
        $setting_body .= '<table class="form-table border"><tbody>';

        $counter = 0;
        $_default_fields = $this->get_default_customer_fields();

        foreach( $_default_fields as $_key => $_field ) {
            $_id = $_key;
            $_label = $_field['label'];
            $_placeholder = $_field['placeholder'];
            $_order = $_field['order'];
            $_visibility = $_field['visibility'];
            $_required = $_field['required'];
            $_type = $_field['type'];

            $setting_body .= '<tr class="wcrb_repater_field">';
            
            // Label
            $setting_body .= '<td class="field_label">';
            $setting_body .= '<label>' . esc_html__( 'Label', 'computer-repair-shop' );
            $setting_body .= '<input type="text" name="default_options[' . $_key . '][label]" value="' . esc_attr( $_label ) . '" class="form-control">';
            $setting_body .= '</label>';
            $setting_body .= '</td>';
            
            // Placeholder
            $setting_body .= '<td class="field_placeholder">';
            $setting_body .= '<label>' . esc_html__( 'Placeholder', 'computer-repair-shop' );
            $setting_body .= '<input type="text" name="default_options[' . $_key . '][placeholder]" value="' . esc_attr( $_placeholder ) . '" class="form-control">';
            $setting_body .= '</label>';
            $setting_body .= '</td>';
            
            // Order
            $setting_body .= '<td class="field_order" style="width:100px;">';
            $setting_body .= '<label>' . esc_html__( 'Order', 'computer-repair-shop' );
            $setting_body .= '<input type="number" name="default_options[' . $_key . '][order]" value="' . esc_attr( $_order ) . '" class="form-control">';
            $setting_body .= '</label>';
            $setting_body .= '</td>';
            
            // Visibility
            $setting_body .= '<td class="field_visibility">';
            $setting_body .= '<label>' . esc_html__( 'Visibility', 'computer-repair-shop' );
            $setting_body .= '<select name="default_options[' . $_key . '][visibility]" class="form-control">';
            $setting_body .= '<option ' . selected( $_visibility, 'customer', false ) . ' value="customer">' . esc_html__( 'Customer & Staff', 'computer-repair-shop' ) . '</option>';

            if ( $_key != 'firstName' && $_key != 'userEmail' ) : 
            $setting_body .= '<option ' . selected( $_visibility, 'staff', false ) . ' value="staff">' . esc_html__( 'Staff', 'computer-repair-shop' ) . '</option>';
            $setting_body .= '<option ' . selected( $_visibility, 'disable', false ) . ' value="disable">' . esc_html__( 'Disable', 'computer-repair-shop' ) . '</option>';
            endif;
            $setting_body .= '</select>';
            $setting_body .= '</label>';
            $setting_body .= '</td>';
            
            // Required
            $setting_body .= '<td class="field_required">';
            $setting_body .= '<label>' . esc_html__( 'Required', 'computer-repair-shop' );
            $setting_body .= '<select name="default_options[' . $_key . '][required]" class="form-control">';
            $setting_body .= '<option ' . selected( $_required, 'required', false ) . ' value="required">' . esc_html__( 'Required', 'computer-repair-shop' ) . '</option>';
            if ( $_key != 'firstName' ) : 
                $setting_body .= '<option ' . selected( $_required, 'optional', false ) . ' value="optional">' . esc_html__( 'Optional', 'computer-repair-shop' ) . '</option>';
            endif;
            $setting_body .= '</select>';
            $setting_body .= '</label>';
            $setting_body .= '</td>';
            
            // Type
            $setting_body .= '<td class="field_type">';
            $setting_body .= '<label>' . esc_html__( 'Field Type', 'computer-repair-shop' );
            $setting_body .= $this->generate_field_options( 'default_options[' . $_key . '][type]', $_type );
            $setting_body .= '</label>';
            $setting_body .= '</td>';
            
            $setting_body .= '</tr>';
            $counter++;
        }
        
        $setting_body .= '</tbody></table>';
        $setting_body .= '</div>';
        $setting_body .= '</div>';

        // Additional Customer Fields
        $setting_body .= '<div class="wc-rb-grey-bg-box">';
        $setting_body .= '<h3>' . esc_html__( 'Additional Customer Fields', 'computer-repair-shop' ) . '</h3>';
        
        if ( ! wc_rs_license_state() ) {
            $setting_body .= wcrb_pro_required_notice();
        } else {
            $setting_body .= '<div class="wcrb_additional_customer_fields_wrap clearfix">';
            $setting_body .= '<table class="form-table border"><tbody>';
            
            $_saved_additional_fields = get_option( 'wcrb_saved_additional_customer_fields' );
            
            if ( ! empty( $_saved_additional_fields ) && is_array( $_saved_additional_fields ) ) {
                $row_counter = 0;
                foreach( $_saved_additional_fields as $field_id => $field_data ) {
                    $is_first_row = ( $row_counter === 0 );
                    $row_class = $is_first_row ? 'wcrb_original_customer_field wcrb_repater_field' : 'wcrb_repater_field';
                    $delete_button = $is_first_row ? '' : '<a class="delme delmecustomerextrafield" href="#" title="Remove row"><span class="dashicons dashicons-trash"></span></a>';
                    
                    $setting_body .= '<tr class="' . esc_attr( $row_class ) . '">';
                    $setting_body .= '<td class="field_label">' . $delete_button;
                    $setting_body .= '<label>' . esc_html__( 'Label', 'computer-repair-shop' );
                    $setting_body .= '<input type="text" name="field_label[]" value="' . esc_attr( $field_data['label'] ) . '" class="form-control">';
                    $setting_body .= '</label>';
                    $setting_body .= '</td>';
                    
                    $setting_body .= '<td class="field_placeholder">';
                    $setting_body .= '<label>' . esc_html__( 'Placeholder', 'computer-repair-shop' );
                    $setting_body .= '<input type="text" name="field_placeholder[]" value="' . esc_attr( $field_data['placeholder'] ) . '" class="form-control">';
                    $setting_body .= '</label>';
                    $setting_body .= '</td>';
                    
                    $setting_body .= '<td class="field_order" style="width:100px;">';
                    $setting_body .= '<label>' . esc_html__( 'Order', 'computer-repair-shop' );
                    $setting_body .= '<input type="number" name="field_order[]" value="' . esc_attr( $field_data['order'] ) . '" class="form-control">';
                    $setting_body .= '</label>';
                    $setting_body .= '</td>';
                    
                    $setting_body .= '<td class="field_visibility">';
                    $setting_body .= '<label>' . esc_html__( 'Visibility', 'computer-repair-shop' );
                    $setting_body .= '<select name="field_visibility[]" class="form-control">';
                    $setting_body .= '<option ' . selected( $field_data['visibility'], 'customer', false ) . ' value="customer">' . esc_html__( 'Customer & Staff', 'computer-repair-shop' ) . '</option>';
                    $setting_body .= '<option ' . selected( $field_data['visibility'], 'staff', false ) . ' value="staff">' . esc_html__( 'Staff', 'computer-repair-shop' ) . '</option>';
                    $setting_body .= '<option ' . selected( $field_data['visibility'], 'disable', false ) . ' value="disable">' . esc_html__( 'Disable', 'computer-repair-shop' ) . '</option>';
                    $setting_body .= '</select>';
                    $setting_body .= '</label>';
                    $setting_body .= '</td>';
                    
                    $setting_body .= '<td class="field_required">';
                    $setting_body .= '<label>' . esc_html__( 'Required', 'computer-repair-shop' );
                    $setting_body .= '<select name="field_required[]" class="form-control">';
                    $setting_body .= '<option ' . selected( $field_data['required'], 'required', false ) . ' value="required">' . esc_html__( 'Required', 'computer-repair-shop' ) . '</option>';
                    $setting_body .= '<option ' . selected( $field_data['required'], 'optional', false ) . ' value="optional">' . esc_html__( 'Optional', 'computer-repair-shop' ) . '</option>';
                    $setting_body .= '</select>';
                    $setting_body .= '</label>';
                    $setting_body .= '</td>';
                    
                    $setting_body .= '<td class="field_type">';
                    $setting_body .= '<label>' . esc_html__( 'Field Type', 'computer-repair-shop' );
                    $setting_body .= $this->generate_field_options( 'field_type[]', $field_data['type'] );
                    $setting_body .= '</label>';
                    $setting_body .= '<input type="hidden" name="customer_additional_field_id[]" value="' . esc_attr( $field_id ) . '" />';
                    $setting_body .= '</td>';
                    $setting_body .= '</tr>';
                    
                    $row_counter++;
                }
            } else {
                // First row (template) - NO delete button
                $setting_body .= '<tr class="wcrb_original_customer_field wcrb_repater_field">';
                $setting_body .= '<td class="field_label">';
                $setting_body .= '<label>' . esc_html__( 'Label', 'computer-repair-shop' );
                $setting_body .= '<input type="text" name="field_label[]" value="" class="form-control">';
                $setting_body .= '</label>';
                $setting_body .= '</td>';
                
                $setting_body .= '<td class="field_placeholder">';
                $setting_body .= '<label>' . esc_html__( 'Placeholder', 'computer-repair-shop' );
                $setting_body .= '<input type="text" name="field_placeholder[]" value="" class="form-control">';
                $setting_body .= '</label>';
                $setting_body .= '</td>';
                
                $setting_body .= '<td class="field_order" style="width:100px;">';
                $setting_body .= '<label>' . esc_html__( 'Order', 'computer-repair-shop' );
                $setting_body .= '<input type="number" name="field_order[]" value="1" class="form-control">';
                $setting_body .= '</label>';
                $setting_body .= '</td>';
                
                $setting_body .= '<td class="field_visibility">';
                $setting_body .= '<label>' . esc_html__( 'Visibility', 'computer-repair-shop' );
                $setting_body .= '<select name="field_visibility[]" class="form-control">';
                $setting_body .= '<option selected="selected" value="customer">' . esc_html__( 'Customer & Staff', 'computer-repair-shop' ) . '</option>';
                $setting_body .= '<option value="staff">' . esc_html__( 'Staff', 'computer-repair-shop' ) . '</option>';
                $setting_body .= '<option value="disable">' . esc_html__( 'Disable', 'computer-repair-shop' ) . '</option>';
                $setting_body .= '</select>';
                $setting_body .= '</label>';
                $setting_body .= '</td>';
                
                $setting_body .= '<td class="field_required">';
                $setting_body .= '<label>' . esc_html__( 'Required', 'computer-repair-shop' );
                $setting_body .= '<select name="field_required[]" class="form-control">';
                $setting_body .= '<option selected="selected" value="required">' . esc_html__( 'Required', 'computer-repair-shop' ) . '</option>';
                $setting_body .= '<option value="optional">' . esc_html__( 'Optional', 'computer-repair-shop' ) . '</option>';
                $setting_body .= '</select>';
                $setting_body .= '</label>';
                $setting_body .= '</td>';
                
                $setting_body .= '<td class="field_type">';
                $setting_body .= '<label>' . esc_html__( 'Field Type', 'computer-repair-shop' );
                $setting_body .= $this->generate_field_options( 'field_type[]', '' );
                $setting_body .= '</label>';
                $setting_body .= '<input type="hidden" name="customer_additional_field_id[]" value="" />';
                $setting_body .= '</td>';
                $setting_body .= '</tr>';
            }
            
            $setting_body .= '</tbody></table>';
            $setting_body .= '<a href="#" class="button-primary alignright addcustomerextrafield">' . esc_html__( 'Add Customer Field', 'computer-repair-shop' ) . '</a>';
            $setting_body .= '</div>';
        }
        
        $setting_body .= '</div>';

        // Form submission
        $setting_body .= '<div class="text-right mt-4">';
        $setting_body .= '<input type="hidden" name="form_type" value="wcrb_update_settings_form" />';
        $setting_body .= '<input type="hidden" name="form_action" value="wcrb_update_customersmanagement" />';
        $setting_body .= wp_nonce_field( 'wcrb_nonce_appointment_options', 'wcrb_nonce_appointment_options_field', true, false );
        $setting_body .= '<button type="submit" class="button button-primary" data-type="rbssubmitdevices">' . esc_html__( 'Update Customer Settings', 'computer-repair-shop' ) . '</button>';
        $setting_body .= '</div>';

        $setting_body .= '</form>';
        $setting_body .= '<div class="' . esc_html( $this->success_class ) . '"></div>';
        $setting_body .= '</div>';
        $setting_body .= '</div>';

        $allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
        echo wp_kses( $setting_body, $allowedHTML );
    }

    function wcrb_update_settings() {
        $message = '';
        $success = 'NO';

        $form_type = ( isset( $_POST['form_type'] ) ) ? sanitize_text_field( $_POST['form_type'] ) : '';
                
        if ( 
            isset( $_POST['wcrb_nonce_appointment_options_field'] ) 
            && wp_verify_nonce( $_POST['wcrb_nonce_appointment_options_field'], 'wcrb_nonce_appointment_options' ) 
            && $form_type == 'wcrb_update_settings_form' ) {

            // 1. Save default customer fields
            if ( isset( $_POST['default_options'] ) && is_array( $_POST['default_options'] ) ) {
                $default_fields = array();
                
                foreach ( $_POST['default_options'] as $field_key => $field_data ) {
                    if ( ! isset( $field_data['label'] ) || empty( trim( $field_data['label'] ) ) ) {
                        continue;
                    }
                    
                    $default_fields[$field_key] = array(
                        'label'       => isset( $field_data['label'] ) ? sanitize_text_field( $field_data['label'] ) : '',
                        'placeholder' => isset( $field_data['placeholder'] ) ? sanitize_text_field( $field_data['placeholder'] ) : '',
                        'order'       => isset( $field_data['order'] ) ? absint( $field_data['order'] ) : 1,
                        'type'        => isset( $field_data['type'] ) ? sanitize_text_field( $field_data['type'] ) : 'text',
                        'visibility'  => isset( $field_data['visibility'] ) ? sanitize_text_field( $field_data['visibility'] ) : 'customer',
                        'required'    => isset( $field_data['required'] ) ? sanitize_text_field( $field_data['required'] ) : 'optional',
                        'key'         => $field_key
                    );
                }
                
                // Sort fields by order
                uasort( $default_fields, function( $a, $b ) {
                    return $a['order'] <=> $b['order'];
                } );
                
                update_option( 'wcrb_customer_default_fields', $default_fields );
                update_option( 'wcrb_customer_field_keys', array_keys( $default_fields ) );
            }

            // 2. Save additional customer fields
            $additional_fields = array();
            
            if ( isset( $_POST['field_label'] ) && is_array( $_POST['field_label'] ) ) {
                foreach ( $_POST['field_label'] as $index => $label ) {
                    if ( empty( trim( $label ) ) ) {
                        continue;
                    }
                    
                    $field_id = isset( $_POST['customer_additional_field_id'][$index] ) 
                        ? sanitize_text_field( $_POST['customer_additional_field_id'][$index] ) 
                        : 'customer_field_' . uniqid();
                    
                    if ( empty( $field_id ) ) {
                        $field_id = 'customer_field_' . uniqid();
                    }
                    
                    $additional_fields[$field_id] = array(
                        'label'       => sanitize_text_field( $label ),
                        'placeholder' => isset( $_POST['field_placeholder'][$index] ) 
                            ? sanitize_text_field( $_POST['field_placeholder'][$index] ) 
                            : '',
                        'order'       => isset( $_POST['field_order'][$index] ) 
                            ? absint( $_POST['field_order'][$index] ) 
                            : ( $index + 1 ),
                        'visibility'  => isset( $_POST['field_visibility'][$index] ) 
                            ? sanitize_text_field( $_POST['field_visibility'][$index] ) 
                            : 'customer',
                        'required'    => isset( $_POST['field_required'][$index] ) 
                            ? sanitize_text_field( $_POST['field_required'][$index] ) 
                            : 'required',
                        'type'        => isset( $_POST['field_type'][$index] ) 
                            ? sanitize_text_field( $_POST['field_type'][$index] ) 
                            : 'text',
                        'created'     => current_time( 'mysql' ),
                        'active'      => true
                    );
                }
                
                // Sort by order
                uasort( $additional_fields, function( $a, $b ) {
                    return $a['order'] <=> $b['order'];
                } );
                
                update_option( 'wcrb_saved_additional_customer_fields', $additional_fields );
            }

            $message = esc_html__( 'Customer settings updated successfully!', 'computer-repair-shop' );
            $success = 'YES';
        } else {
            $message = esc_html__( 'Invalid Form', 'computer-repair-shop' );  
        }

        $values['message'] = $message;
        $values['success'] = $success;
        wp_send_json( $values );
        wp_die();
    }

    function generate_field_options( $name, $selected = '', $attributes = array() ) {
        $options = array(
            'text'     => __('Text', 'computer-repair-shop'),
            'countries' => __('Countries', 'computer-repair-shop'),
            'phone'    => __('Phone', 'computer-repair-shop'),
            'email'    => __('Email', 'computer-repair-shop'),
            'textarea' => __('Text Area', 'computer-repair-shop'),
            'number'   => __('Number', 'computer-repair-shop'),
            'date'     => __('Date', 'computer-repair-shop'),
            'select'   => __('Select/Dropdown', 'computer-repair-shop'),
            'checkbox' => __('Checkbox', 'computer-repair-shop'),
            'radio'    => __('Radio Button', 'computer-repair-shop'),
        );
        
        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= ' ' . esc_attr($key) . '="' . esc_attr($value) . '"';
        }
        
        $html = '<select class="form-control" name="' . esc_attr($name) . '"' . $attrs . '>';
        
        foreach ($options as $value => $label) {
            $is_selected = ($value === $selected || (empty($selected) && $value === 'text')) ? ' selected="selected"' : '';
            $html .= '<option value="' . esc_attr($value) . '"' . $is_selected . '>' . esc_html($label) . '</option>';
        }
        
        $html .= '</select>';
        return $html;
    }

    function get_default_customer_fields() {
        $_default_fields = array(
            'firstName' => array(
                'label'       => esc_html__( 'First Name', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'First Name', 'computer-repair-shop' ),
                'order'       => 1,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'required'
            ),
            'lastName' => array(
                'label'       => esc_html__( 'Last Name', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Last Name', 'computer-repair-shop' ),
                'order'       => 2,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'required'
            ),
            'userEmail' => array(
                'label'       => esc_html__( 'Email', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Email', 'computer-repair-shop' ),
                'order'       => 3,
                'type'        => 'email',
                'visibility'  => 'customer',
                'required'    => 'required'
            ),
            'phoneNumber_ol' => array(
                'label'       => esc_html__( 'Phone number', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Phone number', 'computer-repair-shop' ),
                'order'       => 4,
                'type'        => 'phone',
                'visibility'  => 'customer',
                'required'    => 'required'
            ),
            'userCompany' => array(
                'label'       => esc_html__( 'Company', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Company', 'computer-repair-shop' ),
                'order'       => 5,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'optional'
            ),
            'billing_tax' => array(
                'label'       => esc_html__( 'Tax ID', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Tax ID', 'computer-repair-shop' ),
                'order'       => 6,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'optional'
            ),
            'userAddress' => array(
                'label'       => esc_html__( 'Address', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Address', 'computer-repair-shop' ),
                'order'       => 7,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'optional'
            ),
            'userCity' => array(
                'label'       => esc_html__( 'City', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'City', 'computer-repair-shop' ),
                'order'       => 8,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'optional'
            ),
            'userState' => array(
                'label'       => esc_html__( 'State', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'State', 'computer-repair-shop' ),
                'order'       => 9,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'optional'
            ),
            'postalCode' => array(
                'label'       => esc_html__( 'Postal code', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Postal code', 'computer-repair-shop' ),
                'order'       => 10,
                'type'        => 'text',
                'visibility'  => 'customer',
                'required'    => 'optional'
            ),
            'userCountry' => array(
                'label'       => esc_html__( 'Country', 'computer-repair-shop' ),
                'placeholder' => esc_html__( 'Country', 'computer-repair-shop' ),
                'order'       => 11,
                'type'        => 'countries',
                'visibility'  => 'customer',
                'required'    => 'optional'
            )
        );

        $_saved_default_fields = get_option( 'wcrb_customer_default_fields' );
        //delete_option('wcrb_customer_default_fields');
        return ( ! empty( $_saved_default_fields ) && is_array( $_saved_default_fields ) ) ? $_saved_default_fields : $_default_fields;
    }


    /**
     * Generate fields in grid layout (like Foundation grid)
     * 
     * @param array $field_configs Field configurations
     * @param array $field_values Pre-filled values
     * @param string $grid_class Grid column class (e.g., 'medium-6 cell')
     * @param string $return_type 'default' or 'additional' fields
     * @return string HTML output
     */
    function generate_customer_fields_grid( $field_configs = array(), $field_values = array(), $grid_class = 'medium-6 cell', $return_type = 'default', $visibility = 'customer' ) {
        $html = '';

        // If no field configs provided, get default fields
        if (empty($field_configs)) {
            if ($return_type === 'default') {
                $field_configs = $this->get_default_customer_fields();
            } else {
                $field_configs = get_option( 'wcrb_saved_additional_customer_fields', array() );
            }
        }
        
        // Sort fields by order
        uasort($field_configs, function($a, $b) {
            return $a['order'] <=> $b['order'];
        });
        
        $field_count = 0;
        foreach ($field_configs as $field_key => $field_config) {
            // Skip disabled fields
            if ( isset($field_config['visibility']) && $field_config['visibility'] === 'disable') {
                continue;
            }
            if ( $visibility == 'customer' && $field_config['visibility'] !== 'customer' ) {
                continue;
            }
            
            // Start grid column
            $html .= '<div class="' . esc_attr($grid_class) . '">';
            
            // Get field value
            $field_value = isset($field_values[$field_key]) ? $field_values[$field_key] : '';
            
            // Field label
            $label = isset($field_config['label']) ? $field_config['label'] : ucfirst($field_key);
            $required = isset($field_config['required']) && $field_config['required'] === 'required';
            $placeholder = isset($field_config['placeholder']) ? $field_config['placeholder'] : '';
            $field_type = isset($field_config['type']) ? $field_config['type'] : 'text';
            
            $html .= '<label>' . esc_html($label) . ($required ? ' *' : '') . '';
            
            // Generate input based on type
            switch ($field_type) {
                case 'text':
                case 'email':
                case 'phone':
                case 'number':
                case 'date':
                    $html .= '<input type="' . esc_attr($field_type === 'phone' ? 'tel' : $field_type) . '" ';
                    $html .= 'name="' . esc_attr($field_key) . '" ';
                    $html .= 'value="' . esc_attr($field_value) . '" ';
                    $html .= 'class="form-control login-field" ';
                    $html .= 'placeholder="' . esc_attr($placeholder) . '" ';
                    if ($required) $html .= 'required ';
                    $html .= '/>';
                    break;
                    
                case 'textarea':
                    $html .= '<textarea ';
                    $html .= 'name="' . esc_attr($field_key) . '" ';
                    $html .= 'class="form-control login-field" ';
                    $html .= 'placeholder="' . esc_attr($placeholder) . '" ';
                    if ($required) $html .= 'required ';
                    $html .= '>' . esc_textarea($field_value) . '</textarea>';
                    break;
                    
                case 'countries':
                    $html .= '<select ';
                    $html .= 'name="' . esc_attr($field_key) . '" ';
                    $html .= 'class="form-control login-field" ';
                    if ($required) $html .= 'required ';
                    $html .= '>';
                    $html .= '<option value="">' . esc_html__('Select Country', 'computer-repair-shop') . '</option>';
                    $countries = wcrb_countries_array();
                    foreach ($countries as $code => $name) {
                        $selected = ($field_value === $code || $field_value === $name) ? ' selected="selected"' : '';
                        $html .= '<option value="' . esc_attr($code) . '"' . $selected . '>' . esc_html($name) . '</option>';
                    }
                    $html .= '</select>';
                    break;
                    
                default:
                    $html .= '<input type="text" ';
                    $html .= 'name="' . esc_attr($field_key) . '" ';
                    $html .= 'value="' . esc_attr($field_value) . '" ';
                    $html .= 'class="form-control login-field" ';
                    $html .= 'placeholder="' . esc_attr($placeholder) . '" ';
                    if ($required) $html .= 'required ';
                    $html .= '/>';
            }
            
            $html .= '</label>';
            
            // End grid column
            $html .= '</div>';
            
            $field_count++;
        }
        
        return $html;
    }

    /**
     * Get expected fields based on visibility with detailed information
     * 
     * @param string $visibility 'customer', 'staff', or 'disable'
     * @return array Array of field details
     */
    public function return_expected_fields($visibility = 'customer') {
        $fields = array();
        
        // Get default fields
        $default_fields = $this->get_default_customer_fields();
        
        // Get additional fields
        $additional_fields = get_option('wcrb_saved_additional_customer_fields', array());
        
        // Process default fields
        foreach ($default_fields as $field_key => $field_config) {
            $field_visibility = isset($field_config['visibility']) ? $field_config['visibility'] : 'customer';
            $should_include = false;
            
            // Check visibility filter
            switch ($visibility) {
                case 'customer':
                    $should_include = ($field_visibility === 'customer');
                    break;
                    
                case 'staff':
                    $should_include = ($field_visibility === 'customer' || $field_visibility === 'staff');
                    break;
                    
                case 'disable':
                    $should_include = ($field_visibility === 'disable');
                    break;
            }
            
            if ($should_include) {
                $fields[] = array(
                    'field_name'  => $field_key,
                    'required'    => isset($field_config['required']) ? $field_config['required'] : 'optional',
                    'field_label' => isset($field_config['label']) ? $field_config['label'] : ucfirst($field_key),
                    'type'        => 'default'
                );
            }
        }
        
        // Process additional fields
        foreach ($additional_fields as $field_key => $field_config) {
            $field_visibility = isset($field_config['visibility']) ? $field_config['visibility'] : 'customer';
            $should_include = false;
            
            // Check visibility filter
            switch ($visibility) {
                case 'customer':
                    $should_include = ($field_visibility === 'customer');
                    break;
                    
                case 'staff':
                    $should_include = ($field_visibility === 'customer' || $field_visibility === 'staff');
                    break;
                    
                case 'disable':
                    $should_include = ($field_visibility === 'disable');
                    break;
            }
            
            if ($should_include) {
                $fields[] = array(
                    'field_name'  => $field_key,
                    'required'    => isset($field_config['required']) ? $field_config['required'] : 'optional',
                    'field_label' => isset($field_config['label']) ? $field_config['label'] : ucfirst($field_key),
                    'type'        => 'additional'
                );
            }
        }
        return $fields;
    }

    /**
     * Create or update customer and return user ID
     * 
     * @param array $customer_data Customer data including email, first name, etc.
     * @param int   $user_id       Optional. When provided, update this user in place
     *                             instead of looking one up by email/login. Used by the
     *                             staff "Edit Customer" flow so changing the email does
     *                             not create a duplicate user.
     * @return int|WP_Error User ID on success, WP_Error on failure
     */
    public function create_or_update_customer( $customer_data, $user_id = 0, $enforce_required = true ) {
        // Get expected fields for customer visibility
        $expected_fields = $this->return_expected_fields('customer');
        $user_role = "customer";

        // --- Step 1: Validate all required fields for new users ---
        // We don't know yet if this is a new or existing user, so we'll collect
        // required fields and check them later after we know if the user exists.
        // (Skipped entirely when $enforce_required is false - only first name is
        // enforced below, which matches the shop "Add Customer" behaviour.)
        if ( $enforce_required ) {
            $required_errors = array();
            foreach ( $expected_fields as $field ) {
                if ( isset( $field['required'] ) && $field['required'] === 'required' ) {
                    $field_name = $field['field_name'];
                    $field_label = isset( $field['field_label'] ) ? $field['field_label'] : $field_name;

                    // Special case: first name is always required, but it's also in expected_fields probably.
                    if ( ! isset( $customer_data[ $field_name ] ) || $customer_data[ $field_name ] === '' ) {
                        $required_errors[] = sprintf( /* translators: %s: name of the required field */ esc_html__( "%s is required.", "computer-repair-shop" ), $field_label );
                    }
                }
            }

            // If there are any missing required fields, return error immediately.
            if ( ! empty( $required_errors ) ) {
                return new WP_Error( 'missing_fields', implode( ' ', $required_errors ) );
            }
        }

        // --- Step 2: Extract and sanitize core fields ---
        $user_email   = isset( $customer_data['userEmail'] ) ? sanitize_email( $customer_data['userEmail'] ) : '';
        $first_name   = isset( $customer_data['firstName'] ) ? sanitize_text_field( $customer_data['firstName'] ) : '';
        $last_name    = isset( $customer_data['lastName'] ) ? sanitize_text_field( $customer_data['lastName'] ) : '';

        // First name is required – but we already checked it above.
        // (Still keep as a safety net)
        if ( empty( $first_name ) ) {
            return new WP_Error( 'missing_first_name', esc_html__( "First name is required.", "computer-repair-shop" ) );
        }

        // Generate username: use email if provided, otherwise a unique username
        $username = empty( $user_email ) ? wcrb_get_random_unique_username( $first_name ) : $user_email;

        // --- Step 3: Find existing user ---
        $user = null;

        // An explicit user ID (staff "Edit Customer" flow) takes priority.
        if ( ! empty( $user_id ) ) {
            $user = get_user_by( 'id', $user_id );
        }

        if ( ! $user && ! empty( $user_email ) ) {
            if ( ! is_email( $user_email ) ) {
                return new WP_Error( 'invalid_email', esc_html__( "Email is not valid.", "computer-repair-shop" ) );
            }
            $user = get_user_by( 'email', $user_email );
        }
        if ( ! $user && ! empty( $username ) ) {
            $user = get_user_by( 'login', $username );
        }

        // --- Step 3b: Ownership check ---
        // An anonymous visitor can post any e-mail address to the public booking
        // form. If that address belongs to an existing account, the booking must
        // still go through, but the account itself must not be modified: the
        // visitor has proven nothing about who they are. Only the account holder
        // (logged in) or staff may change an existing profile.
        if ( $user && ! $this->caller_may_modify_customer( $user->ID ) ) {
            return (int) $user->ID;
        }

        $user_id = $user ? $user->ID : 0;

        // --- Step 4: Create new user if none exists ---
        if ( empty( $user_id ) ) {
            // Validate username and check duplicates
            if ( ! empty( $username ) && ! validate_username( $username ) ) {
                return new WP_Error( 'invalid_username', esc_html__( "Not a valid username.", "computer-repair-shop" ) );
            }
            if ( ! empty( $username ) && username_exists( $username ) ) {
                return new WP_Error( 'duplicate_username', esc_html__( "Duplicate username. Please login to submit your quote request.", "computer-repair-shop" ) );
            }
            if ( ! empty( $user_email ) && email_exists( $user_email ) ) {
                return new WP_Error( 'duplicate_email', esc_html__( "Duplicate email. Please login to submit your quote request.", "computer-repair-shop" ) );
            }

            $password = wp_generate_password( 8, false );
            $userdata = array(
                'user_login' => $username,
                'user_email' => $user_email, // may be empty
                'user_pass'  => $password,
                'first_name' => $first_name,
                'last_name'  => $last_name,
                'role'       => $user_role
            );

            $register_user = wp_insert_user( $userdata );

            if ( is_wp_error( $register_user ) ) {
                return new WP_Error( 'user_creation_failed', $register_user->get_error_message() );
            }

            $user_id = $register_user;

            // Mark that this user has no email (optional)
            if ( empty( $user_email ) ) {
                update_user_meta( $user_id, '_wcrb_no_email', true );
            }

            // Send welcome email only if we have a real email address
            if ( ! empty( $user_email ) ) {
                global $WCRB_EMAILS;

                //Use user instead of both in case sending notification to only user
                $wcrb_myaccount_disable_credentials = get_option( 'wcrb_myaccount_disable_credentials' );

                if ( $wcrb_myaccount_disable_credentials == 'on' && $user_role == 'customer' ) {
                    //Do nothing, as we don't want to send credentials to user
                } else {
                    $WCRB_EMAILS->send_user_logins_after_register( $user_id, $password );
                }
            }
        }

        // --- Step 5: Update user meta (for both new and existing users) ---
        if ( $user_id ) {
            // Define mapping for default fields to WooCommerce meta
            $meta_mapping = array(
                'firstName'      => array( 'billing' => 'billing_first_name', 'shipping' => 'shipping_first_name' ),
                'lastName'       => array( 'billing' => 'billing_last_name', 'shipping' => 'shipping_last_name' ),
                'userCountry'    => array( 'billing' => 'billing_country', 'shipping' => 'shipping_country' ),
                'postalCode'     => array( 'billing' => 'billing_postcode', 'shipping' => 'shipping_postcode' ),
                'userEmail'      => array( 'billing' => 'billing_email', 'shipping' => 'shipping_email' ),
                'userState'      => array( 'billing' => 'billing_state', 'shipping' => 'shipping_state' ),
                'phoneNumber'    => array( 'billing' => 'billing_phone', 'shipping' => 'shipping_phone' ),
                'phoneNumber_ol' => array( 'billing' => 'billing_phone_ol', 'shipping' => 'shipping_phone_ol' ),
                'userCity'       => array( 'billing' => 'billing_city', 'shipping' => 'shipping_city' ),
                'userCompany'    => array( 'billing' => 'billing_company', 'shipping' => 'shipping_company' ),
                'billing_tax'    => array( 'billing' => 'billing_tax', 'shipping' => 'shipping_tax' ),
                'userAddress'    => array( 'billing' => 'billing_address_1', 'shipping' => 'shipping_address_1' ),
            );

            // Handle phone number separately (keeps existing logic)
            $phone_data = $this->get_customer_phone_number( $customer_data );
            if ( ! empty( $phone_data['number'] ) ) {
                update_user_meta( $user_id, 'billing_phone', $phone_data['number'] );
                update_user_meta( $user_id, 'shipping_phone', $phone_data['number'] );
                if ( $phone_data['source'] === 'phoneNumber_ol' ) {
                    update_user_meta( $user_id, 'billing_phone_ol', $phone_data['number'] );
                    update_user_meta( $user_id, 'shipping_phone_ol', $phone_data['number'] );
                }
                // Also store raw fields for reference
                if ( isset( $customer_data['phoneNumber'] ) ) {
                    update_user_meta( $user_id, 'phoneNumber', sanitize_text_field( $customer_data['phoneNumber'] ) );
                }
                if ( isset( $customer_data['phoneNumber_ol'] ) ) {
                    update_user_meta( $user_id, 'phoneNumber_ol', sanitize_text_field( $customer_data['phoneNumber_ol'] ) );
                }
            }

            // Process all expected fields – for updates, only validate provided fields
            foreach ( $expected_fields as $field ) {
                $field_name     = $field['field_name'];
                $field_type     = $field['type']; // 'default' or 'additional'
                $field_label    = isset( $field['field_label'] ) ? $field['field_label'] : '';
                $field_required = isset( $field['required'] ) ? $field['required'] : 'optional';

                // Skip if field not present in incoming data (updates may not include all fields)
                if ( ! isset( $customer_data[ $field_name ] ) ) {
                    continue;
                }

                $field_value = $customer_data[ $field_name ];

                // For required fields, if they are provided but empty, return error
                if ( $field_required === 'required' && $field_value === '' ) {
                    return new WP_Error(
                        'empty_required_field',
                        sprintf( /* translators: %s: name of the required field */ esc_html__( "%s cannot be empty.", "computer-repair-shop" ), $field_label )
                    );
                }

                // Sanitize based on field type/name
                if ( $field_name === 'userEmail' ) {
                    $field_value = sanitize_email( $field_value );
                    // Update the user's primary email if it has changed
                    $user_data = get_userdata( $user_id );
                    if ( $user_data->user_email !== $field_value ) {
                        // Only update if the new email is not already used by another user
                        if ( empty( $field_value ) || ! email_exists( $field_value ) ) {
                            wp_update_user( array(
                                'ID'         => $user_id,
                                'user_email' => $field_value,
                            ) );
                            // If email was previously empty and now provided, remove the marker
                            if ( ! empty( $field_value ) && get_user_meta( $user_id, '_wcrb_no_email', true ) ) {
                                delete_user_meta( $user_id, '_wcrb_no_email' );
                            }
                        }
                    }
                    // Also update billing_email separately (handled by meta mapping below)
                } else {
                    $field_value = sanitize_text_field( $field_value );
                }

                // Handle field based on its type
                if ( $field_type === 'default' ) {
                    if ( isset( $meta_mapping[ $field_name ] ) ) {
                        $mapping = $meta_mapping[ $field_name ];
                        if ( isset( $mapping['billing'] ) ) {
                            update_user_meta( $user_id, $mapping['billing'], $field_value );
                        }
                        if ( isset( $mapping['shipping'] ) ) {
                            update_user_meta( $user_id, $mapping['shipping'], $field_value );
                        }
                    } else {
                        // Store unmapped default fields with a prefix
                        update_user_meta( $user_id, $field_name, $field_value );
                    }
                } else {
                    // Additional custom fields
                    update_user_meta( $user_id, $field_name, $field_value );
                    if ( $field_label ) {
                        update_user_meta( $user_id, $field_name . '_label', $field_label );
                    }
                    update_user_meta( $user_id, $field_name . '_type', $field_type );
                }
            }

            // Update user's display name
            $display_name = trim( $first_name . ' ' . $last_name );
            if ( ! empty( $display_name ) ) {
                wp_update_user( array(
                    'ID'           => $user_id,
                    'display_name' => $display_name,
                ) );
            }

            // Trigger action for other plugins to hook into
            do_action( 'wcrb_customer_created_or_updated', $user_id, $customer_data, $expected_fields );

            return $user_id;
        }

        // If we reach here, something went wrong
        return new WP_Error( 'customer_creation_failed', esc_html__( "Failed to create or update customer.", "computer-repair-shop" ) );
    }

    /**
     * May the current caller modify the profile of an existing customer?
     *
     * True only when the caller IS that customer, or is shop staff. The public
     * booking forms are registered for logged-out visitors (`wp_ajax_nopriv_*`),
     * and they submit whatever e-mail address the visitor typed, so a request is
     * not evidence that the visitor owns that address.
     *
     * Staff hold `edit_others_rep_jobs` (administrator, store_manager,
     * technician). Customers do not.
     *
     * @param int $target_user_id Existing user being written to.
     * @return bool
     */
    private function caller_may_modify_customer( $target_user_id ) {
        if ( current_user_can( 'edit_others_rep_jobs' ) ) {
            return true;
        }

        $current_user_id = get_current_user_id();

        return $current_user_id && (int) $current_user_id === (int) $target_user_id;
    }

    private function get_customer_phone_number($customer_data) {
        // Priority 1: phoneNumber (from intl-tel-input)
        if (isset($customer_data['phoneNumber']) && !empty($customer_data['phoneNumber'])) {
            return array(
                'number' => sanitize_text_field($customer_data['phoneNumber']),
                'source' => 'phoneNumber'
            );
        }
        
        // Priority 2: phoneNumber_ol (original input)
        if (isset($customer_data['phoneNumber_ol']) && !empty($customer_data['phoneNumber_ol'])) {
            return array(
                'number' => sanitize_text_field($customer_data['phoneNumber_ol']),
                'source' => 'phoneNumber_ol'
            );
        }
        
        return array(
            'number' => '',
            'source' => 'none'
        );
    }
}