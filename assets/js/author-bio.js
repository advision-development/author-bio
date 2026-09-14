/**
 * Show more: fetch the next page of an author's articles and add it to the
 * list that is already on screen.
 *
 * The control this upgrades is a plain link to ?abio_page=2, so everything
 * here is an enhancement over something that already worked. Anything this
 * script cannot do — no fetch, markup it does not recognise, a request that
 * fails — it steps out of the way for, and the link navigates as it would
 * have without it.
 *
 * The rows come back as rendered HTML from the same partial the page itself
 * used, so an appended row is identical to a rendered one. Nothing in here
 * knows what a row looks like.
 */
( function () {
	'use strict';

	var settings = window.abioMore || {};

	if ( ! window.fetch || ! window.URLSearchParams || ! settings.endpoint || ! settings.action ) {
		return;
	}

	/**
	 * The list this control turns. It is the element immediately before the
	 * control in every template; the section lookup is the safety net for a
	 * host that has moved things around.
	 */
	function listFor( box ) {
		var list = box.previousElementSibling;

		if ( list && ( 'UL' === list.tagName || 'OL' === list.tagName ) ) {
			return list;
		}

		return box.parentNode ? box.parentNode.querySelector( 'ul, ol' ) : null;
	}

	function announce( box, message ) {
		var status = box.querySelector( '[data-abio-more-status]' );

		if ( status ) {
			status.textContent = message;
		}
	}

	/** The same href, one page further on. */
	function advance( link, page ) {
		var url = new URL( link.getAttribute( 'href' ), window.location.href );

		url.searchParams.set( settings.pageVar, page );
		link.setAttribute( 'href', url.pathname + url.search + url.hash );
	}

	function focusFirst( row ) {
		if ( ! row ) {
			return;
		}

		var target = row.querySelector( 'a' );

		if ( ! target ) {
			target = row;
			target.setAttribute( 'tabindex', '-1' );
		}

		target.focus();
	}

	function connect( box ) {
		var link = box.querySelector( '.abio-more__button' );

		if ( ! link || ! listFor( box ) ) {
			return;
		}

		var busy    = false;
		// Captured once, before anything swaps it: the site sets this text and
		// it has to come back exactly as it was.
		var label   = link.textContent;
		var loading = settings.loading || label;

		function hold() {
			busy = true;

			// Lock the width before the text changes so the control does not
			// resize under the pointer that is still on it. A floor rather than
			// a fixed width: a site whose label is shorter than "Loading…" needs
			// the room, and a clipped word is worse than a wider button.
			link.style.minWidth = link.getBoundingClientRect().width + 'px';

			box.classList.add( 'is-loading' );
			box.setAttribute( 'aria-busy', 'true' );
			link.setAttribute( 'aria-disabled', 'true' );
			link.textContent = loading;
			announce( box, loading );
		}

		function release() {
			busy = false;
			link.style.minWidth = '';
			box.classList.remove( 'is-loading' );
			box.removeAttribute( 'aria-busy' );
			link.removeAttribute( 'aria-disabled' );
			link.textContent = label;
		}

		link.addEventListener( 'click', function ( event ) {
			if ( busy ) {
				event.preventDefault();
				return;
			}

			var list = listFor( box );

			if ( ! list ) {
				return;
			}

			event.preventDefault();

			var page  = parseInt( box.getAttribute( 'data-page' ), 10 ) + 1;
			var query = new URLSearchParams( {
				action: settings.action,
				user: box.getAttribute( 'data-user' ),
				page: page,
				count: box.getAttribute( 'data-count' ),
				post_type: box.getAttribute( 'data-post-type' ),
				template: box.getAttribute( 'data-template' )
			} );

			hold();

			window.fetch( settings.endpoint + '?' + query.toString(), {
				credentials: 'same-origin',
				headers: { Accept: 'application/json' }
			} ).then( function ( response ) {
				return response.ok ? response.json() : Promise.reject( response.status );
			} ).then( function ( payload ) {
				if ( ! payload || ! payload.success || ! payload.data ) {
					return Promise.reject( 'empty' );
				}

				var data = payload.data;
				var last = list.lastElementChild;

				if ( data.html ) {
					list.insertAdjacentHTML( 'beforeend', data.html );
				}

				release();
				box.setAttribute( 'data-page', data.page );
				advance( link, data.page + 1 );

				// Focus lands on the first article that was not there a moment
				// ago: the reader arrives where the new content starts rather
				// than at the top of the list or back at the button.
				focusFirst( last ? last.nextElementSibling : list.firstElementChild );
				announce( box, settings.loaded );

				// Nothing further to fetch. The link goes, because a control
				// that cannot do anything is less page, not more; the status
				// line stays so this message is still announced.
				if ( ! data.hasMore ) {
					box.classList.add( 'abio-more--done' );
					link.parentNode.removeChild( link );
				}
			} ).catch( function () {
				// Put the label back before the clone below copies it.
				release();
				announce( box, settings.failed );

				// Hand the control back: this listener stops intercepting, so
				// the next click follows the href to the next page.
				box.removeAttribute( 'data-abio-more' );
				link.replaceWith( link.cloneNode( true ) );
			} );
		} );
	}

	function start() {
		var boxes = document.querySelectorAll( '[data-abio-more]' );

		for ( var i = 0; i < boxes.length; i++ ) {
			connect( boxes[ i ] );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
