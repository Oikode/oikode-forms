/**
 * oikode-forms – Frontend: Mehrseiten-Navigation + Conditional Logic.
 * Versteckte Felder/Seiten bekommen disabled → keine Browser-Validierung,
 * keine Übertragung (deckt sich mit dem Server-Validator).
 * window.okfBindForm(form) bindet auch nachträglich eingefügte Formulare
 * (z. B. Editor-Vorschau).
 */
( function () {
	'use strict';

	function bindForm( form ) {
		if ( form.dataset.okfBound ) { return; }
		form.dataset.okfBound = '1';

		function fieldInputs( el ) {
			return el.querySelectorAll( 'input, select, textarea' );
		}
		function setEnabled( wrap, enabled ) {
			fieldInputs( wrap ).forEach( function ( inp ) { inp.disabled = ! enabled; } );
		}

		/* ---- Conditional Logic ---- */

		var condEls = Array.prototype.slice.call( form.querySelectorAll( '[data-okf-cond]' ) );

		function readValue( name ) {
			var inputs = form.querySelectorAll( '[name="okf_f[' + name + ']"], [name="okf_f[' + name + '][]"]' );
			var vals = [];
			inputs.forEach( function ( inp ) {
				if ( ( inp.type === 'checkbox' || inp.type === 'radio' ) && ! inp.checked ) { return; }
				if ( inp.disabled ) { return; }
				vals.push( inp.value );
			} );
			if ( ! vals.length ) { return ''; }
			return vals.length === 1 && ! form.querySelector( '[name="okf_f[' + name + '][]"]' ) ? vals[0] : vals;
		}

		function condMet( conds ) {
			return conds.every( function ( c ) {
				var v   = readValue( c.field || '' );
				var tgt = c.value || '';
				var empty = Array.isArray( v ) ? v.every( function ( x ) { return ! x; } ) || ! v.length : String( v ).trim() === '';
				switch ( c.op || 'eq' ) {
					case 'empty':      return empty;
					case 'not_empty':  return ! empty;
					case 'eq':
						return Array.isArray( v ) ? v.indexOf( tgt ) !== -1 : String( v ) === tgt;
					case 'neq':
						return Array.isArray( v ) ? v.indexOf( tgt ) === -1 : String( v ) !== tgt;
					case 'contains':
						return Array.isArray( v )
							? v.indexOf( tgt ) !== -1
							: String( v ).toLowerCase().indexOf( tgt.toLowerCase() ) !== -1;
				}
				return true;
			} );
		}

		function evalConds() {
			condEls.forEach( function ( wrap ) {
				var ok = condMet( JSON.parse( wrap.dataset.okfCond || '[]' ) );
				wrap.classList.toggle( 'is-hidden', ! ok );
				wrap.style.display = ok ? '' : 'none';
				setEnabled( wrap, ok );
			} );
		}

		form.addEventListener( 'change', evalConds );
		form.addEventListener( 'input', evalConds );
		// Vor dem Absenden: alle Seiten wieder aktivieren, damit ihre Werte
		// übertragen werden (bedingt versteckte Felder bleiben disabled).
		form.addEventListener( 'submit', function () {
			form.querySelectorAll( '.okf-page' ).forEach( function ( p ) { setEnabled( p, true ); } );
			evalConds();
		} );

		/* ---- Mehrseiten ---- */

		var total = parseInt( form.dataset.pages, 10 );
		if ( total < 2 ) {
			evalConds();
			return;
		}
		var pages = form.querySelectorAll( '.okf-page' );
		var steps = form.querySelectorAll( '.okf-step' );
		var prev  = form.querySelector( '.okf-prev' );
		var next  = form.querySelector( '.okf-next' );
		var send  = form.querySelector( '.okf-submit' );
		var cur   = 0;

		function show( i ) {
			cur = Math.max( 0, Math.min( total - 1, i ) );
			pages.forEach( function ( p, k ) {
				var vis = k === cur;
				p.classList.toggle( 'is-hidden', ! vis );
				setEnabled( p, vis );
			} );
			evalConds();
			steps.forEach( function ( s, k ) {
				s.classList.toggle( 'is-active', k === cur );
				s.classList.toggle( 'is-done', k < cur );
			} );
			if ( prev ) { prev.classList.toggle( 'is-hidden', cur === 0 ); }
			if ( next ) { next.classList.toggle( 'is-hidden', cur === total - 1 ); }
			if ( send ) { send.classList.toggle( 'is-hidden', cur !== total - 1 ); }
		}

		if ( prev ) { prev.addEventListener( 'click', function () { show( cur - 1 ); } ); }
		if ( next ) {
			next.addEventListener( 'click', function () {
				var invalid = null;
				pages[ cur ].querySelectorAll( '[required]' ).forEach( function ( inp ) {
					if ( ! invalid && ! inp.disabled && ! inp.checkValidity() ) { invalid = inp; }
				} );
				if ( invalid ) { invalid.reportValidity(); return; }
				show( cur + 1 );
			} );
		}
		show( 0 );

		/* ---- AJAX-Submit (kein Reload — Feedback bleibt im Modal/Kontext sichtbar) ---- */

		if ( '1' === form.dataset.ajax ) {
			form.addEventListener( 'submit', function ( ev ) {
				ev.preventDefault();
				var btn = form.querySelector( '.okf-submit' );
				if ( btn ) { btn.disabled = true; }
				var fd = new FormData( form );
				fd.append( 'action', 'okf_submit' );
				fetch( ( window.okfAjax && window.okfAjax.url ) || '/wp-admin/admin-ajax.php', {
					method: 'POST', credentials: 'same-origin', body: fd,
				} ).then( function ( r ) { return r.json(); } ).then( function ( res ) {
					if ( res && res.success && res.data ) {
						if ( res.data.redirect ) { location.href = res.data.redirect; return; }
						var wrap = form.closest( '.okf-wrap' );
						if ( wrap && res.data.html ) {
							wrap.innerHTML = res.data.html;
							wrap.querySelectorAll( '.okf-form[data-pages]' ).forEach( bindForm );
							wrap.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
							return;
						}
					}
					if ( btn ) { btn.disabled = false; }
				} ).catch( function () { if ( btn ) { btn.disabled = false; } } );
			} );
		}
	}

	window.okfBindForm = bindForm;
	document.querySelectorAll( '.okf-form[data-pages]' ).forEach( bindForm );
} )();
