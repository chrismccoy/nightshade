/**
 * Mobile drawer toggle and in page smooth scrolling.
 */
( () => {
	const reduce = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	const btn = document.getElementById( 'menuBtn' );
	const bar = document.getElementById( 'sidebar' );
	const backdrop = document.getElementById( 'sidebarBackdrop' );

	if ( btn && bar ) {
		const icon = document.getElementById( 'menuIcon' );
		const fBtn = document.getElementById( 'bottomMenuBtn' );
		const fIcon = document.getElementById( 'bottomMenuIcon' );
		const isOpen = () => ! bar.classList.contains( '-translate-x-full' );

		const setOpen = ( open ) => {
			bar.classList.toggle( '-translate-x-full', ! open );
			if ( backdrop ) {
				backdrop.classList.toggle( 'hidden', ! open );
			}
			if ( icon ) {
				icon.className = `fa-solid ${ open ? 'fa-xmark' : 'fa-bars' } text-card`;
			}
			if ( fIcon ) {
				fIcon.className = `fa-solid ${ open ? 'fa-xmark' : 'fa-bars' } text-navicon leading-none`;
			}
			if ( fBtn ) {
				fBtn.classList.toggle( 'text-azure', open );
			}
			btn.setAttribute( 'aria-expanded', String( open ) );
			btn.setAttribute( 'aria-label', open ? 'Close menu' : 'Open menu' );
			document.body.style.overflow = open ? 'hidden' : '';
		};

		btn.addEventListener( 'click', () => setOpen( ! isOpen() ) );
		if ( fBtn ) {
			fBtn.addEventListener( 'click', () => setOpen( ! isOpen() ) );
		}
		if ( backdrop ) {
			backdrop.addEventListener( 'click', () => setOpen( false ) );
		}
		bar.addEventListener( 'click', ( e ) => {
			if ( e.target.closest( 'a' ) && window.innerWidth < 1024 ) {
				setOpen( false );
			}
		} );
		window.addEventListener( 'resize', () => {
			if ( window.innerWidth >= 1024 ) {
				setOpen( false );
			}
		} );
		document.addEventListener( 'keydown', ( e ) => {
			if ( 'Escape' === e.key && isOpen() ) {
				setOpen( false );
			}
		} );
	}

	document.querySelectorAll( 'a[href^="#"]' ).forEach( ( link ) => {
		link.addEventListener( 'click', ( e ) => {
			const id = link.getAttribute( 'href' ).slice( 1 );
			if ( ! id ) {
				return;
			}
			const target = document.getElementById( id );
			if ( ! target ) {
				return;
			}
			e.preventDefault();
			target.scrollIntoView( { behavior: reduce() ? 'auto' : 'smooth', block: 'start' } );
			target.setAttribute( 'tabindex', '-1' );
			target.focus( { preventScroll: true } );
		} );
	} );
} )();
