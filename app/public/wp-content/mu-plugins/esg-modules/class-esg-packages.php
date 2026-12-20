<?php
/**
 * Complete ESG Community Packages Catalog, Pricing Hub Showcase, CoP Tiers
 * and Single WooCommerce Package Detail View.
 */

defined( 'ABSPATH' ) || exit;

final class ESG_Packages {
	public static function init(): void {
		add_shortcode( 'esg_pricing_showcase', [ self::class, 'shortcode_pricing_showcase' ] );
		add_shortcode( 'esg_cop_showcase', [ self::class, 'shortcode_cop_showcase' ] );

		add_action( 'woocommerce_before_single_product', [ self::class, 'maybe_override_single_product' ], 5 );
		add_filter( 'woocommerce_add_to_cart_redirect', [ self::class, 'maybe_redirect_checkout' ], 20, 2 );
		add_filter( 'woocommerce_get_price_html', [ self::class, 'filter_contact_price_html' ], 20, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_link', [ self::class, 'filter_contact_loop_cta' ], 20, 2 );
		add_filter( 'body_class', [ self::class, 'add_doc_product_body_class' ] );
	}

	public static function filter_contact_price_html( string $price, $product ): string {
		if ( $product instanceof WC_Product && '1' === (string) get_post_meta( $product->get_id(), '_esg_pkg_is_contact', true ) ) {
			return '<span class="amount">Liên hệ tư vấn</span>';
		}
		return $price;
	}

	public static function filter_contact_loop_cta( string $html, $product ): string {
		if ( $product instanceof WC_Product && '1' === (string) get_post_meta( $product->get_id(), '_esg_pkg_is_contact', true ) ) {
			return '<a href="' . esc_url( esg_content_url( 'lien-he' ) ) . '" class="button product_type_contact">Liên hệ tư vấn</a>';
		}
		return $html;
	}

	/**
	 * Render crisp inline SVG UI icons for package cards & detail views without icon-font blocking.
	 */
	private static function svg_icon( string $name, int $size = 18, string $class = '' ): string {
		$cls_attr = '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '';
		$paths    = [
			'chevron_right'     => '<path d="m9 18 6-6-6-6"/>',
			'chevron_left'      => '<path d="m15 18-6-6 6-6"/>',
			'arrow_forward'     => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
			'auto_awesome'      => '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>',
			'menu_book'         => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
			'shopping_bag'      => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
			'add_shopping_cart' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
			'fact_check'        => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
			'folder_zip'        => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/><path d="M12 11v6"/><path d="m9.5 14.5 2.5 2.5 2.5-2.5"/>',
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

	public static function add_doc_product_body_class( array $classes ): array {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$slug = (string) get_post_meta( get_queried_object_id(), '_esg_pkg_slug', true );
			if ( '' !== $slug ) {
				$classes[] = 'esg-doc-single-product';
			}
		}
		return $classes;
	}

	/**
	 * Redirect directly to Checkout when clicking "Đăng ký ngay" with esg_go_checkout=1.
	 */
	public static function maybe_redirect_checkout( string $url, $product = null ): string {
		if ( isset( $_REQUEST['esg_go_checkout'] ) && '1' === (string) $_REQUEST['esg_go_checkout'] && function_exists( 'wc_get_checkout_url' ) ) {
			return wc_get_checkout_url();
		}
		if ( isset( $_REQUEST['esg_go_cart'] ) && '1' === (string) $_REQUEST['esg_go_cart'] && function_exists( 'wc_get_cart_url' ) ) {
			return wc_get_cart_url();
		}
		if ( isset( $_REQUEST['esg_stay'] ) && '1' === (string) $_REQUEST['esg_stay'] ) {
			$ref = wp_get_referer();
			if ( $ref ) {
				return remove_query_arg( [ 'add-to-cart', 'esg_stay' ], $ref );
			}
		}
		return $url;
	}

	/**
	 * Replace standard WC single-product layout with rich ESG package layout when package metadata exists.
	 */
	public static function maybe_override_single_product(): void {
		$pid = get_queried_object_id();
		if ( ! $pid || '' === (string) get_post_meta( $pid, '_esg_pkg_slug', true ) ) {
			return;
		}
		remove_all_actions( 'woocommerce_before_single_product_summary' );
		remove_all_actions( 'woocommerce_single_product_summary' );
		remove_all_actions( 'woocommerce_after_single_product_summary' );
		add_action( 'woocommerce_before_single_product_summary', [ self::class, 'render_single_product_doc_view' ], 5 );
	}

	/**
	 * Fetch published packages grouped by tab key ('enterprise', 'individual', 'cop', 'addon').
	 */
	private static function get_packages_by_group( string $group ): array {
		$posts = get_posts( [
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'meta_key'       => '_esg_pkg_order',
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
			'meta_query'     => [
				[
					'key'   => '_esg_pkg_group',
					'value' => $group,
				],
			],
		] );
		return is_array( $posts ) ? $posts : [];
	}

	private static function find_product_by_slug_meta( string $pkg_slug ): ?WP_Post {
		$found = get_posts( [
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_esg_pkg_slug',
			'meta_value'     => $pkg_slug,
		] );
		return ! empty( $found ) ? $found[0] : null;
	}

	/**
	 * Render 4-column Package Card shared by both Enterprise & Individual tabs.
	 */
	private static function render_pkg_card( WP_Post $post ): string {
		$pid       = $post->ID;
		$product   = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
		$featured  = '1' === (string) get_post_meta( $pid, '_esg_pkg_featured', true );
		$is_cont   = '1' === (string) get_post_meta( $pid, '_esg_pkg_is_contact', true );
		$tagline   = (string) get_post_meta( $pid, '_esg_pkg_tagline', true );
		$unit      = (string) get_post_meta( $pid, '_esg_pkg_unit', true );
		$bullets   = (array) get_post_meta( $pid, '_esg_pkg_card_bullets', true );
		$cta_text  = (string) get_post_meta( $pid, '_esg_pkg_cta_label', true ) ?: ( $is_cont ? 'Tìm Hiểu' : 'Bắt Đầu Ngay' );
		$permalink = get_permalink( $pid );

		if ( $is_cont ) {
			$price_html = '<span class="esg-pkg-price-num">Liên hệ</span>';
		} else {
			$raw_price  = $product ? (int) round( (float) $product->get_price() ) : 0;
			$fmt_price  = number_format( $raw_price, 0, ',', '.' );
			$price_html = '<span class="esg-pkg-price-num tabular-nums">' . esc_html( $fmt_price ) . '</span>'
				. '<span class="esg-pkg-price-unit"> ' . esc_html( $unit ?: 'VND' ) . '</span>';
		}

		$list_html = '';
		foreach ( $bullets as $line ) {
			if ( '' === trim( (string) $line ) ) {
				continue;
			}
			$list_html .= '<li class="esg-pkg-li"><span class="esg-pkg-check" aria-hidden="true">&#10003;</span><span>' . esc_html( (string) $line ) . '</span></li>';
		}

		$card_cls = $featured ? 'esg-pkg-card esg-pkg-featured' : 'esg-pkg-card';
		$badge    = $featured ? '<span class="esg-pkg-popular-badge">PHỔ BIẾN NHẤT</span>' : '';

		ob_start();
		?>
		<article class="<?php echo esc_attr( $card_cls ); ?>">
			<?php if ( ! $featured ) : ?>
				<div class="esg-pkg-topbar" aria-hidden="true"></div>
			<?php endif; ?>
			<div class="esg-pkg-body">
				<div>
					<?php echo $badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<h3 class="esg-pkg-title"><?php echo esc_html( get_the_title( $pid ) ); ?></h3>
					<p class="esg-pkg-sub"><?php echo esc_html( $tagline ); ?></p>
					<div class="esg-pkg-price-row"><?php echo $price_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<ul class="esg-pkg-list"><?php echo $list_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></ul>
				</div>
				<div class="esg-pkg-foot">
					<a href="<?php echo esc_url( $permalink ); ?>" class="esg-pkg-cta">
						<span><?php echo esc_html( $cta_text ); ?></span>
						<?php echo self::svg_icon( 'chevron_right', 18, 'esg-arrow-shift' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</div>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render CoP (Explorer / Practitioner / Partner) 3-card comparison strip.
	 */
	public static function shortcode_cop_showcase(): string {
		$tiers = self::get_packages_by_group( 'cop' );
		if ( empty( $tiers ) ) {
			return '';
		}
		ob_start();
		?>
		<section class="esg-cop-band rounded-2xl bg-cream-warm border border-border-subtle p-6 md:p-10 mt-10 relative overflow-hidden">
			<div class="esg-dot-pattern" aria-hidden="true"></div>
			<div class="relative z-10 text-center max-w-3xl mx-auto">
				<span class="inline-flex items-center gap-1.5 rounded-full bg-lavender-tint px-3.5 py-1 font-label text-label-sm text-on-lavender-tint uppercase tracking-wider">
					ESG Community of Practice (CoP)
				</span>
				<h2 class="mt-3 font-headline text-headline-lg-mobile md:text-headline-md text-pine-charcoal">
					Chọn Gói Thành Viên Đồng Hành Dài Hạn Cho Doanh Nghiệp
				</h2>
				<p class="mt-2 font-body text-body-md text-slate-green">
					Mạng lưới học tập liên tục cùng chuyên gia và cộng đồng doanh nghiệp tiên phong thực hành bền vững tại Việt Nam.
				</p>
			</div>

			<div class="relative z-10 mt-8 grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch">
				<?php foreach ( $tiers as $tier ) : ?>
					<?php
					$tid      = $tier->ID;
					$prod     = function_exists( 'wc_get_product' ) ? wc_get_product( $tid ) : null;
					$feat     = '1' === (string) get_post_meta( $tid, '_esg_pkg_featured', true );
					$tagline  = (string) get_post_meta( $tid, '_esg_pkg_tagline', true );
					$unit     = (string) get_post_meta( $tid, '_esg_pkg_unit', true ) ?: 'VND / năm';
					$saving   = (string) get_post_meta( $tid, '_esg_pkg_saving_note', true );
					$bullets  = (array) get_post_meta( $tid, '_esg_pkg_card_bullets', true );
					$price    = $prod ? number_format( (int) round( (float) $prod->get_price() ), 0, ',', '.' ) : '8.000.000';
					$card_cls = $feat ? 'esg-pkg-card esg-pkg-featured' : 'esg-pkg-card';
					?>
					<article class="<?php echo esc_attr( $card_cls ); ?>">
						<div class="esg-pkg-body">
							<div>
								<?php if ( $feat ) : ?>
									<span class="esg-pkg-popular-badge">ĐƯỢC CHỌN NHIỀU</span>
								<?php endif; ?>
								<h3 class="esg-pkg-title"><?php echo esc_html( get_the_title( $tid ) ); ?></h3>
								<p class="esg-pkg-sub"><?php echo esc_html( $tagline ); ?></p>
								<div class="esg-pkg-price-row">
									<span class="esg-pkg-price-num tabular-nums"><?php echo esc_html( $price ); ?></span>
									<span class="esg-pkg-price-unit"> <?php echo esc_html( $unit ); ?></span>
								</div>
								<?php if ( '' !== $saving ) : ?>
									<p class="mt-2 inline-block rounded-full px-3 py-1 font-label text-label-sm <?php echo $feat ? 'bg-white/20 text-white' : 'bg-lavender-tint text-on-lavender-tint'; ?>">
										<?php echo esc_html( $saving ); ?>
									</p>
								<?php endif; ?>
								<ul class="esg-pkg-list mt-4">
									<?php foreach ( $bullets as $b ) : ?>
										<li class="esg-pkg-li"><span class="esg-pkg-check" aria-hidden="true">&#10003;</span><span><?php echo esc_html( (string) $b ); ?></span></li>
									<?php endforeach; ?>
								</ul>
							</div>
							<div class="esg-pkg-foot flex flex-col gap-2">
								<a href="<?php echo esc_url( add_query_arg( [ 'add-to-cart' => $tid, 'esg_go_checkout' => '1' ], wc_get_checkout_url() ) ); ?>" class="esg-pkg-cta">
									<span>Đăng ký ngay</span>
									<?php echo self::svg_icon( 'chevron_right', 18, 'esg-arrow-shift' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</a>
								<a href="<?php echo esc_url( add_query_arg( [ 'add-to-cart' => $tid, 'esg_go_cart' => '1' ], wc_get_cart_url() ) ); ?>" class="text-center font-label text-label-sm py-1.5 underline <?php echo $feat ? 'text-white' : 'text-violet-cta'; ?>">
									Thêm vào giỏ
								</a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Main 2-tab Pricing Showcase [esg_pricing_showcase context="home|pricing"].
	 */
	public static function shortcode_pricing_showcase( $atts = [] ): string {
		$a       = shortcode_atts( [ 'context' => 'home' ], (array) $atts, 'esg_pricing_showcase' );
		$ent     = self::get_packages_by_group( 'enterprise' );
		$ind     = self::get_packages_by_group( 'individual' );
		$toolkit = self::find_product_by_slug_meta( 'toolkit-pdf' );

		ob_start();
		?>
		<section id="<?php echo ( 'pricing' === $a['context'] ) ? 'bang-gia' : 'san-pham'; ?>" data-esg-tabs class="relative overflow-hidden bg-surface-card py-section-lg">
			<div class="esg-ambient-blob pointer-events-none absolute -top-24 -left-24 h-[380px] w-[380px] rounded-full opacity-25 blur-3xl bg-lavender-tint" aria-hidden="true"></div>
			<div class="esg-ambient-blob esg-ambient-blob--alt pointer-events-none absolute -bottom-24 -right-24 h-[360px] w-[360px] rounded-full opacity-20 blur-3xl bg-lavender-tint" aria-hidden="true"></div>

			<div class="relative z-10 mx-auto max-w-[1280px] px-container-pad">
				<div data-esg-reveal class="mx-auto max-w-3xl text-center">
					<span class="inline-flex items-center gap-1.5 rounded-full bg-lavender-tint px-4 py-1.5 font-label text-label-sm text-on-lavender-tint uppercase">
						<?php echo self::svg_icon( 'auto_awesome', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>Gói Dịch Vụ</span>
					</span>
					<h2 class="mt-4 font-headline text-headline-lg-mobile md:text-headline-lg text-pine-charcoal text-balance">
						Chúng Tôi Cung Cấp
					</h2>
					<p class="mt-3 font-body text-body-md md:text-body-lg text-slate-green text-pretty">
						Giải pháp toàn diện cho cả tổ chức và cá nhân để xây dựng năng lực phát triển bền vững
					</p>

					<!-- Toggle Pill Tabs -->
					<div class="mt-7 inline-flex rounded-full bg-mint-canvas p-1.5 border border-border-strong shadow-sm" role="tablist" aria-label="Phân loại gói giải pháp ESG">
						<button type="button" role="tab" aria-selected="true" data-esg-tab="enterprise">Dành Cho Doanh Nghiệp</button>
						<button type="button" role="tab" aria-selected="false" data-esg-tab="individual">Dành Cho Cá Nhân</button>
					</div>
				</div>

				<!-- Panel 1: Enterprise (4 Cards: Gói A, Gói B, Gói C, Gói P) -->
				<div data-esg-panel="enterprise" class="esg-tab-panel mt-10 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
					<?php foreach ( $ent as $p ) : ?>
						<?php echo self::render_pkg_card( $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>

				<!-- Panel 2: Individual (4 Cards: Gói A, Gói B, Gói C, Gói C+) -->
				<div data-esg-panel="individual" hidden class="esg-tab-panel mt-10 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6 items-stretch">
					<?php foreach ( $ind as $p ) : ?>
						<?php echo self::render_pkg_card( $p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>

				<?php if ( $toolkit instanceof WP_Post ) : ?>
					<div data-esg-reveal class="mt-10 rounded-2xl border border-border-strong bg-gradient-to-r from-[#FAF5FF] via-[#FFFFFF] to-[#F3E8FF] p-6 md:p-7 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
						<div class="flex items-start gap-4">
							<span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-violet-cta text-white shadow-sm">
								<?php echo self::svg_icon( 'menu_book', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</span>
							<div>
								<div class="flex flex-wrap items-center gap-2">
									<span class="rounded-full bg-lavender-tint px-3 py-0.5 font-label text-label-sm text-on-lavender-tint">TÀI LIỆU SỐ TẢI NGAY</span>
									<strong class="font-title text-title-md text-violet-cta tabular-nums">490.000 VND</strong>
								</div>
								<h3 class="mt-1 font-headline text-title-lg text-pine-charcoal"><?php echo esc_html( get_the_title( $toolkit->ID ) ); ?></h3>
								<p class="mt-0.5 font-body text-body-sm text-slate-green">Sổ tay hướng dẫn thực hành phát triển bền vững PDF + Bộ 40 tiêu chí tự đánh giá &amp; Bảng tính theo dõi phát thải CSV/Excel cho doanh nghiệp.</p>
							</div>
						</div>
						<div class="flex flex-wrap items-center gap-3 shrink-0">
							<a href="<?php echo esc_url( get_permalink( $toolkit->ID ) ); ?>" class="esg-btn-outline-sm">Xem chi tiết</a>
							<a href="<?php echo esc_url( add_query_arg( [ 'add-to-cart' => $toolkit->ID, 'esg_go_cart' => '1' ], wc_get_cart_url() ) ); ?>" class="esg-btn-outline-sm">Thêm vào giỏ</a>
							<a href="<?php echo esc_url( add_query_arg( [ 'add-to-cart' => $toolkit->ID, 'esg_go_checkout' => '1' ], wc_get_checkout_url() ) ); ?>" class="esg-btn-primary-sm">Đăng ký ngay &rarr;</a>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Full Single Product View for any package on WordPress / WooCommerce.
	 */
	public static function render_single_product_doc_view(): void {
		$pid     = get_queried_object_id();
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
		if ( ! $product ) {
			return;
		}

		$slug       = (string) get_post_meta( $pid, '_esg_pkg_slug', true );
		$group      = (string) get_post_meta( $pid, '_esg_pkg_group', true );
		$tag_label  = (string) get_post_meta( $pid, '_esg_pkg_tag', true ) ?: ( 'individual' === $group ? 'CÁ NHÂN' : 'DOANH NGHIỆP' );
		$tagline    = (string) get_post_meta( $pid, '_esg_pkg_tagline', true );
		$intro      = (array) get_post_meta( $pid, '_esg_pkg_intro', true );
		$unit       = (string) get_post_meta( $pid, '_esg_pkg_unit', true ) ?: 'VND';
		$is_contact = '1' === (string) get_post_meta( $pid, '_esg_pkg_is_contact', true );
		$courses    = (array) get_post_meta( $pid, '_esg_pkg_courses', true );
		$quickscans = (array) get_post_meta( $pid, '_esg_pkg_quickscans', true );
		$toolkits   = (array) get_post_meta( $pid, '_esg_pkg_toolkits', true );
		$addons     = (array) get_post_meta( $pid, '_esg_pkg_addons', true );
		$contents   = (array) get_post_meta( $pid, '_esg_pkg_contents', true );
		$outcomes   = (array) get_post_meta( $pid, '_esg_pkg_outcomes', true );
		$audience   = (array) get_post_meta( $pid, '_esg_pkg_audience', true );
		$note_title = (string) get_post_meta( $pid, '_esg_pkg_note_title', true );
		$notes      = (array) get_post_meta( $pid, '_esg_pkg_notes', true );

		$back_url    = esg_content_url( 'bang-gia' );
		$contact_url = add_query_arg( 'pkg', $slug, esg_content_url( 'lien-he' ) );
		$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/gio-hang/' );
		$add_cart    = add_query_arg( [ 'add-to-cart' => $pid, 'esg_go_cart' => '1' ], $cart_url );
		$buy_url     = add_query_arg( [ 'add-to-cart' => $pid, 'esg_go_checkout' => '1' ], wc_get_checkout_url() );
		$email       = class_exists( 'ESG_Channels' ) ? ESG_Channels::get( 'email' ) : 'hello@esgcommunity.vn';

		$raw_price = (int) round( (float) $product->get_price() );
		$fmt_price = number_format( $raw_price, 0, ',', '.' );
		$cart_cnt  = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
		?>
		<div class="stitch-wp-wrap bg-surface-card relative overflow-hidden">
			<div class="esg-doc-hero-dots" aria-hidden="true"></div>
			<div class="relative z-10 mx-auto max-w-[1200px] px-container-pad py-10 md:py-14">

				<!-- Back Breadcrumb -->
				<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
					<a href="<?php echo esc_url( $back_url ); ?>" class="inline-flex items-center gap-2.5 group">
						<span class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-border-strong bg-lavender-tint/60 text-violet-cta transition-transform group-hover:-translate-x-1">
							<?php echo self::svg_icon( 'chevron_left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<span class="font-label text-label-sm uppercase tracking-wider text-violet-cta"><?php echo esc_html( $tag_label ); ?></span>
					</a>
					<div class="flex flex-wrap items-center gap-4">
						<?php if ( $cart_cnt > 0 ) : ?>
							<a href="<?php echo esc_url( $cart_url ); ?>" class="inline-flex items-center gap-1.5 rounded-full bg-lavender-tint px-3.5 py-1 font-label text-label-sm text-on-lavender-tint">
								<?php echo self::svg_icon( 'shopping_bag', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>Giỏ hàng (<?php echo (int) $cart_cnt; ?>)</span>
							</a>
						<?php endif; ?>
						<a href="<?php echo esc_url( esg_content_url( 'bang-gia' ) ); ?>" class="font-label text-label-sm text-slate-green hover:text-violet-cta">
							So sánh tất cả các gói &rarr;
						</a>
					</div>
				</div>

				<!-- Top Split Section (Left Intro + Right Sticky Price Card) -->
				<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start pb-10 border-b border-border-subtle">
					<div class="lg:col-span-8">
						<h1 class="font-display text-display-lg-mobile md:text-[42px] font-bold leading-[1.18] text-pine-charcoal text-balance">
							<?php echo esc_html( get_the_title( $pid ) ); ?>
						</h1>
						<?php if ( '' !== $tagline ) : ?>
							<p class="mt-4 font-title text-title-lg text-slate-green text-pretty"><?php echo esc_html( $tagline ); ?></p>
						<?php endif; ?>
						<div class="mt-6 flex flex-col gap-4 font-body text-body-md md:text-body-lg text-pine-charcoal/90 leading-relaxed max-w-prose">
							<?php foreach ( $intro as $para ) : ?>
								<p><?php echo esc_html( (string) $para ); ?></p>
							<?php endforeach; ?>
						</div>
					</div>

					<aside class="lg:col-span-4 lg:sticky lg:top-24 rounded-2xl border border-border-strong bg-surface-card p-7 shadow-md">
						<p class="font-label text-label-sm uppercase tracking-wider text-slate-green/70">
							<?php echo $is_contact ? 'HÌNH THỨC' : 'CHI PHÍ'; ?>
						</p>
						<div class="mt-2 flex flex-wrap items-baseline gap-2">
							<?php if ( $is_contact ) : ?>
								<span class="font-display text-[30px] font-bold text-violet-cta">Liên hệ tư vấn</span>
							<?php else : ?>
								<span class="font-display text-[32px] font-bold text-pine-charcoal tabular-nums"><?php echo esc_html( $fmt_price ); ?></span>
								<span class="font-label text-label-sm text-slate-green"><?php echo esc_html( $unit ); ?></span>
							<?php endif; ?>
						</div>

						<?php if ( $cart_cnt > 0 && ! $is_contact ) : ?>
							<p class="mt-2 rounded-lg bg-lavender-tint/70 px-3 py-1.5 font-label text-label-sm text-on-lavender-tint">
								Đang có <?php echo (int) $cart_cnt; ?> mục trong giỏ hàng —
								<a href="<?php echo esc_url( $cart_url ); ?>" class="font-semibold text-violet-cta underline">Xem giỏ hàng &rarr;</a>
							</p>
						<?php endif; ?>

						<div class="mt-5 flex flex-col gap-2.5">
							<?php if ( $is_contact ) : ?>
								<a href="<?php echo esc_url( $contact_url ); ?>" class="esg-auth-submit w-full justify-center">
									<span>Tìm hiểu &amp; Đăng ký tư vấn</span>
									<?php echo self::svg_icon( 'arrow_forward', 18, 'ml-1.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</a>
							<?php else : ?>
								<a href="<?php echo esc_url( $buy_url ); ?>" class="esg-auth-submit w-full justify-center">
									<span>Đăng ký ngay</span>
									<?php echo self::svg_icon( 'arrow_forward', 18, 'ml-1.5' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</a>
								<a href="<?php echo esc_url( $add_cart ); ?>" class="esg-btn-outline-sm w-full justify-center">
									<?php echo self::svg_icon( 'add_shopping_cart', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<span>Thêm vào giỏ</span>
								</a>
								<p class="mt-1 font-body text-xs text-slate-green">
									Thanh toán Online qua VietQR 24/7 hoặc Chuyển khoản ngân hàng &bull; Hỗ trợ xuất Hóa đơn VAT &bull; Mở khóa Kho Tài Liệu PDF ngay sau xác nhận.
								</p>
							<?php endif; ?>
						</div>

						<div class="mt-6 pt-5 border-t border-border-subtle">
							<p class="font-title text-title-md text-pine-charcoal">Cần hỗ trợ tư vấn?</p>
							<p class="mt-1 font-body text-body-sm text-slate-green">
								Đội ngũ ESG Community luôn sẵn sàng đồng hành giải đáp mọi thắc mắc về lộ trình phù hợp.
							</p>
							<p class="mt-3">
								<a href="mailto:<?php echo esc_attr( $email ); ?>" class="font-semibold text-violet-cta hover:underline"><?php echo esc_html( $email ); ?></a>
							</p>
							<?php if ( class_exists( 'ESG_Channels' ) ) : ?>
								<div class="mt-3"><?php echo ESG_Channels::render_social_icons( 'compact' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
							<?php endif; ?>
						</div>
					</aside>
				</div>

				<!-- Middle Cards: Khóa học trong gói / Quick Scan / Toolkit / Có thể bạn quan tâm -->
				<?php if ( ! empty( $courses ) ) : ?>
					<section class="py-8 border-b border-border-subtle">
						<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80 mb-5">KHÓA HỌC TRONG GÓI</h2>
						<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
							<?php foreach ( $courses as $c ) : ?>
								<article class="rounded-xl border border-border-subtle bg-mint-canvas p-5 shadow-sm flex flex-col justify-between gap-3">
									<div>
										<span class="inline-block rounded-full bg-lavender-tint px-3 py-0.5 font-label text-label-sm text-on-lavender-tint"><?php echo esc_html( $c['badge'] ?? 'Học trực tuyến' ); ?></span>
										<h3 class="mt-3 font-title text-title-md text-pine-charcoal"><?php echo esc_html( $c['title'] ?? '' ); ?></h3>
										<p class="mt-1.5 font-body text-body-sm text-slate-green"><?php echo esc_html( $c['excerpt'] ?? '' ); ?></p>
									</div>
									<p class="pt-3 border-t border-border-subtle font-label text-label-sm text-violet-cta">
										<?php echo esc_html( ( $c['lessons'] ?? '' ) . ( ! empty( $c['duration'] ) ? ' · ' . $c['duration'] : '' ) ); ?>
									</p>
								</article>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $quickscans ) ) : ?>
					<section class="py-8 border-b border-border-subtle">
						<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80 mb-5">QUICK SCAN TRONG GÓI</h2>
						<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
							<?php foreach ( $quickscans as $qs ) : ?>
								<div class="rounded-xl border border-border-subtle bg-surface-card p-5 flex items-center justify-between gap-3 shadow-sm">
									<div class="flex items-center gap-3 min-w-0">
										<span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-lavender-tint text-violet-cta">
											<?php echo self::svg_icon( 'fact_check', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</span>
										<span class="font-title text-title-md text-pine-charcoal truncate"><?php echo esc_html( (string) $qs ); ?></span>
									</div>
									<span class="shrink-0 rounded-full bg-lavender-tint/70 px-3 py-1 font-label text-label-sm text-on-lavender-tint">Đã gồm</span>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $toolkits ) ) : ?>
					<section class="py-8 border-b border-border-subtle">
						<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80 mb-5">TOOLKIT THỰC HÀNH TRONG GÓI</h2>
						<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
							<?php foreach ( $toolkits as $tk ) : ?>
								<div class="rounded-xl border border-border-subtle bg-surface-card p-5 flex items-center justify-between gap-3 shadow-sm">
									<div class="flex items-center gap-3 min-w-0">
										<span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-lavender-tint text-violet-cta">
											<?php echo self::svg_icon( 'folder_zip', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</span>
										<span class="font-title text-title-md text-pine-charcoal"><?php echo esc_html( (string) $tk ); ?></span>
									</div>
									<span class="shrink-0 rounded-full bg-lavender-tint/70 px-3 py-1 font-label text-label-sm text-on-lavender-tint">Kèm biểu mẫu</span>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php if ( ! empty( $addons ) ) : ?>
					<section class="py-8 border-b border-border-subtle">
						<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80">CÓ THỂ BẠN QUAN TÂM</h2>
						<p class="mt-1 font-body text-body-sm text-slate-green mb-5">Các học phần / công cụ mở rộng thuộc gói nâng cao — bạn có thể thêm lẻ và thanh toán cùng lúc.</p>
						<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
							<?php foreach ( $addons as $ad ) : ?>
								<?php
								$addon_post = self::find_product_by_slug_meta( (string) ( $ad['product_slug'] ?? '' ) );
								$addon_url  = $addon_post ? add_query_arg( [ 'add-to-cart' => $addon_post->ID, 'esg_stay' => '1' ], $product->get_permalink() ) : esg_content_url( 'san-pham' );
								?>
								<div class="rounded-xl border border-dashed border-border-strong bg-mint-canvas p-5 flex flex-col justify-between gap-4">
									<div>
										<span class="font-label text-label-sm text-violet-cta">+<?php echo esc_html( $ad['price_label'] ?? '' ); ?></span>
										<h3 class="mt-1 font-title text-title-md text-pine-charcoal"><?php echo esc_html( $ad['title'] ?? '' ); ?></h3>
									</div>
									<div>
										<a href="<?php echo esc_url( $addon_url ); ?>" class="esg-btn-outline-sm">+ Thêm vào đơn</a>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<!-- Bottom 2-Col Details matching Screenshot #4 -->
				<div class="grid grid-cols-1 lg:grid-cols-12 gap-10 pt-10">
					<div class="lg:col-span-7 flex flex-col gap-10">
						<?php if ( ! empty( $contents ) ) : ?>
							<div>
								<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80 mb-4">
									<?php echo ( 'individual' === $group ) ? 'NỘI DUNG GÓI HỌC' : 'NỘI DUNG BAO GỒM'; ?>
								</h2>
								<div class="divide-y divide-border-subtle border-t border-b border-border-subtle">
									<?php foreach ( $contents as $item ) : ?>
										<div class="flex items-start gap-3.5 py-4">
											<span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-lavender-tint text-violet-cta font-bold text-xs" aria-hidden="true">&#10003;</span>
											<span class="font-body text-body-md text-pine-charcoal"><?php echo esc_html( (string) $item ); ?></span>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $outcomes ) ) : ?>
							<div>
								<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80 mb-4">KẾT QUẢ ĐẠT ĐƯỢC</h2>
								<ul class="list-none m-0 p-0 flex flex-col gap-3.5">
									<?php foreach ( $outcomes as $out ) : ?>
										<li class="flex items-start gap-3.5">
											<span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-violet-cta/50 text-violet-cta text-xs" aria-hidden="true">&#10003;</span>
											<span class="font-body text-body-md text-pine-charcoal"><?php echo esc_html( (string) $out ); ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>

					<div class="lg:col-span-5 flex flex-col gap-6">
						<?php if ( ! empty( $audience ) ) : ?>
							<div class="rounded-2xl border border-border-subtle bg-mint-canvas p-6 md:p-7">
								<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80 mb-4">ĐỐI TƯỢNG PHÙ HỢP</h2>
								<ul class="list-disc pl-5 m-0 space-y-2.5 font-body text-body-md text-pine-charcoal">
									<?php foreach ( $audience as $aud ) : ?>
										<li><?php echo esc_html( (string) $aud ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $notes ) ) : ?>
							<div class="rounded-2xl border border-border-strong bg-lavender-tint/40 p-6 md:p-7">
								<h2 class="font-label text-label-md uppercase tracking-wider text-violet-cta mb-3">
									<?php echo esc_html( $note_title ?: 'THÔNG TIN MỞ RỘNG' ); ?>
								</h2>
								<ul class="list-disc pl-5 m-0 space-y-2 font-body text-body-sm text-pine-charcoal">
									<?php foreach ( $notes as $nt ) : ?>
										<li><?php echo esc_html( (string) $nt ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<?php
				if ( class_exists( 'ESG_Mentors' ) ) {
					echo ESG_Mentors::render_package_mentors_section( $slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>

				<?php if ( 'org-c' === $slug ) : ?>
					<?php echo self::shortcode_cop_showcase(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endif; ?>

			</div>
		</div>
		<?php
	}
}
