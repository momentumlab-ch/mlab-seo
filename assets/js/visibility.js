/** Explicit, reviewable AEO/GEO draft workflow. @package MomentumLab\SEO */
( function ( wp ) {
	'use strict';
	var __ = wp.i18n.__;
	document.querySelectorAll( '.mlab-seo-visibility-ai' ).forEach( function ( root ) {
		var path = '/mlab-seo/v1/ai/visibility/' + Number( root.dataset.postId );
		var consent = root.querySelector( '.mlab-seo-visibility-consent' );
		var generate = root.querySelector( '.mlab-seo-visibility-generate' );
		var result = root.querySelector( '.mlab-seo-visibility-result' );
		var status = root.querySelector( '.mlab-seo-visibility-status' );
		var insert = root.querySelector( '.mlab-seo-visibility-insert' );
		var busy = false, current = null;
		function editor() { return wp.data.select( 'core/editor' ); }
		function blockEditor() { return wp.data.select( 'core/block-editor' ); }
		function dirty() {
			var e = editor();
			if ( e && e.isEditedPostDirty ) { return e.isEditedPostDirty() || e.isSavingPost(); }
			return window.tinymce && window.tinymce.get( 'content' ) && window.tinymce.get( 'content' ).isDirty();
		}
		function draw( response ) {
			current = response;
			var d = response.draft && response.draft.data;
			result.hidden = ! d;
			if ( ! d ) { status.textContent = __( 'No saved draft.', 'mlab-seo' ); return; }
			var text = ( d.heading || '' ) + '\n\n' + d.answer;
			( d.sources || [] ).forEach( function ( s ) { text += '\n' + s.label + ': ' + s.url; } );
			( d.faqs || [] ).forEach( function ( f ) { text += '\n\n' + f.question + '\n' + f.answer; } );
			if ( d.recommendations.length ) {
				text += '\n\n' + __( 'Review suggestions (not inserted):', 'mlab-seo' );
				d.recommendations.forEach( function ( tip ) { text += '\n• ' + tip; } );
			}
			root.querySelector( '.mlab-seo-visibility-text' ).value = text;
			insert.hidden = ! blockEditor();
			insert.disabled = !! response.stale;
			status.textContent = response.stale ? __( 'The saved page changed. Create a fresh draft before inserting.', 'mlab-seo' ) : __( 'Draft ready. Check every fact and source. Insertion changes the editor; publish only after review.', 'mlab-seo' );
		}
		async function run( action ) {
			if ( busy ) { return; }
			busy = true;
			root.setAttribute( 'aria-busy', 'true' );
			root.querySelectorAll( 'button' ).forEach( function ( b ) { b.disabled = true; } );
			try { await action(); }
			catch ( error ) { status.textContent = error.message || __( 'Request failed. Please try again.', 'mlab-seo' ); }
			finally {
				busy = false;
				root.removeAttribute( 'aria-busy' );
				root.querySelectorAll( 'button' ).forEach( function ( b ) { b.disabled = false; } );
				generate.disabled = ! consent.checked;
				insert.disabled = !! ( current && current.stale );
			}
		}
		consent.addEventListener( 'change', function () { generate.disabled = busy || ! consent.checked; } );
		generate.addEventListener( 'click', function () {
			if ( ! consent.checked ) { return; }
			run( async function () {
				if ( dirty() ) { throw new Error( __( 'Save the page first so the AI uses your current content.', 'mlab-seo' ) ); }
				status.textContent = __( 'Creating draft… You can continue after the provider responds.', 'mlab-seo' );
				draw( await wp.apiFetch( { path: path, method: 'POST' } ) );
			} );
		} );
		root.querySelector( '.mlab-seo-visibility-load' ).addEventListener( 'click', function () {
			run( async function () { draw( await wp.apiFetch( { path: path } ) ); } );
		} );
		root.querySelector( '.mlab-seo-visibility-discard' ).addEventListener( 'click', function () {
			run( async function () { draw( await wp.apiFetch( { path: path, method: 'DELETE' } ) ); } );
		} );
		insert.addEventListener( 'click', function () {
			run( async function () {
				if ( dirty() ) { throw new Error( __( 'Save your current changes, then load or regenerate the draft.', 'mlab-seo' ) ); }
				var fresh = await wp.apiFetch( { path: path } );
				draw( fresh );
				if ( ! fresh.draft || fresh.stale || dirty() ) { return; }
				var d = fresh.draft.data, be = blockEditor();
				if ( ! be || ! wp.blocks.getBlockType( 'mlab-seo/answer' ) || ! wp.blocks.getBlockType( 'mlab-seo/faq' ) ) {
					throw new Error( __( 'Use the block editor, or copy the reviewed text manually.', 'mlab-seo' ) );
				}
				if ( be.canInsertBlockType && ( ! be.canInsertBlockType( 'mlab-seo/answer' ) || ( d.faqs.length && ! be.canInsertBlockType( 'mlab-seo/faq' ) ) ) ) {
					throw new Error( __( 'This template does not allow these blocks. Copy the reviewed text manually.', 'mlab-seo' ) );
				}
				var blocks = [ wp.blocks.createBlock( 'mlab-seo/answer', { heading: d.heading, answer: d.answer, sources: d.sources, reviewed: '' } ) ];
				if ( d.faqs.length ) {
					// FAQ uses RichText; encode provider text before placing it into HTML-valued attributes.
					var escape = function ( text ) { var node = document.createElement( 'span' ); node.textContent = text; return node.innerHTML; };
					blocks.push( wp.blocks.createBlock( 'mlab-seo/faq', { items: d.faqs.map( function ( f ) { return { question: escape( f.question ), answer: escape( f.answer ) }; } ) } ) );
				}
				wp.data.dispatch( 'core/block-editor' ).insertBlocks( blocks );
				status.textContent = __( 'Inserted into the editor. Review and edit the blocks before saving or publishing. The saved AI draft is kept until you discard it.', 'mlab-seo' );
			} );
		} );
	} );
}( window.wp ) );
