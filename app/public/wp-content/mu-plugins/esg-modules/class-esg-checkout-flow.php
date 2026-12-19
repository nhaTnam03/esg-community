<?php
/**
 * Guided 4-Step ESG Purchase Flow, Cart & Checkout UX Polish,
 * Optional B2B VAT Invoice Persistence, Trust Strip, Copy JS & Deliverable Unlocking.
 */

defined( 'ABSPATH' ) || exit;

final class ESG_Checkout_Flow {
	private static bool $stepper_rendered = false;

	public static function init(): void {
		// Scoped CSS + 1-click Copy & VAT UX script
		add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue_assets' ], 30 );

		// Wrap Classic WooCommerce Cart & Checkout shortcodes inside .stitch-wp-wrap
		add_filter( 'do_shortcode_tag', [ self::class, 'wrap_wc_shortcodes' ], 15, 4 );

		// 4-Step Stepper & Inline Guidance + Trust Strip
		add_action( 'woocommerce_before_cart', [ self::class, 'render_cart_header' ], 5 );
		add_action( 'woocommerce_cart_is_empty', [ self::class, 'render_empty_cart_header' ], 5 );
		add_action( 'woocommerce_after_cart_table', [ self::class, 'render_cart_toolkit_upsell' ], 15 );
		add_action( 'woocommerce_after_cart', [ self::class, 'render_trust_strip' ], 10 );

		add_action( 'woocommerce_before_checkout_form', [ self::class, 'render_checkout_header' ], 5 );
		add_action( 'woocommerce_after_checkout_form', [ self::class, 'render_trust_strip' ], 10 );
		add_action( 'woocommerce_review_order_after_submit', [ self::class, 'render_checkout_mini_trust' ], 10 );

		add_action( 'woocommerce_before_thankyou', [ self::class, 'render_thankyou_header' ], 5 );
		add_action( 'woocommerce_thankyou', [ self::class, 'render_thankyou_downloads' ], 8 );
		add_action( 'woocommerce_thankyou', [ self::class, 'render_thankyou_vat_and_trust' ], 15 );
		add_action( 'woocommerce_before_account_orders', [ self::class, 'render_account_fallback_stepper' ], 5 );

		// Pure Online Order Flow (no physical shipping, no COD on digital carts)
		add_filter( 'woocommerce_cart_needs_shipping_address', [ self::class, 'filter_needs_shipping_address' ] );
		add_filter( 'woocommerce_available_payment_gateways', [ self::class, 'filter_online_only_gateways' ], 20 );

		// Checkout Fields Polish & Vietnamese Pre-fill / Validation / VAT Persistence
		add_filter( 'default_checkout_billing_country', [ self::class, 'default_country_vn' ] );
		add_filter( 'woocommerce_default_address_fields', [ self::class, 'optional_address_for_digital' ], 20 );
		add_filter( 'woocommerce_get_country_locale', [ self::class, 'optional_locale_address_for_digital' ], 20 );
		add_filter( 'woocommerce_checkout_fields', [ self::class, 'polish_checkout_fields' ], 20 );
		add_filter( 'woocommerce_checkout_get_value', [ self::class, 'prefill_checkout_value' ], 10, 2 );
		add_filter( 'woocommerce_order_button_text', [ self::class, 'filter_order_button_text' ] );

		add_action( 'woocommerce_after_checkout_billing_form', [ self::class, 'render_vat_invoice_fields' ], 15 );
		add_action( 'woocommerce_checkout_process', [ self::class, 'validate_checkout_fields' ] );
		add_action( 'woocommerce_checkout_update_order_meta', [ self::class, 'save_vat_and_channel_meta' ], 20, 2 );

		// Deliverable Download Permission Unlocking (on Processing & Completed)
		add_action( 'woocommerce_order_status_processing', [ self::class, 'on_order_paid_status' ], 20 );
		add_action( 'woocommerce_order_status_completed', [ self::class, 'on_order_paid_status' ], 20 );
	}

	/**
	 * Render crisp inline SVG icons for commerce screens without icon-font blocking.
	 */
	private static function ui_svg( string $name, int $size = 20, string $class = '' ): string {
		$cls_attr = '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '';
		$paths    = [
			'menu_book'     => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
			'bolt'          => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
			'receipt_long'  => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>',
			'verified_user' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
			'support_agent' => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
			'download'      => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
			'folder_zip'    => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/><path d="M12 11v6"/><path d="m9.5 14.5 2.5 2.5 2.5-2.5"/>',
		];
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return sprintf(
			'<svg%s width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
			$cls_attr,
			$size,
			$size,
			$paths[ $name ]
		);
	}

	/**
	 * Hide shipping address on digital-only Online orders.
	 */
	public static function filter_needs_shipping_address( bool $needs ): bool {
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->needs_shipping() ) {
			return false;
		}
		return $needs;
	}

	/**
	 * Keep Checkout strictly Online-only (remove COD for digital-only carts & order-pay).
	 */
	public static function filter_online_only_gateways( array $gateways ): array {
		if ( is_admin() ) {
			return $gateways;
		}
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
			$pay_oid = absint( get_query_var( 'order-pay' ) );
			$order   = $pay_oid ? wc_get_order( $pay_oid ) : null;
			if ( $order instanceof WC_Order && self::order_is_digital_only( $order ) ) {
				unset( $gateways['cod'] );
			}
			return $gateways;
		}
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->needs_shipping() ) {
			unset( $gateways['cod'] );
		}
		return $gateways;
	}

	private static function is_commerce_screen(): bool {
		if ( is_admin() ) {
			return false;
		}
		if (
			( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() )
			|| ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() )
		) {
			return true;
		}
		global $post;
		if ( $post instanceof WP_Post ) {
			foreach ( [ 'woocommerce_cart', 'woocommerce_checkout', 'woocommerce_my_account', 'esg_shopee_account', 'esg_member_account' ] as $sc ) {
				if ( has_shortcode( $post->post_content, $sc ) ) {
					return true;
				}
			}
		}
		return false;
	}

	public static function enqueue_assets(): void {
		if ( ! self::is_commerce_screen() ) {
			return;
		}

		$css = <<<'CSS'
.stitch-wp-wrap.esg-wc-flow-shell{width:100%;max-width:1280px;margin-inline:auto}
.esg-cf-stepper{background:#FFFFFF;border:1px solid #E9E3F5;border-radius:16px;padding:18px 20px;margin-bottom:24px;box-shadow:0 8px 24px -14px rgba(76,29,149,.12)}
.esg-cf-stepper-list{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;list-style:none;margin:0;padding:0}
.esg-cf-step{position:relative;display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:12px;border:1px solid #E9E3F5;background:#FAF8FF;transition:border-color 180ms ease,background-color 180ms ease}
.esg-cf-step.is-done{background:#ECFDF5;border-color:#A7F3D0}
.esg-cf-step.is-active{background:linear-gradient(135deg,#F5F0FF 0%,#FFFFFF 100%);border-color:#7C3AED;box-shadow:0 6px 18px -10px rgba(124,58,237,.35)}
.esg-cf-step-badge{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;flex-shrink:0;border-radius:9999px;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:700;background:#E9E3F5;color:#4C1D95}
.esg-cf-step.is-done .esg-cf-step-badge{background:#059669;color:#FFFFFF}
.esg-cf-step.is-active .esg-cf-step-badge{background:#7C3AED;color:#FFFFFF}
.esg-cf-step-title{display:block;font-family:"Be Vietnam Pro",sans-serif;font-size:13.5px;font-weight:700;line-height:1.3;color:#14241E}
.esg-cf-step.is-active .esg-cf-step-title{color:#6D28D9}
.esg-cf-step-sub{display:block;margin-top:2px;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;line-height:1.35;color:#52615B}
a.esg-cf-step-link{display:flex;align-items:flex-start;gap:10px;width:100%;min-height:44px;padding-block:4px;color:inherit;text-decoration:none}
a.esg-cf-step-link:hover .esg-cf-step-title{color:#7C3AED;text-decoration:underline;text-underline-offset:3px}
@media (max-width:900px){.esg-cf-stepper-list{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}
@media (max-width:520px){.esg-cf-stepper{padding:14px}.esg-cf-stepper-list{grid-template-columns:1fr;gap:8px}}

.esg-cf-guide-banner{display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;background:#FDF6E9;border:1px solid #EFE4CE;border-left:4px solid #7C3AED;border-radius:14px;padding:14px 18px;margin-bottom:22px}
.esg-cf-trust-strip{margin-top:28px;border-radius:16px;border:1px solid #E9E3F5;background:#FAF8FF;padding:20px}
.esg-cf-trust-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.esg-cf-trust-item{display:flex;align-items:flex-start;gap:10px;background:#FFFFFF;border:1px solid #E9E3F5;border-radius:12px;padding:14px}
@media (max-width:960px){.esg-cf-trust-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:540px){.esg-cf-trust-grid{grid-template-columns:1fr}}

.esg-vat-box{margin-top:20px;border-radius:14px;border:1px solid #D4C5F0;background:#FAF8FF;padding:18px 20px}
.esg-vat-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:12px}
.esg-vat-grid[hidden]{display:none}
.esg-vat-grid .esg-vat-full{grid-column:1 / -1}
.esg-vat-box label{display:block;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;color:#14241E;margin-bottom:5px}
.esg-vat-box input[type="text"],.esg-vat-box input[type="email"]{width:100%;min-height:42px;border-radius:10px;border:1px solid #D4C5F0;background:#FFFFFF;padding:8px 12px;font-size:14px;color:#14241E}
.esg-vat-box input:focus{outline:none;border-color:#7C3AED;box-shadow:0 0 0 3px rgba(124,58,237,.15)}
@media (max-width:640px){.esg-vat-grid{grid-template-columns:1fr}}

.esg-copy-btn{display:inline-flex!important;align-items:center;gap:5px;min-height:30px;padding:4px 11px!important;border-radius:9999px;border:1px solid #D4C5F0!important;background:#FFFFFF!important;color:#6D28D9!important;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;font-weight:600;cursor:pointer;line-height:1.2;transition:background-color 160ms ease,border-color 160ms ease,color 160ms ease}
.esg-copy-btn:hover{background:#F3E8FF!important;border-color:#7C3AED!important}
.esg-copy-btn.is-copied{background:#ECFDF5!important;border-color:#059669!important;color:#047857!important}
.esg-qr-steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:14px}
.esg-qr-step-card{border-radius:12px;border:1px solid #E9E3F5;background:#FFFFFF;padding:10px 12px;font-size:12.5px;line-height:1.45;color:#252D28}
.esg-qr-step-num{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:9999px;background:#7C3AED;color:#FFFFFF;font-size:11px;font-weight:700;margin-right:6px}
@media (max-width:720px){.esg-qr-steps{grid-template-columns:1fr}}

/* WooCommerce Cart & Checkout Polish scoped inside .esg-wc-flow-shell */
.esg-wc-flow-shell .woocommerce-cart-form,.esg-wc-flow-shell .cart_totals,.esg-wc-flow-shell .woocommerce-billing-fields,.esg-wc-flow-shell #order_review,.esg-wc-flow-shell .woocommerce-order-details,.esg-wc-flow-shell ul.woocommerce-order-overview{background:#FFFFFF;border:1px solid #E9E3F5;border-radius:16px;padding:22px;box-shadow:0 10px 28px -16px rgba(20,36,30,.12)}
.esg-wc-flow-shell .woocommerce-checkout{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:24px;align-items:start}
.esg-wc-flow-shell .woocommerce-checkout>.woocommerce-NoticeGroup-checkout{grid-column:1 / -1}
.esg-wc-flow-shell .woocommerce-checkout #customer_details{display:block;width:100%}
.esg-wc-flow-shell .woocommerce-checkout #customer_details .col-1,.esg-wc-flow-shell .woocommerce-checkout #customer_details .col-2{width:100%;float:none}
.esg-wc-flow-shell .woocommerce-checkout #order_review_heading{display:none}
.esg-wc-flow-shell .woocommerce-checkout .col2-set::after{display:none}
@media (max-width:960px){.esg-wc-flow-shell .woocommerce-checkout{grid-template-columns:1fr}}
.esg-wc-flow-shell .woocommerce form .form-row input.input-text,.esg-wc-flow-shell .woocommerce form .form-row textarea,.esg-wc-flow-shell .woocommerce form .form-row select{border-radius:10px;border:1px solid #D4C5F0;min-height:42px;padding:8px 12px;background:#FAF8FF}
.esg-wc-flow-shell .woocommerce form .form-row input.input-text:focus,.esg-wc-flow-shell .woocommerce form .form-row textarea:focus{background:#FFFFFF;border-color:#7C3AED;box-shadow:0 0 0 3px rgba(124,58,237,.15);outline:none}
.esg-wc-flow-shell .checkout-button,.esg-wc-flow-shell #place_order{display:inline-flex!important;align-items:center;justify-content:center;width:100%;min-height:48px;border-radius:9999px!important;border:0!important;background:linear-gradient(90deg,#7C3AED 0%,#9333EA 100%)!important;color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif!important;font-size:15px!important;font-weight:700!important;padding:12px 24px!important;box-shadow:0 10px 24px -8px rgba(124,58,237,.45);cursor:pointer}
.esg-wc-flow-shell .checkout-button:hover,.esg-wc-flow-shell #place_order:hover{filter:brightness(1.06)}
.esg-wc-flow-shell ul.wc_payment_methods{list-style:none;margin:0 0 16px;padding:0;display:flex;flex-direction:column;gap:10px}
.esg-wc-flow-shell ul.wc_payment_methods>li{border:1px solid #E9E3F5;border-radius:12px;padding:12px 14px;background:#FAF8FF}
.esg-wc-flow-shell ul.wc_payment_methods>li .payment_box{background:#FFFFFF;border-radius:10px;padding:12px;margin-top:8px;border:1px solid #E9E3F5}
.esg-wc-flow-shell .woocommerce-info,.esg-wc-flow-shell .woocommerce-message{border-top:0;border-left:4px solid #7C3AED;border-radius:12px;background:#FAF8FF;color:#14241E}
.esg-wc-flow-shell .woocommerce-error{border-top:0;border-left:4px solid #DC2626;border-radius:12px;background:#FEF2F2;color:#991B1B}
CSS;

		wp_register_style( 'esg-checkout-flow-css', false, [], '1.0.0' );
		wp_enqueue_style( 'esg-checkout-flow-css' );
		wp_add_inline_style( 'esg-checkout-flow-css', $css );

		$js = <<<'JS'
(function () {
  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    ta.style.top = '0';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }

  function showCopied(btn, val) {
    var labelEl = btn.querySelector('[data-esg-copy-label]');
    if (!labelEl) labelEl = btn;
    var orig = btn.getAttribute('data-esg-orig-label') || labelEl.textContent;
    if (!btn.getAttribute('data-esg-orig-label')) {
      btn.setAttribute('data-esg-orig-label', orig);
    }
    btn.classList.add('is-copied');
    labelEl.textContent = 'Đã sao chép ✓';

    var wrap = btn.closest('.stitch-wp-wrap') || document;
    var live = wrap.querySelector('[data-esg-copy-status]');
    if (live) {
      live.textContent = 'Đã sao chép: ' + val;
    }

    if (btn._esgCopyTimer) {
      clearTimeout(btn._esgCopyTimer);
    }
    btn._esgCopyTimer = setTimeout(function () {
      btn.classList.remove('is-copied');
      labelEl.textContent = orig;
    }, 2200);
  }

  document.addEventListener('click', function (e) {
    var btn = e.target && e.target.closest ? e.target.closest('[data-esg-copy]') : null;
    if (!btn) return;
    e.preventDefault();
    var val = btn.getAttribute('data-esg-copy') || '';
    if (!val) return;
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(val).then(function () {
        showCopied(btn, val);
      }).catch(function () {
        if (fallbackCopy(val)) showCopied(btn, val);
      });
    } else {
      if (fallbackCopy(val)) showCopied(btn, val);
    }
  });

  // Toggle VAT invoice fields grid with checkbox and auto-check on typing
  function syncVatGrid() {
    var vatChk = document.getElementById('esg_need_vat');
    var vatGrid = document.getElementById('esg-vat-fields-grid');
    if (vatChk && vatGrid) {
      vatGrid.hidden = !vatChk.checked;
    }
  }
  syncVatGrid();
  document.addEventListener('change', function (e) {
    if (e.target && e.target.id === 'esg_need_vat') {
      syncVatGrid();
    }
  });
  document.addEventListener('input', function (e) {
    var target = e.target;
    if (!target || !target.name) return;
    if (target.name === '_billing_vat_company' || target.name === '_billing_vat_tax_id' || target.name === '_billing_vat_email') {
      var vatChk = document.getElementById('esg_need_vat');
      if (vatChk && target.value.trim() !== '') {
        vatChk.checked = true;
        syncVatGrid();
      }
    }
  });
})();
JS;

		wp_register_script( 'esg-checkout-flow-js', false, [], '1.0.0', true );
		wp_enqueue_script( 'esg-checkout-flow-js' );
		wp_add_inline_script( 'esg-checkout-flow-js', $js );
	}

	public static function wrap_wc_shortcodes( string $output, string $tag, $attr, array $m ): string {
		if ( is_admin() || ! in_array( $tag, [ 'woocommerce_cart', 'woocommerce_checkout' ], true ) ) {
			return $output;
		}
		return '<div class="stitch-wp-wrap esg-wc-flow-shell"><div class="px-container-pad py-6 md:py-10">' . $output . '</div></div>';
	}

	/**
	 * Render 4-Step Guided Purchase Stepper.
	 *
	 * @param string $stage 'catalog'|'cart'|'checkout'|'thankyou'|'account'
	 */
	public static function render_stepper_html( string $stage, string $subcontext = '' ): string {
		$stage_num = match ( $stage ) {
			'cart'     => 2,
			'checkout' => 3,
			'thankyou', 'account' => 4,
			default    => 1,
		};

		$pricing_url  = esg_content_url( 'bang-gia', 'page', esg_content_url( 'san-pham' ) );
		$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/gio-hang/' );
		$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/thanh-toan/' );
		$account_url  = function_exists( 'wc_get_page_permalink' ) ? ( wc_get_page_permalink( 'myaccount' ) . '?tab=downloads' ) : home_url( '/tai-khoan/?tab=downloads' );

		$steps = [
			1 => [
				'title' => '1. Chọn Gói ESG',
				'sub'   => 'Gói Doanh nghiệp, Cá nhân & Toolkit',
				'url'   => $pricing_url,
			],
			2 => [
				'title' => '2. Giỏ Hàng Online',
				'sub'   => 'Kiểm tra gói số & mã ưu đãi',
				'url'   => $cart_url,
			],
			3 => [
				'title' => '3. Đặt Đơn Online & Thanh Toán',
				'sub'   => 'Thông tin học viên, VAT & Cổng Online',
				'url'   => ( $stage_num >= 3 ) ? $checkout_url : '',
			],
			4 => [
				'title' => '4. Kích Hoạt & Tải Tài Liệu',
				'sub'   => ( 'downloads' === $subcontext ) ? 'Kho Tài Liệu PDF đã sẵn sàng' : 'Đơn Online — Giao tài liệu số & Kích hoạt trực tuyến',
				'url'   => ( 4 === $stage_num ) ? $account_url : '',
			],
		];

		ob_start();
		?>
		<nav aria-label="Tiến trình đặt mua ESG" class="esg-cf-stepper">
			<ol class="esg-cf-stepper-list">
				<?php foreach ( $steps as $num => $st ) : ?>
					<?php
					$is_done   = $num < $stage_num;
					$is_active = $num === $stage_num;
					$li_cls    = 'esg-cf-step' . ( $is_done ? ' is-done' : '' ) . ( $is_active ? ' is-active' : '' );
					$badge_txt = $is_done ? '✓' : (string) $num;
					$linkable  = ( $is_done && '' !== $st['url'] );
					?>
					<li class="<?php echo esc_attr( $li_cls ); ?>" <?php echo $is_active ? 'aria-current="step"' : ''; ?>>
						<?php if ( $linkable ) : ?>
							<a href="<?php echo esc_url( $st['url'] ); ?>" class="esg-cf-step-link">
								<span class="esg-cf-step-badge" aria-hidden="true"><?php echo esc_html( $badge_txt ); ?></span>
								<span>
									<span class="esg-cf-step-title"><?php echo esc_html( $st['title'] ); ?></span>
									<span class="esg-cf-step-sub"><?php echo esc_html( $st['sub'] ); ?></span>
								</span>
							</a>
						<?php else : ?>
							<span class="esg-cf-step-badge" aria-hidden="true"><?php echo esc_html( $badge_txt ); ?></span>
							<span>
								<span class="esg-cf-step-title"><?php echo esc_html( $st['title'] ); ?></span>
								<span class="esg-cf-step-sub"><?php echo esc_html( $st['sub'] ); ?></span>
							</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	public static function render_cart_header(): void {
		if ( ! self::$stepper_rendered ) {
			self::$stepper_rendered = true;
			echo self::render_stepper_html( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$pricing_url = esg_content_url( 'bang-gia' );
		?>
		<div class="esg-cf-guide-banner">
			<div>
				<strong class="font-title text-title-md text-pine-charcoal block">Bước 2/4 — Đơn hàng Online: Giao tài liệu số &amp; Kích hoạt trực tuyến</strong>
				<p class="font-body text-body-sm text-slate-green mt-0.5">Kiểm tra các gói giải pháp số trong giỏ hàng, nhập mã ưu đãi (VD: <strong>ESG10</strong>, <strong>ESG50K</strong>) và chuyển sang thanh toán Online qua VietQR 24/7 hoặc Ví điện tử / Thẻ (không giao hàng vật lý).</p>
			</div>
			<a href="<?php echo esc_url( $pricing_url ); ?>" class="esg-btn-outline-sm shrink-0">Xem thêm Gói ESG</a>
		</div>
		<?php
	}

	public static function render_empty_cart_header(): void {
		if ( ! self::$stepper_rendered ) {
			self::$stepper_rendered = true;
			echo self::render_stepper_html( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$pricing_url = esg_content_url( 'bang-gia' );
		$toolkit_url = esg_content_url( 'esg-quick-start-toolkit-bo-checklist-bieu-mau-pdf', 'product' );
		?>
		<div class="esg-cf-guide-banner mb-6">
			<div>
				<strong class="font-title text-title-md text-pine-charcoal block">Giỏ hàng của bạn đang trống — Bắt đầu từ Bước 1: Chọn Gói ESG</strong>
				<p class="font-body text-body-sm text-slate-green mt-0.5">Hãy chọn Gói giải pháp cho Doanh nghiệp / Cá nhân hoặc Bộ ESG Quick-Start Toolkit PDF (490.000₫) để bắt đầu lộ trình thực hành.</p>
			</div>
			<div class="flex flex-wrap gap-2">
				<a href="<?php echo esc_url( $pricing_url ); ?>" class="esg-btn-primary-sm">Chọn Gói ESG</a>
				<a href="<?php echo esc_url( $toolkit_url ); ?>" class="esg-btn-outline-sm">Xem Toolkit PDF</a>
			</div>
		</div>
		<?php
	}

	public static function render_cart_toolkit_upsell(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		$toolkit_post = get_page_by_path( 'esg-quick-start-toolkit-bo-checklist-bieu-mau-pdf', OBJECT, 'product' );
		$toolkit      = $toolkit_post instanceof WP_Post ? wc_get_product( $toolkit_post->ID ) : false;
		if ( ! $toolkit || 'publish' !== $toolkit->get_status() ) {
			return;
		}
		$toolkit_id = $toolkit->get_id();
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( $toolkit_id === (int) ( $item['product_id'] ?? 0 ) ) {
				return;
			}
		}
		$add_url = add_query_arg( 'add-to-cart', $toolkit_id, wc_get_cart_url() );
		?>
		<div class="mt-5 mb-4 rounded-xl border border-border-strong bg-lavender-tint/40 p-4 flex flex-wrap items-center justify-between gap-4">
			<div class="flex items-center gap-3">
				<span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-violet-cta text-white">
					<?php echo self::ui_svg( 'menu_book', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
				<div>
					<strong class="block font-title text-title-md text-pine-charcoal">Gợi ý kèm theo: <?php echo esc_html( $toolkit->get_name() ); ?></strong>
					<span class="block font-body text-body-sm text-slate-green">Tải ngay Sổ tay PDF + Bộ 40 tiêu chí tự đánh giá &amp; Bảng tính theo dõi phát thải CSV/Excel chỉ <strong>490.000 ₫</strong>.</span>
				</div>
			</div>
			<a href="<?php echo esc_url( $add_url ); ?>" class="esg-btn-primary-sm shrink-0">+ Thêm Toolkit vào giỏ</a>
		</div>
		<?php
	}

	public static function render_checkout_header(): void {
		if ( ! self::$stepper_rendered ) {
			self::$stepper_rendered = true;
			echo self::render_stepper_html( 'checkout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		?>
		<div class="esg-cf-guide-banner">
			<div>
				<strong class="font-title text-title-md text-pine-charcoal block">Bước 3/4 — Đơn hàng Online: Giao tài liệu số &amp; Kích hoạt trực tuyến</strong>
				<p class="font-body text-body-sm text-slate-green mt-0.5">Không cần nhập địa chỉ giao hàng vật lý. Quyền tải Sổ tay PDF &amp; lộ trình học trực tuyến được mở khóa sau khi thanh toán Online được đối soát và xác nhận.</p>
			</div>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="esg-btn-outline-sm shrink-0">&larr; Quay lại Giỏ hàng</a>
		</div>
		<?php
	}

	public static function render_checkout_mini_trust(): void {
		?>
		<div class="mt-4 rounded-xl border border-emerald-bright bg-eco-pill p-3.5 text-on-eco-pill font-body text-body-sm">
			<strong class="block font-semibold">Đơn hàng Online — Kích hoạt sau khi đối soát thanh toán</strong>
			<span>Tài liệu PDF &amp; lộ trình học được mở khóa tại trang xác nhận đơn và trong <strong>Tài khoản &rarr; Kho Tài Liệu PDF</strong> sau khi giao dịch thanh toán Online được xác nhận.</span>
		</div>
		<?php
	}

	public static function render_thankyou_header( $order_id = 0 ): void {
		if ( ! self::$stepper_rendered ) {
			self::$stepper_rendered = true;
			echo '<div class="stitch-wp-wrap">' . self::render_stepper_html( 'thankyou' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		$order = $order_id ? wc_get_order( $order_id ) : null;
		if ( $order instanceof WC_Order ) {
			$is_paid = in_array( $order->get_status(), [ 'processing', 'completed' ], true );
			?>
			<div class="stitch-wp-wrap">
				<div class="esg-cf-guide-banner">
					<div>
						<strong class="font-title text-title-md text-pine-charcoal block">
							<?php echo $is_paid ? 'Bước 4/4 — Đơn hàng Online đã xác nhận &amp; Tài liệu số đã sẵn sàng!' : 'Bước 4/4 — Đơn hàng Online: Hoàn tất thanh toán để kích hoạt Tài liệu số'; ?>
						</strong>
						<p class="font-body text-body-sm text-slate-green mt-0.5">
							<?php
							echo $is_paid
								? 'Đơn hàng Online — Giao tài liệu số &amp; Kích hoạt trực tuyến. Tải ngay Sổ tay PDF và biểu mẫu đi kèm bên dưới.'
								: ( class_exists( 'ESG_VietQR' ) && ESG_VietQR::is_test_mode_enabled()
									? 'Làm theo hướng dẫn chuyển khoản VietQR hoặc nhấn nút xác nhận chế độ Test để mở khóa ngay tài liệu số của bạn.'
									: 'Làm theo hướng dẫn chuyển khoản VietQR bên dưới. Sau khi hệ thống đối soát thanh toán, tài liệu số sẽ được mở khóa trong Tài khoản &rarr; Kho Tài Liệu PDF.' );
							?>
						</p>
					</div>
				</div>
			</div>
			<?php
		}
	}

	/**
	 * Render 1-click direct PDF/CSV download buttons right on Thank You page for both guest & logged-in buyers.
	 */
	public static function render_thankyou_downloads( $order_id = 0 ): void {
		$order = $order_id ? wc_get_order( $order_id ) : null;
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		if ( ! in_array( $order->get_status(), [ 'processing', 'completed' ], true ) ) {
			return;
		}

		self::unlock_order_deliverables( $order );
		$downloads    = $order->get_downloadable_items();
		$account_base = function_exists( 'wc_get_page_permalink' ) ? ( wc_get_page_permalink( 'myaccount' ) ?: home_url( '/tai-khoan/' ) ) : home_url( '/tai-khoan/' );
		$account_dl   = add_query_arg( 'tab', 'downloads', $account_base );
		$billing_mail = $order->get_billing_email();
		?>
		<section id="esg-thankyou-downloads" class="stitch-wp-wrap my-6 rounded-xl border border-border-strong bg-surface-card p-6 md:p-8 shadow-sm" aria-label="Tài liệu số đã mở khóa">
			<div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-border-subtle">
				<div class="flex items-center gap-3">
					<span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-lavender-tint text-violet-cta">
						<?php echo self::ui_svg( 'folder_zip', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
					<div>
						<span class="font-label text-label-sm uppercase tracking-wider text-violet-cta">GIAO TÀI LIỆU SỐ TRỰC TUYẾN</span>
						<h3 class="font-headline text-title-lg text-pine-charcoal">Tài Liệu PDF &amp; Biểu Mẫu Của Đơn #<?php echo esc_html( $order->get_order_number() ); ?></h3>
					</div>
				</div>
				<?php if ( is_user_logged_in() ) : ?>
					<a href="<?php echo esc_url( $account_dl ); ?>" class="esg-btn-outline-sm">Mở Kho Tài Liệu (Tài khoản)</a>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $downloads ) ) : ?>
				<div class="mt-4 flex flex-col gap-3">
					<?php foreach ( $downloads as $dl ) : ?>
						<?php
						$fname = (string) ( $dl['file']['file'] ?? $dl['download_name'] ?? '' );
						$ext   = strtoupper( pathinfo( parse_url( $fname, PHP_URL_PATH ) ?: $fname, PATHINFO_EXTENSION ) ?: 'PDF' );
						?>
						<div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-border-subtle bg-mint-canvas p-4">
							<div class="min-w-0">
								<div class="flex flex-wrap items-center gap-2">
									<span class="rounded bg-violet-cta px-2 py-0.5 font-label text-label-sm text-on-violet-cta"><?php echo esc_html( $ext ); ?></span>
									<strong class="font-title text-title-md text-pine-charcoal"><?php echo esc_html( $dl['download_name'] ?? $dl['product_name'] ); ?></strong>
								</div>
								<p class="mt-1 font-body text-body-sm text-slate-green">
									Gói sản phẩm: <?php echo esc_html( $dl['product_name'] ?? 'ESG Community' ); ?>
								</p>
							</div>
							<a href="<?php echo esc_url( $dl['download_url'] ); ?>" class="esg-btn-primary-sm shrink-0">
								<?php echo self::ui_svg( 'download', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>Tải xuống PDF</span>
							</a>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="mt-4 rounded-xl border border-border-subtle bg-mint-canvas p-4 font-body text-body-sm text-pine-charcoal">
					Đơn Online của bạn đã được kích hoạt trực tuyến. Hướng dẫn tham gia lộ trình học đã được ghi nhận cho email <strong><?php echo esc_html( $billing_mail ?: 'đăng ký' ); ?></strong>.
				</p>
			<?php endif; ?>

			<p class="mt-4 font-body text-body-sm text-slate-green">
				Liên kết tải tài liệu cũng được gửi tới email <strong><?php echo esc_html( $billing_mail ?: 'của bạn' ); ?></strong><?php echo is_user_logged_in() ? ' và lưu trữ vĩnh viễn trong Tài khoản thành viên.' : ' — bạn có thể tải trực tiếp ngay tại trang này hoặc lưu lại đường dẫn đơn hàng.'; ?>
			</p>
		</section>
		<?php
	}

	public static function render_thankyou_vat_and_trust( $order_id = 0 ): void {
		$order = $order_id ? wc_get_order( $order_id ) : null;
		if ( $order instanceof WC_Order ) {
			$vat_co  = (string) $order->get_meta( '_billing_vat_company' );
			$vat_tax = (string) $order->get_meta( '_billing_vat_tax_id' );
			$vat_em  = (string) $order->get_meta( '_billing_vat_email' );
			if ( '' !== $vat_co || '' !== $vat_tax || '' !== $vat_em ) {
				?>
				<div class="stitch-wp-wrap my-6 rounded-xl border border-border-strong bg-lavender-tint/40 p-5">
					<h3 class="font-headline text-title-lg text-pine-charcoal">Thông tin xuất Hóa đơn Điện tử VAT đã ghi nhận</h3>
					<div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3 font-body text-body-sm text-pine-charcoal">
						<div><span class="text-slate-green">Đơn vị:</span> <strong><?php echo esc_html( $vat_co ?: '—' ); ?></strong></div>
						<div><span class="text-slate-green">Mã số thuế (MST):</span> <strong class="tabular-nums"><?php echo esc_html( $vat_tax ?: '—' ); ?></strong></div>
						<div><span class="text-slate-green">Email nhận VAT:</span> <strong><?php echo esc_html( $vat_em ?: $order->get_billing_email() ); ?></strong></div>
					</div>
				</div>
				<?php
			}
		}
		self::render_trust_strip();
	}

	public static function render_account_fallback_stepper(): void {
		if ( ! self::$stepper_rendered ) {
			self::$stepper_rendered = true;
			echo '<div class="stitch-wp-wrap">' . self::render_stepper_html( 'account' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	public static function render_trust_strip(): void {
		$refund_url  = esg_content_url( 'chinh-sach-cham-dut-dich-vu-va-hoan-tien' );
		$email       = class_exists( 'ESG_Channels' ) ? ESG_Channels::get( 'email' ) : 'hello@esgcommunity.vn';
		?>
		<section aria-label="Cam kết dịch vụ ESG Community" class="stitch-wp-wrap esg-cf-trust-strip">
			<div class="esg-cf-trust-grid">
				<div class="esg-cf-trust-item">
					<?php echo self::ui_svg( 'bolt', 22, 'text-violet-cta shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div>
						<strong class="block font-title text-title-md text-pine-charcoal">Mở khóa sau đối soát</strong>
						<p class="mt-0.5 font-body text-body-sm text-slate-green">Tài liệu PDF &amp; biểu mẫu được mở khóa ngay khi giao dịch thanh toán Online được xác nhận.</p>
					</div>
				</div>
				<div class="esg-cf-trust-item">
					<?php echo self::ui_svg( 'receipt_long', 22, 'text-violet-cta shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div>
						<strong class="block font-title text-title-md text-pine-charcoal">Hóa đơn VAT đầy đủ</strong>
						<p class="mt-0.5 font-body text-body-sm text-slate-green">Hỗ trợ xuất hóa đơn điện tử VAT &amp; hồ sơ thanh toán cho SMEs / Tập đoàn.</p>
					</div>
				</div>
				<div class="esg-cf-trust-item">
					<?php echo self::ui_svg( 'verified_user', 22, 'text-violet-cta shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div>
						<strong class="block font-title text-title-md text-pine-charcoal">Chính sách hoàn tiền</strong>
						<p class="mt-0.5 font-body text-body-sm text-slate-green">
							Minh bạch theo <a href="<?php echo esc_url( $refund_url ); ?>" class="text-violet-cta underline">Chính sách hoàn tiền</a>.
						</p>
					</div>
				</div>
				<div class="esg-cf-trust-item">
					<?php echo self::ui_svg( 'support_agent', 22, 'text-violet-cta shrink-0' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div>
						<strong class="block font-title text-title-md text-pine-charcoal">Hỗ trợ trực tiếp</strong>
						<p class="mt-0.5 font-body text-body-sm text-slate-green">
							Email: <a href="mailto:<?php echo esc_attr( $email ); ?>" class="text-violet-cta underline"><?php echo esc_html( $email ); ?></a>
						</p>
					</div>
				</div>
			</div>
		</section>
		<?php
	}

	public static function default_country_vn(): string {
		return 'VN';
	}

	/** Keep address_1/city optional at WooCommerce default & locale layers for digital-only carts. */
	public static function optional_address_for_digital( array $fields ): array {
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->needs_shipping() ) {
			foreach ( [ 'address_1', 'city' ] as $k ) {
				if ( isset( $fields[ $k ] ) && is_array( $fields[ $k ] ) ) {
					$fields[ $k ]['required'] = false;
				}
			}
		}
		return $fields;
	}

	public static function optional_locale_address_for_digital( array $locales ): array {
		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->needs_shipping() ) {
			foreach ( $locales as $cc => $cfg ) {
				if ( ! is_array( $cfg ) ) {
					continue;
				}
				foreach ( [ 'address_1', 'city' ] as $k ) {
					if ( isset( $locales[ $cc ][ $k ] ) && is_array( $locales[ $cc ][ $k ] ) ) {
						$locales[ $cc ][ $k ]['required'] = false;
					}
				}
			}
			foreach ( [ 'VN', 'default' ] as $cc ) {
				$locales[ $cc ]['address_1']['required'] = false;
				$locales[ $cc ]['city']['required']      = false;
			}
		}
		return $locales;
	}

	public static function polish_checkout_fields( array $fields ): array {
		if ( ! isset( $fields['billing'] ) || ! is_array( $fields['billing'] ) ) {
			return $fields;
		}
		$needs_shipping = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->needs_shipping() : false;

		if ( isset( $fields['billing']['billing_last_name'] ) ) {
			$fields['billing']['billing_last_name']['label']       = 'Họ và tên đệm';
			$fields['billing']['billing_last_name']['placeholder'] = 'VD: Nguyễn Văn';
			$fields['billing']['billing_last_name']['priority']    = 10;
			$fields['billing']['billing_last_name']['class']       = [ 'form-row-first' ];
		}
		if ( isset( $fields['billing']['billing_first_name'] ) ) {
			$fields['billing']['billing_first_name']['label']       = 'Tên';
			$fields['billing']['billing_first_name']['placeholder'] = 'VD: Minh Anh';
			$fields['billing']['billing_first_name']['priority']    = 20;
			$fields['billing']['billing_first_name']['class']       = [ 'form-row-last' ];
		}
		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['label']       = 'Email nhận tài liệu &amp; kích hoạt khóa học';
			$fields['billing']['billing_email']['placeholder'] = 'ban@congty.vn';
			$fields['billing']['billing_email']['priority']    = 30;
			$fields['billing']['billing_email']['class']       = [ 'form-row-first' ];
		}
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['label']       = 'Số điện thoại liên hệ (Zalo/Call)';
			$fields['billing']['billing_phone']['placeholder'] = '0912 345 678';
			$fields['billing']['billing_phone']['priority']    = 40;
			$fields['billing']['billing_phone']['class']       = [ 'form-row-last' ];
		}
		if ( isset( $fields['billing']['billing_company'] ) ) {
			$fields['billing']['billing_company']['label']       = 'Doanh nghiệp / Tổ chức (không bắt buộc)';
			$fields['billing']['billing_company']['placeholder'] = 'VD: Công ty TNHH Xanh Việt Nam';
			$fields['billing']['billing_company']['priority']    = 50;
			$fields['billing']['billing_company']['class']       = [ 'form-row-wide' ];
		}
		if ( isset( $fields['billing']['billing_address_1'] ) ) {
			$fields['billing']['billing_address_1']['label']       = 'Địa chỉ liên hệ / nhận chứng từ';
			$fields['billing']['billing_address_1']['placeholder'] = 'Số nhà, Đường, Phường/Xã (không bắt buộc với gói số)';
			$fields['billing']['billing_address_1']['priority']    = 60;
			$fields['billing']['billing_address_1']['class']       = [ 'form-row-first' ];
			if ( ! $needs_shipping ) {
				$fields['billing']['billing_address_1']['required'] = false;
			}
		}
		if ( isset( $fields['billing']['billing_city'] ) ) {
			$fields['billing']['billing_city']['label']       = 'Tỉnh / Thành phố';
			$fields['billing']['billing_city']['placeholder'] = 'TP. Hồ Chí Minh / Hà Nội';
			$fields['billing']['billing_city']['priority']    = 70;
			$fields['billing']['billing_city']['class']       = [ 'form-row-last' ];
			if ( ! $needs_shipping ) {
				$fields['billing']['billing_city']['required'] = false;
			}
		}
		if ( isset( $fields['billing']['billing_country'] ) ) {
			$fields['billing']['billing_country']['label']    = 'Quốc gia';
			$fields['billing']['billing_country']['priority'] = 80;
		}

		if ( ! $needs_shipping ) {
			unset(
				$fields['billing']['billing_address_2'],
				$fields['billing']['billing_postcode'],
				$fields['billing']['billing_state']
			);
		}

		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = 'Ghi chú đơn hàng / Lĩnh vực quan tâm (tùy chọn)';
			$fields['order']['order_comments']['placeholder'] = 'VD: Cần kích hoạt cho nhóm 2 nhân sự, ưu tiên tư vấn ngành Sản xuất / F&B...';
		}

		return $fields;
	}

	public static function prefill_checkout_value( $value, string $input ) {
		if ( ( null !== $value && '' !== $value ) || ! is_user_logged_in() ) {
			return $value;
		}
		$uid  = get_current_user_id();
		$user = get_user_by( 'id', $uid );
		if ( ! $user ) {
			return $value;
		}
		return match ( $input ) {
			'billing_first_name' => (string) get_user_meta( $uid, 'billing_first_name', true ) ?: $user->first_name,
			'billing_last_name'  => (string) get_user_meta( $uid, 'billing_last_name', true ) ?: $user->last_name,
			'billing_email'      => (string) get_user_meta( $uid, 'billing_email', true ) ?: $user->user_email,
			'billing_phone'      => (string) get_user_meta( $uid, 'billing_phone', true ),
			'billing_company'    => (string) get_user_meta( $uid, 'billing_company', true ),
			'billing_address_1'  => (string) get_user_meta( $uid, 'billing_address_1', true ),
			'billing_city'       => (string) get_user_meta( $uid, 'billing_city', true ),
			'billing_country'    => 'VN',
			default              => $value,
		};
	}

	public static function filter_order_button_text(): string {
		return 'Đặt Đơn Online & Thanh Toán';
	}

	/**
	 * Render Optional VAT Invoice Fields inside Checkout Billing Form.
	 */
	public static function render_vat_invoice_fields( $checkout ): void {
		$uid       = is_user_logged_in() ? get_current_user_id() : 0;
		$vat_co    = $uid ? ( (string) get_user_meta( $uid, '_billing_vat_company', true ) ?: (string) get_user_meta( $uid, 'esg_vat_company', true ) ) : '';
		$vat_tax   = $uid ? ( (string) get_user_meta( $uid, '_billing_vat_tax_id', true ) ?: (string) get_user_meta( $uid, 'esg_vat_tax_id', true ) ) : '';
		$vat_email = $uid ? ( (string) get_user_meta( $uid, '_billing_vat_email', true ) ?: (string) get_user_meta( $uid, 'esg_vat_email', true ) ) : '';
		$has_vat   = ( '' !== $vat_co || '' !== $vat_tax || '' !== $vat_email );
		?>
		<div class="esg-vat-box" id="esg-vat-invoice-section">
			<div class="flex flex-wrap items-center justify-between gap-2">
				<label for="esg_need_vat" class="inline-flex items-center gap-2 cursor-pointer m-0">
					<input type="checkbox" id="esg_need_vat" name="esg_need_vat" value="1" <?php checked( $has_vat ); ?> class="h-4 w-4">
					<span class="font-title text-title-md text-pine-charcoal">Xuất Hóa đơn Điện tử VAT (Tùy chọn)</span>
				</label>
				<span class="rounded-full bg-lavender-tint px-3 py-0.5 font-label text-label-sm text-on-lavender-tint">Dành cho Doanh nghiệp</span>
			</div>
			<p class="mt-1 font-body text-body-sm text-slate-green">Điền nếu bạn cần xuất hóa đơn tài chính. Thông tin sẽ tự động lưu lại cho tài khoản của bạn.</p>

			<div class="esg-vat-grid" id="esg-vat-fields-grid"<?php echo $has_vat ? '' : ' hidden'; ?>>
				<div class="esg-vat-full">
					<label for="esg_billing_vat_company">Tên công ty / Đơn vị xuất hóa đơn</label>
					<input type="text" id="esg_billing_vat_company" name="_billing_vat_company" value="<?php echo esc_attr( $vat_co ); ?>" placeholder="VD: Công ty TNHH Thực hành Xanh Việt Nam" maxlength="200">
				</div>
				<div>
					<label for="esg_billing_vat_tax_id">Mã số thuế (MST)</label>
					<input type="text" id="esg_billing_vat_tax_id" name="_billing_vat_tax_id" value="<?php echo esc_attr( $vat_tax ); ?>" placeholder="VD: 0312345678" maxlength="20">
				</div>
				<div>
					<label for="esg_billing_vat_email">Email nhận hóa đơn VAT</label>
					<input type="email" id="esg_billing_vat_email" name="_billing_vat_email" value="<?php echo esc_attr( $vat_email ); ?>" placeholder="VD: ketoan@congty.vn" maxlength="160">
				</div>
			</div>
		</div>
		<?php
	}

	private static function read_posted_vat(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checkout process verifies woocommerce-process-checkout-nonce before firing hooks
		$co  = sanitize_text_field( wp_unslash( $_POST['_billing_vat_company'] ?? ( $_POST['billing_vat_company'] ?? '' ) ) );
		$tax = sanitize_text_field( wp_unslash( $_POST['_billing_vat_tax_id'] ?? ( $_POST['billing_vat_tax_id'] ?? '' ) ) );
		$em  = sanitize_email( wp_unslash( $_POST['_billing_vat_email'] ?? ( $_POST['billing_vat_email'] ?? '' ) ) );
		$chk = ! empty( $_POST['esg_need_vat'] );
		// phpcs:enable
		return [
			'checked' => $chk,
			'company' => trim( $co ),
			'tax_id'  => preg_replace( '/\s+/', '', trim( $tax ) ),
			'email'   => trim( $em ),
		];
	}

	public static function validate_checkout_fields(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$phone = isset( $_POST['billing_phone'] ) ? preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['billing_phone'] ) ) : '';
		// phpcs:enable
		if ( '' !== $phone && ( strlen( $phone ) < 8 || strlen( $phone ) > 12 ) ) {
			wc_add_notice( 'Số điện thoại liên hệ chưa hợp lệ (vui lòng nhập 8–12 chữ số, VD: 0912345678).', 'error' );
		}

		$vat = self::read_posted_vat();
		$any_vat = ( '' !== $vat['company'] || '' !== $vat['tax_id'] || '' !== $vat['email'] );

		if ( $vat['checked'] && ! $any_vat ) {
			wc_add_notice( 'Bạn đã chọn xuất Hóa đơn VAT — vui lòng nhập Tên công ty và Mã số thuế (hoặc bỏ chọn nếu chưa cần).', 'error' );
			return;
		}

		if ( $any_vat ) {
			if ( '' !== $vat['tax_id'] && ! preg_match( '/^[0-9]{10}(?:-[0-9]{3})?$/', $vat['tax_id'] ) ) {
				wc_add_notice( 'Mã số thuế (MST) cần gồm 10 chữ số hoặc dạng 10-3 chữ số (VD: 0312345678).', 'error' );
			}
			if ( '' !== $vat['tax_id'] && '' === $vat['company'] ) {
				wc_add_notice( 'Vui lòng nhập Tên công ty / Đơn vị để xuất hóa đơn VAT.', 'error' );
			}
			if ( '' !== $vat['email'] && ! is_email( $vat['email'] ) ) {
				wc_add_notice( 'Email nhận hóa đơn VAT không đúng định dạng.', 'error' );
			}
		}
	}

	public static function save_vat_and_channel_meta( $order_id, $posted_data = [] ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$vat = self::read_posted_vat();
		if ( '' !== $vat['company'] || '' !== $vat['tax_id'] || '' !== $vat['email'] ) {
			$order->update_meta_data( '_billing_vat_company', $vat['company'] );
			$order->update_meta_data( '_billing_vat_tax_id', $vat['tax_id'] );
			$order->update_meta_data( '_billing_vat_email', $vat['email'] );
			$order->save();
		}

		$uid = (int) $order->get_customer_id();
		if ( $uid <= 0 && is_user_logged_in() ) {
			$uid = get_current_user_id();
		}
		if ( $uid > 0 ) {
			if ( '' !== $vat['company'] || '' !== $vat['tax_id'] || '' !== $vat['email'] ) {
				update_user_meta( $uid, '_billing_vat_company', $vat['company'] );
				update_user_meta( $uid, '_billing_vat_tax_id', $vat['tax_id'] );
				update_user_meta( $uid, '_billing_vat_email', $vat['email'] );
				// Sync with Account Portal Payment tab keys
				update_user_meta( $uid, 'esg_vat_company', $vat['company'] );
				update_user_meta( $uid, 'esg_vat_tax_id', $vat['tax_id'] );
				update_user_meta( $uid, 'esg_vat_email', $vat['email'] );
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$raw_ch = wp_unslash( $_POST['esg_ewallet_channel'] ?? ( $_POST['esg_online_channel'] ?? '' ) );
			if ( '' !== (string) $raw_ch ) {
				$ch = sanitize_key( (string) $raw_ch );
				if ( in_array( $ch, [ 'vietqr', 'momo', 'vnpay', 'card' ], true ) ) {
					update_user_meta( $uid, 'esg_preferred_online_channel', $ch );
				}
			}
		}
	}

	/**
	 * Determine whether all items in an order are virtual / digital deliverables.
	 */
	public static function order_is_digital_only( WC_Order $order ): bool {
		$items = $order->get_items();
		if ( empty( $items ) ) {
			return false;
		}
		foreach ( $items as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$prod = $item->get_product();
			if ( $prod && ! $prod->is_virtual() ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Ensure WooCommerce downloadable permissions are cleanly granted once per order (idempotent, no duplicates).
	 *
	 * @param WC_Order|int $order_or_id Order instance or numeric ID.
	 */
	public static function unlock_order_deliverables( $order_or_id ): int {
		$order = ( $order_or_id instanceof WC_Order ) ? $order_or_id : ( function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_or_id ) : null );
		if ( ! $order instanceof WC_Order ) {
			return 0;
		}
		$oid = $order->get_id();
		// Chỉ liên kết đơn khách với tài khoản khi chính người dùng đang đăng nhập có email trùng email thanh toán.
		// Tránh auto-link theo email từ hook hệ thống (có thể bị lợi dụng nếu tài khoản chưa xác minh sở hữu email).
		if ( 0 === (int) $order->get_customer_id() && $order->get_billing_email() && is_user_logged_in() ) {
			$current_uid = get_current_user_id();
			$current_u   = $current_uid > 0 ? get_user_by( 'id', $current_uid ) : false;
			if ( $current_u && 0 === strcasecmp( (string) $current_u->user_email, (string) $order->get_billing_email() ) ) {
				$order->set_customer_id( $current_u->ID );
				$order->save();
			}
		}

		// Check DB directly if download permissions already exist for this order to prevent duplicate rows
		global $wpdb;
		$existing_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_downloadable_product_permissions WHERE order_id = %d",
				$oid
			)
		);

		if ( 0 === $existing_count && function_exists( 'wc_downloadable_product_permissions' ) ) {
			wc_downloadable_product_permissions( $oid, true );
			$existing_count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_downloadable_product_permissions WHERE order_id = %d",
					$oid
				)
			);
		}

		if ( '' === (string) $order->get_meta( '_esg_deliverables_unlocked_at' ) ) {
			$order->update_meta_data( '_esg_deliverables_unlocked_at', wp_date( 'H:i d/m/Y' ) );
			$order->save();
		}

		$uid = (int) $order->get_customer_id();
		if ( $uid > 0 && function_exists( 'wc_get_customer_available_downloads' ) ) {
			$dls = wc_get_customer_available_downloads( $uid );
			return count( array_filter( $dls, static fn( $d ) => (int) ( $d['order_id'] ?? 0 ) === $oid ) );
		}
		return $existing_count;
	}

	public static function on_order_paid_status( $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( $order instanceof WC_Order ) {
			self::unlock_order_deliverables( $order );
		}
	}
}
