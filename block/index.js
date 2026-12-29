( function ( blocks, element, components, serverSideRender, blockEditor, i18n ) {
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

	blocks.registerBlockType( 'oikode-forms/form', {
		edit: function ( props ) {
			var formId = props.attributes.formId;
			var tab = useState( 'einstellungen' );
			var options = [ { label: __( 'Form wählen…', 'oikode-forms' ), value: 0 } ];
			( window.okfBlockForms || [] ).forEach( function ( f ) {
				options.push( { label: f.title + ' (#' + f.id + ')', value: f.id } );
			} );

			var einstellungen = el(
				components.PanelBody,
				{ title: __( 'Auswahl', 'oikode-forms' ), initialOpen: true },
				el(
					components.SelectControl,
					{
						label: __( 'Formular', 'oikode-forms' ),
						value: formId,
						options: options,
						onChange: function ( v ) { props.setAttributes( { formId: parseInt( v, 10 ) } ); },
					}
				)
			);
			var design = el(
				'p',
				{ style: { color: '#646970', fontSize: '12px', margin: '4px 0' } },
				__( 'Keine Design-Optionen – das Formular übernimmt seine Darstellung aus den Formular-Einstellungen.', 'oikode-forms' )
			);

			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					{},
					tabBar( tab[0], tab[1] ),
					'einstellungen' === tab[0] ? einstellungen : design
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
