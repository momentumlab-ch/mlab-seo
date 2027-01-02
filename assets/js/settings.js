/**
 * MomentumLab SEO: SEO screens (segments, autosave, previews, image pickers, redirect rows).
 *
 * @package MomentumLab\SEO
 */
( function ( $ ) {
	'use strict';

	var __ = wp.i18n.__;
	var cfg = window.mlabSeoSettings || {};
	var $wrap = $( '.mlab-seo-app' );

	/* Links from before 1.8.0 (one screen with tabs) lead to the new pages. */
	var legacy = ( cfg.legacy || {} )[ window.location.hash.slice( 1 ) ];
	if ( legacy ) {
		window.location.replace( legacy );
		return;
	}
	if ( cfg.route ) {
		var oldSegment = window.location.hash.slice( 1 );
		var target = new URL( ( cfg.routes || {} )[ oldSegment ] || cfg.route, window.location.href );
		window.location.replace( target.href );
		return;
	}
	$( document.body ).addClass( 'mlab-seo-js' );

	/* Segments ------------------------------------------------------------ */
	function show( key ) {
		if ( key && cfg.segments && cfg.segments.indexOf( key ) === -1 ) { return; }
		var $sections = $wrap.find( '.mlab-seo-segment' );
		if ( key && ! $sections.filter( '[data-segment="' + key + '"]' ).length ) {
			var url = new URL( window.location.href );
			if ( url.searchParams.get( 'segment' ) !== key ) {
				url.searchParams.set( 'segment', key );
				url.hash = key;
				window.location.assign( url.href );
			}
			return;
		}
		key = key || $sections.first().data( 'segment' );
		$sections.each( function () {
			$( this ).prop( 'hidden', $( this ).data( 'segment' ) !== key );
		} );
		$wrap.find( '.mlab-seo-seg a' ).each( function () {
			$( this ).attr( 'aria-current', $( this ).data( 'segment' ) === key ? 'page' : null );
		} );
		loadPreviews( $sections.filter( '[data-segment="' + key + '"]' ) );
	}
	$wrap.on( 'click', '.mlab-seo-seg a, [data-go]', function ( e ) {
		var key = $( this ).data( 'segment' ) || $( this ).data( 'go' );
		if ( ! $wrap.find( '.mlab-seo-segment[data-segment="' + key + '"]' ).length ) {
			return;
		}
		e.preventDefault();
		show( key );
		history.replaceState( null, '', '#' + key );
		window.scrollTo( 0, 0 );
	} );
	$( window ).on( 'hashchange', function () {
		show( window.location.hash.slice( 1 ) );
	} );

	/* Live previews of robots.txt and llms.txt, read from the website itself. */
	function loadPreviews( $scope ) {
		$scope.find( '[data-preview]' ).each( function () {
			var el = this;
			window.fetch( el.getAttribute( 'data-preview' ), { cache: 'no-store', credentials: 'omit' } )
				.then( function ( r ) {
					return r.ok ? r.text() : Promise.reject( r.status );
				} )
				.then( function ( text ) {
					el.textContent = text.length > 20000 ? text.slice( 0, 20000 ) + '\n…' : text;
				} )
				.catch( function () {
					el.textContent = __( 'The file could not be loaded.', 'mlab-seo' );
				} );
		} );
	}

	/* Autosave: each segment form saves its own settings. ---------------- */
	function formValues( form ) {
		var values = {};
		new window.FormData( form ).forEach( function ( value, name ) {
			if ( name.indexOf( 'mlab_seo[' ) !== 0 ) {
				return;
			}
			var keys = name.slice( 8 ).match( /\[[^\]]*\]/g ).map( function ( k ) {
				return k.slice( 1, -1 );
			} );
			var node = values;
			for ( var i = 0; i < keys.length; i++ ) {
				if ( '' === keys[ i + 1 ] ) {
					node[ keys[ i ] ] = ( node[ keys[ i ] ] || [] ).concat( [ value ] );
					return;
				}
				if ( i === keys.length - 1 ) {
					node[ keys[ i ] ] = value;
					return;
				}
				node = node[ keys[ i ] ] = node[ keys[ i ] ] || {};
			}
		} );
		return values;
	}

	var $status = $wrap.find( '.mlab-seo-saved' );
	var $last = $wrap.find( '.mlab-seo-savedlast' );
	var timers = {};

	/* After the toast fades, a quiet line in the head keeps telling when the last change was saved. */
	function savedAt() {
		var now = new Date();
		var time = ( '0' + now.getHours() ).slice( -2 ) + ':' + ( '0' + now.getMinutes() ).slice( -2 );
		$last.text( '✓ ' + __( 'Saved at %s', 'mlab-seo' ).replace( '%s', time ) );
	}

	/* The one message of this screen: state is saving, ok or error. Success fades after 6 seconds, errors stay. */
	function notify( state, text ) {
		clearTimeout( timers.status );
		$status.removeClass( 'is-saving is-error' ).addClass( 'saving' === state ? 'is-saving' : ( 'error' === state ? 'is-error' : '' ) ).text( text );
		if ( 'ok' === state ) {
			savedAt();
			timers.status = setTimeout( function () {
				$status.text( '' );
			}, 6000 );
		}
	}
	function failed( err ) {
		notify( 'error', __( 'Not saved.', 'mlab-seo' ) + ' ' + ( ( err && err.message ) || __( 'Please try again.', 'mlab-seo' ) ) );
	}
	window.mlabSeoNotify = notify;

	// One queue across forms: an older request must never finish after a newer write.
	var queue = Promise.resolve();
	var states = new Map();
	function stateOf( form ) {
		if ( ! states.has( form ) ) {
			states.set( form, { revision: 0, saved: 0, timer: null } );
		}
		return states.get( form );
	}
	function save( form ) {
		var state = stateOf( form );
		clearTimeout( state.timer );
		state.timer = null;
		var revision = ++state.revision;
		var data = { page: form.getAttribute( 'data-page' ), segment: form.getAttribute( 'data-segment' ), values: formValues( form ) };
		notify( 'saving', __( 'Saving …', 'mlab-seo' ) );
		queue = queue.then( function () {
			return wp.apiFetch( { path: '/mlab-seo/v1/settings', method: 'POST', data: data } );
		} ).then( function () {
			state.saved = revision;
			if ( state.revision === revision ) {
				notify( 'ok', __( 'Saved', 'mlab-seo' ) );
				loadPreviews( $( form ).closest( '.mlab-seo-segment' ) );
			}
		} ).catch( failed );
	}
	function schedule( form, delay ) {
		var state = stateOf( form );
		state.revision++;
		clearTimeout( state.timer );
		notify( 'saving', __( 'Unsaved changes', 'mlab-seo' ) );
		state.timer = setTimeout( function () { save( form ); }, delay );
	}
	window.addEventListener( 'beforeunload', function ( e ) {
		var dirty = false;
		states.forEach( function ( state ) { dirty = dirty || state.saved !== state.revision; } );
		if ( dirty ) { e.preventDefault(); e.returnValue = ''; }
	} );
	$wrap.on( 'change', '.mlab-seo-autosave', function () { schedule( this, 400 ); } );
	$wrap.on( 'input', '.mlab-seo-autosave input[type="text"], .mlab-seo-autosave input[type="url"], .mlab-seo-autosave input[type="number"], .mlab-seo-autosave textarea', function () { schedule( this.form, 1200 ); } );
	$wrap.on( 'submit', '.mlab-seo-autosave', function ( e ) { e.preventDefault(); save( this ); } );

	/* AI writing: save or remove a key. The key is never read back, only its end is shown. */
	function keyRequest( provider, key ) {
		notify( 'saving', key ? __( 'Checking the key …', 'mlab-seo' ) : __( 'Saving …', 'mlab-seo' ) );
		wp.apiFetch( { path: '/mlab-seo/v1/ai/key', method: 'POST', data: { provider: provider, key: key } } ).then( function ( r ) {
			var unchecked = r.saved && ! r.checked;
			var saved = unchecked ? __( 'Key saved, but it could not be checked. Try AI writing on a page.', 'mlab-seo' ) : __( 'Key checked and saved', 'mlab-seo' );
			notify( 'ok', r.saved ? saved : __( 'Key removed', 'mlab-seo' ) );
			window.setTimeout( function () {
				window.location.reload();
			}, unchecked ? 5000 : 1200 );
		} ).catch( failed );
	}
	$wrap.on( 'click', '[data-ai-key-save]', function () {
		var provider = $( this ).data( 'ai-key-save' );
		keyRequest( provider, $.trim( $wrap.find( '[data-ai-key-input="' + provider + '"]' ).val() ) );
	} );
	$wrap.on( 'keydown', '[data-ai-key-input]', function ( e ) {
		if ( 13 === e.which ) {
			e.preventDefault();
			$wrap.find( '[data-ai-key-save="' + $( this ).data( 'ai-key-input' ) + '"]' ).trigger( 'click' );
		}
	} );
	$wrap.on( 'click', '[data-ai-key-remove]', function () {
		keyRequest( $( this ).data( 'ai-key-remove' ), '' );
	} );

	/* AI crawler quick choice. */
	$wrap.on( 'click', '[data-bots]', function () {
		var mode = $( this ).data( 'bots' );
		var $form = $( this ).closest( 'form' );
		$form.find( 'input[data-search]' ).each( function () {
			this.checked = 'all' === mode || ( 'search' === mode && '1' === this.getAttribute( 'data-search' ) );
		} );
		$( this ).addClass( 'is-on' ).siblings().removeClass( 'is-on' );
		save( $form[ 0 ] );
	} );

	/* Copy an address. */
	$wrap.on( 'click', '[data-copy]', function () {
		var $btn = $( this );
		var text = $btn.closest( '.mlab-seo-address' ).find( '[data-copy-source]' ).text();
		if ( navigator.clipboard ) {
			navigator.clipboard.writeText( text ).then( function () {
				$btn.text( __( 'Copied', 'mlab-seo' ) );
			} );
		}
	} );

	/* Lists filter by content type on change. */
	$wrap.on( 'change', 'select[data-autosubmit]', function () {
		this.form.submit();
	} );

	if ( $wrap.length ) {
		show( window.location.hash.slice( 1 ) );
	}

	/* Image pickers, also on the edit screen of categories and tags. */
	$( document ).on( 'click', '.mlab-seo-picker__pick', function () {
		var $picker = $( this ).closest( '.mlab-seo-picker' );
		var frame = wp.media( {
			title: __( 'Choose image', 'mlab-seo' ),
			button: { text: __( 'Use this image', 'mlab-seo' ) },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var src = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
			$picker.find( 'input' ).val( a.id ).trigger( 'change' );
			$picker.find( '.mlab-seo-picker__preview' ).html( $( '<img alt="">' ).attr( 'src', src ) );
			$picker.find( '.mlab-seo-picker__remove' ).prop( 'hidden', false );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '.mlab-seo-picker__remove', function () {
		var $picker = $( this ).closest( '.mlab-seo-picker' );
		$picker.find( 'input' ).val( '' ).trigger( 'change' );
		$picker.find( '.mlab-seo-picker__preview' ).empty();
		$( this ).prop( 'hidden', true );
	} );

	/* Pages of the redirect list. Every row stays in the form, so saving never loses the other pages. */
	var rulePage = 1;
	function pageRules( page ) {
		var $table = $( '.mlab-seo-redirects' );
		var size = parseInt( $table.attr( 'data-per-page' ), 10 ) || 0;
		var $rows = $table.find( 'tbody tr' );
		var pages = size ? Math.ceil( $rows.length / size ) : 1;
		var $pager = $table.next( '.mlab-seo-pager' );
		rulePage = Math.max( 1, Math.min( page, pages ) );
		$rows.each( function ( index ) {
			$( this ).toggleClass( 'mlab-seo-off-page', pages > 1 && Math.floor( index / size ) + 1 !== rulePage );
		} );
		if ( pages < 2 ) {
			$pager.remove();
			return;
		}
		if ( ! $pager.length ) {
			$pager = $( '<nav class="mlab-seo-pager">' ).attr( 'aria-label', __( 'Redirects', 'mlab-seo' ) ).insertAfter( $table );
		}
		$pager.empty();
		for ( var number = 1; number <= pages; number++ ) {
			$( '<button type="button" class="button button-small">' ).text( number ).attr( 'aria-current', number === rulePage ? 'page' : null ).appendTo( $pager );
		}
	}
	pageRules( 1 );
	$wrap.on( 'click', '.mlab-seo-redirects + .mlab-seo-pager button', function () {
		pageRules( parseInt( $( this ).text(), 10 ) );
		$( '.mlab-seo-redirects + .mlab-seo-pager [aria-current]' ).trigger( 'focus' );
	} );

	/* Select all missing addresses of this page. */
	$wrap.find( '.mlab-seo-404-all' ).prop( 'hidden', false ).on( 'change', 'input', function () {
		$wrap.find( '[name="mlab_seo_404_pick[]"]' ).prop( 'checked', this.checked );
	} );

	/* Redirect rows. */
	function addRow( from ) {
		var $body = $( '.mlab-seo-redirects tbody' );
		var $last = $body.find( 'tr' ).last();
		var $row = $last;
		if ( $last.find( 'input' ).first().val() ) {
			var index = $body.find( 'tr' ).length;
			$row = $last.clone();
			$row.find( 'input, select' ).each( function () {
				this.name = this.name.replace( /\[\d+\]/, '[' + index + ']' );
			} );
			$row.find( 'input[type="text"]' ).val( '' );
			$row.find( 'input[type="checkbox"]' ).prop( 'checked', false );
			$row.find( 'select' ).val( '301' );
			$row.find( 'td' ).eq( 4 ).text( '0' );
			$row.appendTo( $body );
		}
		pageRules( Infinity );
		if ( from ) {
			$row.find( 'input' ).first().val( from );
			$row.find( 'input' ).eq( 1 ).trigger( 'focus' );
		} else {
			$row.find( 'input' ).first().trigger( 'focus' );
		}
	}
	/* All rows travel in one field: PHP drops form fields above its limit (max_input_vars). */
	$wrap.find( '.mlab-seo-redirects' ).closest( 'form' ).on( 'submit', function () {
		var $table = $( this ).find( '.mlab-seo-redirects' );
		var rows = $table.find( 'tbody tr' ).map( function () {
			var $row = $( this );
			return {
				from: $row.find( '[name$="[from]"]' ).val(),
				to: $row.find( '[name$="[to]"]' ).val(),
				code: $row.find( '[name$="[code]"]' ).val(),
				regex: $row.find( '[name$="[regex]"]' ).prop( 'checked' ) ? 1 : 0
			};
		} ).get();
		$( this ).find( '[name="mlab_seo_redirects_json"]' ).remove();
		$( '<input type="hidden" name="mlab_seo_redirects_json">' ).val( JSON.stringify( rows ) ).appendTo( this );
		$table.find( 'input, select' ).prop( 'disabled', true );
	} );
	/* Back in the browser history: the fields must be editable again. */
	$( window ).on( 'pageshow', function () {
		$wrap.find( '.mlab-seo-redirects' ).find( 'input, select' ).prop( 'disabled', false );
	} );
	$wrap.on( 'click', '.mlab-seo-row-add', function () {
		addRow( '' );
	} );
	$wrap.on( 'click', '.mlab-seo-log-use', function () {
		addRow( $( this ).data( 'path' ) );
	} );
	$wrap.on( 'click', '.mlab-seo-row-remove', function () {
		var $tr = $( this ).closest( 'tr' );
		if ( $tr.siblings().length ) {
			$tr.remove();
			pageRules( rulePage );
		} else {
			$tr.find( 'input[type="text"]' ).val( '' );
			$tr.find( 'input[type="checkbox"]' ).prop( 'checked', false );
		}
	} );
}( jQuery ) );
