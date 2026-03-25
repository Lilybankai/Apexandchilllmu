/**
 * SimGrid LMU Integration — Frontend JavaScript
 *
 * Optional enhancements: loading states, accordion, mobile UX.
 *
 * @package ac-simgrid-lmu
 */

( function () {
	'use strict';

	/**
	 * Add horizontal-scroll indicator styling to entry tables on narrow viewports.
	 */
	function initTableScrollIndicators() {
		var scrollContainers = document.querySelectorAll( '.ac-lmu-table-scroll' );

		scrollContainers.forEach( function ( container ) {
			function updateScrollState() {
				var isScrollable = container.scrollWidth > container.clientWidth;
				var atStart      = container.scrollLeft <= 0;
				var atEnd        = container.scrollLeft + container.clientWidth >= container.scrollWidth - 1;

				container.classList.toggle( 'is-scrollable',     isScrollable );
				container.classList.toggle( 'is-scroll-start',   isScrollable && atStart );
				container.classList.toggle( 'is-scroll-end',     isScrollable && atEnd );
				container.classList.toggle( 'is-scroll-middle',  isScrollable && ! atStart && ! atEnd );
			}

			container.addEventListener( 'scroll', updateScrollState, { passive: true } );
			window.addEventListener( 'resize', updateScrollState, { passive: true } );
			updateScrollState();
		} );
	}

	/**
	 * Initialise accordion behaviour for team registration cards (optional).
	 * Clicking the card header toggles the driver list visibility.
	 */
	function initTeamCardAccordion() {
		var cards = document.querySelectorAll( '.ac-lmu-team-card' );

		cards.forEach( function ( card ) {
			var header     = card.querySelector( '.ac-lmu-team-card__header' );
			var driverList = card.querySelector( '.ac-lmu-driver-list' );

			if ( ! header || ! driverList ) {
				return;
			}

			// Only activate accordion when the list is populated and viewport is narrow.
			if ( window.innerWidth >= 600 ) {
				return;
			}

			header.style.cursor = 'pointer';
			header.setAttribute( 'role', 'button' );
			header.setAttribute( 'tabindex', '0' );
			header.setAttribute( 'aria-expanded', 'false' );
			driverList.hidden = true;

			function toggle() {
				var expanded = header.getAttribute( 'aria-expanded' ) === 'true';
				header.setAttribute( 'aria-expanded', String( ! expanded ) );
				driverList.hidden = expanded;
			}

			header.addEventListener( 'click', toggle );
			header.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'Enter' || e.key === ' ' ) {
					e.preventDefault();
					toggle();
				}
			} );
		} );
	}

	/**
	 * Bootstrap when DOM is ready.
	 */
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initTableScrollIndicators();
			initTeamCardAccordion();
		} );
	} else {
		initTableScrollIndicators();
		initTeamCardAccordion();
	}
} )();
