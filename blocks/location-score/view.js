/**
 * Profile switcher for the location score ("Everyone", "Family", "Student"...).
 *
 * Every profile's total was computed on the server and printed as JSON in
 * data-nestscore-profiles, so switching is instant and needs no request.
 * Without JavaScript the box still shows the default profile: progressive enhancement.
 */
( function () {
	'use strict';

	function init( box ) {
		let profiles;

		try {
			profiles = JSON.parse( box.dataset.nestscoreProfiles || '{}' );
		} catch ( error ) {
			return;
		}

		const switcher = box.querySelector( '[data-nestscore-switcher]' );
		const slugs = Object.keys( profiles );

		if ( ! switcher || slugs.length < 2 ) {
			return;
		}

		const total = box.querySelector( '[data-nestscore-total]' );
		const grade = box.querySelector( '[data-nestscore-grade]' );
		const dial = box.querySelector( '.nestscore-score__dial' );
		const rows = box.querySelectorAll( '.nestscore-score__row' );
		const buttons = [];

		function select( slug ) {
			const profile = profiles[ slug ];

			total.textContent = String( profile.total );
			grade.textContent = profile.grade;
			dial.style.setProperty( '--nestscore-score', String( profile.total ) );
			box.className = box.className.replace( /nestscore-score--[a-e]\b/, 'nestscore-score--' + profile.grade.toLowerCase() );

			rows.forEach( ( row ) => row.classList.toggle( 'is-key', profile.key.includes( row.dataset.amenity ) ) );
			buttons.forEach( ( button ) => button.setAttribute( 'aria-pressed', String( button.dataset.slug === slug ) ) );
		}

		slugs.forEach( ( slug ) => {
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'nestscore-score__profile';
			button.dataset.slug = slug;
			button.textContent = profiles[ slug ].label; // textContent, never innerHTML: labels can come from settings.
			button.addEventListener( 'click', () => select( slug ) );
			buttons.push( button );
			switcher.append( button );
		} );

		switcher.hidden = false;
		select( slugs[ 0 ] );
	}

	function boot() {
		document.querySelectorAll( '[data-nestscore-profiles]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
