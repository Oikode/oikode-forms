( function ( blocks, element, components, serverSideRender, blockEditor, i18n ) {
	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;
	var __ = i18n.__;

	blocks.registerBlockType( 'oikode-forms/form', {
		edit: function ( props ) {
			var formId = props.attributes.formId;
			var options = [ { label: __( 'Form wählen…', 'oikode-forms' ), value: 0 } ];
			( window.okfBlockForms || [] ).forEach( function ( f ) {
				options.push( { label: f.title + ' (#' + f.id + ')', value: f.id } );
			} );
			return el(
				'div',
				useBlockProps(),
				el(
					components.SelectControl,
					{
						label: __( 'Formular', 'oikode-forms' ),
						value: formId,
						options: options,
						onChange: function ( v ) { props.setAttributes( { formId: parseInt( v, 10 ) } ); },
					}
				),
				formId
					? el( serverSideRender, { block: 'oikode-forms/form', attributes: props.attributes } )
					: el( 'p', {}, __( 'Bitte ein Formular auswählen.', 'oikode-forms' ) )
			);
		},
		save: function () { return null; },
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.components,
	window.wp.serverSideRender,
	window.wp.blockEditor,
	window.wp.i18n
);
