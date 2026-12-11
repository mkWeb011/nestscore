/**
 * Editor side of the "Location score" block.
 * usesContext gives us the postId of the listing being edited, which we pass to
 * the server-side preview so PHP renders the score of THIS listing.
 */
( function ( blocks, element, blockEditor, components, i18n, ServerSideRender ) {
	'use strict';

	const el = element.createElement;
	const __ = i18n.__;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, ToggleControl, Disabled } = components;

	blocks.registerBlockType( 'nestscore/location-score', {
		edit: function Edit( { attributes, setAttributes, context } ) {
			const blockProps = useBlockProps();

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Display', 'nestscore' ) },
						el( ToggleControl, {
							label: __( 'Show categories and nearest places', 'nestscore' ),
							checked: attributes.showDetails,
							onChange: ( value ) => setAttributes( { showDetails: value } ),
						} ),
						el( ToggleControl, {
							label: __( 'Let visitors switch the profile (when several exist)', 'nestscore' ),
							checked: attributes.allowProfileSwitch,
							onChange: ( value ) => setAttributes( { allowProfileSwitch: value } ),
						} )
					)
				),
				el(
					Disabled,
					null,
					el( ServerSideRender, {
						block: 'nestscore/location-score',
						attributes,
						urlQueryArgs: context.postId ? { post_id: context.postId } : {},
						EmptyResponsePlaceholder: () =>
							el( 'p', { className: 'nestscore-score__empty' }, __( 'The location score appears after the listing has an address and is saved.', 'nestscore' ) ),
					} )
				)
			);
		},
		save: () => null,
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n,
	window.wp.serverSideRender
);
