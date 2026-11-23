/**
 * Next Service Search - My Account guest tab.
 *
 * Searches customers by the fields the shop enabled (email and/or phone, optionally
 * with address and zip) and renders upcoming next service dates.
 * Wording is supplied by the server through the wcrbNextService object.
 */
jQuery( function ( $ ) {

    if ( ! window.wcrbNextService ) {
        return;
    }

    var i18n = wcrbNextService.i18n ? wcrbNextService.i18n : {};

    /**
     * Get or create the outer results container (full width, outside the card).
     *
     * @return {jQuery}
     */
    function getResultsContainer() {
        var $container = $( '#next-service-results-outer' );

        if ( $container.length === 0 ) {
            $container = $( '<div id="next-service-results-outer" class="container-fluid mt-4"></div>' );

            var $card = $( '.auth-card' );
            if ( $card.length ) {
                $card.closest( '.container' ).after( $container );
            } else {
                $( 'body' ).append( $container );
            }
        }

        return $container;
    }

    /**
     * Collect the fields the server rendered into the form.
     *
     * Only inputs that exist are sent, so the same script works whatever the
     * shop owner enabled in settings.
     *
     * @return {object}
     */
    function collectFields() {
        var fields = {};
        var names = [ 'contact', 'email', 'phone', 'zip', 'address' ];

        $.each( names, function ( i, name ) {
            var $input = $( '#next-service-search-form [name="' + name + '"]' );

            if ( $input.length ) {
                fields[ name ] = $.trim( $input.val() || '' );
            }
        } );

        return fields;
    }

    /**
     * Perform the AJAX search.
     *
     * @param {object} fields Field name/value pairs.
     */
    function performSearch( fields ) {
        var $btn = $( '#next-service-search-btn' );
        $btn.prop( 'disabled', true ).html(
            '<span class="spinner-border spinner-border-sm"></span> ' + ( i18n.searching || '' )
        );

        var $container = getResultsContainer();
        $container.html(
            '<div class="text-center p-4"><div class="spinner-border text-primary" role="status">' +
            '<span class="visually-hidden">Loading...</span></div></div>'
        );

        var payload = $.extend( {
            action: 'wcrb_next_service_search',
            nonce: wcrbNextService.nonce
        }, fields );

        $.post( wcrbNextService.ajax_url, payload, function ( response ) {
            $btn.prop( 'disabled', false ).html( '<i class="bi bi-search me-2"></i>' + ( i18n.search || '' ) );

            if ( response.success ) {
                $container.html( '<div class="next-service-results-wrapper">' + response.data.html + '</div>' );
                $container[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'start' } );
            } else {
                $container.html( '<div class="alert alert-danger">' + response.data.message + '</div>' );
            }
        } ).fail( function () {
            $btn.prop( 'disabled', false ).html( '<i class="bi bi-search me-2"></i>' + ( i18n.search || '' ) );
            $container.html( '<div class="alert alert-danger">' + ( i18n.error || '' ) + '</div>' );
        } );
    }

    // Handle form submit.
    $( '#next-service-search-form' ).on( 'submit', function ( e ) {
        e.preventDefault();

        var fields = collectFields();
        var missing = false;

        // Every rendered input is required by the server's configuration.
        $.each( $( '#next-service-search-form input' ), function () {
            if ( ! $.trim( $( this ).val() || '' ) ) {
                missing = true;
            }
        } );

        if ( missing ) {
            alert( i18n.fill_fields || '' );
            return;
        }

        performSearch( fields );
    } );

    // Toggle the full width class on the card when the next service tab is shown.
    document.addEventListener( 'shown.bs.tab', function ( e ) {
        var card = document.querySelector( '.auth-card' );
        if ( ! card ) {
            return;
        }

        if ( e.target.id === 'next-service-tab' ) {
            card.classList.add( 'next-service-full-width' );
        } else {
            card.classList.remove( 'next-service-full-width' );
        }
    } );

    // Auto-search when query strings are present (e.g. scanned from a printed tag).
    var urlParams = new URLSearchParams( window.location.search );

    var emailParam   = urlParams.get( 'clean_email' );
    var phoneParam   = urlParams.get( 'clean_phone' );
    var zipParam     = urlParams.get( 'clean_zip' );
    var addressParam = urlParams.get( 'clean_address' );

    /*
     * Older links carried a single `clean_contact` value. Treat it as an e-mail or
     * a phone number so previously printed tags keep working.
     */
    var legacyContact = urlParams.get( 'clean_contact' );
    if ( legacyContact ) {
        if ( ! emailParam && /@/.test( legacyContact ) ) {
            emailParam = legacyContact;
        } else if ( ! phoneParam && /^[0-9+()\-.\s]{6,}$/.test( legacyContact ) ) {
            phoneParam = legacyContact;
        }
    }

    var hasParam = emailParam || phoneParam || zipParam || addressParam;

    if ( hasParam ) {
        // Fill whichever fields the form actually has.
        var map = {
            '#next_service_email': emailParam,
            '#next_service_phone': phoneParam,
            '#next_service_zip': zipParam,
            '#next_service_address': addressParam
        };

        $.each( map, function ( selector, value ) {
            if ( ! value ) {
                return;
            }
            var $field = $( selector );
            if ( $field.length ) {
                $field.val( value );
            }
        } );

        var triggerEl = document.querySelector( '#next-service-tab' );
        if ( triggerEl ) {
            if ( typeof bootstrap !== 'undefined' && bootstrap.Tab ) {
                new bootstrap.Tab( triggerEl ).show();
            } else {
                triggerEl.click();
            }
        }

        setTimeout( function () {
            var fields = collectFields();
            /*
             * In AND mode every field must be supplied, so only search automatically
             * when the link carried them all. Otherwise let the visitor fill the rest.
             */
            var complete = true;
            $( '#next-service-search-form input' ).each( function () {
                if ( ! $.trim( $( this ).val() || '' ) ) {
                    complete = false;
                }
            } );

            if ( complete || ( wcrbNextService.matchMode || 'AND' ) === 'OR' ) {
                performSearch( fields );
            }
        }, 500 );
    }
} );
