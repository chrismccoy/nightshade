/**
 * AJAX comments
 */
( () => {
	const cfg = window.nightshadeComments;
	const form = document.getElementById( 'commentform' );
	const list = document.getElementById( 'commentList' );
	if ( ! cfg || ! form ) {
		return;
	}

	const noteEl = () => {
		let note = document.getElementById( 'nightshade-comment-note' );
		if ( ! note ) {
			note = document.createElement( 'p' );
			note.id = 'nightshade-comment-note';
			form.appendChild( note );
		}
		return note;
	};

	form.addEventListener( 'submit', async ( e ) => {
		e.preventDefault();

		const fd = new FormData( form );
		const payload = {
			post_id: cfg.postId,
			author: fd.get( 'author' ) || '',
			email: fd.get( 'email' ) || '',
			url: fd.get( 'url' ) || '',
			comment: fd.get( 'comment' ) || '',
			parent: fd.get( 'comment_parent' ) || 0,
		};

		const submit = form.querySelector( '[type="submit"]' );
		if ( submit ) {
			submit.disabled = true;
		}
		const note = noteEl();
		note.className = 'mt-3 font-mono text-eyebrow text-smoke';
		note.textContent = '';

		const postComment = ( nonce ) =>
			fetch( cfg.root + 'comment', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': nonce,
				},
				body: JSON.stringify( payload ),
			} );

		try {
			let res = await postComment( cfg.nonce );

			// A cached page can carry a stale nonce; refresh once and retry.
			if ( 403 === res.status ) {
				try {
					const nres = await fetch( cfg.root + 'nonce' );
					if ( nres.ok ) {
						cfg.nonce = ( await nres.json() ).nonce;
						res = await postComment( cfg.nonce );
					}
				} catch ( e ) {
					/* fall through to the response handling below */
				}
			}

			const data = await res.json();

			if ( ! res.ok ) {
				note.className = 'mt-3 font-mono text-eyebrow text-live';
				note.textContent = ( data && data.message ) || 'Could not post comment.';
			} else if ( data.approved && data.html ) {
				if ( list ) {
					list.insertAdjacentHTML( 'beforeend', data.html );
				}
				form.reset();
				note.className = 'mt-3 font-mono text-eyebrow text-ok';
				note.textContent = 'Comment posted.';
			} else {
				form.reset();
				note.className = 'mt-3 font-mono text-eyebrow text-warn';
				note.textContent = data.message || 'Your comment is awaiting moderation.';
			}
		} catch ( err ) {
			note.className = 'mt-3 font-mono text-eyebrow text-live';
			note.textContent = 'Network error. Please try again.';
		} finally {
			if ( submit ) {
				submit.disabled = false;
			}
		}
	} );
} )();
