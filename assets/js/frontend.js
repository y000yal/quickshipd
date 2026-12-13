/**
 * QuickShipD Delivery Date — Frontend
 * Countdown timers + variable-product AJAX. No jQuery. ES5-compatible.
 */
(function () {
	'use strict';

	// -- Countdown ----------------------------------------------------------

	function fmt(s, showSecs) {
		var h  = Math.floor(s / 3600);
		var m  = Math.floor((s % 3600) / 60);
		var sc = s % 60;
		if (showSecs) {
			if (h > 0) return h + 'h ' + m + 'm ' + sc + 's';
			if (m > 0) return m + 'm ' + sc + 's';
			return sc + 's';
		}
		if (h > 0) return h + 'h ' + m + 'm';
		return (m > 0 ? m : 1) + 'm';
	}

	function tickAll() {
		document.querySelectorAll('.quickshipd-countdown[data-seconds]').forEach(function (el) {
			var s        = parseInt(el.getAttribute('data-seconds'), 10) - 1;
			if (s <= 0) { el.style.display = 'none'; return; }
			el.setAttribute('data-seconds', s);
			var showSecs = el.getAttribute('data-show-seconds') === '1';
			var strong   = el.querySelector('strong');
			if (strong) strong.textContent = fmt(s, showSecs);
		});
	}

	var tickTimer = null;

	function startCountdown() {
		if (tickTimer) return;
		// The block cart and checkout insert their countdown after load.
		if (document.querySelector('.quickshipd-countdown[data-seconds], .wp-block-woocommerce-checkout, .wp-block-woocommerce-cart')) {
			tickTimer = setInterval(tickAll, 1000);
		}
	}

	// -- Variation AJAX -----------------------------------------------------

	var requestedId = null;
	var requestSeq  = 0;

	function updateVariation(variationId) {
		var el = document.querySelector('.quickshipd-variable');
		if (!el) return;

		variationId = parseInt(variationId, 10) || 0;

		// Selecting an attribute fires both the observer and found_variation.
		if (variationId === requestedId) return;
		requestedId = variationId;

		if (!variationId) { requestSeq++; el.style.display = 'none'; el.innerHTML = ''; return; }

		var url   = el.getAttribute('data-ajax') || (window.quickshipdData && window.quickshipdData.ajaxUrl) || '';
		var nonce = el.getAttribute('data-nonce') || (window.quickshipdData && window.quickshipdData.nonce) || '';
		if (!url) return;

		var body = 'action=quickshipd_variation_date&variation_id=' + variationId + '&nonce=' + encodeURIComponent(nonce);
		var seq  = ++requestSeq;

		fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body })
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (seq !== requestSeq) return; // A newer selection already won.
				if (d && d.success && d.data && d.data.html) {
					el.innerHTML = d.data.html;
					el.style.display = '';
					startCountdown();
				} else {
					el.style.display = 'none';
					el.innerHTML = '';
				}
			})
			.catch(function () {
				requestedId = null; // Allow a retry on the same variation.
				if (seq === requestSeq) el.style.display = 'none';
			});
	}

	function initVariation() {
		var form = document.querySelector('form.variations_form');
		if (!form) return;

		var inp = form.querySelector('input[name="variation_id"]');
		if (inp) {
			var last = inp.value;
			new MutationObserver(function () {
				if (inp.value !== last) { last = inp.value; updateVariation(last ? +last : 0); }
			}).observe(inp, { attributes: true, attributeFilter: ['value'] });
		}

		if (window.jQuery) {
			jQuery(form)
				.on('found_variation', function (e, v) { updateVariation(v ? v.variation_id : 0); })
				.on('reset_data', function () { updateVariation(0); });
		}
	}

	// -- Checkout shipping skeleton -----------------------------------------
	// Block checkout: capture click on shipping radios BEFORE React processes
	// it, swap est-delivery content with skeleton. React re-render replaces
	// the element entirely, clearing the skeleton naturally.
	// Classic checkout: jQuery update_checkout event.

	var SKELETON_HTML =
		'<div class="quickshipd-checkout-skeleton">' +
			'<span class="quickshipd-skel-line quickshipd-skel-line--lg"></span>' +
			'<span class="quickshipd-skel-line quickshipd-skel-line--sm"></span>' +
		'</div>';

	// Clicking the already-selected rate re-renders nothing, so restore anything
	// still showing a skeleton rather than leaving it spinning forever.
	function showBlockSkeletons() {
		if ( document.querySelector( '.quickshipd-same-date' ) ) return; // Per-item lines are hidden.
		var els = document.querySelectorAll( '.wc-block-components-product-details__est-delivery' );
		els.forEach( function ( el ) {
			if ( el.querySelector( '.quickshipd-checkout-skeleton' ) ) return;
			var saved = el.innerHTML;
			el.innerHTML = SKELETON_HTML;
			setTimeout( function () {
				if ( el.isConnected && el.querySelector( '.quickshipd-checkout-skeleton' ) ) {
					el.innerHTML = saved;
				}
			}, 5000 );
		} );
	}

	function initBlockCheckoutSkeleton() {
		// Use capturing phase so we fire BEFORE React's synthetic event system.
		document.addEventListener( 'click', function ( e ) {
			// Match shipping rate radio inputs inside the shipping section.
			var radio = e.target.closest && e.target.closest( '.wc-block-components-radio-control__input' );
			if ( !radio ) return;

			// Only care about radios inside the shipping rates section.
			var shippingSection = radio.closest( '.wc-block-components-shipping-rates-control' );
			if ( !shippingSection ) return;

			// Small delay lets the click register, then we swap before React re-renders.
			// requestAnimationFrame fires before the next paint — perfect timing.
			requestAnimationFrame( function () {
				showBlockSkeletons();
			} );
		}, true ); // <-- capturing phase
	}

	function initClassicCheckoutSkeleton() {
		// Classic checkout: jQuery update_checkout event. The targets are looked up
		// on every event because WooCommerce replaces them wholesale.
		if ( !window.jQuery ) return;
		var TARGETS = '#quickshipd-checkout-delivery td, .quickshipd-below-shipping';
		var saved = [];

		jQuery( document.body ).on( 'update_checkout', function () {
			document.querySelectorAll( TARGETS ).forEach( function ( el ) {
				if ( !el.querySelector( '.quickshipd-delivery' ) ) return;
				saved.push( { el: el, html: el.innerHTML } );
				// Keep the marker, or the hidden per-item lines flash while loading.
				var marker = el.querySelector( '.quickshipd-same-date' );
				el.innerHTML = ( marker ? marker.outerHTML : '' ) + SKELETON_HTML;
			} );
		} );

		// If the refresh failed, nothing replaces them. Put the estimates back.
		jQuery( document.body ).on( 'updated_checkout checkout_error', function () {
			saved.forEach( function ( item ) {
				if ( item.el.isConnected && item.el.querySelector( '.quickshipd-checkout-skeleton' ) ) {
					item.el.innerHTML = item.html;
				}
			} );
			saved = [];
			startCountdown(); // The refreshed row may be the first countdown on the page.
		} );
	}

	// Classic cart replaces its totals over AJAX, possibly adding the first countdown.
	function initClassicCart() {
		if ( !window.jQuery ) return;
		jQuery( document.body ).on( 'updated_cart_totals updated_wc_div', startCountdown );
		// Switching shipping redraws only the totals, leaving item dates stale.
		jQuery( document.body ).on( 'updated_shipping_method', function () {
			if ( document.querySelector( '.woocommerce-cart-form .quickshipd-item-date' ) ) {
				jQuery( document.body ).trigger( 'wc_update_cart' );
			}
		} );
	}

	function initCheckoutSkeleton() {
		// Block checkout.
		if ( document.querySelector( '.wp-block-woocommerce-checkout' ) ) {
			initBlockCheckoutSkeleton();
		}
		// Classic checkout.
		initClassicCheckoutSkeleton();
	}

	// -- Boot ---------------------------------------------------------------

	function init() { startCountdown(); initVariation(); initCheckoutSkeleton(); initClassicCart(); }

	document.readyState === 'loading'
		? document.addEventListener('DOMContentLoaded', init)
		: init();
}());
