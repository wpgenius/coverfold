/* global jQuery, coverfoldAdmin, wp */
( function ( $ ) {
	'use strict';

	$( function () {
		const $list = $( '#coverfold-media-list' );

		if ( ! $list.length ) {
			return;
		}

		const $input = $( '#coverfold-media' );
		const $clear = $( '#coverfold-clear-media' );
		let frame;

		function sync() {
			const ids = $list
				.children( '.coverfold-media-item' )
				.map( function () {
					return $( this ).data( 'id' );
				} )
				.get();
			$input.val( ids.join( ',' ) );
			$clear.prop( 'hidden', ids.length === 0 );
		}

		function itemHtml( attachment ) {
			const $li = $( '<li class="coverfold-media-item"></li>' ).attr( {
				'data-id': attachment.id,
				tabindex: '0',
				'aria-label': attachment.title || coverfoldAdmin.video,
			} );
			if ( attachment.type === 'video' ) {
				$li.addClass( 'is-video' )
					.append(
						'<span class="dashicons dashicons-format-video" aria-hidden="true"></span>'
					)
					.append(
						$(
							'<span class="coverfold-media-item__name"></span>'
						).text( attachment.title || coverfoldAdmin.video )
					);
			} else {
				const size =
					attachment.sizes && attachment.sizes.thumbnail
						? attachment.sizes.thumbnail
						: attachment;
				$li.append( $( '<img alt="">' ).attr( 'src', size.url ) );
			}
			$li.append(
				$(
					'<button type="button" class="coverfold-media-item__remove">&times;</button>'
				).attr( 'aria-label', coverfoldAdmin.remove )
			);
			return $li;
		}

		$list.sortable( {
			items: '.coverfold-media-item',
			placeholder:
				'coverfold-media-item coverfold-media-item--placeholder',
			tolerance: 'pointer',
			update: sync,
		} );

		// Keyboard alternative to dragging: arrow keys move the focused item,
		// Home and End move it to the start or end.
		$list.on( 'keydown', '.coverfold-media-item', function ( e ) {
			if ( e.target !== this ) {
				return;
			}
			const $item = $( this );
			const $items = $list.children( '.coverfold-media-item' );
			const from = $items.index( $item );
			let to = from;
			switch ( e.key ) {
				case 'ArrowLeft':
				case 'ArrowUp':
					to = from - 1;
					break;
				case 'ArrowRight':
				case 'ArrowDown':
					to = from + 1;
					break;
				case 'Home':
					to = 0;
					break;
				case 'End':
					to = $items.length - 1;
					break;
				default:
					return;
			}
			e.preventDefault();
			if ( to < 0 || to >= $items.length || to === from ) {
				return;
			}
			if ( to < from ) {
				$item.insertBefore( $items.eq( to ) );
			} else {
				$item.insertAfter( $items.eq( to ) );
			}
			$item.trigger( 'focus' );
			sync();
			if ( window.wp && wp.a11y && wp.a11y.speak ) {
				wp.a11y.speak(
					coverfoldAdmin.moved
						.replace( '%1$d', String( to + 1 ) )
						.replace( '%2$d', String( $items.length ) )
				);
			}
		} );

		$list.on( 'click', '.coverfold-media-item__remove', function () {
			$( this ).closest( '.coverfold-media-item' ).remove();
			sync();
		} );

		$clear.on( 'click', function () {
			$list.empty();
			sync();
		} );

		$( '#coverfold-add-media' ).on( 'click', function ( e ) {
			e.preventDefault();

			if ( frame ) {
				frame.open();
				return;
			}

			frame = wp.media( {
				title: coverfoldAdmin.frameTitle,
				button: { text: coverfoldAdmin.frameButton },
				library: { type: [ 'image', 'video' ] },
				multiple: 'add',
			} );

			frame.on( 'select', function () {
				const existing = $input.val() ? $input.val().split( ',' ) : [];
				frame
					.state()
					.get( 'selection' )
					.each( function ( model ) {
						const attachment = model.toJSON();
						if (
							existing.indexOf( String( attachment.id ) ) === -1
						) {
							$list.append( itemHtml( attachment ) );
							existing.push( String( attachment.id ) );
						}
					} );
				sync();
			} );

			frame.open();
		} );
	} );
} )( jQuery );
