/**
 * NestScore Map: a small, dependency-free slippy map (about 10 KB).
 *
 * Why our own instead of Leaflet/MapLibre from a CDN?
 *  - WordPress.org guideline 8: scripts that are not part of a service must be
 *    shipped inside the plugin, never loaded from a third-party CDN.
 *  - We need only: raster tiles, pan, zoom, markers, popups and polygons.
 *    Leaflet ships far more; this file is easy to read end to end.
 *
 * Public API (window.NestScoreMap):
 *   const map = NestScoreMap.create( element, { tileUrl, attribution, center: [ lat, lng ], zoom } );
 *   map.addMarker( { lat, lng, color, symbol, label, popup, layer } )   -> marker element
 *   map.addPolygon( rings, { fill, stroke, opacity, layer } )           rings: [ [ [ lat, lng ], ... ] ]
 *   map.addLine( points, { stroke, width, layer } )
 *   map.clear( layer ) · map.fitBounds( points, padding ) · map.setView( [ lat, lng ], zoom )
 *   map.on( 'move', callback ) · map.destroy()
 *
 * Coordinates use Web Mercator, the projection of every web tile server:
 *   x = ( lng + 180 ) / 360 * 256 * 2^zoom
 *   y = ( 0.5 - ln( ( 1 + sin φ ) / ( 1 - sin φ ) ) / 4π ) * 256 * 2^zoom
 */
( function ( window, document ) {
	'use strict';

	const TILE = 256;
	const MAX_LAT = 85.05112878;
	const SVG_NS = 'http://www.w3.org/2000/svg';

	function clamp( value, min, max ) {
		return Math.min( max, Math.max( min, value ) );
	}

	function project( lat, lng, zoom ) {
		const scale = TILE * Math.pow( 2, zoom );
		const sin = Math.sin( ( clamp( lat, -MAX_LAT, MAX_LAT ) * Math.PI ) / 180 );

		return {
			x: ( ( lng + 180 ) / 360 ) * scale,
			y: ( 0.5 - Math.log( ( 1 + sin ) / ( 1 - sin ) ) / ( 4 * Math.PI ) ) * scale,
		};
	}

	function unproject( x, y, zoom ) {
		const scale = TILE * Math.pow( 2, zoom );
		const n = Math.PI - ( 2 * Math.PI * y ) / scale;

		return {
			lat: ( 180 / Math.PI ) * Math.atan( 0.5 * ( Math.exp( n ) - Math.exp( -n ) ) ),
			lng: ( x / scale ) * 360 - 180,
		};
	}

	function tileUrl( template, z, x, y ) {
		return template
			.replace( '{s}', 'abc'[ Math.abs( x + y ) % 3 ] )
			.replace( '{z}', String( z ) )
			.replace( '{x}', String( x ) )
			.replace( '{y}', String( y ) )
			.replace( '{r}', '' );
	}

	function element( tag, className, parent ) {
		const node = document.createElement( tag );

		if ( className ) {
			node.className = className;
		}

		if ( parent ) {
			parent.append( node );
		}

		return node;
	}

	function create( container, options ) {
		const settings = Object.assign(
			{
				tileUrl: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
				attribution: '© OpenStreetMap contributors',
				center: [ 44.8125, 20.4612 ],
				zoom: 14,
				minZoom: 3,
				maxZoom: 19,
				labels: {},
			},
			options || {}
		);
		const labels = Object.assign(
			{ zoomIn: 'Zoom in', zoomOut: 'Zoom out', close: 'Close', scrollHint: 'Use Ctrl + scroll to zoom the map' },
			settings.labels
		);

		const state = {
			lat: settings.center[ 0 ],
			lng: settings.center[ 1 ],
			zoom: clamp( Math.round( settings.zoom ), settings.minZoom, settings.maxZoom ),
		};
		const listeners = { move: [], click: [] };
		const tiles = new Map();
		const markers = [];
		const shapes = [];
		let frame = 0;

		container.classList.add( 'nsm' );
		container.tabIndex = container.tabIndex >= 0 ? container.tabIndex : 0;

		const tileLayer = element( 'div', 'nsm-tiles', container );
		const svg = document.createElementNS( SVG_NS, 'svg' );
		svg.setAttribute( 'class', 'nsm-shapes' );
		container.append( svg );
		const markerLayer = element( 'div', 'nsm-markers', container );
		const popup = element( 'div', 'nsm-popup', container );
		popup.hidden = true;
		const hint = element( 'div', 'nsm-hint', container );
		hint.textContent = labels.scrollHint;
		const controls = element( 'div', 'nsm-controls', container );
		const attribution = element( 'div', 'nsm-attribution', container );
		attribution.textContent = settings.attribution;

		[ [ '+', labels.zoomIn, 1 ], [ '−', labels.zoomOut, -1 ] ].forEach( ( [ text, label, delta ] ) => {
			const button = element( 'button', 'nsm-button', controls );
			button.type = 'button';
			button.textContent = text;
			button.setAttribute( 'aria-label', label );
			button.addEventListener( 'click', ( event ) => {
				event.stopPropagation();
				zoomAround( delta, size().w / 2, size().h / 2 );
			} );
		} );

		function size() {
			return { w: container.clientWidth || 600, h: container.clientHeight || 400 };
		}

		function origin() {
			const center = project( state.lat, state.lng, state.zoom );
			const { w, h } = size();

			return { x: center.x - w / 2, y: center.y - h / 2 };
		}

		function toScreen( lat, lng ) {
			const point = project( lat, lng, state.zoom );
			const top = origin();

			return { x: point.x - top.x, y: point.y - top.y };
		}

		function renderTiles() {
			const top = origin();
			const { w, h } = size();
			const count = Math.pow( 2, state.zoom );
			const wanted = new Set();

			for ( let tx = Math.floor( top.x / TILE ); tx <= Math.floor( ( top.x + w ) / TILE ); tx++ ) {
				for ( let ty = Math.floor( top.y / TILE ); ty <= Math.floor( ( top.y + h ) / TILE ); ty++ ) {
					if ( ty < 0 || ty >= count ) {
						continue;
					}

					const wrappedX = ( ( tx % count ) + count ) % count;
					const key = state.zoom + '/' + tx + '/' + ty;
					let img = tiles.get( key );

					wanted.add( key );

					if ( ! img ) {
						img = element( 'img', 'nsm-tile', tileLayer );
						img.alt = '';
						img.draggable = false;
						img.decoding = 'async';
						img.referrerPolicy = 'strict-origin-when-cross-origin';
						img.addEventListener( 'load', () => img.classList.add( 'is-loaded' ) );
						img.src = tileUrl( settings.tileUrl, state.zoom, wrappedX, ty );
						tiles.set( key, img );
					}

					img.style.transform = 'translate(' + Math.round( tx * TILE - top.x ) + 'px,' + Math.round( ty * TILE - top.y ) + 'px)';
				}
			}

			tiles.forEach( ( img, key ) => {
				if ( ! wanted.has( key ) ) {
					img.remove();
					tiles.delete( key );
				}
			} );
		}

		function renderMarkers() {
			markers.forEach( ( marker ) => {
				const point = toScreen( marker.lat, marker.lng );
				marker.node.style.transform = 'translate(' + Math.round( point.x ) + 'px,' + Math.round( point.y ) + 'px)';
			} );

			if ( ! popup.hidden && popup.anchor ) {
				const point = toScreen( popup.anchor.lat, popup.anchor.lng );
				popup.style.transform = 'translate(' + Math.round( point.x ) + 'px,' + Math.round( point.y ) + 'px)';
			}
		}

		function pathFor( rings ) {
			return rings
				.map( ( ring ) =>
					ring
						.map( ( [ lat, lng ], index ) => {
							const p = toScreen( lat, lng );
							return ( index ? 'L' : 'M' ) + p.x.toFixed( 1 ) + ' ' + p.y.toFixed( 1 );
						} )
						.join( '' ) + ( ring.closed === false ? '' : 'Z' )
				)
				.join( ' ' );
		}

		function renderShapes() {
			const { w, h } = size();
			svg.setAttribute( 'width', String( w ) );
			svg.setAttribute( 'height', String( h ) );
			shapes.forEach( ( shape ) => shape.node.setAttribute( 'd', pathFor( shape.rings ) ) );
		}

		function render() {
			frame = 0;
			renderTiles();
			renderShapes();
			renderMarkers();
			listeners.move.forEach( ( callback ) => callback( api.getView() ) );
		}

		function schedule() {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( render );
			}
		}

		function panBy( dx, dy ) {
			const center = project( state.lat, state.lng, state.zoom );
			const next = unproject( center.x + dx, center.y + dy, state.zoom );
			state.lat = clamp( next.lat, -MAX_LAT, MAX_LAT );
			state.lng = next.lng;
			schedule();
		}

		/** Zoom keeping the point under (x, y) fixed, like every map users know. */
		function zoomAround( delta, x, y ) {
			const zoom = clamp( state.zoom + delta, settings.minZoom, settings.maxZoom );

			if ( zoom === state.zoom ) {
				return;
			}

			const top = origin();
			const anchor = unproject( top.x + x, top.y + y, state.zoom );
			const anchorAfter = project( anchor.lat, anchor.lng, zoom );
			const { w, h } = size();
			const center = unproject( anchorAfter.x - x + w / 2, anchorAfter.y - y + h / 2, zoom );

			state.zoom = zoom;
			state.lat = center.lat;
			state.lng = center.lng;

			tiles.forEach( ( img ) => img.remove() );
			tiles.clear();
			schedule();
		}

		// --- Pointer: drag to pan, pinch to zoom. Pointer Events cover mouse, touch and pen.
		const pointers = new Map();
		let pinchDistance = 0;
		let moved = false;

		container.addEventListener( 'pointerdown', ( event ) => {
			if ( event.target.closest( '.nsm-controls, .nsm-popup, .nsm-marker' ) ) {
				return;
			}

			container.setPointerCapture( event.pointerId );
			pointers.set( event.pointerId, { x: event.clientX, y: event.clientY } );
			moved = false;
			container.classList.add( 'is-dragging' );
		} );

		container.addEventListener( 'pointermove', ( event ) => {
			const last = pointers.get( event.pointerId );

			if ( ! last ) {
				return;
			}

			if ( pointers.size === 2 ) {
				pointers.set( event.pointerId, { x: event.clientX, y: event.clientY } );
				const [ a, b ] = Array.from( pointers.values() );
				const distance = Math.hypot( a.x - b.x, a.y - b.y );

				if ( pinchDistance && Math.abs( Math.log2( distance / pinchDistance ) ) >= 0.6 ) {
					const rect = container.getBoundingClientRect();
					zoomAround( distance > pinchDistance ? 1 : -1, ( a.x + b.x ) / 2 - rect.left, ( a.y + b.y ) / 2 - rect.top );
					pinchDistance = distance;
				} else if ( ! pinchDistance ) {
					pinchDistance = distance;
				}

				moved = true;
				return;
			}

			const dx = event.clientX - last.x;
			const dy = event.clientY - last.y;

			if ( Math.abs( dx ) + Math.abs( dy ) > 2 ) {
				moved = true;
			}

			pointers.set( event.pointerId, { x: event.clientX, y: event.clientY } );
			panBy( -dx, -dy );
		} );

		function release( event ) {
			pointers.delete( event.pointerId );
			pinchDistance = 0;

			if ( ! pointers.size ) {
				container.classList.remove( 'is-dragging' );
			}
		}

		container.addEventListener( 'pointerup', release );
		container.addEventListener( 'pointercancel', release );

		container.addEventListener( 'click', ( event ) => {
			if ( moved || event.target.closest( '.nsm-controls, .nsm-popup, .nsm-marker' ) ) {
				return;
			}

			closePopup();
			const rect = container.getBoundingClientRect();
			const top = origin();
			const point = unproject( top.x + event.clientX - rect.left, top.y + event.clientY - rect.top, state.zoom );
			listeners.click.forEach( ( callback ) => callback( point ) );
		} );

		container.addEventListener( 'dblclick', ( event ) => {
			if ( event.target.closest( '.nsm-controls, .nsm-popup' ) ) {
				return;
			}

			const rect = container.getBoundingClientRect();
			zoomAround( event.shiftKey ? -1 : 1, event.clientX - rect.left, event.clientY - rect.top );
		} );

		// Plain scrolling must scroll the PAGE. Only Ctrl/⌘ + wheel zooms the map.
		let hintTimer = 0;
		container.addEventListener(
			'wheel',
			( event ) => {
				if ( ! event.ctrlKey && ! event.metaKey ) {
					container.classList.add( 'show-hint' );
					window.clearTimeout( hintTimer );
					hintTimer = window.setTimeout( () => container.classList.remove( 'show-hint' ), 1200 );
					return;
				}

				event.preventDefault();
				const rect = container.getBoundingClientRect();
				zoomAround( event.deltaY < 0 ? 1 : -1, event.clientX - rect.left, event.clientY - rect.top );
			},
			{ passive: false }
		);

		container.addEventListener( 'keydown', ( event ) => {
			const step = 80;
			const actions = {
				ArrowLeft: () => panBy( -step, 0 ),
				ArrowRight: () => panBy( step, 0 ),
				ArrowUp: () => panBy( 0, -step ),
				ArrowDown: () => panBy( 0, step ),
				'+': () => zoomAround( 1, size().w / 2, size().h / 2 ),
				'=': () => zoomAround( 1, size().w / 2, size().h / 2 ),
				'-': () => zoomAround( -1, size().w / 2, size().h / 2 ),
				Escape: closePopup,
			};

			if ( actions[ event.key ] && event.target === container ) {
				event.preventDefault();
				actions[ event.key ]();
			}
		} );

		const resizeObserver = 'ResizeObserver' in window ? new window.ResizeObserver( schedule ) : null;

		if ( resizeObserver ) {
			resizeObserver.observe( container );
		}

		function openPopup( marker ) {
			if ( ! marker.popup ) {
				return;
			}

			popup.replaceChildren();
			const close = element( 'button', 'nsm-popup__close', popup );
			close.type = 'button';
			close.textContent = '×';
			close.setAttribute( 'aria-label', labels.close );
			close.addEventListener( 'click', closePopup );
			const body = element( 'div', 'nsm-popup__body', popup );
			body.append( typeof marker.popup === 'function' ? marker.popup() : marker.popup );
			popup.anchor = { lat: marker.lat, lng: marker.lng };
			popup.marker = marker;
			popup.hidden = false;
			renderMarkers();

			// Pan just enough that the whole popup is inside the map.
			const point = toScreen( marker.lat, marker.lng );
			const { w } = size();
			const top = point.y - 40 - popup.offsetHeight;
			const half = popup.offsetWidth / 2;
			const dx = point.x - half < 8 ? point.x - half - 8 : point.x + half > w - 8 ? point.x + half - w + 8 : 0;
			const dy = top < 8 ? top - 8 : 0;

			if ( dx || dy ) {
				panBy( dx, dy );
			}
		}

		function closePopup() {
			popup.hidden = true;
			popup.anchor = null;
			popup.marker = null;
		}

		const api = {
			addMarker( options ) {
				const node = element( 'button', 'nsm-marker' + ( options.kind ? ' nsm-marker--' + options.kind : '' ), markerLayer );
				node.type = 'button';
				node.style.setProperty( '--nsm-color', options.color || '#1d4ed8' );
				node.setAttribute( 'aria-label', options.label || '' );
				node.title = options.label || '';

				if ( options.symbol ) {
					element( 'span', 'nsm-marker__symbol', node ).textContent = options.symbol;
				}

				const marker = { lat: options.lat, lng: options.lng, node, popup: options.popup, layer: options.layer || 'default' };
				node.addEventListener( 'click', ( event ) => {
					event.stopPropagation();
					openPopup( marker );
				} );
				markers.push( marker );
				schedule();

				return node;
			},

			addPolygon( rings, options ) {
				const style = Object.assign( { fill: '#2563eb', stroke: '#1d4ed8', opacity: 0.18, width: 2, layer: 'default' }, options || {} );
				const node = document.createElementNS( SVG_NS, 'path' );
				node.setAttribute( 'fill', style.fill );
				node.setAttribute( 'fill-opacity', String( style.opacity ) );
				node.setAttribute( 'fill-rule', 'evenodd' );
				node.setAttribute( 'stroke', style.stroke );
				node.setAttribute( 'stroke-width', String( style.width ) );
				svg.append( node );
				shapes.push( { rings, node, layer: style.layer } );
				schedule();

				return node;
			},

			addLine( points, options ) {
				const style = Object.assign( { stroke: '#1d4ed8', width: 4, layer: 'default' }, options || {} );
				const ring = points.slice();
				ring.closed = false;
				const node = api.addPolygon( [ ring ], { fill: 'none', stroke: style.stroke, opacity: 0, width: style.width, layer: style.layer } );
				node.setAttribute( 'stroke-linecap', 'round' );
				node.setAttribute( 'stroke-linejoin', 'round' );

				return node;
			},

			clear( layer ) {
				for ( let i = markers.length - 1; i >= 0; i-- ) {
					if ( ! layer || markers[ i ].layer === layer ) {
						if ( popup.marker === markers[ i ] ) {
							closePopup();
						}

						markers[ i ].node.remove();
						markers.splice( i, 1 );
					}
				}

				for ( let i = shapes.length - 1; i >= 0; i-- ) {
					if ( ! layer || shapes[ i ].layer === layer ) {
						shapes[ i ].node.remove();
						shapes.splice( i, 1 );
					}
				}
			},

			setView( center, zoom ) {
				state.lat = center[ 0 ];
				state.lng = center[ 1 ];

				if ( typeof zoom === 'number' && zoom !== state.zoom ) {
					state.zoom = clamp( Math.round( zoom ), settings.minZoom, settings.maxZoom );
					tiles.forEach( ( img ) => img.remove() );
					tiles.clear();
				}

				schedule();
			},

			/** Largest zoom at which every point fits, with padding in pixels. */
			fitBounds( points, padding ) {
				if ( ! points.length ) {
					return;
				}

				const pad = typeof padding === 'number' ? padding : 32;
				const lats = points.map( ( p ) => p[ 0 ] );
				const lngs = points.map( ( p ) => p[ 1 ] );
				const south = Math.min( ...lats );
				const north = Math.max( ...lats );
				const west = Math.min( ...lngs );
				const east = Math.max( ...lngs );
				const { w, h } = size();
				let zoom = settings.maxZoom;

				while ( zoom > settings.minZoom ) {
					const a = project( north, west, zoom );
					const b = project( south, east, zoom );

					if ( b.x - a.x <= w - pad * 2 && b.y - a.y <= h - pad * 2 ) {
						break;
					}

					zoom--;
				}

				const a = project( north, west, zoom );
				const b = project( south, east, zoom );
				const center = unproject( ( a.x + b.x ) / 2, ( a.y + b.y ) / 2, zoom );
				api.setView( [ center.lat, center.lng ], Math.min( zoom, 17 ) );
			},

			getView() {
				return { center: [ state.lat, state.lng ], zoom: state.zoom };
			},

			on( name, callback ) {
				if ( listeners[ name ] ) {
					listeners[ name ].push( callback );
				}

				return api;
			},

			toScreen,

			destroy() {
				if ( resizeObserver ) {
					resizeObserver.disconnect();
				}

				container.replaceChildren();
				container.classList.remove( 'nsm' );
			},
		};

		render();

		return api;
	}

	window.NestScoreMap = { create, project, unproject };
} )( window, document );
