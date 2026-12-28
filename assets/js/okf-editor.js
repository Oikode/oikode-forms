/**
 * oikode-forms – Visueller Formular-Editor (Vanilla JS, kein Build).
 * Layout: Tabs (Felder | E-Mails | Einstellungen)
 * Felder-Tab: Palette | Canvas (Seiten → Container → Felder, Drag & Drop) | Inspector
 */
( function () {
	'use strict';

	var data = window.okfEditor;
	var root = document.getElementById( 'okf-editor' );
	if ( ! data || ! root ) {
		return;
	}

	var T   = data.i18n;
	var ST  = data.settingsI18n;
	var TYPES = {};
	data.fieldTypes.forEach( function ( t ) { TYPES[ t.type ] = t; } );

	/* ---------------- State ---------------- */

	var schema = data.schema || {};
	var state = {
		pages:      schema.pages      || [],
		containers: schema.containers || [],
		fields:     schema.fields     || [],
		mail:       schema.mail       || {},
		settings:   schema.settings   || {},
	};
	if ( ! state.pages.length ) {
		var pid = uid( 'p' ), cid = uid( 'c' );
		state.containers.push( { id: cid, title: '', layout: '1', fields: [] } );
		state.pages.push( { id: pid, title: T.page + ' 1', containers: [ cid ] } );
	}
	ensureContainerFields();

	var ui = { tab: 'fields', page: 0, selected: null, viewport: 'desktop' }; // selected = field id
	var dragCtx = null;

	root.addEventListener( 'dragend', function () {
		dragCtx = null;
		clearGhost( root );
		root.querySelectorAll( '.okf-ed-field.is-dragging' ).forEach( function ( n ) { n.classList.remove( 'is-dragging' ); } );
	} );

	function uid( p ) {
		return p + '_' + Math.random().toString( 36 ).slice( 2, 10 );
	}
	function ensureContainerFields() {
		state.containers.forEach( function ( c ) {
			if ( ! Array.isArray( c.fields ) ) { c.fields = []; }
		} );
		state.pages.forEach( function ( p ) {
			if ( ! Array.isArray( p.containers ) ) { p.containers = []; }
		} );
	}
	function fieldById( id ) {
		return state.fields.find( function ( f ) { return f.id === id; } ) || null;
	}
	function containerById( id ) {
		return state.containers.find( function ( c ) { return c.id === id; } ) || null;
	}
	function el( tag, cls, html ) {
		var e = document.createElement( tag );
		if ( cls ) { e.className = cls; }
		if ( html !== undefined ) { e.innerHTML = html; }
		return e;
	}
	function esc( s ) {
		return String( s == null ? '' : s )
			.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}
	function slugify( s ) {
		return String( s || '' ).toLowerCase()
			.replace( /[äÄ]/g, 'ae' ).replace( /[öÖ]/g, 'oe' ).replace( /[üÜ]/g, 'ue' ).replace( /ß/g, 'ss' )
			.replace( /[^a-z0-9]+/g, '_' ).replace( /^_+|_+$/g, '' ) || 'field';
	}
	function uniqueName( base ) {
		var names = state.fields.map( function ( f ) { return f.name; } );
		var n = base, i = 2;
		while ( names.indexOf( n ) !== -1 ) { n = base + '_' + i++; }
		return n;
	}
	function inputFields() {
		return state.fields.filter( function ( f ) {
			var t = TYPES[ f.type ];
			return t && t.is_input;
		} );
	}

	/* ---------------- Save ---------------- */

	document.getElementById( 'okf-editor-form' ).addEventListener( 'submit', function () {
		var clean = JSON.parse( JSON.stringify( state, function ( k, v ) {
			return 0 === k.indexOf( '__' ) ? undefined : v;
		} ) );
		document.getElementById( 'okf-schema-input' ).value = JSON.stringify( clean );
	} );

	/* ---------------- Rendering ---------------- */

	function render() {
		root.innerHTML = '';
		root.appendChild( renderTabs() );
		var body = el( 'div', 'okf-ed-body' );
		if ( ui.tab === 'fields' ) {
			body.appendChild( renderCanvas() );
			var side = el( 'aside', 'okf-ed-sidebar' );
			side.appendChild( renderPalette() );
			body.appendChild( side );
		} else {
			body.appendChild( renderSettingsTab() );
		}
		// Settings-Modal aktualisieren bzw. schließen, wenn das Feld weg ist.
		if ( 'fields' !== ui.tab || ! ui.selected || ! fieldById( ui.selected ) ) {
			closeInspector();
		} else if ( inspModal ) {
			showInspector();
		}
		root.appendChild( body );
		schedulePreviews();
	}

	function renderTabs() {
		var tabs = el( 'div', 'okf-ed-tabs' );
		[ [ 'fields', T.fields ], [ 'settings', T.settings ] ].forEach( function ( t ) {
			var b = el( 'button', 'okf-ed-tab' + ( ui.tab === t[0] ? ' is-active' : '' ), esc( t[1] ) );
			b.type = 'button';
			b.addEventListener( 'click', function () { ui.tab = t[0]; ui.selected = null; render(); } );
			tabs.appendChild( b );
		} );
		return tabs;
	}

	/* ---- Palette ---- */

	function renderPalette() {
		var box = el( 'div', 'okf-ed-side-palette' );
		var groups = { input: [], choice: [], layout: [] };
		data.fieldTypes.forEach( function ( t ) { ( groups[ t.group ] || groups.input ).push( t ); } );
		var first = true;
		Object.keys( groups ).forEach( function ( g ) {
			if ( ! groups[ g ].length ) { return; }
			var det = el( 'details', 'okf-ed-sec' );
			if ( first ) { det.open = true; first = false; }
			var sum = el( 'summary', '', esc( T[ 'group_' + g ] || g ) + ' <span class="okf-ed-pcount">' + groups[ g ].length + '</span>' );
			det.appendChild( sum );
			// Accordion: nur eine Sektion offen.
			sum.addEventListener( 'click', function () {
				setTimeout( function () {
					if ( det.open ) {
						box.querySelectorAll( 'details.okf-ed-sec' ).forEach( function ( d ) {
							if ( d !== det ) { d.open = false; }
						} );
					}
				} );
			} );
			var grid = el( 'div', 'okf-ed-tiles' );
			groups[ g ].forEach( function ( t ) {
				var item = el( 'div', 'okf-ed-tile',
					'<span class="dashicons ' + esc( t.icon ) + '"></span><span class="okf-ed-tile-label">' + esc( t.label ) + '</span>' );
				item.draggable = true;
				item.dataset.type = t.type;
				item.title = t.label;
				item.addEventListener( 'click', function () { addField( t.type ); } );
				item.addEventListener( 'dragstart', function ( ev ) {
					dragCtx = { kind: 'new', type: t.type, label: t.label };
					ev.dataTransfer.setData( 'text/plain', 'okf:' + t.type );
					ev.dataTransfer.effectAllowed = 'copy';
				} );
				grid.appendChild( item );
			} );
			det.appendChild( grid );
			box.appendChild( det );
		} );
		return box;
	}

	/* ---- Canvas ---- */

	function renderCanvas() {
		var cv = el( 'div', 'okf-ed-canvas' + ( 'mobile' === ui.viewport ? ' is-mobile' : '' ) );

		// Eigene Drags abfangen: verhindert, dass der Browser den
		// text/plain-Payload ("okf:<type>") in Inputs einfügt.
		cv.addEventListener( 'dragover', function ( ev ) {
			if ( dragCtx ) { ev.preventDefault(); }
		} );
		cv.addEventListener( 'drop', function ( ev ) {
			if ( ! dragCtx ) { return; }
			ev.preventDefault();
			if ( ev.target.closest( '.okf-ed-flist' ) ) { return; } // Liste handhabt ihren Drop selbst
			dropInto( currentContainer(), dragCtx, null ); // freie Fläche → Container-Ende
			dragCtx = null;
		} );

		// Seiten-Tabs
		var ptabs = el( 'div', 'okf-ed-ptabs' );
		state.pages.forEach( function ( p, i ) {
			var t = el( 'button', 'okf-ed-ptab' + ( i === ui.page ? ' is-active' : '' ), esc( p.title || T.page + ' ' + ( i + 1 ) ) );
			t.type = 'button';
			t.addEventListener( 'click', function () { ui.page = i; render(); } );
			t.addEventListener( 'dblclick', function () { renamePage( p ); } );
			ptabs.appendChild( t );
		} );
		var add = el( 'button', 'okf-ed-ptab okf-ed-ptab-add', '+ ' + esc( T.addPage ) );
		add.type = 'button';
		add.addEventListener( 'click', function () {
			var cid = uid( 'c' );
			state.containers.push( { id: cid, title: '', layout: '1', fields: [] } );
			state.pages.push( { id: uid( 'p' ), title: T.page + ' ' + ( state.pages.length + 1 ), containers: [ cid ] } );
			ui.page = state.pages.length - 1;
			render();
		} );
		ptabs.appendChild( add );

		// Viewport-Umschalter (Desktop/Mobile-Breite der Feld-Vorschauen)
		var vtools = el( 'span', 'okf-ed-vtools' );
		[ 'desktop', 'mobile' ].forEach( function ( v ) {
			var vb = el( 'button', 'okf-ed-mini' + ( ui.viewport === v ? ' is-active' : '' ),
				'<span class="dashicons dashicons-' + ( 'desktop' === v ? 'desktop' : 'smartphone' ) + '"></span>' );
			vb.type = 'button';
			vb.title = T[ v ] || v;
			vb.addEventListener( 'click', function () { ui.viewport = v; render(); } );
			vtools.appendChild( vb );
		} );
		ptabs.appendChild( vtools );
		cv.appendChild( ptabs );

		var page = state.pages[ ui.page ];
		if ( ! page ) { return cv; }

		// Seiten-Kopf: Titel + Löschen
		var phead = el( 'div', 'okf-ed-page-head' );
		var pin = el( 'input', 'okf-ed-page-title' );
		pin.type = 'text'; pin.value = page.title || ''; pin.placeholder = T.page + ' ' + ( ui.page + 1 );
		pin.addEventListener( 'input', function () { page.title = pin.value; } );
		phead.appendChild( pin );
		if ( state.pages.length > 1 ) {
			var del = el( 'button', 'okf-ed-mini danger', esc( T.delete ) );
			del.type = 'button';
			del.addEventListener( 'click', function () {
				if ( ! confirm( T.confirmDelete ) ) { return; }
				removePage( ui.page );
			} );
			phead.appendChild( del );
		}
		cv.appendChild( phead );

		// Container
		page.containers.forEach( function ( cid ) {
			var c = containerById( cid );
			if ( c ) { cv.appendChild( renderContainer( page, c ) ); }
		} );

		var addC = el( 'button', 'okf-ed-addc', '+ ' + esc( T.addContainer ) );
		addC.type = 'button';
		addC.addEventListener( 'click', function () {
			var cid = uid( 'c' );
			state.containers.push( { id: cid, title: '', layout: '1', fields: [] } );
			page.containers.push( cid );
			render();
		} );
		cv.appendChild( addC );

		return cv;
	}

	function renderContainer( page, c ) {
		var box = el( 'div', 'okf-ed-container' );
		box.dataset.cid = c.id;

		var head = el( 'div', 'okf-ed-chead' );
		var ct = el( 'input', 'okf-ed-ctitle' );
		ct.type = 'text'; ct.value = c.title || ''; ct.placeholder = T.section;
		ct.addEventListener( 'input', function () { c.title = ct.value; } );
		head.appendChild( ct );

		var lay = el( 'span', 'okf-ed-layout' );
		[ '1', '2', '3' ].forEach( function ( n ) {
			var b = el( 'button', 'okf-ed-mini' + ( c.layout === n ? ' is-active' : '' ), n );
			b.type = 'button'; b.title = n + ' ' + T.columns;
			b.addEventListener( 'click', function () { c.layout = n; render(); } );
			lay.appendChild( b );
		} );
		head.appendChild( lay );

		var delC = el( 'button', 'okf-ed-mini danger', '×' );
		delC.type = 'button'; delC.title = T.delete;
		delC.addEventListener( 'click', function () {
			if ( ! confirm( T.confirmDelete ) ) { return; }
			removeContainer( page, c );
		} );
		head.appendChild( delC );
		box.appendChild( head );

		// Feldliste (Dropzone) — Spaltenlayout live gespiegelt
		var list = el( 'div', 'okf-ed-flist lay-' + ( c.layout || '1' ) );
		list.dataset.cid = c.id;
		list.addEventListener( 'dragover', function ( ev ) {
			if ( ! dragCtx ) { return; }
			ev.preventDefault();
			list.classList.add( 'is-over' );
			placeGhost( list, ev.clientY );
		} );
		list.addEventListener( 'dragleave', function ( ev ) {
			if ( ! list.contains( ev.relatedTarget ) ) {
				list.classList.remove( 'is-over' );
				clearGhost( list );
			}
		} );
		list.addEventListener( 'drop', function ( ev ) {
			ev.preventDefault();
			list.classList.remove( 'is-over' );
			var ghost = list.querySelector( '.okf-ed-ghost' );
			var next  = ghost ? ghost.nextElementSibling : null;
			while ( next && ! next.classList.contains( 'okf-ed-field' ) ) { next = next.nextElementSibling; }
			dropInto( c, dragCtx, next ? next.dataset.fid : null );
			clearGhost( list );
			dragCtx = null;
		} );

		( c.fields || [] ).forEach( function ( fid ) {
			var f = fieldById( fid );
			if ( f ) { list.appendChild( renderFieldItem( c, f ) ); }
		} );
		if ( ! ( c.fields || [] ).length ) {
			list.appendChild( el( 'div', 'okf-ed-drop', esc( T.dropHere ) ) );
		}
		box.appendChild( list );
		return box;
	}

	function moveField( c, f, dir ) {
		var i = c.fields.indexOf( f.id );
		var j = i + dir;
		if ( i === -1 || j < 0 || j >= c.fields.length ) { return; }
		c.fields.splice( i, 1 );
		c.fields.splice( j, 0, f.id );
		render();
	}

	function buildTools( c, f ) {
		var bar = el( 'div', 'okf-ed-tools' );
		[
			[ 'dashicons-arrow-up-alt2',   T.moveUp || 'Up',          function () { moveField( c, f, -1 ); } ],
			[ 'dashicons-arrow-down-alt2', T.moveDown || 'Down',      function () { moveField( c, f, 1 ); } ],
			[ 'dashicons-admin-page',      T.duplicate || 'Duplicate', function () { duplicateField( c, f ); } ],
			[ 'dashicons-trash',           T.delete || 'Delete',      function () { removeField( c, f.id ); } ],
			[ 'dashicons-admin-generic',   T.inspector || 'Settings', function () { showInspector(); } ]
		].forEach( function ( def ) {
			var btn = el( 'button', 'okf-ed-tool', '<span class="dashicons ' + def[ 0 ] + '"></span>' );
			btn.type = 'button';
			btn.title = def[ 1 ];
			btn.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); def[ 2 ](); } );
			bar.appendChild( btn );
		} );
		return bar;
	}

	function renderFieldItem( c, f ) {
		var t = TYPES[ f.type ] || { label: f.type, icon: 'dashicons-admin-generic' };
		var item = el( 'div', 'okf-ed-field okf-w-' + ( f.width || 'full' ) + ( ui.selected === f.id ? ' is-selected' : '' ) );
		item.dataset.fid = f.id;
		item.draggable = true;

		var head = el( 'div', 'okf-ed-frow' );
		var handle = el( 'span', 'dashicons dashicons-move okf-ed-handle' );
		head.appendChild( handle );
		head.appendChild( el( 'span', 'dashicons ' + t.icon + ' okf-ed-ficon' ) );

		// Inline-Editing: Überschriften/Absätze bearbeiten content, Rest label.
		var inlineKey = ( 'heading' === f.type || 'paragraph' === f.type || 'html' === f.type ) ? 'content' : 'label';
		var lbl = el( 'input', 'okf-ed-inline' );
		lbl.type = 'text';
		lbl.value = f[ inlineKey ] || f.checkbox_label || '';
		lbl.placeholder = t.label;
		lbl.addEventListener( 'input', function () {
			f[ inlineKey ] = lbl.value;
			if ( 'label' === inlineKey && ! f.__nameTouched ) { f.name = uniqueName( slugify( lbl.value ) ); }
			schedulePreviews();
		} );
		lbl.addEventListener( 'keydown', function ( ev ) { ev.stopPropagation(); } );
		lbl.addEventListener( 'click', function ( ev ) { ev.stopPropagation(); selectField( f.id ); } );
		head.appendChild( lbl );
		if ( f.required ) { head.appendChild( el( 'b', 'okf-req', '*' ) ); }
		if ( f.conditions && f.conditions.length ) { head.appendChild( el( 'span', 'okf-ed-cond', '⚡' ) ).title = T.conds; }
		head.appendChild( el( 'span', 'okf-ed-ftype', esc( t.label ) ) );
		item.appendChild( head );

		// Schwebende Toolbar am selektierten Feld (avn-Stil).
		if ( ui.selected === f.id ) {
			item.appendChild( buildTools( c, f ) );
		}

		// Live-Vorschau des echten Felds (serverseitig gerendert).
		var live = el( 'div', 'okf-ed-live' );
		live.dataset.fid = f.id;
		item.appendChild( live );

		item.addEventListener( 'click', function () { selectField( f.id ); } );
		item.addEventListener( 'dragstart', function ( ev ) {
			dragCtx = { kind: 'move', fid: f.id, from: c.id, label: f.label || t.label };
			ev.dataTransfer.setData( 'text/plain', 'okf:move' );
			ev.dataTransfer.effectAllowed = 'move';
			item.classList.add( 'is-dragging' );
		} );
		return item;
	}

	/* ---- Live-Previews (AJAX → PHP-Renderer) ---- */

	var pvTimer = null;
	function schedulePreviews() {
		clearTimeout( pvTimer );
		pvTimer = setTimeout( refreshPreviews, 250 );
	}
	function refreshPreviews() {
		if ( 'fields' !== ui.tab ) { return; }
		var fd = new FormData();
		fd.append( 'action', 'okf_render_fields' );
		fd.append( 'nonce', data.nonce );
		fd.append( 'fields', JSON.stringify( state.fields ) );
		fetch( data.ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( ! res.success ) { return; }
				var map = res.data.fields || {};
				root.querySelectorAll( '.okf-ed-live' ).forEach( function ( box ) {
					var html = map[ box.dataset.fid ] || '';
					// Kein Reflow nötig, wenn unverändert.
					if ( box.dataset.html === html ) { return; }
					box.dataset.html = html;
					box.innerHTML = html;
					// Bedienelemente in der Vorschau deaktivieren.
					box.querySelectorAll( 'input, select, textarea, button' ).forEach( function ( i ) {
						i.disabled = true;
						i.tabIndex = -1;
					} );
				} );
			} );
	}

	/* ---- Drop-Ghost: zeigt live die Einfügeposition ---- */

	function placeGhost( list, clientY ) {
		var ghost = list.querySelector( '.okf-ed-ghost' );
		if ( ! ghost ) {
			ghost = el( 'div', 'okf-ed-ghost' );
		}
		ghost.textContent = ( dragCtx && dragCtx.label ) || '';
		var before = null;
		Array.prototype.forEach.call( list.querySelectorAll( '.okf-ed-field:not(.is-dragging)' ), function ( card ) {
			if ( null === before && clientY < card.getBoundingClientRect().top + card.offsetHeight / 2 ) {
				before = card;
			}
		} );
		list.insertBefore( ghost, before );
	}

	function clearGhost( scope ) {
		( scope || root ).querySelectorAll( '.okf-ed-ghost' ).forEach( function ( g ) { g.remove(); } );
		( scope || root ).querySelectorAll( '.okf-ed-flist.is-over' ).forEach( function ( l ) { l.classList.remove( 'is-over' ); } );
	}

	/* ---- State-Operationen ---- */

	// Selektieren ohne Voll-Render (Fokus im Inline-Input behalten):
	// Markierung + Toolbar + Settings-Modal gezielt aktualisieren.
	function selectField( fid ) {
		ui.selected = fid;
		root.querySelectorAll( '.okf-ed-tools' ).forEach( function ( t ) { t.remove(); } );
		root.querySelectorAll( '.okf-ed-field' ).forEach( function ( n ) {
			var on = n.dataset.fid === fid;
			n.classList.toggle( 'is-selected', on );
			if ( on ) {
				var f = fieldById( fid );
				var c = f ? containerById( f.container ) : null;
				if ( f && c ) { n.appendChild( buildTools( c, f ) ); }
			}
		} );
		closeInspector();
	}

	/* ---- Settings-Modal (Feld-Settings als Popup statt Sidebar) ---- */

	var inspModal = null;
	function closeInspector() {
		if ( inspModal ) { inspModal.remove(); inspModal = null; }
	}
	function deselectField() {
		ui.selected = null;
		closeInspector();
		root.querySelectorAll( '.okf-ed-field.is-selected' ).forEach( function ( n ) { n.classList.remove( 'is-selected' ); } );
		root.querySelectorAll( '.okf-ed-tools' ).forEach( function ( t ) { t.remove(); } );
	}
	function showInspector() {
		var f = ui.selected ? fieldById( ui.selected ) : null;
		if ( ! f ) { closeInspector(); return; }
		if ( ! inspModal ) {
			inspModal = el( 'div', 'okf-ed-modal' );
			var card = el( 'div', 'okf-ed-modal-card' );
			var head = el( 'div', 'okf-ed-modal-head' );
			head.appendChild( el( 'span', 'okf-ed-modal-title' ) );
			var x = el( 'button', 'okf-ed-mini danger', '×' );
			x.type = 'button';
			x.addEventListener( 'click', deselectField );
			head.appendChild( x );
			card.appendChild( head );
			card.appendChild( el( 'div', 'okf-ed-modal-body' ) );
			var foot = el( 'div', 'okf-ed-modal-foot' );
			var close = el( 'button', 'ok-btn ok-btn-secondary', esc( T.close || 'Close' ) );
			close.type = 'button';
			close.addEventListener( 'click', deselectField );
			foot.appendChild( close );
			card.appendChild( foot );
			inspModal.appendChild( card );
			inspModal.addEventListener( 'click', function ( ev ) {
				if ( ev.target === inspModal ) { deselectField(); }
			} );
			document.addEventListener( 'keydown', function ( ev ) {
				if ( 'Escape' === ev.key && inspModal ) { deselectField(); }
			} );
			document.body.appendChild( inspModal );
		}
		var t = TYPES[ f.type ] || { label: f.type };
		inspModal.querySelector( '.okf-ed-modal-title' ).textContent =
			( T.inspector || 'Field settings' ) + ' — ' + ( f.label || t.label );
		var bodyEl = inspModal.querySelector( '.okf-ed-modal-body' );
		bodyEl.innerHTML = '';
		bodyEl.appendChild( renderInspectorBody( f ) );
	}

	function addField( type, container, beforeId ) {
		var t = TYPES[ type ];
		if ( ! t ) { return; }
		var f = { id: uid( 'f' ), type: type, label: t.label, name: '', required: false, width: 'full', conditions: [] };
		if ( t.is_input ) { f.name = uniqueName( slugify( t.label ) ); }
		var c = container || currentContainer();
		f.container = c ? c.id : '';
		if ( ! c ) { return; }
		var idx = beforeId ? c.fields.indexOf( beforeId ) : -1;
		if ( idx === -1 ) { c.fields.push( f.id ); } else { c.fields.splice( idx, 0, f.id ); }
		state.fields.push( f );
		ui.selected = f.id;
		render();
	}

	function currentContainer() {
		var page = state.pages[ ui.page ];
		if ( ! page ) { return null; }
		var cid = page.containers[ page.containers.length - 1 ];
		return containerById( cid );
	}

	function dropInto( c, ctx, beforeId ) {
		if ( ! ctx ) { return; }
		if ( ctx.kind === 'new' ) {
			addField( ctx.type, c, beforeId );
			return;
		}
		// move
		var from = containerById( ctx.from );
		if ( from ) {
			var i = from.fields.indexOf( ctx.fid );
			if ( i !== -1 ) { from.fields.splice( i, 1 ); }
		}
		var idx = beforeId ? c.fields.indexOf( beforeId ) : -1;
		if ( idx === -1 ) { c.fields.push( ctx.fid ); } else { c.fields.splice( idx, 0, ctx.fid ); }
		var f = fieldById( ctx.fid );
		if ( f ) { f.container = c.id; }
		render();
	}

	function removeField( c, fid ) {
		var i = c.fields.indexOf( fid );
		if ( i !== -1 ) { c.fields.splice( i, 1 ); }
		state.fields = state.fields.filter( function ( f ) { return f.id !== fid; } );
		if ( ui.selected === fid ) { ui.selected = null; }
		render();
	}

	function duplicateField( c, f ) {
		var copy = JSON.parse( JSON.stringify( f ) );
		copy.id = uid( 'f' );
		copy.label = ( f.label || f.type ) + ' (2)';
		if ( copy.name ) { copy.name = uniqueName( copy.name ); }
		state.fields.push( copy );
		var i = c.fields.indexOf( f.id );
		c.fields.splice( i + 1, 0, copy.id );
		render();
	}

	function removeContainer( page, c ) {
		( c.fields || [] ).forEach( function ( fid ) {
			state.fields = state.fields.filter( function ( f ) { return f.id !== fid; } );
		} );
		state.containers = state.containers.filter( function ( x ) { return x.id !== c.id; } );
		page.containers = page.containers.filter( function ( id ) { return id !== c.id; } );
		if ( ! page.containers.length ) {
			var cid = uid( 'c' );
			state.containers.push( { id: cid, title: '', layout: '1', fields: [] } );
			page.containers.push( cid );
		}
		render();
	}

	function removePage( idx ) {
		var page = state.pages[ idx ];
		( page.containers || [] ).forEach( function ( cid ) {
			var c = containerById( cid );
			if ( c ) { removeContainerSilent( c ); }
		} );
		state.pages.splice( idx, 1 );
		ui.page = Math.max( 0, idx - 1 );
		render();
	}

	function removeContainerSilent( c ) {
		( c.fields || [] ).forEach( function ( fid ) {
			state.fields = state.fields.filter( function ( f ) { return f.id !== fid; } );
		} );
		state.containers = state.containers.filter( function ( x ) { return x.id !== c.id; } );
	}

	function renamePage( p ) {
		var t = prompt( T.page, p.title );
		if ( t !== null ) { p.title = t; render(); }
	}

	/* ---- Inspector ---- */

	function renderInspectorBody( f ) {
		var body = el( 'div', 'okf-ed-insp-body' );
		var t = TYPES[ f.type ] || { settings: [] };
		( t.settings || [] ).forEach( function ( key ) {
			if ( key === 'conditions' ) { body.appendChild( renderConds( f ) ); return; }
			body.appendChild( renderProp( f, key ) );
		} );
		return body;
	}

	function propWrap( key, input ) {
		var w = el( 'div', 'okf-ed-prop' );
		w.appendChild( el( 'label', 'okf-ed-plabel', esc( ST[ key ] || key ) ) );
		w.appendChild( input );
		return w;
	}

	function renderProp( f, key ) {
		var input;
		if ( 'required' === key || 'multiple' === key ) {
			input = el( 'input' );
			input.type = 'checkbox';
			input.checked = !! f[ key ];
			input.addEventListener( 'change', function () { f[ key ] = input.checked; render(); schedulePreviews(); } );
			return propWrap( key, input );
		}
		if ( 'width' === key ) {
			input = el( 'select' );
			[ [ 'full', ST.width_full ], [ 'half', ST.width_half ], [ 'third', ST.width_third ] ].forEach( function ( o ) {
				var op = el( 'option', '', esc( o[1] ) );
				op.value = o[0];
				if ( ( f.width || 'full' ) === o[0] ) { op.selected = true; }
				input.appendChild( op );
			} );
			input.addEventListener( 'change', function () { f.width = input.value; render(); } );
			return propWrap( key, input );
		}
		if ( 'nl_group' === key ) {
			input = el( 'select' );
			var nl0 = el( 'option', '', esc( ( data.nlGroups && data.nlGroups.length ) ? '— automatic / per-subscriber choice —' : '— no groups available —' ) );
			nl0.value = '';
			input.appendChild( nl0 );
			( data.nlGroups || [] ).forEach( function ( g ) {
				var op = el( 'option', '', esc( g.name ) );
				op.value = g.id;
				if ( String( f.nl_group || '' ) === String( g.id ) ) { op.selected = true; }
				input.appendChild( op );
			} );
			input.addEventListener( 'change', function () { f.nl_group = input.value ? parseInt( input.value, 10 ) : 0; } );
			return propWrap( key, input );
		}
		if ( 'level' === key ) {
			input = el( 'select' );
			[ 'h2', 'h3', 'h4' ].forEach( function ( lv ) {
				var op = el( 'option', '', lv.toUpperCase() );
				op.value = lv;
				if ( ( f.level || 'h3' ) === lv ) { op.selected = true; }
				input.appendChild( op );
			} );
			input.addEventListener( 'change', function () { f.level = input.value; } );
			return propWrap( key, input );
		}
		if ( 'options' === key || 'content' === key ) {
			input = el( 'textarea' );
			input.rows = 'options' === key ? 4 : 6;
			input.value = Array.isArray( f[ key ] ) ? f[ key ].join( '\n' ) : ( f[ key ] || '' );
			input.addEventListener( 'input', function () {
				f[ key ] = 'options' === key
					? input.value.split( '\n' ).map( function ( s ) { return s.trim(); } ).filter( Boolean )
					: input.value;
				schedulePreviews();
			} );
			return propWrap( key, input );
		}
		input = el( 'input' );
		input.type = ( 'min' === key || 'max' === key || 'step' === key || 'rows' === key ) ? 'number' : 'text';
		input.step = 'step' === key ? 'any' : '1';
		input.value = f[ key ] != null ? f[ key ] : '';
		input.addEventListener( 'input', function () { f[ key ] = input.value; schedulePreviews(); } );
		if ( 'label' === key ) {
			input.addEventListener( 'change', function () {
				if ( ! f.__nameTouched ) { f.name = uniqueName( slugify( input.value ) ); }
			} );
		}
		if ( 'name' === key ) {
			input.addEventListener( 'input', function () { f.__nameTouched = true; f.name = slugify( input.value ); } );
		}
		return propWrap( key, input );
	}

	/* ---- Conditions ---- */

	function renderConds( f ) {
		var box = el( 'div', 'okf-ed-conds' );
		box.appendChild( el( 'div', 'okf-ed-plabel', esc( T.conds ) ) );
		box.appendChild( el( 'p', 'okf-ed-cond-hint', esc( T.condShowIf ) ) );
		if ( ! Array.isArray( f.conditions ) ) { f.conditions = []; }

		var fields = inputFields().filter( function ( x ) { return x.id !== f.id; } );
		f.conditions.forEach( function ( c, i ) {
			var row = el( 'div', 'okf-ed-cond' );

			var fs = el( 'select' );
			var none = el( 'option', '', esc( T.chooseField ) ); none.value = '';
			fs.appendChild( none );
			fields.forEach( function ( x ) {
				var op = el( 'option', '', esc( x.label || x.name ) );
				op.value = x.name;
				if ( c.field === x.name ) { op.selected = true; }
				fs.appendChild( op );
			} );
			fs.value = c.field || '';
			fs.addEventListener( 'change', function () { c.field = fs.value; } );
			row.appendChild( fs );

			var os = el( 'select' );
			[ [ 'eq', T.op_eq ], [ 'neq', T.op_neq ], [ 'contains', T.op_contains ], [ 'empty', T.op_empty ], [ 'not_empty', T.op_not_empty ] ].forEach( function ( o ) {
				var op = el( 'option', '', esc( o[1] ) );
				op.value = o[0];
				if ( ( c.op || 'eq' ) === o[0] ) { op.selected = true; }
				os.appendChild( op );
			} );
			os.addEventListener( 'change', function () {
				c.op = os.value;
				row.querySelector( '.okf-ed-cval' ).style.display = ( 'empty' === c.op || 'not_empty' === c.op ) ? 'none' : '';
			} );
			row.appendChild( os );

			var val = el( 'input', 'okf-ed-cval' );
			val.type = 'text'; val.placeholder = T.value; val.value = c.value || '';
			if ( 'empty' === ( c.op || 'eq' ) || 'not_empty' === ( c.op || 'eq' ) ) { val.style.display = 'none'; }
			val.addEventListener( 'input', function () { c.value = val.value; } );
			row.appendChild( val );

			var rm = el( 'button', 'okf-ed-mini danger', '×' );
			rm.type = 'button';
			rm.addEventListener( 'click', function () { f.conditions.splice( i, 1 ); render(); } );
			row.appendChild( rm );
			box.appendChild( row );
		} );

		var add = el( 'button', 'okf-ed-mini', '+ ' + esc( T.condAdd ) );
		add.type = 'button';
		add.disabled = ! fields.length;
		add.addEventListener( 'click', function () {
			f.conditions.push( { field: fields[0] ? fields[0].name : '', op: 'eq', value: '' } );
			render();
		} );
		box.appendChild( add );
		return box;
	}

	/* ---- Mail-Tab ---- */

	function mailNotifPanel() {
		var m = state.mail, s = state.settings;
		var notif = el( 'div', 'okf-ed-panel' );
		notif.appendChild( el( 'h3', '', esc( T.mailsNotif || 'Benachrichtigung (Admin)' ) ) );
		notif.appendChild( checkRow( s, 'send_notification', 'Benachrichtigung senden' ) );
		notif.appendChild( textRow( m, 'notification_to', 'Empfänger (E-Mail oder {feldname})' ) );
		notif.appendChild( textRow( m, 'notification_subject', 'Betreff' ) );
		notif.appendChild( areaRow( m, 'notification_body', 'Text (leer = alle Felder)' ) );
		notif.appendChild( attachRow( m, 'attachments' ) );
		return notif;
	}

	function mailRoutingPanel() {
		var m = state.mail;
		var rout = el( 'div', 'okf-ed-panel' );

		// Empfänger-Routing: Auswahlfeld → Option → E-Mail
		rout.appendChild( el( 'h3', '', 'Empfänger-Routing' ) );
		rout.appendChild( el( 'p', 'okf-ed-cond-hint', 'Leitet die Benachrichtigung je nach Auswahl an unterschiedliche Empfänger (hat Vorrang vor dem Empfänger-Feld oben).' ) );
		if ( ! m.routing ) { m.routing = { field: '', map: {} }; }
		if ( ! m.routing.map ) { m.routing.map = {}; }

		var choiceFields = inputFields().filter( function ( x ) { return 'select' === x.type || 'radio' === x.type || 'hidden' === x.type; } );
		var rfs = el( 'select' );
		rfs.appendChild( el( 'option', '', '— kein Routing —' ) );
		choiceFields.forEach( function ( x ) {
			var op = el( 'option', '', esc( x.label || x.name ) );
			op.value = x.name;
			if ( m.routing.field === x.name ) { op.selected = true; }
			rfs.appendChild( op );
		} );
		rout.appendChild( propWrap2( 'Abhängig von Feld', rfs ) );
		var mapWrap = el( 'div', 'okf-ed-rmap' );
		rout.appendChild( mapWrap );

		function renderRoutingMap() {
			mapWrap.innerHTML = '';
			var f = choiceFields.find( function ( x ) { return x.name === m.routing.field; } );
			if ( ! f ) { return; }
			if ( 'hidden' === f.type ) {
				// Hidden-Feld: Varianten kommen aus v_<feld>-Shortcode-Presets,
				// nicht aus Optionen → freie Schlüssel/E-Mail-Paare.
				var pairs = Object.keys( m.routing.map ).map( function ( k ) { return [ k, m.routing.map[ k ] ]; } );
				if ( ! pairs.length ) { pairs.push( [ '', '' ] ); }
				var rowsWrap = el( 'div' );
				mapWrap.appendChild( rowsWrap );
				var syncMap = function () {
					var nm = {};
					pairs.forEach( function ( p ) { if ( p[0] ) { nm[ p[0] ] = p[1]; } } );
					m.routing.map = nm;
				};
				var renderPairs = function () {
					rowsWrap.innerHTML = '';
					pairs.forEach( function ( pair, i ) {
						var row = el( 'div', 'okf-ed-rrow' );
						var ki = el( 'input' ); ki.type = 'text'; ki.placeholder = 'Variante (v_' + f.name + '-Wert)'; ki.value = pair[0];
						var vi = el( 'input' ); vi.type = 'email'; vi.placeholder = 'empfaenger@example.org'; vi.value = pair[1];
						var rm = el( 'button', 'okf-ed-mini danger', '×' ); rm.type = 'button';
						ki.addEventListener( 'input', function () { pair[0] = ki.value; syncMap(); } );
						vi.addEventListener( 'input', function () { pair[1] = vi.value; syncMap(); } );
						rm.addEventListener( 'click', function () { pairs.splice( i, 1 ); syncMap(); renderPairs(); } );
						row.appendChild( ki ); row.appendChild( vi ); row.appendChild( rm );
						rowsWrap.appendChild( row );
					} );
				};
				renderPairs();
				var add = el( 'button', 'okf-ed-mini', '+ Variante' ); add.type = 'button';
				add.addEventListener( 'click', function () { pairs.push( [ '', '' ] ); renderPairs(); } );
				mapWrap.appendChild( add );
				mapWrap.appendChild( el( 'p', 'okf-ed-cond-hint', 'Schlüssel = Wert aus [okf_form … v_' + f.name + '="Schlüssel"]. Leere/unbekannte Werte fallen auf den Standard-Empfänger zurück.' ) );
				return;
			}
			( f.options || [] ).forEach( function ( opt ) {
				var row = el( 'div', 'okf-ed-rrow' );
				row.appendChild( el( 'span', 'okf-ed-ropt', esc( opt ) ) );
				var inp = el( 'input' );
				inp.type = 'email'; inp.placeholder = 'empfaenger@example.org';
				inp.value = m.routing.map[ opt ] || '';
				inp.addEventListener( 'input', function () { m.routing.map[ opt ] = inp.value; } );
				row.appendChild( inp );
				mapWrap.appendChild( row );
			} );
			var hint = el( 'p', 'okf-ed-cond-hint', 'Leere Optionen fallen auf den Standard-Empfänger zurück.' );
			mapWrap.appendChild( hint );
		}
		rfs.addEventListener( 'change', function () { m.routing.field = rfs.value; renderRoutingMap(); } );
		renderRoutingMap();
		return rout;
	}

	function mailConfirmPanel() {
		var m = state.mail, s = state.settings;
		var conf = el( 'div', 'okf-ed-panel' );
		conf.appendChild( el( 'h3', '', 'Bestätigung (Absender)' ) );
		conf.appendChild( checkRow( s, 'send_confirmation', 'Bestätigungsmail senden' ) );
		var fs = el( 'select' );
		var emFields = inputFields().filter( function ( x ) { return 'email' === x.type; } );
		fs.appendChild( el( 'option', '', '—' ) );
		emFields.forEach( function ( x ) {
			var op = el( 'option', '', esc( x.label || x.name ) );
			op.value = x.name;
			if ( m.confirm_to_field === x.name ) { op.selected = true; }
			fs.appendChild( op );
		} );
		fs.addEventListener( 'change', function () { m.confirm_to_field = fs.value; m.confirm_enabled = !! fs.value; } );
		conf.appendChild( propWrap2( 'An E-Mail-Feld', fs ) );
		conf.appendChild( textRow( m, 'confirm_subject', 'Betreff' ) );
		conf.appendChild( areaRow( m, 'confirm_body', 'Text ({name}, {topic}, …)' ) );
		conf.appendChild( attachRow( m, 'confirm_attachments' ) );
		return conf;
	}

	function propWrap2( label, input ) {
		var w = el( 'div', 'okf-ed-prop' );
		w.appendChild( el( 'label', 'okf-ed-plabel', esc( label ) ) );
		w.appendChild( input );
		return w;
	}
	function checkRow( obj, key, label ) {
		var w = el( 'label', 'okf-ed-check' );
		var i = el( 'input' ); i.type = 'checkbox'; i.checked = !! obj[ key ];
		i.addEventListener( 'change', function () { obj[ key ] = i.checked; } );
		w.appendChild( i );
		w.appendChild( document.createTextNode( ' ' + label ) );
		return w;
	}
	function textRow( obj, key, label ) {
		var i = el( 'input' ); i.type = 'text'; i.className = 'regular-text'; i.value = obj[ key ] || '';
		i.addEventListener( 'input', function () { obj[ key ] = i.value; } );
		return propWrap2( label, i );
	}
	function areaRow( obj, key, label ) {
		var i = el( 'textarea' ); i.rows = 5; i.value = obj[ key ] || '';
		i.addEventListener( 'input', function () { obj[ key ] = i.value; } );
		return propWrap2( label, i );
	}
	function attachRow( obj, key ) {
		if ( ! Array.isArray( obj[ key ] ) ) { obj[ key ] = []; }
		var wrap = el( 'div' );
		var list = el( 'div', 'okf-ed-attach-list' );
		var btn  = el( 'button', 'button button-secondary', 'Anhänge auswählen…' );
		btn.type = 'button';
		btn.style.marginTop = '6px';
		function draw() {
			list.innerHTML = '';
			obj[ key ].forEach( function ( a, i ) {
				var row = el( 'div', 'okf-ed-attach-row' );
				row.appendChild( el( 'span', 'dashicons dashicons-media-default' ) );
				row.appendChild( el( 'span', 'okf-ed-attach-name', esc( a.name || ( 'ID ' + a.id ) ) ) );
				var rm = el( 'button', 'button-link-delete okf-ed-attach-rm', '×' );
				rm.type = 'button';
				rm.addEventListener( 'click', function () { obj[ key ].splice( i, 1 ); draw(); } );
				row.appendChild( rm );
				list.appendChild( row );
			} );
		}
		btn.addEventListener( 'click', function () {
			var frame = wp.media( { title: 'Anhänge auswählen', button: { text: 'Anhängen' }, multiple: true } );
			frame.on( 'select', function () {
				frame.state().get( 'selection' ).each( function ( a ) {
					var j = a.toJSON();
					if ( ! obj[ key ].some( function ( x ) { return x.id === j.id; } ) ) {
						obj[ key ].push( { id: j.id, name: j.filename || j.title || ( 'ID ' + j.id ) } );
					}
				} );
				draw();
			} );
			frame.open();
		} );
		draw();
		wrap.appendChild( list );
		wrap.appendChild( btn );
		return propWrap2( 'Anhänge (aus Mediathek)', wrap );
	}

	/* ---- Als Vorlage speichern ---- */

	var tplBtn = document.getElementById( 'okf-save-tpl' );
	if ( tplBtn ) {
		tplBtn.addEventListener( 'click', function () {
			var name = prompt( 'Name der Vorlage:', document.getElementById( 'okf-title' ).value || '' );
			if ( ! name ) { return; }
			var tf = document.getElementById( 'okf-template-form' );
			tf.querySelector( 'input[name="tpl_name"]' ).value = name;
			tf.querySelector( 'input[name="schema"]' ).value = JSON.stringify(
				JSON.parse( JSON.stringify( state, function ( k, v ) { return 0 === k.indexOf( '__' ) ? undefined : v; } ) )
			);
			tf.submit();
		} );
	}

	/* ---- Seite mit Formular erstellen ---- */

	var cpBtn = document.getElementById( 'okf-create-page' );
	if ( cpBtn ) {
		cpBtn.addEventListener( 'click', function () {
			var title = prompt( 'Seitentitel:', document.getElementById( 'okf-title' ).value || '' );
			if ( null === title ) { return; }
			var cf = document.getElementById( 'okf-create-page-form' );
			cf.querySelector( 'input[name="title"]' ).value = title || document.getElementById( 'okf-title' ).value;
			cf.querySelector( 'input[name="schema"]' ).value = JSON.stringify(
				JSON.parse( JSON.stringify( state, function ( k, v ) { return 0 === k.indexOf( '__' ) ? undefined : v; } ) )
			);
			cf.submit();
		} );
	}

	/* ---- Settings-Tab (Submenü wie Plugin-Einstellungen) ---- */

	function formGeneralPanel() {
		var s = state.settings;
		var panel = el( 'div', 'okf-ed-panel' );
		panel.appendChild( el( 'h3', '', 'Allgemein' ) );
		panel.appendChild( textRow( s, 'submit_label', 'Text auf dem Absende-Button' ) );
		panel.appendChild( checkRow( s, 'store_entries', 'Einträge speichern' ) );
		panel.appendChild( checkRow( s, 'show_title', 'Formulartitel anzeigen' ) );
		return panel;
	}

	function formFeedbackPanel() {
		var s = state.settings;
		var panel = el( 'div', 'okf-ed-panel' );
		panel.appendChild( el( 'h3', '', 'Nach dem Absenden' ) );
		var isRedir = !! s.redirect_url;
		var mode = el( 'select' );
		[ [ '', 'Erfolgsmeldung im Formular anzeigen' ], [ 'page', 'Auf eine Seite weiterleiten' ] ].forEach( function ( o ) {
			var op = el( 'option', '', esc( o[1] ) );
			op.value = o[0];
			if ( ( isRedir ? 'page' : '' ) === o[0] ) { op.selected = true; }
			mode.appendChild( op );
		} );
		panel.appendChild( propWrap2( 'Feedback', mode ) );

		var redirWrap = el( 'div', 'okf-ed-redir' );
		redirWrap.style.display = isRedir ? '' : 'none';
		var pageSel = el( 'select' );
		pageSel.appendChild( el( 'option', '', '— Seite wählen —' ) );
		( data.wpPages || [] ).forEach( function ( p ) {
			var op = el( 'option', '', esc( p.title ) + ' (ID ' + p.id + ')' );
			op.value = p.url;
			op.dataset.edit = p.edit || '';
			if ( s.redirect_url === p.url ) { op.selected = true; }
			pageSel.appendChild( op );
		} );
		var newOp = el( 'option', '', '+ Neue Danke-Seite erstellen…' );
		newOp.value = '__new__';
		pageSel.appendChild( newOp );
		var urlIn = el( 'input' );
		var editLink = el( 'a', 'okf-ed-editpage', 'Seite bearbeiten ↗' );
		editLink.target = '_blank';
		editLink.rel = 'noopener';
		function syncEditLink() {
			var sel = pageSel.options[ pageSel.selectedIndex ];
			var url = sel && sel.dataset ? ( sel.dataset.edit || '' ) : '';
			editLink.href = url;
			editLink.style.display = url ? '' : 'none';
		}
		pageSel.addEventListener( 'change', function () {
			if ( '__new__' === pageSel.value ) {
				var t = prompt( 'Titel der neuen Seite:', 'Danke' );
				if ( null === t ) { pageSel.value = s.redirect_url; return; }
				var fd = new FormData();
				fd.append( 'action', 'okf_thanks_page' );
				fd.append( 'nonce', data.nonce );
				fd.append( 'title', t );
				fetch( data.ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( res ) {
						if ( ! res.success ) { alert( 'Fehler: ' + ( res.data || 'unbekannt' ) ); pageSel.value = ''; return; }
						var op = el( 'option', '', esc( res.data.title ) + ' (ID ' + res.data.id + ')' );
						op.value = res.data.url;
						op.dataset.edit = res.data.edit || '';
						op.selected = true;
						pageSel.insertBefore( op, newOp );
						s.redirect_url = res.data.url;
						urlIn.value = res.data.url;
						syncEditLink();
					} );
				return;
			}
			s.redirect_url = pageSel.value;
			urlIn.value = pageSel.value;
			syncEditLink();
		} );
		var zielRow = el( 'div', 'okf-ed-ziel' );
		zielRow.appendChild( pageSel );
		zielRow.appendChild( editLink );
		syncEditLink();
		redirWrap.appendChild( propWrap2( 'Zielseite', zielRow ) );
		urlIn.type = 'text'; urlIn.className = 'regular-text'; urlIn.placeholder = 'https://… (oder eigene URL)';
		urlIn.value = s.redirect_url || '';
		urlIn.addEventListener( 'input', function () { s.redirect_url = urlIn.value; pageSel.value = urlIn.value || ''; } );
		redirWrap.appendChild( propWrap2( 'Eigene URL', urlIn ) );
		panel.appendChild( redirWrap );

		mode.addEventListener( 'change', function () {
			redirWrap.style.display = 'page' === mode.value ? '' : 'none';
			if ( 'page' !== mode.value ) { s.redirect_url = ''; }
		} );

		var msgWrap = el( 'div', 'okf-ed-msg' );
		msgWrap.style.display = isRedir ? 'none' : '';
		msgWrap.appendChild( areaRow( s, 'success_message', 'Erfolgsmeldung' ) );
		panel.appendChild( msgWrap );
		mode.addEventListener( 'change', function () {
			msgWrap.style.display = 'page' === mode.value ? 'none' : '';
		} );

		// AJAX: Absenden ohne Reload (z. B. in Modals — Feedback bleibt sichtbar).
		panel.appendChild( el( 'h3', '', 'Senden ohne Reload' ) );
		panel.appendChild( el( 'p', 'okf-ed-cond-hint', 'Das Formular sendet per AJAX — Erfolgsmeldung und Fehler erscheinen direkt im eingebetteten Kontext (z. B. Modal), ohne dass die Seite neu lädt.' ) );
		panel.appendChild( checkRow( s, 'ajax_submit', 'Formular ohne Seiten-Reload absenden' ) );

		// Zusammenfassung der Eingaben auf der Feedback-Seite
		panel.appendChild( el( 'h3', '', 'Zusammenfassung anzeigen' ) );
		panel.appendChild( el( 'p', 'okf-ed-cond-hint', 'Zeigt dem Absender seine Eingaben — inline unter der Erfolgsmeldung oder auf der Zielseite per [okf_feedback].' ) );
		var sumBox = checkRow( s, 'feedback_summary', 'Eingaben-Zusammenfassung anzeigen' );
		panel.appendChild( sumBox );

		var sumWrap = el( 'div', 'okf-ed-sumwrap' );
		sumWrap.style.display = s.feedback_summary ? '' : 'none';
		sumBox.querySelector( 'input' ).addEventListener( 'change', function ( e ) {
			sumWrap.style.display = e.target.checked ? '' : 'none';
		} );

		var fmt = el( 'select' );
		[ [ 'table', 'Tabelle (Label | Wert)' ], [ 'list', 'Definitionsliste' ] ].forEach( function ( o ) {
			var op = el( 'option', '', esc( o[1] ) );
			op.value = o[0];
			if ( ( s.feedback_format || 'table' ) === o[0] ) { op.selected = true; }
			fmt.appendChild( op );
		} );
		fmt.addEventListener( 'change', function () { s.feedback_format = fmt.value; } );
		sumWrap.appendChild( propWrap2( 'Format', fmt ) );

		// Feld-Auswahl: leeres Array = alle Felder
		if ( ! Array.isArray( s.feedback_fields ) ) { s.feedback_fields = []; }
		var all = ! s.feedback_fields.length;
		var fldWrap = el( 'div', 'okf-ed-fldpick' );
		var boxes = [];
		inputFields().forEach( function ( f ) {
			var lbl = el( 'label', 'okf-ed-check okf-ed-fld' );
			var cb = el( 'input' );
			cb.type = 'checkbox';
			cb.checked = all || s.feedback_fields.indexOf( f.name ) >= 0;
			cb.dataset.name = f.name;
			cb.addEventListener( 'change', function () {
				var names = boxes.filter( function ( b ) { return b.checked; } ).map( function ( b ) { return b.dataset.name; } );
				s.feedback_fields = names.length === boxes.length ? [] : names;
			} );
			boxes.push( cb );
			lbl.appendChild( cb );
			lbl.appendChild( document.createTextNode( ' ' + ( f.label || f.name ) ) );
			fldWrap.appendChild( lbl );
		} );
		if ( boxes.length ) {
			sumWrap.appendChild( propWrap2( 'Felder (alle angehakt = alle)', fldWrap ) );
		} else {
			sumWrap.appendChild( el( 'p', 'okf-ed-cond-hint', 'Noch keine Eingabefelder im Formular.' ) );
		}
		panel.appendChild( sumWrap );
		return panel;
	}

	var SUB_SECTIONS = [
		{ group: 'E-Mails', items: [
			[ 'notif',   'Benachrichtigung',  mailNotifPanel ],
			[ 'routing', 'Empfänger-Routing', mailRoutingPanel ],
			[ 'confirm', 'Bestätigung',       mailConfirmPanel ],
		] },
		{ group: 'Formular', items: [
			[ 'general',  'Allgemein',           formGeneralPanel ],
			[ 'feedback', 'Nach dem Absenden',   formFeedbackPanel ],
		] },
	];

	function renderSettingsTab() {
		var wrap = el( 'div', 'okf-ed-tabpanel' );
		var layout = el( 'div', 'ok-settings-layout okf-ed-sublayout' );
		var nav = el( 'nav', 'ok-settings-nav' );
		if ( ! ui.sect ) { ui.sect = 'notif'; }
		SUB_SECTIONS.forEach( function ( g ) {
			nav.appendChild( el( 'div', 'ok-nav-group', esc( g.group ) ) );
			g.items.forEach( function ( it ) {
				var a = el( 'a', 'ok-nav-sub' + ( ui.sect === it[0] ? ' is-active' : '' ), esc( it[1] ) );
				a.href = '#';
				if ( ui.sect === it[0] ) { a.setAttribute( 'aria-current', 'location' ); }
				a.addEventListener( 'click', function ( e ) { e.preventDefault(); ui.sect = it[0]; render(); } );
				nav.appendChild( a );
			} );
		} );
		layout.appendChild( nav );
		var content = el( 'div', 'ok-settings-content' );
		SUB_SECTIONS.forEach( function ( g ) {
			g.items.forEach( function ( it ) {
				if ( ui.sect === it[0] ) { content.appendChild( it[2]() ); }
			} );
		} );
		layout.appendChild( content );
		wrap.appendChild( layout );
		return wrap;
	}

	render();
} )();
