<?php
/**
 * This file handles the functions related to Reviews
 *
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7947
 */

defined( 'ABSPATH' ) || exit;

class WCRB_APPOINTMENTS {

  private static $instance = NULL;

	static public function getInstance() {
		if ( self::$instance === NULL )
			self::$instance = new WCRB_APPOINTMENTS();
		return self::$instance;
	}

  function __construct() {
      $wc_the_page  = ( isset( $_GET['page'] ) ) ? sanitize_text_field( $_GET['page'] ) : "";

      if ( $wc_the_page == 'wc-computer-rep-shop-appointments' ) {
        add_action( 'admin_footer', array( $this, 'appointment_script_output' ) );
      }
  }

  function appointments_page_output() {
    if ( ! current_user_can( 'delete_posts' ) ) {
      wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', "computer-repair-shop" ) );
    }
    $thePage = ( isset( $_GET['dataload'] ) && $_GET['dataload'] == 'by_delivery_date' ) ? 'delivery_date' : 'pickup_date';
    $pagedes = ( $thePage == 'delivery_date' ) ? sprintf( esc_html__( 'Appointments of jobs and estimates by %s', 'computer-repair-shop' ), wcrb_get_label( 'delivery_date', 'none' ) ) : sprintf( esc_html__( 'Appointments of jobs and estimates by %s', 'computer-repair-shop' ), wcrb_get_label( 'pickup_date', 'none' ) ); 
    $pagedes = ( isset( $_GET['dataload'] ) && $_GET['dataload'] == 'by_next_service' ) ? sprintf( esc_html__( 'Appointments of jobs and estimates by %s', 'computer-repair-shop' ), wcrb_get_label( 'nextservice_date', 'none' ) ) : $pagedes;
    $wcrb_next_service_date   = get_option( 'wcrb_next_service_date' );
    $_enable_next_service_d   = ( $wcrb_next_service_date == 'on' ) ? 'yes' : 'no';
    ?>
    <div class="wrap" id="poststuff">
    <h1 class="wp-heading-inline"><?php echo esc_html__( "Jobs & Estimates Appointments", "computer-repair-shop" ); ?></h1>
          <a href="post-new.php?post_type=rep_jobs" class="page-title-action"><?php echo esc_html__( 'Add New', 'computer-repair-shop' ); ?></a>

          <?php if ( isset( $_GET['dataload'] ) ) : ?>
            <a href="admin.php?page=wc-computer-rep-shop-appointments" class="page-title-action">
              <?php echo sprintf( esc_html( 'By %s', 'computer-repair-shop' ), wcrb_get_label( 'pickup_date', 'none' ) ); ?>
            </a>
          <?php endif; ?>
          <?php if ( ! isset( $_GET['dataload'] ) || ( isset( $_GET['dataload'] ) && $_GET['dataload'] != 'by_delivery_date' ) ) : ?>
            <a href="admin.php?page=wc-computer-rep-shop-appointments&dataload=by_delivery_date" class="page-title-action">
              <?php echo sprintf( esc_html( 'By %s', 'computer-repair-shop' ), wcrb_get_label( 'delivery_date', 'none' ) ); ?>
            </a>
          <?php endif; ?>
          <?php if ( $_enable_next_service_d == 'yes' && ( ! isset( $_GET['dataload'] ) || ( isset( $_GET['dataload'] ) && $_GET['dataload'] != 'by_next_service' ) ) ) : ?>
          <a href="admin.php?page=wc-computer-rep-shop-appointments&dataload=by_next_service" class="page-title-action">
            <?php echo sprintf( esc_html( 'By %s', 'computer-repair-shop' ), wcrb_get_label( 'nextservice_date', 'none' ) ); ?>
          </a>
          <?php endif; ?>
    <br class="clear" />
    <p><?php echo esc_html( $pagedes ); ?></p>
    <div id="calendarmessage"></div>
        <div id='calendar' class="wcrb_calendar_wrapper"></div>
    </div>
<?php
  }

  function appointment_script_output() {
    $_lang = explode( '-', get_bloginfo( 'language' ) );
    $_lang = $_lang[0];
?>
    <style>
      .popper, .tooltip { position: absolute; z-index: 9999; background: #063e70; color:#FFF; width: 150px; border-radius: 3px; box-shadow: 0 0 2px rgba(0,0,0,0.5); padding: 10px; text-align: center; }
      .style5 .tooltip { background: #1E252B; color: #FFFFFF; max-width: 200px; width: auto; font-size: .8rem; padding: .5em 1em; }
      .popper .popper__arrow, .tooltip .tooltip-arrow { width: 0; height: 0; border-style: solid; position: absolute; margin: 5px; }
      .tooltip .tooltip-arrow, .popper .popper__arrow { border-color: #063e70; }
      .style5 .tooltip .tooltip-arrow { border-color: #1E252B; }
      .popper[x-placement^="top"], .tooltip[x-placement^="top"] { margin-bottom: 5px; }
      .popper[x-placement^="top"] .popper__arrow, .tooltip[x-placement^="top"] .tooltip-arrow { border-width: 5px 5px 0 5px; border-left-color: transparent; border-right-color: transparent; border-bottom-color: transparent; bottom: -5px; left: calc(50% - 5px); margin-top: 0; margin-bottom: 0; }
      .popper[x-placement^="bottom"], .tooltip[x-placement^="bottom"] { margin-top: 5px; }
      .tooltip[x-placement^="bottom"] .tooltip-arrow, .popper[x-placement^="bottom"] .popper__arrow { border-width: 0 5px 5px 5px; border-left-color: transparent; border-right-color: transparent; border-top-color: transparent; top: -5px; left: calc(50% - 5px); margin-top: 0; margin-bottom: 0; }
      .tooltip[x-placement^="right"], .popper[x-placement^="right"] { margin-left: 5px; }
      .popper[x-placement^="right"] .popper__arrow, .tooltip[x-placement^="right"] .tooltip-arrow { border-width: 5px 5px 5px 0; border-left-color: transparent; border-top-color: transparent; border-bottom-color: transparent; left: -5px; top: calc(50% - 5px); margin-left: 0; margin-right: 0; }
      .popper[x-placement^="left"], .tooltip[x-placement^="left"] { margin-right: 5px; }
      .popper[x-placement^="left"] .popper__arrow, .tooltip[x-placement^="left"] .tooltip-arrow { border-width: 5px 0 5px 5px; border-top-color: transparent; border-right-color: transparent; border-bottom-color: transparent; right: -5px; top: calc(50% - 5px); margin-left: 0; margin-right: 0; }
      .wcrb_estimate_bg_color { background-color: #fd6742; }
      .wcrb_bg_color_new { background-color: #663399; }
      .wcrb_bg_color_quote { background-color: #008B8B; }
      .wcrb_bg_color_cancelled { background-color: #8B0000; }
      .wcrb_bg_color_inprocess { background-color: #556B2F; }
      .wcrb_bg_color_inservice { background-color: #FF6347; }
      .wcrb_bg_color_ready_complete { background-color: #A0522D; }
      .wcrb_bg_color_delivered { background-color: #800000; }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
          var calendarEl = document.getElementById('calendar');
          var calendar = new FullCalendar.Calendar(calendarEl, {
            expandRows: true,
            slotMinTime: '08:00',
            slotMaxTime: '20:00',
            buttonText: {
              today:    '<?php echo esc_html__( 'today', 'computer-repair-shop' ); ?>',
              month:    '<?php echo esc_html__( 'month', 'computer-repair-shop' ); ?>',
              week:     '<?php echo esc_html__( 'week', 'computer-repair-shop' ); ?>',
              day:      '<?php echo esc_html__( 'day', 'computer-repair-shop' ); ?>',
              list:     '<?php echo esc_html__( 'list', 'computer-repair-shop' ); ?>'
            },
            headerToolbar: {
              left: 'prevYear,prev,next,nextYear today',
              center: 'title',
              right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
            },
            height: 'auto',
            initialView: 'dayGridMonth',
            initialDate: '<?php echo esc_html( wp_date( 'Y-m-d' ) ); ?>',
            locale: '<?php echo esc_attr( $_lang ); ?>',
            navLinks: true, // can click day/week names to navigate views
            editable: false,
            selectable: true,
            nowIndicator: true,
            dayMaxEvents: true, // allow "more" link when too many events
            eventDidMount: function(info) {
              var tooltip = new Tooltip(info.el, {
                title: info.event.extendedProps.description,
                placement: 'top',
                trigger: 'hover',
                container: 'body'
              });
            },
            events: [
              <?php echo $this->return_estimates_jobs_array(); ?>
            ],
            eventClick: function(event) {
              if (event.event.url) {
                event.jsEvent.preventDefault()
                window.open(event.event.url, "_blank");
              }
            }
          });
          calendar.render();
        });
    </script>
<?php
  }

  function return_estimates_jobs_array() {
    $loadType = 'pickup';
    $output = '';
    if ( isset( $_GET['dataload'] ) && $_GET['dataload'] == 'by_delivery_date' ) {
      $loadType = 'delivery';
    }
    if ( isset( $_GET['dataload'] ) && $_GET['dataload'] == 'by_next_service' ) {
      $loadType = 'nextservice';
    }
    $current_user = wp_get_current_user();
    $_user_id	    = $current_user->ID;

    $meta_query_arr = array();

    if ( in_array( 'technician', (array) $current_user->roles ) ) {
      //Technician
      $meta_query_arr[] = array(
        'key'   => '_technician',
        'value' => sanitize_text_field( $_user_id ),
        'compare' => '=',
        'type'    => 'NUMERIC',
      );
    } elseif ( in_array( 'store_manager', (array) $current_user->roles ) ) {
      //Manager
    } elseif ( in_array( 'administrator', (array) $current_user->roles ) ) {
      //admin
    } else {
      //Customer and all other
      return '';
    }

    //WordPress Query for Rep Jobs
    $jobs_args = array(
      'post_type' 		=> array( 'rep_jobs', 'rep_estimates' ),
      'orderby'			=> 'id',
      'order' 			=> 'DESC',
      'posts_per_page' 	=> -1,
      'post_status'		=> array( 'publish', 'pending', 'future', 'draft', 'private' ),
      'meta_query' 		=> $meta_query_arr,
    );
    $jobs_query         = new WP_Query( $jobs_args );

    if ( $jobs_query->have_posts() ) : 
      while( $jobs_query->have_posts() ) :
        $jobs_query->the_post();
        $job_id 		= $jobs_query->post->ID;
        $postType   = get_post_type( $job_id ) ;

        $case_number 	  = get_post_meta( $job_id, "_case_number", true ); 
        $order_date 	  = get_the_date( 'd/m/Y', $job_id );
        $payment_status = get_post_meta( $job_id, "_wc_payment_status_label", true );
        $job_status		  = get_post_meta( $job_id, "_wc_order_status_label", true );
        $_status_slug   = get_post_meta( $job_id, '_wc_order_status', true );
        $technician 	  = get_post_meta( $job_id, "_technician", true );
        $customer 	    = get_post_meta( $job_id, "_customer", true );
        $delivery_date  = get_post_meta( $job_id, '_delivery_date', true );
        $pickup_date 	  = get_post_meta( $job_id, '_pickup_date', true );
        $next_service_date = get_post_meta( $job_id, '_next_service_date', true );
        $estimate_conv  = get_post_meta( $job_id, '_wc_estimate_ticket_id', true );

        $tech_name = "";
				if ( ! empty( $technician ) ) : 
					$tech_user 		= get_user_by( 'id', $technician );
					$tech_name 		=  $tech_user->first_name . ' ' . $tech_user->last_name;
				endif;

        $customer_name = "";
				if ( ! empty( $customer ) ) : 
					$cust_usr 		  = get_user_by( 'id', $customer );
					$customer_name 	=  $cust_usr->first_name . ' ' . $cust_usr->last_name;
				endif;

        if ( ( $loadType == 'pickup' && ! empty( $pickup_date ) ) || ( $loadType == 'delivery' && ! empty( $delivery_date ) ) || ( $loadType == 'nextservice' && ! empty( $next_service_date ) ) ) {
          if ( $loadType == 'delivery' ) {
            $_start = date( 'Y-m-d', strtotime( $delivery_date ) );
          } elseif( $loadType == 'nextservice' ) {
            $_start = date( 'Y-m-d', strtotime( $next_service_date ) );
          } else {
            $_start = date( 'Y-m-d', strtotime( $pickup_date ) );
          }

          $jobs_manager = WCRB_JOBS_MANAGER::getInstance();
          $job_data 	  = $jobs_manager->get_job_display_data( $job_id );
          $_job_id  	  = ( ! empty( $job_data['formatted_job_number'] ) ) ? $job_data['formatted_job_number'] : $job_id;

          $_title = ( $postType == 'rep_estimates' ) ? esc_html__( 'Estimate ID: %s , Customer: %s', 'computer-repair-shop' ) : esc_html__( 'Job ID: %s , Customer: %s', 'computer-repair-shop' );
          $_title = sprintf( $_title, $_job_id, $customer_name );

          $_url   = get_edit_post_link( $job_id );

          $_className = ( $postType == 'rep_estimates' ) ? 'wcrb_estimate_bg_color' : 'wcrb_bg_color_' . $_status_slug;

          $_description = sprintf( 
            esc_html__( '{%s : %s} {Customer : %s} {Technician : %s} {Job status : %s} {Payment : %s} {%s : %s} {%s : %s}', 'computer-repair-shop' ),
            wcrb_get_label( 'casenumber', 'first' ), $case_number, $customer_name, $tech_name, $job_status, $payment_status, wcrb_get_label( 'delivery_date', 'first' ), $delivery_date, wcrb_get_label( 'pickup_date', 'first' ), $pickup_date
         );

         //
         if ( ( $postType == 'rep_estimates' && empty( $estimate_conv ) ) || $postType == 'rep_jobs' ) {
          $output .= '{
                        title: "' . esc_html( $_title ) .'",
                        description: "'. esc_html( $_description ) .'",
                        url: "post.php?post='. esc_attr( $job_id ) .'&action=edit",
                        start: "'. esc_html( $_start ) .'",
                        classNames: ["'. $_className .'"]
                      },';
          }
          //$_className
        }
      endwhile;
    endif;
    wp_reset_postdata();
    return $output;
  }
}