/* Reshelfy - Frontend JS */
/* global reshelfyFrontend, jQuery */

( function ( $ ) {
	'use strict';

	/**
	 * Handle Add to Cart clicks within the Reshelfy panel.
	 * Falls back to the standard WooCommerce add-to-cart link behavior.
	 * This file is a placeholder for future AJAX add-to-cart enhancement.
	 */
	$( document ).on( 'click', '.reshelfy-add-to-cart', function () {
		// Standard href-based add to cart works out of the box.
		// Future: swap to AJAX for a better UX (no page reload).
	} );

	// Collapsible "More buying options" toggle. Delegated on document since
	// the toggle/content markup can also arrive later via the AJAX-rendered
	// panel for variable products (see the found_variation handler below).
	$( document ).on( 'click', '.reshelfy-panel__toggle', function () {
		const $toggle  = $( this );
		const targetId = $toggle.attr( 'aria-controls' );
		const $content = $( '#' + targetId );

		const isHidden = $content.prop( 'hidden' );
		$content.prop( 'hidden', ! isHidden );
		$toggle.attr( 'aria-expanded', isHidden ? 'true' : 'false' );
	} );

	// Variable products: the panel starts empty and hidden (see
	// Reshelfy_Frontend::render_panel()) and is filled in via AJAX once
	// WooCommerce's variation form finds a matching variation.
	const $panel = $( '#reshelfy-panel' );

	if ( $panel.length && $panel.data( 'reshelfy-variable' ) ) {
		const $variationsForm = $( '.variations_form' );

		$variationsForm.on( 'found_variation', function ( event, variation ) {
			$.post( reshelfyFrontend.ajaxUrl, {
				action:       'reshelfy_get_variation_panel',
				nonce:        reshelfyFrontend.nonce,
				variation_id: variation.variation_id,
			} )
			.done( function ( response ) {
				if ( response.success && response.data && response.data.html ) {
					$panel.html( response.data.html ).show();
				} else {
					$panel.hide().empty();
				}
			} )
			.fail( function () {
				$panel.hide().empty();
			} );
		} );

		// Fires when the selection becomes incomplete/changes away from a
		// fully-matched variation; hide whatever return items were showing.
		$variationsForm.on( 'reset_data hide_variation', function () {
			$panel.hide().empty();
		} );
	}

} )( jQuery );
