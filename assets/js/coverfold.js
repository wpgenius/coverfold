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

	// Category filters and Load more. With filters, cards that stay glide to
	// their new place, new cards scale in and removed cards scale out (Foldbox
	// grid). Load more shows the first perPage albums of the current filter
	// and reveals the next batch on each click.
	function initGrid( root ) {
		const grid = root.querySelector( '.coverfold-grid' );
		if ( ! grid ) {
			return;
		}
		const buttons = root.classList.contains( 'coverfold--filterable' )
			? Array.prototype.slice.call(
					root.querySelectorAll( '.coverfold-filter' )
				)
			: [];
		const perPage = Math.max(
			0,
			parseInt( getConfig( root ).perPage, 10 ) || 0
		);
		const more = perPage ? root.querySelector( '.coverfold-more' ) : null;
		const layout =
			buttons.length && window.Foldbox
				? window.Foldbox.grid( grid, {
						itemSelector: ':scope > .coverfold-item',
					} )
				: null;
		if ( ! layout && ! more ) {
			return;
		}

		const items = Array.prototype.slice.call(
			grid.querySelectorAll( ':scope > .coverfold-item' )
		);

		const status = root.querySelector( '.coverfold-status' );
		let selector = '*';
		let limit = more ? perPage : Infinity;

		function matching() {
			return selector === '*'
				? items
				: items.filter( function ( item ) {
						return item.matches( selector );
					} );
		}

		// Show the first `limit` albums of the current filter; returns them.
		function apply( instant ) {
			const visible = matching().slice( 0, limit );
			if ( layout ) {
				layout.filter( function ( item ) {
					return visible.indexOf( item ) !== -1;
				}, instant );
			} else {
				items.forEach( function ( item ) {
					item.hidden = visible.indexOf( item ) === -1;
				} );
			}
			if ( more ) {
				more.hidden = matching().length <= limit;
			}
			return visible;
		}

		// Tell screen reader users how many albums are now shown.
		function announce( shown ) {
			if ( status ) {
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

		const active =
			root.querySelector( '.coverfold-filter.is-active' ) || buttons[ 0 ];
		if ( active ) {
			selector = active.getAttribute( 'data-filter' ) || '*';
		}
		apply( true );

		function choose( button, instant ) {
			selector = button.getAttribute( 'data-filter' ) || '*';
			setActive( buttons, button );
			announce( apply( instant ).length );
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
		// Used by shareable links to reveal an album past the loaded batches.
		root.coverfoldReveal = function ( item ) {
			const index = matching().indexOf( item );
			if ( more && index >= limit ) {
				limit = ( Math.floor( index / perPage ) + 1 ) * perPage;
				apply( true );
			}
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

		if ( more ) {
			more.addEventListener( 'click', function () {
				const before = matching().slice( 0, limit );
				limit += perPage;
				const visible = apply( false );
				announce( visible.length );
				// Move focus to the first album just shown.
				const first = visible.find( function ( item ) {
					return before.indexOf( item ) === -1;
				} );
				const card = first && first.querySelector( '.coverfold-card' );
				if ( card ) {
					card.focus();
				}
			} );
		}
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
			initGrid( root );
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
			const root = card && card.closest( '.coverfold' );
			if ( card && linksOn( root ) ) {
				if ( root.coverfoldReveal ) {
					root.coverfoldReveal( card.closest( '.coverfold-item' ) );
				}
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
