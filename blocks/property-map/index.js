/**
 * Editor side of the "Property map" block.
 * The editor shows a lightweight placeholder instead of a live map: loading
 * map tiles inside the editor iframe would be slow and is not needed to edit.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	const el = element.createElement;
	const __ = i18n.__;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { PanelBody, RangeControl, SelectControl, ToggleControl, Placeholder } = components;

	blocks.registerBlockType( 'nestscore/property-map', {
		edit: function Edit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps();

			return el(
				'div',
				blockProps,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Map settings', 'nestscore' ) },
						el( SelectControl, {
							label: __( 'Show', 'nestscore' ),
							value: attributes.mode,
							options: [
								{ value: 'current', label: __( 'This listing', 'nestscore' ) },
								{ value: 'all', label: __( 'All listings', 'nestscore' ) },
							],
							onChange: ( value ) => setAttributes( { mode: value } ),
						} ),
						el( RangeControl, {
							label: __( 'Height (px)', 'nestscore' ),
							value: attributes.height,
							min: 220,
							max: 900,
							step: 20,
							onChange: ( value ) => setAttributes( { height: value } ),
						} ),
						attributes.mode === 'current' &&
							el( ToggleControl, {
								label: __( 'Show nearby places (schools, transport, shops…)', 'nestscore' ),
								checked: attributes.showNearby,
								onChange: ( value ) => setAttributes( { showNearby: value } ),
							} )
					)
				),
				el(
					Placeholder,
					{
						icon: 'location',
						label: __( 'Property map', 'nestscore' ),
						instructions:
							attributes.mode === 'all'
								? __( 'All listings with a location are shown on the published page.', 'nestscore' )
								: __( 'This listing is shown on the published page once its address is geocoded.', 'nestscore' ),
						style: { minHeight: attributes.height + 'px' },
					}
				)
			);
		},
		save: () => null,
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
