/**
 * Coverfold front end: animated category filters and the album lightbox (Foldbox).
 */
( function () {
	'use strict';

	// Picks the right plural form for the site's language.
	const { _n, sprintf } = window.wp.i18n;

	function getConfig( root ) {
		try {
			return JSON.parse( root.getAttribute( 'data-coverfold' ) ) || {};
		} catch {
			return {};
		}
	}

	// Only one lightbox at a time, so a double-click doesn't open two.
	let isOpen = false;
	let lightbox = null;

	/*
	 * Shareable links: #album=slug, #album=slug&photo=2 and #category=slug.
	 * The address bar follows the open album, photo and category (replaceState,
	 * so no extra history entries). Off in the Elementor editor, and when a
	 * site turns it off (coverfold_deep_links filter).
	 */
	const link = { album: '', photo: 0, category: '' };

	function inEditor() {
		return !! (
			window.elementorFrontend &&
			window.elementorFrontend.isEditMode &&
			window.elementorFrontend.isEditMode()
		);
	}

	function linksOn( root ) {
		return (
			!! root &&
			getConfig( root ).deepLinks !== false &&
			! inEditor() &&
			!! ( window.history && window.history.replaceState )
		);
	}

	function readLink() {
		const hash = window.location.hash.replace( /^#/, '' );
		if ( ! /(^|&)(album|category)=/.test( hash ) ) {
			return null;
		}
		const params = new URLSearchParams( hash );
		return {
			album: params.get( 'album' ) || '',
			photo: parseInt( params.get( 'photo' ), 10 ) || 0,
			category: params.get( 'category' ) || '',
		};
	}

	function writeLink() {
		const params = new URLSearchParams();
		if ( link.category ) {
			params.set( 'category', link.category );
		}
		if ( link.album ) {
			params.set( 'album', link.album );
			if ( link.photo > 1 ) {
				params.set( 'photo', String( link.photo ) );
			}
		}
		const hash = params.toString();
		const url =
			window.location.pathname +
			window.location.search +
			( hash ? '#' + hash : '' );
		const current =
			window.location.pathname +
			window.location.search +
			window.location.hash;
		if ( url !== current ) {
			window.history.replaceState( window.history.state, '', url );
		}
	}

	function openAlbum( card, startAt ) {
		if ( isOpen || ! window.Foldbox ) {
			return;
		}
		const root = card.closest( '.coverfold' );
		const config = root ? getConfig( root ) : {};
		let items;

		try {
			items = JSON.parse( card.getAttribute( 'data-items' ) );
		} catch {
			return;
		}
		if ( ! items || ! items.length ) {
			return;
		}

		const l10n = window.coverfoldL10n || {};
		const shareable =
			linksOn( root ) && !! card.getAttribute( 'data-album' );
		const index =
			startAt > 0 && startAt < items.length ? Math.floor( startAt ) : 0;
		function follow( i ) {
			if ( shareable ) {
				link.album = card.getAttribute( 'data-album' );
				link.photo = i + 1;
				writeLink();
			}
		}
		isOpen = true;
		try {
			lightbox = window.Foldbox.open(
				items,
				Object.assign( {}, config, {
					index,
					origin: card.querySelector( 'img' ) || card,
					className: 'coverfold-lightbox',
					// Name the dialog after the album, so screen readers
					// announce which album opened, not just "Album".
					labels: Object.assign(
						{},
						l10n.labels || {},
						card.getAttribute( 'data-title' )
							? { dialog: card.getAttribute( 'data-title' ) }
							: {}
					),
					// Captions are <h4>title</h4><p>caption</p>, escaped
					// with esc_html() in Coverfold_Album::caption_html().
					htmlCaptions: true,
					onChange: follow,
					onClose() {
						isOpen = false;
						lightbox = null;
						if ( shareable ) {
							link.album = '';
							link.photo = 0;
							writeLink();
						}
						card.focus();
					},
				} )
			);
			follow( index );
		} catch ( error ) {
			isOpen = false;
			lightbox = null;
			throw error;
		}
	}

	function setActive( buttons, active ) {
		buttons.forEach( function ( button ) {
			const isActive = button === active;
			button.classList.toggle( 'is-active', isActive );
			button.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );
		} );
	}

	// Cards that stay glide to their new place, new cards scale in and
	// removed cards scale out (Foldbox grid).
	function initFilters( root ) {
		const grid = root.querySelector( '.coverfold-grid' );
		const buttons = Array.prototype.slice.call(
			root.querySelectorAll( '.coverfold-filter' )
		);
		if ( ! grid || ! buttons.length || ! window.Foldbox ) {
			return;
		}

		const filterable = window.Foldbox.grid( grid, {
			itemSelector: ':scope > .coverfold-item',
		} );
		const active =
			root.querySelector( '.coverfold-filter.is-active' ) || buttons[ 0 ];
		filterable.filter( active.getAttribute( 'data-filter' ) || '*', true );

		const status = root.querySelector( '.coverfold-status' );
		function choose( button, instant ) {
			const selector = button.getAttribute( 'data-filter' ) || '*';
			setActive( buttons, button );
			filterable.filter( selector, instant );
			// Tell screen reader users how many albums are now shown.
			if ( status ) {
				const shown = grid.querySelectorAll(
					':scope > .coverfold-item' +
						( selector === '*' ? '' : selector )
				).length;
				status.textContent = sprintf(
					/* translators: %d: number of albums. */
					_n(
						'%d album shown',
						'%d albums shown',
						shown,
						'coverfold'
					),
					shown
				);
			}
		}
		// Used by shareable links to show a category without a click.
		root.coverfoldFilter = function ( slug ) {
			const match = buttons.find( function ( button ) {
				return button.getAttribute( 'data-slug' ) === slug;
			} );
			if ( match && ! match.classList.contains( 'is-active' ) ) {
				choose( match, true );
			}
			return !! match;
		};

		buttons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				if ( button.classList.contains( 'is-active' ) ) {
					return;
				}
				choose( button, false );
				if ( linksOn( root ) ) {
					link.category = button.getAttribute( 'data-slug' ) || '';
					writeLink();
				}
			} );
		} );
	}

	function init( context ) {
		const scope = context || document;
		const roots =
			scope.matches && scope.matches( '.coverfold' )
				? [ scope ]
				: scope.querySelectorAll( '.coverfold' );

		Array.prototype.forEach.call( roots, function ( root ) {
			if ( root.getAttribute( 'data-coverfold-ready' ) ) {
				return;
			}
			root.setAttribute( 'data-coverfold-ready', '1' );
			if ( root.classList.contains( 'coverfold--filterable' ) ) {
				initFilters( root );
			}
		} );
	}

	// One delegated listener opens any album, including grids added later.
	document.addEventListener( 'click', function ( event ) {
		const card =
			event.target.closest &&
			event.target.closest( '.coverfold .coverfold-card[data-items]' );
		if ( card ) {
			event.preventDefault();
			openAlbum( card );
		}
	} );

	// Open the album or show the category a shared link points to.
	function applyLink() {
		const state = readLink();
		if ( ! state ) {
			return;
		}
		if ( state.category ) {
			document
				.querySelectorAll( '.coverfold--filterable' )
				.forEach( function ( root ) {
					if (
						linksOn( root ) &&
						root.coverfoldFilter &&
						root.coverfoldFilter( state.category )
					) {
						link.category = state.category;
					}
				} );
		}
		if ( state.album && ! isOpen ) {
			const card = Array.prototype.find.call(
				document.querySelectorAll(
					'.coverfold .coverfold-card[data-album]'
				),
				function ( el ) {
					return el.getAttribute( 'data-album' ) === state.album;
				}
			);
			if ( card && linksOn( card.closest( '.coverfold' ) ) ) {
				openAlbum( card, state.photo - 1 );
			}
		} else if ( ! state.album && isOpen && lightbox ) {
			lightbox.close();
		}
	}

	function start() {
		init();
		applyLink();
		window.addEventListener( 'hashchange', applyLink );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}

	// Elementor: re-initialise widgets rendered in the editor preview.
	let elementorHooked = false;
	function hookElementor() {
		if (
			elementorHooked ||
			! window.elementorFrontend ||
			! window.elementorFrontend.hooks
		) {
			return;
		}
		elementorHooked = true;
		[ 'coverfold-album-grid.default', 'as-gallery.default' ].forEach(
			function ( name ) {
				window.elementorFrontend.hooks.addAction(
					'frontend/element_ready/' + name,
					function ( $scope ) {
						init( $scope[ 0 ] || $scope );
					}
				);
			}
		);
	}
	hookElementor();
	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', hookElementor );
	}

	window.Coverfold = { init, open: openAlbum };
} )();
