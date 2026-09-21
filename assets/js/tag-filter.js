/**
 * A–Z filter on the Tags A–Z page template.
 */
( () => {
	const reduce = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	const azBtns = [ ...document.querySelectorAll( '.az-btn' ) ];
	if ( ! azBtns.length ) {
		return;
	}

	const setLetter = ( letter ) => {
		document.querySelectorAll( '[data-section]' ).forEach( ( section ) => {
			section.classList.toggle( 'hidden', 'all' !== letter && section.dataset.section !== letter );
		} );
		azBtns.forEach( ( b ) => {
			const on = b.dataset.letter === letter;
			const wide = 'all' === b.dataset.letter;
			b.className = `az-btn shrink-0 ${ wide ? 'h-8 px-3 uppercase tracking-[0.08em]' : 'w-8 h-8' } rounded-card font-mono text-[11px] leading-none ` +
				( on
					? 'bg-azure-deep text-white'
					: 'border border-iron bg-carbon text-smoke hover:text-azure hover:border-cobalt hover:bg-cobalt-ink transition' );
		} );
		window.scrollTo( { top: 0, behavior: reduce() ? 'auto' : 'smooth' } );
	};

	azBtns.forEach( ( b ) => b.addEventListener( 'click', () => setLetter( b.dataset.letter ) ) );
} )();
