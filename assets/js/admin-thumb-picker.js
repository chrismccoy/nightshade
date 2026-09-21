/**
 * Video frame picker. Captures a frame from the post's video in-browser,
 * uploads it to the Media Library, and sets it as the featured image live.
 */
( function () {
	'use strict';

	if ( typeof window.nightshadeThumbPicker === 'undefined' ) {
		return;
	}
	var config = window.nightshadeThumbPicker;
	var i18n   = config.i18n || {};

	var wrapper    = document.querySelector( '[data-nightshade-thumb-picker]' );
	var video      = document.querySelector( '[data-nightshade-thumb-video]' );
	var captureBtn = document.querySelector( '[data-nightshade-thumb-capture]' );
	var status     = document.querySelector( '[data-nightshade-thumb-status]' );
	var modeBtns   = document.querySelectorAll( '[data-nightshade-thumb-mode]' );
	var panes      = document.querySelectorAll( '[data-nightshade-thumb-pane]' );
	var grid       = document.querySelector( '[data-nightshade-thumb-grid]' );
	var countInput  = document.querySelector( '[data-nightshade-thumb-count]' );
	var countInputR = document.querySelector( '[data-nightshade-thumb-count-random]' );
	var timecodeInp = document.querySelector( '[data-nightshade-thumb-timecode]' );

	if ( ! wrapper || ! video ) {
		return;
	}

	function deferredUrl() {
		return ( video.dataset && video.dataset.deferredSrc ) ? video.dataset.deferredSrc.trim() : '';
	}

	function setStatus( msg, kind ) {
		if ( ! status ) {
			return;
		}
		status.textContent = msg;
		status.style.color = kind === 'error' ? '#b32d2e' : ( kind === 'success' ? '#1d8348' : '' );
	}

	var loaded = false;
	function loadVideo() {
		if ( loaded ) {
			return;
		}
		var url = deferredUrl();
		if ( ! url ) {
			return;
		}
		loaded = true;
		video.setAttribute( 'src', url );
		if ( video.preload === 'none' ) {
			video.preload = 'metadata';
		}
		try { video.load(); } catch ( e ) {}
	}
	wrapper.addEventListener( 'pointerdown', loadVideo, { once: true } );
	wrapper.addEventListener( 'focusin', loadVideo, { once: true } );

	function clearGrid() {
		if ( ! grid ) {
			return;
		}
		while ( grid.firstChild ) {
			grid.removeChild( grid.firstChild );
		}
		grid.hidden = true;
	}
	function activateMode( mode ) {
		modeBtns.forEach( function ( b ) {
			var on = b.dataset.nightshadeThumbMode === mode;
			b.classList.toggle( 'is-active', on );
			b.classList.toggle( 'button-primary', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		panes.forEach( function ( p ) {
			p.hidden = p.dataset.nightshadeThumbPane !== mode;
		} );
		clearGrid();
		setStatus( '', false );
	}
	modeBtns.forEach( function ( b ) {
		b.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			loadVideo();
			activateMode( b.dataset.nightshadeThumbMode );
		} );
	} );

	function seekTo( time ) {
		return new Promise( function ( resolve, reject ) {
			var done = false;
			function onSeeked() {
				if ( done ) { return; }
				done = true;
				video.removeEventListener( 'seeked', onSeeked );
				video.removeEventListener( 'error', onError );
				resolve();
			}
			function onError() {
				if ( done ) { return; }
				done = true;
				video.removeEventListener( 'seeked', onSeeked );
				video.removeEventListener( 'error', onError );
				reject( new Error( i18n.seekFail || 'Seek failed.' ) );
			}
			video.addEventListener( 'seeked', onSeeked );
			video.addEventListener( 'error', onError );
			try { video.currentTime = time; } catch ( err ) { onError(); }
		} );
	}
	function frameToCanvas() {
		if ( ! video.videoWidth || ! video.videoHeight ) { return null; }
		var c = document.createElement( 'canvas' );
		c.width = video.videoWidth;
		c.height = video.videoHeight;
		var ctx = c.getContext( '2d' );
		try { ctx.drawImage( video, 0, 0, c.width, c.height ); } catch ( e ) { return null; }
		try { c.toDataURL( 'image/jpeg', 0.01 ); } catch ( e ) { return null; }
		return c;
	}
	function canvasToBlob( canvas ) {
		return new Promise( function ( resolve, reject ) {
			canvas.toBlob( function ( b ) {
				b ? resolve( b ) : reject( new Error( 'toBlob null' ) );
			}, 'image/jpeg', 0.92 );
		} );
	}

	async function uploadBlob( blob ) {
		var fd = new FormData();
		fd.append( 'file', blob, 'thumb-' + config.postId + '-' + Date.now() + '.jpg' );
		fd.append( 'post', String( config.postId ) );
		var res = await fetch( config.mediaUrl, { method: 'POST', headers: { 'X-WP-Nonce': config.restNonce }, body: fd } );
		if ( ! res.ok ) {
			var text = await res.text().catch( function () { return ''; } );
			throw new Error( text || ( i18n.uploadFail || 'Upload failed.' ) );
		}
		return await res.json();
	}
	async function attachThumbnail( attachmentId ) {
		var res = await fetch( config.thumbnailUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.restNonce },
			body: JSON.stringify( { attachment_id: attachmentId } ),
		} );
		if ( ! res.ok ) {
			var text = await res.text().catch( function () { return ''; } );
			throw new Error( text || ( i18n.setFail || 'Set failed.' ) );
		}
		return await res.json();
	}
	function refreshFeaturedImagePreview( attachmentId, previewHtml ) {
		var inside = document.querySelector( '#postimagediv .inside' );
		if ( inside && previewHtml ) {
			while ( inside.firstChild ) { inside.removeChild( inside.firstChild ); }
			var doc = new DOMParser().parseFromString( previewHtml, 'text/html' );
			var frag = document.createDocumentFragment();
			Array.prototype.slice.call( doc.body.childNodes ).forEach( function ( n ) { frag.appendChild( n ); } );
			inside.appendChild( frag );
		}
		var hidden = document.getElementById( '_thumbnail_id' );
		if ( hidden ) {
			hidden.value = String( attachmentId );
			hidden.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		if ( window.wp && wp.media && wp.media.featuredImage ) {
			try { wp.media.featuredImage.set( attachmentId ); } catch ( e ) {}
		}
	}
	async function captureAndUpload( canvas ) {
		setStatus( i18n.uploading || 'Uploading…' );
		var blob = await canvasToBlob( canvas );
		var attachment = await uploadBlob( blob );
		if ( ! attachment || ! attachment.id ) { throw new Error( i18n.uploadFail || 'Upload failed.' ); }
		setStatus( i18n.setting || 'Setting featured image…' );
		var result = await attachThumbnail( attachment.id );
		refreshFeaturedImagePreview( ( result && result.attachment_id ) || attachment.id, ( result && result.preview_html ) || '' );
		setStatus( i18n.success || 'Featured image updated.', 'success' );
	}
	async function captureAtTime( time ) {
		if ( ! video.duration || ! isFinite( video.duration ) ) {
			setStatus( i18n.noDuration || 'Wait for the video to load.', 'error' );
			return;
		}
		try {
			setStatus( i18n.capturing || 'Capturing…' );
			await seekTo( Math.max( 0, Math.min( video.duration - 0.01, time ) ) );
			var c = frameToCanvas();
			if ( ! c ) { setStatus( i18n.tainted || 'CORS-blocked.', 'error' ); return; }
			await captureAndUpload( c );
		} catch ( err ) {
			setStatus( err.message || ( i18n.uploadFail || 'Upload failed.' ), 'error' );
		}
	}

	function formatTime( s ) {
		s = Math.max( 0, Math.floor( s ) );
		var m = Math.floor( s / 60 );
		var r = s % 60;
		return m + ':' + String( r ).padStart( 2, '0' );
	}
	function buildOffsets( count, kind ) {
		var dur = video.duration;
		if ( ! dur || ! isFinite( dur ) ) { return []; }
		var out = [];
		if ( kind === 'random' ) {
			for ( var i = 0; i < count; i++ ) { out.push( Math.random() * dur ); }
		} else {
			for ( var j = 1; j <= count; j++ ) { out.push( ( dur * j ) / ( count + 1 ) ); }
		}
		return out;
	}
	async function generateGrid( count, kind ) {
		if ( ! grid ) { return; }
		if ( ! video.duration || ! isFinite( video.duration ) ) {
			setStatus( i18n.noDuration || 'Wait for the video to load.', 'error' );
			return;
		}
		clearGrid();
		grid.hidden = false;
		setStatus( i18n.capturing || 'Capturing…' );
		var offsets = buildOffsets( count, kind );
		if ( ! offsets.length ) { setStatus( i18n.noDuration || 'No duration.', 'error' ); return; }

		for ( var i = 0; i < offsets.length; i++ ) {
			setStatus( ( i18n.frameProgress || 'Capturing %1 of %2' ).replace( '%1', String( i + 1 ) ).replace( '%2', String( offsets.length ) ) );
			try {
				await seekTo( Math.min( video.duration - 0.01, offsets[ i ] ) );
			} catch ( err ) {
				setStatus( err.message || 'Seek failed.', 'error' );
				return;
			}
			var c = frameToCanvas();
			if ( ! c ) { setStatus( i18n.tainted || 'CORS-blocked.', 'error' ); return; }

			var tile = document.createElement( 'button' );
			tile.type = 'button';
			tile.className = 'nightshade-thumb-tile';
			tile.setAttribute( 'role', 'radio' );
			tile.setAttribute( 'aria-checked', 'false' );
			tile.setAttribute( 'aria-label', ( i18n.tileLabel || 'Thumbnail at %s' ).replace( '%s', formatTime( offsets[ i ] ) ) );

			var display = document.createElement( 'canvas' );
			var dw = 160;
			var dh = Math.round( ( c.height / c.width ) * dw );
			display.width = dw;
			display.height = dh;
			display.getContext( '2d' ).drawImage( c, 0, 0, dw, dh );
			tile.appendChild( display );

			var time = document.createElement( 'span' );
			time.className = 'nightshade-thumb-tile-time';
			time.textContent = formatTime( offsets[ i ] );
			tile.appendChild( time );

			tile._sourceCanvas = c;
			tile.addEventListener( 'click', ( function ( t ) {
				return async function () {
					if ( t.disabled ) { return; }
					grid.querySelectorAll( '.nightshade-thumb-tile' ).forEach( function ( x ) {
						x.classList.remove( 'is-selected' );
						x.setAttribute( 'aria-checked', 'false' );
					} );
					t.classList.add( 'is-selected' );
					t.setAttribute( 'aria-checked', 'true' );
					grid.querySelectorAll( '.nightshade-thumb-tile' ).forEach( function ( x ) { x.disabled = true; } );
					try {
						await captureAndUpload( t._sourceCanvas );
					} catch ( err ) {
						setStatus( err.message || ( i18n.uploadFail || 'Upload failed.' ), 'error' );
					} finally {
						grid.querySelectorAll( '.nightshade-thumb-tile' ).forEach( function ( x ) { x.disabled = false; } );
					}
				};
			} )( tile ) );

			grid.appendChild( tile );
		}
		setStatus( i18n.pickOne || 'Pick the best frame.', '' );
	}

	function parseTimecode( raw ) {
		if ( ! raw ) { return null; }
		raw = String( raw ).trim();
		if ( /^\d+(\.\d+)?$/.test( raw ) ) { return parseFloat( raw ); }
		var parts = raw.split( ':' ).map( function ( p ) { return parseFloat( p ); } );
		if ( parts.some( function ( p ) { return isNaN( p ); } ) ) { return null; }
		if ( parts.length === 2 ) { return parts[ 0 ] * 60 + parts[ 1 ]; }
		if ( parts.length === 3 ) { return parts[ 0 ] * 3600 + parts[ 1 ] * 60 + parts[ 2 ]; }
		return null;
	}

	document.querySelectorAll( '[data-nightshade-thumb-action]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			loadVideo();
			var action = btn.dataset.nightshadeThumbAction;
			if ( action === 'first' ) {
				captureAtTime( 0 );
			} else if ( action === 'generate' ) {
				generateGrid( Math.max( 1, Math.min( 12, parseInt( countInput.value, 10 ) || 4 ) ), 'generate' );
			} else if ( action === 'random' ) {
				generateGrid( Math.max( 1, Math.min( 12, parseInt( countInputR.value, 10 ) || 4 ) ), 'random' );
			} else if ( action === 'timecode' ) {
				var t = parseTimecode( timecodeInp.value );
				if ( t === null ) { setStatus( i18n.badTimecode || 'Bad timecode.', 'error' ); return; }
				captureAtTime( t );
			}
		} );
	} );

	if ( captureBtn ) {
		captureBtn.addEventListener( 'click', function () {
			loadVideo();
			if ( ! video.duration || ! isFinite( video.duration ) ) {
				setStatus( i18n.noDuration || 'Wait for the video to load.', 'error' );
				return;
			}
			captureAtTime( video.currentTime || 0 );
		} );
	}
} )();
