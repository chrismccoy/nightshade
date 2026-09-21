/**
 * Post likes
 */
( () => {
	const cfg = window.nightshadeLike;
	const btn = document.getElementById( 'likeBtn' );
	if ( ! cfg || ! btn ) {
		return;
	}

	const STORE = 'nightshadeLiked';
	const count = document.getElementById( 'likeCount' );
	let busy = false;

	const readStore = () => {
		try {
			const raw = JSON.parse( window.localStorage.getItem( STORE ) || '[]' );
			return Array.isArray( raw ) ? raw.map( Number ).filter( Boolean ) : [];
		} catch ( e ) {
			return [];
		}
	};

	const writeStore = ( ids ) => {
		try {
			window.localStorage.setItem( STORE, JSON.stringify( ids.slice( -500 ) ) );
		} catch ( e ) {
			/* Private mode or a full quota: the count still updated server-side. */
		}
	};

	const postId = Number( cfg.postId );
	let liked = readStore().includes( postId );

	const paint = () => {
		btn.setAttribute( 'aria-pressed', String( liked ) );
		const icon = btn.querySelector( 'i' );
		if ( icon ) {
			icon.className = `fa-${ liked ? 'solid' : 'regular' } fa-heart text-meta`;
		}
		btn.classList.toggle( 'text-azure', liked );
		btn.classList.toggle( 'border-cobalt', liked );
	};

	paint();

	const postLike = ( nonce ) =>
		fetch( cfg.root + 'like', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': nonce,
			},
			body: JSON.stringify( { post_id: postId, liked } ),
		} );

	btn.addEventListener( 'click', async () => {
		if ( busy ) {
			return;
		}
		busy = true;

		try {
			let res = await postLike( cfg.nonce );

			if ( 403 === res.status ) {
				try {
					const nres = await fetch( cfg.root + 'nonce' );
					if ( nres.ok ) {
						cfg.nonce = ( await nres.json() ).nonce;
						res = await postLike( cfg.nonce );
					}
				} catch ( e ) {
					/* fall through to the ok check below */
				}
			}

			if ( ! res.ok ) {
				throw new Error( 'request failed' );
			}

			const data = await res.json();
			liked = !! data.liked;

			const ids = readStore().filter( ( id ) => id !== postId );
			if ( liked ) {
				ids.push( postId );
			}
			writeStore( ids );

			if ( count ) {
				count.textContent = data.display;
			}
			paint();
		} catch ( err ) {
			/* Leave the UI unchanged on failure. */
		} finally {
			busy = false;
		}
	} );
} )();
