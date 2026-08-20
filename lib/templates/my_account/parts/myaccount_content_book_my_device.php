<?php
    defined( 'ABSPATH' ) || exit;
?>
<main class="dashboard-content container-fluid py-4">
    <?php
      $wc_device_label = ( empty( get_option( 'wc_device_label' ) ) ) ? esc_html__( 'Device', 'computer-repair-shop' ) : get_option( 'wc_device_label' );

      $output = '<div class="card shadow-sm border-0 mb-4" id="booking_page">';
      $output .= "<h2>" . esc_html__( 'You can book a new', 'computer-repair-shop' ) . ' ' . $wc_device_label . "</h2>";
      
      $wc_account_booking_form = get_option( 'wc_account_booking_form' );
          $output .= wcrb_booking_system( $atts = array(), $content = null, $tag = '' );
      $output .= '</div>';

      $allowedHTML = wc_return_allowed_tags();
      echo wp_kses( $output, $allowedHTML );
    ?>
</main>