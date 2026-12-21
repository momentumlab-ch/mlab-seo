/**
 * MomentumLab SEO: page list. Opens the edit panel on a row, previews while typing, saves over REST,
 * and checks pages without a score that appear in the list.
 *
 * @package MomentumLab\SEO
 */
( function () {
	'use strict';

	var __ = wp.i18n.__;
	var A = window.mlabSeoAnalysis;
	var cfg = window.mlabSeoPages || {};
	var sheet = document.querySelector( '.mlab-seo-sheet' );
	var scrim = document.querySelector( '.mlab-seo-scrim' );
	if ( ! sheet ) {
		return;
	}
	var form = sheet.querySelector( 'form' );
	var current = null;
	var opener = null;
	var baseline = '';
	var session = 0;
	var saving = false;
	var usedDraft = false;

	function fetchPosts( ids ) {
		return wp.apiFetch( { path: '/mlab-seo/v1/posts?' + ids.map( function ( id ) {
			return 'ids[]=' + encodeURIComponent( id );
		} ).join( '&' ) } );
	}

	function show( name, value ) {
		sheet.querySelectorAll( '[data-show="' + name + '"]' ).forEach( function ( el ) {
			el.textContent = value;
		} );
	}

	function values() {
		return {
			title: form.elements.namedItem( 'title' ).value,
			description: form.elements.namedItem( 'description' ).value,
			focus: form.elements.namedItem( 'focus' ).value,
			noindex: form.elements.namedItem( 'index' ).checked ? 0 : 1,
			llms: form.elements.namedItem( 'llms' ).value,
			canonical: form.elements.namedItem( 'canonical' ).value,
			page_type: form.elements.namedItem( 'page_type' ).value,
			breadcrumb: form.elements.namedItem( 'breadcrumb' ).value,
			og_title: form.elements.namedItem( 'og_title' ).value,
			og_desc: form.elements.namedItem( 'og_desc' ).value
		};
	}

	function level( isBad, isOk ) {
		if ( isBad ) {
			return 'bad';
		}
		return isOk ? 'ok' : 'good';
	}

	function meter( name, ratio, state, count ) {
		var m = sheet.querySelector( '[data-for="' + name + '"]' );
		m.setAttribute( 'data-state', state );
		m.querySelector( 'i' ).style.width = Math.min( 100, Math.round( ratio * 100 ) ) + '%';
		sheet.querySelector( '[data-count="' + name + '"]' ).textContent = count;
	}

	function input( post, v ) {
		return {
			title: A.resolve( v.title, post.name, post.vars ) || post.fallback.title,
			desc: A.resolve( v.description, post.name, post.vars ),
			focus: v.focus,
			pro: cfg.pro,
			content: post.content,
			slug: post.slug,
			url: post.url,
			image: !! post.fields.image,
			featured: post.featured,
			noindex: !! v.noindex,
			isFront: post.isFront,
			homeUrl: cfg.homeUrl
		};
	}

	/* Previews, meters and check, on every change. */
	function update() {
		if ( ! current ) { return; }
		var post = current;
		var v = values();
		var data = input( post, v );
		var desc = data.desc || post.fallback.description;
		var width = A.textWidth( data.title );
		var result = A.analyze( data );

		show( 'serpTitle', width > 580 ? data.title.slice( 0, Math.floor( data.title.length * 570 / width ) ) + ' …' : data.title );
		show( 'serpDesc', desc.length > 160 ? desc.slice( 0, 157 ) + ' …' : desc );
		show( 'url', post.crumbs.length && ! v.noindex ? [ cfg.homeUrl.replace( /\/$/, '' ) ].concat( post.crumbs, [ post.name ] ).join( ' › ' ) : post.url );
		show( 'ogTitle', A.resolve( v.og_title, post.name, post.vars ) || data.title );
		show( 'ogDesc', A.resolve( v.og_desc, post.name, post.vars ) || desc );
		/* translators: %d: number of characters. */
		meter( 'title', width / 580, level( width > 580, data.title.length < 30 ), A.fmt( __( '%d characters', 'mlab-seo' ), data.title.length ) );
		var dl = data.desc.length;
		/* translators: %d: number of characters. */
		meter( 'description', dl / 160, level( ! dl || dl > 160, dl < 120 ), A.fmt( __( '%d characters', 'mlab-seo' ), dl ) );

		var list = sheet.querySelector( '[data-checks]' );
		list.textContent = '';
		result.list.forEach( function ( c ) {
			var li = document.createElement( 'li' );
			li.setAttribute( 'data-state', c.state );
			li.textContent = c.msg;
			list.appendChild( li );
		} );
		var badge = sheet.querySelector( '[data-show="scoreBadge"]' );
		badge.className = 'mlab-seo-tag is-' + A.state( result.score );
		badge.textContent = result.score;
		return result;
	}

	function fill( post ) {
		var f = post.fields;
		current = post;
		[ 'title', 'description', 'focus', 'llms', 'canonical', 'page_type', 'breadcrumb', 'og_title', 'og_desc' ].forEach( function ( key ) {
			form.elements.namedItem( key ).value = f[ key ] || '';
		} );
		form.elements.namedItem( 'index' ).checked = ! f.noindex;
		form.elements.namedItem( 'title' ).placeholder = post.fallback.title;
		form.elements.namedItem( 'description' ).placeholder = post.fallback.description;
		show( 'name', post.name );
		show( 'site', cfg.siteName || '' );
		show( 'host', cfg.homeUrl.replace( /^https?:\/\//, '' ).replace( /\/.*$/, '' ) );
		show( 'date', post.date ? post.date + ' — ' : '' );
		sheet.querySelector( '[data-href="edit"]' ).href = post.edit;
		aiRender( post.aiDraft || [] );
		usedDraft = false;
		var aiButton = sheet.querySelector( '[data-ai-write]' );
		if ( aiButton ) { aiButton.disabled = false; aiButton.textContent = __( 'Write with AI', 'mlab-seo' ); }
		sheet.querySelector( '[data-image]' ).style.backgroundImage = post.image ? 'url("' + encodeURI( post.image ) + '")' : '';
		update();
		baseline = JSON.stringify( values() );
	}

	function open( id ) {
		if ( saving || ( ! sheet.hidden && ! close() ) ) { return; }
		opener = document.activeElement;
		var request = ++session;
		current = null;
		scrim.hidden = false;
		sheet.hidden = false;
		form.hidden = true;
		sheet.querySelector( '[data-save]' ).disabled = true;
		show( 'name', __( 'Loading …', 'mlab-seo' ) );
		sheet.querySelector( '[data-close]' ).focus();
		fetchPosts( [ id ] ).then( function ( posts ) {
			if ( request !== session || sheet.hidden ) { return; }
			if ( ! posts[ 0 ] ) { throw new Error( __( 'The page is no longer available for editing.', 'mlab-seo' ) ); }
			fill( posts[ 0 ] );
			form.hidden = false;
			sheet.querySelector( '[data-save]' ).disabled = false;
			form.elements.namedItem( 'title' ).focus();
		} ).catch( function ( err ) {
			if ( request !== session ) { return; }
			close( true );
			notify( 'error', err.message || __( 'The page could not be loaded. Please try again.', 'mlab-seo' ) );
		} );
	}

	function isDirty() { return current && JSON.stringify( values() ) !== baseline; }
	function close( force ) {
		if ( saving ) { return false; }
		if ( ! force && isDirty() && ! window.confirm( __( 'Discard unsaved changes?', 'mlab-seo' ) ) ) { return false; }
		++session;
		scrim.hidden = true;
		sheet.hidden = true;
		current = null;
		if ( opener ) { opener.focus(); }
		return true;
	}
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( isDirty() || saving ) { e.preventDefault(); e.returnValue = ''; }
	} );

	function rowState( id, post ) {
		var row = document.querySelector( 'tr[data-id="' + id + '"]' );
		if ( ! row ) {
			return;
		}
		var badge = row.querySelector( '.column-score .mlab-seo-tag' );
		if ( badge ) {
			badge.className = post.fields.noindex ? 'mlab-seo-tag' : 'mlab-seo-tag is-' + A.state( post.fields.score );
			badge.textContent = post.fields.noindex ? __( 'excluded from search', 'mlab-seo' ) : post.fields.score;
		}
		var desc = row.querySelector( '.mlab-seo-row__desc' );
		if ( desc ) {
			desc.className = 'mlab-seo-row__desc' + ( post.fields.description ? '' : ' is-missing' );
			desc.textContent = post.fields.description || __( 'No own meta description', 'mlab-seo' );
		}
	}

	function saveFields( id, fields ) {
		return wp.apiFetch( { path: '/mlab-seo/v1/posts/' + id, method: 'POST', data: { fields: fields } } ).then( function ( post ) {
			rowState( id, post );
			return post;
		} );
	}

	/* The message of the screen (assets/js/settings.js); the browser alert is the fallback. */
	function notify( state, text ) {
		if ( window.mlabSeoNotify ) {
			window.mlabSeoNotify( state, text );
		} else if ( 'error' === state ) {
			window.alert( text );
		}
	}

	/* AI drafts: three variants. Using one only fills the fields; the page is changed when Save is pressed. */
	var aiList = sheet.querySelector( '[data-ai-list]' );
	function aiRender( variants ) {
		if ( ! aiList ) {
			return;
		}
		aiList.textContent = '';
		variants.forEach( function ( v, i ) {
			var li = document.createElement( 'li' );
			var strong = document.createElement( 'strong' );
			strong.textContent = v.title;
			var small = document.createElement( 'small' );
			small.textContent = ' ' + A.fmt( __( '%d characters', 'mlab-seo' ), v.title.length );
			var text = document.createElement( 'div' );
			text.textContent = v.description + ' ';
			var count = document.createElement( 'small' );
			count.textContent = A.fmt( __( '%d characters', 'mlab-seo' ), v.description.length );
			text.appendChild( count );
			var use = document.createElement( 'button' );
			use.type = 'button';
			use.className = 'mlab-seo-btn';
			use.textContent = __( 'Use these texts', 'mlab-seo' );
			use.addEventListener( 'click', function () {
				form.elements.namedItem( 'title' ).value = v.title;
				form.elements.namedItem( 'description' ).value = v.description;
				update();
				usedDraft = true;
				aiList.textContent = '';
				var done = document.createElement( 'li' );
				done.textContent = __( 'The texts are in the fields. Press Save to approve them.', 'mlab-seo' );
				aiList.appendChild( done );
			} );
			li.append( strong, small, text, use );
			aiList.appendChild( li );
		} );
	}
	function aiDiscard( id ) {
		return wp.apiFetch( { path: '/mlab-seo/v1/ai/discard', method: 'POST', data: { post_id: id } } ).catch( function () {} );
	}
	function aiWrite() {
		if ( ! current || saving ) { return; }
		var request = session;
		var button = sheet.querySelector( '[data-ai-write]' );
		button.disabled = true;
		button.textContent = __( 'Writing …', 'mlab-seo' );
		wp.apiFetch( { path: '/mlab-seo/v1/ai/write', method: 'POST', data: { post_id: current.id } } ).then( function ( r ) {
			if ( request === session && ! sheet.hidden ) { aiRender( r.variants ); }
		} ).catch( function ( err ) {
			if ( request === session ) { notify( 'error', ( err && err.message ) || __( 'The AI could not write a draft. Please try again.', 'mlab-seo' ) ); }
		} ).then( function () {
			if ( request !== session ) { return; }
			button.disabled = false;
			button.textContent = __( 'Write with AI', 'mlab-seo' );
		} );
	}

	function save() {
		if ( ! current || saving ) { return; }
		var v = values();
		v.score = update().score;
		var button = sheet.querySelector( '[data-save]' );
		button.disabled = true;
		var name = current.name;
		var id = current.id;
		saving = true;
		form.querySelectorAll( 'input, textarea, select, button' ).forEach( function ( el ) { el.disabled = true; } );
		notify( 'saving', __( 'Saving …', 'mlab-seo' ) );
		saveFields( id, v ).then( function () {
			saving = false;
			if ( usedDraft ) { aiDiscard( id ); }
			close( true );
			/* translators: %s: title of the page. */
			notify( 'ok', __( 'Saved: %s', 'mlab-seo' ).replace( '%s', name ) );
		} ).catch( function ( err ) {
			notify( 'error', __( 'Not saved.', 'mlab-seo' ) + ' ' + ( ( err && err.message ) || __( 'Please try again.', 'mlab-seo' ) ) );
		} ).then( function () {
			saving = false;
			button.disabled = false;
			form.querySelectorAll( 'input, textarea, select, button' ).forEach( function ( el ) { el.disabled = false; } );
		} );
	}

	/* Description suggestion from the start of the page text, cut at a word. */
	function suggest() {
		if ( ! current || saving ) { return; }
		var text = A.plainText( current.content );
		if ( text.length > 155 ) {
			text = text.slice( 0, 155 ).replace( /\s+\S*$/, '' ) + ' …';
		}
		form.elements.namedItem( 'description' ).value = text;
		update();
	}

	/* Pages without a score are checked once when they show up in the list. */
	function scoreMissing() {
		var ids = Array.prototype.map.call( document.querySelectorAll( '.column-score [data-score=""]' ), function ( el ) {
			return el.closest( 'tr' ).getAttribute( 'data-id' );
		} );
		if ( ! ids.length ) {
			return;
		}
		fetchPosts( ids ).then( function ( posts ) {
			return posts.reduce( function ( chain, post ) {
				return chain.then( function () {
					var score = A.analyze( input( post, { title: post.fields.title, description: post.fields.description, focus: post.fields.focus, noindex: post.fields.noindex } ) ).score;
					return saveFields( post.id, { score: score } );
				} );
			}, Promise.resolve() );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var row = e.target.closest( '.mlab-seo-list tbody tr[data-id]' );
		if ( row && ! e.target.closest( 'input, a, .check-column' ) ) {
			open( row.getAttribute( 'data-id' ) );
		}
		if ( e.target.closest( '.mlab-seo-sheet [data-close], .mlab-seo-scrim' ) ) {
			close();
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		var row = e.target.closest && e.target.closest( '.mlab-seo-list tbody tr[data-id]' );
		if ( 'Enter' === e.key && row && e.target === row ) {
			open( row.getAttribute( 'data-id' ) );
		}
		if ( 'Escape' === e.key && ! sheet.hidden ) { e.preventDefault(); close(); }
		if ( 'Tab' === e.key && ! sheet.hidden ) {
			var items = Array.prototype.filter.call( sheet.querySelectorAll( 'button, a[href], input, textarea, select, summary' ), function ( el ) { return ! el.disabled && el.getClientRects().length; } );
			var first = items[ 0 ], last = items[ items.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) { e.preventDefault(); last.focus(); }
			if ( ! e.shiftKey && document.activeElement === last ) { e.preventDefault(); first.focus(); }
		}
	} );
	form.addEventListener( 'input', update );
	form.addEventListener( 'change', update );
	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
	} );
	sheet.querySelector( '[data-save]' ).addEventListener( 'click', save );
	sheet.querySelector( '[data-suggest]' ).addEventListener( 'click', suggest );
	if ( sheet.querySelector( '[data-ai-write]' ) ) {
		sheet.querySelector( '[data-ai-write]' ).addEventListener( 'click', aiWrite );
	}

	var edit = new URLSearchParams( window.location.search ).get( 'edit' );
	if ( edit ) {
		open( parseInt( edit, 10 ) );
	}
	scoreMissing();
}() );
