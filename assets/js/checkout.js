/**
 * MentalCart - step checkout.
 *
 * WooCommerce's standard checkout form, shown one step at a time:
 * details (who and where), delivery (how it ships), payment. A cart that
 * needs no shipping has two steps: details and payment.
 *
 * Steps HIDE parts of the form; they never move or remove them. A removed
 * input is not submitted, and payment gateways and other plugins find their
 * fields by id whichever step is on screen. If this file fails to load, the
 * shopper simply gets the whole form on one page, which still works.
 */
( function ( $ ) {
	'use strict';

	var CFG = window.mentalcartCo || { i18n: {} };
	var T = CFG.i18n || {};
	var form = document.querySelector( 'form.checkout' );

	if ( ! form || ! $ ) {
		return;
	}

	var STEPS = CFG.shipping ? [ 'details', 'delivery', 'payment' ] : [ 'details', 'payment' ];
	var at = 0;
	var nonce = CFG.nonce;

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( text ) {
			n.textContent = text;
		}
		return n;
	}

	/* ------------------------------------------------------------------
	 * Labels inside the fields
	 *
	 * WooCommerce prints each label BEFORE its input, so CSS cannot float
	 * it. The label's text goes into the input as its placeholder and the
	 * label is hidden visually but kept for screen readers. Dropdowns, tick
	 * boxes and radio buttons keep their visible labels: for those the label
	 * is the question.
	 *
	 * No asterisks: almost every field is needed, so only the few that are
	 * not say "(optional)". Re-run after every country change, because
	 * WooCommerce rewrites labels and required rules country by country
	 * ("Postcode" becomes "ZIP Code").
	 * ------------------------------------------------------------------ */

	function labelsInside() {
		form.querySelectorAll( '.form-row' ).forEach( function ( row ) {
			if ( row.querySelector( 'select, input[type="checkbox"], input[type="radio"]' ) ) {
				return;
			}
			var input = row.querySelector( 'input[type="text"], input[type="email"], input[type="tel"], input[type="password"], input[type="number"], textarea' );
			var label = row.querySelector( 'label' );
			if ( ! input || ! label ) {
				return;
			}
			var copy = label.cloneNode( true );
			copy.querySelectorAll( 'abbr, .required' ).forEach( function ( n ) {
				n.remove();
			} );
			var text = ( copy.textContent || '' ).replace( /\s+/g, ' ' ).trim();
			if ( ! text ) {
				return;
			}
			var now = input.getAttribute( 'placeholder' ) || '';
			var mine = input.getAttribute( 'data-mcart-ph' );
			/*
			 * WooCommerce's own placeholder wins when it says more ("Apartment,
			 * suite, unit, etc."). One we set earlier is ours to update.
			 */
			if ( ! now || now === mine ) {
				input.setAttribute( 'placeholder', text );
				input.setAttribute( 'data-mcart-ph', text );
			}
			label.classList.add( 'screen-reader-text' );
		} );
	}

	/* ------------------------------------------------------------------
	 * Furniture around WooCommerce's form
	 * ------------------------------------------------------------------ */

	var details = document.getElementById( 'customer_details' );
	var review = document.getElementById( 'order_review' );

	/*
	 * The step title goes right above the address fields. Express payment
	 * buttons (Apple Pay, Google Pay), which payment plugins put at the top
	 * of the form, are shown on the payment step instead (see checkout.css),
	 * with their "or" line reworded to fit there.
	 */
	form.querySelectorAll( '#wc-stripe-express-checkout-button-separator, #wcpay-express-checkout-button-separator' ).forEach( function ( sep ) {
		if ( T.orPay ) {
			sep.textContent = T.orPay;
		}
	} );
	var head = el( 'div', 'mcart-step-head' );
	var title = el( 'h2', 'mcart-step-title' );
	var sub = el( 'p', 'mcart-step-sub' );
	head.appendChild( title );
	head.appendChild( sub );
	if ( details ) {
		details.parentNode.insertBefore( head, details );
	} else {
		form.insertBefore( head, form.firstChild );
	}

	var recap = el( 'div', 'mcart-recap' );
	if ( details ) {
		details.parentNode.insertBefore( recap, details );
	}

	var deliveryHead = el( 'h3', 'mcart-sub mcart-sub--delivery', T.deliveryHead );
	if ( review ) {
		review.parentNode.insertBefore( deliveryHead, review );
	}

	var msg = el( 'p', 'mcart-step-msg' );
	msg.setAttribute( 'role', 'alert' );
	var nav = el( 'div', 'mcart-nav' );
	var next = el( 'button', 'mcart-next' );
	next.type = 'button';
	var back = el( 'button', 'mcart-back', T.back );
	back.type = 'button';
	nav.appendChild( msg );
	nav.appendChild( next );
	nav.appendChild( back );
	form.appendChild( nav );

	/* ------------------------------------------------------------------
	 * Moving between steps
	 * ------------------------------------------------------------------ */

	function name() {
		return STEPS[ at ];
	}

	function show( index, focus ) {
		at = Math.max( 0, Math.min( STEPS.length - 1, index ) );
		var step = name();

		STEPS.forEach( function ( s ) {
			form.classList.remove( 'mcart-at-' + s );
		} );
		form.classList.add( 'mcart-at-' + step );
		document.body.setAttribute( 'data-mcart-step', step );
		document.body.classList.toggle( 'mcart-past-1', at > 0 );

		title.textContent = 'details' === step ? T.contactHead : '';
		sub.textContent = 'details' === step ? T.detailsSub : '';
		head.hidden = 'details' !== step;

		var last = STEPS.length - 1 === at;
		next.hidden = last;
		next.innerHTML = '';
		next.appendChild( document.createTextNode( T.continue + ' ' ) );
		next.insertAdjacentHTML( 'beforeend', '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>' );
		back.hidden = 0 === at;
		msg.textContent = '';

		document.querySelectorAll( '.mcart-co-steps li' ).forEach( function ( li ) {
			var i = STEPS.indexOf( li.getAttribute( 'data-step' ) );
			li.classList.toggle( 'is-current', i === at );
			li.classList.toggle( 'is-done', i < at );
			if ( i === at ) {
				li.setAttribute( 'aria-current', 'step' );
			} else {
				li.removeAttribute( 'aria-current' );
			}
			var b = li.querySelector( 'button' );
			if ( b ) {
				/*
				 * Not the disabled attribute: themes fade every disabled button
				 * (Storefront even with !important), and the current step's pill
				 * must not look faded. Only finished steps can be clicked.
				 */
				if ( i >= at ) {
					b.setAttribute( 'aria-disabled', 'true' );
					b.setAttribute( 'tabindex', '-1' );
				} else {
					b.removeAttribute( 'aria-disabled' );
					b.removeAttribute( 'tabindex' );
				}
			}
		} );

		if ( at > 0 ) {
			fillRecap();
		}

		if ( focus ) {
			var top = document.querySelector( '.mcart-co-steps' );
			if ( top && top.getBoundingClientRect().top < 0 ) {
				top.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
			if ( 'details' === step ) {
				var first = firstEmpty();
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
			}
		}
	}

	function visibleRows() {
		return Array.prototype.filter.call( form.querySelectorAll( '.form-row' ), function ( row ) {
			return row.offsetParent !== null;
		} );
	}

	function firstEmpty() {
		var rows = visibleRows();
		for ( var i = 0; i < rows.length; i++ ) {
			var f = rows[ i ].querySelector( 'input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]), select, textarea' );
			if ( f && ! f.value ) {
				return f;
			}
		}
		return null;
	}

	/**
	 * Check the fields on screen before moving on. The server checks
	 * everything again when the order is placed; this only saves the
	 * shopper finding out at the end.
	 */
	function valid() {
		var bad = [];
		var emailBad = false;

		visibleRows().forEach( function ( row ) {
			var field = row.querySelector( 'input:not([type="hidden"]), select, textarea' );
			if ( ! field ) {
				return;
			}
			var empty = 'checkbox' === field.type ? ! field.checked : '' === $.trim( $( field ).val() || '' );
			var wrong = row.classList.contains( 'validate-required' ) && empty;

			if ( ! empty && 'email' === field.type && ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( field.value ) ) {
				wrong = true;
				emailBad = true;
			}

			row.classList.toggle( 'woocommerce-invalid', wrong );
			row.classList.toggle( 'woocommerce-invalid-required-field', wrong && empty );
			if ( wrong ) {
				bad.push( field );
			}
		} );

		if ( bad.length ) {
			msg.textContent = emailBad && 1 === bad.length ? T.badEmail : T.fixFields;
			bad[ 0 ].focus();
			return false;
		}
		return true;
	}

	// Once every highlighted field is filled in, the message goes too.
	form.addEventListener( 'input', function ( e ) {
		var row = e.target.closest ? e.target.closest( '.form-row' ) : null;
		if ( ! row || ! row.classList.contains( 'woocommerce-invalid' ) || '' === $.trim( e.target.value || '' ) ) {
			return;
		}
		if ( 'email' !== e.target.type ) {
			row.classList.remove( 'woocommerce-invalid', 'woocommerce-invalid-required-field' );
		}
		if ( ! form.querySelector( '.form-row.woocommerce-invalid' ) ) {
			msg.textContent = '';
		}
	} );

	next.addEventListener( 'click', function () {
		if ( ! valid() ) {
			return;
		}
		show( at + 1, true );
		// The address may have changed: let WooCommerce refresh rates and totals.
		$( document.body ).trigger( 'update_checkout' );
	} );

	back.addEventListener( 'click', function () {
		show( at - 1, true );
	} );

	$( document ).on( 'click', '[data-mcart-goto]', function () {
		var i = STEPS.indexOf( this.getAttribute( 'data-mcart-goto' ) );
		if ( i > -1 && i < at ) {
			show( i, true );
		}
	} );

	$( document ).on( 'click', '[data-mcart-edit]', function ( e ) {
		e.preventDefault();
		show( 0, true );
	} );

	// Enter in a field moves on instead of placing the order early.
	form.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && at < STEPS.length - 1 && e.target.matches( 'input:not([type="checkbox"]):not([type="radio"]):not([type="submit"])' ) ) {
			e.preventDefault();
			next.click();
		}
	} );

	/* ------------------------------------------------------------------
	 * The address card on the later steps
	 * ------------------------------------------------------------------ */

	function val( id ) {
		var f = document.getElementById( id );
		if ( ! f || ( f.closest( '.form-row' ) && f.closest( '.form-row' ).style.display === 'none' ) ) {
			return '';
		}
		if ( 'SELECT' === f.tagName ) {
			var o = f.options[ f.selectedIndex ];
			return o && o.value ? o.text : '';
		}
		return $.trim( f.value || '' );
	}

	function fillRecap() {
		var p = 'billing_';
		var lines = [
			[ val( p + 'first_name' ), val( p + 'last_name' ) ].join( ' ' ).trim(),
			val( p + 'company' ),
			[ val( p + 'address_1' ), val( p + 'address_2' ) ].filter( Boolean ).join( ', ' ),
			[ val( p + 'city' ), val( p + 'state' ), val( p + 'postcode' ) ].filter( Boolean ).join( ' ' ),
			val( p + 'country' )
		].filter( Boolean );
		var contact = [ val( 'billing_email' ), val( 'billing_phone' ) ].filter( Boolean );

		recap.innerHTML = '';
		var other = document.getElementById( 'ship-to-different-address-checkbox' );
		var top = el( 'div', 'mcart-recap-head' );
		top.appendChild( el( 'span', 'mcart-recap-label', other && other.checked ? T.billingTo : T.deliverTo ) );
		var edit = el( 'button', 'mcart-recap-edit', T.edit );
		edit.type = 'button';
		edit.setAttribute( 'data-mcart-edit', '1' );
		top.appendChild( edit );
		recap.appendChild( top );

		var addr = el( 'div', 'mcart-recap-lines' );
		lines.forEach( function ( line ) {
			addr.appendChild( el( 'div', '', line ) );
		} );
		recap.appendChild( addr );

		if ( contact.length ) {
			var c = el( 'div', 'mcart-recap-lines mcart-recap-contact' );
			contact.forEach( function ( line ) {
				c.appendChild( el( 'div', '', line ) );
			} );
			recap.appendChild( c );
		}
	}

	/* ------------------------------------------------------------------
	 * After WooCommerce redraws, or refuses an order
	 * ------------------------------------------------------------------ */

	$( document ).on( 'change', '#ship-to-different-address-checkbox', function () {
		if ( at > 0 ) {
			fillRecap();
		}
		window.setTimeout( labelsInside, 0 );
	} );

	$( document.body ).on( 'updated_checkout country_to_state_changed', function () {
		window.setTimeout( labelsInside, 0 );
		if ( at > 0 ) {
			fillRecap();
		}
		restoreCoupon();
		restoreSummary();
	} );

	/*
	 * The server refused the order. If the problem is a field on the details
	 * step, go back there so the shopper can see it.
	 */
	$( document.body ).on( 'checkout_error', function () {
		var li = document.querySelector( '.woocommerce-NoticeGroup-checkout [data-id], .woocommerce-error [data-id]' );
		var id = li ? li.getAttribute( 'data-id' ) : '';
		var row = id ? document.getElementById( id + '_field' ) : null;
		if ( row && row.closest( '.woocommerce-billing-fields, .woocommerce-account-fields' ) && at > 0 ) {
			show( 0, false );
		}
		if ( row ) {
			row.classList.add( 'woocommerce-invalid' );
		}
	} );

	/* ------------------------------------------------------------------
	 * Order summary bar
	 * ------------------------------------------------------------------ */

	var summaryOpen = false;
	try {
		summaryOpen = '1' === window.sessionStorage.getItem( 'mcartSumOpen' );
	} catch ( err ) {}

	function restoreSummary() {
		var box = document.getElementById( 'mcart-co-sum-box' );
		var bar = document.querySelector( '[data-mcart-summary-toggle]' );
		var sum = document.querySelector( '.mcart-co-sum' );
		if ( box ) {
			box.hidden = ! summaryOpen;
		}
		if ( bar ) {
			bar.setAttribute( 'aria-expanded', summaryOpen ? 'true' : 'false' );
		}
		if ( sum ) {
			sum.classList.toggle( 'is-open', summaryOpen );
		}
	}

	$( document ).on( 'click', '[data-mcart-summary-toggle]', function () {
		summaryOpen = ! summaryOpen;
		try {
			window.sessionStorage.setItem( 'mcartSumOpen', summaryOpen ? '1' : '0' );
		} catch ( err ) {}
		restoreSummary();
	} );

	/*
	 * Changing the order from the summary, on the details step. The same
	 * endpoints as the side cart; WooCommerce then redraws totals, rates
	 * and the payment step. An emptied cart reloads, and WooCommerce takes
	 * the shopper back to the shop.
	 */
	function post( url, data, retried ) {
		var d = $.Deferred();
		$.ajax( { url: url, type: 'POST', dataType: 'json', data: $.extend( {}, data, { nonce: nonce } ) } )
			.done( function ( res ) {
				if ( res && res.nonce ) {
					nonce = res.nonce;
				}
				d.resolve( res );
			} )
			.fail( function ( xhr ) {
				var res = xhr && xhr.responseJSON;
				if ( res && res.data && 'nonce' === res.data.code && ! retried ) {
					nonce = res.data.nonce;
					post( url, data, true ).then( d.resolve, d.reject );
					return;
				}
				d.reject();
			} );
		return d.promise();
	}

	function cartChanged( item ) {
		if ( item ) {
			item.classList.add( 'is-busy' );
		}
		return function () {
			if ( ! document.querySelector( '.mcart-co-item:not(.is-gone)' ) ) {
				window.location.reload();
				return;
			}
			$( document.body ).trigger( 'update_checkout', { update_shipping_method: true } );
		};
	}

	var pending = {};
	$( document ).on( 'click', '[data-mcart-co-step]', function () {
		if ( at > 0 || ! CFG.url ) {
			return;
		}
		var item = this.closest( '.mcart-co-item' );
		var box = this.closest( '.mcart-co-stepper' );
		var out = box.querySelector( '.mcart-co-stepper-n' );
		var max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 0;
		var key = item.getAttribute( 'data-key' );
		var qty = ( parseInt( out.textContent, 10 ) || 0 ) + parseInt( this.getAttribute( 'data-mcart-co-step' ), 10 );
		if ( qty < 0 || ( max && qty > max ) ) {
			return;
		}
		out.textContent = qty;
		if ( 0 === qty ) {
			item.classList.add( 'is-gone' );
		}
		window.clearTimeout( pending[ key ] );
		pending[ key ] = window.setTimeout( function () {
			post( CFG.url.qty, { key: key, qty: qty } ).always( cartChanged( item ) );
		}, 0 === qty ? 0 : 400 );
	} );

	$( document ).on( 'click', '[data-mcart-co-remove]', function () {
		if ( at > 0 || ! CFG.url ) {
			return;
		}
		var item = this.closest( '.mcart-co-item' );
		item.classList.add( 'is-gone' );
		post( CFG.url.remove, { key: item.getAttribute( 'data-key' ) } ).always( cartChanged( item ) );
	} );

	/* ------------------------------------------------------------------
	 * Discount codes, through WooCommerce's own coupon endpoint
	 * ------------------------------------------------------------------ */

	var couponState = { open: false, text: '', ok: true };

	function restoreCoupon() {
		var box = document.querySelector( '.mcart-co-coupon' );
		if ( ! box ) {
			return;
		}
		var formBox = box.querySelector( '.mcart-co-coupon-form' );
		var toggle = box.querySelector( '[data-mcart-coupon-toggle]' );
		var out = box.querySelector( '.mcart-co-coupon-msg' );
		if ( formBox ) {
			formBox.hidden = ! couponState.open;
		}
		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', couponState.open ? 'true' : 'false' );
		}
		if ( out ) {
			out.textContent = couponState.text;
			out.classList.toggle( 'is-bad', ! couponState.ok );
		}
	}

	$( document ).on( 'click', '[data-mcart-coupon-toggle]', function () {
		couponState.open = ! couponState.open;
		couponState.text = '';
		restoreCoupon();
		if ( couponState.open ) {
			var input = document.getElementById( 'mcart-coupon-code' );
			if ( input ) {
				input.focus();
			}
		}
	} );

	function applyCoupon() {
		var input = document.getElementById( 'mcart-coupon-code' );
		var code = input ? $.trim( input.value ) : '';
		var P = window.wc_checkout_params;
		if ( ! code || ! P ) {
			return;
		}
		var btn = document.querySelector( '[data-mcart-coupon-apply]' );
		if ( btn ) {
			btn.disabled = true;
		}
		$.post( P.wc_ajax_url.toString().replace( '%%endpoint%%', 'apply_coupon' ), {
			security: P.apply_coupon_nonce,
			coupon_code: code,
			billing_email: $( '#billing_email' ).val() || ''
		} )
			.done( function ( html ) {
				var ok = ! /woocommerce-error/.test( html );
				couponState = { open: ! ok, text: $( '<div>' ).html( html ).text().trim(), ok: ok };
				$( document.body ).trigger( 'applied_coupon_in_checkout', [ code ] );
				$( document.body ).trigger( 'update_checkout', { update_shipping_method: false } );
				restoreCoupon();
			} )
			.fail( function () {
				couponState = { open: true, text: T.couponFailed, ok: false };
				restoreCoupon();
			} )
			.always( function () {
				if ( btn ) {
					btn.disabled = false;
				}
			} );
	}

	$( document ).on( 'click', '[data-mcart-coupon-apply]', applyCoupon );
	$( document ).on( 'keydown', '#mcart-coupon-code', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
			applyCoupon();
		}
	} );
	$( document.body ).on( 'removed_coupon_in_checkout', function () {
		couponState = { open: false, text: '', ok: true };
	} );

	/* ------------------------------------------------------------------
	 * Start
	 * ------------------------------------------------------------------ */

	labelsInside();
	$( function () {
		// Again once WooCommerce's address script has applied the country rules.
		window.setTimeout( labelsInside, 0 );
	} );
	restoreSummary();
	show( 0, false );
}( window.jQuery ) );
