<?php
/**
 * Frontend rendering for all display contexts.
 *
 * @package QuickShipD
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class QuickShipD_Display
 *
 * Renders the estimated delivery date HTML for product pages, shop archives,
 * cart, and checkout. All output is escaped. Inline colours come from options,
 * never from user-supplied URL parameters.
 *
 * @since 1.0.0
 */
class QuickShipD_Display {

	/**
	 * Set when a render asks for the frontend assets before they are registered.
	 *
	 * @var bool
	 */
	private static $needs_assets = false;

	/**
	 * Id of the WooCommerce email currently being rendered, if any.
	 *
	 * @var string
	 */
	private static $email_context = '';

	/**
	 * Order item meta key holding the estimate.
	 */
	const ORDER_META_KEY = 'Est. Delivery';

	/**
	 * Register all frontend hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( 'yes' !== get_option( 'quickshipd_enabled', 'yes' ) ) {
			return;
		}

		// Product page.
		if ( 'yes' === get_option( 'quickshipd_show_product', 'yes' ) ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'render_product' ), 25 );
		}

		// Shop / archive pages.
		if ( 'yes' === get_option( 'quickshipd_show_shop', 'no' ) ) {
			add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'render_shop' ), 15 );
		}

		// Cart item data.
		if ( 'yes' === get_option( 'quickshipd_show_cart', 'yes' ) ) {
			add_filter( 'woocommerce_get_item_data', array( $this, 'render_cart_item' ), 10, 2 );
		}

		// Checkout order review.
		if ( 'yes' === get_option( 'quickshipd_show_checkout', 'yes' ) ) {
			add_action( 'woocommerce_review_order_before_shipping', array( $this, 'render_checkout' ) );

			// CartFlows collapses the order summary on phones, so repeat the estimate below its shipping section.
			if ( defined( 'CARTFLOWS_VER' ) ) {
				add_action( 'woocommerce_checkout_after_customer_details', array( $this, 'render_below_shipping' ), 11 );
				add_filter( 'woocommerce_update_order_review_fragments', array( $this, 'below_shipping_fragment' ) );
			}
			add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_after', array( $this, 'enqueue_block_summary' ) );
		}

		// Cart totals: the same whole-order estimate as checkout.
		if ( 'yes' === get_option( 'quickshipd_show_cart', 'yes' ) ) {
			add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'render_checkout' ) );
			add_action( 'woocommerce_blocks_enqueue_cart_block_scripts_after', array( $this, 'enqueue_block_summary' ) );
		}

		// Store API data feeding both block summaries.
		if ( 'yes' === get_option( 'quickshipd_show_checkout', 'yes' ) || 'yes' === get_option( 'quickshipd_show_cart', 'yes' ) ) {
			add_action( 'init', array( $this, 'register_block_data' ) );
		}

		// Persist the estimate on order line items so it appears in emails,
		// the admin order screen, and My Account. Fires for both the classic
		// and block checkout (the Store API delegates to WC_Checkout).
		if ( 'yes' === get_option( 'quickshipd_show_order_meta', 'yes' ) ) {
			add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item_date' ), 10, 3 );
		}

		// Track which email is rendering, so the estimate can be dropped from
		// the ones the store has switched off.
		add_action( 'woocommerce_email_order_details', array( $this, 'open_email_context' ), 1, 4 );
		add_action( 'woocommerce_email_order_details', array( $this, 'close_email_context' ), 999 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'filter_email_item_meta' ), 10, 2 );

		// Assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Shortcode: for page builders and themes that never fire our hooks.
		add_shortcode( 'quickshipd', array( $this, 'shortcode' ) );

		// AJAX: variation change.
		add_action( 'wp_ajax_quickshipd_variation_date', array( $this, 'ajax_variation_date' ) );
		add_action( 'wp_ajax_nopriv_quickshipd_variation_date', array( $this, 'ajax_variation_date' ) );

	}

	/**
	 * Register preview AJAX — always available in admin regardless of enabled state.
	 *
	 * @return void
	 */
	public function init_preview_ajax(): void {
		add_action( 'wp_ajax_quickshipd_preview', array( $this, 'ajax_preview' ) );
	}

	// -----------------------------------------------------------------------
	// Product page.
	// -----------------------------------------------------------------------

	/**
	 * Output the delivery estimate on a single product page.
	 *
	 * @return void
	 */
	public function render_product(): void {
		global $product;

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside build_html.
		echo self::product_html( $product );
	}

	/**
	 * Build the product-context estimate for a product, or '' if it should not
	 * show. Shared by the product hook and the shortcode.
	 *
	 * @param  mixed  $product  WC_Product instance (anything else returns '').
	 * @param  string $context  Display context passed to build_html().
	 * @return string
	 */
	private static function product_html( $product, string $context = 'product' ): string {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		// Honour the per-product disable flag.
		if ( 'yes' === get_post_meta( $product->get_id(), '_quickshipd_disabled', true ) ) {
			return '';
		}

		// Only show for in-stock products.
		if ( ! $product->is_in_stock() ) {
			return '';
		}

		self::enqueue();

		// For variable products show a placeholder that JS will populate when
		// a variation is selected.
		if ( $product->is_type( 'variable' ) ) {
			return '<div class="quickshipd-delivery quickshipd-variable" data-nonce="' . esc_attr( wp_create_nonce( 'quickshipd_variation' ) ) . '" data-ajax="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" style="display:none;"></div>';
		}

		$result = in_array( $context, array( 'product', 'shop' ), true )
			? self::product_result( $product )
			: QuickShipD_Calculator::from_settings( ( new self() )->get_selected_shipping_method_overrides(), $product->get_id() )->calculate();

		return self::build_html( $result, $product->get_id(), $context );
	}

	/**
	 * Calculate a product estimate using eligible shipping rates when enabled.
	 *
	 * @param WC_Product $product Product being displayed.
	 * @return array Calculator result.
	 */
	private static function product_result( $product ): array {
		$now    = new \DateTime( 'now', wp_timezone() );
		$result = QuickShipD_Calculator::from_settings( array(), $product->get_id() )->calculate( $now );
		if ( 'yes' !== get_option( 'quickshipd_product_fastest_shipping', 'no' ) || ! $product->needs_shipping() || ! WC()->customer || ! WC()->session || ! WC()->cart ) {
			return $result;
		}

		$customer = WC()->customer;
		if ( '' === $customer->get_shipping_country() || ( ! $customer->has_calculated_shipping() && '' === $customer->get_shipping_postcode() && '' === $customer->get_shipping_address_1() ) ) {
			return $result;
		}

		$cost    = (float) wc_get_price_excluding_tax( $product );
		$package = array(
			'contents'        => array(
				'quickshipd_product' => array(
					'data'              => $product,
					'product_id'        => $product->get_parent_id() ? $product->get_parent_id() : $product->get_id(),
					'variation_id'      => $product->is_type( 'variation' ) ? $product->get_id() : 0,
					'variation'         => $product->is_type( 'variation' ) ? $product->get_variation_attributes() : array(),
					'quantity'          => 1,
					'line_total'        => $cost,
					'line_subtotal'     => $cost,
					'line_tax'          => 0,
					'line_subtotal_tax' => 0,
				),
			),
			'contents_cost'   => $cost,
			'applied_coupons' => array(),
			'user'            => array( 'ID' => get_current_user_id() ),
			'destination'     => array(
				'country'   => $customer->get_shipping_country(),
				'state'     => $customer->get_shipping_state(),
				'postcode'  => $customer->get_shipping_postcode(),
				'city'      => $customer->get_shipping_city(),
				'address'   => $customer->get_shipping_address_1(),
				'address_1' => $customer->get_shipping_address_1(),
				'address_2' => $customer->get_shipping_address_2(),
			),
			'cart_subtotal'   => $cost,
		);
		// A separate cache key prevents product estimates overwriting checkout rates.
		$package = WC()->shipping()->calculate_shipping_for_package( $package, 'quickshipd_product' );
		$fastest = null;
		foreach ( $package['rates'] ?? array() as $rate ) {
			if ( in_array( $rate->get_method_id(), array( 'local_pickup', 'pickup_location' ), true ) ) {
				continue;
			}
			$method   = WC_Shipping_Zones::get_shipping_method( $rate->get_instance_id() );
			$estimate = QuickShipD_Calculator::from_settings( self::shipping_method_overrides( $method ), $product->get_id() )->calculate( $now );
			if ( null === $fastest || $estimate['min_date'] < $fastest['min_date'] || ( $estimate['min_date']->format( 'Y-m-d' ) === $fastest['min_date']->format( 'Y-m-d' ) && $estimate['max_date'] < $fastest['max_date'] ) ) {
				$fastest = $estimate;
			}
		}
		return $fastest ?? $result;
	}

	/**
	 * Shortcode handler for [quickshipd].
	 *
	 * Renders the same estimate as the product page, for page builders and
	 * themes that never fire woocommerce_single_product_summary.
	 *
	 * @param  array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
				'context'    => 'product',
			),
			is_array( $atts ) ? $atts : array(),
			'quickshipd'
		);

		$product_id = absint( $atts['product_id'] );
		$product    = $product_id ? wc_get_product( $product_id ) : ( $GLOBALS['product'] ?? null );

		// Page builders do not always prime the global, so fall back to the post.
		if ( ! $product instanceof WC_Product ) {
			$product = wc_get_product( get_the_ID() );
		}

		$context = in_array( $atts['context'], array( 'product', 'shop', 'cart', 'checkout' ), true )
			? $atts['context']
			: 'product';

		return self::product_html( $product, $context );
	}

	// -----------------------------------------------------------------------
	// Shop / archive.
	// -----------------------------------------------------------------------

	/**
	 * Output a compact delivery estimate on shop archive pages.
	 *
	 * @return void
	 */
	public function render_shop(): void {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		if ( 'yes' === get_post_meta( $product->get_id(), '_quickshipd_disabled', true ) ) {
			return;
		}

		if ( ! $product->is_in_stock() ) {
			return;
		}

		$result = self::product_result( $product );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo self::build_html( $result, $product->get_id(), 'shop' );
	}

	// -----------------------------------------------------------------------
	// Cart item data.
	// -----------------------------------------------------------------------

	/**
	 * Append delivery estimate as a cart item data row.
	 *
	 * @param  array $item_data  Existing item data.
	 * @param  array $cart_item  Cart item array.
	 * @return array
	 */
	public function render_cart_item( array $item_data, array $cart_item ): array {
		$product_id = isset( $cart_item['variation_id'] ) && $cart_item['variation_id']
			? $cart_item['variation_id']
			: $cart_item['product_id'];

		if ( 'yes' === get_post_meta( $cart_item['product_id'], '_quickshipd_disabled', true ) ) {
			return $item_data;
		}

		$overrides = $this->get_selected_shipping_method_overrides();
		$calc      = QuickShipD_Calculator::from_settings( $overrides, (int) $product_id );
		$result    = $calc->calculate();

		if ( ! $result['show'] ) {
			return $item_data;
		}

		$date_label = self::format_date_label( $result );

		$item_data[] = array(
			'name'    => esc_html__( 'Est. Delivery', 'quickshipd' ),
			'value'   => esc_html( $date_label ),
			'display' => '<span class="quickshipd-item-date">' . esc_html( $date_label ) . '</span>',
		);

		return $item_data;
	}

	// -----------------------------------------------------------------------
	// Order line item persistence.
	// -----------------------------------------------------------------------

	/**
	 * Store the delivery estimate on the order line item at checkout.
	 *
	 * WooCommerce renders non-underscore item meta automatically in every
	 * order email, the admin order screen, and the customer order view, so no
	 * template overrides are needed.
	 *
	 * @param  WC_Order_Item $item          Order line item being created.
	 * @param  string        $cart_item_key Cart item key (unused).
	 * @param  array         $values        Cart item data.
	 * @return void
	 */
	public function save_order_item_date( $item, $cart_item_key, $values ): void {
		if ( ! is_array( $values ) || empty( $values['product_id'] ) || ! is_callable( array( $item, 'add_meta_data' ) ) ) {
			return;
		}

		/**
		 * Filter whether the estimate is stored on this order line at all.
		 * Returning false keeps it out of emails, admin orders, and My Account.
		 *
		 * @param bool  $save   Whether to store the estimate.
		 * @param mixed $item   Order line item being created.
		 * @param array $values Cart item data.
		 */
		if ( ! apply_filters( 'quickshipd_save_order_item_date', true, $item, $values ) ) {
			return;
		}

		if ( 'yes' === get_post_meta( $values['product_id'], '_quickshipd_disabled', true ) ) {
			return;
		}

		$product_id = ! empty( $values['variation_id'] ) ? $values['variation_id'] : $values['product_id'];

		$calc   = QuickShipD_Calculator::from_settings( $this->get_selected_shipping_method_overrides(), (int) $product_id );
		$result = $calc->calculate();

		if ( ! $result['show'] ) {
			return;
		}

		$item->add_meta_data( __( 'Est. Delivery', 'quickshipd' ), self::format_date_label( $result ), true );
	}

	// -----------------------------------------------------------------------
	// Email visibility.
	// -----------------------------------------------------------------------

	/**
	 * Order emails the estimate can appear in, as id => title.
	 *
	 * @return array<string, string>
	 */
	public static function get_order_emails(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->mailer() ) {
			return array();
		}

		// These carry no order item table, so the estimate could never show.
		$skip = array( 'customer_new_account', 'customer_reset_password', 'admin_payment_gateway_enabled' );

		$emails = array();
		$titles = array();

		foreach ( WC()->mailer()->get_emails() as $email ) {
			if ( ! isset( $email->id ) || in_array( $email->id, $skip, true ) ) {
				continue;
			}

			$id    = (string) $email->id;
			$title = $email->get_title() ? $email->get_title() : $id;

			$emails[ $id ] = $title;
			$titles[]      = $title;
		}

		// WooCommerce ships an admin and a customer copy of some emails under
		// the same title, so say who each one goes to when that happens.
		$repeated = array_keys( array_filter( array_count_values( $titles ), static fn( $count ) => $count > 1 ) );

		if ( empty( $repeated ) ) {
			return $emails;
		}

		foreach ( WC()->mailer()->get_emails() as $email ) {
			if ( ! isset( $email->id ) || ! isset( $emails[ (string) $email->id ] ) ) {
				continue;
			}

			$id = (string) $email->id;
			if ( ! in_array( $emails[ $id ], $repeated, true ) ) {
				continue;
			}

			$emails[ $id ] = sprintf(
				/* translators: 1: email name, 2: who receives it */
				__( '%1$s (%2$s)', 'quickshipd' ),
				$emails[ $id ],
				$email->is_customer_email() ? __( 'to customer', 'quickshipd' ) : __( 'to admin', 'quickshipd' )
			);
		}

		return $emails;
	}

	/**
	 * Whether the estimate should render in a given email.
	 *
	 * @param  string $email_id WooCommerce email id.
	 * @return bool
	 */
	public static function email_shows_estimate( string $email_id ): bool {
		$excluded = (array) get_option( 'quickshipd_email_exclude', array() );
		$show     = ! in_array( $email_id, array_map( 'strval', $excluded ), true );

		/**
		 * Filter whether the estimate renders in a specific WooCommerce email.
		 *
		 * @param bool   $show     Whether to show it.
		 * @param string $email_id WooCommerce email id, e.g. customer_processing_order.
		 */
		return (bool) apply_filters( 'quickshipd_show_in_email', $show, $email_id );
	}

	/**
	 * Remember which email is rendering.
	 *
	 * @param  mixed $order         Order object.
	 * @param  bool  $sent_to_admin Whether the email goes to an admin.
	 * @param  bool  $plain_text    Whether this is the plain text version.
	 * @param  mixed $email         WC_Email instance.
	 * @return void
	 */
	public function open_email_context( $order, $sent_to_admin = false, $plain_text = false, $email = null ): void {
		self::$email_context = is_object( $email ) && isset( $email->id ) ? (string) $email->id : '';
	}

	/**
	 * Forget the email being rendered.
	 *
	 * @return void
	 */
	public function close_email_context(): void {
		self::$email_context = '';
	}

	/**
	 * Strip the estimate from the item table of emails it is switched off for.
	 *
	 * @param  array $formatted Formatted meta objects.
	 * @param  mixed $item      Order line item.
	 * @return array
	 */
	public function filter_email_item_meta( $formatted, $item ) {
		if ( '' === self::$email_context || ! is_array( $formatted ) ) {
			return $formatted;
		}

		if ( self::email_shows_estimate( self::$email_context ) ) {
			return $formatted;
		}

		// Match the current translation and the original, since the key stored
		// on older orders is whatever the site language was at checkout.
		$keys = array( __( 'Est. Delivery', 'quickshipd' ), self::ORDER_META_KEY );

		foreach ( $formatted as $index => $meta ) {
			if ( isset( $meta->key ) && in_array( $meta->key, $keys, true ) ) {
				unset( $formatted[ $index ] );
			}
		}

		return $formatted;
	}

	// -----------------------------------------------------------------------
	// Checkout.
	// -----------------------------------------------------------------------

	/**
	 * Output the delivery estimate in the cart totals or checkout order review table.
	 *
	 * @return void
	 */
	public function render_checkout(): void {
		$html = $this->checkout_html();
		if ( '' !== $html ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside build_html.
			echo '<tr id="quickshipd-checkout-delivery"><td colspan="2">' . $html . '</td></tr>';
		}
	}

	/**
	 * Output the estimate below the shipping section, outside the order summary.
	 *
	 * @return void
	 */
	public function render_below_shipping(): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside build_html.
		echo '<div class="quickshipd-below-shipping">' . $this->checkout_html() . '</div>';
	}

	/**
	 * Refresh that estimate when the shipping method or address changes.
	 *
	 * @param  array $fragments Checkout AJAX fragments.
	 * @return array
	 */
	public function below_shipping_fragment( array $fragments ): array {
		$fragments['.quickshipd-below-shipping'] = '<div class="quickshipd-below-shipping">' . $this->checkout_html() . '</div>';
		return $fragments;
	}

	/**
	 * Send the order estimate with the Store API cart, so the block cart and
	 * checkout get a fresh one whenever the cart or shipping method changes.
	 *
	 * @return void
	 */
	public function register_block_data(): void {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart',
				'namespace'       => 'quickshipd',
				'data_callback'   => function () {
					return array( 'html' => $this->checkout_html() );
				},
				'schema_callback' => static function () {
					return array(
						'html' => array(
							'type'     => 'string',
							'readonly' => true,
						),
					);
				},
			)
		);
	}

	/**
	 * Load the script that places the estimate in the block cart or checkout summary.
	 *
	 * @return void
	 */
	public function enqueue_block_summary(): void {
		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_enqueue_script(
			'quickshipd-checkout-block',
			QUICKSHIPD_URL . 'assets/js/checkout-block' . $suffix . '.js',
			array( 'wp-data', 'wp-element', 'wp-plugins', 'wc-blocks-checkout' ),
			QUICKSHIPD_VERSION,
			true
		);
	}

	/**
	 * Delivery estimate for the whole cart, shared by classic and block checkout.
	 *
	 * @return string Escaped HTML, or '' if nothing should show.
	 */
	private function checkout_html(): string {
		if ( ! WC()->cart ) {
			return '';
		}

		$overrides  = $this->get_selected_shipping_method_overrides();
		$max_result = null;
		$countdown  = null;
		$dates      = array();

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product_id = isset( $cart_item['variation_id'] ) && $cart_item['variation_id']
				? $cart_item['variation_id']
				: $cart_item['product_id'];

			if ( 'yes' === get_post_meta( $cart_item['product_id'], '_quickshipd_disabled', true ) ) {
				continue;
			}

			$calc   = QuickShipD_Calculator::from_settings( $overrides, (int) $product_id );
			$result = $calc->calculate();

			if ( $result['show'] ) {
				$dates[ self::format_date_label( $result ) ] = true;
			}

			// The earliest cutoff in the cart is the first one that can move a date.
			$countdown = null === $countdown ? $result['countdown_seconds'] : min( $countdown, $result['countdown_seconds'] );

			// Keep the latest max_date (worst-case delivery for the full order).
			if ( null === $max_result || $result['max_date'] > $max_result['max_date'] ) {
				$max_result = $result;
			}
		}

		if ( null === $max_result ) {
			return '';
		}

		$max_result['countdown_seconds'] = $countdown;

		$html = self::build_html( $max_result, null, 'checkout' );

		// One shared date: the CSS hides the per-item lines that would repeat it.
		if ( '' !== $html && 1 === count( $dates ) ) {
			$html = '<span class="quickshipd-same-date" hidden></span>' . $html;
		}

		return $html;
	}

	// -----------------------------------------------------------------------
	// HTML builder — shared by all contexts.
	// -----------------------------------------------------------------------

	/**
	 * Build the delivery date HTML string.
	 *
	 * This is public so the admin preview AJAX handler can call it directly.
	 *
	 * @param  array    $result     Output from QuickShipD_Calculator::calculate().
	 * @param  int|null $product_id Product ID (for context; currently unused in HTML).
	 * @param  string   $context    One of 'product', 'shop', 'cart', 'checkout'.
	 * @param  array    $s          Optional settings overrides (used by live preview).
	 * @return string   Escaped HTML.
	 */
	public static function build_html( array $result, ?int $product_id, string $context, array $s = array() ): string {
		if ( empty( $result['show'] ) ) {
			return '';
		}

		// Single choke point for every context, so markup never ships unstyled.
		self::enqueue();

		$opt = static function ( string $key, string $default ) use ( $s ): string {
			if ( isset( $s[ $key ] ) && '' !== $s[ $key ] ) {
				return (string) $s[ $key ];
			}
			$val = (string) get_option( $key, $default );
			return '' !== $val ? $val : $default;
		};

		$primary_color   = $opt( 'quickshipd_text_color', '#16a34a' );
		$secondary_color = $opt( 'quickshipd_secondary_color', '#6b7280' );
		$bg_color        = $opt( 'quickshipd_bg_color', '#f0fdf4' );
		$border_radius   = max( 0, (int) $opt( 'quickshipd_border_radius', '8' ) );
		$padding         = max( 0, (int) $opt( 'quickshipd_padding', '10' ) );
		$date_fmt        = $opt( 'quickshipd_date_format', 'D, M j' );
		$icon_type       = $opt( 'quickshipd_icon', 'truck' );

		$min_date_fmt = QuickShipD_Calculator::format_date( $result['min_date'], $date_fmt );
		$max_date_fmt = QuickShipD_Calculator::format_date( $result['max_date'], $date_fmt );

		$product_context = in_array( $context, array( 'product', 'shop' ), true );
		$date_mode       = $product_context ? $opt( 'quickshipd_product_date', 'range' ) : 'range';
		$selected_date   = 'soonest' === $date_mode ? $min_date_fmt : $max_date_fmt;
		$single_date     = in_array( $date_mode, array( 'soonest', 'latest' ), true );

		// Build date label from template.
		if ( $result['is_range'] && ! $single_date ) {
			$tpl        = $opt( 'quickshipd_text_range', 'Get it {start} – {end}' );
			$date_label = str_replace(
				array( '{start}', '{end}' ),
				array( $min_date_fmt, $max_date_fmt ),
				$tpl
			);
		} else {
			$tpl        = $opt( 'quickshipd_text_single', 'Get it by {date}' );
			if ( 'soonest' === $date_mode && 'Get it by {date}' === $tpl ) {
				$tpl = __( 'Get it as soon as {date}', 'quickshipd' );
			}
			$date_label = str_replace( '{date}', $selected_date, $tpl );
		}

		// Container inline style.
		$style_parts = array();
		if ( '' !== $bg_color ) {
			$style_parts[] = 'background-color:' . $bg_color;
			$style_parts[] = 'padding:' . $padding . 'px ' . ( $padding + 4 ) . 'px';
			$style_parts[] = 'border-radius:' . $border_radius . 'px';
		}
		$container_style = implode( ';', $style_parts );

		// Context CSS class.
		$context_class = 'quickshipd-context-' . sanitize_html_class( $context );

		// Icon SVG.
		$icon_svg = self::get_icon_svg( $icon_type );

		$html  = '<div class="quickshipd-delivery ' . esc_attr( $context_class ) . '"' . ( $container_style ? ' style="' . esc_attr( $container_style ) . '"' : '' ) . '>';
		$html .= '<div class="quickshipd-estimate" style="color:' . esc_attr( $primary_color ) . '">';
		$html .= $icon_svg;
		$html .= '<span class="quickshipd-date-text">' . esc_html( $date_label ) . '</span>';
		$html .= '</div>';

		// Countdown (product and checkout only, and only if enabled and there are seconds left).
		if (
			in_array( $context, array( 'product', 'checkout' ), true ) &&
			'yes' === $opt( 'quickshipd_show_countdown', 'yes' ) &&
			$result['countdown_seconds'] > 0
		) {
			$show_secs      = 'yes' === $opt( 'quickshipd_show_countdown_seconds', 'yes' );
			$countdown_fmt  = QuickShipD_Calculator::format_countdown( $result['countdown_seconds'], $show_secs );
			$countdown_tpl  = $opt( 'quickshipd_text_countdown', 'Order within {countdown} to get it by {date}' );
			if ( 'soonest' === $date_mode && 'Order within {countdown} to get it by {date}' === $countdown_tpl ) {
				$countdown_tpl = __( 'Order within {countdown} to get it as soon as {date}', 'quickshipd' );
			}
			// Bold time uses primary color; surrounding text uses secondary color.
			$strong_html    = '<strong style="color:' . esc_attr( $primary_color ) . '">' . esc_html( $countdown_fmt ) . '</strong>';
			$countdown_text = str_replace(
				array( '{countdown}', '{date}' ),
				array( $strong_html, esc_html( $selected_date ) ),
				esc_html( $countdown_tpl )
			);
			$data_secs_attr = $show_secs ? ' data-show-seconds="1"' : '';
			$html .= '<div class="quickshipd-countdown" style="color:' . esc_attr( $secondary_color ) . '" data-seconds="' . absint( $result['countdown_seconds'] ) . '"' . $data_secs_attr . '>';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$html .= $countdown_text;
			$html .= '</div>';
		}

		if ( $product_context && 'yes' === $opt( 'quickshipd_product_fastest_shipping', 'no' ) ) {
			$html .= '<div class="quickshipd-shipping-note" style="color:' . esc_attr( $secondary_color ) . '">' . esc_html__( 'With the fastest shipping option.', 'quickshipd' ) . '</div>';
		}
		$html .= '</div>';

		return $html;
	}

	// -----------------------------------------------------------------------
	// Assets.
	// -----------------------------------------------------------------------

	/**
	 * Enqueue frontend CSS and JS on relevant pages only.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_register_style(
			'quickshipd-frontend',
			QUICKSHIPD_URL . 'assets/css/frontend' . $suffix . '.css',
			array(),
			QUICKSHIPD_VERSION
		);

		wp_register_script(
			'quickshipd-frontend',
			QUICKSHIPD_URL . 'assets/js/frontend' . $suffix . '.js',
			array(),
			QUICKSHIPD_VERSION,
			true
		);

		wp_localize_script(
			'quickshipd-frontend',
			'quickshipdData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'quickshipd_variation' ),
			)
		);

		$show_product  = 'yes' === get_option( 'quickshipd_show_product', 'yes' );
		$show_shop     = 'yes' === get_option( 'quickshipd_show_shop', 'no' );
		$show_cart     = 'yes' === get_option( 'quickshipd_show_cart', 'yes' );
		$show_checkout = 'yes' === get_option( 'quickshipd_show_checkout', 'yes' );

		// Load up front on the pages we know about so the styles land in <head>.
		// Anywhere else (page builders, product loops on a static home page) the
		// render itself enqueues them and WordPress prints them in the footer.
		$should_load = (
			( $show_product && is_product() ) ||
			( $show_shop && ( is_shop() || is_product_category() || is_product_tag() ) ) ||
			( $show_cart && is_cart() ) ||
			( $show_checkout && is_checkout() )
		);

		if ( $should_load || self::$needs_assets ) {
			wp_enqueue_style( 'quickshipd-frontend' );
			wp_enqueue_script( 'quickshipd-frontend' );
		}
	}

	/**
	 * Ask for the frontend assets from inside a render, so markup produced
	 * outside the templates above still gets its stylesheet.
	 *
	 * Block themes render the template before wp_enqueue_scripts runs, so an
	 * enqueue at that point would be dropped — flag it and let enqueue_assets()
	 * pick it up. Classic themes render later, after registration, where an
	 * immediate enqueue still prints in the footer.
	 *
	 * @return void
	 */
	private static function enqueue(): void {
		if ( ! did_action( 'wp_enqueue_scripts' ) ) {
			self::$needs_assets = true;
			return;
		}

		wp_enqueue_style( 'quickshipd-frontend' );
		wp_enqueue_script( 'quickshipd-frontend' );
	}

	// -----------------------------------------------------------------------
	// AJAX handlers.
	// -----------------------------------------------------------------------

	/**
	 * AJAX handler: return updated delivery HTML for a specific variation.
	 *
	 * @return void
	 */
	public function ajax_variation_date(): void {
		check_ajax_referer( 'quickshipd_variation', 'nonce' );

		$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		if ( ! $variation_id ) {
			wp_send_json_error( array( 'message' => 'invalid_id' ) );
		}

		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! $variation->is_in_stock() ) {
			wp_send_json_success( array( 'html' => '' ) );
		}

		$parent_id = $variation->get_parent_id();
		if ( 'yes' === get_post_meta( $parent_id, '_quickshipd_disabled', true ) ) {
			wp_send_json_success( array( 'html' => '' ) );
		}

		$result = self::product_result( $variation );

		wp_send_json_success( array( 'html' => self::build_html( $result, $variation_id, 'product' ) ) );
	}

	/**
	 * AJAX handler: return a preview for the admin settings page.
	 *
	 * @return void
	 */
	public function ajax_preview(): void {
		check_ajax_referer( 'quickshipd_preview', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ) );
		}

		// ---- Delivery settings ----
		$min_days    = isset( $_POST['quickshipd_min_days'] ) ? absint( wp_unslash( $_POST['quickshipd_min_days'] ) ) : (int) get_option( 'quickshipd_min_days', 3 );
		$max_days    = isset( $_POST['quickshipd_max_days'] ) ? absint( wp_unslash( $_POST['quickshipd_max_days'] ) ) : (int) get_option( 'quickshipd_max_days', 5 );
		$cutoff_hour = isset( $_POST['quickshipd_cutoff_hour'] ) ? absint( wp_unslash( $_POST['quickshipd_cutoff_hour'] ) ) : (int) get_option( 'quickshipd_cutoff_hour', 14 );
		$cutoff_min  = isset( $_POST['quickshipd_cutoff_min'] ) ? absint( wp_unslash( $_POST['quickshipd_cutoff_min'] ) ) : (int) get_option( 'quickshipd_cutoff_min', 0 );

		$excluded_days = array();
		if ( isset( $_POST['quickshipd_excluded_days'] ) && is_array( $_POST['quickshipd_excluded_days'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Mapped via absint below.
			$excluded_days = array_map( 'absint', wp_unslash( $_POST['quickshipd_excluded_days'] ) );
		}

		$holidays_raw = isset( $_POST['quickshipd_holidays'] )
			? wp_unslash( $_POST['quickshipd_holidays'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Normalized via calculator.
			: get_option( 'quickshipd_holidays', array() );
		if ( is_string( $holidays_raw ) ) {
			$decoded = json_decode( $holidays_raw, true );
			$holidays_raw = ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) ? $decoded : $holidays_raw;
		}
		$holidays = QuickShipD_Calculator::expand_holidays(
			QuickShipD_Calculator::normalize_holiday_entries( $holidays_raw )
		);

		$calc   = new QuickShipD_Calculator( $min_days, $max_days, $cutoff_hour, $cutoff_min, $excluded_days, $holidays );
		$result = $calc->calculate();

		// ---- Style / display settings (for live preview) ----
		$style_keys = array(
			'quickshipd_product_date',
			'quickshipd_product_fastest_shipping',
			'quickshipd_text_single',
			'quickshipd_text_range',
			'quickshipd_text_countdown',
			'quickshipd_date_format',
			'quickshipd_icon',
			'quickshipd_text_color',
			'quickshipd_bg_color',
			'quickshipd_show_countdown',
		);
		$settings = array();
		foreach ( $style_keys as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$settings[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}
		}

		wp_send_json_success( array( 'html' => self::build_html( $result, null, 'product', $settings ) ) );
	}

	// -----------------------------------------------------------------------
	// Helpers.
	// -----------------------------------------------------------------------

	/**
	 * Format a calculator result as a plain-text date label.
	 *
	 * @param  array $result Output from QuickShipD_Calculator::calculate().
	 * @return string
	 */
	private static function format_date_label( array $result ): string {
		$date_fmt_val = (string) get_option( 'quickshipd_date_format', 'D, M j' );
		$date_fmt     = '' !== $date_fmt_val ? $date_fmt_val : 'D, M j';

		return $result['is_range']
			? QuickShipD_Calculator::format_date( $result['min_date'], $date_fmt ) . ' – ' . QuickShipD_Calculator::format_date( $result['max_date'], $date_fmt )
			: QuickShipD_Calculator::format_date( $result['max_date'], $date_fmt );
	}

	/**
	 * Get the days overrides for the currently selected shipping method, if any.
	 *
	 * @return array Associative array with 'min_days' and/or 'max_days' keys.
	 */
	private function get_selected_shipping_method_overrides(): array {
		if ( ! WC()->cart || ! WC()->session ) {
			return array();
		}

		$chosen_methods = WC()->session->get( 'chosen_shipping_methods', array() );
		if ( empty( $chosen_methods ) ) {
			return array();
		}

		$method_id_full = reset( $chosen_methods ); // e.g. "flat_rate:3".
		if ( ! $method_id_full ) {
			return array();
		}

		// Parse instance ID.
		$parts       = explode( ':', $method_id_full );
		$instance_id = isset( $parts[1] ) ? absint( $parts[1] ) : 0;
		if ( ! $instance_id ) {
			return array();
		}

		// Use WooCommerce's own API to read instance settings (stored serialised, not as flat options).
		$method = WC_Shipping_Zones::get_shipping_method( $instance_id );
		if ( ! $method ) {
			return array();
		}

		return self::shipping_method_overrides( $method );
	}

	/**
	 * Read delivery overrides from a shipping method instance.
	 *
	 * @param mixed $method Shipping method instance.
	 * @return array Delivery days overrides.
	 */
	public static function shipping_method_overrides( $method ): array {
		if ( ! is_object( $method ) ) {
			return array();
		}
		// Read the saved instance settings directly. get_option() only routes to
		// the instance values for keys present in get_instance_form_fields(),
		// and our fields are only filtered in on admin screens.
		$settings = method_exists( $method, 'get_instance_option_key' )
			? (array) get_option( $method->get_instance_option_key(), array() )
			: array();

		$min = $settings['quickshipd_min_days'] ?? '';
		$max = $settings['quickshipd_max_days'] ?? '';

		$overrides = array();
		if ( '' !== $min && is_numeric( $min ) ) {
			$overrides['min_days'] = (int) $min;
		}
		if ( '' !== $max && is_numeric( $max ) ) {
			$overrides['max_days'] = (int) $max;
		}
		return $overrides;
	}

	/**
	 * Return an inline SVG for the selected icon type.
	 *
	 * @param  string $type Icon key: 'truck', 'box', or 'none'.
	 * @return string  Safe SVG string.
	 */
	private static function get_icon_svg( string $type ): string {
		if ( 'none' === $type ) {
			return '';
		}

		if ( 'box' === $type ) {
			return '<svg class="quickshipd-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">'
				. '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" stroke="currentColor" stroke-width="1.5" fill="none"/>'
				. '<polyline points="3.27 6.96 12 12.01 20.73 6.96" stroke="currentColor" stroke-width="1.5" fill="none"/>'
				. '<line x1="12" y1="22.08" x2="12" y2="12" stroke="currentColor" stroke-width="1.5"/>'
				. '</svg>';
		}

		// Default: truck.
		return '<svg class="quickshipd-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">'
			. '<path d="M1 3h15v13H1V3z" stroke="currentColor" stroke-width="1.5" fill="none"/>'
			. '<path d="M16 8h4l3 4v5h-7V8z" stroke="currentColor" stroke-width="1.5" fill="none"/>'
			. '<circle cx="5.5" cy="18.5" r="2" stroke="currentColor" stroke-width="1.5" fill="none"/>'
			. '<circle cx="18.5" cy="18.5" r="2" stroke="currentColor" stroke-width="1.5" fill="none"/>'
			. '</svg>';
	}
}
