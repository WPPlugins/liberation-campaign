( function ( blocks, element, blockEditor, components, serverSideRender, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;

	blocks.registerBlockType( 'liberation-campaign/signup-form', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Form settings', 'liberation-campaign' ) },
						el( components.TextControl, {
							label: __( 'List UID (blank = default list)', 'liberation-campaign' ),
							value: a.list,
							onChange: function ( v ) { set( { list: v } ); }
						} ),
						el( components.TextControl, {
							label: __( 'Title', 'liberation-campaign' ),
							value: a.title,
							onChange: function ( v ) { set( { title: v } ); }
						} ),
						el( components.TextControl, {
							label: __( 'Button text', 'liberation-campaign' ),
							value: a.buttonText,
							onChange: function ( v ) { set( { buttonText: v } ); }
						} ),
						el( components.ToggleControl, {
							label: __( 'Ask for first name', 'liberation-campaign' ),
							checked: a.showName,
							onChange: function ( v ) { set( { showName: v } ); }
						} )
					)
				),
				el( serverSideRender, { block: 'liberation-campaign/signup-form', attributes: a } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender, window.wp.i18n );
