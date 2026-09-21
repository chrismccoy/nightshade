/**
 * Scroll to top button.
 */
( () => {
	const btn = document.getElementById( 'nightshade-scroll-top' );
	if ( ! btn ) {
		return;
	}

	const THRESHOLD = 400;
	const reduce = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	let ticking = false;
	const update = () => {
		ticking = false;
		btn.classList.toggle( 'is-visible', window.scrollY > THRESHOLD );
	};
	const onScroll = () => {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( update );
		}
	};

	window.addEventListener( 'scroll', onScroll, { passive: true } );
	update();

	btn.addEventListener( 'click', () => {
		window.scrollTo( { top: 0, behavior: reduce() ? 'auto' : 'smooth' } );
	} );
} )();
