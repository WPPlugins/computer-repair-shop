<?php
/**
 * Shared appointment actions and view modal.
 *
 * The appointments screen, the job / estimate editor and the customer CRM all
 * list appointments. Rather than repeating the Actions dropdown and the view
 * modal in each template, they include these helpers.
 *
 * The markup is driven entirely by data attributes, and a single small script
 * (assets/js/appointment-actions.js) handles view / status / reminder / delete,
 * so all three screens behave identically.
 *
 * @package computer-repair-shop
 * @version 1.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_APPOINTMENT_ACTIONS' ) ) :

class WCRB_APPOINTMENT_ACTIONS {

	private static $instance = NULL;

	/** Has the modal markup already been printed on this request? */
	private static $modal_printed = false;

	/** Has the script already been enqueued / printed? */
	private static $script_printed = false;

	static public function getInstance() {
		if ( self::$instance === NULL ) {
			self::$instance = new self();

			// The appointments table is usually rendered inside page content, which
			// runs *after* wp_footer has printed. Enqueueing at that point is lost,
			// so the script and its config would never reach the browser (that left
			// the inline copy with no ajaxUrl/nonce and every action failing).
			//
			// Hook as early as possible; if the class is first touched after
			// wp_enqueue_scripts has already fired, enqueue immediately instead.
			if ( did_action( 'wp_enqueue_scripts' ) ) {
				add_action( 'wp_footer', array( self::$instance, 'enqueue_script' ), 1 );
			} else {
				add_action( 'wp_enqueue_scripts', array( self::$instance, 'enqueue_script' ), 5 );
			}
		}
		return self::$instance;
	}

	/**
	 * Shared script config (ajax URL, nonce and the status/label lists).
	 *
	 * @return array
	 */
	private function get_script_config() {
		return array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'wcrb_appointment_nonce' ),
			// Core dashicons, resolved from the site's own paths. The browser cannot
			// build this reliably: window.location.origin drops any subdirectory
			// (WordPress is often installed under /wordpress/), which 404'd the font
			// in the print window.
			'dashiconsUrl' => includes_url( 'css/dashicons.min.css' ),
			'statuses' => $this->get_status_options(),
			'labels'   => array(
				'confirmReminder' => __( 'Send the appointment confirmation email again to this customer?', 'computer-repair-shop' ),
				'confirmDelete'   => __( 'Are you sure you want to delete this appointment?', 'computer-repair-shop' ),
				'confirmStatus'   => __( 'Change the status of this appointment?', 'computer-repair-shop' ),
				'loading'         => __( 'Loading appointment details...', 'computer-repair-shop' ),
				'failedLoad'      => __( 'Failed to load appointment details.', 'computer-repair-shop' ),
				'sending'         => __( 'Sending...', 'computer-repair-shop' ),
				'statusTitle'     => __( 'Change appointment status', 'computer-repair-shop' ),
				'statusLabel'     => __( 'New status', 'computer-repair-shop' ),
				'statusNotes'     => __( 'Notes (optional)', 'computer-repair-shop' ),
				'cancel'          => __( 'Cancel', 'computer-repair-shop' ),
				'save'            => __( 'Update Status', 'computer-repair-shop' ),
				'notifyCustomer'  => __( 'Email the customer about this change', 'computer-repair-shop' ),
			),
		);
	}

	/**
	 * Enqueue the shared script for logged-in staff only.
	 *
	 * The script carries the appointment nonce. At one point it was printed on
	 * every front-end page, including for logged-out visitors, which handed a
	 * working nonce to anyone (reported as a Broken Access Control issue). The
	 * handlers now check roles as well, but the nonce must not be public either.
	 * It is also gated on is_user_logged_in() so a registration form other
	 * plugins render for guests cannot mint the nonce through this hook.
	 *
	 * The public booking form does not use this script: it has its own nonce and
	 * posts to wcrb_submit_booking_system().
	 */
	public function enqueue_script() {
		if ( ! is_user_logged_in() || ! function_exists( 'wcrb_user_is_staff' ) || ! wcrb_user_is_staff() ) {
			return;
		}

		$handle = 'wcrb-appointment-actions';

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script(
				$handle,
				WC_COMPUTER_REPAIR_DIR_URL . '/assets/js/appointment-actions.js',
				array(),
				WC_CR_SHOP_VERSION,
				true
			);
		}

		wp_localize_script( $handle, 'wcrbAppointmentActionsData', $this->get_script_config() );

		if ( ! wp_script_is( $handle, 'enqueued' ) ) {
			wp_enqueue_script( $handle );
		}
	}

	/**
	 * Actions dropdown for one appointment row.
	 *
	 * @param object $appointment Appointment row.
	 * @param array  $args {
	 *     @type bool $show_status   Include "Change Status". Default: manager, or the technician the
	 *                               appointment is assigned to.
	 *     @type bool $show_reminder Include "Send Reminder". Default true.
	 *     @type bool $show_delete   Include "Delete". Default: managers only.
	 *
	 *     Pass true/false explicitly to override the role default.
	 * }
	 *
	 * @return string
	 */
	public function get_actions_dropdown( $appointment, $args = array() ) {
		$defaults = array(
			'show_status'   => function_exists( 'wcrb_user_can_change_appointment_status' ) ? wcrb_user_can_change_appointment_status( $appointment ) : true,
			'show_reminder' => true,
			'show_delete'   => function_exists( 'wcrb_user_is_appointment_manager' ) ? wcrb_user_is_appointment_manager() : true,
		);
		$args = wp_parse_args( $args, $defaults );

		$appointment_id = isset( $appointment->appointment_id ) ? (int) $appointment->appointment_id : 0;
		$status         = isset( $appointment->status ) ? $appointment->status : '';
		$email          = isset( $appointment->customer_email ) ? $appointment->customer_email : '';
		$licensed       = ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );

		$disabled = in_array( $status, array( 'trashed', 'cancelled' ), true );

		$html  = '<div class="dropdown">';
		$html .= '<button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport">';
		$html .= '<i class="bi bi-gear me-1"></i> ' . esc_html__( 'Actions', 'computer-repair-shop' );
		$html .= '</button>';
		$html .= '<ul class="dropdown-menu dropdown-menu-end shadow-sm">';

		// View details — available to everyone; the modal does its own Pro check.
		$html .= '<li><a class="dropdown-item wcrb-appt-view" href="#"'
			. ' data-appointment-id="' . esc_attr( $appointment_id ) . '"'
			. ' data-appointment-status="' . esc_attr( $status ) . '"'
			. ' data-customer-email="' . esc_attr( $email ) . '">'
			. '<i class="bi bi-eye text-info me-2"></i>' . esc_html__( 'View Details', 'computer-repair-shop' )
			. '</a></li>';

		if ( $args['show_status'] ) {
			$html .= '<li><a class="dropdown-item wcrb-appt-status' . ( $disabled ? ' disabled' : '' ) . '" href="#"'
				. ' data-appointment-id="' . esc_attr( $appointment_id ) . '"'
				. ' data-current-status="' . esc_attr( $status ) . '">'
				. '<i class="bi bi-arrow-repeat text-warning me-2"></i>' . esc_html__( 'Change Status', 'computer-repair-shop' )
				. '</a></li>';
		}

		if ( $args['show_reminder'] ) {
			$html .= '<li><a class="dropdown-item wcrb-appt-remind' . ( $disabled ? ' disabled' : '' ) . '" href="#"'
				. ' data-appointment-id="' . esc_attr( $appointment_id ) . '"'
				. ' data-customer-email="' . esc_attr( $email ) . '">'
				. '<i class="bi bi-envelope text-success me-2"></i>' . esc_html__( 'Send Reminder', 'computer-repair-shop' )
				. ( ! $licensed ? ' <span class="badge bg-secondary ms-1">' . esc_html__( 'Pro', 'computer-repair-shop' ) . '</span>' : '' )
				. '</a></li>';
		}

		if ( $args['show_delete'] ) {
			$html .= '<li><hr class="dropdown-divider" /></li>';
			$html .= '<li><a class="dropdown-item text-danger wcrb-appt-delete' . ( $disabled ? ' disabled' : '' ) . '" href="#"'
				. ' data-appointment-id="' . esc_attr( $appointment_id ) . '">'
				. '<i class="bi bi-trash me-2"></i>' . esc_html__( 'Delete', 'computer-repair-shop' )
				. '</a></li>';
		}

		$html .= '</ul></div>';

		return $html;
	}

	/**
	 * Returns the shared view modal markup as a string.
	 *
	 * Safe to call from several places in one request: the modal and the script
	 * are only emitted once, and later calls return an empty string.
	 *
	 * @param array $args See render_view_modal().
	 * @return string
	 */
	public function render_view_modal_html( $args = array() ) {
		ob_start();
		$this->render_view_modal( $args );

		return ob_get_clean();
	}

	/**
	 * Resets the "already printed" flags.
	 *
	 * Useful when a caller needs a self-contained markup string (for example a
	 * tab rendered via AJAX) that must include the modal even though another
	 * screen already printed one earlier in the same request.
	 */
	public function reset_modal_flag() {
		self::$modal_printed  = false;
		self::$script_printed = false;
	}

	/**
	 * Marks the modal as already present.
	 *
	 * Used when the page shell has printed it and a later AJAX response must
	 * not embed a second copy.
	 */
	public function keep_modal_printed() {
		self::$modal_printed = true;
	}

	/**
	 * Prints the view modal, once per request.
	 *
	 * Staff only: the config it prints includes the appointment nonce.
	 *
	 * @param array $args {
	 *     @type bool $show_reminder  Include the reminder button. Default true.
	 *     @type bool $show_print     Include the print button. Default true.
	 * }
	 */
	public function render_view_modal( $args = array() ) {
		if ( self::$modal_printed ) {
			return;
		}

		if ( ! is_user_logged_in() || ! function_exists( 'wcrb_user_is_staff' ) || ! wcrb_user_is_staff() ) {
			return;
		}

		self::$modal_printed = true;

		$args = wp_parse_args(
			$args,
			array(
				'show_reminder' => true,
				'show_print'    => true,
			)
		);

		$licensed = ( function_exists( 'wc_rs_license_state' ) && wc_rs_license_state() );

		$this->print_script();
		?>
<div class="modal fade" id="wcrbAppointmentViewModal" tabindex="-1" aria-labelledby="wcrbAppointmentViewModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-scrollable">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="wcrbAppointmentViewModalLabel">
					<i class="bi bi-calendar-check me-2"></i><?php esc_html_e( 'Appointment Details', 'computer-repair-shop' ); ?>
				</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'computer-repair-shop' ); ?>"></button>
			</div>
			<div class="modal-body">
				<div class="wcrb-appt-modal-body">
					<div class="text-center p-5">
						<div class="spinner-border text-primary"></div>
						<p class="mt-2 mb-0"><?php esc_html_e( 'Loading appointment details...', 'computer-repair-shop' ); ?></p>
					</div>
				</div>
			</div>
			<div class="modal-footer">
				<?php if ( $args['show_reminder'] && $licensed ) : ?>
					<button type="button" class="btn btn-success me-auto wcrb-appt-modal-remind" style="display:none;">
						<i class="bi bi-envelope me-1"></i><?php esc_html_e( 'Send Reminder', 'computer-repair-shop' ); ?>
					</button>
				<?php endif; ?>
				<?php if ( $args['show_print'] ) : ?>
					<button type="button" class="btn btn-primary wcrb-appt-modal-print" style="display:none;">
						<i class="bi bi-printer me-1"></i><?php esc_html_e( 'Print', 'computer-repair-shop' ); ?>
					</button>
				<?php endif; ?>
				<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
					<?php esc_html_e( 'Close', 'computer-repair-shop' ); ?>
				</button>
			</div>
		</div>
	</div>
</div>
		<?php
	}

	/**
	 * Registers the shared script once per request.
	 *
	 * The script is emitted twice on purpose:
	 *  - inline, so it works on any screen without the host template needing to
	 *    know about it;
	 *  - as an enqueued file, because the customer CRM injects its detail panel
	 *    with innerHTML and browsers never run <script> tags inserted that way.
	 *
	 * The script guards on window.WCRBAppointmentActions, so whichever copy
	 * runs first wins and handlers are never bound twice.
	 */
	public function print_script() {
		if ( self::$script_printed ) {
			return;
		}

		self::$script_printed = true;

		$config = $this->get_script_config();

		// Best effort: if this runs before the footer (the usual case), the
		// enqueue is honoured. The inline copy below always works regardless,
		// because it carries the same config literally.
		$this->enqueue_script();

		// The inline copy also carries the styles.
		?>
<style>
	.wcrb-appt-toast-wrap{position:fixed;top:1rem;right:1rem;z-index:2055;display:flex;flex-direction:column;gap:.5rem;max-width:360px}
	.wcrb-appt-toast{padding:.7rem 1rem;border-radius:.5rem;color:#fff;font-size:.9rem;box-shadow:0 .5rem 1rem rgba(0,0,0,.15);animation:wcrbApptIn .18s ease-out}
	.wcrb-appt-toast.is-success{background:#198754}
	.wcrb-appt-toast.is-error{background:#dc3545}
	@keyframes wcrbApptIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
	#wcrbAppointmentViewModal .info-card{border:1px solid #e6e8eb;border-radius:.5rem;padding:.75rem .9rem;height:100%}
	#wcrbAppointmentViewModal .info-label{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:#6c757d;margin-bottom:.15rem}
	#wcrbAppointmentViewModal .info-value{font-size:.95rem}

	/* Keep the Actions dropdown above the table and outside any clipping box.
	   A parent with overflow:auto (e.g. .table-responsive) would cut it off, so
	   the appointment tables drop that wrapper and rely on these rules. */
	.wcrb-appt-table-wrap{
		position:relative;
		z-index:1;
		/* Allow the open menu to escape the table's own box. */
		overflow:visible;
	}
	.wcrb-appt-table-wrap:has(.dropdown-menu.show){ z-index:1055 }
	.wcrb-appt-table{
		width:100%;
		margin-bottom:0;
	}
	/* The Actions cell must not clip its own dropdown either. */
	.wcrb-appt-table td.text-end,
	.wcrb-appt-table td:last-child{
		overflow:visible;
		position:relative;
	}
	.wcrb-appt-table .dropdown,
	.wcrb-appt-table .dropdown-toggle{
		position:relative;
	}
	.wcrb-appt-table .dropdown-menu{
		z-index:1060;
		min-width:12rem;
	}
	/* If a host screen keeps .table-responsive, neutralise its clipping while a
	   menu is open so the dropdown is still usable. The same class is applied to
	   any other clipping ancestor by the script below. */
	.table-responsive.wcrb-appt-has-open-menu,
	.wcrb-appt-menu-open{
		overflow:visible !important;
	}
</style>
<script>
(function () {
	'use strict';

	if ( window.WCRBAppointmentActions ) {
		return;
	}

	// The inline copy owns the config: the enqueued copy is localised separately
	// and may not have printed at all, so a shared window value is not trusted.
	var cfg = <?php echo wp_json_encode( $config ); ?>;

	window.wcrbAppointmentActionsData = cfg;

	cfg.labels = cfg.labels || {};
	cfg.statuses = cfg.statuses || [];

	/* ---------- toast ---------- */

	/**
	 * Where floating UI (toasts, dialogs) should be attached.
	 *
	 * The dashboard stylesheet hides every <body> child that is not
	 * .dashboard-wrapper, so appending to <body> produced invisible toasts.
	 */
	function uiRoot() {
		return document.querySelector( '.dashboard-wrapper' ) || document.body;
	}

	/**
	 * Refresh every appointment table row showing this appointment.
	 *
	 * The same appointment is listed on the My Account screen, the job / estimate
	 * editor and the customer CRM. A page reload would lose unsaved work on the
	 * editors, so each row is redrawn from the server's current data instead.
	 */
	function refreshAppointmentRows( appointmentId ) {
		post( 'wcrb_get_appointment_row', { appointment_id: String( appointmentId ) } )
			.then( function ( response ) {
				if ( response && response.success && response.data ) {
					applyAppointmentRow( String( appointmentId ), response.data );
				}
			} )
			.catch( function () {} );
	}

	function applyAppointmentRow( id, data ) {
		var selector = '[data-appointment-id="' + id + '"]';

		document.querySelectorAll( '.wcrb-appt-table tr' ).forEach( function ( row ) {
			if ( ! row.querySelector( '.wcrb-appt-status' + selector + ', .wcrb-appt-view' + selector ) ) {
				return;
			}

			// Status badge. Rows carry a Type badge too, so target the status one
			// explicitly (this used to repaint the Type badge instead).
			var badge = row.querySelector( '.wcrb-appt-status-cell .wcrb-appt-status-badge' )
				|| row.querySelector( '.wcrb-appt-status-cell .badge' );

			if ( badge && data.status_label ) {
				if ( data.status_css ) {
					badge.className = badge.className.replace( /bg-[a-z]+/g, 'bg-' + data.status_css );
				}
				badge.textContent = data.status_label;
			}

			// Stored status on the action links.
			row.querySelectorAll( '[data-appointment-status]' ).forEach( function ( el ) {
				el.setAttribute( 'data-appointment-status', data.status );
			} );
			row.querySelectorAll( '.wcrb-appt-status' ).forEach( function ( el ) {
				el.setAttribute( 'data-current-status', data.status );
			} );

			// Rebuild the Actions dropdown so it carries the new status.
			var dropdown = row.querySelector( '.dropdown' );
			if ( dropdown && data.actions_html ) {
				dropdown.outerHTML = data.actions_html;
			}

			// Status note cell: add, update or remove it to match the server.
			var noteCell = row.querySelector( '.wcrb-appt-status-note' );
			if ( data.status_note ) {
				if ( ! noteCell ) {
					noteCell = document.createElement( 'td' );
					noteCell.className = 'wcrb-appt-status-note small text-muted';
					noteCell.colSpan = row.children.length;
					row.appendChild( noteCell );
				}
				noteCell.textContent = data.status_note;
			} else if ( noteCell ) {
				noteCell.remove();
			}
		} );
	}

	function toast( message, isError ) {
		var wrap = document.querySelector( '.wcrb-appt-toast-wrap' );

		if ( ! wrap ) {
			wrap = document.createElement( 'div' );
			wrap.className = 'wcrb-appt-toast-wrap';
			uiRoot().appendChild( wrap );
		}

		var el = document.createElement( 'div' );
		el.className = 'wcrb-appt-toast ' + ( isError ? 'is-error' : 'is-success' );
		el.textContent = message;
		wrap.appendChild( el );

		window.setTimeout( function () {
			el.style.opacity = '0';
			el.style.transition = 'opacity .25s';
			window.setTimeout( function () { el.remove(); }, 260 );
		}, 3200 );
	}

	/* ---------- ajax ---------- */
	function post( action, data ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );

		Object.keys( data || {} ).forEach( function ( key ) {
			body.append( key, data[ key ] );
		} );

		return fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} ).then( function ( response ) {
			return response.json();
		} );
	}

	function busy( el, on, text ) {
		if ( ! el || ! el.classList ) { return; }

		if ( on ) {
			el.dataset.wcrbOriginal = el.innerHTML;
			el.setAttribute( 'aria-busy', 'true' );
			el.style.pointerEvents = 'none';
			el.innerHTML = ( text || cfg.labels.loading );
		} else {
			el.removeAttribute( 'aria-busy' );
			el.style.pointerEvents = '';
			if ( el.dataset.wcrbOriginal ) {
				el.innerHTML = el.dataset.wcrbOriginal;
				delete el.dataset.wcrbOriginal;
			}
		}
	}

	/* ---------- modal ---------- */
	function getModal() {
		return document.getElementById( 'wcrbAppointmentViewModal' );
	}

	function openView( appointmentId, status, email ) {
		var modalEl = getModal();

		if ( ! modalEl ) {
			toast( cfg.labels.failedLoad, true );
			return;
		}

		// Bootstrap may not be loaded on every screen; show the dialog with the
		// plain classes in that case instead of returning silently.
		var bootstrapModal = ( window.bootstrap && window.bootstrap.Modal ) || null;

		var body = modalEl.querySelector( '.wcrb-appt-modal-body' );
		var remind = modalEl.querySelector( '.wcrb-appt-modal-remind' );
		var printBtn = modalEl.querySelector( '.wcrb-appt-modal-print' );

		modalEl.dataset.appointmentId = appointmentId;
		modalEl.dataset.appointmentStatus = status || '';
		modalEl.dataset.customerEmail = email || '';

		if ( remind ) { remind.style.display = 'none'; }
		if ( printBtn ) { printBtn.style.display = 'none'; }

		body.innerHTML = '<div class="text-center p-5"><div class="spinner-border text-primary"></div><p class="mt-2 mb-0">'
			+ cfg.labels.loading + '</p></div>';

		if ( bootstrapModal ) {
			bootstrapModal.getOrCreateInstance( modalEl ).show();
		} else {
			modalEl.classList.add( 'show' );
			modalEl.style.display = 'block';
			modalEl.removeAttribute( 'aria-hidden' );
		}

		post( 'wcrb_get_appointment_details', { appointment_id: appointmentId } )
			.then( function ( response ) {
				if ( response && response.success ) {
					body.innerHTML = response.data.html;

					if ( remind && appointmentId ) { remind.style.display = ''; }
					if ( printBtn ) { printBtn.style.display = ''; }
				} else {
					var msg = ( response && response.data && response.data.message ) ? response.data.message : cfg.labels.failedLoad;
					body.innerHTML = '<div class="alert alert-danger mb-0"></div>';
					body.firstChild.textContent = msg;
				}
			} )
			.catch( function () {
				body.innerHTML = '<div class="alert alert-danger mb-0"></div>';
				body.firstChild.textContent = cfg.labels.failedLoad;
			} );
	}

	/* ---------- actions ---------- */
	function sendReminder( appointmentId, trigger ) {
		if ( ! appointmentId ) { return; }

		if ( ! window.confirm( cfg.labels.confirmReminder ) ) { return; }

		var original = trigger ? trigger.innerHTML : null;

		if ( trigger ) {
			// Keep the icon and append a spinner so the click visibly registers.
			trigger.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>'
				+ cfg.labels.sending;
			trigger.style.pointerEvents = 'none';
			trigger.setAttribute( 'aria-busy', 'true' );
		}

		post( 'wcrb_send_appointment_reminder', { appointment_id: appointmentId } )
			.then( function ( response ) {
				if ( response && response.success ) {
					toast( response.data.message, false );
				} else {
					toast( ( response && response.data && response.data.message ) || cfg.labels.failedLoad, true );
				}
			} )
			.catch( function () {
				toast( cfg.labels.failedLoad, true );
			} )
			.finally( function () {
				if ( trigger ) {
					trigger.innerHTML = original;
					trigger.style.pointerEvents = '';
					trigger.removeAttribute( 'aria-busy' );
				}
			} );
	}

	function deleteAppointment( appointmentId, trigger ) {
		if ( ! appointmentId ) { return; }

		if ( ! window.confirm( cfg.labels.confirmDelete ) ) { return; }

		post( 'wcrb_delete_appointment', { appointment_id: appointmentId } )
			.then( function ( response ) {
				if ( response && response.success ) {
					toast( response.data.message, false );

					var row = trigger ? trigger.closest( 'tr' ) : null;

					if ( row ) {
						row.style.transition = 'opacity .25s';
						row.style.opacity = '0';
						window.setTimeout( function () { row.remove(); }, 260 );
					}

					// Ask the host screen to refresh if it knows how.
					document.dispatchEvent( new CustomEvent( 'wcrb:appointment-changed', { detail: { id: appointmentId, action: 'deleted' } } ) );
				} else {
					toast( ( response && response.data && response.data.message ) || cfg.labels.failedLoad, true );
				}
			} )
			.catch( function () {
				toast( cfg.labels.failedLoad, true );
			} );
	}

	function changeStatus( appointmentId, currentStatus ) {
		if ( ! appointmentId ) { return; }

		// Bootstrap's JS is printed after this script on some screens, so resolve
		// it at click time instead of at load time.
		var bootstrapModal = ( window.bootstrap && window.bootstrap.Modal ) || null;

		function submitStatus( newStatus, notes, notify ) {
			post( 'wcrb_update_appointment_status', {
				appointment_id: appointmentId,
				new_status: newStatus,
				status_notes: notes || '',
				send_notification: notify === false ? '0' : '1'
			} ).then( function ( response ) {
				if ( response && response.success ) {
					toast( response.data.message, false );
					document.dispatchEvent( new CustomEvent( 'wcrb:appointment-changed', { detail: { id: appointmentId, action: 'status', status: newStatus } } ) );
					refreshAppointmentRows( appointmentId );
				} else {
					toast( ( response && response.data && response.data.message ) || cfg.labels.failedLoad, true );
				}
			} ).catch( function () {
				toast( cfg.labels.failedLoad, true );
			} );
		}

		if ( ! bootstrapModal ) {
			// No Bootstrap JS here: a native prompt still changes the status.
			var choices = cfg.statuses.map( function ( s ) { return s.value; } ).join( ', ' );
			var picked  = window.prompt( cfg.labels.statusTitle + ' (' + choices + ')', currentStatus || '' );

			if ( picked === null ) { return; }

			picked = String( picked ).trim();

			var known = cfg.statuses.filter( function ( s ) { return s.value === picked; }).length;
			if ( ! known ) {
				toast( picked, true );
				return;
			}

			submitStatus( picked, '', true );
			return;
		}

		// Build a small prompt-free dialog using a Bootstrap modal.
		var options = cfg.statuses.map( function ( s ) {
			return '<option value="' + s.value + '"' + ( s.value === currentStatus ? ' selected' : '' ) + '>' + s.label + '</option>';
		} ).join( '' );

		var host = document.createElement( 'div' );
		host.innerHTML =
			'<div class="modal fade" tabindex="-1">' +
				'<div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
					'<div class="modal-header"><h5 class="modal-title"></h5>' +
						'<button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>' +
					'<div class="modal-body">' +
						'<label class="form-label small"></label>' +
						'<select class="form-select wcrb-status-select">' + options + '</select>' +
						'<label class="form-label small mt-3"></label>' +
						'<textarea class="form-control wcrb-status-notes" rows="2"></textarea>' +
						'<div class="form-check mt-3">' +
							'<input type="checkbox" class="form-check-input wcrb-status-notify" id="wcrbStatusNotifyInline" checked>' +
							'<label class="form-check-label small" for="wcrbStatusNotifyInline"></label>' +
						'</div>' +
					'</div>' +
					'<div class="modal-footer">' +
						'<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"></button>' +
						'<button type="button" class="btn btn-primary wcrb-status-save"></button>' +
					'</div>' +
				'</div></div>' +
			'</div>';

		var modalEl = host.firstChild;
		uiRoot().appendChild( modalEl );

		var labels = modalEl.querySelectorAll( '.modal-title, .form-label, .btn-secondary, .wcrb-status-save' );
		modalEl.querySelector( '.modal-title' ).textContent = cfg.labels.statusTitle;
		modalEl.querySelectorAll( '.form-label' )[ 0 ].textContent = cfg.labels.statusLabel;
		modalEl.querySelectorAll( '.form-label' )[ 1 ].textContent = cfg.labels.statusNotes;
		modalEl.querySelector( '.btn-secondary' ).textContent = cfg.labels.cancel;
		modalEl.querySelector( '.wcrb-status-save' ).textContent = cfg.labels.save;
		modalEl.querySelector( '.form-check-label' ).textContent = cfg.labels.notifyCustomer || 'Email the customer about this change';

		var instance = bootstrapModal.getOrCreateInstance( modalEl );
		instance.show();

		modalEl.querySelector( '.wcrb-status-save' ).addEventListener( 'click', function () {
			var newStatus = modalEl.querySelector( '.wcrb-status-select' ).value;
			var notes = modalEl.querySelector( '.wcrb-status-notes' ).value;
			var notifyEl = modalEl.querySelector( '.wcrb-status-notify' );

			instance.hide();
			submitStatus( newStatus, notes, ! notifyEl || notifyEl.checked );
		} );

		modalEl.addEventListener( 'hidden.bs.modal', function () { modalEl.remove(); } );
	}

	function printAppointment() {
		var modalEl = getModal();

		if ( ! modalEl ) { return; }

		var inner = modalEl.querySelector( '.wcrb-appt-modal-body' );

		if ( ! inner ) { return; }

		var win = window.open( '', '_blank', 'width=800,height=900' );

		if ( ! win ) { return; }

		win.document.write( '<html><head><title>' + document.title + '</title>' );
		// Printed into a blank popup via document.write(), not the WordPress page, so
		// wp_enqueue_style() cannot apply here. The URL comes from PHP (includes_url)
		// so it stays correct on subdirectory installs.
		// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- stylesheet for a document.write() print popup, not the enqueued page.
		win.document.write( '<link rel="stylesheet" href="' + ( cfg.dashiconsUrl || '' ) + '" />' );
		win.document.write( '<style>body{font-family:Arial,Helvetica,sans-serif;padding:24px;font-size:13px}'
			+ '.info-card{border:1px solid #ddd;border-radius:6px;padding:10px;margin-bottom:10px}'
			+ '.info-label{font-size:11px;text-transform:uppercase;color:#666;letter-spacing:.04em}'
			+ '.info-value{font-size:14px;margin-top:2px}'
			+ '.row{display:flex;flex-wrap:wrap;gap:10px}.col-md-6{width:48%}.col-12{width:100%}'
			+ '.badge{display:inline-block;padding:2px 8px;border-radius:10px;background:#eee;font-size:11px}'
			+ '</style></head><body>' );
		win.document.write( inner.innerHTML );
		win.document.write( '</body></html>' );
		win.document.close();
		win.focus();

		window.setTimeout( function () {
			win.print();
			win.close();
		}, 300 );
	}

	/* ---------- dropdown containment ---------- */

	/*
	 * An ancestor with overflow:hidden clips an open dropdown. On the job editor
	 * that ancestor is the .card.job-widget (it hides overflow so its table keeps
	 * rounded corners); on some screens it is .table-responsive.
	 *
	 * Rather than removing those globally, mark every clipping ancestor while a
	 * menu is open and release it, then clean up on close.
	 */
	var openedBy = null;

	function getClippers( toggle ) {
		var clippers = [];
		var node = toggle ? toggle.parentElement : null;

		while ( node && node !== document.body ) {
			var style = window.getComputedStyle( node );
			var overflow = ( style.overflow || '' ) + ( style.overflowX || '' ) + ( style.overflowY || '' );

			if ( /hidden|auto|scroll/.test( overflow ) ) {
				clippers.push( node );
			}

			node = node.parentElement;
		}

		return clippers;
	}

	function releaseClippers( toggle ) {
		var clippers = getClippers( toggle );

		clippers.forEach( function ( el ) {
			el.classList.add( 'wcrb-appt-menu-open' );
		} );

		openedBy = { toggle: toggle, clippers: clippers };
	}

	function restoreClippers( toggle ) {
		if ( ! openedBy || openedBy.toggle !== toggle ) {
			return;
		}

		openedBy.clippers.forEach( function ( el ) {
			el.classList.remove( 'wcrb-appt-menu-open' );
		} );

		openedBy = null;
	}

	document.addEventListener( 'show.bs.dropdown', function ( event ) {
		var toggle = event.target.closest( '.wcrb-appt-table .dropdown-toggle, .wcrb-appt-table-wrap .dropdown-toggle' );

		if ( ! toggle ) {
			return;
		}

		// A previous menu may still be open; close it out first.
		if ( openedBy && openedBy.toggle !== toggle ) {
			restoreClippers( openedBy.toggle );
		}

		releaseClippers( toggle );
	} );

	document.addEventListener( 'hide.bs.dropdown', function ( event ) {
		var toggle = event.target.closest( '.wcrb-appt-table .dropdown-toggle, .wcrb-appt-table-wrap .dropdown-toggle' );

		if ( ! toggle ) {
			return;
		}

		restoreClippers( toggle );
	} );

	/* ---------- wiring ---------- */
	document.addEventListener( 'click', function ( event ) {
		var view   = event.target.closest( '.wcrb-appt-view' );
		var remind = event.target.closest( '.wcrb-appt-remind' );
		var del    = event.target.closest( '.wcrb-appt-delete' );
		var status = event.target.closest( '.wcrb-appt-status' );

		if ( view ) {
			event.preventDefault();
			openView( view.dataset.appointmentId, view.dataset.appointmentStatus, view.dataset.customerEmail );
			return;
		}

		if ( remind ) {
			event.preventDefault();
			if ( remind.classList.contains( 'disabled' ) ) { return; }
			sendReminder( remind.dataset.appointmentId, remind );
			return;
		}

		if ( status ) {
			event.preventDefault();
			if ( status.classList.contains( 'disabled' ) ) { return; }
			changeStatus( status.dataset.appointmentId, status.dataset.currentStatus );
			return;
		}

		if ( del ) {
			event.preventDefault();
			if ( del.classList.contains( 'disabled' ) ) { return; }
			deleteAppointment( del.dataset.appointmentId, del );
		}
	} );

	// Modal footer buttons.
	document.addEventListener( 'click', function ( event ) {
		var modalEl = getModal();

		if ( ! modalEl ) { return; }

		if ( event.target.closest( '.wcrb-appt-modal-remind' ) ) {
			event.preventDefault();
			sendReminder( modalEl.dataset.appointmentId, event.target.closest( '.wcrb-appt-modal-remind' ) );
		}

		if ( event.target.closest( '.wcrb-appt-modal-print' ) ) {
			event.preventDefault();
			printAppointment();
		}
	} );

	window.WCRBAppointmentActions = {
		openView: openView,
		sendReminder: sendReminder,
		changeStatus: changeStatus,
		deleteAppointment: deleteAppointment,
		toast: toast
	};
}());
</script>
		<?php
	}

	/**
	 * Status choices for the status modal.
	 *
	 * @return array
	 */
	private function get_status_options() {
		$options = array();

		if ( function_exists( 'WC_CR_APPOINTMENTS_MANAGEMENT' ) ) {
			$manager  = WC_CR_APPOINTMENTS_MANAGEMENT();
			$statuses = $manager->get_appointment_statuses();

			if ( is_array( $statuses ) ) {
				foreach ( $statuses as $value => $label ) {
					if ( 'trashed' === $value ) {
						continue;
					}

					$options[] = array(
						'value' => $value,
						'label' => is_string( $label ) ? $label : ucfirst( $value ),
					);
				}
			}
		}

		return $options;
	}

	/**
	 * Convenience: prints the actions cell contents for a table row.
	 *
	 * @param object $appointment Appointment row.
	 * @param array  $args        See get_actions_dropdown().
	 */
	public function render_actions_cell( $appointment, $args = array() ) {
		echo $this->get_actions_dropdown( $appointment, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
	}
}

endif;
