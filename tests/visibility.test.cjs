/* Editor workflow regressions: node tests/visibility.test.cjs. No DOM library needed. */
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const path = require( 'node:path' );
function element() {
	return { disabled: false, hidden: false, checked: false, value: '', textContent: '', handlers: {},
		addEventListener( event, callback ) { this.handlers[ event ] = callback; },
		setAttribute() {}, removeAttribute() {} };
}
const names = [ 'consent', 'generate', 'result', 'status', 'insert', 'text', 'load', 'discard' ];
const elements = Object.fromEntries( names.map( name => [ name, element() ] ) );
const root = { dataset: { postId: '12' }, setAttribute() {}, removeAttribute() {},
	querySelector( selector ) { return elements[ selector.replace( '.mlab-seo-visibility-', '' ) ]; },
	querySelectorAll() { return [ elements.generate, elements.load, elements.insert, elements.discard ]; } };
let dirty = false, stale = false, saved = true, calls = [], inserted = [], deferred = null;
const data = { heading: '<img src=x onerror=bad()>', answer: 'Answer', sources: [], reviewed: '',
	faqs: [ { question: '<unsafe>', answer: 'Safe & plain' } ], recommendations: [ 'Verify' ] };
const wp = { i18n: { __: text => text },
	apiFetch: async args => { calls.push( args ); if ( deferred ) { await deferred; } if ( args.method === 'DELETE' ) { saved = false; } return { draft: saved ? { data } : null, stale }; },
	data: { select: name => name === 'core/editor' ? { isEditedPostDirty: () => dirty, isSavingPost: () => false } : { canInsertBlockType: () => true }, dispatch: () => ( { insertBlocks: blocks => inserted.push( blocks ) } ) },
	blocks: { getBlockType: () => true, createBlock: ( name, attributes ) => ( { name, attributes } ) } };
const document = { querySelectorAll: () => [ root ], createElement: () => ( { textContent: '', get innerHTML() { return this.textContent.replaceAll( '&', '&amp;' ).replaceAll( '<', '&lt;' ).replaceAll( '>', '&gt;' ); } } ) };
vm.runInNewContext( fs.readFileSync( path.join( __dirname, '../assets/js/visibility.js' ), 'utf8' ), { window: { wp }, document, Error, Number } );
const tick = () => new Promise( resolve => setImmediate( resolve ) );
const click = async name => { elements[ name ].handlers.click(); await tick(); };
( async () => {
	assert.equal( calls.length, 0, 'opening editor sends no requests' );
	await click( 'generate' ); assert.equal( calls.length, 0, 'explicit content consent required' );
	elements.consent.checked = true; elements.consent.handlers.change();
	dirty = true; await click( 'generate' ); assert.equal( calls.length, 0, 'unsaved edits are not silently omitted' );
	dirty = false; await click( 'generate' );
	assert.equal( calls[0].method, 'POST' ); assert.equal( inserted.length, 0, 'generation never inserts content' );
	assert.ok( elements.text.value.includes( '<img src=x onerror=bad()>' ), 'preview is plain textarea text' );
	stale = true; await click( 'load' ); assert.equal( elements.insert.disabled, true );
	await click( 'insert' ); assert.equal( inserted.length, 0, 'stale draft cannot be inserted' );
	stale = false; dirty = true; await click( 'insert' ); assert.equal( inserted.length, 0 );
	dirty = false; await click( 'insert' );
	assert.equal( inserted.length, 1, 'insertion requires explicit action' );
	assert.equal( inserted[0][0].name, 'mlab-seo/answer' );
	assert.equal( inserted[0][0].attributes.reviewed, '', 'no automatic fact-check date' );
	assert.equal( inserted[0][1].attributes.items[0].question, '&lt;unsafe&gt;', 'FAQ RichText escapes plain provider output' );
	assert.equal( inserted[0][1].attributes.items[0].answer, 'Safe &amp; plain' );
	let release; deferred = new Promise( resolve => { release = resolve; } );
	const before = calls.length;
	elements.generate.handlers.click(); elements.generate.handlers.click();
	assert.equal( calls.length, before + 1, 'double-click sends one request' );
	release(); deferred = null; await tick();
	await click( 'discard' ); assert.equal( calls.at( -1 ).method, 'DELETE' ); assert.equal( elements.result.hidden, true );
	console.log( 'PASS: editor consent, saved-content checks, stale draft handling, safe insertion and duplicate-request guard' );
} )().catch( error => { console.error( error ); process.exitCode = 1; } );
