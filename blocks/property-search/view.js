/**
 * Front-end enhancement for the search block.
 *
 * Without this file the form still works (normal GET request + page reload).
 * With it: filters update results instantly through the REST API.
 * The server returns ready HTML (?format=html), so card markup lives only in PHP.
 */
( function () {
	'use strict';

	const PREFIX = 'nestscore_';

	function debounce( fn, wait ) {
		let timer;
		return function ( ...args ) {
			window.clearTimeout( timer );
			timer = window.setTimeout( () => fn.apply( this, args ), wait );
		};
	}

	function init( root ) {
		const form = root.querySelector( '[data-nestscore-filters]' );
		const results = root.querySelector( '[data-nestscore-results]' );

		if ( ! form || ! results || ! root.dataset.rest ) {
			return;
		}

		let controller = null;

		async function load( page ) {
			const endpoint = new URL( root.dataset.rest, window.location.origin );
			const pageParams = new URLSearchParams();

			for ( const [ key, value ] of new FormData( form ).entries() ) {
				if ( value === '' || key === PREFIX + 'page' ) {
					continue;
				}
				pageParams.set( key, value );
				endpoint.searchParams.set( key.slice( PREFIX.length ), value ); // nestscore_city -> city
			}

			if ( page > 1 ) {
				pageParams.set( PREFIX + 'page', String( page ) );
			}

			endpoint.searchParams.set( 'page', String( page ) );
			endpoint.searchParams.set( 'per_page', root.dataset.perPage || '9' );
			endpoint.searchParams.set( 'format', 'html' );

			// A newer request cancels the older one: no out-of-order results.
			if ( controller ) {
				controller.abort();
			}
			controller = new AbortController();

			root.classList.add( 'is-loading' );

			try {
				const response = await window.fetch( endpoint, {
					signal: controller.signal,
					headers: { Accept: 'application/json' },
				} );

				if ( ! response.ok ) {
					throw new Error( 'HTTP ' + response.status );
				}

				const data = await response.json();
				results.innerHTML = data.html;

				// Shareable URL that reproduces the same search (and works without JS).
				const query = pageParams.toString();
				window.history.replaceState( null, '', query ? '?' + query : window.location.pathname );
			} catch ( error ) {
				if ( error.name !== 'AbortError' ) {
					form.submit(); // Fallback: classic page load.
				}
			} finally {
				root.classList.remove( 'is-loading' );
			}
		}

		form.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			const submitter = event.submitter;
			const page = submitter && submitter.name === PREFIX + 'page' ? parseInt( submitter.value, 10 ) : 1;
			load( page || 1 );
		} );

		form.addEventListener( 'change', debounce( () => load( 1 ), 300 ) );
	}

	document.querySelectorAll( '[data-nestscore-search]' ).forEach( init );
} )();
