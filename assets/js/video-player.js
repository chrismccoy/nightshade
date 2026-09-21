/**
 * Custom video player
 */
( () => {
	const video = document.getElementById( 'nsVideo' );
	if ( ! video ) {
		return;
	}

	const big = document.getElementById( 'playBtn' );
	const small = document.getElementById( 'playSmall' );
	const fill = document.getElementById( 'scrubFill' );
	const scrub = document.getElementById( 'scrub' );
	const time = document.getElementById( 'chapNow' );

	const setIcons = ( playing ) => {
		const name = playing ? 'fa-pause' : 'fa-play';
		if ( small ) {
			const i = small.querySelector( 'i' );
			if ( i ) {
				i.className = `fa-solid ${ name } text-eyebrow ${ playing ? '' : 'ml-0.5' }`;
			}
		}
		if ( big ) {
			const i = big.querySelector( 'i' );
			if ( i ) {
				i.className = `fa-solid ${ name } text-play ${ playing ? '' : 'ml-1' }`;
			}
			big.style.opacity = playing ? '0' : '1';
			big.style.pointerEvents = playing ? 'none' : 'auto';
		}
	};

	const toggle = () => {
		if ( video.paused ) {
			video.play();
		} else {
			video.pause();
		}
	};

	if ( big ) {
		big.addEventListener( 'click', toggle );
	}
	if ( small ) {
		small.addEventListener( 'click', toggle );
	}
	video.addEventListener( 'play', () => setIcons( true ) );
	video.addEventListener( 'pause', () => setIcons( false ) );

	const fmt = ( s ) => {
		s = Math.max( 0, s | 0 );
		const m = ( s / 60 ) | 0;
		const ss = String( s % 60 ).padStart( 2, '0' );
		return `${ m }:${ ss }`;
	};

	video.addEventListener( 'timeupdate', () => {
		if ( video.duration && fill ) {
			fill.style.width = ( video.currentTime / video.duration ) * 100 + '%';
		}
		if ( time ) {
			time.textContent = fmt( video.currentTime );
		}
		if ( scrub ) {
			scrub.setAttribute( 'aria-valuenow', String( video.duration ? Math.round( ( video.currentTime / video.duration ) * 100 ) : 0 ) );
		}
	} );

	if ( scrub ) {
		scrub.addEventListener( 'click', ( e ) => {
			const rect = scrub.getBoundingClientRect();
			const ratio = ( e.clientX - rect.left ) / rect.width;
			if ( video.duration ) {
				video.currentTime = Math.min( 1, Math.max( 0, ratio ) ) * video.duration;
			}
		} );
		scrub.addEventListener( 'keydown', ( e ) => {
			if ( ! video.duration ) {
				return;
			}
			if ( 'ArrowRight' === e.key ) {
				video.currentTime = Math.min( video.duration, video.currentTime + 5 );
			}
			if ( 'ArrowLeft' === e.key ) {
				video.currentTime = Math.max( 0, video.currentTime - 5 );
			}
		} );
	}
} )();
