/**
 * Auto Sync Calendar - settings tab interactions.
 *
 * Handles Connect (load calendars), Sync now and Disconnect. The form itself
 * is saved by the generic form[data-async] handler in ajax_scripts.js.
 *
 * @package computer-repair-shop
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $panel = $( '#wcrb_calendar_sync' );

		if ( ! $panel.length ) {
			return;
		}

		var ajaxUrl = ( typeof ajax_obj !== 'undefined' && ajax_obj.ajax_url ) ? ajax_obj.ajax_url : '';
		var nonce   = $panel.find( 'input[name="wcrb_calendar_sync_nonce_field"]' ).val();

		/**
		 * Posts to one of the sync AJAX actions.
		 */
		function post( action, extra ) {
			var data = $.extend(
				{
					action: action,
					nonce: nonce
				},
				extra || {}
			);

			return $.ajax( {
				type: 'POST',
				url: ajaxUrl,
				data: data,
				dataType: 'json'
			} );
		}

		/**
		 * Shows a result note next to a button.
		 */
		function note( $target, message, isError ) {
			$target
				.removeClass( 'text-success text-danger' )
				.addClass( isError ? 'text-danger' : 'text-success' )
				.text( message );
		}

		// Only show the credential panel for the selected provider.
		function refreshProviderPanel() {
			var selected = $panel.find( 'input[name="wcrb_calendar_sync_provider"]:checked' ).val();

			$panel.find( '.calendar-provider-panel' ).each( function () {
				var $this = $( this );

				if ( $this.attr( 'data-provider' ) === selected ) {
					$this.show();
				} else {
					$this.hide();
				}
			} );
		}

		$panel.on( 'change', 'input[name="wcrb_calendar_sync_provider"]', refreshProviderPanel );
		refreshProviderPanel();

		// Connect and load the Apple calendar list.
		$panel.on( 'click', '.wcrb-calendar-connect', function ( e ) {
			e.preventDefault();

			var $btn   = $( this );
			var $note  = $panel.find( '.wcrb-connect-result' );
			var original = $btn.text();

			$btn.prop( 'disabled', true ).text( original + '…' );

			post( 'wcrb_calendar_sync_calendars' )
				.done( function ( response ) {
					if ( response && response.success ) {
						var calendars = ( response.data && response.data.calendars ) || [];
						var $select   = $panel.find( '#wcrb_calendar_apple_calendar_url' );
						var current   = $select.val();

						$select.empty();

						if ( ! calendars.length ) {
							$select.append( $( '<option>' ).val( '' ).text( 'No calendars found' ) );
						}

						$.each( calendars, function ( i, calendar ) {
							$select.append( $( '<option>' ).val( calendar.url ).text( calendar.name ) );
						} );

						if ( current ) {
							$select.val( current );
						}

						note( $note, 'Connected. Found ' + calendars.length + ' calendar(s).', false );
					} else {
						note( $note, ( response.data && response.data.message ) || 'Could not connect.', true );
					}
				} )
				.fail( function () {
					note( $note, 'Request failed. Please try again.', true );
				} )
				.always( function () {
					$btn.prop( 'disabled', false ).text( original );
				} );
		} );

		// Google: reload the calendar list once connected.
		$panel.on( 'click', '.wcrb-google-reload', function ( e ) {
			e.preventDefault();

			var $btn  = $( this );
			var $note = $panel.find( '.wcrb-google-result' );
			var original = $btn.text();

			$btn.prop( 'disabled', true ).text( original + '…' );

			post( 'wcrb_google_calendars' )
				.done( function ( response ) {
					if ( response && response.success ) {
						fillGoogleCalendars( ( response.data && response.data.calendars ) || [] );
						note( $note, 'Calendar list refreshed.', false );
					} else {
						note( $note, ( response.data && response.data.message ) || 'Could not load calendars.', true );
					}
				} )
				.fail( function () {
					note( $note, 'Request failed. Please try again.', true );
				} )
				.always( function () {
					$btn.prop( 'disabled', false ).text( original );
				} );
		} );

		// Google: disconnect and revoke the token.
		$panel.on( 'click', '.wcrb-google-disconnect', function ( e ) {
			e.preventDefault();

			if ( ! window.confirm( 'Disconnect Google Calendar? Synced events stay in Google but will stop updating.' ) ) {
				return;
			}

			var $btn  = $( this );
			var $note = $panel.find( '.wcrb-google-result' );

			post( 'wcrb_google_disconnect' )
				.done( function ( response ) {
					note( $note, ( response.data && response.data.message ) || 'Disconnected.', false );
					window.location.reload();
				} )
				.fail( function () {
					note( $note, 'Request failed. Please try again.', true );
				} );
		} );

		/**
		 * Rebuilds the Google calendar dropdown.
		 */
		function fillGoogleCalendars( calendars ) {
			var $select = $panel.find( '#wcrb_calendar_google_calendar_id' );
			var current = $select.val();

			$select.empty().append( $( '<option>' ).val( '' ).text( 'Select a calendar' ) );

			$.each( calendars, function ( i, calendar ) {
				var label = calendar.name || calendar.id;

				if ( calendar.primary ) {
					label += ' (primary)';
				}

				$select.append( $( '<option>' ).val( calendar.id ).text( label ) );
			} );

			if ( current ) {
				$select.val( current );
			}
		}

		/**
		 * Rebuilds the Outlook calendar dropdown.
		 */
		function fillOutlookCalendars( calendars ) {
			var $select = $panel.find( '#wcrb_calendar_outlook_calendar_id' );
			var current = $select.val();

			$select.empty().append( $( '<option>' ).val( '' ).text( 'Select a calendar' ) );

			$.each( calendars, function ( i, calendar ) {
				var label = calendar.name || calendar.id;

				if ( calendar.primary ) {
					label += ' (default)';
				}

				$select.append( $( '<option>' ).val( calendar.id ).text( label ) );
			} );

			if ( current ) {
				$select.val( current );
			}
		}

		// Outlook: reload the calendar list.
		$panel.on( 'click', '.wcrb-outlook-reload', function ( e ) {
			e.preventDefault();

			var $btn  = $( this );
			var $note = $panel.find( '.wcrb-outlook-result' );
			var original = $btn.text();

			$btn.prop( 'disabled', true ).text( original + '…' );

			post( 'wcrb_outlook_calendars' )
				.done( function ( response ) {
					if ( response && response.success ) {
						fillOutlookCalendars( ( response.data && response.data.calendars ) || [] );
						note( $note, 'Calendar list refreshed.', false );
					} else {
						note( $note, ( response.data && response.data.message ) || 'Could not load calendars.', true );
					}
				} )
				.fail( function () {
					note( $note, 'Request failed. Please try again.', true );
				} )
				.always( function () {
					$btn.prop( 'disabled', false ).text( original );
				} );
		} );

		// Outlook: disconnect.
		$panel.on( 'click', '.wcrb-outlook-disconnect', function ( e ) {
			e.preventDefault();

			if ( ! window.confirm( 'Disconnect Outlook Calendar? Synced events stay in Outlook but will stop updating.' ) ) {
				return;
			}

			var $note = $panel.find( '.wcrb-outlook-result' );

			post( 'wcrb_outlook_disconnect' )
				.done( function ( response ) {
					note( $note, ( response.data && response.data.message ) || 'Disconnected.', false );
					window.location.reload();
				} )
				.fail( function () {
					note( $note, 'Request failed. Please try again.', true );
				} );
		} );

		// Run a full sync now.
		$panel.on( 'click', '.wcrb-calendar-sync-now', function ( e ) {
			e.preventDefault();

			var $btn  = $( this );
			var $note = $panel.find( '.wcrb-sync-result' );
			var original = $btn.text();

			$btn.prop( 'disabled', true ).text( original + '…' );

			post( 'wcrb_calendar_sync_now' )
				.done( function ( response ) {
					if ( response && response.success ) {
						note( $note, ( response.data && response.data.message ) || 'Sync finished.', false );
					} else {
						note( $note, ( response.data && response.data.message ) || 'Sync failed.', true );
					}
				} )
				.fail( function () {
					note( $note, 'Request failed. Please try again.', true );
				} )
				.always( function () {
					$btn.prop( 'disabled', false ).text( original );
				} );
		} );
	} );
}( jQuery ) );
