<?php
/**
 * WooCommerce Member Account & Guided Order Management Portal
 * Features: 6 Order Status Tabs, Live Order Search, Cancel Reasons,
 * Reorder ("Mua lại"), Inline Online Payment Switching + Offline VietQR Modal with 1-Click Copy,
 * Instant Downloadable Unlocking, Profile/VAT/Bank Prefs & Password.
 */

defined( 'ABSPATH' ) || exit;

final class ESG_Shopee_Account {
	private const TABS = [ 'orders', 'profile', 'courses', 'payment', 'address', 'password', 'downloads', 'notifications', 'vouchers' ];

	public static function init(): void {
		add_filter( 'do_shortcode_tag', [ self::class, 'override_wc_myaccount_shortcode' ], 10, 4 );
		add_shortcode( 'esg_shopee_account', [ self::class, 'render_shopee_shortcode' ] );
		add_shortcode( 'esg_member_account', [ self::class, 'render_shopee_shortcode' ] );

		add_action( 'admin_post_esg_update_profile', [ self::class, 'handle_update_profile' ] );
		add_action( 'admin_post_esg_update_payment_prefs', [ self::class, 'handle_update_payment_prefs' ] );
		add_action( 'admin_post_esg_update_address', [ self::class, 'handle_update_address' ] );
		add_action( 'admin_post_esg_change_password', [ self::class, 'handle_change_password' ] );

		add_action( 'admin_post_esg_cancel_order', [ self::class, 'handle_cancel_order' ] );
		add_action( 'admin_post_esg_confirm_online_payment', [ self::class, 'handle_confirm_online_payment' ] );
		add_action( 'admin_post_esg_switch_order_payment', [ self::class, 'handle_switch_order_payment' ] );
		add_action( 'admin_post_esg_reorder_order', [ self::class, 'handle_reorder_order' ] );
	}

	/**
	 * Hook into [woocommerce_my_account] without modifying WooCommerce core templates.
	 */
	public static function override_wc_myaccount_shortcode( string $output, string $tag, $attr, array $m ): string {
		if ( 'woocommerce_my_account' !== $tag || is_admin() ) {
			return $output;
		}
		if ( ! is_user_logged_in() ) {
			$mode = ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) ? 'forgot' : 'login';
			return ESG_Auth_Portal::render_auth_shortcode( [ 'mode' => $mode ] );
		}
		return self::render_shopee_shortcode();
	}

	public static function render_shopee_shortcode(): string {
		if ( ! is_user_logged_in() ) {
			return ESG_Auth_Portal::render_auth_shortcode( [ 'mode' => 'login' ] );
		}
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return '<p>WooCommerce chưa được kích hoạt.</p>';
		}

		$uid   = get_current_user_id();
		$user  = get_user_by( 'id', $uid );
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'orders';
		if ( ! in_array( $tab, self::TABS, true ) ) {
			$tab = 'orders';
		}

		$base_url    = wc_get_page_permalink( 'myaccount' ) ?: home_url( '/tai-khoan/' );
		$logout_url  = wp_logout_url( home_url( '/' ) );
		$shop_url    = esg_content_url( 'san-pham' );

		$orders      = wc_get_orders( [
			'customer_id' => $uid,
			'limit'       => 'courses' === $tab ? -1 : 50,
			'orderby'     => 'date',
			'order'       => 'DESC',
		] );
		$counts      = self::count_order_buckets( $orders );
		$downloads   = function_exists( 'wc_get_customer_available_downloads' ) ? wc_get_customer_available_downloads( $uid ) : [];

		$flash       = self::consume_flash();
		$full_name   = trim( ( $user->last_name ?: '' ) . ' ' . ( $user->first_name ?: '' ) ) ?: $user->display_name;
		$initials    = mb_strtoupper( mb_substr( $user->last_name ?: $user->display_name, 0, 1 ) . mb_substr( $user->first_name ?: '', 0, 1 ) );
		if ( '' === trim( $initials ) ) {
			$initials = 'EC';
		}

		ob_start();
		?>
		<div class="stitch-wp-wrap bg-mint-canvas py-8 md:py-10 min-h-[720px]">
			<div class="mx-auto max-w-[1280px] px-container-pad">

				<?php
				if ( class_exists( 'ESG_Checkout_Flow' ) && in_array( $tab, [ 'orders', 'downloads' ], true ) ) {
					echo ESG_Checkout_Flow::render_stepper_html( 'account', $tab ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>

				<?php if ( ! empty( $_GET['welcome'] ) ) : ?>
					<div role="status" class="mb-6 flex items-center justify-between gap-4 rounded-xl border border-emerald-bright bg-eco-pill px-5 py-4 text-on-eco-pill shadow-sm">
						<div class="flex items-center gap-3">
							<span class="material-symbols-outlined text-[22px]" aria-hidden="true">celebration</span>
							<span class="font-body text-body-md font-semibold">Chào mừng <?php echo esc_html( $full_name ); ?> gia nhập ESG Community! Bạn có thể quản lý đơn hàng và tải tài liệu ngay tại đây.</span>
						</div>
						<a href="<?php echo esc_url( $shop_url ); ?>" class="shrink-0 rounded-full bg-eco-green px-4 py-2 font-label text-label-sm text-on-forest-primary hover:opacity-90">Khám phá gói ESG</a>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $flash['message'] ) ) : ?>
					<div role="alert" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border px-5 py-3.5 text-body-md <?php echo ( 'error' === $flash['type'] ) ? 'border-error bg-error/10 text-error' : 'border-emerald-bright bg-eco-pill text-on-eco-pill'; ?>">
						<div class="flex items-center gap-3">
							<span class="material-symbols-outlined text-[20px]" aria-hidden="true"><?php echo ( 'error' === $flash['type'] ) ? 'error' : 'check_circle'; ?></span>
							<span><?php echo esc_html( $flash['message'] ); ?></span>
						</div>
						<?php if ( ! empty( $_GET['confirmed'] ) ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'tab', 'downloads', $base_url ) ); ?>" class="esg-btn-primary-sm shrink-0">
								<span class="material-symbols-outlined text-[18px]" aria-hidden="true">folder_zip</span>
								<span>Bước tiếp theo: Mở Kho Tài Liệu PDF</span>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
					<!-- Left Member Account Sidebar -->
					<aside class="lg:col-span-3 rounded-xl border border-border-subtle bg-surface-card p-5 shadow-sm">
						<div class="flex items-center gap-3.5 pb-5 border-b border-border-subtle">
							<div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-violet-cta to-eco-green font-display text-title-md text-on-violet-cta shadow-sm">
								<?php echo esc_html( $initials ); ?>
							</div>
							<div class="min-w-0">
								<p class="truncate font-title text-title-md text-pine-charcoal"><?php echo esc_html( $full_name ); ?></p>
								<a href="<?php echo esc_url( add_query_arg( 'tab', 'profile', $base_url ) ); ?>" class="inline-flex items-center gap-1 font-label text-label-sm text-slate-green hover:text-violet-cta">
									<span class="material-symbols-outlined text-[14px]" aria-hidden="true">edit</span>
									<span>Sửa Hồ Sơ</span>
								</a>
							</div>
						</div>

						<nav aria-label="Menu tài khoản thành viên" class="mt-4 flex flex-col gap-1">
							<p class="px-3 pt-2 pb-1 font-label text-label-sm uppercase text-slate-green/70 tracking-wider">Tài khoản của tôi</p>
							<?php echo self::sidebar_link( $base_url, 'profile', $tab, 'person', 'Hồ sơ cá nhân' ); ?>
							<?php echo self::sidebar_link( $base_url, 'payment', $tab, 'account_balance_wallet', 'Ngân hàng & Thanh toán' ); ?>
							<?php echo self::sidebar_link( $base_url, 'address', $tab, 'location_on', 'Địa chỉ & Hóa đơn VAT' ); ?>
							<?php echo self::sidebar_link( $base_url, 'password', $tab, 'lock_reset', 'Đổi mật khẩu' ); ?>

							<p class="px-3 pt-4 pb-1 font-label text-label-sm uppercase text-slate-green/70 tracking-wider">Mua sắm &amp; Học tập</p>
							<?php echo self::sidebar_link( $base_url, 'orders', $tab, 'receipt_long', 'Đơn Mua', $counts['all'] ); ?>
							<?php echo self::sidebar_link( $base_url, 'courses', $tab, 'school', 'Khóa học của tôi' ); ?>
							<?php echo self::sidebar_link( $base_url, 'downloads', $tab, 'folder_zip', 'Kho Tài Liệu PDF', count( $downloads ) ); ?>
							<?php echo self::sidebar_link( $base_url, 'notifications', $tab, 'notifications', 'Thông báo đơn hàng' ); ?>
							<?php echo self::sidebar_link( $base_url, 'vouchers', $tab, 'confirmation_number', 'Kho Voucher ESG' ); ?>

							<div class="mt-4 pt-3 border-t border-border-subtle">
								<a href="<?php echo esc_url( $logout_url ); ?>" class="esg-shopee-nav-link text-error hover:bg-error/10">
									<span class="material-symbols-outlined text-[19px]" aria-hidden="true">logout</span>
									<span>Đăng xuất</span>
								</a>
							</div>
						</nav>
					</aside>

					<!-- Right Member Workspace Content -->
					<div class="lg:col-span-9">
						<?php
						switch ( $tab ) {
							case 'profile':
								self::render_tab_profile( $user );
								break;
							case 'courses':
								self::render_tab_courses( $orders, $base_url );
								break;
							case 'payment':
								self::render_tab_payment( $uid );
								break;
							case 'address':
								self::render_tab_address( $uid );
								break;
							case 'password':
								self::render_tab_password();
								break;
							case 'downloads':
								self::render_tab_downloads( $downloads, $shop_url, $orders, $base_url );
								break;
							case 'notifications':
								self::render_tab_notifications( $orders );
								break;
							case 'vouchers':
								self::render_tab_vouchers( $shop_url );
								break;
							default:
								self::render_tab_orders( $orders, $counts, $base_url, $shop_url );
								break;
						}
						?>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function sidebar_link( string $base_url, string $slug, string $active_tab, string $icon, string $label, ?int $badge = null ): string {
		$active = ( $slug === $active_tab );
		$url    = add_query_arg( 'tab', $slug, $base_url );
		$cls    = 'esg-shopee-nav-link ' . ( $active ? 'is-active' : 'text-pine-charcoal hover:bg-lavender-tint/60' );
		$b_html = ( null !== $badge && $badge > 0 ) ? '<span class="ml-auto rounded-full bg-lavender-tint px-2 py-0.5 font-label text-label-sm text-violet-end tabular-nums">' . (int) $badge . '</span>' : '';
		return sprintf(
			'<a href="%s" class="%s"><span class="material-symbols-outlined text-[19px]" aria-hidden="true">%s</span><span>%s</span>%s</a>',
			esc_url( $url ),
			esc_attr( $cls ),
			esc_html( $icon ),
			esc_html( $label ),
			$b_html
		);
	}

	private static function count_order_buckets( array $orders ): array {
		$c = [
			'all'        => 0,
			'unpaid'     => 0,
			'processing' => 0,
			'completed'  => 0,
			'cancelled'  => 0,
			'refunded'   => 0,
		];
		foreach ( $orders as $o ) {
			$c['all']++;
			$st = $o->get_status();
			if ( in_array( $st, [ 'pending', 'on-hold' ], true ) ) {
				$c['unpaid']++;
			} elseif ( 'processing' === $st ) {
				$c['processing']++;
			} elseif ( 'completed' === $st ) {
				$c['completed']++;
			} elseif ( 'cancelled' === $st ) {
				$c['cancelled']++;
			} else {
				$c['refunded']++;
			}
		}
		return $c;
	}

	private static function map_status_bucket( string $wc_status ): string {
		if ( in_array( $wc_status, [ 'pending', 'on-hold' ], true ) ) {
			return 'unpaid';
		}
		if ( 'processing' === $wc_status ) {
			return 'processing';
		}
		if ( 'completed' === $wc_status ) {
			return 'completed';
		}
		if ( 'cancelled' === $wc_status ) {
			return 'cancelled';
		}
		return 'refunded';
	}

	/**
	 * Tab: Đơn Mua (6 Order Status Tabs + Live Search + VietQR Pay Modal + Cancel Reason Modal + Reorder).
	 */
	private static function render_tab_orders( array $orders, array $counts, string $base_url, string $shop_url ): void {
		$tabs = [
			'all'        => 'Tất cả',
			'unpaid'     => 'Chờ thanh toán',
			'processing' => 'Đang xử lý',
			'completed'  => 'Hoàn thành',
			'cancelled'  => 'Đã hủy',
			'refunded'   => 'Hoàn tiền / Lỗi',
		];
		$initial_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		if ( ! isset( $tabs[ $initial_filter ] ) ) {
			$initial_filter = 'all';
		}
		$status_labels = [
			'pending'    => [ 'CHỜ THANH TOÁN', 'bg-cream-warm text-pine-charcoal border-border-strong' ],
			'on-hold'    => [ 'CHỜ THANH TOÁN ONLINE', 'bg-cream-warm text-pine-charcoal border-border-strong' ],
			'processing' => [ 'ĐANG XỬ LÝ / ĐÃ MỞ TÀI LIỆU', 'bg-lavender-tint text-violet-end border-border-strong' ],
			'completed'  => [ 'HOÀN THÀNH', 'bg-eco-pill text-on-eco-pill border-emerald-bright' ],
			'cancelled'  => [ 'ĐÃ HỦY', 'bg-error/10 text-error border-error' ],
			'refunded'   => [ 'ĐÃ HOÀN TIỀN', 'bg-lavender-tint text-on-lavender-tint border-border-subtle' ],
			'failed'     => [ 'THANH TOÁN LỖI', 'bg-error/10 text-error border-error' ],
		];
		?>
		<div data-esg-shopee-orders data-initial-filter="<?php echo esc_attr( $initial_filter ); ?>">
			<!-- 6 Horizontal Order Status Tabs -->
			<div class="rounded-xl border border-border-subtle bg-surface-card shadow-sm overflow-hidden">
				<div class="overflow-x-auto border-b border-border-subtle">
					<div class="flex min-w-max" role="tablist" aria-label="Trạng thái đơn hàng">
						<?php foreach ( $tabs as $key => $label ) : ?>
							<?php $is_act = ( $key === $initial_filter ); ?>
							<button type="button" role="tab" aria-selected="<?php echo $is_act ? 'true' : 'false'; ?>" data-order-tab="<?php echo esc_attr( $key ); ?>" class="esg-shopee-tab <?php echo $is_act ? 'is-active' : ''; ?>">
								<span><?php echo esc_html( $label ); ?></span>
								<?php if ( $counts[ $key ] > 0 ) : ?>
									<span class="ml-1.5 font-label text-label-sm tabular-nums">(<?php echo (int) $counts[ $key ]; ?>)</span>
								<?php endif; ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- Order Search Box -->
				<div class="p-4 bg-mint-canvas">
					<div class="flex items-center gap-2.5 rounded-lg border border-border-subtle bg-surface-card px-3.5 py-2.5">
						<span class="material-symbols-outlined text-[20px] text-slate-green/60" aria-hidden="true">search</span>
						<input type="search" data-esg-order-search placeholder="Bạn có thể tìm kiếm theo Mã đơn hàng (#123) hoặc Tên gói ESG / Toolkit PDF..." class="w-full border-0 bg-transparent p-0 font-body text-body-sm text-pine-charcoal focus:outline-none">
					</div>
				</div>
			</div>

			<!-- Orders List -->
			<div class="mt-4 flex flex-col gap-4" data-esg-orders-list>
				<?php foreach ( $orders as $order ) : ?>
					<?php
					$oid          = $order->get_id();
					$onum         = $order->get_order_number();
					$status       = $order->get_status();
					$bucket       = self::map_status_bucket( $status );
					$st_info      = $status_labels[ $status ] ?? [ strtoupper( $status ), 'bg-mint-canvas text-pine-charcoal border-border-subtle' ];
					$amount       = (int) round( (float) $order->get_total() );
					$pay_method   = $order->get_payment_method();
					$pay_title    = $order->get_payment_method_title() ?: 'Chuyển khoản ngân hàng';
					$channel      = (string) $order->get_meta( '_esg_online_channel' ) ?: ( 'bacs' === $pay_method ? 'bacs' : 'vietqr' );
					$cancel_why   = (string) $order->get_meta( '_esg_cancel_reason' );
					$declared_at  = (string) $order->get_meta( '_esg_payment_declared_at' );
					$search_index = strtolower( '#' . $onum . ' ' . $pay_title );
					$items_html   = '';
					foreach ( $order->get_items() as $item ) {
						$prod         = $item->get_product();
						$pname        = $item->get_name();
						$qty          = (int) $item->get_quantity();
						$line_tot     = (int) round( (float) $item->get_total() );
						$thumb        = $prod ? ( wp_get_attachment_image_url( $prod->get_image_id(), 'thumbnail' ) ?: wc_placeholder_img_src() ) : wc_placeholder_img_src();
						$purl         = $prod ? get_permalink( $prod->get_id() ) : $shop_url;
						$search_index .= ' ' . strtolower( $pname );
						$items_html   .= sprintf(
							'<div class="flex items-center justify-between gap-4 py-3 border-b border-border-subtle last:border-b-0">
								<div class="flex items-center gap-3.5 min-w-0">
									<img src="%s" alt="%s" class="h-16 w-16 shrink-0 rounded-lg object-cover border border-border-subtle bg-mint-canvas">
									<div class="min-w-0">
										<a href="%s" class="block truncate font-title text-title-md text-pine-charcoal hover:text-violet-cta">%s</a>
										<p class="mt-0.5 font-body text-body-sm text-slate-green">Phân loại: Chương trình / Tài liệu số ESG &bull; x%d</p>
									</div>
								</div>
								<span class="shrink-0 font-title text-title-md text-pine-charcoal tabular-nums">%s ₫</span>
							</div>',
							esc_url( $thumb ),
							esc_attr( $pname ),
							esc_url( $purl ),
							esc_html( $pname ),
							$qty,
							esc_html( number_format( $line_tot, 0, ',', '.' ) )
						);
					}
					$bank_cfg     = ESG_VietQR::get_bank_config();
					$is_blocked   = ESG_VietQR::is_gateway_blocked_in_env();
					$qr_svg       = $is_blocked ? '' : ( in_array( $status, [ 'pending', 'on-hold' ], true )
						? ESG_VietQR::render_svg( ESG_VietQR::build_payload( $bank_cfg['bin'], $bank_cfg['account'], $amount, 'ESG' . $onum ), 180, '#14241E' )
						: '' );
					?>
					<article data-esg-order-card data-order-bucket="<?php echo esc_attr( $bucket ); ?>" data-order-search="<?php echo esc_attr( $search_index ); ?>" class="rounded-xl border border-border-subtle bg-surface-card p-5 shadow-sm">
						<!-- Order Header -->
						<div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-border-subtle">
							<div class="flex flex-wrap items-center gap-2.5">
								<span class="rounded bg-violet-cta px-2 py-0.5 font-label text-label-sm text-on-violet-cta">CHÍNH HÃNG</span>
								<strong class="font-title text-title-md text-pine-charcoal">ESG Community</strong>
								<span class="text-slate-green/40">|</span>
								<span class="font-label text-label-md text-forest-primary tabular-nums">Đơn #<?php echo esc_html( $onum ); ?></span>
								<span class="font-body text-body-sm text-slate-green tabular-nums"><?php echo esc_html( $order->get_date_created() ? $order->get_date_created()->date_i18n( 'd/m/Y H:i' ) : '' ); ?></span>
							</div>
							<span class="inline-flex rounded-full border px-3 py-1 font-label text-label-sm <?php echo esc_attr( $st_info[1] ); ?>">
								<?php echo esc_html( $st_info[0] ); ?>
							</span>
						</div>

						<!-- Order Items -->
						<div class="py-1"><?php echo $items_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>

						<!-- Order Meta & Actions Footer -->
						<div class="mt-2 pt-4 border-t border-border-subtle bg-mint-canvas/60 -mx-5 -mb-5 px-5 py-4 rounded-b-xl flex flex-col gap-3">
							<?php
							$vat_co  = (string) $order->get_meta( '_billing_vat_company' );
							$vat_tax = (string) $order->get_meta( '_billing_vat_tax_id' );
							if ( '' !== $vat_co || '' !== $vat_tax ) :
								?>
								<div class="rounded-lg border border-border-subtle bg-surface-card px-3 py-2 text-body-sm text-slate-green">
									<strong class="text-pine-charcoal">Hóa đơn VAT:</strong>
									<span><?php echo esc_html( $vat_co ?: '—' ); ?></span>
									<?php if ( '' !== $vat_tax ) : ?>
										<span class="tabular-nums">&bull; MST: <?php echo esc_html( $vat_tax ); ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<div class="flex flex-wrap items-center justify-between gap-2">
								<div class="flex flex-wrap items-center gap-2 text-body-sm text-slate-green">
									<span class="material-symbols-outlined text-[18px] text-violet-cta" aria-hidden="true">payments</span>
									<span>Thanh toán: <strong class="text-pine-charcoal"><?php echo esc_html( $pay_title ); ?></strong> (<?php echo esc_html( strtoupper( $channel ) ); ?>)</span>
									<?php if ( $cancel_why ) : ?>
										<span class="text-error">&bull; Lý do hủy: <?php echo esc_html( $cancel_why ); ?></span>
									<?php elseif ( $declared_at ) : ?>
										<span class="text-eco-green">&bull; Đã gửi yêu cầu đối soát lúc <?php echo esc_html( $declared_at ); ?></span>
									<?php endif; ?>
								</div>
								<div class="text-right">
									<span class="font-body text-body-sm text-slate-green">Thành tiền:</span>
									<strong class="ml-1.5 font-display text-headline-md text-violet-cta tabular-nums"><?php echo esc_html( number_format( $amount, 0, ',', '.' ) ); ?> ₫</strong>
								</div>
							</div>

							<div class="flex flex-wrap items-center justify-between gap-3 pt-1">
								<?php if ( in_array( $status, [ 'pending', 'on-hold' ], true ) ) : ?>
									<?php if ( ! $is_blocked ) : ?>
									<!-- Switch demo payment channel inline -->
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline-flex flex-wrap items-center gap-2">
										<input type="hidden" name="action" value="esg_switch_order_payment">
										<input type="hidden" name="order_id" value="<?php echo (int) $oid; ?>">
										<?php wp_nonce_field( 'esg_order_act_' . $oid, 'esg_order_nonce' ); ?>
										<label class="font-label text-label-sm text-slate-green" for="esg-sw-<?php echo (int) $oid; ?>">Đổi hình thức:</label>
										<select id="esg-sw-<?php echo (int) $oid; ?>" name="channel" class="rounded-lg border border-border-strong bg-surface-card px-2.5 py-1.5 text-body-sm text-pine-charcoal">
											<option value="vietqr" <?php selected( $channel, 'vietqr' ); ?>>VietQR Ngân hàng 24/7</option>
											<option value="momo" <?php selected( $channel, 'momo' ); ?>>Ví điện tử MoMo</option>
											<option value="vnpay" <?php selected( $channel, 'vnpay' ); ?>>Cổng VNPay / ATM</option>
											<option value="card" <?php selected( $channel, 'card' ); ?>>Thẻ Visa / Mastercard</option>
											<option value="bacs" <?php selected( $channel, 'bacs' ); ?>>Chuyển khoản ngân hàng (BACS)</option>
										</select>
										<button type="submit" class="esg-btn-outline-sm">Cập nhật</button>
									</form>
									<?php endif; ?>

									<div class="flex flex-wrap items-center gap-2.5 ml-auto">
										<button type="button" data-esg-open-pay="<?php echo (int) $oid; ?>" class="esg-btn-primary-sm">
											<span class="material-symbols-outlined text-[17px]" aria-hidden="true">qr_code_2</span>
											<span><?php echo $is_blocked ? 'Xem hướng dẫn thanh toán' : 'Thanh Toán Online Ngay'; ?></span>
										</button>
										<button type="button" data-esg-open-cancel="<?php echo (int) $oid; ?>" class="esg-btn-danger-sm">
											Không Mua Nữa (Hủy Đơn)
										</button>
									</div>

									<!-- Hidden templates/modals scoped to this order -->
									<div id="esg-pay-modal-<?php echo (int) $oid; ?>" hidden role="dialog" aria-modal="true" aria-labelledby="esg-pay-title-<?php echo (int) $oid; ?>" class="esg-modal-backdrop">
										<div class="esg-modal-card max-w-lg">
											<div class="flex items-center justify-between pb-3 border-b border-border-subtle">
												<h3 id="esg-pay-title-<?php echo (int) $oid; ?>" class="font-headline text-title-lg text-pine-charcoal"><?php echo $is_blocked ? 'Hướng dẫn thanh toán đơn #' : 'Thanh toán VietQR đơn #'; ?><?php echo esc_html( $onum ); ?></h3>
												<button type="button" data-esg-close-modal class="esg-modal-close" aria-label="Đóng hộp thoại">&times;</button>
											</div>
											<?php if ( $is_blocked ) : ?>
												<p class="mt-4 rounded-lg border border-border-subtle bg-mint-canvas p-4 font-body text-body-sm text-pine-charcoal">Kênh thanh toán tùy chỉnh đang tắt trên website công khai cho đến khi được cấu hình với tài khoản nhận tiền thật và quy trình đối soát. Vui lòng liên hệ đội ngũ để được hướng dẫn.</p>
											<?php else : ?>
										<div class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
												<div class="sm:col-span-5 flex flex-col items-center rounded-xl border border-border-subtle bg-mint-canvas p-3">
													<?php if ( $qr_svg ) : ?>
														<?php echo $qr_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
													<?php else : ?>
														<span class="font-body text-body-sm text-slate-green">Mã QR hiện không có sẵn. Vui lòng liên hệ hỗ trợ.</span>
													<?php endif; ?>
													<span class="mt-1.5 font-label text-label-sm text-forest-primary"><?php echo esc_html( $bank_cfg['name'] ); ?> &bull; NAPAS 24/7</span>
												</div>
												<div class="sm:col-span-7 flex flex-col gap-2.5 text-body-sm">
													<p><strong>Ngân hàng:</strong> <?php echo esc_html( $bank_cfg['name'] ); ?> &bull; <?php echo esc_html( $bank_cfg['owner'] ); ?></p>
													<div class="flex items-center justify-between gap-2">
														<span><strong>STK:</strong> <code class="text-forest-primary font-bold tabular-nums"><?php echo esc_html( $bank_cfg['account'] ); ?></code></span>
														<button type="button" class="esg-copy-btn" data-esg-copy="<?php echo esc_attr( $bank_cfg['account'] ); ?>" aria-label="Sao chép số tài khoản"><span data-esg-copy-label>Sao chép STK</span></button>
													</div>
													<div class="flex items-center justify-between gap-2">
														<span><strong>Số tiền:</strong> <strong class="text-violet-cta tabular-nums"><?php echo esc_html( number_format( $amount, 0, ',', '.' ) ); ?> ₫</strong></span>
														<button type="button" class="esg-copy-btn" data-esg-copy="<?php echo esc_attr( (string) $amount ); ?>" aria-label="Sao chép số tiền"><span data-esg-copy-label>Sao chép Số tiền</span></button>
													</div>
													<div class="flex items-center justify-between gap-2">
														<span><strong>Nội dung CK:</strong> <code class="text-violet-cta font-bold tabular-nums">ESG<?php echo esc_html( $onum ); ?></code></span>
														<button type="button" class="esg-copy-btn" data-esg-copy="ESG<?php echo esc_attr( $onum ); ?>" aria-label="Sao chép nội dung chuyển khoản"><span data-esg-copy-label>Sao chép Nội dung CK</span></button>
													</div>
													<span class="esg-sr-trap" aria-live="polite" data-esg-copy-status></span>
												</div>
											</div>

											<div class="esg-qr-steps">
												<div class="esg-qr-step-card">
													<span class="esg-qr-step-num">1</span><strong>Mở App Ngân hàng / MoMo</strong>
													<p class="mt-1 text-slate-green">Chọn Quét QR hoặc Chuyển nhanh 24/7.</p>
												</div>
												<div class="esg-qr-step-card">
													<span class="esg-qr-step-num">2</span><strong>Quét mã hoặc nhập STK</strong>
													<p class="mt-1 text-slate-green">Đúng số tiền &amp; nội dung <strong>ESG<?php echo esc_html( $onum ); ?></strong>.</p>
												</div>
												<div class="esg-qr-step-card">
													<span class="esg-qr-step-num">3</span><strong>Xác nhận chuyển khoản</strong>
													<p class="mt-1 text-slate-green">Gửi yêu cầu đối soát; đội ngũ sẽ kiểm tra giao dịch trước khi mở khóa tài liệu.</p>
												</div>
											</div>

											<p class="mt-3 rounded-lg bg-lavender-tint/40 px-3 py-2 font-body text-body-sm text-pine-charcoal">
												<strong>Bước tiếp theo:</strong> Đội ngũ sẽ đối soát giao dịch và cập nhật đơn hàng trước khi tài liệu được mở khóa.
											</p>

											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-4 flex flex-wrap justify-end gap-2.5 pt-4 border-t border-border-subtle">
												<input type="hidden" name="action" value="esg_confirm_online_payment">
												<input type="hidden" name="order_id" value="<?php echo (int) $oid; ?>">
												<input type="hidden" name="channel" value="<?php echo esc_attr( $channel ); ?>">
												<?php wp_nonce_field( 'esg_order_act_' . $oid, 'esg_order_nonce' ); ?>
												<button type="button" data-esg-close-modal class="esg-btn-outline-sm">Để sau</button>
												<button type="submit" class="esg-btn-primary-sm">Gửi yêu cầu xác nhận thanh toán</button>
											</form>
											<?php endif; ?>
										</div>
									</div>

									<div id="esg-cancel-modal-<?php echo (int) $oid; ?>" hidden role="dialog" aria-modal="true" aria-labelledby="esg-cancel-title-<?php echo (int) $oid; ?>" class="esg-modal-backdrop">
										<div class="esg-modal-card max-w-md">
											<div class="flex items-center justify-between pb-3 border-b border-border-subtle">
												<h3 id="esg-cancel-title-<?php echo (int) $oid; ?>" class="font-headline text-title-lg text-pine-charcoal">Hủy đơn hàng #<?php echo esc_html( $onum ); ?></h3>
												<button type="button" data-esg-close-modal class="esg-modal-close" aria-label="Đóng hộp thoại">&times;</button>
											</div>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-4 flex flex-col gap-3">
												<input type="hidden" name="action" value="esg_cancel_order">
												<input type="hidden" name="order_id" value="<?php echo (int) $oid; ?>">
												<?php wp_nonce_field( 'esg_order_act_' . $oid, 'esg_order_nonce' ); ?>
												<p class="font-body text-body-sm text-slate-green">Chọn lý do bạn muốn hủy đơn hàng này:</p>
												<label class="flex items-center gap-2 text-body-sm"><input type="radio" name="reason" value="Muốn đổi sang gói ESG khác phù hợp hơn" checked> <span>Muốn đổi sang gói ESG khác phù hợp hơn</span></label>
												<label class="flex items-center gap-2 text-body-sm"><input type="radio" name="reason" value="Muốn thay đổi hình thức thanh toán"> <span>Muốn thay đổi hình thức thanh toán</span></label>
												<label class="flex items-center gap-2 text-body-sm"><input type="radio" name="reason" value="Nhập nhầm thông tin thanh toán / khóa học"> <span>Nhập nhầm thông tin thanh toán / khóa học</span></label>
												<label class="flex items-center gap-2 text-body-sm"><input type="radio" name="reason" value="Chưa có nhu cầu mua lúc này"> <span>Chưa có nhu cầu mua lúc này</span></label>
												<div class="mt-3 flex justify-end gap-2.5 pt-3 border-t border-border-subtle">
													<button type="button" data-esg-close-modal class="esg-btn-outline-sm">Quay lại</button>
													<button type="submit" class="esg-btn-danger-sm">Xác nhận Không Mua Nữa</button>
												</div>
											</form>
										</div>
									</div>

								<?php elseif ( in_array( $status, [ 'processing', 'completed' ], true ) ) : ?>
									<span class="font-body text-body-sm text-eco-green font-semibold">Bước tiếp theo: Truy cập Kho Tài Liệu &amp; Lộ trình học đã mở khóa</span>
									<div class="flex flex-wrap items-center gap-2.5 ml-auto">
										<a href="<?php echo esc_url( add_query_arg( 'tab', 'downloads', $base_url ) ); ?>" class="esg-btn-primary-sm">Mở Kho Tài Liệu PDF</a>
										<?php echo self::reorder_form( $oid ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
								<?php else : ?>
									<span class="font-body text-body-sm text-slate-green">Bạn có thể đặt mua lại bất cứ lúc nào chỉ với 1 chạm</span>
									<div class="flex flex-wrap items-center gap-2.5 ml-auto">
										<?php echo self::reorder_form( $oid ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>

				<!-- Empty state shown when 0 orders match current tab/search -->
				<div data-esg-orders-empty <?php echo ! empty( $orders ) ? 'hidden' : ''; ?> class="rounded-xl border border-border-subtle bg-surface-card p-12 text-center shadow-sm">
					<span class="material-symbols-outlined text-[48px] text-violet-story/50" aria-hidden="true">shopping_bag</span>
					<h3 class="mt-3 font-headline text-title-lg text-pine-charcoal">Chưa có đơn hàng nào</h3>
					<p class="mt-1 font-body text-body-md text-slate-green">Hãy chọn cho mình khóa học ESG hoặc Bộ Toolkit PDF để bắt đầu hành trình phát triển bền vững.</p>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="mt-5 inline-flex h-11 items-center gap-2 rounded-full bg-violet-cta px-6 font-label text-label-md text-on-violet-cta hover:bg-violet-end">Khám phá Cửa hàng ESG</a>
				</div>
			</div>
		</div>
		<?php
	}

	private static function reorder_form( int $oid ): string {
		$nonce = wp_nonce_field( 'esg_order_act_' . $oid, 'esg_order_nonce', true, false );
		return sprintf(
			'<form method="post" action="%s" class="inline-block"><input type="hidden" name="action" value="esg_reorder_order"><input type="hidden" name="order_id" value="%d">%s<button type="submit" class="esg-btn-outline-sm">Mua Lại</button></form>',
			esc_url( admin_url( 'admin-post.php' ) ),
			$oid,
			$nonce
		);
	}

	private static function render_tab_profile( WP_User $user ): void {
		$uid     = $user->ID;
		$phone   = (string) get_user_meta( $uid, 'billing_phone', true );
		$company = (string) get_user_meta( $uid, 'billing_company', true );
		$g_id    = (string) get_user_meta( $uid, 'esg_oauth_google_id', true );
		$fb_id   = (string) get_user_meta( $uid, 'esg_oauth_facebook_id', true );
		?>
		<div class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<h2 class="font-headline text-headline-md text-pine-charcoal">Hồ sơ của tôi</h2>
			<p class="mt-1 font-body text-body-sm text-slate-green">Quản lý thông tin hồ sơ để bảo mật tài khoản và đồng bộ chứng chỉ học viên ESG</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-border-subtle pt-6">
				<input type="hidden" name="action" value="esg_update_profile">
				<?php wp_nonce_field( 'esg_profile_act', 'esg_profile_nonce' ); ?>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Họ</label>
					<input type="text" name="last_name" required value="<?php echo esc_attr( $user->last_name ); ?>" class="w-full rounded-lg border border-border-strong bg-surface-card px-3.5 py-2.5 text-body-md">
				</div>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Tên</label>
					<input type="text" name="first_name" required value="<?php echo esc_attr( $user->first_name ); ?>" class="w-full rounded-lg border border-border-strong bg-surface-card px-3.5 py-2.5 text-body-md">
				</div>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Email đăng nhập</label>
					<input type="email" disabled value="<?php echo esc_attr( $user->user_email ); ?>" class="w-full rounded-lg border border-border-subtle bg-mint-canvas px-3.5 py-2.5 text-body-md text-slate-green">
				</div>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Số điện thoại</label>
					<input type="tel" name="phone" value="<?php echo esc_attr( $phone ); ?>" placeholder="0912 345 678" class="w-full rounded-lg border border-border-strong bg-surface-card px-3.5 py-2.5 text-body-md">
				</div>
				<div class="sm:col-span-2">
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Doanh nghiệp / Tổ chức (nếu có)</label>
					<input type="text" name="company" value="<?php echo esc_attr( $company ); ?>" placeholder="VD: Công ty TNHH Xanh Việt Nam" class="w-full rounded-lg border border-border-strong bg-surface-card px-3.5 py-2.5 text-body-md">
				</div>
				<div class="sm:col-span-2 pt-2">
					<button type="submit" class="esg-btn-primary-sm px-7 py-3">Lưu thay đổi hồ sơ</button>
				</div>
			</form>

			<!-- Linked Social Accounts -->
			<div class="mt-8 border-t border-border-subtle pt-6">
				<h3 class="font-title text-title-md text-pine-charcoal">Liên kết tài khoản mạng xã hội</h3>
				<div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
					<div class="flex items-center justify-between rounded-lg border border-border-subtle p-3.5">
						<span class="font-label text-label-md text-pine-charcoal">Google</span>
						<?php if ( $g_id ) : ?>
							<span class="rounded-full bg-eco-pill px-3 py-1 font-label text-label-sm text-on-eco-pill">Đã liên kết</span>
						<?php else : ?>
							<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=esg_oauth_start&provider=google&esg_oauth_nonce=' . rawurlencode( wp_create_nonce( 'esg_oauth_start' ) ) ) ); ?>" class="font-label text-label-sm text-violet-cta hover:underline">Liên kết ngay</a>
						<?php endif; ?>
					</div>
					<div class="flex items-center justify-between rounded-lg border border-border-subtle p-3.5">
						<span class="font-label text-label-md text-pine-charcoal">Facebook</span>
						<?php if ( $fb_id ) : ?>
							<span class="rounded-full bg-eco-pill px-3 py-1 font-label text-label-sm text-on-eco-pill">Đã liên kết</span>
						<?php else : ?>
							<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=esg_oauth_start&provider=facebook&esg_oauth_nonce=' . rawurlencode( wp_create_nonce( 'esg_oauth_start' ) ) ) ); ?>" class="font-label text-label-sm text-violet-cta hover:underline">Liên kết ngay</a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	private static function render_tab_payment( int $uid ): void {
		$pref_ch   = (string) get_user_meta( $uid, 'esg_preferred_online_channel', true ) ?: 'vietqr';
		$ref_bank  = (string) get_user_meta( $uid, 'esg_refund_bank', true );
		$ref_acc   = (string) get_user_meta( $uid, 'esg_refund_acc_no', true );
		$ref_owner = (string) get_user_meta( $uid, 'esg_refund_acc_owner', true );
		$vat_comp  = (string) get_user_meta( $uid, 'esg_vat_company', true ) ?: (string) get_user_meta( $uid, '_billing_vat_company', true );
		$vat_tax   = (string) get_user_meta( $uid, 'esg_vat_tax_id', true ) ?: (string) get_user_meta( $uid, '_billing_vat_tax_id', true );
		$vat_email = (string) get_user_meta( $uid, 'esg_vat_email', true ) ?: (string) get_user_meta( $uid, '_billing_vat_email', true );
		?>
		<div class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<h2 class="font-headline text-headline-md text-pine-charcoal">Ngân hàng &amp; Hình thức thanh toán Online</h2>
			<p class="mt-1 font-body text-body-sm text-slate-green">Chọn phương thức thanh toán trực tuyến ưu tiên khi mua khóa học/tài liệu và cấu hình hóa đơn điện tử VAT</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-6 flex flex-col gap-6 border-t border-border-subtle pt-6">
				<input type="hidden" name="action" value="esg_update_payment_prefs">
				<?php wp_nonce_field( 'esg_payprefs_act', 'esg_payprefs_nonce' ); ?>

				<div>
					<h3 class="font-title text-title-md text-pine-charcoal mb-3">1. Kênh thanh toán Online mặc định</h3>
					<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
						<?php
						$opts = [
							'vietqr' => [ 'VietQR Ngân hàng 24/7', 'Tự động điền STK & số tiền qua VietQR' ],
							'momo'   => [ 'Ví điện tử MoMo', 'Thanh toán nhanh bằng App MoMo' ],
							'vnpay'  => [ 'Cổng VNPay QR / ATM', 'Thẻ ATM nội địa & QR đa ngân hàng' ],
							'card'   => [ 'Thẻ Visa / Mastercard', 'Thanh toán thẻ quốc tế doanh nghiệp & cá nhân' ],
						];
						foreach ( $opts as $k => [ $t, $d ] ) :
							?>
							<label class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer <?php echo ( $pref_ch === $k ) ? 'border-violet-cta bg-lavender-tint/30' : 'border-border-subtle bg-surface-card'; ?>">
								<input type="radio" name="preferred_channel" value="<?php echo esc_attr( $k ); ?>" <?php checked( $pref_ch, $k ); ?> class="mt-1">
								<span>
									<strong class="block font-title text-title-md text-pine-charcoal"><?php echo esc_html( $t ); ?></strong>
									<span class="block font-body text-body-sm text-slate-green mt-0.5"><?php echo esc_html( $d ); ?></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-border-subtle pt-5">
					<h3 class="sm:col-span-3 font-title text-title-md text-pine-charcoal">2. Tài khoản Ngân hàng nhận hoàn tiền (nếu hủy/đổi trả)</h3>
					<div>
						<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Tên ngân hàng</label>
						<input type="text" name="refund_bank" value="<?php echo esc_attr( $ref_bank ); ?>" placeholder="VD: Vietcombank" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-sm">
					</div>
					<div>
						<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Số tài khoản</label>
						<input type="text" name="refund_acc_no" value="<?php echo esc_attr( $ref_acc ); ?>" placeholder="Số tài khoản của bạn" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-sm">
					</div>
					<div>
						<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Tên chủ tài khoản</label>
						<input type="text" name="refund_acc_owner" value="<?php echo esc_attr( $ref_owner ); ?>" placeholder="NGUYEN VAN A" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-sm">
					</div>
				</div>

				<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-border-subtle pt-5">
					<h3 class="sm:col-span-3 font-title text-title-md text-pine-charcoal">3. Thông tin xuất Hóa đơn Điện tử VAT</h3>
					<div>
						<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Tên công ty / đơn vị</label>
						<input type="text" name="vat_company" value="<?php echo esc_attr( $vat_comp ); ?>" placeholder="Công ty TNHH..." class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-sm">
					</div>
					<div>
						<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Mã số thuế (MST)</label>
						<input type="text" name="vat_tax_id" value="<?php echo esc_attr( $vat_tax ); ?>" placeholder="031xxxxxxx" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-sm">
					</div>
					<div>
						<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Email nhận hóa đơn VAT</label>
						<input type="email" name="vat_email" value="<?php echo esc_attr( $vat_email ); ?>" placeholder="ketoan@congty.vn" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-sm">
					</div>
				</div>

				<div>
					<button type="submit" class="esg-btn-primary-sm px-7 py-3">Lưu cài đặt thanh toán &amp; VAT</button>
				</div>
			</form>
		</div>
		<?php
	}

	private static function render_tab_address( int $uid ): void {
		$addr  = (string) get_user_meta( $uid, 'billing_address_1', true );
		$city  = (string) get_user_meta( $uid, 'billing_city', true );
		$phone = (string) get_user_meta( $uid, 'billing_phone', true );
		?>
		<div class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<h2 class="font-headline text-headline-md text-pine-charcoal">Địa chỉ thanh toán &amp; Nhận tài liệu</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-border-subtle pt-6">
				<input type="hidden" name="action" value="esg_update_address">
				<?php wp_nonce_field( 'esg_addr_act', 'esg_addr_nonce' ); ?>
				<div class="sm:col-span-2">
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Địa chỉ chi tiết (Số nhà, Đường, Phường/Xã)</label>
					<input type="text" name="address_1" required value="<?php echo esc_attr( $addr ); ?>" placeholder="VD: Số 123 Đường Lê Lợi, Quận 1" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-md">
				</div>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Tỉnh / Thành phố</label>
					<input type="text" name="city" required value="<?php echo esc_attr( $city ); ?>" placeholder="TP. Hồ Chí Minh / Hà Nội" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-md">
				</div>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Số điện thoại nhận chứng từ</label>
					<input type="tel" name="phone" required value="<?php echo esc_attr( $phone ); ?>" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-md">
				</div>
				<div class="sm:col-span-2">
					<button type="submit" class="esg-btn-primary-sm px-7 py-3">Cập nhật địa chỉ</button>
				</div>
			</form>
		</div>
		<?php
	}

	private static function render_tab_password(): void {
		?>
		<div class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<h2 class="font-headline text-headline-md text-pine-charcoal">Đổi mật khẩu</h2>
			<p class="mt-1 font-body text-body-sm text-slate-green">Để bảo mật tài khoản, không chia sẻ mật khẩu cho bất kỳ ai</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-6 max-w-md flex flex-col gap-4 border-t border-border-subtle pt-6">
				<input type="hidden" name="action" value="esg_change_password">
				<?php wp_nonce_field( 'esg_pw_act', 'esg_pw_nonce' ); ?>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Mật khẩu hiện tại</label>
					<input type="password" name="current_password" required autocomplete="current-password" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-md">
				</div>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Mật khẩu mới (tối thiểu 8 ký tự: chữ hoa, thường, số, ký tự đặc biệt)</label>
					<input type="password" name="new_password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-md">
				</div>
				<div>
					<label class="block font-label text-label-sm text-pine-charcoal mb-1.5">Xác nhận mật khẩu mới</label>
					<input type="password" name="confirm_password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border border-border-strong px-3.5 py-2.5 text-body-md">
				</div>
				<div>
					<button type="submit" class="esg-btn-primary-sm px-7 py-3">Xác nhận đổi mật khẩu</button>
				</div>
			</form>
		</div>
		<?php
	}

	private static function render_tab_courses( array $orders, string $base_url ): void {
		$courses = [];
		foreach ( $orders as $order ) {
			if ( ! in_array( $order->get_status(), [ 'processing', 'completed' ], true ) ) {
				continue;
			}
			foreach ( $order->get_items() as $item ) {
				$product = $item->get_product();
				if ( ! $product ) {
					continue;
				}
				$id = $product->get_id();
				$is_course = has_term( [ 'Dành cho Cá nhân', 'Dành cho Doanh nghiệp' ], 'product_cat', $id )
					|| 0 === strpos( $product->get_slug(), 'khoa-hoc-' );
				if ( $is_course && ! isset( $courses[ $id ] ) ) {
					$courses[ $id ] = [
						'name' => $item->get_name(),
						'url'  => $product->get_permalink(),
					];
				}
			}
		}
		?>
		<section class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<h2 class="font-headline text-headline-md text-pine-charcoal">Khóa học của tôi</h2>
			<p class="mt-2 font-body text-body-sm text-slate-green">Xem các gói học đã kích hoạt và tài liệu học tập của bạn.</p>
			<?php if ( empty( $courses ) ) : ?>
				<div class="mt-6 rounded-xl border border-border-subtle bg-mint-canvas p-8 text-center">
					<p class="font-body text-body-md text-slate-green">Bạn chưa có khóa học hoặc gói học đã kích hoạt.</p>
					<a class="esg-btn-primary-sm mt-4" href="<?php echo esc_url( esg_content_url( 'bang-gia' ) . '#bang-gia' ); ?>">Khám phá gói học</a>
				</div>
			<?php else : ?>
				<div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
					<?php foreach ( $courses as $course ) : ?>
						<article class="flex flex-col justify-between gap-4 rounded-xl border border-border-subtle bg-mint-canvas p-5">
							<div>
								<span class="rounded-full bg-eco-pill px-2.5 py-0.5 font-label text-label-sm text-on-eco-pill">Đã kích hoạt</span>
								<h3 class="mt-3 font-title text-title-md text-pine-charcoal"><?php echo esc_html( $course['name'] ); ?></h3>
							</div>
							<a class="esg-btn-outline-sm w-max" href="<?php echo esc_url( $course['url'] ); ?>">Xem chi tiết gói</a>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<a class="esg-btn-outline-sm mt-6" href="<?php echo esc_url( add_query_arg( 'tab', 'downloads', $base_url ) ); ?>">Mở kho tài liệu học tập</a>
		</section>
		<?php
	}

	private static function render_tab_downloads( array $downloads, string $shop_url, array $orders = [], string $base_url = '' ): void {
		$active_orders = array_filter(
			$orders,
			static fn( $o ) => in_array( $o->get_status(), [ 'processing', 'completed' ], true )
		);
		$orders_url = $base_url ? add_query_arg( 'tab', 'orders', $base_url ) : wc_get_page_permalink( 'myaccount' );
		?>
		<div class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<div class="flex flex-wrap items-center justify-between gap-3">
				<div>
					<span class="inline-flex rounded-full bg-eco-pill px-3 py-0.5 font-label text-label-sm text-on-eco-pill">KHO TÀI LIỆU SỐ &amp; LỘ TRÌNH HỌC</span>
					<h2 class="mt-2 font-headline text-headline-md text-pine-charcoal">Kho Tài Liệu PDF &amp; Khóa Học Của Bạn</h2>
				</div>
				<a href="<?php echo esc_url( $orders_url ); ?>" class="esg-btn-outline-sm">Xem Đơn Mua</a>
			</div>

			<div class="mt-5 rounded-xl border border-border-strong bg-lavender-tint/40 p-4">
				<strong class="block font-title text-title-md text-pine-charcoal">Bước tiếp theo: Truy cập Kho Tài Liệu &amp; Lộ trình học</strong>
				<p class="mt-1 font-body text-body-sm text-slate-green">1. Nhấn <strong>Tải xuống ngay</strong> để lưu Sổ tay PDF &amp; Bảng tính CSV/Excel &rarr; 2. Thực hành đánh giá theo hướng dẫn trong sổ tay &rarr; 3. Truy cập chi tiết gói học hoặc liên hệ chuyên gia nếu cần hỗ trợ.</p>
			</div>

			<?php if ( empty( $downloads ) ) : ?>
				<div class="mt-6 rounded-xl bg-mint-canvas p-8 text-center border border-border-subtle">
					<p class="font-body text-body-md text-slate-green">Bạn chưa có tệp tài liệu PDF nào được kích hoạt. Khi đơn hàng gói ESG hoặc <strong>Bộ ESG Quick-Start Toolkit PDF</strong> được xác nhận thanh toán, liên kết tải sẽ tự động hiển thị tại đây.</p>
					<div class="mt-4 flex flex-wrap justify-center gap-3">
						<a href="<?php echo esc_url( $orders_url ); ?>" class="esg-btn-outline-sm">Kiểm tra Đơn Mua chờ xác nhận</a>
						<a href="<?php echo esc_url( $shop_url ); ?>" class="esg-btn-primary-sm">Xem Cửa hàng Tài liệu</a>
					</div>
				</div>
			<?php else : ?>
				<div class="mt-6 flex flex-col gap-3">
					<?php foreach ( $downloads as $dl ) : ?>
						<?php
						$fname = (string) ( $dl['file']['file'] ?? $dl['download_name'] ?? '' );
						$ext   = strtoupper( pathinfo( parse_url( $fname, PHP_URL_PATH ) ?: $fname, PATHINFO_EXTENSION ) ?: 'PDF' );
						?>
						<div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-border-subtle bg-mint-canvas p-4">
							<div class="min-w-0">
								<div class="flex flex-wrap items-center gap-2">
									<span class="rounded bg-violet-cta px-2 py-0.5 font-label text-label-sm text-on-violet-cta"><?php echo esc_html( $ext ); ?></span>
									<p class="font-title text-title-md text-pine-charcoal"><?php echo esc_html( $dl['download_name'] ?? $dl['product_name'] ); ?></p>
								</div>
								<p class="mt-1 font-body text-body-sm text-slate-green">
									Thuộc gói: <strong><?php echo esc_html( $dl['product_name'] ); ?></strong>
									<?php if ( ! empty( $dl['order_id'] ) ) : ?>
										&bull; Đơn #<?php echo (int) $dl['order_id']; ?>
									<?php endif; ?>
								</p>
							</div>
							<a href="<?php echo esc_url( $dl['download_url'] ); ?>" class="esg-btn-primary-sm shrink-0">
								<span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
								<span>Tải xuống ngay</span>
							</a>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $active_orders ) ) : ?>
				<div class="mt-8 border-t border-border-subtle pt-6">
					<h3 class="font-headline text-title-lg text-pine-charcoal">Lộ trình học &amp; Gói ESG đã kích hoạt</h3>
					<div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
						<?php foreach ( $active_orders as $ao ) : ?>
							<?php foreach ( $ao->get_items() as $item ) : ?>
								<?php
								$prod = $item->get_product();
								$purl = $prod ? get_permalink( $prod->get_id() ) : $shop_url;
								?>
								<div class="rounded-xl border border-border-subtle bg-surface-card p-4 flex flex-col justify-between gap-3">
									<div>
										<span class="rounded-full bg-eco-pill px-2.5 py-0.5 font-label text-label-sm text-on-eco-pill">ĐÃ KÍCH HOẠT &bull; ĐƠN #<?php echo esc_html( $ao->get_order_number() ); ?></span>
										<h4 class="mt-2 font-title text-title-md text-pine-charcoal"><?php echo esc_html( $item->get_name() ); ?></h4>
									</div>
									<a href="<?php echo esc_url( $purl ); ?>" class="esg-btn-outline-sm w-max">Xem nội dung lộ trình &rarr;</a>
								</div>
							<?php endforeach; ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function render_tab_notifications( array $orders ): void {
		?>
		<div class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<h2 class="font-headline text-headline-md text-pine-charcoal">Thông Báo Cập Nhật Đơn Hàng</h2>
			<div class="mt-6 flex flex-col gap-3">
				<?php if ( empty( $orders ) ) : ?>
					<p class="font-body text-body-md text-slate-green">Chưa có thông báo mới nào từ hệ thống.</p>
				<?php else : ?>
					<?php foreach ( array_slice( $orders, 0, 8 ) as $o ) : ?>
						<div class="flex items-start gap-3 rounded-lg border border-border-subtle bg-mint-canvas p-4">
							<span class="material-symbols-outlined text-[20px] text-violet-cta mt-0.5" aria-hidden="true">notifications_active</span>
							<div>
								<p class="font-title text-title-md text-pine-charcoal">Cập nhật đơn #<?php echo esc_html( $o->get_order_number() ); ?> — <?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></p>
								<p class="font-body text-body-sm text-slate-green mt-0.5">Tổng giá trị: <?php echo esc_html( number_format( (float) $o->get_total(), 0, ',', '.' ) ); ?> ₫ &bull; <?php echo esc_html( $o->get_date_modified() ? $o->get_date_modified()->date_i18n( 'd/m/Y H:i' ) : '' ); ?></p>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	private static function render_tab_vouchers( string $shop_url ): void {
		$coupons = get_posts( [
			'post_type'      => 'shop_coupon',
			'post_status'    => 'publish',
			'posts_per_page' => 6,
		] );
		?>
		<div class="rounded-xl border border-border-subtle bg-surface-card p-6 md:p-8 shadow-sm">
			<h2 class="font-headline text-headline-md text-pine-charcoal">Kho Voucher ESG</h2>
			<p class="mt-1 font-body text-body-sm text-slate-green">Nhập mã ưu đãi tại trang Giỏ hàng / Thanh toán để nhận chiết khấu cho SMEs &amp; học viên</p>
			<div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
				<?php if ( empty( $coupons ) ) : ?>
					<div class="md:col-span-2 rounded-xl border border-border-subtle bg-mint-canvas p-6 text-center">
						<p class="font-body text-body-md text-slate-green">Hiện tại Bộ ESG Quick-Start Toolkit PDF đã được trợ giá đặc biệt còn <strong>490.000 ₫</strong> toàn hệ thống.</p>
						<a href="<?php echo esc_url( $shop_url ); ?>" class="mt-4 inline-flex h-10 items-center rounded-full bg-violet-cta px-5 font-label text-label-sm text-on-violet-cta">Mua ngay</a>
					</div>
				<?php else : ?>
					<?php foreach ( $coupons as $cp ) : ?>
						<?php $cobj = new WC_Coupon( $cp->post_title ); ?>
						<div class="flex items-center justify-between gap-3 rounded-xl border border-violet-cta/40 bg-lavender-tint/30 p-4">
							<div>
								<span class="font-display text-title-md text-violet-end"><?php echo esc_html( strtoupper( $cobj->get_code() ) ); ?></span>
								<p class="font-body text-body-sm text-slate-green mt-0.5"><?php echo esc_html( $cp->post_excerpt ?: 'Ưu đãi chương trình đào tạo ESG Community' ); ?></p>
							</div>
							<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="esg-btn-primary-sm shrink-0">Dùng ngay</a>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	// ==================== SECURE FORM & ORDER HANDLERS ====================

	private static function flash_redirect( string $tab, string $msg, string $type = 'success', array $extra_args = [] ): void {
		$tok = wp_generate_password( 16, false, false );
		set_transient( 'esg_acc_flash_' . get_current_user_id() . '_' . $tok, [ 'message' => $msg, 'type' => $type ], 90 );
		$args = array_merge( [ 'tab' => $tab, 'esg_msg' => $tok ], $extra_args );
		$url  = add_query_arg( $args, wc_get_page_permalink( 'myaccount' ) );
		wp_safe_redirect( $url );
		exit;
	}

	private static function consume_flash(): array {
		if ( empty( $_GET['esg_msg'] ) ) {
			return [];
		}
		$tok = sanitize_text_field( wp_unslash( $_GET['esg_msg'] ) );
		$key = 'esg_acc_flash_' . get_current_user_id() . '_' . $tok;
		$val = get_transient( $key );
		if ( is_array( $val ) ) {
			delete_transient( $key );
			return $val;
		}
		return [];
	}

	public static function handle_update_profile(): void {
		if ( ! is_user_logged_in() || empty( $_POST['esg_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_profile_nonce'] ) ), 'esg_profile_act' ) ) {
			wp_die( 'Unauthorized request.', 403 );
		}
		$uid   = get_current_user_id();
		$first = trim( sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) ) );
		$last  = trim( sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) ) );
		$phone = trim( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
		$comp  = trim( sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) ) );

		if ( '' === $first || '' === $last ) {
			self::flash_redirect( 'profile', 'Vui lòng nhập đầy đủ Họ và Tên của bạn.', 'error' );
		}

		if ( '' !== $phone ) {
			$clean_phone = (string) preg_replace( '/[\s.\-()]+/', '', $phone );
			if ( ! preg_match( '/^(0|\+84)[0-9]{8,10}$/', $clean_phone ) && ! preg_match( '/^\+[0-9]{8,15}$/', $clean_phone ) ) {
				self::flash_redirect( 'profile', 'Số điện thoại không đúng định dạng (VD: 0912 345 678 hoặc +84912345678).', 'error' );
			}
			$phone = $clean_phone;
		}

		$updated = wp_update_user( [
			'ID'           => $uid,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $last . ' ' . $first ),
		] );
		if ( is_wp_error( $updated ) ) {
			self::flash_redirect( 'profile', 'Không thể cập nhật hồ sơ lúc này. Vui lòng thử lại.', 'error' );
		}
		update_user_meta( $uid, 'billing_first_name', $first );
		update_user_meta( $uid, 'billing_last_name', $last );
		update_user_meta( $uid, 'billing_phone', $phone );
		update_user_meta( $uid, 'billing_company', $comp );

		self::flash_redirect( 'profile', 'Đã cập nhật hồ sơ cá nhân thành công!' );
	}

	public static function handle_update_payment_prefs(): void {
		if ( ! is_user_logged_in() || empty( $_POST['esg_payprefs_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_payprefs_nonce'] ) ), 'esg_payprefs_act' ) ) {
			wp_die( 'Unauthorized request.', 403 );
		}
		$uid     = get_current_user_id();
		$channel = sanitize_key( wp_unslash( $_POST['preferred_channel'] ?? 'vietqr' ) );
		$channel = in_array( $channel, [ 'vietqr', 'momo', 'vnpay', 'card' ], true ) ? $channel : 'vietqr';

		update_user_meta( $uid, 'esg_preferred_online_channel', $channel );
		update_user_meta( $uid, 'esg_refund_bank', sanitize_text_field( wp_unslash( $_POST['refund_bank'] ?? '' ) ) );
		update_user_meta( $uid, 'esg_refund_acc_no', sanitize_text_field( wp_unslash( $_POST['refund_acc_no'] ?? '' ) ) );
		update_user_meta( $uid, 'esg_refund_acc_owner', sanitize_text_field( wp_unslash( $_POST['refund_acc_owner'] ?? '' ) ) );
		$vat_company = sanitize_text_field( wp_unslash( $_POST['vat_company'] ?? '' ) );
		$vat_tax_id  = preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_POST['vat_tax_id'] ?? '' ) ) );
		$vat_email   = sanitize_email( wp_unslash( $_POST['vat_email'] ?? '' ) );
		// Đồng bộ 2 bộ meta VAT: esg_vat_* (trang Tài khoản) và _billing_vat_* (Checkout / đơn hàng).
		update_user_meta( $uid, 'esg_vat_company', $vat_company );
		update_user_meta( $uid, 'esg_vat_tax_id', $vat_tax_id );
		update_user_meta( $uid, 'esg_vat_email', $vat_email );
		update_user_meta( $uid, '_billing_vat_company', $vat_company );
		update_user_meta( $uid, '_billing_vat_tax_id', $vat_tax_id );
		update_user_meta( $uid, '_billing_vat_email', $vat_email );

		self::flash_redirect( 'payment', 'Đã lưu phương thức thanh toán Online & thông tin xuất hóa đơn VAT!' );
	}

	public static function handle_update_address(): void {
		if ( ! is_user_logged_in() || empty( $_POST['esg_addr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_addr_nonce'] ) ), 'esg_addr_act' ) ) {
			wp_die( 'Unauthorized request.', 403 );
		}
		$uid = get_current_user_id();
		update_user_meta( $uid, 'billing_address_1', sanitize_text_field( wp_unslash( $_POST['address_1'] ?? '' ) ) );
		update_user_meta( $uid, 'billing_city', sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ) );
		update_user_meta( $uid, 'billing_phone', sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
		self::flash_redirect( 'address', 'Đã cập nhật địa chỉ thanh toán thành công!' );
	}

	public static function handle_change_password(): void {
		if ( ! is_user_logged_in() || empty( $_POST['esg_pw_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_pw_nonce'] ) ), 'esg_pw_act' ) ) {
			wp_die( 'Unauthorized request.', 403 );
		}
		$uid  = get_current_user_id();
		$user = get_user_by( 'id', $uid );
		$cur  = (string) wp_unslash( $_POST['current_password'] ?? '' );
		$new  = (string) wp_unslash( $_POST['new_password'] ?? '' );
		$conf = (string) wp_unslash( $_POST['confirm_password'] ?? '' );

		if ( ! $user || ! wp_check_password( $cur, $user->user_pass, $uid ) ) {
			self::flash_redirect( 'password', 'Mật khẩu hiện tại không đúng.', 'error' );
		}
		$pw_check = class_exists( 'ESG_Community_Core' )
			? ESG_Community_Core::validate_strong_password( $new )
			: ( strlen( $new ) >= 8 ? true : new WP_Error( 'weak', 'Mật khẩu mới phải có tối thiểu 8 ký tự.' ) );
		if ( is_wp_error( $pw_check ) ) {
			self::flash_redirect( 'password', $pw_check->get_error_message(), 'error' );
		}
		if ( $new !== $conf ) {
			self::flash_redirect( 'password', 'Mật khẩu xác nhận không khớp.', 'error' );
		}
		wp_set_password( $new, $uid );
		wp_set_auth_cookie( $uid, true, is_ssl() );
		self::flash_redirect( 'password', 'Đã đổi mật khẩu an toàn thành công!' );
	}

	private static function verify_owned_order(): WC_Order {
		$oid = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! is_user_logged_in() || $oid <= 0 || empty( $_POST['esg_order_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_order_nonce'] ) ), 'esg_order_act_' . $oid ) ) {
			wp_die( 'Unauthorized order action.', 403 );
		}
		$order = wc_get_order( $oid );
		if ( ! $order || (int) $order->get_customer_id() !== get_current_user_id() ) {
			wp_die( 'Bạn không có quyền thao tác trên đơn hàng này.', 403 );
		}
		return $order;
	}

	public static function handle_cancel_order(): void {
		$order = self::verify_owned_order();
		if ( ! in_array( $order->get_status(), [ 'pending', 'on-hold' ], true ) ) {
			self::flash_redirect( 'orders', 'Chỉ đơn hàng đang Chờ thanh toán mới có thể hủy trực tuyến.', 'error' );
		}
		$reason = sanitize_text_field( wp_unslash( $_POST['reason'] ?? 'Khách hàng chọn Không mua nữa' ) );
		$order->update_meta_data( '_esg_cancel_reason', $reason );
		$order->update_status( 'cancelled', 'Khách hàng hủy từ Trang Tài Khoản: ' . $reason );
		$order->save();
		self::flash_redirect( 'orders', 'Đã hủy đơn #' . $order->get_order_number() . ' theo yêu cầu của bạn.' );
	}

	public static function handle_confirm_online_payment(): void {
		$order = self::verify_owned_order();
		if ( ! in_array( $order->get_status(), [ 'pending', 'on-hold' ], true ) ) {
			self::flash_redirect( 'orders', 'Đơn hàng này đã được xử lý trước đó.', 'error' );
		}
		$method = (string) $order->get_payment_method();
		$channel = sanitize_key( wp_unslash( $_POST['channel'] ?? '' ) );
		$allowed_by_method = [
			'bacs'                => [ 'bacs' ],
			'esg_online_pay'      => [ 'vietqr' ],
			'esg_ewallet_sandbox' => [ 'momo', 'vnpay', 'card' ],
		];
		if ( isset( $allowed_by_method[ $method ] ) ) {
			if ( ! in_array( $channel, $allowed_by_method[ $method ], true ) ) {
				$channel = $allowed_by_method[ $method ][0];
			}
		} else {
			$channel = in_array( $channel, [ 'vietqr', 'momo', 'vnpay', 'card', 'bacs' ], true ) ? $channel : 'vietqr';
		}
		if ( ! $order->get_meta( '_esg_payment_declared_at', true ) ) {
			$order->update_meta_data( '_esg_online_channel', $channel );
			$order->update_meta_data( '_esg_payment_declared_at', wp_date( 'H:i d/m/Y' ) );
			$order->add_order_note(
				'Khách hàng khai báo đã chuyển khoản qua ' . strtoupper( $channel ) . '. Cần đối soát giao dịch trước khi xác nhận thanh toán.'
			);
			$order->save();
		}
		self::flash_redirect(
			'orders',
			'Đã ghi nhận yêu cầu đối soát cho đơn #' . $order->get_order_number() . '. Tài liệu sẽ được mở khóa sau khi đội ngũ xác nhận giao dịch.',
			'success',
			[ 'payment_check' => '1' ]
		);
	}

	/**
	 * Resolve a payment channel to its WooCommerce gateway and ensure the gateway is enabled & available.
	 *
	 * @return array{gateway:?WC_Payment_Gateway,method_id:string,title:string}
	 */
	private static function resolve_channel_gateway( string $channel ): array {
		$map = [
			'bacs'   => 'bacs',
			'vietqr' => 'esg_online_pay',
			'momo'   => 'esg_ewallet_sandbox',
			'vnpay'  => 'esg_ewallet_sandbox',
			'card'   => 'esg_ewallet_sandbox',
		];
		if ( ! isset( $map[ $channel ] ) || ! function_exists( 'WC' ) ) {
			return [ 'gateway' => null, 'method_id' => '', 'title' => '' ];
		}
		$gw_id    = $map[ $channel ];
		$pg       = WC()->payment_gateways();
		$gateways = $pg ? $pg->payment_gateways() : [];
		$gw       = $gateways[ $gw_id ] ?? null;
		if ( ! $gw instanceof WC_Payment_Gateway || 'yes' !== $gw->enabled || ! $gw->is_available() ) {
			return [ 'gateway' => null, 'method_id' => $gw_id, 'title' => '' ];
		}
		return [ 'gateway' => $gw, 'method_id' => $gw_id, 'title' => (string) $gw->get_title() ];
	}

	public static function handle_switch_order_payment(): void {
		$order = self::verify_owned_order();
		if ( ! in_array( $order->get_status(), [ 'pending', 'on-hold' ], true ) ) {
			self::flash_redirect( 'orders', 'Không thể đổi hình thức thanh toán trên đơn đã xử lý.', 'error' );
		}
		$ch = sanitize_key( wp_unslash( $_POST['channel'] ?? 'vietqr' ) );
		$ch = in_array( $ch, [ 'vietqr', 'momo', 'vnpay', 'card', 'bacs' ], true ) ? $ch : 'vietqr';
		$resolved = self::resolve_channel_gateway( $ch );
		if ( ! $resolved['gateway'] ) {
			self::flash_redirect( 'orders', 'Hình thức thanh toán này hiện không khả dụng. Vui lòng chọn hình thức khác.', 'error' );
		}
		$order->update_meta_data( '_esg_online_channel', $ch );
		$order->set_payment_method( $resolved['method_id'] );
		if ( 'bacs' === $ch ) {
			$order->set_payment_method_title( '' !== $resolved['title'] ? $resolved['title'] : 'Chuyển khoản ngân hàng trực tiếp' );
		} elseif ( 'vietqr' === $ch && '' !== $resolved['title'] ) {
			$order->set_payment_method_title( $resolved['title'] );
		} else {
			$titles = [
				'vietqr' => 'Thanh toán Online VietQR 24/7',
				'momo'   => 'Ví điện tử MoMo Online',
				'vnpay'  => 'Cổng VNPay QR / ATM',
				'card'   => 'Thẻ Quốc Tế Visa / Mastercard',
			];
			$order->set_payment_method_title( $titles[ $ch ] ?? 'Thanh toán Online 24/7' );
		}
		$order->save();
		self::flash_redirect( 'orders', 'Đã cập nhật hình thức thanh toán cho đơn #' . $order->get_order_number() . '.' );
	}

	public static function handle_reorder_order(): void {
		$order = self::verify_owned_order();
		if ( function_exists( 'WC' ) ) {
			if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
				wc_load_cart();
			}
			foreach ( $order->get_items() as $item ) {
				$pid = $item->get_product_id();
				$qty = max( 1, (int) $item->get_quantity() );
				if ( $pid > 0 ) {
					WC()->cart->add_to_cart( $pid, $qty );
				}
			}
		}
		wp_safe_redirect( wc_get_checkout_url() ?: wc_get_cart_url() );
		exit;
	}
}
