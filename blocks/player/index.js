( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var SelectControl = components.SelectControl;
	var ColorPalette = components.ColorPalette;
	var Notice = components.Notice;
	var __ = i18n.__;
	var ServerSideRender = serverSideRender.default || serverSideRender;

	var inheritBooleanOptions = [
		{ label: __( 'Use global setting', 'brainstorm-cafe-podcast-player' ), value: '' },
		{ label: __( 'On', 'brainstorm-cafe-podcast-player' ), value: 'yes' },
		{ label: __( 'Off', 'brainstorm-cafe-podcast-player' ), value: 'no' }
	];

	blocks.registerBlockType( 'brainstorm-cafe/simple-podcast-player', {
		apiVersion: 3,
		title: __( 'Brainstorm Cafe Podcast Player', 'brainstorm-cafe-podcast-player' ),
		category: 'embed',
		icon: 'controls-volumeon',
		description: __( 'Display a customizable, searchable podcast episode library from an RSS feed.', 'brainstorm-cafe-podcast-player' ),
		attributes: {
			feed: { type: 'string', default: '' },
			display: { type: 'string', default: '' },
			episode: { type: 'string', default: '' },
			accent: { type: 'string', default: '' },
			background: { type: 'string', default: '' },
			sharing: { type: 'string', default: '' },
			mediaControls: { type: 'string', default: '' },
			theme: { type: 'string', default: '' },
			layout: { type: 'string', default: '' },
			transparent: { type: 'string', default: '' },
			sticky: { type: 'string', default: '' },
			resume: { type: 'string', default: '' },
			perPage: { type: 'integer', default: 0 },
			maxEpisodes: { type: 'integer', default: 0 },
			search: { type: 'string', default: '' },
			seasonFilter: { type: 'string', default: '' },
			transcripts: { type: 'string', default: '' },
			chapters: { type: 'string', default: '' }
		},
		supports: {
			align: [ 'wide', 'full' ],
			html: false,
			multiple: true
		},
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps( { className: 'braicapo-block-editor-shell' } );
			var previewAttributes = Object.assign( {}, attributes, {
				sticky: 'no',
				resume: 'no',
				sharing: 'no',
				mediaControls: 'no',
				perPage: 3,
				maxEpisodes: 3,
				search: 'no',
				seasonFilter: 'no'
			} );

			function numberValue( value ) {
				var parsed = parseInt( value, 10 );
				return isNaN( parsed ) ? 0 : parsed;
			}

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Podcast source', 'brainstorm-cafe-podcast-player' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Display', 'brainstorm-cafe-podcast-player' ), value: attributes.display || 'library',
							options: [ { label: __( 'Episode library', 'brainstorm-cafe-podcast-player' ), value: 'library' }, { label: __( 'Latest episode', 'brainstorm-cafe-podcast-player' ), value: 'latest' }, { label: __( 'One selected episode', 'brainstorm-cafe-podcast-player' ), value: 'single' } ],
							onChange: function ( value ) { setAttributes( { display: value } ); }
						} ),
						attributes.display === 'single' ? el( TextControl, { label: __( 'Episode ID', 'brainstorm-cafe-podcast-player' ), value: attributes.episode, help: __( 'Use the 12-character episode ID from the Player builder shortcode. The selected episode must remain in the feed.', 'brainstorm-cafe-podcast-player' ), onChange: function ( value ) { setAttributes( { episode: value.trim() } ); } } ) : null,
						el( TextControl, {
							label: __( 'Feed URL override', 'brainstorm-cafe-podcast-player' ),
							help: __( 'Leave empty to use the feed from Podcast Player in the dashboard.', 'brainstorm-cafe-podcast-player' ),
							value: attributes.feed,
							type: 'url',
							onChange: function ( value ) { setAttributes( { feed: value } ); }
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Appearance', 'brainstorm-cafe-podcast-player' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Theme', 'brainstorm-cafe-podcast-player' ),
							value: attributes.theme,
							options: [
								{ label: __( 'Use global theme', 'brainstorm-cafe-podcast-player' ), value: '' },
								{ label: __( 'Light', 'brainstorm-cafe-podcast-player' ), value: 'light' },
								{ label: __( 'Dark', 'brainstorm-cafe-podcast-player' ), value: 'dark' }
							],
							onChange: function ( value ) { setAttributes( { theme: value } ); }
						} ),
						el( SelectControl, {
							label: __( 'Layout', 'brainstorm-cafe-podcast-player' ),
							value: attributes.layout,
							options: [
								{ label: __( 'Use global layout', 'brainstorm-cafe-podcast-player' ), value: '' },
								{ label: __( 'List', 'brainstorm-cafe-podcast-player' ), value: 'list' },
								{ label: __( 'Cards', 'brainstorm-cafe-podcast-player' ), value: 'cards' },
								{ label: __( 'Compact', 'brainstorm-cafe-podcast-player' ), value: 'compact' }
							],
							onChange: function ( value ) { setAttributes( { layout: value } ); }
						} ),
						el( SelectControl, {
							label: __( 'Transparent background', 'brainstorm-cafe-podcast-player' ),
							value: attributes.transparent,
							options: inheritBooleanOptions,
							onChange: function ( value ) { setAttributes( { transparent: value } ); }
						} ),
						el( SelectControl, {
							label: __( 'Sticky shared player', 'brainstorm-cafe-podcast-player' ),
							value: attributes.sticky,
							options: inheritBooleanOptions,
							onChange: function ( value ) { setAttributes( { sticky: value } ); }
						} ),
						el( SelectControl, { label: __( 'Episode sharing', 'brainstorm-cafe-podcast-player' ), value: attributes.sharing, options: inheritBooleanOptions, onChange: function ( value ) { setAttributes( { sharing: value } ); } } ),
						el( SelectControl, { label: __( 'Device media controls', 'brainstorm-cafe-podcast-player' ), value: attributes.mediaControls, options: inheritBooleanOptions, onChange: function ( value ) { setAttributes( { mediaControls: value } ); } } ),
						el( SelectControl, {
							label: __( 'Resume listening on this browser', 'brainstorm-cafe-podcast-player' ),
							help: __( 'Optional browser storage. Positions older than 30 days are ignored and removed on the next save or clear.', 'brainstorm-cafe-podcast-player' ),
							value: attributes.resume,
							options: inheritBooleanOptions,
							onChange: function ( value ) { setAttributes( { resume: value } ); }
						} )
					),
					el( PanelBody, { title: __( 'Custom colors', 'brainstorm-cafe-podcast-player' ), initialOpen: false },
						el( 'p', {}, __( 'Clear a color to use the theme defaults. Text and accent shades adjust for contrast.', 'brainstorm-cafe-podcast-player' ) ),
						el( 'p', {}, __( 'Accent color', 'brainstorm-cafe-podcast-player' ) ),
						el( ColorPalette, { 'aria-label': __( 'Accent color', 'brainstorm-cafe-podcast-player' ), value: attributes.accent || undefined, clearable: true, onChange: function ( value ) { setAttributes( { accent: value || '' } ); } } ),
						el( 'p', {}, __( 'Background color', 'brainstorm-cafe-podcast-player' ) ),
						el( ColorPalette, { 'aria-label': __( 'Background color', 'brainstorm-cafe-podcast-player' ), value: attributes.background || undefined, clearable: true, onChange: function ( value ) { setAttributes( { background: value || '' } ); } } )
					),
					el(
						PanelBody,
						{ title: __( 'Episode browsing', 'brainstorm-cafe-podcast-player' ), initialOpen: false },
						el( TextControl, {
							label: __( 'Episodes shown at once', 'brainstorm-cafe-podcast-player' ),
							help: __( 'Enter 0 to inherit the global setting.', 'brainstorm-cafe-podcast-player' ),
							value: attributes.perPage,
							type: 'number',
							min: 0,
							max: 50,
							onChange: function ( value ) { setAttributes( { perPage: Math.max( 0, Math.min( 50, numberValue( value ) ) ) } ); }
						} ),
						el( TextControl, {
							label: __( 'Episodes available to browse', 'brainstorm-cafe-podcast-player' ),
							help: __( 'Enter 0 to inherit the global setting; maximum 200.', 'brainstorm-cafe-podcast-player' ),
							value: attributes.maxEpisodes,
							type: 'number',
							min: 0,
							max: 200,
							onChange: function ( value ) { setAttributes( { maxEpisodes: Math.max( 0, Math.min( 200, numberValue( value ) ) ) } ); }
						} ),
						el( SelectControl, {
							label: __( 'Episode search', 'brainstorm-cafe-podcast-player' ),
							value: attributes.search,
							options: inheritBooleanOptions,
							onChange: function ( value ) { setAttributes( { search: value } ); }
						} ),
						el( SelectControl, {
							label: __( 'Season filter', 'brainstorm-cafe-podcast-player' ),
							value: attributes.seasonFilter,
							options: inheritBooleanOptions,
							onChange: function ( value ) { setAttributes( { seasonFilter: value } ); }
						} )
					),
					el(
						PanelBody,
						{ title: __( 'Podcasting 2.0', 'brainstorm-cafe-podcast-player' ), initialOpen: false },
						el( SelectControl, {
							label: __( 'Transcript links', 'brainstorm-cafe-podcast-player' ),
							value: attributes.transcripts,
							options: inheritBooleanOptions,
							onChange: function ( value ) { setAttributes( { transcripts: value } ); }
						} ),
						el( SelectControl, {
							label: __( 'On-demand chapters', 'brainstorm-cafe-podcast-player' ),
							value: attributes.chapters,
							options: inheritBooleanOptions,
							onChange: function ( value ) { setAttributes( { chapters: value } ); }
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( Notice, { status: 'info', isDismissible: false }, __( 'This is a live preview of the saved feed. Interactive playback and filtering are available on the published page.', 'brainstorm-cafe-podcast-player' ) ),
					el( ServerSideRender, {
						block: 'brainstorm-cafe/simple-podcast-player',
						attributes: previewAttributes,
						LoadingResponsePlaceholder: function () {
							return el( 'div', { className: 'braicapo-block-loading' }, __( 'Loading podcast preview…', 'brainstorm-cafe-podcast-player' ) );
						}
					} )
				)
			);
		},

		save: function () {
			return null;
		}
	} );
}(
	window.wp.blocks,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.element,
	window.wp.i18n,
	window.wp.serverSideRender
) );
