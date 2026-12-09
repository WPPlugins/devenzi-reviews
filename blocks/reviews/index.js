/* Devenzi Reviews block: choose a widget made in the studio; the editor shows it as it will look (rendered by the
   server). The layout can differ per place – e.g. the badge in the footer, the carousel on the home page. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var B = window.devenziReviewsBlock || {};
	var layouts = [
		{ value: '', label: __( 'As designed in the studio', 'devenzi-reviews' ) },
		{ value: 'carousel', label: __( 'Carousel', 'devenzi-reviews' ) },
		{ value: 'grid', label: __( 'Grid', 'devenzi-reviews' ) },
		{ value: 'list', label: __( 'List', 'devenzi-reviews' ) },
		{ value: 'badge', label: __( 'Badge', 'devenzi-reviews' ) },
	];
	wp.blocks.registerBlockType( 'devenzi-reviews/reviews', {
		edit: function ( props ) {
			var a = props.attributes;
			var widgets = wp.data.useSelect( function ( select ) {
				return select( 'core' ).getEntityRecords( 'postType', 'devenzi_reviews', { per_page: -1, _fields: 'id,title', status: 'publish' } );
			}, [] );
			var options = [ { value: 0, label: __( '— Choose a widget —', 'devenzi-reviews' ) } ].concat( ( widgets || [] ).map( function ( w ) {
				return { value: w.id, label: w.title && w.title.rendered ? wp.htmlEntities.decodeEntities( w.title.rendered ) : '#' + w.id };
			} ) );
			var picker = el( wp.components.SelectControl, {
				label: __( 'Widget', 'devenzi-reviews' ),
				value: a.id,
				options: options,
				__nextHasNoMarginBottom: true,
				onChange: function ( v ) {
					props.setAttributes( { id: parseInt( v, 10 ) || 0 } );
				},
			} );
			var studio = el( wp.components.Button, {
				variant: a.id ? 'secondary' : 'primary',
				href: a.id ? B.studio + '&widget=' + a.id : B.studio,
				target: '_blank',
				style: { marginTop: '12px' },
			}, a.id ? __( 'Design it in the studio', 'devenzi-reviews' ) : __( 'Make a new widget', 'devenzi-reviews' ) );
			var panel = el( wp.components.PanelBody, { title: __( 'Reviews', 'devenzi-reviews' ) },
				picker,
				a.id ? el( 'div', { style: { marginTop: '16px' } }, el( wp.components.SelectControl, {
					label: __( 'Layout here', 'devenzi-reviews' ),
					value: a.layout,
					options: layouts,
					__nextHasNoMarginBottom: true,
					onChange: function ( v ) {
						props.setAttributes( { layout: v } );
					},
				} ) ) : null,
				studio
			);
			return el( 'div', wp.blockEditor.useBlockProps(),
				el( wp.blockEditor.InspectorControls, null, panel ),
				a.id
					? el( wp.serverSideRender, { block: 'devenzi-reviews/reviews', attributes: a } )
					: el( wp.components.Placeholder, { icon: 'star-filled', label: __( 'Devenzi Reviews', 'devenzi-reviews' ), instructions: __( 'Choose a widget you made in the studio – or make a new one.', 'devenzi-reviews' ) }, el( 'div', { style: { width: '100%' } }, picker, studio ) )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
