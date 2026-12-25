( function ( blocks, element, components, blockEditor, i18n ) {
	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;
	var __ = i18n.__;

	blocks.registerBlockType( 'oikode-forms/feedback', {
		edit: function ( props ) {
			var formId = props.attributes.formId;
			var heading = props.attributes.heading;
			var options = [ { label: __( 'Beliebiges Formular (per Token)', 'oikode-forms' ), value: 0 } ];
			( window.okfBlockForms || [] ).forEach( function ( f ) {
				options.push( { label: f.title + ' (#' + f.id + ')', value: f.id } );
			} );
			return el(
				'div',
				useBlockProps( { style: { border: '1px dashed #a7aaad', borderRadius: '6px', padding: '14px 16px' } } ),
				el(
					components.SelectControl,
					{
						label: __( 'Formular einschränken (optional)', 'oikode-forms' ),
						value: formId,
						options: options,
						onChange: function ( v ) { props.setAttributes( { formId: parseInt( v, 10 ) } ); },
					}
				),
				el(
					components.TextControl,
					{
						label: __( 'Überschrift (optional)', 'oikode-forms' ),
						value: heading,
						onChange: function ( v ) { props.setAttributes( { heading: v } ); },
					}
				),
				el(
					'p',
					{ style: { color: '#646970', fontSize: '12px', margin: '8px 0 0' } },
					__( 'Rendert die Eingaben des Absenders (Tabelle/Liste lt. Form-Einstellung). Nur sichtbar nach einer Einsendung.', 'oikode-forms' )
				)
			);
		},
		save: function () { return null; },
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.components,
	window.wp.blockEditor,
	window.wp.i18n
);
