/**
 * MentalCart admin: the live side cart preview and copy buttons.
 * Nothing here saves anything; the forms do that.
 */
( function () {
	'use strict';

	var preview = document.querySelector( '.mca-preview' );
	var stage = document.querySelector( '.mca-preview-stage' );

	function update( input ) {
		if ( ! preview ) {
			return;
		}
		var what = input.getAttribute( 'data-prev' );
		if ( 'style' === what && input.checked ) {
			preview.classList.remove( 'mcart--light', 'mcart--dark' );
			preview.classList.add( 'mcart--' + input.value );
		} else if ( 'accent' === what && input.checked ) {
			preview.classList.remove( 'mcart--violet', 'mcart--black' );
			preview.classList.add( 'mcart--' + input.value );
			var looks = document.querySelector( '.mca-looks' );
			if ( looks ) {
				looks.classList.toggle( 'is-violet', 'violet' === input.value );
			}
		} else if ( 'side' === what && input.checked ) {
			preview.classList.remove( 'mcart--left', 'mcart--right' );
			preview.classList.add( 'mcart--' + input.value );
			if ( stage ) {
				stage.setAttribute( 'data-side', input.value );
			}
		} else if ( 'thumbs' === what ) {
			preview.querySelectorAll( '.mcart-thumb' ).forEach( function ( n ) {
				n.hidden = ! input.checked;
			} );
		} else if ( 'coupon' === what ) {
			preview.querySelectorAll( '.mcart-coupon' ).forEach( function ( n ) {
				n.hidden = ! input.checked;
			} );
		} else if ( 'skip' === what ) {
			document.querySelectorAll( '.mca-flowline' ).forEach( function ( n ) {
				n.setAttribute( 'data-skip', input.checked ? '1' : '0' );
			} );
		} else if ( 'meta' === what ) {
			preview.querySelectorAll( '.mcart-meta' ).forEach( function ( n ) {
				n.hidden = ! input.checked;
			} );
		}
	}

	document.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( ! t || ! t.hasAttribute ) {
			return;
		}
		if ( t.hasAttribute( 'data-prev' ) ) {
			update( t );
		}
		if ( t.hasAttribute( 'data-pro-feature' ) ) {
			feature( t.getAttribute( 'data-pro-feature' ), t.checked );
			syncAll();
		}
		if ( t.hasAttribute( 'data-pro-all' ) ) {
			document.querySelectorAll( '[data-pro-feature]:not(:disabled)' ).forEach( function ( box ) {
				if ( box.checked !== t.checked ) {
					box.checked = t.checked;
					feature( box.getAttribute( 'data-pro-feature' ), t.checked );
				}
			} );
			syncAll();
		}
	} );

	/*
	 * MentalCart Pro tab, only drawn while the separate MentalCart Pro plugin
	 * is installed and on: each of Pro's switches shows its feature in the
	 * side cart or email preview straight away, before the form is saved.
	 */
	var mail = document.querySelector( '.mca-mails' );
	var mailStage = document.querySelector( '.mca-mail-stage' );
	var picked = { cart: '#ff5a1f', mail: '#ff5a1f' };
	document.querySelectorAll( '[data-wheel][data-hex]' ).forEach( function ( w ) {
		var hex = w.getAttribute( 'data-hex' );
		if ( /^#[0-9a-f]{6}$/i.test( hex ) ) {
			picked[ w.getAttribute( 'data-wheel' ) ] = hex.toLowerCase();
		}
	} );
	var plain = mail ? { accent: mail.style.getPropertyValue( '--mail-accent' ), soft: mail.style.getPropertyValue( '--mail-soft' ), on: mail.style.getPropertyValue( '--mail-on' ) } : null;

	function isOn( id ) {
		var box = document.querySelector( '[data-pro-feature="' + id + '"]' );
		return !! ( box && box.checked );
	}

	function syncAll() {
		var all = document.querySelector( '[data-pro-all]' );
		var boxes = document.querySelectorAll( '[data-pro-feature]:not(:disabled)' );
		if ( ! all || ! boxes.length ) {
			return;
		}
		var on = 0;
		boxes.forEach( function ( b ) {
			on += b.checked ? 1 : 0;
		} );
		all.checked = on === boxes.length;
		all.indeterminate = on > 0 && on < boxes.length;
	}

	function feature( id, on ) {
		var row = document.querySelector( '[data-pro-row="' + id + '"]' );
		if ( row ) {
			row.classList.toggle( 'is-on', on );
			var body = row.querySelector( '.mca-prow-body' );
			if ( body ) {
				body.hidden = ! on;
			}
		}
		if ( 'colours' === id ) {
			if ( preview ) {
				preview.classList.toggle( 'has-custom', on );
			}
			if ( on ) {
				paint( 'cart', picked.cart );
			}
			return;
		}
		if ( 'mail_colours' === id ) {
			if ( on ) {
				paint( 'mail', picked.mail );
			} else {
				mailColour( null );
			}
			return;
		}
		if ( 0 === id.indexOf( 'mail_' ) ) {
			if ( ! mail ) {
				return;
			}
			mail.querySelectorAll( '[data-pro-part="' + id + '"]' ).forEach( function ( n ) {
				n.hidden = ! on;
			} );
			if ( on ) {
				// Show it in an email that has it (not every email does).
				var shown = mail.querySelector( '.mca-mail:not([hidden]) [data-pro-part="' + id + '"]' );
				if ( ! shown ) {
					showMail( 'processing' );
					shown = mail.querySelector( '.mca-mail:not([hidden]) [data-pro-part="' + id + '"]' );
				}
				if ( shown && mailStage ) {
					mailStage.scrollTop = Math.max( 0, shown.offsetTop - 60 );
				}
			}
			return;
		}
		if ( ! preview ) {
			return;
		}
		preview.querySelectorAll( '[data-pro-part="' + id + '"]' ).forEach( function ( n ) {
			n.hidden = ! on;
		} );
		if ( 'progress' === id ) {
			var btn = preview.querySelector( '.mcart-btn--main' );
			if ( btn ) {
				btn.classList.toggle( 'has-progress', on );
			}
		}
		// Keep the order bump in view: it sits under the products, and the
		// progress and express previews make the cart's foot taller.
		var bump = preview.querySelector( '.mcart-bump' );
		var cartBody = preview.querySelector( '.mcart-body' );
		if ( bump && cartBody && ! bump.hidden ) {
			window.requestAnimationFrame( function () {
				cartBody.scrollTop = cartBody.scrollHeight;
			} );
		}
	}

	// Email preview tabs: one email at a time.
	function showMail( key ) {
		if ( ! mail ) {
			return;
		}
		mail.querySelectorAll( '[data-mail]' ).forEach( function ( m ) {
			m.hidden = m.getAttribute( 'data-mail' ) !== key;
		} );
		document.querySelectorAll( '[data-mail-tab]' ).forEach( function ( t ) {
			t.setAttribute( 'aria-selected', t.getAttribute( 'data-mail-tab' ) === key ? 'true' : 'false' );
		} );
		if ( mailStage ) {
			mailStage.scrollTop = 0;
		}
		var on = document.querySelector( '[data-mail-tab="' + key + '"]' );
		var row = document.querySelector( '.mca-mail-tabs' );
		if ( on && row ) {
			// Bring the chosen tab into view inside the row only (never scroll the page).
			var left = on.offsetLeft - row.offsetLeft;
			if ( left < row.scrollLeft + 10 ) {
				row.scrollLeft = left - 24;
			} else if ( left + on.offsetWidth > row.scrollLeft + row.clientWidth - 10 ) {
				row.scrollLeft = left + on.offsetWidth - row.clientWidth + 24;
			}
		}
	}

	// The tab row slides; the arrows move it and fade out at either end.
	var mailRow = document.querySelector( '.mca-mail-tabs' );
	function arrows() {
		if ( ! mailRow ) {
			return;
		}
		var max = mailRow.scrollWidth - mailRow.clientWidth;
		var atStart = mailRow.scrollLeft <= 2;
		var atEnd = mailRow.scrollLeft >= max - 2;
		mailRow.classList.toggle( 'can-prev', ! atStart );
		mailRow.classList.toggle( 'can-next', ! atEnd );
		document.querySelectorAll( '[data-mail-scroll]' ).forEach( function ( b ) {
			b.disabled = '-1' === b.getAttribute( 'data-mail-scroll' ) ? atStart : atEnd;
		} );
	}
	if ( mailRow ) {
		mailRow.addEventListener( 'scroll', arrows, { passive: true } );
		window.addEventListener( 'resize', arrows );
		arrows();
	}

	function hexToRgb( hex ) {
		var n = parseInt( hex.slice( 1 ), 16 );
		return [ ( n >> 16 ) & 255, ( n >> 8 ) & 255, n & 255 ];
	}

	function rgbToHex( rgb ) {
		return '#' + rgb.map( function ( v ) {
			return ( '0' + Math.round( v ).toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}

	function luminance( rgb ) {
		var c = rgb.map( function ( v ) {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	}

	function mix( a, b, t ) {
		return a.map( function ( v, i ) {
			return v * t + b[ i ] * ( 1 - t );
		} );
	}

	// White text when it reads well enough on this colour (3:1, as for bold
	// button text), otherwise dark text.
	function textOn( rgb ) {
		var L = luminance( rgb );
		return ( 1.05 / ( L + 0.05 ) ) >= 3 ? '#ffffff' : '#0e1120';
	}

	function mailColour( hex ) {
		if ( ! mail || ! plain ) {
			return;
		}
		if ( ! hex ) {
			mail.style.setProperty( '--mail-accent', plain.accent );
			mail.style.setProperty( '--mail-soft', plain.soft );
			mail.style.setProperty( '--mail-on', plain.on );
			return;
		}
		var rgb = hexToRgb( hex );
		mail.style.setProperty( '--mail-accent', hex );
		mail.style.setProperty( '--mail-soft', rgbToHex( mix( rgb, [ 255, 255, 255 ], 0.1 ) ) );
		mail.style.setProperty( '--mail-on', textOn( rgb ) );
	}

	// Show a colour in a wheel and in the preview it belongs to.
	function paint( which, hex ) {
		hex = hex.toLowerCase();
		picked[ which ] = hex;
		var rgb = hexToRgb( hex );
		var text = textOn( rgb );
		if ( 'cart' === which && preview ) {
			preview.style.setProperty( '--mca-custom', hex );
			preview.style.setProperty( '--mca-custom-text', text );
			preview.style.setProperty( '--mca-custom-track', rgbToHex( '#ffffff' === text ? mix( rgb, [ 0, 0, 0 ], 0.62 ) : mix( rgb, [ 255, 255, 255 ], 0.55 ) ) );
		}
		if ( 'mail' === which && isOn( 'mail_colours' ) ) {
			mailColour( hex );
		}
		var wheel = document.querySelector( '[data-wheel="' + which + '"]' );
		if ( ! wheel ) {
			return;
		}
		wheel.style.setProperty( '--mca-pick', hex );
		// With MentalCart Pro on, the colour is a real setting.
		document.querySelectorAll( '[data-wheel-value="' + which + '"]' ).forEach( function ( input ) {
			input.value = hex;
		} );
		var hexBox = wheel.querySelector( '.mca-m-hex' );
		var chip = wheel.querySelector( '.mca-m-input i' );
		if ( hexBox ) {
			hexBox.textContent = hex.toUpperCase();
		}
		if ( chip ) {
			chip.style.background = hex;
		}
		wheel.querySelectorAll( '.mca-m-swatches i' ).forEach( function ( sw ) {
			sw.classList.toggle( 'is-on', sw.getAttribute( 'data-hex' ) === hex );
		} );
		// Where this colour sits on the wheel: hue round the ring, white towards the middle.
		var max = Math.max.apply( null, rgb );
		var min = Math.min.apply( null, rgb );
		var hue = 0;
		if ( max !== min ) {
			var d = max - min;
			if ( max === rgb[0] ) {
				hue = 60 * ( ( ( rgb[1] - rgb[2] ) / d ) % 6 );
			} else if ( max === rgb[1] ) {
				hue = 60 * ( ( rgb[2] - rgb[0] ) / d + 2 );
			} else {
				hue = 60 * ( ( rgb[0] - rgb[1] ) / d + 4 );
			}
		}
		var sat = max ? ( max - min ) / max : 0;
		var knob = wheel.querySelector( '.mca-m-knob' );
		if ( knob ) {
			var a = ( hue * Math.PI ) / 180;
			knob.style.left = ( 50 + 50 * sat * Math.sin( a ) ) + '%';
			knob.style.top = ( 50 - 50 * sat * Math.cos( a ) ) + '%';
			knob.style.background = hex;
		}
	}

	// The colour under the pointer: hue from the angle (red at the top,
	// clockwise), fading to white towards the middle, like the ring's CSS.
	function pick( ring, e ) {
		var r = ring.getBoundingClientRect();
		var R = r.width / 2;
		var dx = e.clientX - ( r.left + R );
		var dy = e.clientY - ( r.top + R );
		var dist = Math.min( 1, Math.sqrt( dx * dx + dy * dy ) / R );
		var hue = ( ( Math.atan2( dx, -dy ) * 180 ) / Math.PI + 360 ) % 360;
		var h = hue / 60;
		var x = 1 - Math.abs( ( h % 2 ) - 1 );
		var pure = [ [ 1, x, 0 ], [ x, 1, 0 ], [ 0, 1, x ], [ 0, x, 1 ], [ x, 0, 1 ], [ 1, 0, x ] ][ Math.floor( h ) % 6 ];
		var wheel = ring.closest( '[data-wheel]' );
		paint( wheel.getAttribute( 'data-wheel' ), rgbToHex( pure.map( function ( v ) {
			return 255 * ( v * dist + ( 1 - dist ) );
		} ) ) );
	}

	// Saved Pro features (MentalCart Pro on) show in the previews from the start.
	document.querySelectorAll( '[data-wheel]' ).forEach( function ( w ) {
		paint( w.getAttribute( 'data-wheel' ), picked[ w.getAttribute( 'data-wheel' ) ] );
	} );
	document.querySelectorAll( '[data-pro-feature]:checked' ).forEach( function ( box ) {
		feature( box.getAttribute( 'data-pro-feature' ), true );
	} );
	syncAll();

	document.querySelectorAll( '[data-wheel] .mca-m-ring' ).forEach( function ( ring ) {
		ring.addEventListener( 'pointerdown', function ( e ) {
			ring.setPointerCapture( e.pointerId );
			pick( ring, e );
		} );
		ring.addEventListener( 'pointermove', function ( e ) {
			if ( ring.hasPointerCapture( e.pointerId ) ) {
				pick( ring, e );
			}
		} );
	} );
	document.querySelectorAll( '[data-wheel] .mca-m-swatches i' ).forEach( function ( sw ) {
		sw.setAttribute( 'role', 'button' );
		sw.setAttribute( 'tabindex', '0' );
		sw.setAttribute( 'aria-label', sw.getAttribute( 'data-hex' ) );
	} );

	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest ) {
			return;
		}
		var tab = e.target.closest( '[data-mail-tab]' );
		if ( tab ) {
			showMail( tab.getAttribute( 'data-mail-tab' ) );
			return;
		}
		var go = e.target.closest( '[data-mail-scroll]' );
		if ( go && mailRow ) {
			mailRow.scrollLeft += parseInt( go.getAttribute( 'data-mail-scroll' ), 10 ) * Math.round( mailRow.clientWidth * 0.7 );
			return;
		}
		var sw = e.target.closest( '[data-wheel] .mca-m-swatches i' );
		if ( sw ) {
			paint( sw.closest( '[data-wheel]' ).getAttribute( 'data-wheel' ), sw.getAttribute( 'data-hex' ) );
		}
		// Email colour: take the side cart's colour (the picked one, or purple / black).
		if ( e.target.closest( '[data-wheel-match]' ) ) {
			var from = isOn( 'colours' ) ? picked.cart : ( plain ? plain.accent.trim() : picked.cart );
			paint( 'mail', from );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var tab = e.target.closest ? e.target.closest( '[data-mail-tab]' ) : null;
		if ( tab && ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) ) {
			var tabs = Array.prototype.slice.call( document.querySelectorAll( '[data-mail-tab]' ) );
			var next = tabs[ ( tabs.indexOf( tab ) + ( 'ArrowRight' === e.key ? 1 : tabs.length - 1 ) ) % tabs.length ];
			next.focus();
			showMail( next.getAttribute( 'data-mail-tab' ) );
			return;
		}
		var sw = e.target.closest ? e.target.closest( '[data-wheel] .mca-m-swatches i' ) : null;
		if ( sw && ( 'Enter' === e.key || ' ' === e.key ) ) {
			e.preventDefault();
			paint( sw.closest( '[data-wheel]' ).getAttribute( 'data-wheel' ), sw.getAttribute( 'data-hex' ) );
		}
	} );

	// Send a test email.
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-mca-test-send]' ) : null;
		var A = window.mentalcartAdmin || {};
		if ( ! btn || ! A.ajax ) {
			return;
		}
		var box = btn.closest( '.mca-row' );
		var out = box ? box.querySelector( '.mca-test-out' ) : null;
		var pick = box ? box.querySelector( '[data-mca-test-email]' ) : null;
		var body = new window.FormData();
		body.append( 'action', 'mentalcart_test_email' );
		body.append( 'nonce', A.mailKey );
		body.append( 'email', pick ? pick.value : '' );
		btn.disabled = true;
		if ( out ) {
			out.textContent = A.sending;
			out.className = 'mca-test-out';
		}
		window.fetch( A.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( out ) {
					out.textContent = ( res && res.data && res.data.message ) || A.failed;
					out.className = 'mca-test-out ' + ( res && res.success ? 'is-ok' : 'is-bad' );
				}
			} )
			.catch( function () {
				if ( out ) {
					out.textContent = A.failed;
					out.className = 'mca-test-out is-bad';
				}
			} )
			.then( function () {
				btn.disabled = false;
			} );
	} );

	// Copy buttons.
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-copy]' ) : null;
		if ( ! btn ) {
			return;
		}
		var text = btn.getAttribute( 'data-copy' );
		var done = function () {
			var was = btn.textContent;
			btn.textContent = ( window.mentalcartAdmin && window.mentalcartAdmin.copied ) || 'Copied';
			window.setTimeout( function () {
				btn.textContent = was;
			}, 1500 );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( done, function () {} );
		} else {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( err ) {}
			ta.remove();
		}
	} );
}() );

/*
 * Side cart > Cart icon: the three icons (desktop, tablet, phone) follow the
 * size, thickness, background and colour fields as they change.
 */
( function () {
	'use strict';

	var card = document.querySelector( '[data-mca-icon-card]' );
	if ( ! card ) {
		return;
	}
	var strokes = {};
	try {
		strokes = JSON.parse( card.getAttribute( 'data-strokes' ) || '{}' );
	} catch ( err ) {
		strokes = {};
	}
	var shapes = {};
	try {
		shapes = JSON.parse( card.getAttribute( 'data-shapes' ) || '{}' );
	} catch ( err ) {
		shapes = {};
	}
	var shapeRow = card.querySelector( '[data-mca-shape-row]' );
	var form = card.closest( 'form' );

	function picked( name ) {
		var box = form && form.querySelector( 'input[name$="[' + name + ']"]:checked' );
		return box ? box.value : '';
	}

	function paint() {
		var stroke = strokes[ picked( 'icon_stroke' ) ] || 2;
		var bg = picked( 'icon_bg' ) || 'none';
		var radius = shapes[ picked( 'icon_shape' ) ] || '999px';
		if ( shapeRow ) {
			// Corners only matter when there is a background or outline.
			shapeRow.hidden = 'none' === bg;
		}
		var accent = picked( 'accent' );
		card.querySelectorAll( '[data-prev-size]' ).forEach( function ( item ) {
			var input = card.querySelector( '[data-mca-icon="' + item.getAttribute( 'data-prev-size' ) + '"]' );
			var size = Math.max( 14, Math.min( 48, parseInt( input && input.value, 10 ) || 22 ) );
			var icon = item.querySelector( '.mcart-icon' );
			icon.style.setProperty( '--mcart-is', size + 'px' );
			icon.style.setProperty( '--mcart-istroke', String( stroke ) );
			icon.style.setProperty( '--mcart-iradius', radius );
			icon.className = icon.className.replace( /\bmcart-icon--bg-\w+/g, '' ).replace( /\s+/g, ' ' ).trim() + ' mcart-icon--bg-' + bg;
			if ( accent ) {
				icon.classList.remove( 'mcart-icon--violet', 'mcart-icon--black' );
				icon.classList.add( 'mcart-icon--' + accent );
			}
		} );
	}

	if ( form ) {
		form.addEventListener( 'input', paint );
		form.addEventListener( 'change', paint );
	}
	paint();
} )();
