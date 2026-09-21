/**
 * Gallery ZIP download.
 */
( () => {
	const bag = window.nightshadeGalleryZip;
	if ( ! bag || ! bag.endpoint || ! bag.restNonce ) {
		return;
	}
	const i18n = bag.i18n || {};

	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( '.nightshade-gallery-download' );
		if ( ! button || button.disabled ) {
			return;
		}
		event.preventDefault();

		const wrap    = button.closest( '.nightshade-gallery-download-wrap' );
		const errorEl = wrap ? wrap.querySelector( '.nightshade-gallery-download-error' ) : null;
		const labelEl = button.querySelector( '.nightshade-gallery-download-label' );
		const iconEl  = button.querySelector( '.nightshade-gallery-download-icon' );
		const original = labelEl ? labelEl.textContent : '';

		const setLoading = ( loading ) => {
			button.disabled = loading;
			if ( labelEl ) {
				labelEl.textContent = loading ? ( i18n.preparing || 'Preparing…' ) : original;
			}
			if ( iconEl ) {
				iconEl.classList.toggle( 'fa-download', ! loading );
				iconEl.classList.toggle( 'fa-spinner', loading );
				iconEl.classList.toggle( 'fa-spin', loading );
			}
		};
		const showError = ( message ) => {
			if ( ! errorEl ) {
				return;
			}
			errorEl.textContent = String( message || i18n.errorGeneric || '' );
			errorEl.classList.remove( 'hidden' );
		};
		const clearError = () => {
			if ( errorEl ) {
				errorEl.textContent = '';
				errorEl.classList.add( 'hidden' );
			}
		};

		const run = async () => {
			const response = await fetch( bag.endpoint, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'X-WP-Nonce': bag.restNonce, Accept: 'application/zip' },
			} );
			const type = response.headers.get( 'Content-Type' ) || '';
			if ( ! response.ok || type.includes( 'application/json' ) ) {
				let message = i18n.errorGeneric || 'Download failed.';
				try {
					const json = await response.json();
					if ( json && json.message ) {
						message = json.message;
					}
				} catch ( e ) {
					/* keep generic */
				}
				throw message;
			}
			const blob = await response.blob();
			const disposition = response.headers.get( 'Content-Disposition' ) || '';
			const match = disposition.match( /filename="([^"]+)"/ );
			const filename = match ? match[ 1 ] : 'gallery.zip';
			const url = URL.createObjectURL( blob );
			const a = document.createElement( 'a' );
			a.href = url;
			a.download = filename;
			document.body.appendChild( a );
			a.click();
			a.remove();
			setTimeout( () => URL.revokeObjectURL( url ), 10000 );
		};

		setLoading( true );
		clearError();
		run().catch( showError ).finally( () => setLoading( false ) );
	} );
} )();
