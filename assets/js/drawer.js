/**
 * MentalCart - side cart behaviour.
 *
 * The drawer's markup is drawn by the server and kept current by
 * WooCommerce's own cart fragments. This file opens and closes it, takes
 * over the theme's cart links, and sends quantity changes.
 */
( function ( $ ) {
	'use strict';

	var CFG = window.mentalcartCfg || {};
	var root = document.getElementById( 'mcart-root' );

	if ( ! root || ! CFG.url ) {
		return;
	}

	var panel = root.querySelector( '.mcart-panel' );
	var returnTo = null;
	var closeTimer = null;
	var nonce = CFG.nonce;

	/* ------------------------------------------------------------------
	 * Open and close
	 * ------------------------------------------------------------------ */

	function isOpen() {
		return root.classList.contains( 'is-open' );
	}

	function open( instant ) {
		if ( isOpen() ) {
			return;
		}
		window.clearTimeout( closeTimer );
		returnTo = document.activeElement;
		root.hidden = false;
		document.documentElement.classList.add( 'mcart-locked' );

		if ( instant ) {
			root.classList.add( 'is-instant', 'is-open' );
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					root.classList.remove( 'is-instant' );
				} );
			} );
		} else {
			// Two frames: one to un-hide, one to start the slide.
			window.requestAnimationFrame( function () {
				window.requestAnimationFrame( function () {
					root.classList.add( 'is-open' );
				} );
			} );
		}

		panel.focus( { preventScroll: true } );
		$( document.body ).trigger( 'mentalcart_opened' );
	}

	function close() {
		if ( sheet ) {
			sheet.el.remove();
			sheet = null;
		}
		if ( ! isOpen() ) {
			return;
		}
		root.classList.remove( 'is-open' );
		document.documentElement.classList.remove( 'mcart-locked' );
		closeTimer = window.setTimeout( function () {
			root.hidden = true;
		}, 320 );

		if ( returnTo && typeof returnTo.focus === 'function' && document.contains( returnTo ) ) {
			returnTo.focus( { preventScroll: true } );
		}
		returnTo = null;
		$( document.body ).trigger( 'mentalcart_closed' );
	}

	// Let other code (and the shop owner) open it: jQuery( document.body ).trigger( 'mentalcart_open' ).
	$( document.body ).on( 'mentalcart_open', function () { open( false ); } );
	$( document.body ).on( 'mentalcart_close', close );

	$( document ).on( 'click', '[data-mcart-open]', function ( e ) {
		e.preventDefault();
		open( false );
	} );

	$( root ).on( 'click', '[data-mcart-close]', function ( e ) {
		e.preventDefault();
		close();
	} );

	// Escape closes, Tab stays inside the open drawer.
	document.addEventListener( 'keydown', function ( e ) {
		if ( ! isOpen() ) {
			return;
		}
		if ( 'Escape' === e.key ) {
			if ( sheet ) {
				closeSheet();
			} else {
				close();
			}
			return;
		}
		if ( 'Tab' !== e.key ) {
			return;
		}
		var items = Array.prototype.filter.call(
			( sheet ? sheet.el : panel ).querySelectorAll( 'a[href], button:not([disabled]), input, select, textarea, iframe, [tabindex]:not([tabindex="-1"])' ),
			function ( el ) { return el.offsetParent !== null; }
		);
		if ( ! items.length ) {
			e.preventDefault();
			return;
		}
		var first = items[ 0 ];
		var last = items[ items.length - 1 ];
		if ( e.shiftKey && ( document.activeElement === first || document.activeElement === panel ) ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	} );

	/* ------------------------------------------------------------------
	 * The theme's cart icon and every link to the cart page open the drawer
	 * ------------------------------------------------------------------ */

	var THEME_CART = [
		'.cart-contents',
		'.site-header-cart > li > a',
		'.ast-site-header-cart .cart-container',
		'.ast-site-header-cart a.ast-cart-menu-wrap',
		'.elementor-menu-cart__toggle_button',
		'.wc-block-mini-cart__button',
		'.wcmenucart',
		'.et-cart-info',
		'.wd-header-cart > a',
		'.header-cart-button',
		'.header-cart-link',
		'.mini-cart-link',
		'.kadence-header-cart .header-cart-button',
		'.ct-header-cart .ct-cart-item',
		'.cart-icon-wrapper',
		'.fusion-main-menu-cart > a',
		'.added_to_cart',
		'[data-mcart-cart]'
	].join( ',' );

	function cartPath( url ) {
		try {
			var u = new URL( url, window.location.href );
			if ( u.host !== window.location.host || u.search.indexOf( 'add-to-cart' ) !== -1 ) {
				return null;
			}
			return u.pathname.replace( /\/+$/, '' );
		} catch ( err ) {
			return null;
		}
	}

	var CART_PATH = CFG.cartUrl ? cartPath( CFG.cartUrl ) : null;

	function isCartTrigger( el ) {
		if ( el.closest( '#mcart-root' ) ) {
			return null;
		}
		var hit = el.closest( THEME_CART );
		if ( hit ) {
			return hit;
		}
		var a = el.closest( 'a[href]' );
		if ( a && CART_PATH && cartPath( a.getAttribute( 'href' ) ) === CART_PATH ) {
			return a;
		}
		return null;
	}

	/*
	 * Capture phase on the document runs before the theme's own handlers on
	 * the icon, so a theme that opens its own mini cart never gets the click.
	 */
	document.addEventListener( 'click', function ( e ) {
		if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var hit = isCartTrigger( e.target );
		if ( ! hit ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		open( false );
	}, true );

	/* ------------------------------------------------------------------
	 * The floating cart button
	 *
	 * "auto": shown only while the page has no cart icon a shopper can see
	 * (none in the theme, none from MentalCart). Checked again after late
	 * headers load and when the window size changes, because many themes
	 * show their header cart on desktop only.
	 * ------------------------------------------------------------------ */

	var floatBox = document.querySelector( '[data-mcart-float]' );

	function seen( el ) {
		if ( ! el.getClientRects().length ) {
			return false;
		}
		var r = el.getBoundingClientRect();
		if ( r.width < 4 || r.height < 4 ) {
			return false;
		}
		var cs = window.getComputedStyle( el );
		return 'hidden' !== cs.visibility && '0' !== cs.opacity;
	}

	function pageHasCartIcon() {
		var list = document.querySelectorAll( THEME_CART + ', .mcart-icon, a[href]' );
		for ( var i = 0; i < list.length; i++ ) {
			var el = list[ i ];
			if ( el.closest( '#mcart-root, [data-mcart-float]' ) || el.classList.contains( 'added_to_cart' ) ) {
				continue;
			}
			// A plain link to the cart page only counts in the header or a menu.
			if ( 'A' === el.tagName && ! el.matches( THEME_CART + ', .mcart-icon' ) ) {
				if ( ! CART_PATH || cartPath( el.getAttribute( 'href' ) ) !== CART_PATH || ! el.closest( 'header, nav, [role="banner"], .site-header, .elementor-location-header, .wp-block-template-part' ) ) {
					continue;
				}
			}
			if ( seen( el ) ) {
				return true;
			}
		}
		return false;
	}

	function placeFloat() {
		if ( ! floatBox ) {
			return;
		}
		var mode = floatBox.getAttribute( 'data-mcart-float' );
		floatBox.hidden = ! ( 'always' === mode || ( 'auto' === mode && ! pageHasCartIcon() ) );
	}

	if ( floatBox ) {
		placeFloat();
		window.addEventListener( 'load', placeFloat );
		window.setTimeout( placeFloat, 1500 );
		var floatTimer = null;
		window.addEventListener( 'resize', function () {
			window.clearTimeout( floatTimer );
			floatTimer = window.setTimeout( placeFloat, 200 );
		} );
	}

	/* ------------------------------------------------------------------
	 * Adds from elsewhere on the page
	 * ------------------------------------------------------------------ */

	// WooCommerce's AJAX add buttons. WooCommerce has already swapped the
	// fragments in by the time this runs.
	$( document.body ).on( 'added_to_cart', function () {
		if ( CFG.openOnAdd ) {
			open( false );
		}
	} );

	// Block-based product buttons add through the Store API and fire a
	// plain DOM event instead. Refresh the fragments, then open.
	var waitBlockAdd = false;
	document.body.addEventListener( 'wc-blocks_added_to_cart', function () {
		waitBlockAdd = true;
		$( document.body ).trigger( 'wc_fragment_refresh' );
	} );
	$( document.body ).on( 'wc_fragments_refreshed', function () {
		if ( waitBlockAdd ) {
			waitBlockAdd = false;
			if ( CFG.openOnAdd ) {
				open( false );
			}
		}
	} );

	/*
	 * The single product page: add without reloading the page.
	 *
	 * Bound on the document so it runs after any handler on the form itself.
	 * If another plugin already handles this add (a bundle, a subscription,
	 * a product with its own flow) it will have called preventDefault, and
	 * the add is left to it.
	 */
	$( document ).on( 'submit', 'form.cart', function ( e ) {
		if ( ! CFG.ajaxSingle || e.isDefaultPrevented() ) {
			return;
		}

		var form = this;
		var $form = $( form );
		var $btn = $form.find( '[type="submit"][name="add-to-cart"], .single_add_to_cart_button' ).first();

		// Grouped products post several quantities; leave those to WooCommerce.
		if ( $form.find( 'input[name^="quantity["]' ).length || $form.hasClass( 'grouped_form' ) ) {
			return;
		}
		if ( ! $btn.length || $btn.hasClass( 'disabled' ) || $btn.is( ':disabled' ) ) {
			return;
		}

		var productId = $form.find( '[name="add-to-cart"]' ).val() || $btn.val();
		if ( ! productId ) {
			return;
		}

		e.preventDefault();

		/*
		 * Post the WHOLE form. Plugins put their own choices in hidden fields
		 * (product add-ons, gift messages, bundles) and read them back while
		 * the item is added; a hand-picked set of fields would lose them.
		 */
		var fields = $form.serializeArray().filter( function ( f ) {
			return f.name !== 'add-to-cart';
		} );
		fields.push( { name: 'product_id', value: productId } );
		fields.push( { name: 'variation_id', value: $form.find( '[name="variation_id"]' ).val() || 0 } );
		fields.push( { name: 'quantity', value: $form.find( 'input[name="quantity"]' ).val() || 1 } );
		$form.find( 'select[name^="attribute_"], input[name^="attribute_"]:checked, input[name^="attribute_"][type="hidden"]' ).each( function () {
			fields.push( { name: 'variation[' + this.name + ']', value: $( this ).val() } );
		} );

		$btn.addClass( 'loading' ).prop( 'disabled', true );

		post( CFG.url.add, fields )
			.done( function ( res ) {
				if ( res && res.fragments ) {
					applyFragments( res.fragments );
					$( document.body ).trigger( 'added_to_cart', [ res.fragments, res.cart_hash, $btn ] );
				}
			} )
			.fail( function ( res ) {
				if ( res && res.unreachable ) {
					// No answer at all: do the normal add instead of losing it.
					form.submit();
					return;
				}
				window.alert( ( res && res.message ) || CFG.i18n.failed );
			} )
			.always( function () {
				$btn.removeClass( 'loading' ).prop( 'disabled', false );
			} );
	} );

	/* ------------------------------------------------------------------
	 * Talking to the server
	 * ------------------------------------------------------------------ */

	/**
	 * POST with the nonce. A stale nonce (a page served from cache) comes
	 * back with a fresh one, and the request is tried once more.
	 *
	 * Resolves with the response; rejects with { message, unreachable }.
	 */
	function post( url, fields, retried ) {
		var d = $.Deferred();
		var data = $.isArray( fields ) ? fields.slice() : $.map( fields, function ( v, k ) { return { name: k, value: v }; } );
		data.push( { name: 'nonce', value: nonce } );

		$.ajax( { url: url, type: 'POST', data: $.param( data ), dataType: 'json' } )
			.done( function ( res ) {
				if ( res && res.nonce ) {
					nonce = res.nonce;
				}
				d.resolve( res );
			} )
			.fail( function ( xhr ) {
				var res = xhr && xhr.responseJSON;
				if ( res && res.data && res.data.code === 'nonce' && res.data.nonce && ! retried ) {
					nonce = res.data.nonce;
					post( url, fields, true ).then( d.resolve, d.reject );
					return;
				}
				d.reject( {
					message: res && res.data && res.data.message ? res.data.message : '',
					unreachable: ! xhr || ! xhr.status
				} );
			} );

		return d.promise();
	}

	function applyFragments( fragments ) {
		var hadFocus = panel.contains( document.activeElement );

		$.each( fragments, function ( selector, html ) {
			$( selector ).replaceWith( html );
		} );

		// The line the shopper was using has been redrawn; keep focus in the drawer.
		if ( hadFocus && ! panel.contains( document.activeElement ) ) {
			panel.focus( { preventScroll: true } );
		}

		$( document.body ).trigger( 'wc_fragments_refreshed' );
	}

	var liveTimer = null;
	function say( text, tone ) {
		var live = root.querySelector( '.mcart-live' );
		if ( ! live || ! text ) {
			return;
		}
		live.textContent = text;
		live.classList.toggle( 'is-ok', 'ok' === tone );
		window.clearTimeout( liveTimer );
		liveTimer = window.setTimeout( function () {
			live.textContent = '';
		}, 5000 );
	}

	function change( url, fields, line ) {
		if ( line ) {
			line.classList.add( 'is-busy' );
		}
		return post( url, fields )
			.done( function ( res ) {
				if ( res && res.fragments ) {
					applyFragments( res.fragments );
					$( document.body ).trigger( 'mentalcart_updated', [ res.fragments, res.cart_hash ] );
				}
				if ( res && res.message ) {
					say( res.message, res.tone );
				}
			} )
			.fail( function ( err ) {
				if ( line ) {
					line.classList.remove( 'is-busy' );
				}
				say( ( err && err.message ) || CFG.i18n.failed );
				// Put the true numbers back.
				$( document.body ).trigger( 'wc_fragment_refresh' );
			} );
	}

	/* ------------------------------------------------------------------
	 * Quantity and remove
	 * ------------------------------------------------------------------ */

	var pending = {};

	/*
	 * Steps change the number on screen straight away and send it once the
	 * tapping stops, so three quick taps are one request, not three.
	 */
	$( root ).on( 'click', '[data-mcart-step]', function () {
		var line = this.closest( '.mcart-line' );
		var box = this.closest( '.mcart-qty' );
		var out = box.querySelector( '.mcart-qty-value' );
		var max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 0;
		var key = line.getAttribute( 'data-key' );
		var qty = ( parseInt( out.textContent, 10 ) || 0 ) + parseInt( this.getAttribute( 'data-mcart-step' ), 10 );

		if ( qty < 0 ) {
			return;
		}
		// At the limit the + still answers, with the reason, instead of
		// silently doing nothing.
		if ( max && qty > max ) {
			say( box.getAttribute( 'data-limit' ) || '' );
			return;
		}

		out.textContent = qty;
		var plus = box.querySelector( '[data-mcart-step="1"]' );
		if ( max && qty >= max ) {
			plus.setAttribute( 'aria-disabled', 'true' );
		} else {
			plus.removeAttribute( 'aria-disabled' );
		}

		window.clearTimeout( pending[ key ] );
		pending[ key ] = window.setTimeout( function () {
			delete pending[ key ];
			change( CFG.url.qty, { key: key, qty: qty }, line ).done( function ( res ) {
				if ( 0 === qty ) {
					offerUndo( res, line );
				}
			} );
		}, qty === 0 ? 0 : 350 );
	} );

	$( root ).on( 'click', '[data-mcart-remove]', function () {
		var line = this.closest( '.mcart-line' );
		var key = line.getAttribute( 'data-key' );
		window.clearTimeout( pending[ key ] );
		change( CFG.url.remove, { key: key }, line ).done( function ( res ) {
			$( document.body ).trigger( 'removed_from_cart' );
			offerUndo( res, line );
		} );
	} );

	/*
	 * "Hoodie removed. Undo" where the line was. WooCommerce keeps the
	 * removed line in the session, so Undo brings it back exactly as it was,
	 * options and all. The note goes with the next redraw of the cart.
	 */
	var undoTimer = null;
	function offerUndo( res, oldLine ) {
		if ( ! res || ! res.undo || ! res.undo.key ) {
			return;
		}
		var index = oldLine && oldLine.parentNode ? Array.prototype.indexOf.call( oldLine.parentNode.children, oldLine ) : 0;
		var note = document.createElement( 'div' );
		note.className = 'mcart-undo';
		note.setAttribute( 'role', 'status' );
		var text = document.createElement( 'span' );
		text.textContent = res.undo.text;
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'mcart-undo-btn';
		btn.setAttribute( 'data-mcart-undo', res.undo.key );
		btn.textContent = CFG.i18n.undo;
		note.appendChild( text );
		note.appendChild( btn );

		var list = root.querySelector( '.mcart-lines' );
		if ( list ) {
			var li = document.createElement( 'li' );
			li.className = 'mcart-undo-row';
			li.appendChild( note );
			list.insertBefore( li, list.children[ index ] || null );
		} else {
			var body = root.querySelector( '.mcart-body' ) || root.querySelector( '.mcart-content' );
			if ( body ) {
				body.insertBefore( note, body.firstChild );
			}
		}
		btn.focus( { preventScroll: true } );

		window.clearTimeout( undoTimer );
		undoTimer = window.setTimeout( function () {
			var gone = root.querySelector( '.mcart-undo-row' ) || root.querySelector( '.mcart-undo' );
			if ( gone ) {
				gone.remove();
			}
		}, 10000 );
	}

	$( root ).on( 'click', '[data-mcart-undo]', function () {
		var btn = this;
		btn.disabled = true;
		change( CFG.url.undo, { key: btn.getAttribute( 'data-mcart-undo' ) }, null ).done( function () {
			// Not "added_to_cart": nothing new was added, and stats plugins
			// listening for that would count it twice.
			$( document.body ).trigger( 'mentalcart_restored' );
		} ).fail( function () {
			btn.disabled = false;
		} );
	} );

	/* ------------------------------------------------------------------
	 * Change a line's options (size, colour) without leaving the cart
	 *
	 * A sheet over the cart: the picture, price and stock of the current
	 * choice, then each option as a row of buttons. Picking a value that does
	 * not exist with the other picks moves the others to the nearest match
	 * that does, so a shopper is never stuck on a greyed-out combination.
	 * ------------------------------------------------------------------ */

	var sheet = null;

	function matches( v, pick ) {
		for ( var k in pick ) {
			if ( Object.prototype.hasOwnProperty.call( pick, k ) && v.a[ k ] !== '' && v.a[ k ] !== undefined && v.a[ k ] !== pick[ k ] ) {
				return false;
			}
		}
		return true;
	}

	function findVar( d, pick ) {
		var any = null;
		for ( var i = 0; i < d.vars.length; i++ ) {
			if ( matches( d.vars[ i ], pick ) ) {
				if ( d.vars[ i ].ok ) {
					return d.vars[ i ];
				}
				any = any || d.vars[ i ];
			}
		}
		return any;
	}

	// Can value `val` of option `key` be bought with any values of the others?
	function valueSells( d, key, val ) {
		return d.vars.some( function ( v ) {
			return v.ok && ( '' === v.a[ key ] || val === v.a[ key ] );
		} );
	}

	// Does it work with the other options as they are picked now?
	function valueFits( d, pick, key, val ) {
		var test = $.extend( {}, pick );
		test[ key ] = val;
		var v = findVar( d, test );
		return !! ( v && v.ok );
	}

	function drawSheet() {
		var d = sheet.data;
		var v = findVar( d, sheet.pick );
		var card = sheet.el.querySelector( '.mcart-sheet-card' );

		var img = card.querySelector( '.mcart-sheet-img' );
		var src = v && v.img ? v.img : '';
		img.hidden = ! src;
		if ( src && img.getAttribute( 'src' ) !== src ) {
			img.setAttribute( 'src', src );
		}
		card.querySelector( '.mcart-sheet-price' ).innerHTML = v ? v.price : ''; // Prices are WooCommerce's own HTML from the server.

		var state = card.querySelector( '.mcart-sheet-state' );
		var same = v && v.id === d.id && JSON.stringify( sheet.pick ) === JSON.stringify( d.now );
		if ( ! v ) {
			state.textContent = CFG.i18n.chNone;
		} else if ( ! v.ok ) {
			state.textContent = CFG.i18n.chOut;
		} else if ( same ) {
			state.textContent = CFG.i18n.chSame;
		} else {
			state.textContent = '';
		}
		state.classList.toggle( 'is-bad', ! v || ! v.ok );

		card.querySelectorAll( '[data-mcart-opt]' ).forEach( function ( b ) {
			var key = b.getAttribute( 'data-mcart-opt' );
			var val = b.getAttribute( 'data-val' );
			var on = sheet.pick[ key ] === val;
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			b.disabled = ! valueSells( d, key, val );
			b.classList.toggle( 'is-off', ! on && ! b.disabled && ! valueFits( d, sheet.pick, key, val ) );
		} );

		var save = card.querySelector( '.mcart-sheet-save' );
		save.disabled = ! v || ! v.ok || same || sheet.busy;
		sheet.match = v;
	}

	function closeSheet() {
		if ( ! sheet ) {
			return;
		}
		var el = sheet.el;
		var back = sheet.from;
		sheet = null;
		el.classList.remove( 'is-in' );
		window.setTimeout( function () {
			el.remove();
		}, 220 );
		if ( back && document.body.contains( back ) ) {
			back.focus( { preventScroll: true } );
		}
	}

	$( root ).on( 'click', '[data-mcart-change]', function () {
		var d;
		try {
			d = JSON.parse( this.getAttribute( 'data-mcart-change' ) );
		} catch ( err ) {
			return;
		}
		if ( ! d || ! d.attrs || ! d.vars ) {
			return;
		}
		if ( sheet ) {
			sheet.el.remove();
		}

		var el = document.createElement( 'div' );
		el.className = 'mcart-sheet';
		el.innerHTML = '<div class="mcart-sheet-bg" data-mcart-sheet-close></div>'
			+ '<div class="mcart-sheet-card" role="dialog" aria-modal="true" aria-labelledby="mcart-sheet-title">'
			+ '<div class="mcart-sheet-head"><div><p class="mcart-sheet-kicker"></p><h3 class="mcart-sheet-title" id="mcart-sheet-title"></h3></div>'
			+ '<button type="button" class="mcart-x" data-mcart-sheet-close><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>'
			+ '<div class="mcart-sheet-now"><img class="mcart-sheet-img" alt="" hidden><div><div class="mcart-sheet-price"></div><p class="mcart-sheet-state" role="status"></p></div></div>'
			+ '<div class="mcart-sheet-opts"></div>'
			+ '<p class="mcart-sheet-err" role="alert" hidden></p>'
			+ '<button type="button" class="mcart-btn mcart-btn--main mcart-sheet-save"></button>'
			+ '</div>';

		el.querySelector( '.mcart-sheet-kicker' ).textContent = CFG.i18n.chTitle;
		el.querySelector( '.mcart-sheet-title' ).textContent = d.name;
		el.querySelector( '[data-mcart-sheet-close].mcart-x' ).setAttribute( 'aria-label', CFG.i18n.chClose );
		el.querySelector( '.mcart-sheet-save' ).textContent = CFG.i18n.chSave;

		var opts = el.querySelector( '.mcart-sheet-opts' );
		d.attrs.forEach( function ( attr ) {
			var group = document.createElement( 'div' );
			group.className = 'mcart-sheet-group';
			group.setAttribute( 'role', 'group' );
			var label = document.createElement( 'p' );
			label.className = 'mcart-sheet-label';
			label.textContent = attr.label;
			group.setAttribute( 'aria-label', attr.label );
			var row = document.createElement( 'div' );
			row.className = 'mcart-sheet-values';
			attr.values.forEach( function ( val ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'mcart-opt';
				b.setAttribute( 'data-mcart-opt', attr.key );
				b.setAttribute( 'data-val', val.v );
				b.textContent = val.l;
				row.appendChild( b );
			} );
			group.appendChild( label );
			group.appendChild( row );
			opts.appendChild( group );
		} );

		root.querySelector( '.mcart-panel' ).appendChild( el );
		sheet = { el: el, data: d, pick: $.extend( {}, d.now ), from: this, busy: false };
		drawSheet();

		window.requestAnimationFrame( function () {
			window.requestAnimationFrame( function () {
				el.classList.add( 'is-in' );
				var first = el.querySelector( '.mcart-opt[aria-pressed="true"]' ) || el.querySelector( '.mcart-opt' );
				if ( first ) {
					first.focus( { preventScroll: true } );
				}
			} );
		} );
	} );

	$( root ).on( 'click', '[data-mcart-sheet-close]', closeSheet );

	$( root ).on( 'click', '[data-mcart-opt]', function () {
		if ( ! sheet || sheet.busy ) {
			return;
		}
		var d = sheet.data;
		var key = this.getAttribute( 'data-mcart-opt' );
		var val = this.getAttribute( 'data-val' );
		sheet.pick[ key ] = val;

		// That value does not exist with the other picks: take the nearest
		// combination that does, keeping this pick.
		var v = findVar( d, sheet.pick );
		if ( ! v || ! v.ok ) {
			for ( var i = 0; i < d.vars.length; i++ ) {
				var c = d.vars[ i ];
				if ( c.ok && ( '' === c.a[ key ] || val === c.a[ key ] ) ) {
					Object.keys( c.a ).forEach( function ( k ) {
						if ( k !== key && '' !== c.a[ k ] ) {
							sheet.pick[ k ] = c.a[ k ];
						}
					} );
					break;
				}
			}
		}
		sheet.el.querySelector( '.mcart-sheet-err' ).hidden = true;
		drawSheet();
	} );

	$( root ).on( 'click', '.mcart-sheet-save', function () {
		if ( ! sheet || ! sheet.match || sheet.busy ) {
			return;
		}
		var current = sheet;
		current.busy = true;
		drawSheet();
		current.el.classList.add( 'is-busy' );

		var fields = [
			{ name: 'key', value: current.data.key },
			{ name: 'variation_id', value: current.match.id }
		];
		Object.keys( current.pick ).forEach( function ( k ) {
			fields.push( { name: 'attrs[' + k + ']', value: current.pick[ k ] } );
		} );

		post( CFG.url.swap, fields )
			.done( function ( res ) {
				if ( res && res.fragments ) {
					applyFragments( res.fragments );
					$( document.body ).trigger( 'mentalcart_updated', [ res.fragments, res.cart_hash ] );
				}
				if ( sheet === current ) {
					closeSheet();
				}
				if ( res && res.message ) {
					say( res.message, res.tone );
				}
			} )
			.fail( function ( err ) {
				if ( sheet !== current ) {
					return;
				}
				current.busy = false;
				current.el.classList.remove( 'is-busy' );
				var box = current.el.querySelector( '.mcart-sheet-err' );
				box.textContent = ( err && err.message ) || CFG.i18n.failed;
				box.hidden = false;
				drawSheet();
			} );
	} );

	/* ------------------------------------------------------------------
	 * Discount code
	 * ------------------------------------------------------------------ */

	var couponOpen = false;

	function couponState() {
		var t = root.querySelector( '[data-mcart-coupon-toggle]' );
		var f = root.querySelector( '.mcart-coupon-form' );
		if ( t ) {
			t.setAttribute( 'aria-expanded', couponOpen ? 'true' : 'false' );
		}
		if ( f ) {
			f.hidden = ! couponOpen;
		}
	}

	// The footer is redrawn after every change; keep the field as it was.
	$( document.body ).on( 'wc_fragments_refreshed wc_fragments_loaded', couponState );

	$( root ).on( 'click', '[data-mcart-coupon-toggle]', function () {
		couponOpen = ! couponOpen;
		couponState();
		if ( couponOpen ) {
			var input = root.querySelector( '.mcart-coupon-input' );
			if ( input ) {
				input.focus();
			}
		}
	} );

	function applyCoupon() {
		var input = root.querySelector( '.mcart-coupon-input' );
		var code = input ? $.trim( input.value ) : '';
		if ( ! code ) {
			return;
		}
		var btn = root.querySelector( '[data-mcart-coupon-apply]' );
		if ( btn ) {
			btn.disabled = true;
		}
		change( CFG.url.coupon, { code: code, 'do': 'apply' }, null ).done( function ( res ) {
			if ( res && 'ok' === res.tone ) {
				couponOpen = false;
				couponState();
			}
		} ).always( function () {
			var b = root.querySelector( '[data-mcart-coupon-apply]' );
			if ( b ) {
				b.disabled = false;
			}
		} );
	}

	$( root ).on( 'click', '[data-mcart-coupon-apply]', applyCoupon );
	$( root ).on( 'keydown', '.mcart-coupon-input', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
			applyCoupon();
		}
	} );
	$( root ).on( 'click', '[data-mcart-uncoupon]', function () {
		change( CFG.url.coupon, { code: this.getAttribute( 'data-mcart-uncoupon' ), 'do': 'remove' }, null );
	} );

	/* ------------------------------------------------------------------
	 * Fragments the browser kept from an older version or older settings
	 * ------------------------------------------------------------------ */

	var rebuilt = false;
	function checkBuild() {
		var content = root.querySelector( '.mcart-content' );
		if ( rebuilt || ! content || content.getAttribute( 'data-build' ) === CFG.build ) {
			return;
		}
		rebuilt = true;
		$( document.body ).trigger( 'wc_fragment_refresh' );
	}
	$( document.body ).on( 'wc_fragments_loaded', checkBuild );
	$( checkBuild );

	/* ------------------------------------------------------------------
	 * Arriving from the cart page: open on first paint
	 * ------------------------------------------------------------------ */

	try {
		if ( window.sessionStorage.getItem( 'mcart_open' ) === '1' ) {
			window.sessionStorage.removeItem( 'mcart_open' );
			open( true );
		}
	} catch ( err ) {}
}( jQuery ) );
