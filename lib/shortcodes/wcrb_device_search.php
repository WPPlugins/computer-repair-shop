<?php
/**
 * Standalone Device Search Shortcode
 * Redirects to the booking page with selected device parameters
 */
defined( 'ABSPATH' ) || exit;

// ============================================
// STANDALONE DEVICE SEARCH SHORTCODE
// ============================================
if ( ! function_exists( 'wcrb_device_search' ) ) {
    function wcrb_device_search( $atts = array(), $content = null, $tag = '' ) {
        wcrb_enqueue_assets( 'wcrb_search_and_book' );
        $_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

        // Default attributes
        $atts = shortcode_atts( array(
            'placeholder' => sprintf( /* translators: %s: device label from Settings */ esc_html__( 'Search for your %s...', 'computer-repair-shop' ), $_device_label ),
            'button_text' => esc_html__( 'Search', 'computer-repair-shop' ),
            'show_button' => 'no', // 'yes' or 'no'
            'redirect_url' => '', // Optional custom redirect URL
        ), $atts, $tag );
        
        // Get the booking page URL
        $booking_page_id = get_option( 'wc_rb_device_booking_page_id' );
        $booking_page_url = ! empty( $atts['redirect_url'] ) ? $atts['redirect_url'] : get_permalink( $booking_page_id );
        
        if ( empty( $booking_page_url ) ) {
            return '<div class="wcrb-search-error">Booking page not configured. Please set the booking page in settings.</div>';
        }
       
        // Localize script with required data
        wp_localize_script( 'wcrb_devicesearch', 'wcrb_device_search', array(
            'ajax_url'        => admin_url( 'admin-ajax.php' ),
            'search_nonce'    => wp_create_nonce( 'wcrb_search_nonce' ),
            'booking_page_url'=> $booking_page_url,
            'placeholder'     => $atts['placeholder'],
            'button_text'     => $atts['button_text'],
            'show_button'     => $atts['show_button'],
            'searching'       => esc_html__( 'Searching...', 'computer-repair-shop' ),
            'no_results'      => esc_html__( 'No devices found', 'computer-repair-shop' ),
            'results'         => esc_html__( 'Results', 'computer-repair-shop' ),
        ) );
        
        // Output HTML
        ob_start();
        ?>
        <div class="wcrb-device-search-container">
            <div class="wcrb-device-search-box">
                <div class="wcrb-search-input-wrapper">
                    <svg class="wcrb-search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" 
                           class="wcrb-device-search-input" 
                           placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>"
                           autocomplete="off">
                    <?php if ( $atts['show_button'] === 'yes' ) : ?>
                        <button type="button" class="wcrb-device-search-btn"><?php echo esc_html( $atts['button_text'] ); ?></button>
                    <?php endif; ?>
                    <button type="button" class="wcrb-search-clear-btn" style="display: none;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
                
                <!-- Search Results Dropdown -->
                <div class="wcrb-search-results-dropdown" style="display: none;">
                    <div class="wcrb-dropdown-header">
                        <span class="wcrb-results-count"><?php esc_html_e( 'Results', 'computer-repair-shop' ); ?></span>
                        <button type="button" class="wcrb-close-dropdown">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                <line x1="6" y1="6" x2="18" y2="18"></line>
                            </svg>
                        </button>
                    </div>
                    <div class="wcrb-dropdown-content">
                        <div class="wcrb-loading-results" style="display: none;">
                            <div class="wcrb-loading-spinner"></div>
                            <p><?php esc_html_e( 'Searching...', 'computer-repair-shop' ); ?></p>
                        </div>
                        <div class="wcrb-no-results" style="display: none;">
                            <p><?php esc_html_e( 'No devices found', 'computer-repair-shop' ); ?></p>
                        </div>
                        <div class="wcrb-results-list"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    add_shortcode( 'wcrb_search_and_book', 'wcrb_device_search' );
}