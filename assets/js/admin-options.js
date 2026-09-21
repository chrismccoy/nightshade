/**
 * Options page media picker.
 */
( function ( $ ) {
	'use strict';

	$( document ).on( 'click', '.nightshade-media-set', function ( e ) {
		e.preventDefault();
		var field = $( this ).closest( '.nightshade-media-field' );
		var frame = wp.media( { title: 'Select image', library: { type: 'image' }, multiple: false } );

		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			field.find( '.nightshade-media-id' ).val( att.id );
			var url = ( att.sizes && att.sizes.thumbnail ) ? att.sizes.thumbnail.url : att.url;
			field.find( '.nightshade-media-preview' ).html( '<img src="' + url + '" style="display:block;margin-bottom:8px;height:auto;max-width:80px">' );
			field.find( '.nightshade-media-remove' ).show();
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.nightshade-media-remove', function ( e ) {
		e.preventDefault();
		var field = $( this ).closest( '.nightshade-media-field' );
		field.find( '.nightshade-media-id' ).val( '' );
		field.find( '.nightshade-media-preview' ).empty();
		$( this ).hide();
	} );
} )( jQuery );
