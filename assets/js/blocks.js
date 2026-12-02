/**
 * Editor side of the Wemisc LMS blocks. Plain JS (no build step):
 * both blocks render on the server, the editor shows a live preview.
 */
( function ( wp ) {
	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, RangeControl, TextControl, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'wemisc/courses', {
		edit( { attributes, setAttributes } ) {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Settings', 'wemisc-lms' ) },
						el( RangeControl, { label: __( 'Courses to show', 'wemisc-lms' ), min: 1, max: 48, value: attributes.perPage, onChange: ( v ) => setAttributes( { perPage: v } ) } ),
						el( RangeControl, { label: __( 'Columns', 'wemisc-lms' ), min: 1, max: 4, value: attributes.columns, onChange: ( v ) => setAttributes( { columns: v } ) } ),
						el( TextControl, { label: __( 'Category slug (optional)', 'wemisc-lms' ), value: attributes.category, onChange: ( v ) => setAttributes( { category: v } ) } )
					)
				),
				el( Disabled, null, el( ServerSideRender, { block: 'wemisc/courses', attributes } ) )
			);
		},
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'wemisc/dashboard', {
		edit() {
			return el( 'div', useBlockProps(), el( Disabled, null, el( ServerSideRender, { block: 'wemisc/dashboard' } ) ) );
		},
		save: () => null,
	} );
} )( window.wp );
