/**
 * Arrow key navigation.
 */
( () => {
	const nav = window.nightshadeKeyNav || {};
	const prev = typeof nav.prev === 'string' ? nav.prev : '';
	const next = typeof nav.next === 'string' ? nav.next : '';
	if ( ! prev && ! next ) {
		return;
	}

	const isEditable = ( el ) => {
		if ( ! el ) {
			return false;
		}
		const tag = el.tagName;
		return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
	};

	document.addEventListener( 'keydown', ( e ) => {
		if ( e.defaultPrevented || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey ) {
			return;
		}
		if ( isEditable( e.target ) ) {
			return;
		}
		if ( e.key === 'ArrowLeft' && prev ) {
			window.location.href = prev;
		} else if ( e.key === 'ArrowRight' && next ) {
			window.location.href = next;
		}
	} );
} )();
