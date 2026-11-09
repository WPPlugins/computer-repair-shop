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

	// Without an AJAX URL the actions could only ever fail silently, so say so
	// plainly instead of leaving dead buttons.
	if ( ! cfg.ajaxUrl || ! cfg.nonce ) {
		return;
	}

	/* ---------------------------------------------------------------------
	 * Toast
	 * ------------------------------------------------------------------ */

	/**
	 * Where floating UI (toasts, dialogs) should be attached.
	 *
	 * The dashboard stylesheet hides every <body> child that is not
	 * .dashboard-wrapper, so appending to <body> produced invisible toasts.
	 *
	 * @return {Element}
	 */
	function uiRoot() {
		return document.querySelector( '.dashboard-wrapper' ) || document.body;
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

	/**
	 * Refresh every appointment table row showing this appointment.
	 *
	 * The same appointment is listed on the My Account screen, the job / estimate
	 * editor and the customer CRM. A page reload would lose unsaved work on the
	 * editors, so each row is redrawn from the server's current data instead.
	 *
	 * @param {number|string} appointmentId Appointment id.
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
			// Keep the icon and append a spinner so the click visibly registers;
			// the old version replaced the whole label and looked frozen.
			trigger.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>'
				+ label( 'sending', 'Sending...' );
			trigger.style.pointerEvents = 'none';
			trigger.setAttribute( 'aria-busy', 'true' );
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
					trigger.removeAttribute( 'aria-busy' );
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

		// Bootstrap's JS is printed after this script on some screens, so resolve
		// it at click time (not at load time) and fall back to the native dialog
		// rather than throwing and doing nothing.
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
					// Refresh every table on the page that shows this appointment.
					refreshAppointmentRows( appointmentId );
				} else {
					toast( ( response && response.data && response.data.message ) || label( 'failedLoad', 'Request failed.' ), true );
				}
			} ).catch( function () {
				toast( label( 'failedLoad', 'Request failed.' ), true );
			} );
		}

		if ( ! bootstrapModal ) {
			// No Bootstrap JS on this screen: use a native prompt so the action
			// still works instead of failing silently.
			var choices = cfg.statuses.map( function ( s ) { return s.value; } ).join( ', ' );
			var picked  = window.prompt( label( 'statusTitle', 'Change appointment status' ) + ' (' + choices + ')', currentStatus || '' );

			if ( picked === null ) { return; }

			picked = String( picked ).trim();

			var known = cfg.statuses.filter( function ( s ) { return s.value === picked; }).length;
			if ( ! known ) {
				toast( label( 'invalidStatus', 'Unknown status: ' ) + picked, true );
				return;
			}

			submitStatus( picked, '', true );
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
					'<div class="form-check mt-3">' +
						'<input type="checkbox" class="form-check-input wcrb-status-notify" id="wcrbStatusNotify" checked>' +
						'<label class="form-check-label small" for="wcrbStatusNotify"></label>' +
					'</div>' +
				'</div>' +
				'<div class="modal-footer">' +
					'<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"></button>' +
					'<button type="button" class="btn btn-primary wcrb-status-save"></button>' +
				'</div>' +
			'</div></div></div>';

		var modalEl = host.firstChild;
		uiRoot().appendChild( modalEl );

		modalEl.querySelector( '.modal-title' ).textContent = label( 'statusTitle', 'Change appointment status' );
		modalEl.querySelectorAll( '.form-label' )[ 0 ].textContent = label( 'statusLabel', 'New status' );
		modalEl.querySelectorAll( '.form-label' )[ 1 ].textContent = label( 'statusNotes', 'Notes (optional)' );
		modalEl.querySelector( '.btn-secondary' ).textContent = label( 'cancel', 'Cancel' );
		modalEl.querySelector( '.wcrb-status-save' ).textContent = label( 'save', 'Update Status' );
		modalEl.querySelector( '.form-check-label' ).textContent = label( 'notifyCustomer', 'Email the customer about this change' );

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
