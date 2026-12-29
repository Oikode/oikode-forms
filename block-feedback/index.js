( function ( blocks, element, components, blockEditor, i18n ) {
	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var useState = element.useState;
	var __ = i18n.__;

	/* Gemeinsame Tab-Leiste „Einstellungen | Design" (gleiches Muster wie
	   in den ChurchTools-Blöcken). */
	function tabBar( activeTab, setActiveTab ) {
		var tabs = [
			{ id: 'einstellungen', label: __( 'Einstellungen', 'oikode-forms' ) },
			{ id: 'design', label: __( 'Design', 'oikode-forms' ) }
		];
		return el( 'div', { style: { display: 'flex', borderBottom: '1px solid #c3c4c7', marginBottom: '16px' } },
			tabs.map( function ( t ) {
				var isActive = activeTab === t.id;
				return el( 'button', {
					key: t.id,
					type: 'button',
					onClick: function () { setActiveTab( t.id ); },
					style: {
						flex: '1', padding: '8px 4px', marginBottom: '-1px', background: 'none',
						border: 'none', borderBottom: '2px solid ' + ( isActive ? '#007cba' : 'transparent' ),
						color: isActive ? '#007cba' : '#50575e', fontSize: '13px',
						fontWeight: isActive ? 600 : 400, cursor: 'pointer'
					}
				}, t.label );
			} )
		);
	}

	blocks.registerBlockType( 'oikode-forms/feedback', {
		edit: function ( props ) {
			var formId = props.attributes.formId;
			var heading = props.attributes.heading;
			var tab = useState( 'einstellungen' );
			var options = [ { label: __( 'Beliebiges Formular (per Token)', 'oikode-forms' ), value: 0 } ];
			( window.okfBlockForms || [] ).forEach( function ( f ) {
				options.push( { label: f.title + ' (#' + f.id + ')', value: f.id } );
			} );

			var einstellungen = el(
				components.PanelBody,
				{ title: __( 'Auswahl', 'oikode-forms' ), initialOpen: true },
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
				)
			);
			var design = el(
				'p',
				{ style: { color: '#646970', fontSize: '12px', margin: '4px 0' } },
				__( 'Keine Design-Optionen – Tabelle/Liste folgt der Form-Einstellung.', 'oikode-forms' )
			);

			return el(
				'div',
				useBlockProps( { style: { border: '1px dashed #a7aaad', borderRadius: '6px', padding: '14px 16px' } } ),
				el(
					InspectorControls,
					{},
					tabBar( tab[0], tab[1] ),
					'einstellungen' === tab[0] ? einstellungen : design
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
