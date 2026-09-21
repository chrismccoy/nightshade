/**
 * Gallery: filmstrip stage swapping, contact sheet toggle, and the lightbox.
 */
( () => {
	const stage = document.getElementById( 'stageImg' );
	const strip = [ ...document.querySelectorAll( '.strip-btn' ) ];
	let stripCur = 0;

	if ( stage && strip.length ) {
		const paintStrip = ( el, active ) => {
			el.className = `strip-btn relative shrink-0 w-thumb aspect-strip rounded-tag overflow-hidden border ${ active ? 'border-azure' : 'border-iron hover:border-steel' }`;
			const thumbImg = el.querySelector( 'img' );
			if ( thumbImg ) {
				thumbImg.className = `w-full h-full object-cover ${ active ? '' : 'opacity-60 hover:opacity-100' } transition`;
			}
		};

		strip.forEach( ( thumb, i ) => thumb.addEventListener( 'click', () => {
			const img = thumb.querySelector( 'img' );
			stage.src = thumb.dataset.full || img.src;
			stage.alt = img.alt || '';
			const num = document.getElementById( 'stageNum' );
			const cap = document.getElementById( 'stageCap' );
			if ( num ) {
				num.textContent = String( i + 1 ).padStart( 3, '0' );
			}
			if ( cap ) {
				cap.textContent = thumb.dataset.caption || img.alt || '';
			}

			if ( strip[ stripCur ] && stripCur !== i ) {
				paintStrip( strip[ stripCur ], false );
			}
			paintStrip( thumb, true );
			stripCur = i;
		} ) );
	}

	const sheet = document.getElementById( 'sheet' );
	const sheetBtn = document.getElementById( 'gridToggle' );
	if ( sheet && sheetBtn ) {
		sheetBtn.addEventListener( 'click', () => {
			const open = sheet.classList.toggle( 'hidden' ) === false;
			const label = document.getElementById( 'gridToggleLabel' );
			if ( label ) {
				label.textContent = open ? 'Hide sheet' : 'Contact sheet';
			}
			sheetBtn.classList.toggle( 'text-azure', open );
			sheetBtn.classList.toggle( 'border-cobalt', open );
		} );
	}

	const lb = document.getElementById( 'lightbox' );
	if ( ! lb ) {
		return;
	}

	const lbImg = document.getElementById( 'lbImg' );
	const lbCap = document.getElementById( 'lbCap' );
	const lbNum = document.getElementById( 'lbNum' );
	const lbFile = document.getElementById( 'lbFile' );
	const tiles = [ ...document.querySelectorAll( '#grid [data-frame], #sheet [data-frame]' ) ];
	const list = tiles.length ? tiles : strip;
	let cur = 0;

	const safeUrl = ( url ) => {
		try {
			const u = new URL( url, window.location.href );
			return ( 'http:' === u.protocol || 'https:' === u.protocol ) ? u.href : '';
		} catch ( e ) {
			return '';
		}
	};

	const paint = () => {
		const tile = list[ cur ];
		if ( ! tile ) {
			return;
		}
		const img = tile.querySelector( 'img' );
		const full = tile.dataset.full || ( img && img.src ) || '';
		const alt = ( img && img.alt ) || '';
		if ( lbImg ) {
			lbImg.src = full;
			lbImg.alt = alt;
		}
		if ( lbCap ) {
			lbCap.textContent = tile.dataset.caption || alt || '';
		}
		if ( lbNum ) {
			lbNum.textContent = `${ String( cur + 1 ).padStart( 3, '0' ) } / ${ String( list.length ).padStart( 3, '0' ) }`;
		}
		if ( lbFile ) {
			const href = safeUrl( full );
			if ( href ) {
				lbFile.href = href;
				lbFile.classList.remove( 'hidden' );
			} else {
				lbFile.removeAttribute( 'href' );
				lbFile.classList.add( 'hidden' );
			}
		}
	};

	const open = ( i ) => {
		cur = i;
		paint();
		lb.classList.remove( 'hidden' );
		document.body.style.overflow = 'hidden';
	};
	const close = () => {
		lb.classList.add( 'hidden' );
		document.body.style.overflow = '';
	};
	const step = ( d ) => {
		cur = ( cur + d + list.length ) % list.length;
		paint();
	};

	tiles.forEach( ( tile, i ) => tile.addEventListener( 'click', ( e ) => {
		e.preventDefault();
		open( i );
	} ) );
	if ( ! tiles.length && stage && strip.length ) {
		stage.style.cursor = 'zoom-in';
		stage.addEventListener( 'click', () => open( stripCur ) );
	}

	document.getElementById( 'lbClose' )?.addEventListener( 'click', close );
	document.getElementById( 'lbPrev' )?.addEventListener( 'click', () => step( -1 ) );
	document.getElementById( 'lbNext' )?.addEventListener( 'click', () => step( 1 ) );
	lb.addEventListener( 'click', ( e ) => {
		if ( e.target === lb || e.target.parentElement === lb ) {
			close();
		}
	} );
	document.addEventListener( 'keydown', ( e ) => {
		if ( lb.classList.contains( 'hidden' ) ) {
			return;
		}
		if ( 'Escape' === e.key ) {
			close();
		}
		if ( 'ArrowLeft' === e.key ) {
			step( -1 );
		}
		if ( 'ArrowRight' === e.key ) {
			step( 1 );
		}
	} );
} )();
