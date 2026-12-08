/**
 * MentalCart cart icon block, editor side.
 *
 * Plain JavaScript, no build step. The editor shows a picture of the icon;
 * the real one, with the live item count, is drawn by render.php.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useBlockProps = wp.blockEditor.useBlockProps;

	var icon = el(
		'svg',
		{ viewBox: '0 0 24 24', width: 24, height: 24, 'aria-hidden': 'true', focusable: 'false', style: { fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, strokeLinecap: 'round', strokeLinejoin: 'round' } },
		el( 'path', { d: 'M3 4h2l2.2 10.2h10.2L19.5 7H7' } ),
		el( 'circle', { cx: 9, cy: 19, r: 1.4 } ),
		el( 'circle', { cx: 17, cy: 19, r: 1.4 } )
	);

	wp.blocks.registerBlockType( 'mentalcart/cart-icon', {
		edit: function () {
			return el(
				'div',
				useBlockProps(),
				el(
					'span',
					{ style: { position: 'relative', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: 40, height: 40 }, title: __( 'Opens the side cart', 'mentalcart' ) },
					icon,
					el( 'span', { style: { position: 'absolute', top: 2, right: 0, minWidth: 18, height: 18, padding: '0 5px', borderRadius: 999, background: '#5b3df5', color: '#fff', fontSize: 11, fontWeight: 700, lineHeight: '18px', textAlign: 'center' } }, '2' )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
