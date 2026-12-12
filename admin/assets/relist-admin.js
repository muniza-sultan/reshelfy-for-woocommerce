/* ReList Lite for WooCommerce - Admin JS */
/* global relistAdmin, jQuery */

( function ( $ ) {
	'use strict';

	const $form           = $( '#relist-form' );
	const $saveBtn        = $( '#relist-save-btn' );
	const $cancelBtn      = $( '#relist-cancel-btn' );
	const $formTitle      = $( '#relist-form-title' );
	const $feedback       = $( '#relist-feedback' );
	const $returnIdInput  = $( '#relist-return-item-id' );
	const $variationSelect = $( '#relist-variation-id' );
	const $originalPrice  = $( '#relist-original-price' );

	if ( $variationSelect.length && $.fn.selectWoo ) {
		$variationSelect.selectWoo( { width: '100%' } );
	}

	/**
	 * Remove the temporary option added for an item whose condition is no
	 * longer offered (see setConditionForEdit()).
	 */
	function removeRetiredConditionOption() {
		$( '#relist-condition option.relist-retired-option' ).remove();
	}

	/**
	 * Select an item's condition in the edit form. If that condition is no
	 * longer offered (removed with the relist_conditions filter), add it as a
	 * temporary option so the item can be edited without being re-graded. It
	 * is removed again when the form is reset, so it's never offered for new items.
	 *
	 * @param {string} condition Condition key.
	 * @param {string} label     Condition label.
	 */
	function setConditionForEdit( condition, label ) {
		const $select = $( '#relist-condition' );

		removeRetiredConditionOption();

		if ( condition && ! $select.find( 'option' ).filter( function () {
			return this.value === condition;
		} ).length ) {
			$( '<option>', {
				value: condition,
				'class': 'relist-retired-option',
				text: relistAdmin.i18n.retiredCondition.replace( '%s', label || condition ),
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
		$( '#relist-condition' ).val( '' );
		$( '#relist-condition-note' ).val( '' );
		$( '#relist-price' ).val( '' );
		$( '#relist-quantity' ).val( 1 );

		if ( $variationSelect.length ) {
			$variationSelect.val( '' ).prop( 'disabled', false );
			if ( $.fn.selectWoo ) {
				$variationSelect.trigger( 'change.select2' );
			}
		}

		$formTitle.text( relistAdmin.i18n.addTitle );
		$saveBtn.text( relistAdmin.i18n.addButton );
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
			.toggleClass( 'relist-feedback--error', !! isError );
	}

	function clearFeedback() {
		$feedback.text( '' ).removeClass( 'relist-feedback--error' );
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
	$( document ).on( 'click', '.relist-edit-item', function () {
		const $btn = $( this );

		$returnIdInput.val( $btn.data( 'id' ) );
		setConditionForEdit( String( $btn.data( 'condition' ) || '' ), String( $btn.data( 'condition-label' ) || '' ) );
		$( '#relist-condition-note' ).val( $btn.data( 'note' ) );
		$( '#relist-price' ).val( $btn.data( 'price' ) );
		$( '#relist-quantity' ).val( $btn.data( 'qty' ) );

		if ( $variationSelect.length ) {
			$variationSelect.prop( 'disabled', true );
		}

		$formTitle.text( relistAdmin.i18n.editTitle );
		$saveBtn.text( relistAdmin.i18n.saveChanges );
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
			const priceHtml = relistAdmin.variationPrices[ $( this ).val() ];

			if ( priceHtml ) {
				$originalPrice.html( relistAdmin.i18n.originalPricePrefix + ' ' + priceHtml );
			}
		} );
	}

	/**
	 * Handle "Delete" button click.
	 */
	$( document ).on( 'click', '.relist-delete-item', function () {
		if ( ! window.confirm( relistAdmin.i18n.confirmDelete ) ) {
			return;
		}

		const returnItemId = $( this ).data( 'id' );

		$.post( relistAdmin.ajaxUrl, {
			action:         'relist_delete_return_item',
			nonce:          relistAdmin.nonce,
			return_item_id: returnItemId,
		} )
		.done( function ( response ) {
			if ( response.success ) {
				reloadPage();
			} else {
				alert( response.data.message || relistAdmin.i18n.error );
			}
		} )
		.fail( function ( jqXHR ) {
			// wp_send_json_error() sends a non-2xx status, so jQuery treats it as a
			// failure and never reaches .done() above -- the actual error message is
			// still in the response body, just needs pulling out of it here instead.
			alert( ( jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message ) || relistAdmin.i18n.error );
		} );
	} );

	/**
	 * Handle "Save / Add return item" button click.
	 */
	$saveBtn.on( 'click', function () {
		const condition = $( '#relist-condition' ).val();
		const price     = $( '#relist-price' ).val();
		const isNew     = ! $returnIdInput.val();

		if ( isNew && $variationSelect.length && ! $variationSelect.val() ) {
			showFeedback( relistAdmin.i18n.selectVariation, true );
			return;
		}

		if ( ! condition ) {
			showFeedback( relistAdmin.i18n.selectCondition, true );
			return;
		}

		if ( ! price || parseFloat( price ) <= 0 ) {
			showFeedback( relistAdmin.i18n.invalidPrice, true );
			return;
		}

		const originalPrice = ( $variationSelect.length && $variationSelect.val() )
			? relistAdmin.variationPriceValues[ $variationSelect.val() ]
			: relistAdmin.originalPriceValue;

		if ( 'number' === typeof originalPrice && parseFloat( price ) > originalPrice ) {
			showFeedback( relistAdmin.i18n.priceExceedsOriginal, true );
			return;
		}

		clearFeedback();
		$saveBtn.text( relistAdmin.i18n.saving ).prop( 'disabled', true );

		const parentId = ( isNew && $variationSelect.length && $variationSelect.val() )
			? $variationSelect.val()
			: relistAdmin.productId;

		$.post( relistAdmin.ajaxUrl, {
			action:         'relist_save_return_item',
			nonce:          relistAdmin.nonce,
			parent_id:      parentId,
			return_item_id: $returnIdInput.val(),
			condition:      condition,
			condition_note: $( '#relist-condition-note' ).val(),
			price:          price,
			quantity:       $( '#relist-quantity' ).val() || 1,
		} )
		.done( function ( response ) {
			if ( response.success ) {
				showFeedback( relistAdmin.i18n.saved, false );
				setTimeout( reloadPage, 600 );
			} else {
				showFeedback( response.data.message || relistAdmin.i18n.error, true );
				$saveBtn.prop( 'disabled', false );
				resetForm();
			}
		} )
		.fail( function ( jqXHR ) {
			// wp_send_json_error() sends a non-2xx status, so jQuery treats it as a
			// failure and never reaches .done() above -- the actual error message is
			// still in the response body, just needs pulling out of it here instead.
			const message = ( jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.message ) || relistAdmin.i18n.error;
			showFeedback( message, true );
			$saveBtn.prop( 'disabled', false );
		} );
	} );

} )( jQuery );
