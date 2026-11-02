/**
 * RepairBuddy — Appointment actions
 *
 * Handles the View Details modal and the row actions (change status, send
 * reminder, delete) used by the appointments screen, the job / estimate editor
 * and the customer CRM.
 *
 * Loaded as a real enqueued script rather than inline markup, because the CRM
 * injects its detail panel with innerHTML, and browsers never execute <script>
 * tags inserted that way.
 *
 * @package computer-repair-shop
 */
(function () {
	'use strict';

	if ( window.WCRBAppointmentActions ) {
		return;
	}

	var cfg = window.wcrbAppointmentActionsData || {};

	cfg.labels = cfg.labels || {};
	cfg.statuses = cfg.statuses || [];

	/* ---------------------------------------------------------------------
	 * Toast
	 * ------------------------------------------------------------------ */

	function toast( message, isError ) {
		var wrap = document.querySelector( '.wcrb-appt-toast-wrap' );

		if ( ! wrap ) {
			wrap = document.createElement( 'div' );
			wrap.className = 'wcrb-appt-toast-wrap';
			document.body.appendChild( wrap );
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

	/* ---------------------------------------------------------------------
	 * AJAX
	 * ------------------------------------------------------------------ */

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

	function label( key, fallback ) {
		return cfg.labels[ key ] || fallback || '';
	}

	/* ---------------------------------------------------------------------
	 * Keyboard-accessible dropdown
	 *
	 * The rows can be injected after page load (CRM), where Bootstrap's own
	 * delegated handler may not have been bound yet. A tiny local toggle keeps
	 * the menu working regardless of how the HTML arrived.
	 * ------------------------------------------------------------------ */

	function toggleMenu( toggle ) {
		var parent = toggle.parentElement;
		var menu = parent ? parent.querySelector( '.dropdown-menu' ) : null;

		if ( ! menu ) {
			return;
		}

		var isOpen = menu.classList.contains( 'show' );

		// Close any other open menus first.
		document.querySelectorAll( '.wcrb-appt-table .dropdown-menu.show' ).forEach( function ( other ) {
			if ( other !== menu ) {
				other.classList.remove( 'show' );
			}
		} );

		menu.classList.toggle( 'show', ! isOpen );
		toggle.setAttribute( 'aria-expanded', isOpen ? 'false' : 'true' );
	}

	function closeAllMenus() {
		document.querySelectorAll( '.wcrb-appt-table .dropdown-menu.show' ).forEach( function ( menu ) {
			menu.classList.remove( 'show' );
		} );
	}

	/* ---------------------------------------------------------------------
	 * Dropdown containment
	 *
	 * An ancestor with overflow:hidden clips an open dropdown. On the job editor
	 * that ancestor is the .card.job-widget (it hides overflow so its table keeps
	 * rounded corners); elsewhere it can be .table-responsive.
	 *
	 * Rather than removing those globally, mark every clipping ancestor while a
	 * menu is open and release it, then clean up on close.
	 * ------------------------------------------------------------------ */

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

	/* ---------------------------------------------------------------------
	 * View modal
	 * ------------------------------------------------------------------ */

	function getModal() {
		return document.getElementById( 'wcrbAppointmentViewModal' );
	}

	function showModal( modalEl ) {
		if ( window.bootstrap && window.bootstrap.Modal ) {
			window.bootstrap.Modal.getOrCreateInstance( modalEl ).show();
			return;
		}

		// Fallback when Bootstrap's JS is not present.
		modalEl.classList.add( 'show' );
		modalEl.style.display = 'block';
		modalEl.removeAttribute( 'aria-hidden' );
	}

	function openView( appointmentId, status, email ) {
		var modalEl = getModal();

		if ( ! modalEl ) {
			// The modal lives in the page shell; if it is missing we still want a
			// useful message rather than a dead click.
			toast( label( 'failedLoad', 'Failed to load appointment details.' ), true );
			return;
		}

		var body = modalEl.querySelector( '.wcrb-appt-modal-body' );
		var remind = modalEl.querySelector( '.wcrb-appt-modal-remind' );
		var printBtn = modalEl.querySelector( '.wcrb-appt-modal-print' );

		modalEl.dataset.appointmentId = appointmentId;
		modalEl.dataset.appointmentStatus = status || '';
		modalEl.dataset.customerEmail = email || '';

		if ( remind ) { remind.style.display = 'none'; }
		if ( printBtn ) { printBtn.style.display = 'none'; }

		body.innerHTML = '<div class="text-center p-5"><div class="spinner-border text-primary"></div><p class="mt-2 mb-0">'
			+ label( 'loading', 'Loading appointment details...' ) + '</p></div>';

		showModal( modalEl );

		post( 'wcrb_get_appointment_details', { appointment_id: appointmentId } )
			.then( function ( response ) {
				if ( response && response.success ) {
					body.innerHTML = response.data.html;

					if ( remind && appointmentId ) { remind.style.display = ''; }
					if ( printBtn ) { printBtn.style.display = ''; }
				} else {
					var msg = ( response && response.data && response.data.message ) ? response.data.message : label( 'failedLoad', 'Failed to load appointment details.' );
					body.innerHTML = '<div class="alert alert-danger mb-0"></div>';
					body.firstChild.textContent = msg;
				}
			} )
			.catch( function () {
				body.innerHTML = '<div class="alert alert-danger mb-0"></div>';
				body.firstChild.textContent = label( 'failedLoad', 'Failed to load appointment details.' );
			} );
	}

	/* ---------------------------------------------------------------------
	 * Actions
	 * ------------------------------------------------------------------ */

	function sendReminder( appointmentId, trigger ) {
		if ( ! appointmentId ) { return; }

		if ( ! window.confirm( label( 'confirmReminder', 'Send the appointment confirmation email again to this customer?' ) ) ) {
			return;
		}

		var original = trigger ? trigger.innerHTML : null;

		if ( trigger ) {
			trigger.innerHTML = label( 'sending', 'Sending...' );
			trigger.style.pointerEvents = 'none';
		}

		post( 'wcrb_send_appointment_reminder', { appointment_id: appointmentId } )
			.then( function ( response ) {
				if ( response && response.success ) {
					toast( response.data.message, false );
				} else {
					toast( ( response && response.data && response.data.message ) || label( 'failedLoad', 'Request failed.' ), true );
				}
			} )
			.catch( function () {
				toast( label( 'failedLoad', 'Request failed.' ), true );
			} )
			.finally( function () {
				if ( trigger ) {
					trigger.innerHTML = original;
					trigger.style.pointerEvents = '';
				}
			} );
	}

	function deleteAppointment( appointmentId, trigger ) {
		if ( ! appointmentId ) { return; }

		if ( ! window.confirm( label( 'confirmDelete', 'Are you sure you want to delete this appointment?' ) ) ) {
			return;
		}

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

					document.dispatchEvent( new CustomEvent( 'wcrb:appointment-changed', { detail: { id: appointmentId, action: 'deleted' } } ) );
				} else {
					toast( ( response && response.data && response.data.message ) || label( 'failedLoad', 'Request failed.' ), true );
				}
			} )
			.catch( function () {
				toast( label( 'failedLoad', 'Request failed.' ), true );
			} );
	}

	function changeStatus( appointmentId, currentStatus ) {
		if ( ! appointmentId ) { return; }

		if ( ! window.bootstrap || ! window.bootstrap.Modal ) {
			toast( 'Status change needs Bootstrap JS.', true );
			return;
		}

		var options = cfg.statuses.map( function ( s ) {
			return '<option value="' + s.value + '"' + ( s.value === currentStatus ? ' selected' : '' ) + '>' + s.label + '</option>';
		} ).join( '' );

		var host = document.createElement( 'div' );
		host.innerHTML =
			'<div class="modal fade" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
				'<div class="modal-header"><h5 class="modal-title"></h5>' +
					'<button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>' +
				'<div class="modal-body">' +
					'<label class="form-label small"></label>' +
					'<select class="form-select wcrb-status-select">' + options + '</select>' +
					'<label class="form-label small mt-3"></label>' +
					'<textarea class="form-control wcrb-status-notes" rows="2"></textarea>' +
				'</div>' +
				'<div class="modal-footer">' +
					'<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"></button>' +
					'<button type="button" class="btn btn-primary wcrb-status-save"></button>' +
				'</div>' +
			'</div></div></div>';

		var modalEl = host.firstChild;
		document.body.appendChild( modalEl );

		modalEl.querySelector( '.modal-title' ).textContent = label( 'statusTitle', 'Change appointment status' );
		modalEl.querySelectorAll( '.form-label' )[ 0 ].textContent = label( 'statusLabel', 'New status' );
		modalEl.querySelectorAll( '.form-label' )[ 1 ].textContent = label( 'statusNotes', 'Notes (optional)' );
		modalEl.querySelector( '.btn-secondary' ).textContent = label( 'cancel', 'Cancel' );
		modalEl.querySelector( '.wcrb-status-save' ).textContent = label( 'save', 'Update Status' );

		var instance = window.bootstrap.Modal.getOrCreateInstance( modalEl );
		instance.show();

		modalEl.querySelector( '.wcrb-status-save' ).addEventListener( 'click', function () {
			var btn = this;
			var newStatus = modalEl.querySelector( '.wcrb-status-select' ).value;
			var notes = modalEl.querySelector( '.wcrb-status-notes' ).value;

			btn.disabled = true;

			post( 'wcrb_update_appointment_status', {
				appointment_id: appointmentId,
				new_status: newStatus,
				status_notes: notes
			} ).then( function ( response ) {
				if ( response && response.success ) {
					toast( response.data.message, false );
					instance.hide();
					document.dispatchEvent( new CustomEvent( 'wcrb:appointment-changed', { detail: { id: appointmentId, action: 'status', status: newStatus } } ) );
				} else {
					toast( ( response && response.data && response.data.message ) || label( 'failedLoad', 'Request failed.' ), true );
				}
			} ).catch( function () {
				toast( label( 'failedLoad', 'Request failed.' ), true );
			} ).finally( function () {
				btn.disabled = false;
			} );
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

	/* ---------------------------------------------------------------------
	 * Wiring — delegated, so injected tables work automatically
	 * ------------------------------------------------------------------ */

	document.addEventListener( 'click', function ( event ) {
		// Toggle button for the row actions menu.
		var toggle = event.target.closest( '.wcrb-appt-table .dropdown-toggle' );

		if ( toggle ) {
			event.preventDefault();
			event.stopPropagation();
			toggleMenu( toggle );
			releaseClippers( toggle );
			return;
		}

		var view   = event.target.closest( '.wcrb-appt-view' );
		var remind = event.target.closest( '.wcrb-appt-remind' );
		var del    = event.target.closest( '.wcrb-appt-delete' );
		var status = event.target.closest( '.wcrb-appt-status' );

		if ( view ) {
			event.preventDefault();
			openView( view.dataset.appointmentId, view.dataset.appointmentStatus, view.dataset.customerEmail );
			closeAllMenus();
			return;
		}

		if ( remind ) {
			event.preventDefault();
			closeAllMenus();
			if ( remind.classList.contains( 'disabled' ) ) { return; }
			sendReminder( remind.dataset.appointmentId, remind );
			return;
		}

		if ( status ) {
			event.preventDefault();
			closeAllMenus();
			if ( status.classList.contains( 'disabled' ) ) { return; }
			changeStatus( status.dataset.appointmentId, status.dataset.currentStatus );
			return;
		}

		if ( del ) {
			event.preventDefault();
			closeAllMenus();
			if ( del.classList.contains( 'disabled' ) ) { return; }
			deleteAppointment( del.dataset.appointmentId, del );
			return;
		}

		// Clicking anywhere else closes open menus.
		if ( ! event.target.closest( '.dropdown-menu' ) ) {
			closeAllMenus();
			if ( openedBy ) {
				restoreClippers( openedBy.toggle );
			}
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

	// Close menus on Escape.
	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key ) {
			closeAllMenus();
			if ( openedBy ) {
				restoreClippers( openedBy.toggle );
			}
		}
	} );

	window.WCRBAppointmentActions = {
		openView: openView,
		sendReminder: sendReminder,
		changeStatus: changeStatus,
		deleteAppointment: deleteAppointment,
		toast: toast,
		closeAllMenus: closeAllMenus
	};
}());
