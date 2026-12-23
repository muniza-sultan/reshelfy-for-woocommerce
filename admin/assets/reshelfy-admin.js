/* Reshelfy - Admin JS */
/* global reshelfyAdmin, jQuery */

( function ( $ ) {
	'use strict';

	const $form           = $( '#reshelfy-form' );
	const $saveBtn        = $( '#reshelfy-save-btn' );
	const $cancelBtn      = $( '#reshelfy-cancel-btn' );
	const $formTitle      = $( '#reshelfy-form-title' );
	const $feedback       = $( '#reshelfy-feedback' );
	const $returnIdInput  = $( '#reshelfy-return-item-id' );
	const $variationSelect = $( '#reshelfy-variation-id' );
	const $originalPrice  = $( '#reshelfy-original-price' );

	if ( $variationSelect.length && $.fn.selectWoo ) {
		$variationSelect.selectWoo( { width: '100%' } );
	}

	/**
	 * Remove the temporary option added for an item whose condition is no
	 * longer offered (see setConditionForEdit()).
	 */
	function removeRetiredConditionOption() {
		$( '#reshelfy-condition option.reshelfy-retired-option' ).remove();
	}

	/**
	 * Select an item's condition in the edit form. If that condition is no
	 * longer offered (removed with the reshelfy_conditions filter), add it as a
	 * temporary option so the item can be edited without being re-graded. It
	 * is removed again when the form is reset, so it's never offered for new items.
	 *
	 * @param {string} condition Condition key.
	 * @param {string} label     Condition label.
	 */
	function setConditionForEdit( condition, label ) {
		const $select = $( '#reshelfy-condition' );

		removeRetiredConditionOption();

		if ( condition && ! $select.find( 'option' ).filter( function () {
			return this.value === condition;
		} ).length ) {
			$( '<option>', {
				value: condition,
				'class': 'reshelfy-retired-option',
				text: reshelfyAdmin.i18n.retiredCondition.replace( '%s', label || condition ),
			} ).appendTo( $select );
		}

		$select.val( condition );
	}

	/**
	 * Reset the form to "Add" mode.
	 */
	function resetForm() {
		$returnIdInput.val( '' );
		removeRetiredConditionOption();
		$( '#reshelfy-condition' ).val( '' );
		$( '#reshelfy-condition-note' ).val( '' );
		$( '#reshelfy-price' ).val( '' );
		$( '#reshelfy-quantity' ).val( 1 );

		if ( $variationSelect.length ) {
			$variationSelect.val( '' ).prop( 'disabled', false );
			if ( $.fn.selectWoo ) {
				$variationSelect.trigger( 'change.select2' );
			}
		}

		$formTitle.text( reshelfyAdmin.i18n.addTitle );
		$saveBtn.text( reshelfyAdmin.i18n.addButton );
		$cancelBtn.hide();
		clearFeedback();
	}

	/**
	 * Show a feedback message.
	 *
	 * @param {string}  message
	 * @param {boolean} isError
	 */
	function showFeedback( message, isError ) {
		$feedback
			.text( message )
			.toggleClass( 'reshelfy-feedback--error', !! isError );
	}

	function clearFeedback() {
		$feedback.text( '' ).removeClass( 'reshelfy-feedback--error' );
	}

	/**
	 * Reload the page to reflect saved changes.
	 * In production, this would be replaced with a DOM update.
	 */
	function reloadPage() {
		window.location.reload();
	}

	/**
	 * Handle "Edit" button click -- populate form with existing data.
	 *
	 * Which variation a return item belongs to can't be changed after it's
	 * created, so the variation picker (if present) is just disabled here
	 * rather than pointed at the item's variation.
	 */
	$( document ).on( 'click', '.reshelfy-edit-item', function () {
		const $btn = $( this );

		$returnIdInput.val( $btn.data( 'id' ) );
		setConditionForEdit( String( $btn.data( 'condition' ) || '' ), String( $btn.data( 'condition-label' ) || '' ) );
		$( '#reshelfy-condition-note' ).val( $btn.data( 'note' ) );
		$( '#reshelfy-price' ).val( $btn.data( 'price' ) );
		$( '#reshelfy-quantity' ).val( $btn.data( 'qty' ) );

		if ( $variationSelect.length ) {
			$variationSelect.prop( 'disabled', true );
		}

		$formTitle.text( reshelfyAdmin.i18n.editTitle );
		$saveBtn.text( reshelfyAdmin.i18n.saveChanges );
		$cancelBtn.show();

		$( 'html, body' ).animate(
			{ scrollTop: $form.offset().top - 40 },
			300
		);
	} );

	/**
	 * Handle "Cancel" button click.
	 */
	$cancelBtn.on( 'click', resetForm );

	/**
	 * Show a live "original price" hint once a variation is picked.
	 */
	if ( $variationSelect.length ) {
		$variationSelect.on( 'change', function () {
			const priceHtml = reshelfyAdmin.variationPrices[ $( this ).val() ];

			if ( priceHtml ) {
				$originalPrice.html( reshelfyAdmin.i18n.originalPricePrefix + ' ' + priceHtml );
			}
		} );
	}

	/**
	 * Handle "Delete" button click.
	 */
	$( document ).on( 'click', '.reshelfy-delete-item', function () {
		if ( ! window.confirm( reshelfyAdmin.i18n.confirmDelete ) ) {
			return;
		}

		const returnItemId = $( this ).data( 'id' );

		$.post( reshelfyAdmin.ajaxUrl, {
			action:         'reshelfy_delete_return_item',
			nonce:          reshelfyAdmin.nonce,
			return_item_id: returnItemId,
		} )
		.done( function ( response ) {
			if ( response.success ) {
				reloadPage();
			} else {
				alert( response.data.message || reshelfyAdmin.i18n.error );
			}
		} )
		.fail( function ( jqXHR ) {
			// wp_send_json_error() sends a non-2xx status, so jQuery treats it as a
			// failure and never reaches .done() above -- the actual error message is
			// still in the response body, just needs pulling out of it here instead.
			alert( ( jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message ) || reshelfyAdmin.i18n.error );
		} );
	} );

	/**
	 * Handle "Save / Add return item" button click.
	 */
	$saveBtn.on( 'click', function () {
		const condition = $( '#reshelfy-condition' ).val();
		const price     = $( '#reshelfy-price' ).val();
		const isNew     = ! $returnIdInput.val();

		if ( isNew && $variationSelect.length && ! $variationSelect.val() ) {
			showFeedback( reshelfyAdmin.i18n.selectVariation, true );
			return;
		}

		if ( ! condition ) {
			showFeedback( reshelfyAdmin.i18n.selectCondition, true );
			return;
		}

		if ( ! price || parseFloat( price ) <= 0 ) {
			showFeedback( reshelfyAdmin.i18n.invalidPrice, true );
			return;
		}

		const originalPrice = ( $variationSelect.length && $variationSelect.val() )
			? reshelfyAdmin.variationPriceValues[ $variationSelect.val() ]
			: reshelfyAdmin.originalPriceValue;

		if ( 'number' === typeof originalPrice && parseFloat( price ) > originalPrice ) {
			showFeedback( reshelfyAdmin.i18n.priceExceedsOriginal, true );
			return;
		}

		clearFeedback();
		$saveBtn.text( reshelfyAdmin.i18n.saving ).prop( 'disabled', true );

		const parentId = ( isNew && $variationSelect.length && $variationSelect.val() )
			? $variationSelect.val()
			: reshelfyAdmin.productId;

		$.post( reshelfyAdmin.ajaxUrl, {
			action:         'reshelfy_save_return_item',
			nonce:          reshelfyAdmin.nonce,
			parent_id:      parentId,
			return_item_id: $returnIdInput.val(),
			condition:      condition,
			condition_note: $( '#reshelfy-condition-note' ).val(),
			price:          price,
			quantity:       $( '#reshelfy-quantity' ).val() || 1,
		} )
		.done( function ( response ) {
			if ( response.success ) {
				showFeedback( reshelfyAdmin.i18n.saved, false );
				setTimeout( reloadPage, 600 );
			} else {
				showFeedback( response.data.message || reshelfyAdmin.i18n.error, true );
				$saveBtn.prop( 'disabled', false );
				resetForm();
			}
		} )
		.fail( function ( jqXHR ) {
			// wp_send_json_error() sends a non-2xx status, so jQuery treats it as a
			// failure and never reaches .done() above -- the actual error message is
			// still in the response body, just needs pulling out of it here instead.
			const message = ( jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message ) || reshelfyAdmin.i18n.error;
			showFeedback( message, true );
			$saveBtn.prop( 'disabled', false );
		} );
	} );

} )( jQuery );
