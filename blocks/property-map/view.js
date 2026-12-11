/**
 * Front end of the "Property map" block, built on NestScoreMap (assets/js/map.js).
 *
 * Everything comes from PHP in ONE JSON attribute (data-nestscore-map):
 * markers, nearby places, legend and translated labels.
 * Popups and the legend are built with DOM methods and textContent, never
 * innerHTML: titles and place names come from users and OpenStreetMap.
 */
( function () {
	'use strict';

	function format( template, minutes ) {
		return template.replace( '%d', String( minutes ) );
	}

	function listingPopup( marker ) {
		const wrapper = document.createElement( 'div' );
		const link = document.createElement( 'a' );
		link.href = marker.url;
		link.textContent = marker.title;
		link.className = 'nestscore-map__popup-title';
		wrapper.append( link );

		if ( marker.price ) {
			const price = document.createElement( 'div' );
			price.textContent = marker.price;
			wrapper.append( price );
		}

		return wrapper;
	}

	function placePopup( place, legend, config ) {
		const wrapper = document.createElement( 'div' );
		const name = document.createElement( 'strong' );
		name.textContent = place.name;
		const meta = document.createElement( 'div' );
		meta.textContent = legend.label;

		if ( place.minutes ) {
			meta.textContent += ' · ' + format( config.estimated ? config.labels.estimated : config.labels.minutes, place.minutes );
		}

		wrapper.append( name, meta );

		return wrapper;
	}

	function buildLegend( root, config, map ) {
		const used = new Set( config.places.map( ( place ) => place.amenity ) );
		const legend = document.createElement( 'ul' );
		legend.className = 'nestscore-map__legend';

		Object.keys( config.legend )
			.filter( ( amenity ) => used.has( amenity ) )
			.forEach( ( amenity ) => {
				const item = document.createElement( 'li' );
				const button = document.createElement( 'button' );
				const dot = document.createElement( 'span' );
				button.type = 'button';
				button.setAttribute( 'aria-pressed', 'true' );
				dot.className = 'nestscore-map__dot';
				dot.style.background = config.legend[ amenity ].color;
				dot.textContent = config.legend[ amenity ].symbol;
				button.append( dot, document.createTextNode( config.legend[ amenity ].label ) );

				// Toggle one category on/off: each category is its own map layer.
				button.addEventListener( 'click', () => {
					const visible = button.getAttribute( 'aria-pressed' ) !== 'true';
					button.setAttribute( 'aria-pressed', String( visible ) );
					map.clear( 'place-' + amenity );

					if ( visible ) {
						addPlaces( map, config, amenity );
					}
				} );

				item.append( button );
				legend.append( item );
			} );

		root.append( legend );
	}

	function addPlaces( map, config, only ) {
		config.places
			.filter( ( place ) => ! only || place.amenity === only )
			.forEach( ( place ) => {
				const legend = config.legend[ place.amenity ];
				map.addMarker( {
					lat: place.lat,
					lng: place.lng,
					color: legend.color,
					symbol: legend.symbol,
					label: place.name + ' (' + legend.label + ')',
					kind: 'place',
					layer: 'place-' + place.amenity,
					popup: () => placePopup( place, legend, config ),
				} );
			} );
	}

	function init( canvas ) {
		if ( ! window.NestScoreMap || canvas.dataset.nestscoreReady ) {
			return;
		}

		let config;

		try {
			config = JSON.parse( canvas.dataset.nestscoreMap || '{}' );
		} catch ( error ) {
			return;
		}

		if ( ! config.markers || ! config.markers.length ) {
			return;
		}

		canvas.dataset.nestscoreReady = '1';

		const map = window.NestScoreMap.create( canvas, {
			tileUrl: config.tileUrl,
			attribution: config.attribution,
			center: [ config.markers[ 0 ].lat, config.markers[ 0 ].lng ],
			zoom: 15,
			labels: config.labels,
		} );

		config.markers.forEach( ( marker ) => {
			map.addMarker( {
				lat: marker.lat,
				lng: marker.lng,
				color: '#111827',
				symbol: '⌂',
				label: marker.title,
				kind: config.markers.length === 1 ? 'home' : '',
				layer: 'listings',
				popup: () => listingPopup( marker ),
			} );
		} );

		if ( config.places && config.places.length ) {
			addPlaces( map, config );
			buildLegend( canvas.parentElement, config, map );
		}

		const points = config.markers.map( ( m ) => [ m.lat, m.lng ] ).concat( ( config.places || [] ).map( ( p ) => [ p.lat, p.lng ] ) );

		if ( points.length > 1 ) {
			map.fitBounds( points, 36 );
		}

		// Let add-ons draw on the same map (e.g. walking-time areas).
		canvas.dispatchEvent( new window.CustomEvent( 'nestscore:map-ready', { bubbles: true, detail: { map, config } } ) );
		canvas.nestscoreMap = map;
	}

	function boot() {
		document.querySelectorAll( '[data-nestscore-map]' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
