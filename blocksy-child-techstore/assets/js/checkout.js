/**
 * Finalizarea comenzii: dacă se apasă „Plasează comanda” fără bifa de termeni,
 * mesajul apare chiar sub căsuță, căsuța se evidențiază și pagina derulează până la ea.
 * (Mesajul WooCommerce de sus rămâne; acesta e lângă locul unde trebuie făcută acțiunea.)
 */
( function ( $ ) {
	'use strict';
	if ( ! $ || ! window.tsCheckout ) {
		return;
	}

	function wrapper() {
		return $( '.woocommerce-terms-and-conditions-wrapper' );
	}

	function clear() {
		wrapper().removeClass( 'ts-terms-invalid' );
		$( '.ts-terms-error' ).remove();
		$( '#terms' ).removeAttr( 'aria-invalid aria-describedby' );
	}

	function show() {
		var $terms = $( '#terms' );
		var $row = $terms.closest( '.form-row' );
		if ( ! $row.length ) {
			return;
		}
		clear();
		wrapper().addClass( 'ts-terms-invalid' );
		$( '<p class="ts-terms-error" id="ts-terms-error" role="alert"></p>' ).text( window.tsCheckout.termsError ).insertAfter( $row );
		$terms.attr( { 'aria-invalid': 'true', 'aria-describedby': 'ts-terms-error' } );

		// Dacă singura problemă e bifa, derulăm la căsuță în loc de mesajul de sus.
		var errors = $( '.woocommerce-NoticeGroup-checkout .woocommerce-error li, .woocommerce-NoticeGroup-checkout .wc-block-components-notice-banner' ).length;
		if ( errors <= 1 ) {
			$( 'html, body' ).stop( true );
			var top = $row.offset().top - Math.max( 120, window.innerHeight / 3 );
			$( 'html, body' ).animate( { scrollTop: top }, 400 );
			$terms.trigger( 'focus' );
		}
	}

	$( document.body ).on( 'checkout_error', function () {
		var $terms = $( '#terms' );
		if ( $terms.length && ! $terms.is( ':checked' ) ) {
			// După ce WooCommerce își pune mesajul și pornește derularea.
			window.setTimeout( show, 50 );
		} else {
			clear();
		}
	} );

	$( document.body ).on( 'change', '#terms', function () {
		if ( this.checked ) {
			clear();
		}
	} );
}( window.jQuery ) );
