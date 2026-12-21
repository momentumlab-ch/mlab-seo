/** Visible answer and source editor. @package MomentumLab\SEO */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement, c = wp.components, __ = wp.i18n.__;
	wp.blocks.registerBlockType( 'mlab-seo/answer', {
		apiVersion: 3,
		title: __( 'Answer & sources (MomentumLab SEO)', 'mlab-seo' ),
		description: __( 'A visible answer with references and an optional date you actually reviewed it.', 'mlab-seo' ),
		category: 'text', icon: 'format-quote', keywords: [ 'AEO', 'GEO', 'answer', 'sources' ],
		attributes: {
			heading: { type: 'string', default: '' }, answer: { type: 'string', default: '' },
			sources: { type: 'array', default: [] }, reviewed: { type: 'string', default: '' }
		},
		supports: { html: false, anchor: true },
		edit: function ( props ) {
			var a = props.attributes;
			function changeSource( index, key, value ) {
				props.setAttributes( { sources: a.sources.map( function ( source, i ) {
					var next = Object.assign( {}, source );
					if ( i === index ) { next[ key ] = value; }
					return next;
				} ) } );
			}
			return el( 'div', wp.blockEditor.useBlockProps(),
				el( c.TextControl, { label: __( 'Heading or question', 'mlab-seo' ), value: a.heading, onChange: function ( value ) { props.setAttributes( { heading: value } ); } } ),
				el( c.TextareaControl, { label: __( 'Answer', 'mlab-seo' ), value: a.answer, rows: 5, onChange: function ( value ) { props.setAttributes( { answer: value } ); } } ),
				a.sources.map( function ( source, i ) {
					return el( 'div', { key: i },
						el( c.TextControl, { label: __( 'Source title', 'mlab-seo' ), value: source.label, onChange: function ( value ) { changeSource( i, 'label', value ); } } ),
						el( c.TextControl, { label: __( 'Source URL (https://…)', 'mlab-seo' ), type: 'url', value: source.url, onChange: function ( value ) { changeSource( i, 'url', value ); } } ),
						el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { props.setAttributes( { sources: a.sources.filter( function ( s, n ) { return n !== i; } ) } ); } }, __( 'Remove source', 'mlab-seo' ) )
					);
				} ),
				a.sources.length < 10 ? el( c.Button, { variant: 'secondary', onClick: function () { props.setAttributes( { sources: a.sources.concat( [ { label: '', url: '' } ] ) } ); } }, __( 'Add source', 'mlab-seo' ) ) : null,
				el( c.TextControl, { label: __( 'Last reviewed (optional)', 'mlab-seo' ), type: 'date', value: a.reviewed, help: __( 'Set this only after checking the facts. It is never filled by AI.', 'mlab-seo' ), onChange: function ( value ) { props.setAttributes( { reviewed: value } ); } } )
			);
		},
		save: function () { return null; }
	} );
}( window.wp ) );
