/**
 * QuickShipD Delivery Date: block cart and checkout summary.
 * The HTML is built and escaped in PHP; frontend.js ticks the countdown.
 */
(function (wp, wc) {
	'use strict';

	if (!wp || !wc || !wc.blocksCheckout || !wc.blocksCheckout.ExperimentalOrderMeta) return;

	var el = wp.element.createElement;

	function Estimate(props) {
		var data = props.extensions && props.extensions.quickshipd;
		// Same moments the order summary shows its own placeholders.
		var loading = wp.data.useSelect(function (select) {
			var cart = select('wc/store/cart');
			return cart.isShippingRateBeingSelected() || cart.isCustomerDataUpdating();
		}, []);
		if (!data || !data.html) return null;
		var html = data.html;
		if (loading) {
			// Keep the marker, or the hidden per-item lines flash while loading.
			html = (html.indexOf('quickshipd-same-date') > -1 ? '<span class="quickshipd-same-date" hidden></span>' : '') +
				'<div class="quickshipd-checkout-skeleton">' +
					'<span class="quickshipd-skel-line quickshipd-skel-line--lg"></span>' +
					'<span class="quickshipd-skel-line quickshipd-skel-line--sm"></span>' +
				'</div>';
		}
		return el('div', {
			className: 'wc-block-components-totals-wrapper',
			style: { padding: '12px 16px' },
			dangerouslySetInnerHTML: { __html: html }
		});
	}

	wp.plugins.registerPlugin('quickshipd-checkout', {
		render: function () {
			return el(wc.blocksCheckout.ExperimentalOrderMeta, null, el(Estimate));
		},
		scope: 'woocommerce-checkout'
	});
}(window.wp, window.wc));
