/**
 * Reading progress bar
 */
( () => {
	const progress = document.getElementById( 'progress' );
	const article = document.querySelector( 'article' );
	if ( ! progress || ! article ) {
		return;
	}

	let start = 0;
	let end = 1;
	const measure = () => {
		start = article.offsetTop;
		end = start + article.offsetHeight - window.innerHeight;
	};

	let ticking = false;
	const paint = () => {
		ticking = false;
		const pct = Math.min( 100, Math.max( 0, ( ( window.scrollY - start ) / Math.max( 1, end - start ) ) * 100 ) );
		progress.style.width = pct + '%';
	};
	const onScroll = () => {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( paint );
		}
	};
	const onResize = () => {
		measure();
		onScroll();
	};

	measure();
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	window.addEventListener( 'resize', onResize, { passive: true } );
	paint();
} )();
