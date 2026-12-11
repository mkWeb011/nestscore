/**
 * Block editor sidebar for listings:
 *  1. "Listing details": price, area, rooms ... saved as post meta
 *  2. "Location & AI":   refresh the location score, generate descriptions
 *
 * Meta fields are edited with useEntityProp(): the values live in the editor's
 * data store and are saved together with the post when the user clicks "Save".
 * Configuration comes from PHP (window.nestscoreEditor, see EditorAssets.php).
 */
( function ( wp ) {
	'use strict';

	const { createElement: el, Fragment, useState } = wp.element;
	const { registerPlugin } = wp.plugins;
	const { TextControl, SelectControl, Button, Notice, Spinner } = wp.components;
	const { useSelect, useDispatch } = wp.data;
	const { useEntityProp } = wp.coreData;
	const { createBlock } = wp.blocks;
	const apiFetch = wp.apiFetch;
	const { __, sprintf } = wp.i18n;

	// WP 6.6 moved the panel component from wp.editPost to wp.editor.
	const PluginDocumentSettingPanel =
		( wp.editor && wp.editor.PluginDocumentSettingPanel ) || wp.editPost.PluginDocumentSettingPanel;

	const config = window.nestscoreEditor || {};

	function DetailsPanel( { postType } ) {
		const [ meta, setMeta ] = useEntityProp( 'postType', postType, 'meta' );
		const values = meta || {};

		const set = ( key, value ) => setMeta( { ...values, [ key ]: value } );
		const toInt = ( value ) => ( value === '' ? 0 : parseInt( value, 10 ) || 0 );
		const toFloat = ( value ) => ( value === '' ? 0 : parseFloat( value ) || 0 );

		return el(
			PluginDocumentSettingPanel,
			{ name: 'nestscore-details', title: __( 'Listing details', 'nestscore' ), className: 'nestscore-panel' },
			el( SelectControl, {
				label: __( 'Purpose', 'nestscore' ),
				value: values.nestscore_purpose || 'sale',
				options: config.purposes || [],
				onChange: ( value ) => set( 'nestscore_purpose', value ),
			} ),
			el( SelectControl, {
				label: __( 'Type', 'nestscore' ),
				value: values.nestscore_type || 'apartment',
				options: config.types || [],
				onChange: ( value ) => set( 'nestscore_type', value ),
			} ),
			el( TextControl, {
				label: __( 'Price (€)', 'nestscore' ),
				type: 'number',
				min: 0,
				value: values.nestscore_price || '',
				onChange: ( value ) => set( 'nestscore_price', toInt( value ) ),
			} ),
			el(
				'div',
				{ className: 'nestscore-panel__row' },
				el( TextControl, {
					label: __( 'Area (m²)', 'nestscore' ),
					type: 'number',
					min: 0,
					step: 0.1,
					value: values.nestscore_area || '',
					onChange: ( value ) => set( 'nestscore_area', toFloat( value ) ),
				} ),
				el( TextControl, {
					label: __( 'Rooms', 'nestscore' ),
					type: 'number',
					min: 0,
					step: 0.5,
					value: values.nestscore_rooms || '',
					onChange: ( value ) => set( 'nestscore_rooms', toFloat( value ) ),
				} ),
				el( TextControl, {
					label: __( 'Floor', 'nestscore' ),
					type: 'number',
					value: values.nestscore_floor ?? '',
					onChange: ( value ) => set( 'nestscore_floor', toInt( value ) ),
				} )
			),
			el( TextControl, {
				label: __( 'Street and number', 'nestscore' ),
				help: __( 'City is set in the "Cities" panel. Location is looked up automatically after saving.', 'nestscore' ),
				value: values.nestscore_address || '',
				onChange: ( value ) => set( 'nestscore_address', value ),
			} ),
			values.nestscore_lat
				? el(
						'p',
						{ className: 'nestscore-panel__coords' },
						sprintf( '📍 %s, %s', Number( values.nestscore_lat ).toFixed( 5 ), Number( values.nestscore_lng ).toFixed( 5 ) )
				  )
				: null
		);
	}

	function ToolsPanel( { postId } ) {
		const [ busy, setBusy ] = useState( '' );
		const [ message, setMessage ] = useState( null );
		const [ language, setLanguage ] = useState( ( config.languages && config.languages[ 0 ] && config.languages[ 0 ].value ) || 'sr' );

		const isDirty = useSelect( ( select ) => select( 'core/editor' ).isEditedPostDirty(), [] );
		const { insertBlocks } = useDispatch( 'core/block-editor' );

		const run = async ( key, request, onSuccess ) => {
			setBusy( key );
			setMessage( null );
			try {
				const response = await request();
				onSuccess( response );
			} catch ( error ) {
				setMessage( { status: 'error', text: ( error && error.message ) || __( 'Something went wrong.', 'nestscore' ) } );
			} finally {
				setBusy( '' );
			}
		};

		const refreshScore = () =>
			run(
				'enrich',
				() => apiFetch( { path: `${ config.restPath }/${ postId }/enrich`, method: 'POST' } ),
				( response ) =>
					setMessage( {
						status: 'success',
						text: sprintf(
							/* translators: %d: score 0-100 */
							__( 'Location score: %d/100. Reload the preview to see it.', 'nestscore' ),
							response.location_score ? response.location_score.total : 0
						),
					} )
			);

		const generateDescription = () =>
			run(
				'ai',
				() => apiFetch( { path: `${ config.restPath }/${ postId }/description`, method: 'POST', data: { language } } ),
				( response ) => {
					// Insert as normal paragraphs: the agent can edit before publishing (human in the loop).
					const paragraphs = response.text
						.split( /\n{2,}/ )
						.map( ( text ) => text.trim() )
						.filter( Boolean )
						.map( ( content ) => createBlock( 'core/paragraph', { content } ) );
					insertBlocks( paragraphs, 0 );
					setMessage( { status: 'success', text: __( 'Description inserted at the top. Review it before publishing.', 'nestscore' ) } );
				}
			);

		const generateAlt = () =>
			run(
				'alt',
				() => apiFetch( { path: `${ config.restPath }/${ postId }/alt-text`, method: 'POST', data: { language } } ),
				( response ) => setMessage( { status: 'success', text: sprintf( __( 'Alt text saved: "%s"', 'nestscore' ), response.alt ) } )
			);

		return el(
			PluginDocumentSettingPanel,
			{ name: 'nestscore-tools', title: __( 'Location & AI', 'nestscore' ), className: 'nestscore-panel' },
			isDirty
				? el( Notice, { status: 'warning', isDismissible: false }, __( 'Save the listing first: tools use the saved data.', 'nestscore' ) )
				: null,
			el(
				Button,
				{ variant: 'secondary', onClick: refreshScore, disabled: !! busy || isDirty, className: 'nestscore-panel__button' },
				busy === 'enrich' ? el( Spinner ) : null,
				__( 'Refresh location & score', 'nestscore' )
			),
			el( 'hr' ),
			config.aiAvailable
				? el(
						Fragment,
						null,
						el( SelectControl, {
							label: __( 'Language', 'nestscore' ),
							value: language,
							options: config.languages || [],
							onChange: setLanguage,
						} ),
						el(
							Button,
							{ variant: 'primary', onClick: generateDescription, disabled: !! busy || isDirty, className: 'nestscore-panel__button' },
							busy === 'ai' ? el( Spinner ) : null,
							__( 'Generate description with AI', 'nestscore' )
						),
						el(
							Button,
							{ variant: 'tertiary', onClick: generateAlt, disabled: !! busy, className: 'nestscore-panel__button' },
							busy === 'alt' ? el( Spinner ) : null,
							__( 'Alt text for featured image', 'nestscore' )
						),
						el( 'p', { className: 'nestscore-panel__hint' }, sprintf( __( 'Provider: %s', 'nestscore' ), config.aiProvider ) )
				  )
				: el(
						Notice,
						{ status: 'info', isDismissible: false },
						__( 'AI is not configured. Connect a provider in Settings › Connectors, or enable demo mode in NestScore › Settings.', 'nestscore' )
				  ),
			message ? el( Notice, { status: message.status, onRemove: () => setMessage( null ) }, message.text ) : null
		);
	}

	function PropertySidebar() {
		const { postType, postId } = useSelect(
			( select ) => ( {
				postType: select( 'core/editor' ).getCurrentPostType(),
				postId: select( 'core/editor' ).getCurrentPostId(),
			} ),
			[]
		);

		// Render nothing until we know we're editing a listing (hooks inside children stay stable).
		if ( postType !== config.postType || ! postId ) {
			return null;
		}

		return el( Fragment, null, el( DetailsPanel, { postType } ), el( ToolsPanel, { postId } ) );
	}

	registerPlugin( 'nestscore-sidebar', { render: PropertySidebar } );
} )( window.wp );
