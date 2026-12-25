<?php
/**
 * Plugin Name: ESG Community Core & Security
 * Description: Hardening bảo mật đa lớp, xử lý form tư vấn B2B (CPT + Nonce + Rate Limit), Blog hub động và tối ưu frontend cho ESG Community.
 * Version: 1.0.0
 * Author: ESG Community Engineering
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

// Block XML-RPC completely (including system.listMethods / system.multicall) on LiteSpeed/Apache/Nginx.
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	header( 'Content-Type: text/plain; charset=UTF-8' );
	exit( 'XML-RPC disabled.' );
}

final class ESG_Community_Core {
	private const INQUIRY_CPT        = 'esg_inquiry';
	private const INQUIRY_NONCE_ACT  = 'esg_inquiry_submit';
	private const INQUIRY_NONCE_NAME = 'esg_inquiry_nonce';
	private const INQUIRY_ACTION     = 'esg_submit_inquiry';
	private static bool $portal_captcha_verified = false;
	private static array $image_size_cache       = [];

	public static function init(): void {
		// 1. Security Hardening
		add_action( 'init', [ self::class, 'strip_php_header' ], 1 );
		add_action( 'send_headers', [ self::class, 'send_security_headers' ] );
		add_filter( 'wp_headers', [ self::class, 'filter_wp_headers' ] );

		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		add_filter( 'the_generator', '__return_empty_string', 99 );
		add_action( 'init', [ self::class, 'remove_wc_generator' ], 20 );

		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', [ self::class, 'disable_xmlrpc_pingback' ] );
		add_filter( 'authenticate', [ self::class, 'check_wp_login_captcha' ], 25, 3 );
		add_filter( 'authenticate', [ self::class, 'check_wp_login_rate_limit' ], 99, 3 );
		add_action( 'wp_login_failed', [ self::class, 'record_wp_login_failure' ], 10, 2 );
		add_action( 'wp_login', [ self::class, 'clear_wp_login_rate_limit' ], 10, 2 );
		add_action( 'login_form', [ self::class, 'render_wp_login_captcha' ] );
		add_action( 'lostpassword_form', [ self::class, 'render_wp_lostpassword_captcha' ] );
		add_action( 'lostpassword_post', [ self::class, 'verify_wp_lostpassword_captcha' ] );
		add_action( 'register_form', [ self::class, 'render_wp_register_captcha' ] );
		add_filter( 'registration_errors', [ self::class, 'verify_wp_registration_security' ], 10, 3 );
		add_action( 'validate_password_reset', [ self::class, 'enforce_strong_password_reset' ], 10, 2 );
		add_action( 'user_profile_update_errors', [ self::class, 'enforce_strong_password_profile' ], 10, 3 );
		add_action( 'woocommerce_login_form', [ self::class, 'render_wc_login_captcha' ] );
		add_filter( 'woocommerce_process_login_errors', [ self::class, 'verify_wc_login_security' ], 10, 3 );
		add_action( 'woocommerce_register_form', [ self::class, 'render_wc_register_captcha' ] );
		add_filter( 'woocommerce_registration_errors', [ self::class, 'verify_wc_registration_security' ], 10, 3 );
		add_action( 'woocommerce_save_account_details_errors', [ self::class, 'enforce_strong_password_wc_account' ], 10, 2 );
		add_filter( 'rest_authentication_errors', [ self::class, 'block_public_user_enum' ], 20 );
		add_action( 'template_redirect', [ self::class, 'block_author_query_enum' ], 1 );

		// 2. Frontend Fonts, Image Speed, URL Portability & Interactive UI
		add_filter( 'wp_resource_hints', [ self::class, 'add_font_preconnect' ], 10, 2 );
		add_action( 'wp_head', [ self::class, 'output_motion_head_script' ], 1 );
		add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue_frontend_assets' ], 20 );
		add_filter( 'style_loader_tag', [ self::class, 'optimize_style_loader_tag' ], 20, 4 );
		add_filter( 'the_content', [ self::class, 'optimize_content_images' ], 30 );
		add_filter( 'the_content', [ self::class, 'rewrite_legacy_local_urls' ], 35 );
		add_filter( 'wp_get_attachment_url', [ self::class, 'rewrite_legacy_local_urls' ], 20 );
		add_filter( 'woocommerce_product_file_download_path', [ self::class, 'rewrite_legacy_local_urls' ], 20 );

		// 3. Consultation CPT & Secure Form Handler
		add_action( 'init', [ self::class, 'register_inquiry_cpt' ] );
		add_action( 'admin_post_nopriv_' . self::INQUIRY_ACTION, [ self::class, 'handle_inquiry_submit' ] );
		add_action( 'admin_post_' . self::INQUIRY_ACTION, [ self::class, 'handle_inquiry_submit' ] );
		add_filter( 'manage_' . self::INQUIRY_CPT . '_posts_columns', [ self::class, 'inquiry_admin_columns' ] );
		add_action( 'manage_' . self::INQUIRY_CPT . '_posts_custom_column', [ self::class, 'inquiry_admin_column_content' ], 10, 2 );
		add_action( 'add_meta_boxes', [ self::class, 'register_inquiry_metabox' ] );

		// 4. Shortcodes, Search Optimization & Theme Footer Filter
		add_action( 'pre_get_posts', [ self::class, 'optimize_site_search' ] );
		add_shortcode( 'esg_contact_form', [ self::class, 'render_contact_form_shortcode' ] );
		add_shortcode( 'esg_blog_hub', [ self::class, 'render_blog_hub_shortcode' ] );
		add_shortcode( 'esg_home_blog_preview', [ self::class, 'render_home_blog_preview_shortcode' ] );
		add_filter( 'the_content', [ self::class, 'enhance_single_post_prose' ], 20 );
		add_filter( 'blocksy:header:rows-render', [ self::class, 'render_doc_custom_header' ], 10, 3 );
		add_filter( 'woocommerce_add_to_cart_fragments', [ self::class, 'filter_header_cart_fragments' ] );
		add_filter( 'blocksy:footer:copyright:default-value', [ self::class, 'filter_footer_copyright' ] );
		add_action( 'blocksy:footer:before', [ self::class, 'render_doc_footer_showcase' ] );
		add_action( 'wp_footer', [ self::class, 'render_floating_contact_dock' ], 25 );

		// Disable public comment forms across posts/pages.
		add_filter( 'comments_open', '__return_false', 20 );
		add_filter( 'pings_open', '__return_false', 20 );
		add_filter( 'comments_array', '__return_empty_array', 20 );
		add_filter( 'theme_mod_single_blog_post_has_comments', static fn(): string => 'no', 20 );
	}

	/**
	 * Render crisp inline SVG UI icons for header/footer without blocking on external icon fonts.
	 */
	private static function get_ui_svg( string $name, int $size = 18, string $class = '' ): string {
		$cls_attr = '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '';
		$paths    = [
			'chevron_down' => '<path d="m6 9 6 6 6-6"/>',
			'person'       => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
			'graduation'   => '<path d="m2 10 10-5 10 5-10 5L2 10Z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/><path d="M22 10v6"/>',
			'log_out'      => '<path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
			'shopping_bag' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
			'search'       => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
			'menu'         => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
			'mail'         => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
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
	 * Refresh header WooCommerce cart badge via AJAX cart fragments.
	 */
	public static function filter_header_cart_fragments( array $fragments ): array {
		$count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
		$fragments['[data-esg-cart-badge]'] = '<span class="esg-hdr-cart-badge" data-esg-cart-badge>' . $count . '</span>';
		return $fragments;
	}

	/**
	 * Render scalloped white wave SVG below sticky header.
	 */
	private static function get_header_wave_html(): string {
		$d = 'M0 0 H1440 V4 ';
		// Left-to-right quadratic scallops downward across 1440px width
		$pts = '';
		for ( $x = 0; $x < 1440; $x += 60 ) {
			$cx   = $x + 30;
			$nx   = $x + 60;
			$pts .= "Q{$cx} 16 {$nx} 4 ";
		}
		$d = 'M0 4 ' . $pts . 'V0 H0 Z';
		return '<div class="esg-header-wave" aria-hidden="true">'
			. '<svg viewBox="0 0 1440 16" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">'
			. '<path d="' . $d . '" fill="#FFFFFF"></path>'
			. '</svg></div>';
	}

	/** Trim whitespace and scope front-end site search to public content types. */
	public static function optimize_site_search( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}
		$term = trim( (string) $query->get( 's' ) );
		$query->set( 's', $term );
		if ( ! $query->get( 'post_type' ) ) {
			$types = [ 'post', 'page' ];
			if ( post_type_exists( 'product' ) ) {
				$types[] = 'product';
			}
			$query->set( 'post_type', $types );
		}
		if ( ! $query->get( 'posts_per_page' ) ) {
			$query->set( 'posts_per_page', 12 );
		}
	}

	/** Render the header search button and its expandable form. */
	private static function render_header_search( string $device, string $home_url, string $search_val ): void {
		$panel_id    = 'esg-header-search-panel-' . $device;
		$input_id    = 'esg-header-search-input-' . $device;
		$suggestions = [ 'ESG', 'Khóa học', 'Toolkit', 'Báo cáo bền vững' ];
		?>
		<div class="esg-header-search" data-esg-header-search>
			<button type="button" class="esg-header-search-trigger" data-esg-search-toggle aria-label="Mở tìm kiếm" aria-expanded="false" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
				<?php echo self::get_ui_svg( 'search', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<div id="<?php echo esc_attr( $panel_id ); ?>" class="esg-header-search-panel" hidden>
				<form role="search" method="get" action="<?php echo esc_url( $home_url ); ?>" class="esg-header-search-form">
					<div class="esg-header-search-heading">
						<label for="<?php echo esc_attr( $input_id ); ?>">Tìm kiếm</label>
						<button type="button" class="esg-header-search-close" data-esg-search-close aria-label="Đóng tìm kiếm">&times;</button>
					</div>
					<div class="esg-header-search-fields">
						<div class="esg-header-search-input-wrap">
							<?php echo self::get_ui_svg( 'search', 18, 'esg-header-search-icon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<input id="<?php echo esc_attr( $input_id ); ?>" type="search" name="s" value="<?php echo esc_attr( $search_val ); ?>" placeholder="Tìm bài viết, gói ESG..." enterkeyhint="search" autocomplete="off">
							<button type="button" class="esg-header-search-clear" data-esg-search-clear aria-label="Xóa từ khóa"<?php echo '' === $search_val ? ' hidden' : ''; ?>>&times;</button>
						</div>
						<button type="submit" class="esg-header-search-submit">Tìm</button>
					</div>
					<div class="esg-header-search-hints" aria-label="Gợi ý tìm kiếm">
						<span>Gợi ý:</span>
						<?php foreach ( $suggestions as $keyword ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 's', $keyword, $home_url ) ); ?>" class="esg-header-search-chip"><?php echo esc_html( $keyword ); ?></a>
						<?php endforeach; ?>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the account control for the desktop or mobile header.
	 */
	private static function render_header_account( string $device, string $login_url, string $acct_url, string $home_url, bool $is_acct ): void {
		if ( ! is_user_logged_in() ) :
			?>
			<a href="<?php echo esc_url( $login_url ); ?>" class="esg-hdr-cart<?php echo $is_acct ? ' is-active' : ''; ?>" aria-label="Đăng nhập hoặc đăng ký" title="Đăng nhập hoặc đăng ký">
				<?php echo self::get_ui_svg( 'person', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
			<?php
			return;
		endif;

		$user      = wp_get_current_user();
		$full_name = trim( $user->last_name . ' ' . $user->first_name ) ?: $user->display_name;
		$initials  = mb_substr( $user->last_name ?: ( $user->first_name ?: $full_name ), 0, 1 );
		if ( $user->last_name && $user->first_name ) {
			$initials .= mb_substr( $user->first_name, 0, 1 );
		}
		self::render_header_member_account( $device, $full_name, mb_strtoupper( $initials ), $user->user_email, $acct_url, wp_logout_url( $home_url ), $is_acct );
	}

	private static function render_header_member_account( string $device, string $full_name, string $initials, string $email, string $acct_url, string $logout_url, bool $is_acct ): void {
		$panel_id   = 'esg-account-panel-' . $device;
		$profile    = add_query_arg( 'tab', 'profile', $acct_url );
		$courses    = add_query_arg( 'tab', 'courses', $acct_url );
		?>
		<div class="esg-hdr-account" data-esg-account>
			<button type="button" class="esg-hdr-account-trigger<?php echo $is_acct ? ' is-active' : ''; ?>" data-esg-account-toggle aria-label="Mở menu tài khoản" aria-expanded="false" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
				<span class="esg-hdr-account-avatar" aria-hidden="true"><?php echo esc_html( $initials ); ?></span>
				<?php echo self::get_ui_svg( 'chevron_down', 16, 'esg-hdr-account-chevron' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<nav id="<?php echo esc_attr( $panel_id ); ?>" class="esg-hdr-account-panel" aria-label="Tài khoản của bạn" hidden>
				<div class="esg-hdr-account-info">
					<strong><?php echo esc_html( $full_name ); ?></strong>
					<span><?php echo esc_html( $email ); ?></span>
				</div>
				<a href="<?php echo esc_url( $profile ); ?>" class="esg-hdr-account-link">
					<?php echo self::get_ui_svg( 'person', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>Hồ sơ</span>
				</a>
				<a href="<?php echo esc_url( $courses ); ?>" class="esg-hdr-account-link">
					<?php echo self::get_ui_svg( 'graduation', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>Khóa học của tôi</span>
				</a>
				<a href="<?php echo esc_url( $logout_url ); ?>" class="esg-hdr-account-link esg-hdr-account-logout">
					<?php echo self::get_ui_svg( 'log_out', 19 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span>Đăng xuất</span>
				</a>
			</nav>
		</div>
		<?php
	}

	/**
	 * Replace Blocksy header rows with centered seal navbar + scalloped wave.
	 *
	 * @param mixed  $custom_content Existing filtered HTML or null.
	 * @param array  $rows           Blocksy header rows config.
	 * @param string $device         Target device ('desktop' or 'mobile').
	 */
	public static function render_doc_custom_header( $custom_content, $rows, string $device ) {
		if ( 'desktop' !== $device && 'mobile' !== $device ) {
			return $custom_content;
		}

		$home_url     = trailingslashit( home_url( '/' ) );
		$pricing_url  = esg_content_url( 'bang-gia' );
		$about_url    = esg_content_url( 'gioi-thieu' );
		$blog_url     = esg_content_url( 'blog-kien-thuc' );
		$toolkit_hub  = esg_content_url( 'toolkit' );
		$mentors_url  = esg_content_url( 'nguoi-huong-dan' );
		$contact_url  = esg_content_url( 'lien-he' );
		$cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/gio-hang/' );
		$acct_url     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/tai-khoan/' );
		$login_url    = class_exists( 'ESG_Auth_Portal' ) ? ESG_Auth_Portal::get_auth_url( 'login' ) : $acct_url;
		$logo_url     = class_exists( 'ESG_Channels' )
			? ESG_Channels::get_logo_url( 'medium_large' )
			: content_url( '/uploads/2026/12/esg-stamp-logo-hires.webp' );
		$cart_count   = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;

		$is_home    = is_front_page();
		$is_offer   = is_page( [ 'bang-gia', 'e-learning' ] ) || ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product() || is_product_category() ) );
		$is_about   = is_page( 'gioi-thieu' );
		$is_comm    = is_page( [ 'blog-kien-thuc', 'toolkit', 'media', 'huong-dan-su-dung' ] ) || is_singular( 'post' ) || is_category();
		$is_mentors = is_page( 'nguoi-huong-dan' );
		$is_contact = is_page( 'lien-he' );
		$is_acct    = ( function_exists( 'is_account_page' ) && is_account_page() ) || is_page( 'dang-nhap' ) || is_page( 'dang-ky' );

		$search_val = get_search_query();
		$wave_html  = self::get_header_wave_html();

		ob_start();
		if ( 'desktop' === $device ) :
			?>
			<div class="esg-doc-header">
				<nav class="esg-hdr-inner" aria-label="Điều hướng chính">
					<div class="esg-hdr-left">
						<div class="esg-hdr-item">
							<a href="<?php echo esc_url( $home_url ); ?>" class="esg-hdr-link<?php echo $is_home ? ' is-active' : ''; ?>">Trang Chủ</a>
						</div>
						<div class="esg-hdr-item" data-esg-nav-group>
							<a href="<?php echo esc_url( $pricing_url ); ?>" class="esg-hdr-link<?php echo $is_offer ? ' is-active' : ''; ?>">
								<span>Chúng Tôi Cung Cấp</span>
							</a>
							<button type="button" class="esg-hdr-menu-toggle" data-esg-nav-toggle aria-label="Menu Chúng tôi cung cấp" aria-expanded="false" aria-controls="esg-nav-offers">
								<?php echo self::get_ui_svg( 'chevron_down', 16, 'esg-hdr-chev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
							<div id="esg-nav-offers" class="esg-hdr-dropdown" hidden>
								<a href="<?php echo esc_url( $pricing_url . '#bang-gia' ); ?>" class="esg-hdr-drop-link">Dành cho doanh nghiệp</a>
								<a href="<?php echo esc_url( add_query_arg( 'tab', 'individual', $pricing_url ) . '#bang-gia' ); ?>" class="esg-hdr-drop-link">Dành cho cá nhân</a>
							</div>
						</div>
						<div class="esg-hdr-item">
							<a href="<?php echo esc_url( $about_url ); ?>" class="esg-hdr-link<?php echo $is_about ? ' is-active' : ''; ?>">Về Chúng Tôi</a>
						</div>
					</div>

					<a href="<?php echo esc_url( $home_url ); ?>" class="esg-hdr-logo-wrap" aria-label="Trang chủ ESG Community">
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="ESG Community" width="68" height="96" decoding="async" fetchpriority="high" class="esg-hdr-logo-img">
					</a>

					<div class="esg-hdr-right">
						<div class="esg-hdr-item" data-esg-nav-group>
							<a href="<?php echo esc_url( $blog_url ); ?>" class="esg-hdr-link<?php echo $is_comm ? ' is-active' : ''; ?>">
								<span>Kiến Thức</span>
							</a>
							<button type="button" class="esg-hdr-menu-toggle" data-esg-nav-toggle aria-label="Menu Kiến thức" aria-expanded="false" aria-controls="esg-nav-knowledge">
								<?php echo self::get_ui_svg( 'chevron_down', 16, 'esg-hdr-chev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
							<div id="esg-nav-knowledge" class="esg-hdr-dropdown" hidden>
								<a href="<?php echo esc_url( $blog_url ); ?>" class="esg-hdr-drop-link">Blog</a>
								<a href="<?php echo esc_url( $toolkit_hub ); ?>" class="esg-hdr-drop-link">Bộ Toolkit</a>
							</div>
						</div>
						<div class="esg-hdr-item">
							<a href="<?php echo esc_url( $mentors_url ); ?>" class="esg-hdr-link<?php echo $is_mentors ? ' is-active' : ''; ?>">Người Hướng Dẫn</a>
						</div>
						<div class="esg-hdr-item">
							<a href="<?php echo esc_url( $contact_url ); ?>" class="esg-hdr-link<?php echo $is_contact ? ' is-active' : ''; ?>">Liên Hệ</a>
						</div>
						<?php self::render_header_account( 'desktop', $login_url, $acct_url, $home_url, $is_acct ); ?>
						<a href="<?php echo esc_url( $cart_url ); ?>" class="esg-hdr-cart" aria-label="Giỏ hàng ESG Community">
							<?php echo self::get_ui_svg( 'shopping_bag', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span class="esg-hdr-cart-badge" data-esg-cart-badge><?php echo (int) $cart_count; ?></span>
						</a>
						<?php self::render_header_search( 'desktop', $home_url, $search_val ); ?>
					</div>
				</nav>
				<?php echo $wave_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php
		else :
			?>
			<div class="esg-doc-header-mobile">
				<div class="esg-hdr-mobile-bar">
					<a href="<?php echo esc_url( $home_url ); ?>" aria-label="Trang chủ ESG Community">
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="ESG Community" width="42" height="60" decoding="async" fetchpriority="high" class="esg-hdr-mobile-logo">
					</a>
					<div style="display:flex;align-items:center;gap:10px">
						<a href="<?php echo esc_url( $cart_url ); ?>" class="esg-hdr-cart" aria-label="Giỏ hàng">
							<?php echo self::get_ui_svg( 'shopping_bag', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span class="esg-hdr-cart-badge" data-esg-cart-badge><?php echo (int) $cart_count; ?></span>
						</a>
						<?php self::render_header_account( 'mobile', $login_url, $acct_url, $home_url, $is_acct ); ?>
						<?php self::render_header_search( 'mobile', $home_url, $search_val ); ?>
						<button type="button" class="esg-hdr-burger" data-esg-mobile-toggle aria-expanded="false" aria-controls="esg-mobile-drawer" aria-label="Mở menu điều hướng">
							<?php echo self::get_ui_svg( 'menu', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>
					</div>
				</div>
				<div id="esg-mobile-drawer" class="esg-hdr-drawer" data-esg-mobile-drawer hidden>
					<nav aria-label="Điều hướng di động">
						<a href="<?php echo esc_url( $home_url ); ?>" class="esg-hdr-drawer-link<?php echo $is_home ? ' is-active' : ''; ?>">Trang Chủ</a>
						<details class="esg-hdr-drawer-group"<?php echo $is_offer ? ' open' : ''; ?>>
							<summary class="esg-hdr-drawer-link<?php echo $is_offer ? ' is-active' : ''; ?>">Chúng Tôi Cung Cấp <?php echo self::get_ui_svg( 'chevron_down', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
							<div class="esg-hdr-drawer-children">
								<a href="<?php echo esc_url( $pricing_url . '#bang-gia' ); ?>" class="esg-hdr-drawer-link">Dành cho doanh nghiệp</a>
								<a href="<?php echo esc_url( add_query_arg( 'tab', 'individual', $pricing_url ) . '#bang-gia' ); ?>" class="esg-hdr-drawer-link">Dành cho cá nhân</a>
							</div>
						</details>
						<a href="<?php echo esc_url( $about_url ); ?>" class="esg-hdr-drawer-link<?php echo $is_about ? ' is-active' : ''; ?>">Về Chúng Tôi</a>
						<a href="<?php echo esc_url( $mentors_url ); ?>" class="esg-hdr-drawer-link<?php echo $is_mentors ? ' is-active' : ''; ?>">Người Hướng Dẫn</a>
						<details class="esg-hdr-drawer-group"<?php echo $is_comm ? ' open' : ''; ?>>
							<summary class="esg-hdr-drawer-link<?php echo $is_comm ? ' is-active' : ''; ?>">Kiến Thức <?php echo self::get_ui_svg( 'chevron_down', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></summary>
							<div class="esg-hdr-drawer-children">
								<a href="<?php echo esc_url( $blog_url ); ?>" class="esg-hdr-drawer-link">Blog</a>
								<a href="<?php echo esc_url( $toolkit_hub ); ?>" class="esg-hdr-drawer-link">Bộ Toolkit</a>
							</div>
						</details>
						<a href="<?php echo esc_url( $contact_url ); ?>" class="esg-hdr-drawer-link<?php echo $is_contact ? ' is-active' : ''; ?>">Liên Hệ</a>
					</nav>
				</div>
				<?php echo $wave_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php
		endif;
		return (string) ob_get_clean();
	}

	/**
	 * Fix Blocksy Vietnamese footer copyright typo ("Bản quyền;").
	 */
	public static function filter_footer_copyright(): string {
		return 'Bản quyền &copy; {current_year} {site_title} &mdash; Cộng đồng Thực hành Phát triển Bền vững Việt Nam. Website đồ án môn Phần mềm Mã nguồn mở — Dự án mô phỏng phục vụ học tập, không hoạt động thương mại.';
	}

	/**
	 * Remove X-Powered-By header exposed by PHP.
	 */
	public static function strip_php_header(): void {
		if ( ! headers_sent() && function_exists( 'header_remove' ) ) {
			@header_remove( 'X-Powered-By' );
		}
	}

	/**
	 * Send baseline HTTP security headers (defense-in-depth alongside Nginx).
	 */
	public static function send_security_headers(): void {
		if ( headers_sent() ) {
			return;
		}
		self::strip_php_header();
		header( 'X-Frame-Options: SAMEORIGIN', false );
		header( 'X-Content-Type-Options: nosniff', false );
		header( 'Referrer-Policy: strict-origin-when-cross-origin', false );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()', false );
		$is_local_env = function_exists( 'wp_get_environment_type' ) && in_array( wp_get_environment_type(), [ 'local', 'development' ], true );
		if ( is_ssl() && ! $is_local_env ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains', false );
		}

		if ( ! is_admin() ) {
			$ga_domains   = 'https://www.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com';
			$connect_list = "'self' blob: " . $ga_domains;
			if ( function_exists( 'wp_get_environment_type' ) && in_array( wp_get_environment_type(), [ 'local', 'development' ], true ) ) {
				$connect_list .= ' http://localhost:11434 http://127.0.0.1:11434';
			}
			$csp = implode( '; ', [
				"default-src 'self'",
				"script-src 'self' 'unsafe-inline' 'unsafe-eval' 'wasm-unsafe-eval' blob: " . $ga_domains,
				"style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://www.googletagmanager.com",
				"font-src 'self' data: https://fonts.gstatic.com",
				"img-src 'self' data: blob: https://secure.gravatar.com https://ps.w.org " . $ga_domains,
				'connect-src ' . $connect_list,
				"frame-src 'self' https://www.googletagmanager.com",
				"object-src 'none'",
				"base-uri 'self'",
				"frame-ancestors 'self'",
				"form-action 'self'",
			] );
			header( 'Content-Security-Policy: ' . $csp, false );
		}
	}

	/**
	 * Remove X-Pingback from WordPress headers.
	 */
	public static function filter_wp_headers( array $headers ): array {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Remove WooCommerce generator meta tag.
	 */
	public static function remove_wc_generator(): void {
		remove_action( 'get_the_generator_html', 'wc_generator_tag', 10 );
		remove_action( 'get_the_generator_xhtml', 'wc_generator_tag', 10 );
	}

	/**
	 * Block unauthenticated access to /wp/v2/users to prevent user enumeration.
	 *
	 * @param \WP_Error|null|bool $result Current authentication status.
	 * @return \WP_Error|null|bool
	 */
	public static function block_public_user_enum( $result ) {
		if ( ! empty( $result ) || is_user_logged_in() ) {
			return $result;
		}
		$rest_route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
		$req_uri    = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		if (
			preg_match( '#^/wp/v2/users(?:/|$)#i', $rest_route )
			|| preg_match( '#/wp-json/wp/v2/users(?:/|$|\?)#i', $req_uri )
		) {
			return new \WP_Error(
				'rest_user_cannot_view',
				__( 'Truy cập danh sách người dùng bị giới hạn cho tài khoản quản trị.', 'esg-community' ),
				[ 'status' => 401 ]
			);
		}
		return $result;
	}

	/**
	 * Block ?author=N enumeration for unauthenticated requests.
	 */
	public static function block_author_query_enum(): void {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}
		if ( isset( $_GET['author'] ) && is_numeric( $_GET['author'] ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Disable XML-RPC pingback methods cleanly across both Nginx and Apache environments.
	 */
	public static function disable_xmlrpc_pingback( array $methods ): array {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}

	private static function get_wp_login_rl_key(): string {
		$ip = self::get_client_ip();
		return 'esg_wplogin_rl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 24 );
	}

	/**
	 * Enforce brute-force lockout on native wp-login.php & wp_signon() (max 5 failed attempts per IP in 15 mins).
	 *
	 * @param mixed  $user     Authenticated WP_User, WP_Error, or null.
	 * @param string $username Submitted login name or email.
	 * @param string $password Submitted password.
	 * @return mixed
	 */
	public static function check_wp_login_rate_limit( $user, $username = '', $password = '' ) {
		if ( '' === (string) $username && '' === (string) $password ) {
			return $user;
		}
		$attempts = (int) get_transient( self::get_wp_login_rl_key() );
		if ( $attempts >= 5 ) {
			return new \WP_Error(
				'esg_login_rate_limited',
				__( '<strong>Bảo mật:</strong> Bạn đã đăng nhập sai quá 5 lần. Vui lòng thử lại sau 15 phút.', 'esg-community' )
			);
		}
		return $user;
	}

	/**
	 * Increment native login failure counter without extending an active lockout window.
	 *
	 * @param string         $username Attempted username.
	 * @param \WP_Error|null $error    Authentication error object.
	 */
	public static function record_wp_login_failure( string $username, $error = null ): void {
		if ( $error instanceof \WP_Error && 'esg_login_rate_limited' === $error->get_error_code() ) {
			return;
		}
		$key      = self::get_wp_login_rl_key();
		$attempts = (int) get_transient( $key );
		if ( $attempts < 5 ) {
			set_transient( $key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Reset login failure counter after a successful authentication.
	 */
	public static function clear_wp_login_rate_limit( string $user_login, $user = null ): void {
		delete_transient( self::get_wp_login_rl_key() );
	}

	public static function set_portal_captcha_verified( bool $verified ): void {
		self::$portal_captcha_verified = $verified;
	}

	/**
	 * Enforce strong password complexity (>=8 chars, uppercase, lowercase, digit, special char).
	 *
	 * @return true|\WP_Error
	 */
	public static function validate_strong_password( string $password ) {
		if (
			strlen( $password ) < 8
			|| ! preg_match( '/[A-Z]/', $password )
			|| ! preg_match( '/[a-z]/', $password )
			|| ! preg_match( '/[0-9]/', $password )
			|| ! preg_match( '/[^A-Za-z0-9\s]/', $password )
		) {
			return new \WP_Error(
				'esg_weak_password',
				__( 'Mật khẩu mạnh phải tối thiểu 8 ký tự, gồm chữ hoa, chữ thường, chữ số và ký tự đặc biệt (VD: !@#$%).', 'esg-community' )
			);
		}
		return true;
	}

	/**
	 * Generate a single-use lightweight math CAPTCHA challenge stored in transient (no external API).
	 *
	 * @return array{token:string,question:string}
	 */
	public static function create_math_captcha( string $context = 'login' ): array {
		$a     = random_int( 1, 9 );
		$b     = random_int( 1, 9 );
		$token = wp_generate_password( 20, false, false );
		set_transient(
			'esg_captcha_' . $token,
			[
				'sum' => $a + $b,
				'ctx' => sanitize_key( $context ),
			],
			15 * MINUTE_IN_SECONDS
		);
		return [
			'token'    => $token,
			'question' => sprintf( '%d + %d = ?', $a, $b ),
		];
	}

	/**
	 * Verify and consume a single-use math CAPTCHA answer from POST payload.
	 */
	public static function verify_math_captcha( string $context = 'login' ): bool {
		$token  = isset( $_POST['esg_math_token'] ) ? sanitize_text_field( wp_unslash( $_POST['esg_math_token'] ) ) : '';
		$answer = isset( $_POST['esg_math_answer'] ) ? trim( (string) wp_unslash( $_POST['esg_math_answer'] ) ) : '';
		if ( '' === $token || '' === $answer || ! preg_match( '/^-?\d+$/', $answer ) ) {
			return false;
		}
		$key  = 'esg_captcha_' . $token;
		$data = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $data ) || ! isset( $data['sum'], $data['ctx'] ) ) {
			return false;
		}
		return sanitize_key( $context ) === (string) $data['ctx'] && (int) $answer === (int) $data['sum'];
	}

	/**
	 * Render math CAPTCHA field HTML for native WP/WooCommerce forms or violet portal forms.
	 */
	public static function render_math_captcha_field( string $context = 'login', string $variant = 'wp' ): void {
		$challenge = self::create_math_captcha( $context );
		$input_id  = 'esg-math-' . sanitize_html_class( $context );
		if ( 'portal' === $variant ) {
			?>
			<div>
				<label for="<?php echo esc_attr( $input_id ); ?>" class="block font-label text-label-sm text-pine-charcoal mb-1.5">
					Xác minh chống bot: <strong><?php echo esc_html( $challenge['question'] ); ?></strong>
				</label>
				<input type="hidden" name="esg_math_token" value="<?php echo esc_attr( $challenge['token'] ); ?>">
				<div class="esg-input-box">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;color:#64748B"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="12" x2="10" y2="12"/><line x1="14" y1="12" x2="16" y2="12"/><line x1="8" y1="16" x2="10" y2="16"/><line x1="14" y1="16" x2="16" y2="16"/></svg>
					<input id="<?php echo esc_attr( $input_id ); ?>" name="esg_math_answer" type="number" inputmode="numeric" required autocomplete="off" placeholder="Nhập kết quả phép tính">
				</div>
			</div>
			<?php
			return;
		}
		?>
		<p class="esg-math-captcha-row" style="margin:0 0 16px;">
			<label for="<?php echo esc_attr( $input_id ); ?>" style="display:block;margin-bottom:6px;font-weight:600;">
				Xác minh bảo mật: <strong><?php echo esc_html( $challenge['question'] ); ?></strong>
			</label>
			<input type="hidden" name="esg_math_token" value="<?php echo esc_attr( $challenge['token'] ); ?>">
			<input type="number" inputmode="numeric" name="esg_math_answer" id="<?php echo esc_attr( $input_id ); ?>" class="input input-text" value="" size="10" required autocomplete="off" placeholder="Nhập kết quả">
		</p>
		<?php
	}

	public static function render_wp_login_captcha(): void {
		self::render_math_captcha_field( 'wp_login', 'wp' );
	}

	public static function render_wp_lostpassword_captcha(): void {
		self::render_math_captcha_field( 'wp_lostpw', 'wp' );
	}

	public static function render_wp_register_captcha(): void {
		self::render_math_captcha_field( 'wp_register', 'wp' );
	}

	public static function render_wc_login_captcha(): void {
		self::render_math_captcha_field( 'wc_login', 'wp' );
	}

	public static function render_wc_register_captcha(): void {
		self::render_math_captcha_field( 'wc_register', 'wp' );
	}

	/**
	 * Require single-use math CAPTCHA on /wp-login.php form submissions (skips programmatic portal auth).
	 *
	 * @param mixed  $user
	 * @param string $username
	 * @param string $password
	 * @return mixed
	 */
	public static function check_wp_login_captcha( $user, $username = '', $password = '' ) {
		if ( self::$portal_captcha_verified ) {
			// Bypass dùng một lần cho lần wp_signon() ngay sau khi cổng đăng nhập đã xác minh captcha.
			self::$portal_captcha_verified = false;
			return $user;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return $user;
		}
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return $user;
		}
		if ( wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return $user;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
		if ( 'POST' !== $method || ! isset( $_POST['log'], $_POST['pwd'] ) ) {
			return $user;
		}
		if ( ! self::verify_math_captcha( 'wp_login' ) ) {
			return new \WP_Error(
				'esg_captcha_failed',
				__( '<strong>Bảo mật:</strong> Kết quả phép tính xác minh chưa đúng hoặc đã hết hạn.', 'esg-community' )
			);
		}
		return $user;
	}

	public static function verify_wp_lostpassword_captcha( \WP_Error $errors ): void {
		$rl_key   = 'esg_wplostpw_rl_' . substr( hash_hmac( 'sha256', self::get_client_ip(), wp_salt( 'auth' ) ), 0, 24 );
		$attempts = (int) get_transient( $rl_key );
		if ( $attempts >= 5 ) {
			$errors->add( 'esg_lostpw_rl', __( '<strong>Bảo mật:</strong> Bạn đã yêu cầu khôi phục mật khẩu quá 5 lần. Vui lòng thử lại sau 15 phút.', 'esg-community' ) );
			return;
		}
		if ( ! self::verify_math_captcha( 'wp_lostpw' ) ) {
			set_transient( $rl_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
			$errors->add( 'esg_captcha_failed', __( '<strong>Bảo mật:</strong> Kết quả phép tính xác minh chưa đúng hoặc đã hết hạn.', 'esg-community' ) );
		}
	}

	public static function verify_wp_registration_security( \WP_Error $errors, string $sanitized_user_login, string $user_email ): \WP_Error {
		if ( ! self::verify_math_captcha( 'wp_register' ) ) {
			$errors->add( 'esg_captcha_failed', __( '<strong>Bảo mật:</strong> Kết quả phép tính xác minh chưa đúng hoặc đã hết hạn.', 'esg-community' ) );
		}
		if ( isset( $_POST['pass1'] ) && '' !== (string) $_POST['pass1'] ) {
			$pw_check = self::validate_strong_password( (string) wp_unslash( $_POST['pass1'] ) );
			if ( is_wp_error( $pw_check ) ) {
				$errors->add( 'esg_weak_password', $pw_check->get_error_message() );
			}
		}
		return $errors;
	}

	public static function verify_wc_login_security( \WP_Error $validation_error, string $username, string $password ): \WP_Error {
		$attempts = (int) get_transient( self::get_wp_login_rl_key() );
		if ( $attempts >= 5 ) {
			$validation_error->add( 'esg_login_rate_limited', __( 'Bạn đã đăng nhập sai quá 5 lần. Vui lòng thử lại sau 15 phút.', 'esg-community' ) );
			return $validation_error;
		}
		if ( ! self::verify_math_captcha( 'wc_login' ) ) {
			$validation_error->add( 'esg_captcha_failed', __( 'Kết quả phép tính xác minh bảo mật chưa đúng hoặc đã hết hạn.', 'esg-community' ) );
			return $validation_error;
		}
		self::$portal_captcha_verified = true;
		return $validation_error;
	}

	public static function verify_wc_registration_security( \WP_Error $errors, string $username, string $email ): \WP_Error {
		if ( ! self::verify_math_captcha( 'wc_register' ) ) {
			$errors->add( 'esg_captcha_failed', __( 'Kết quả phép tính xác minh bảo mật chưa đúng hoặc đã hết hạn.', 'esg-community' ) );
		}
		if ( isset( $_POST['password'] ) ) {
			$pw_check = self::validate_strong_password( (string) wp_unslash( $_POST['password'] ) );
			if ( is_wp_error( $pw_check ) ) {
				$errors->add( 'esg_weak_password', $pw_check->get_error_message() );
			}
		}
		return $errors;
	}

	public static function enforce_strong_password_wc_account( \WP_Error $errors, \stdClass $user ): void {
		if ( ! empty( $_POST['password_1'] ) ) {
			$pw_check = self::validate_strong_password( (string) wp_unslash( $_POST['password_1'] ) );
			if ( is_wp_error( $pw_check ) ) {
				$errors->add( 'esg_weak_password', $pw_check->get_error_message() );
			}
		}
	}

	public static function enforce_strong_password_reset( \WP_Error $errors, $user ): void {
		if ( isset( $_POST['pass1'] ) && '' !== (string) $_POST['pass1'] ) {
			$pw_check = self::validate_strong_password( (string) wp_unslash( $_POST['pass1'] ) );
			if ( is_wp_error( $pw_check ) ) {
				$errors->add( 'esg_weak_password', $pw_check->get_error_message() );
			}
		}
	}

	public static function enforce_strong_password_profile( \WP_Error $errors, bool $update, \stdClass $user ): void {
		if ( isset( $_POST['pass1'] ) && '' !== (string) $_POST['pass1'] ) {
			$pw_check = self::validate_strong_password( (string) wp_unslash( $_POST['pass1'] ) );
			if ( is_wp_error( $pw_check ) ) {
				$errors->add( 'esg_weak_password', $pw_check->get_error_message() );
			}
		}
	}

	/**
	 * Preconnect Google Fonts cleanly in document head.
	 */
	public static function add_font_preconnect( array $urls, string $relation_type ): array {
		if ( 'preconnect' === $relation_type ) {
			$urls[] = 'https://fonts.googleapis.com';
			$urls[] = [
				'href'        => 'https://fonts.gstatic.com',
				'crossorigin' => 'anonymous',
			];
		}
		return $urls;
	}

	/**
	 * Mark progressive motion enhancement before first paint only when reduced-motion is NOT enabled.
	 */
	public static function output_motion_head_script(): void {
		if ( is_admin() ) {
			return;
		}
		echo '<script>(function(){try{if(!window.matchMedia("(prefers-reduced-motion: reduce)").matches){document.documentElement.classList.add("esg-motion-ready");}}catch(e){}})();</script>' . "\n";
	}

	/**
	 * Enqueue Google Fonts, Material Symbols, base Stitch CSS, and minimal interactive JS in head/footer.
	 */
	public static function enqueue_frontend_assets(): void {
		if ( is_admin() ) {
			return;
		}

		// Deduplicate Blocksy Google Font request when ESG consolidated stylesheet loads both families.
		wp_dequeue_style( 'blocksy-fonts-font-source-google' );
		wp_deregister_style( 'blocksy-fonts-font-source-google' );

		wp_enqueue_style(
			'esg-google-fonts',
			'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap',
			[],
			null
		);

		wp_enqueue_style(
			'esg-material-symbols',
			'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap',
			[],
			null
		);

		$base_css = '
html{scroll-padding-top:88px}
:root{--theme-palette-color-1:#7C3AED;--theme-palette-color-2:#6D28D9;--theme-palette-color-3:#14241E;--theme-palette-color-4:#252D28;--esg-violet:#7C3AED;--esg-violet-story:#8C50DF;--esg-violet-deep:#4C1D95;--esg-cream:#FDF6E9;--esg-lilac:#FAF8FF;--esg-ease-out:cubic-bezier(0.16,1,0.3,1);--esg-ease-spring:cubic-bezier(0.34,1.56,0.64,1);--esg-ease-sweep:cubic-bezier(0.22,1,0.36,1)}
@keyframes esgAmbientFloat{0%,100%{transform:translate3d(0,0,0) scale(1)}50%{transform:translate3d(18px,-14px,0) scale(1.06)}}
@keyframes esgMarqueeScroll{0%{transform:translate3d(0,0,0)}100%{transform:translate3d(-50%,0,0)}}
@keyframes esgPanelFadeUp{0%{opacity:0;transform:translate3d(0,10px,0)}100%{opacity:1;transform:translate3d(0,0,0)}}
@keyframes esgHeroRise{0%{opacity:0;transform:translate3d(0,16px,0)}100%{opacity:1;transform:translate3d(0,0,0)}}
@keyframes esgWaveShift{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(-12px,0,0)}}
.material-symbols-outlined,.material-symbols-rounded,.material-symbols-sharp,.material-icons{font-family:"Material Symbols Outlined"!important;font-weight:normal;font-style:normal;display:inline-block;width:1em;height:1em;line-height:1!important;box-sizing:content-box;overflow:hidden;white-space:nowrap;direction:ltr;vertical-align:middle;font-feature-settings:"liga";-webkit-font-smoothing:antialiased}
.stitch-wp-wrap,.stitch-wp-wrap *{box-sizing:border-box}
.stitch-wp-wrap img{max-width:100%}
.stitch-wp-wrap img.h-full{height:100%!important}
.stitch-wp-wrap img.w-full{width:100%!important}
.stitch-wp-wrap img.h-16{height:4rem!important;width:auto!important;padding:4px!important}
.stitch-wp-wrap img.h-48{height:12rem!important;width:100%!important}
.stitch-wp-wrap img.h-56{height:14rem!important;width:100%!important}
.stitch-wp-wrap img.h-\[320px\]{height:320px!important;width:100%!important}
.stitch-wp-wrap img.object-cover{object-fit:cover!important}
.stitch-wp-wrap img.inset-0{position:absolute!important;inset:0!important;z-index:0!important}
.stitch-wp-wrap .from-pine-charcoal\/90.to-pine-charcoal\/45{background-image:linear-gradient(90deg,rgba(20,36,30,.86) 0%,rgba(20,36,30,.56) 52%,rgba(20,36,30,.18) 100%)!important;z-index:1!important}
.stitch-wp-wrap a{text-decoration:none}
.stitch-wp-wrap button[role="tab"],.stitch-wp-wrap [role="tab"]{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:10px 24px!important;border:0;border-radius:9999px;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;line-height:18px;cursor:pointer;white-space:nowrap;transition:background-color 220ms ease,color 220ms ease,box-shadow 220ms ease}
.stitch-wp-wrap button[role="tab"][aria-selected="true"]{background-color:#7C3AED!important;color:#FFFFFF!important;box-shadow:0 4px 14px -3px rgba(124,58,237,.42)}
.stitch-wp-wrap button[data-esg-cat][aria-pressed="true"]{background-color:#111111!important;color:#FFFFFF!important}
.stitch-wp-wrap button[role="tab"][aria-selected="false"]{background-color:transparent!important;color:#252D28!important}
.stitch-wp-wrap button[role="tab"][aria-selected="false"]:hover{color:#8C50DF!important}
.stitch-wp-wrap button[data-esg-cat]{min-width:44px;min-height:44px;padding:10px 18px!important;border:0;border-radius:9999px;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;cursor:pointer}
.stitch-wp-wrap button[data-esg-cat][aria-pressed="false"]{background-color:transparent!important;color:#14241E!important}
.stitch-wp-wrap button[data-esg-cat][aria-pressed="false"]:hover{background-color:#FFFFFF!important;color:#8C50DF!important}
.stitch-wp-wrap .bg-violet-cta{background-color:#7C3AED!important}
.stitch-wp-wrap .bg-violet-cta:hover,.stitch-wp-wrap .hover\:bg-violet-end:hover{background-color:#6D28D9!important}
.stitch-wp-wrap .text-on-violet-cta{color:#FFFFFF!important}
.stitch-wp-wrap select,.woocommerce-ordering select,select.orderby{appearance:auto!important;-webkit-appearance:auto!important;background-image:none!important;padding-right:12px!important}
header#header,.ct-header{position:sticky;top:0;z-index:45;background-color:#FFFFFF!important;transition:background-color 280ms ease,box-shadow 280ms ease,backdrop-filter 280ms ease;--theme-link-initial-color:#14241E;--theme-link-hover-color:#7C3AED;--theme-link-active-color:#7C3AED}
header#header.is-scrolled,.ct-header.is-scrolled{background-color:rgba(255,255,255,.96)!important;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);box-shadow:0 8px 30px -12px rgba(76,29,149,.16)}
header#header a:hover,header#header a:focus-visible,header#header button:hover,.ct-header a:hover,.ct-header a:focus-visible{color:#7C3AED!important}
.esg-doc-header{position:relative;background:#FFFFFF;width:100%}
.esg-hdr-inner{max-width:1320px;margin:0 auto;padding:0 24px;height:74px;display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:14px}
.esg-hdr-left{display:flex;align-items:center;justify-content:flex-start;gap:18px;min-width:0}
.esg-hdr-right{display:flex;align-items:center;justify-content:flex-end;gap:12px;min-width:0}
.esg-hdr-item{position:relative;display:inline-flex;align-items:center}
.esg-hdr-link{display:inline-flex;align-items:center;gap:4px;padding:8px 4px;font-family:"Be Vietnam Pro",sans-serif;font-size:13.5px;font-weight:600;line-height:1.25;color:#14241E;white-space:nowrap;text-decoration:none!important;transition:color 180ms ease}
.esg-hdr-link:hover,.esg-hdr-link.is-active,.esg-hdr-item:hover>.esg-hdr-link,.esg-hdr-item:focus-within>.esg-hdr-link{color:#7C3AED!important}
.esg-hdr-link.is-active{position:relative}
.esg-hdr-link.is-active::after{content:"";position:absolute;left:4px;right:4px;bottom:2px;height:2px;border-radius:9999px;background:#7C3AED}
.esg-hdr-chev{font-size:17px!important;transition:transform 200ms ease}
.esg-hdr-menu-toggle{display:inline-flex;align-items:center;justify-content:center;width:24px;height:32px;padding:0!important;border:0!important;background:transparent!important;color:#14241E!important;cursor:pointer}
.esg-hdr-menu-toggle:hover,.esg-hdr-menu-toggle[aria-expanded="true"]{color:#7C3AED!important}
.esg-hdr-item.is-open .esg-hdr-chev{transform:rotate(180deg)}
.esg-hdr-dropdown{position:absolute;top:100%;left:0;min-width:238px;padding:8px;margin-top:0;background:linear-gradient(145deg,#7C3AED 0%,#6D28D9 100%);border:1px solid rgba(255,255,255,.16);border-radius:14px;box-shadow:0 18px 40px -14px rgba(76,29,149,.45);opacity:0;visibility:hidden;transform:translateY(6px);transition:opacity 180ms ease,transform 180ms ease,visibility 180ms ease;z-index:60}
.esg-hdr-dropdown--right{left:auto;right:0}
.esg-hdr-dropdown[hidden]{display:none!important}
.esg-hdr-item.is-open>.esg-hdr-dropdown{opacity:1;visibility:visible;transform:translateY(0)}
.esg-hdr-drop-link{display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;font-family:"Be Vietnam Pro",sans-serif;font-size:13.5px;font-weight:600;color:#FFFFFF!important;text-decoration:none!important;transition:background-color 160ms ease,color 160ms ease}
.esg-hdr-drop-link:hover,.esg-hdr-drop-link:focus-visible{background:rgba(255,255,255,.18)!important;color:#FFFFFF!important}
.esg-hdr-logo-wrap{position:relative;z-index:55;display:inline-flex;align-items:center;justify-content:center;width:78px;height:78px;margin-bottom:-20px;border-radius:9999px;background:#FFFFFF;padding:4px;box-shadow:0 8px 20px -8px rgba(76,29,149,.22);border:1px solid #F3E8FF;transition:transform 220ms var(--esg-ease-spring)}
.esg-hdr-logo-wrap:hover{transform:translateY(-2px) scale(1.03)}
.esg-hdr-logo-img{height:64px!important;width:auto!important;object-fit:contain;display:block}
.esg-hdr-cart{position:relative;display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;width:44px;height:44px;border-radius:9999px;background:#FAF8FF;border:1px solid #E9E3F5;color:#4C1D95!important;text-decoration:none!important;transition:background-color 180ms ease,border-color 180ms ease,color 180ms ease}
.esg-hdr-cart:hover{background:#F3E8FF;border-color:#7C3AED;color:#7C3AED!important}
.esg-hdr-account{position:relative;display:inline-flex;flex-shrink:0}
.esg-hdr-account-trigger{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:44px;padding:3px 7px 3px 3px!important;border:1px solid #E9E3F5!important;border-radius:9999px;background:#FAF8FF!important;color:#4C1D95!important;cursor:pointer}
.esg-hdr-account-trigger:hover,.esg-hdr-account-trigger[aria-expanded="true"]{border-color:#C4B5FD!important;background:#F3E8FF!important}
.esg-hdr-account-avatar{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;background:#7C3AED;color:#FFF;font:700 13px/1 "Be Vietnam Pro",sans-serif}
.esg-hdr-account-panel{position:absolute;top:calc(100% + 9px);right:0;width:280px;max-width:calc(100vw - 32px);padding:8px;border:1px solid #E9E3F5;border-radius:15px;background:#FFF;box-shadow:0 18px 40px -14px rgba(76,29,149,.25);z-index:80}
.esg-hdr-account-panel[hidden]{display:none!important}
.esg-hdr-account-info{display:flex;flex-direction:column;gap:4px;padding:10px 12px 12px;border-bottom:1px solid #E9E3F5;margin-bottom:5px;font-family:"Be Vietnam Pro",sans-serif;overflow-wrap:anywhere}
.esg-hdr-account-info strong{color:#14241E;font-size:15px}
.esg-hdr-account-info span{color:#58675F;font-size:12px}
.esg-hdr-account-link{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:#14241E!important;font:600 14px/1.4 "Be Vietnam Pro",sans-serif;text-decoration:none!important}
.esg-hdr-account-link:hover,.esg-hdr-account-link:focus-visible{background:#FAF8FF;color:#7C3AED!important}
.esg-hdr-account-logout{margin-top:5px;border-top:1px solid #E9E3F5;border-radius:0 0 10px 10px;color:#B45309!important}
.esg-doc-header-mobile .esg-hdr-account-panel{right:-54px}
.esg-doc-header-mobile .esg-hdr-account-trigger{width:44px;height:44px;padding:3px!important}
.esg-doc-header-mobile .esg-hdr-account-chevron{display:none}
.esg-hdr-cart-badge{position:absolute;top:-5px;right:-6px;min-width:19px;height:19px;padding:0 5px;border-radius:9999px;background:#7C3AED;color:#FFFFFF;font-family:"Be Vietnam Pro",sans-serif;font-size:11px;font-weight:700;line-height:19px;text-align:center}
.esg-header-wave{position:absolute;left:0;right:0;top:100%;height:16px;pointer-events:none;overflow:hidden;z-index:40;filter:drop-shadow(0 4px 6px rgba(76,29,149,.07))}
.esg-header-wave svg{display:block;width:100%;height:100%}
.esg-doc-header-mobile{position:relative;background:#FFFFFF;width:100%}
.esg-hdr-mobile-bar{height:64px;padding:0 16px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.esg-hdr-mobile-logo{height:44px!important;width:auto!important;display:block}
.esg-hdr-burger{display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;width:44px;height:44px;border-radius:10px;border:1px solid #D4C5F0!important;background:#FAF8FF!important;color:#4C1D95!important;cursor:pointer;padding:0!important}
.esg-hdr-drawer{padding:16px 16px 22px;background:#FFFFFF;border-top:1px solid #E9E3F5;box-shadow:0 18px 40px -14px rgba(76,29,149,.22)}
.esg-hdr-drawer[hidden]{display:none!important}
.esg-hdr-drawer-link{display:flex;align-items:center;justify-content:space-between;padding:11px 12px;border-radius:10px;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:600;color:#14241E!important;text-decoration:none!important}
.esg-hdr-drawer-link:hover,.esg-hdr-drawer-link.is-active{background:#FAF8FF;color:#7C3AED!important}
.esg-hdr-drawer-group summary{list-style:none;cursor:pointer}
.esg-hdr-drawer-group summary::-webkit-details-marker{display:none}
.esg-hdr-drawer-group[open] summary svg{transform:rotate(180deg)}
.esg-hdr-drawer-children{margin:2px 0 5px 12px;padding-left:8px;border-left:2px solid #E9E3F5}
@media (max-width:999.98px){.esg-doc-header{display:none!important}}
@media (min-width:1000px){.esg-doc-header-mobile{display:none!important}}
@media (max-width:1260px) and (min-width:1000px){.esg-hdr-inner{padding:0 16px;gap:10px}.esg-hdr-left{gap:12px}.esg-hdr-right{gap:9px}.esg-hdr-link{font-size:12.5px}}
.esg-sr-trap{position:absolute!important;left:-9999px!important;width:1px!important;height:1px!important;overflow:hidden!important}
.esg-tab-panel[hidden],[data-esg-panel][hidden]{display:none!important}
.esg-blog-card[hidden]{display:none!important}
.stitch-wp-wrap ul.list-none{list-style:none!important}
.stitch-wp-wrap ul.m-0{margin:0!important}
.stitch-wp-wrap ul.p-0{padding:0!important}
.esg-motion-ready .esg-hero-stagger{opacity:0;animation:esgHeroRise 620ms var(--esg-ease-out) both;animation-delay:var(--esg-delay,0ms)}
.esg-ambient-blob{animation:esgAmbientFloat 18s ease-in-out infinite;will-change:transform}
.esg-ambient-blob--alt{animation-delay:-7s;animation-duration:22s}
.esg-panel-animate{animation:esgPanelFadeUp 280ms var(--esg-ease-out) both}
.stitch-wp-wrap .esg-arrow-shift{transition:transform 200ms var(--esg-ease-out)}
.stitch-wp-wrap .group:hover .esg-arrow-shift,.stitch-wp-wrap a:hover .esg-arrow-shift{transform:translateX(4px)}
.esg-motion-ready [data-esg-reveal]{opacity:0;transform:translate3d(0,18px,0);transition:opacity 520ms var(--esg-ease-out),transform 520ms var(--esg-ease-out);transition-delay:var(--esg-delay,0ms)}
.esg-motion-ready [data-esg-reveal].is-visible{opacity:1;transform:translate3d(0,0,0)}
.esg-card-lift{transition:transform 300ms var(--esg-ease-out),box-shadow 300ms var(--esg-ease-out),border-color 300ms ease}
.esg-card-lift:hover{transform:translateY(-6px);box-shadow:0 20px 44px -16px rgba(109,40,217,.22)}
.esg-why-row{position:relative;display:block;border-bottom:1px solid #E9E3F5;transition:background-color 300ms ease}
.esg-why-row:hover,.esg-why-row:focus-within{background-color:rgba(255,255,255,.78)}
.esg-why-line{position:absolute;bottom:0;left:0;right:0;height:3px;transform:scaleX(0);transform-origin:left center;transition:transform 700ms var(--esg-ease-sweep)}
.esg-why-row:hover .esg-why-line,.esg-why-row:focus-within .esg-why-line{transform:scaleX(1)}
.esg-why-num,.esg-why-title{transition:color 500ms ease,opacity 500ms ease}
.esg-why-circle{display:inline-flex;width:56px;height:56px;border-radius:9999px;border:2px solid currentColor;align-items:center;justify-content:center;transition:transform 300ms var(--esg-ease-spring),background-color 300ms ease,border-color 300ms ease,color 300ms ease}
.esg-why-row:hover .esg-why-circle,.esg-why-row:focus-within .esg-why-circle{transform:scale(1.1)}
.esg-why-row.esg-accent-cyan .esg-why-num,.esg-why-row.esg-accent-cyan .esg-why-title{color:#0369A1}
.esg-why-row.esg-accent-cyan:hover .esg-why-num,.esg-why-row.esg-accent-cyan:hover .esg-why-title,.esg-why-row.esg-accent-cyan:focus-within .esg-why-num,.esg-why-row.esg-accent-cyan:focus-within .esg-why-title{color:#0284C7}
.esg-why-row.esg-accent-cyan .esg-why-line{background-color:#0284C7}
.esg-why-row.esg-accent-cyan .esg-why-circle{color:#0369A1;border-color:rgba(3,105,161,.38)}
.esg-why-row.esg-accent-cyan:hover .esg-why-circle,.esg-why-row.esg-accent-cyan:focus-within .esg-why-circle{background-color:#0284C7;border-color:#0284C7;color:#FFFFFF}
.esg-why-row.esg-accent-violet .esg-why-num,.esg-why-row.esg-accent-violet .esg-why-title{color:rgba(124,58,237,.78)}
.esg-why-row.esg-accent-violet:hover .esg-why-num,.esg-why-row.esg-accent-violet:hover .esg-why-title,.esg-why-row.esg-accent-violet:focus-within .esg-why-num,.esg-why-row.esg-accent-violet:focus-within .esg-why-title{color:#7C3AED}
.esg-why-row.esg-accent-violet .esg-why-line{background-color:#7C3AED}
.esg-why-row.esg-accent-violet .esg-why-circle{color:#7C3AED;border-color:rgba(124,58,237,.35)}
.esg-why-row.esg-accent-violet:hover .esg-why-circle,.esg-why-row.esg-accent-violet:focus-within .esg-why-circle{background-color:#7C3AED;border-color:#7C3AED;color:#FFFFFF}
.esg-why-row.esg-accent-emerald .esg-why-num,.esg-why-row.esg-accent-emerald .esg-why-title{color:#15803D}
.esg-why-row.esg-accent-emerald:hover .esg-why-num,.esg-why-row.esg-accent-emerald:hover .esg-why-title,.esg-why-row.esg-accent-emerald:focus-within .esg-why-num,.esg-why-row.esg-accent-emerald:focus-within .esg-why-title{color:#16A34A}
.esg-why-row.esg-accent-emerald .esg-why-line{background-color:#16A34A}
.esg-why-row.esg-accent-emerald .esg-why-circle{color:#15803D;border-color:rgba(21,128,61,.38)}
.esg-why-row.esg-accent-emerald:hover .esg-why-circle,.esg-why-row.esg-accent-emerald:focus-within .esg-why-circle{background-color:#16A34A;border-color:#16A34A;color:#FFFFFF}
.esg-why-row.esg-accent-cobalt .esg-why-num,.esg-why-row.esg-accent-cobalt .esg-why-title{color:rgba(91,33,182,.82)}
.esg-why-row.esg-accent-cobalt:hover .esg-why-num,.esg-why-row.esg-accent-cobalt:hover .esg-why-title,.esg-why-row.esg-accent-cobalt:focus-within .esg-why-num,.esg-why-row.esg-accent-cobalt:focus-within .esg-why-title{color:#5B21B6}
.esg-why-row.esg-accent-cobalt .esg-why-line{background-color:#5B21B6}
.esg-why-row.esg-accent-cobalt .esg-why-circle{color:#5B21B6;border-color:rgba(91,33,182,.38)}
.esg-why-row.esg-accent-cobalt:hover .esg-why-circle,.esg-why-row.esg-accent-cobalt:focus-within .esg-why-circle{background-color:#5B21B6;border-color:#5B21B6;color:#FFFFFF}
.esg-esg-spine{position:relative;display:grid;grid-template-columns:64px minmax(0,1fr);gap:24px}
.esg-esg-rail{position:relative;display:flex;flex-direction:column;justify-content:space-between;align-items:center;padding:52px 0}
.esg-esg-rail::before{content:"";position:absolute;top:52px;bottom:52px;left:50%;width:4px;transform:translateX(-50%);border-radius:9999px;background:#E9E3F5}
.esg-esg-progress{position:absolute;top:52px;left:50%;width:4px;height:0%;max-height:calc(100% - 104px);transform:translateX(-50%);border-radius:9999px;background:linear-gradient(180deg,#8B5CF6 0%,#7C3AED 55%,#4C1D95 100%);box-shadow:0 0 14px rgba(124,58,237,.45);transition:height 140ms ease-out}
.esg-esg-wave-svg{position:absolute;top:52px;bottom:52px;left:50%;width:36px;height:calc(100% - 104px);transform:translateX(-50%);pointer-events:none;opacity:.45}
.esg-esg-node{position:relative;z-index:2;display:inline-flex;align-items:center;justify-content:center;width:54px;height:54px;border-radius:9999px;background:#FFFFFF;border:3px solid #D4C5F0;color:#6D28D9;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:22px;font-weight:800;box-shadow:0 8px 20px -8px rgba(76,29,149,.22);transition:background-color 240ms ease,color 240ms ease,border-color 240ms ease,transform 240ms var(--esg-ease-spring)}
.esg-esg-node.is-active{background:linear-gradient(135deg,#8C50DF 0%,#6D28D9 100%);border-color:#7C3AED;color:#FFFFFF;transform:scale(1.08);box-shadow:0 12px 28px -8px rgba(124,58,237,.5)}
.esg-esg-rows{display:flex;flex-direction:column;gap:20px}
.esg-esg-row{border-radius:20px;border:1px solid #E9E3F5;background:#FFFFFF;padding:24px 28px;box-shadow:0 10px 28px -14px rgba(76,29,149,.14);transition:transform 260ms var(--esg-ease-out),border-color 260ms ease,box-shadow 260ms ease}
.esg-esg-row:hover{transform:translateX(4px);border-color:#7C3AED;box-shadow:0 18px 36px -14px rgba(124,58,237,.24)}
@media (max-width:640px){.esg-esg-spine{grid-template-columns:46px minmax(0,1fr);gap:14px}.esg-esg-node{width:42px;height:42px;font-size:17px}.esg-esg-row{padding:18px}}
.esg-wave-draw path{stroke-dasharray:1600;stroke-dashoffset:0;transition:stroke-dashoffset 1200ms var(--esg-ease-sweep)}
.esg-motion-ready [data-esg-stroke]:not(.is-visible) .esg-wave-draw path{stroke-dashoffset:1600}
.esg-partner-logo-card{display:inline-flex;align-items:center;justify-content:center;width:168px;height:84px;padding:12px 18px;border-radius:16px;border:1px solid #E9E3F5;background:#FFFFFF;box-shadow:0 6px 18px -10px rgba(76,29,149,.12);flex-shrink:0;transition:transform 220ms ease,border-color 220ms ease,box-shadow 220ms ease}
.esg-partner-logo-card:hover{transform:translateY(-3px);border-color:#7C3AED;box-shadow:0 12px 24px -10px rgba(124,58,237,.22)}
.stitch-wp-wrap img.esg-partner-logo-img{max-height:48px!important;max-width:128px!important;width:auto!important;height:auto!important;object-fit:contain!important;display:block}
.esg-stroke-path{stroke-dasharray:420;stroke-dashoffset:0;transition:stroke-dashoffset 900ms var(--esg-ease-sweep)}
.esg-motion-ready [data-esg-stroke]:not(.is-visible) .esg-stroke-path{stroke-dashoffset:420}
.esg-topic-pill{transition:transform 220ms var(--esg-ease-spring),border-color 220ms ease,background-color 220ms ease,color 220ms ease,box-shadow 220ms ease}
.esg-topic-pill:hover{transform:translateY(-2px);box-shadow:0 8px 18px -6px rgba(124,58,237,.22)}
.esg-topic-plus{display:inline-flex;transition:transform 260ms var(--esg-ease-spring)}
.esg-topic-pill:hover .esg-topic-plus{transform:rotate(90deg)}
.esg-deck{position:relative;width:100%;max-width:440px;min-height:330px;margin-inline:auto}
.esg-deck-card{position:absolute;top:0;left:0;width:100%;text-align:left;border:4px solid #FFFFFF;border-radius:24px;overflow:hidden;box-shadow:0 22px 46px -14px rgba(20,36,30,.28);cursor:pointer;padding:0;transition:transform 520ms var(--esg-ease-spring),box-shadow 300ms ease,opacity 300ms ease}
.esg-deck-card[data-deck-pos="0"]{z-index:30;transform:translate3d(0,0,0) rotate(-1.5deg) scale(1);opacity:1}
.esg-deck-card[data-deck-pos="0"]:hover,.esg-deck-card[data-deck-pos="0"]:focus-visible{transform:translate3d(0,-4px,0) rotate(0deg) scale(1.02);box-shadow:0 26px 54px -14px rgba(20,36,30,.36)}
.esg-deck-card[data-deck-pos="1"]{z-index:20;transform:translate3d(20px,24px,0) rotate(4.5deg) scale(.95);opacity:.96}
.esg-deck-card[data-deck-pos="2"]{z-index:10;transform:translate3d(-14px,46px,0) rotate(-5deg) scale(.90);opacity:.92}
.esg-deck-card[data-deck-pos="1"]:hover,.esg-deck-card[data-deck-pos="2"]:hover{opacity:1;box-shadow:0 26px 50px -14px rgba(20,36,30,.34)}
.stitch-wp-wrap button.esg-deck-next-btn{display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:6px 14px!important;border-radius:9999px;border:1px solid #D4C5F0;background-color:#FFFFFF!important;color:#4C1D95!important;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;font-weight:600;cursor:pointer;transition:background-color 180ms ease,border-color 180ms ease,transform 180ms ease}
.stitch-wp-wrap button.esg-deck-next-btn:hover{background-color:#F3E8FF!important;border-color:#7C3AED}
.stitch-wp-wrap .bg-eco-green-solid{background-color:#059669!important}
.stitch-wp-wrap .esg-deck-blue{background-color:#1D4ED8!important;color:#FFFFFF!important}
.stitch-wp-wrap .esg-deck-coral{background-color:#C2410C!important;color:#FFFFFF!important}
.stitch-wp-wrap .esg-deck-emerald{background-color:#047857!important;color:#FFFFFF!important}
@media (max-width:639px){.esg-deck{min-height:305px}.esg-deck-card[data-deck-pos="1"]{transform:translate3d(8px,20px,0) rotate(2.5deg) scale(.96)}.esg-deck-card[data-deck-pos="2"]{transform:translate3d(-6px,38px,0) rotate(-3deg) scale(.92)}}
.esg-marquee-viewport{position:relative;overflow:hidden;width:100%}
.esg-marquee-track{display:flex;width:max-content;gap:16px;animation:esgMarqueeScroll 48s linear infinite}
.esg-marquee-viewport:hover .esg-marquee-track,.esg-marquee-viewport:focus-within .esg-marquee-track{animation-play-state:paused}
.esg-marquee-mask-left,.esg-marquee-mask-right{position:absolute;top:0;bottom:0;width:56px;pointer-events:none;z-index:5}
.esg-marquee-mask-left{left:0;background:linear-gradient(to right,#FDF6E9 15%,rgba(253,246,233,0) 100%)}
.esg-marquee-mask-right{right:0;background:linear-gradient(to left,#FDF6E9 15%,rgba(253,246,233,0) 100%)}
.esg-testimonials-wrap{position:relative;overflow:hidden;max-height:470px;transition:max-height 600ms var(--esg-ease-out)}
.esg-testimonials-wrap.is-expanded{max-height:2600px}
.esg-testimonials-fade{position:absolute;inset-inline:0;bottom:0;height:140px;background:linear-gradient(to top,#8C50DF 18%,rgba(140,80,223,0) 100%);pointer-events:none;transition:opacity 300ms ease}
.esg-testimonials-wrap.is-expanded .esg-testimonials-fade{opacity:0}
.esg-testimonials-toggle{display:inline-flex!important;align-items:center;gap:8px;padding:12px 28px!important;border-radius:9999px;border:1px solid rgba(255,255,255,.45);background-color:rgba(255,255,255,.22)!important;color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:600;cursor:pointer;transition:background-color 220ms ease,transform 220ms ease}
.esg-testimonials-toggle:hover{background-color:rgba(255,255,255,.34)!important;transform:translateY(-2px)}
details.esg-faq-item summary .esg-faq-icon{transition:transform 260ms var(--esg-ease-spring)}
details.esg-faq-item[open] summary .esg-faq-icon{transform:rotate(45deg)}
.esg-matrix-row{transition:background-color 180ms ease}
.esg-matrix-row:hover{background-color:#F3E8FF}
.esg-footer-link{display:inline-block;transition:color 180ms ease,transform 180ms ease}
.esg-footer-link:hover{text-decoration:underline;text-underline-offset:4px;transform:translateX(2px)}
footer.ct-footer{background-color:#3B157A!important;color:#E9D5FF!important}
footer.ct-footer [data-id="copyright"]{color:#E9D5FF!important}
.esg-auth-shell{width:100%;max-width:100%;margin-inline:auto;display:grid;grid-template-columns:1fr;overflow-x:clip}
@media (min-width:1024px){.esg-auth-shell{grid-template-columns:1fr 1fr;min-height:660px}}
.esg-auth-brand{background:linear-gradient(145deg,#3B157A 0%,#5B21B6 48%,#4C1D95 100%);padding:48px 24px 40px}
@media (min-width:768px){.esg-auth-brand{padding:52px clamp(32px,4.5vw,68px)}}
.esg-auth-form-col{background:#FFFFFF;padding:36px 20px 52px;display:flex;flex-direction:column;justify-content:center}
@media (min-width:640px){.esg-auth-form-col{padding:40px clamp(28px,4.5vw,64px) 52px}}
.esg-auth-form-inner{width:100%;max-width:440px;margin-inline:auto}
.esg-auth-tabs{margin-top:24px!important}
.esg-auth-title{margin:24px 0 6px!important;line-height:1.25!important}
.esg-auth-subtitle{margin:0!important}
.esg-auth-form{margin-top:24px!important}
.esg-auth-divider{margin:22px 0!important}
.esg-auth-social-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:0!important}
.esg-auth-switch{margin:22px 0 0!important}
.esg-auth-stats{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px}
@media (max-width:480px){.esg-auth-stats .esg-dot{display:none}}
.esg-auth-grid-bg{position:absolute;inset:0;background-image:linear-gradient(to right,rgba(255,255,255,.07) 1px,transparent 1px),linear-gradient(to bottom,rgba(255,255,255,.07) 1px,transparent 1px);background-size:64px 64px;pointer-events:none}
.esg-auth-orbit{position:absolute;border-radius:9999px;border:1px solid rgba(255,255,255,.12);pointer-events:none}
.esg-auth-orbit--lg{width:540px;height:540px;top:-180px;right:-140px}
.esg-auth-orbit--sm{width:380px;height:380px;bottom:-140px;left:-100px}
.esg-auth-highlight{color:#E9A8FF}
.stitch-wp-wrap img.h-12{height:3rem!important;width:auto!important}
.stitch-wp-wrap img.h-16.w-16{width:4rem!important;height:4rem!important;padding:0!important}
.esg-input-box{display:flex;align-items:center;gap:10px;border-radius:12px;border:1px solid #D4C5F0;background-color:#F2F6FF;padding:0 14px;min-height:46px;transition:border-color 180ms ease,box-shadow 180ms ease,background-color 180ms ease}
.esg-input-box:focus-within{border-color:#7C3AED;background-color:#FFFFFF;box-shadow:0 0 0 3px rgba(124,58,237,.16)}
.esg-input-box input{width:100%;border:0!important;background:transparent!important;padding:10px 0!important;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;color:#14241E!important;box-shadow:none!important;outline:none!important}
.esg-input-box input::-ms-reveal,.esg-input-box input::-ms-clear{display:none!important}
.stitch-wp-wrap button.esg-pw-btn{display:inline-flex!important;align-items:center;justify-content:center;width:32px;height:32px;padding:0!important;border:0!important;border-radius:8px;background:transparent!important;color:#52615B!important;cursor:pointer;flex-shrink:0;transition:color 180ms ease,background-color 180ms ease}
.stitch-wp-wrap button.esg-pw-btn svg[hidden]{display:none!important}
.stitch-wp-wrap button.esg-pw-btn:hover,.stitch-wp-wrap button.esg-pw-btn:focus-visible{color:#7C3AED!important;background-color:rgba(124,58,237,.10)!important}
.stitch-wp-wrap .esg-auth-submit{display:inline-flex!important;align-items:center;justify-content:center;width:100%;min-height:48px;padding:12px 24px!important;border:0!important;border-radius:12px;background:linear-gradient(90deg,#7C3AED 0%,#9333EA 100%)!important;color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:15px;font-weight:700;cursor:pointer;box-shadow:0 10px 24px -8px rgba(124,58,237,.48);transition:transform 180ms ease,box-shadow 180ms ease,filter 180ms ease}
.stitch-wp-wrap .esg-auth-submit:hover{filter:brightness(1.06);transform:translateY(-1px);box-shadow:0 14px 28px -8px rgba(124,58,237,.55)}
.stitch-wp-wrap .esg-auth-submit:focus-visible{outline:3px solid rgba(124,58,237,.35);outline-offset:2px}
.stitch-wp-wrap a.esg-social-btn{display:inline-flex!important;align-items:center;justify-content:center;gap:10px;min-height:46px;padding:10px 16px!important;border:1px solid #E2D9F3;border-radius:12px;background-color:#FFFFFF!important;color:#14241E!important;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:600;transition:border-color 180ms ease,background-color 180ms ease,box-shadow 180ms ease,transform 180ms ease}
.stitch-wp-wrap a.esg-social-btn:hover{border-color:#7C3AED;background-color:#FAF8FF!important;box-shadow:0 6px 16px -6px rgba(124,58,237,.18);transform:translateY(-1px)}
.stitch-wp-wrap a.esg-shopee-nav-link{display:flex!important;align-items:center;gap:10px;padding:10px 12px!important;border-radius:10px;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:500;transition:background-color 180ms ease,color 180ms ease}
.stitch-wp-wrap a.esg-shopee-nav-link.is-active{background-color:#F3E8FF!important;color:#6D28D9!important;font-weight:700}
.stitch-wp-wrap button.esg-shopee-tab[role="tab"]{flex:1 0 auto;min-height:48px;padding:12px 20px!important;border:0!important;border-bottom:3px solid transparent!important;border-radius:0!important;background-color:transparent!important;color:#52615B!important;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:600;box-shadow:none!important;transition:color 180ms ease,border-color 180ms ease,background-color 180ms ease}
.stitch-wp-wrap button.esg-shopee-tab[role="tab"]:hover{color:#7C3AED!important;background-color:#FAF8FF!important}
.stitch-wp-wrap button.esg-shopee-tab[role="tab"][aria-selected="true"],.stitch-wp-wrap button.esg-shopee-tab[role="tab"].is-active{background-color:transparent!important;color:#7C3AED!important;border-bottom-color:#7C3AED!important;box-shadow:none!important}
.stitch-wp-wrap .esg-btn-primary-sm{display:inline-flex!important;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:8px 18px!important;border:0!important;border-radius:10px;background-color:#7C3AED!important;color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;transition:background-color 180ms ease,transform 180ms ease}
.stitch-wp-wrap .esg-btn-primary-sm:hover{background-color:#6D28D9!important;transform:translateY(-1px)}
.stitch-wp-wrap .esg-btn-outline-sm{display:inline-flex!important;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:8px 16px!important;border:1px solid #D4C5F0!important;border-radius:10px;background-color:#FFFFFF!important;color:#14241E!important;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;transition:border-color 180ms ease,color 180ms ease,background-color 180ms ease}
.stitch-wp-wrap .esg-btn-outline-sm:hover{border-color:#7C3AED!important;color:#7C3AED!important;background-color:#FAF8FF!important}
.stitch-wp-wrap .esg-btn-danger-sm{display:inline-flex!important;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:8px 16px!important;border:1px solid #FECACA!important;border-radius:10px;background-color:#FEF2F2!important;color:#B91C1C!important;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap;transition:border-color 180ms ease,background-color 180ms ease}
.stitch-wp-wrap .esg-btn-danger-sm:hover{border-color:#EF4444!important;background-color:#FEE2E2!important}
.esg-modal-backdrop{position:fixed;inset:0;z-index:9990;display:flex;align-items:center;justify-content:center;padding:16px;background-color:rgba(20,36,30,.58);backdrop-filter:blur(4px)}
.esg-modal-backdrop[hidden],[data-esg-order-card][hidden],[data-esg-orders-empty][hidden]{display:none!important}
.esg-modal-card{width:100%;max-height:90vh;overflow-y:auto;border-radius:16px;background-color:#FFFFFF;border:1px solid #E9E3F5;padding:24px;box-shadow:0 28px 60px -16px rgba(20,36,30,.38)}
.stitch-wp-wrap button.esg-modal-close{display:inline-flex!important;align-items:center;justify-content:center;min-width:44px;min-height:44px;width:44px;height:44px;padding:0!important;border:1px solid #E9E3F5!important;border-radius:9999px;background-color:#FAF8FF!important;color:#14241E!important;font-size:20px;line-height:1;cursor:pointer}
.stitch-wp-wrap button.esg-modal-close:hover{background-color:#F3E8FF!important;color:#7C3AED!important}
.ct-header ul.sub-menu{background-color:#FFFFFF!important;border:1px solid #E9E3F5!important;border-radius:14px!important;box-shadow:0 18px 40px -14px rgba(76,29,149,.18)!important;padding:8px!important;min-width:230px!important}
.ct-header ul.sub-menu li a{color:#14241E!important;border-radius:10px!important;padding:10px 14px!important;font-family:"Be Vietnam Pro",sans-serif!important;font-size:13px!important;font-weight:500!important;background:transparent!important}
.ct-header ul.sub-menu li a:hover,.ct-header ul.sub-menu li a:focus-visible{background-color:#FAF8FF!important;color:#7C3AED!important}
.esg-pkg-card{position:relative;display:flex;flex-direction:column;overflow:hidden;height:100%;border-radius:20px;border:1px solid #E9E3F5;background-color:#FFFFFF;color:#14241E;box-shadow:0 10px 28px -12px rgba(20,36,30,.10);transition:transform 280ms var(--esg-ease-out),box-shadow 280ms var(--esg-ease-out)}
.esg-pkg-card:hover{transform:translateY(-6px);box-shadow:0 22px 46px -16px rgba(109,40,217,.22)}
.esg-pkg-topbar{height:6px;width:100%;background:linear-gradient(90deg,#A855F7 0%,#7C3AED 50%,#C084FC 100%)}
.esg-pkg-body{display:flex;flex:1 1 auto;flex-direction:column;justify-content:space-between;gap:24px;padding:28px}
.esg-pkg-title{margin:0;font-family:"Be Vietnam Pro",sans-serif;font-size:19px;font-weight:700;line-height:1.32;color:#14241E}
.esg-pkg-sub{margin-top:8px;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;line-height:1.5;color:#252D28}
.esg-pkg-price-row{margin-top:20px;padding-top:18px;border-top:1px solid #E9E3F5;display:flex;flex-wrap:wrap;align-items:baseline;gap:6px}
.esg-pkg-price-num{font-family:"Be Vietnam Pro",sans-serif;font-size:26px;font-weight:800;line-height:1.15;color:#14241E}
.esg-pkg-price-unit{font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;color:#6D28D9}
.esg-pkg-list{margin:18px 0 0;padding:0;list-style:none;display:flex;flex-direction:column;gap:11px}
.esg-pkg-li{display:flex;align-items:flex-start;gap:10px;font-family:"Be Vietnam Pro",sans-serif;font-size:13.5px;line-height:1.45;color:#252D28}
.esg-pkg-check{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;margin-top:2px;flex-shrink:0;border-radius:9999px;background-color:#F3E8FF;color:#7C3AED;font-size:11px;font-weight:800}
.esg-pkg-popular-badge{display:inline-flex;align-items:center;margin-bottom:10px;padding:4px 12px;border-radius:9999px;background-color:rgba(255,255,255,.22);color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:11px;font-weight:700;letter-spacing:.04em}
.stitch-wp-wrap a.esg-pkg-cta{display:inline-flex!important;align-items:center;justify-content:center;gap:6px;width:100%;min-height:46px;padding:12px 20px!important;border-radius:9999px;background:linear-gradient(90deg,#7C3AED 0%,#9333EA 100%)!important;color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:700;box-shadow:0 8px 20px -6px rgba(124,58,237,.42);transition:transform 180ms ease,filter 180ms ease}
.stitch-wp-wrap a.esg-pkg-cta:hover{transform:translateY(-1px);filter:brightness(1.06)}
.esg-pkg-featured{background:linear-gradient(155deg,#9333EA 0%,#7C3AED 55%,#6D28D9 100%)!important;border-color:#7C3AED!important;color:#FFFFFF!important;box-shadow:0 22px 46px -14px rgba(109,40,217,.45)}
.esg-pkg-featured .esg-pkg-title,.esg-pkg-featured .esg-pkg-sub,.esg-pkg-featured .esg-pkg-price-num,.esg-pkg-featured .esg-pkg-price-unit,.esg-pkg-featured .esg-pkg-li{color:#FFFFFF!important}
.esg-pkg-featured .esg-pkg-price-row{border-top-color:rgba(255,255,255,.28)}
.esg-pkg-featured .esg-pkg-check{background-color:rgba(255,255,255,.24);color:#FFFFFF!important}
.stitch-wp-wrap .esg-pkg-featured a.esg-pkg-cta{background:#FFFFFF!important;color:#6D28D9!important;box-shadow:0 10px 24px -6px rgba(20,36,30,.24)}
.stitch-wp-wrap .esg-pkg-featured a.esg-pkg-cta:hover{background:#F5F0FF!important;color:#5B21B6!important}
.esg-stat-violet-card{position:relative;overflow:hidden;border-radius:24px;color:#FFFFFF!important;box-shadow:0 20px 42px -14px rgba(91,33,182,.35);transition:transform 280ms var(--esg-ease-out),box-shadow 280ms ease}
.esg-stat-violet-card:hover{transform:translateY(-6px);box-shadow:0 26px 52px -14px rgba(91,33,182,.45)}
.esg-stat-v1{background:linear-gradient(150deg,#5B21B6 0%,#7C3AED 100%)}
.esg-stat-v2{background:linear-gradient(150deg,#7C3AED 0%,#9333EA 100%)}
.esg-stat-v3{background:linear-gradient(150deg,#6D28D9 0%,#8C50DF 100%)}
.esg-stat-violet-card::after{content:"";position:absolute;width:160px;height:160px;right:-42px;bottom:-42px;border-radius:9999px;border:24px solid rgba(255,255,255,.10);pointer-events:none}
.esg-dot-pattern{position:absolute;inset:0;background-image:radial-gradient(rgba(124,58,237,.12) 1.5px,transparent 1.5px);background-size:24px 24px;pointer-events:none}
.esg-doc-hero-dots{position:absolute;inset:0;background-image:radial-gradient(rgba(140,80,223,.14) 1.5px,transparent 1.5px);background-size:28px 28px;mask-image:linear-gradient(to bottom,rgba(0,0,0,.65) 0%,rgba(0,0,0,0) 75%);pointer-events:none}
.esg-feedback-motif{position:relative;overflow:hidden;background:linear-gradient(160deg,#8C50DF 0%,#7C3AED 60%,#6D28D9 100%)}
.esg-feedback-motif::before{content:"";position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,.14) 1.5px,transparent 1.5px);background-size:28px 28px;pointer-events:none}
.esg-feedback-orb{position:absolute;border-radius:9999px;border:1px solid rgba(255,255,255,.18);pointer-events:none}
.esg-quote-wm{position:absolute;top:10px;right:18px;font-family:Georgia,serif;font-size:88px;line-height:1;font-weight:700;color:rgba(124,58,237,.09);pointer-events:none;user-select:none}
.esg-paper-card{background-color:#FAF3E0!important;background-image:radial-gradient(rgba(184,117,81,.09) 1.2px,transparent 1.2px);background-size:18px 18px;border:1px solid #EFE4CE!important}
.stitch-wp-wrap a.esg-social-circle{display:inline-flex!important;align-items:center;justify-content:center;min-width:44px;min-height:44px;width:44px;height:44px;border-radius:9999px;transition:transform 200ms var(--esg-ease-spring),background-color 200ms ease,color 200ms ease,box-shadow 200ms ease}
.stitch-wp-wrap a.esg-social-circle:hover{transform:translateY(-2px) scale(1.06)}
.stitch-wp-wrap a.esg-social-circle--light{background-color:#F3E8FF!important;color:#7C3AED!important;border:1px solid #E2D9F3}
.stitch-wp-wrap a.esg-social-circle--light:hover{background-color:#7C3AED!important;color:#FFFFFF!important;box-shadow:0 8px 18px -6px rgba(124,58,237,.45)}
.stitch-wp-wrap a.esg-social-circle--footer{background-color:rgba(255,255,255,.16)!important;color:#FFFFFF!important;border:1px solid rgba(255,255,255,.28)}
.stitch-wp-wrap a.esg-social-circle--footer:hover{background-color:#FFFFFF!important;color:#6D28D9!important}
.stitch-wp-wrap a.esg-social-zalo--footer{display:inline-flex!important;align-items:center;gap:6px;min-height:44px;padding:0 14px!important;border-radius:9999px;border:1px solid rgba(255,255,255,.35);background-color:rgba(255,255,255,.16)!important;color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:600;text-decoration:none!important;transition:background-color 180ms ease,color 180ms ease,transform 180ms ease}
.stitch-wp-wrap a.esg-social-zalo--footer:hover,.stitch-wp-wrap a.esg-social-zalo--footer:focus-visible{background-color:#FFFFFF!important;color:#4C1D95!important;transform:translateY(-2px)}
.esg-floating-dock{position:fixed;left:18px;bottom:20px;z-index:55;display:flex;flex-direction:column;gap:10px}
.esg-dock-btn{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;min-width:44px;min-height:44px;border-radius:9999px;color:#FFFFFF!important;box-shadow:0 10px 24px -6px rgba(20,36,30,.28);text-decoration:none!important;transition:transform 200ms var(--esg-ease-spring),box-shadow 200ms ease}
.esg-dock-btn:hover,.esg-dock-btn:focus-visible{transform:translateY(-2px) scale(1.06);box-shadow:0 14px 28px -6px rgba(20,36,30,.36);outline:3px solid rgba(124,58,237,.45);outline-offset:2px}
.esg-dock-btn--zalo{background-color:#0068FF!important}
.esg-dock-btn--fb{background-color:#1877F2!important}
@media print{.esg-floating-dock{display:none!important}}
body.esg-drawer-open .esg-floating-dock{display:none!important}
.esg-article-after{width:100%;max-width:1200px;margin:0 auto;padding:0 24px 56px;box-sizing:border-box}
.esg-related-posts{margin-top:40px;padding-top:28px;border-top:1px solid #E9E3F5}
.esg-related-head{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:12px;margin-bottom:20px}
.esg-related-kicker{margin:0;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#6D28D9}
.esg-related-posts-title{margin:4px 0 0;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:22px;font-weight:700;line-height:1.3;color:#14241E}
.esg-related-posts-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:20px;align-items:stretch}
.esg-related-post-card{display:flex;flex-direction:column;height:100%;overflow:hidden;border-radius:16px;border:1px solid #E9E3F5;background-color:#FFFFFF;box-shadow:0 8px 24px -14px rgba(76,29,149,.16);transition:transform 240ms var(--esg-ease-out),box-shadow 240ms var(--esg-ease-out),border-color 240ms ease}
.esg-related-post-card:hover{transform:translateY(-4px);border-color:#7C3AED;box-shadow:0 16px 32px -14px rgba(109,40,217,.22)}
.esg-related-post-thumb{display:block;overflow:hidden;background-color:#F3E8FF;aspect-ratio:16/10}
.esg-related-post-thumb img{display:block;width:100%;height:100%;object-fit:cover;transition:transform 360ms var(--esg-ease-out)}
.esg-related-post-card:hover .esg-related-post-thumb img{transform:scale(1.04)}
.esg-related-post-body{display:flex;flex:1 1 auto;flex-direction:column;gap:8px;padding:16px}
.esg-related-meta{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.esg-related-cat{display:inline-flex;padding:3px 10px;border-radius:9999px;background-color:#F3E8FF;color:#4C1D95;font-family:"Be Vietnam Pro",sans-serif;font-size:11px;font-weight:700;text-transform:uppercase}
.esg-related-date{font-family:"Be Vietnam Pro",sans-serif;font-size:12px;color:#475569;font-variant-numeric:tabular-nums}
.esg-related-post-title{margin:0;font-family:"Be Vietnam Pro",sans-serif;font-size:16px;font-weight:700;line-height:1.4;color:#14241E}
.esg-related-post-title a{color:#14241E;text-decoration:none!important}
.esg-related-post-title a:hover,.esg-related-post-title a:focus-visible{color:#6D28D9}
.esg-footer-legal{margin-top:40px;padding-top:24px;border-top:1px solid rgba(255,255,255,.22)}
.esg-footer-legal-title{margin:0;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:700;letter-spacing:.03em;color:#FFFFFF}
.esg-footer-policy-chips{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-start}
@media (min-width:768px){.esg-footer-policy-chips{justify-content:flex-end}}
.esg-footer-policy-chip{display:inline-flex;align-items:center;min-height:44px;padding:8px 14px;border-radius:9999px;border:1px solid rgba(255,255,255,.32);background-color:rgba(255,255,255,.12);color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:12.5px;font-weight:600;text-decoration:none!important;transition:background-color 180ms ease,color 180ms ease}
.esg-footer-policy-chip:hover,.esg-footer-policy-chip:focus-visible{background-color:#FFFFFF!important;color:#4C1D95!important}
.stitch-wp-wrap img.esg-footer-stamp{height:96px!important;width:auto!important;padding:0!important;background:transparent!important}
.esg-photo-orb{position:absolute;border-radius:9999px;pointer-events:none}
.esg-article-prose,.esg-policy-prose{font-family:"Be Vietnam Pro",sans-serif;color:#252D28;font-size:16px;line-height:1.78}
.esg-article-prose h2,.esg-policy-prose h2{margin:1.75em 0 .65em;font-family:"Be Vietnam Pro",sans-serif;font-size:23px;font-weight:700;line-height:1.3;color:#14241E}
.esg-article-prose h3,.esg-policy-prose h3{margin:1.4em 0 .5em;font-family:"Be Vietnam Pro",sans-serif;font-size:18.5px;font-weight:700;line-height:1.38;color:#4C1D95}
.esg-article-prose p,.esg-policy-prose p{margin:0 0 1.05em}
.esg-article-prose ul,.esg-article-prose ol,.esg-policy-prose ul,.esg-policy-prose ol{margin:.5em 0 1.25em;padding-left:1.35em}
.esg-article-prose ul,.esg-policy-prose ul{list-style:disc}
.esg-article-prose ol,.esg-policy-prose ol{list-style:decimal}
.esg-article-prose li,.esg-policy-prose li{margin-bottom:.45em}
.esg-article-prose a,.esg-policy-prose a{color:#7C3AED;text-decoration:underline;text-underline-offset:3px}
.esg-article-prose a:hover,.esg-policy-prose a:hover{color:#5B21B6}
.esg-article-prose blockquote,.esg-policy-prose blockquote{margin:1.4em 0;padding:14px 18px;border-left:4px solid #7C3AED;background:#FAF8FF;border-radius:0 12px 12px 0;color:#14241E;font-style:italic}
.esg-article-hero-fig{margin:0 0 28px;border-radius:16px;overflow:hidden;border:1px solid #E9E3F5;box-shadow:0 12px 32px -16px rgba(76,29,149,.22);background:#FAF8FF}
.esg-article-hero-fig img{display:block;width:100%;max-height:460px;object-fit:cover}
.esg-article-cta{margin-top:36px;padding:24px;border-radius:16px;border:1px solid #D4C5F0;background:linear-gradient(135deg,#FAF8FF 0%,#FDF6E9 100%);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px}
.single-product.esg-doc-single-product .hero-section,.single-product.esg-doc-single-product .woocommerce-breadcrumb{display:none!important}
.single-product.esg-doc-single-product .ct-container{max-width:100%!important;padding-inline:0!important;width:100%!important}
@media (max-width:480px){.stitch-wp-wrap [role="tablist"]:not([aria-label="Trạng thái đơn hàng"]){display:inline-flex;flex-wrap:wrap;justify-content:center;max-width:100%;border-radius:16px!important;gap:4px}.stitch-wp-wrap button[role="tab"]:not(.esg-shopee-tab){padding:9px 14px!important;font-size:12px!important;min-height:44px!important}}
@media (prefers-reduced-motion: reduce){
.esg-hero-stagger,.esg-ambient-blob,.esg-panel-animate{animation:none!important;opacity:1!important;transform:none!important}
.esg-motion-ready [data-esg-reveal]{opacity:1!important;transform:none!important;transition:none!important}
.esg-stroke-path,.esg-wave-draw path{stroke-dashoffset:0!important;transition:none!important}
.esg-marquee-track{animation:none!important;width:100%!important;flex-wrap:wrap;justify-content:center}
.esg-marquee-dup,.esg-marquee-mask-left,.esg-marquee-mask-right{display:none!important}
.esg-why-line,.esg-why-circle,.esg-deck-card,.esg-card-lift,.esg-topic-pill,.esg-testimonials-wrap,.esg-pkg-card,.esg-stat-violet-card,.esg-social-circle,.esg-social-zalo--footer,.esg-dock-btn,.esg-related-post-card,.esg-esg-node,.esg-esg-progress{transition:none!important}
}
';
		wp_register_style( 'esg-community-base', false, [ 'esg-google-fonts', 'esg-material-symbols' ], '1.1.0' );
		wp_enqueue_style( 'esg-community-base' );
		wp_add_inline_style( 'esg-community-base', trim( $base_css ) );

		wp_register_script( 'esg-community-ui', false, [], '1.1.0', true );
		wp_enqueue_script( 'esg-community-ui' );
		wp_add_inline_script( 'esg-community-ui', self::get_frontend_js() );
	}

	/**
	 * Lightweight vanilla JS for interactive motion, tabs, stat deck, count-up, marquee/testimonials, and blog filters.
	 */
	private static function get_frontend_js(): string {
		return <<<'JS'
(function () {
  var reducedMotion = false;
  try {
    reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  } catch (e) {}

  // 1. Sticky Header Scroll Feedback
  var siteHeader = document.querySelector('header#header') || document.querySelector('.ct-header');
  if (siteHeader) {
    var syncHeader = function () {
      siteHeader.classList.toggle('is-scrolled', window.scrollY > 24);
    };
    window.addEventListener('scroll', syncHeader, { passive: true });
    syncHeader();
  }

  // 2. Scroll Reveal, SVG Stroke Draw & Single-Shot Count-Up via IntersectionObserver
  function animateCount(el) {
    if (el.getAttribute('data-esg-counted') === '1') return;
    el.setAttribute('data-esg-counted', '1');
    var target = parseFloat(el.getAttribute('data-esg-target') || '0');
    var prefix = el.getAttribute('data-esg-prefix') || '';
    var suffix = el.getAttribute('data-esg-suffix') || '';
    var useComma = el.getAttribute('data-esg-format') === 'comma';
    if (!target || reducedMotion) {
      var doneText = useComma ? Math.round(target).toLocaleString('en-US') : String(Math.round(target));
      el.textContent = prefix + doneText + suffix;
      return;
    }
    var duration = 900;
    var startTs = null;
    function step(ts) {
      if (!startTs) startTs = ts;
      var progress = Math.min((ts - startTs) / duration, 1);
      var eased = 1 - Math.pow(1 - progress, 3);
      var current = Math.round(target * eased);
      var formatted = useComma ? current.toLocaleString('en-US') : String(current);
      el.textContent = prefix + formatted + suffix;
      if (progress < 1) {
        window.requestAnimationFrame(step);
      } else {
        var finalNum = useComma ? Math.round(target).toLocaleString('en-US') : String(Math.round(target));
        el.textContent = prefix + finalNum + suffix;
      }
    }
    window.requestAnimationFrame(step);
  }

  var revealTargets = document.querySelectorAll('[data-esg-reveal], [data-esg-stroke], [data-esg-count]');
  if (revealTargets.length > 0) {
    if (reducedMotion || !('IntersectionObserver' in window)) {
      revealTargets.forEach(function (el) {
        if (el.hasAttribute('data-esg-reveal') || el.hasAttribute('data-esg-stroke')) {
          el.classList.add('is-visible');
        }
        if (el.hasAttribute('data-esg-count') && reducedMotion) {
          animateCount(el);
        }
      });
    } else {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          var target = entry.target;
          if (target.hasAttribute('data-esg-reveal') || target.hasAttribute('data-esg-stroke')) {
            target.classList.add('is-visible');
          }
          if (target.hasAttribute('data-esg-count')) {
            animateCount(target);
          }
          io.unobserve(target);
        });
      }, { threshold: 0.14, rootMargin: '0px 0px 60px 0px' });

      revealTargets.forEach(function (el) {
        io.observe(el);
      });
    }
  }

  // 3. Interactive Tilted Stat Deck (Bring-to-Front Card Stack)
  document.querySelectorAll('[data-esg-deck]').forEach(function (deck) {
    var cards = Array.prototype.slice.call(deck.querySelectorAll('[data-esg-deck-card]'));
    var nextBtn = deck.parentElement ? deck.parentElement.querySelector('[data-esg-deck-next]') : null;
    var statusEl = deck.parentElement ? deck.parentElement.querySelector('[data-esg-deck-status]') : null;
    if (cards.length < 2) return;
    var activeIdx = 0;

    function syncDeck() {
      var total = cards.length;
      cards.forEach(function (card, idx) {
        var pos = (idx - activeIdx + total) % total;
        card.setAttribute('data-deck-pos', String(pos));
        card.setAttribute('aria-current', pos === 0 ? 'true' : 'false');
      });
      if (statusEl) {
        statusEl.textContent = (activeIdx + 1) + ' / ' + total;
      }
    }

    cards.forEach(function (card, idx) {
      card.addEventListener('click', function () {
        if (idx === activeIdx) {
          activeIdx = (activeIdx + 1) % cards.length;
        } else {
          activeIdx = idx;
        }
        syncDeck();
      });
    });

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        activeIdx = (activeIdx + 1) % cards.length;
        syncDeck();
      });
    }

    syncDeck();
  });

  // 4. Collapsible Masonry Testimonials Toggle
  document.querySelectorAll('[data-esg-testimonials-section]').forEach(function (sec) {
    var wrap = sec.querySelector('[data-esg-testimonials-wrap]');
    var btn = sec.querySelector('[data-esg-testimonials-toggle]');
    var label = sec.querySelector('[data-esg-testimonials-label]');
    if (!wrap || !btn) return;
    btn.addEventListener('click', function () {
      var expanded = wrap.classList.toggle('is-expanded');
      btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      if (label) {
        label.textContent = expanded ? 'Thu Gọn Đánh Giá' : 'Xem Tất Cả Đánh Giá (8)';
      }
    });
  });

  // 5. Homepage & Pricing Audience Tabs (supports ?tab=individual or ?tab=youth)
  var urlTabParam = '';
  try {
    urlTabParam = (new URLSearchParams(window.location.search).get('tab') || '').toLowerCase();
  } catch (e) {}
  if (urlTabParam === 'youth') {
    urlTabParam = 'individual';
  }

  document.querySelectorAll('[data-esg-tabs]').forEach(function (root) {
    var tabs = root.querySelectorAll('[role="tab"]');
    var subtitle = root.querySelector('[data-esg-tab-subtitle]');
    var panels = root.querySelectorAll('[data-esg-panel]');
    var cards = root.querySelectorAll('[data-esg-audience]');

    function activateTab(tab) {
      var target = tab.getAttribute('data-esg-tab');
      tabs.forEach(function (btn) {
        var active = btn === tab;
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
        btn.classList.toggle('bg-violet-cta', active);
        btn.classList.toggle('text-on-violet-cta', active);
        btn.classList.toggle('text-slate-green', !active);
      });
      if (subtitle) {
        var msg = tab.getAttribute('data-esg-subtitle');
        if (msg) subtitle.textContent = msg;
      }
      if (panels.length > 0) {
        panels.forEach(function (panel) {
          if (panel.getAttribute('data-esg-panel') === target) {
            panel.removeAttribute('hidden');
            if (!reducedMotion) {
              panel.classList.remove('esg-panel-animate');
              void panel.offsetWidth;
              panel.classList.add('esg-panel-animate');
            }
          } else {
            panel.setAttribute('hidden', 'hidden');
            panel.classList.remove('esg-panel-animate');
          }
        });
      } else {
        cards.forEach(function (card) {
          var aud = (card.getAttribute('data-esg-audience') || '').split(',');
          var match = target === 'all' || aud.indexOf(target) !== -1;
          card.style.opacity = match ? '1' : '0.68';
          card.style.transform = match ? '' : 'scale(0.985)';
        });
      }
    }

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        activateTab(tab);
      });
    });

    if (urlTabParam) {
      tabs.forEach(function (tab) {
        if (tab.getAttribute('data-esg-tab') === urlTabParam) {
          activateTab(tab);
        }
      });
    }
  });

  // 6. Blog Category Hub Filters, ?cat= Sync & DOC-Style Pagination
  document.querySelectorAll('[data-esg-blog]').forEach(function (blogRoot) {
    var filterBtns = blogRoot.querySelectorAll('[data-esg-cat]');
    var cards = Array.prototype.slice.call(blogRoot.querySelectorAll('.esg-blog-card'));
    var pager = blogRoot.querySelector('[data-esg-pagination]');
    var perPage = 6;
    var activeCat = 'all';
    var currentPage = 1;

    var params = new URLSearchParams(window.location.search);
    var initCat = params.get('cat');
    if (initCat) {
      filterBtns.forEach(function (btn) {
        if (btn.getAttribute('data-esg-cat') === initCat) {
          activeCat = initCat;
          filterBtns.forEach(function (b) {
            var active = b === btn;
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
            b.classList.toggle('text-pine-charcoal', !active);
          });
        }
      });
    }

    function makePageBtn(label, page, disabled, isActive, ariaLabel) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'esg-page-btn' + (isActive ? ' is-active' : '');
      btn.textContent = label;
      btn.disabled = !!disabled;
      if (isActive) btn.setAttribute('aria-current', 'page');
      if (ariaLabel) btn.setAttribute('aria-label', ariaLabel);
      btn.addEventListener('click', function () {
        if (disabled || page === currentPage) return;
        currentPage = page;
        applyBlogFilter(true);
      });
      return btn;
    }

    function applyBlogFilter(scrollTop) {
      var matched = cards.filter(function (card) {
        var cats = (card.getAttribute('data-cats') || '').split(',');
        return activeCat === 'all' || cats.indexOf(activeCat) !== -1;
      });
      var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
      if (currentPage > totalPages) currentPage = totalPages;
      var start = (currentPage - 1) * perPage;
      var end = start + perPage;

      cards.forEach(function (card) { card.setAttribute('hidden', 'hidden'); });
      matched.slice(start, end).forEach(function (card) { card.removeAttribute('hidden'); });

      if (pager) {
        pager.innerHTML = '';
        if (totalPages > 1) {
          pager.removeAttribute('hidden');
          pager.appendChild(makePageBtn('«', 1, currentPage === 1, false, 'Trang đầu'));
          pager.appendChild(makePageBtn('‹', Math.max(1, currentPage - 1), currentPage === 1, false, 'Trang trước'));
          for (var p = 1; p <= totalPages; p++) {
            pager.appendChild(makePageBtn(String(p), p, false, p === currentPage, 'Trang ' + p));
          }
          pager.appendChild(makePageBtn('›', Math.min(totalPages, currentPage + 1), currentPage === totalPages, false, 'Trang sau'));
          pager.appendChild(makePageBtn('»', totalPages, currentPage === totalPages, false, 'Trang cuối'));
        } else {
          pager.setAttribute('hidden', 'hidden');
        }
      }

      if (scrollTop && pager) {
        var grid = blogRoot.querySelector('.esg-blog-grid');
        if (grid && grid.scrollIntoView) {
          grid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    }

    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeCat = btn.getAttribute('data-esg-cat') || 'all';
        currentPage = 1;
        filterBtns.forEach(function (b) {
          var active = b === btn;
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
          b.classList.toggle('text-pine-charcoal', !active);
        });
        applyBlogFilter(false);
      });
    });

    applyBlogFilter(false);
  });

  // 7. Auth Portal WCAG Error Focus & Password Visibility Toggle
  var errSummary = document.getElementById('esg-auth-error-summary');
  if (errSummary) {
    try { errSummary.focus({ preventScroll: false }); } catch (e) {}
  }

  document.querySelectorAll('[data-esg-pw-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-esg-pw-toggle');
      var input = targetId ? document.getElementById(targetId) : null;
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
      var icon = btn.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = show ? 'visibility_off' : 'visibility';
      var eyeOpen = btn.querySelector('.esg-eye-open');
      var eyeOff = btn.querySelector('.esg-eye-off');
      if (eyeOpen && eyeOff) {
        if (show) { eyeOpen.setAttribute('hidden', ''); eyeOff.removeAttribute('hidden'); }
        else { eyeOff.setAttribute('hidden', ''); eyeOpen.removeAttribute('hidden'); }
      }
    });
  });

  // 8. Member Account Order Tabs, Search Filter & Payment/Cancel Modals
  document.querySelectorAll('[data-esg-shopee-orders]').forEach(function (root) {
    var activeBucket = root.getAttribute('data-initial-filter') || 'all';
    var query = '';
    var tabs = root.querySelectorAll('[data-order-tab]');
    var cards = root.querySelectorAll('[data-esg-order-card]');
    var emptyBox = root.querySelector('[data-esg-orders-empty]');
    var searchInput = root.querySelector('[data-esg-order-search]');

    function applyOrderFilter() {
      var visible = 0;
      cards.forEach(function (card) {
        var bucket = card.getAttribute('data-order-bucket') || '';
        var haystack = card.getAttribute('data-order-search') || '';
        var okBucket = activeBucket === 'all' || bucket === activeBucket;
        var okSearch = !query || haystack.indexOf(query) !== -1;
        var show = okBucket && okSearch;
        if (show) {
          card.removeAttribute('hidden');
          visible++;
        } else {
          card.setAttribute('hidden', 'hidden');
        }
      });
      if (emptyBox) {
        if (visible > 0) {
          emptyBox.setAttribute('hidden', 'hidden');
        } else {
          emptyBox.removeAttribute('hidden');
        }
      }
    }

    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        activeBucket = tab.getAttribute('data-order-tab') || 'all';
        tabs.forEach(function (t) {
          var active = t === tab;
          t.setAttribute('aria-selected', active ? 'true' : 'false');
          t.classList.toggle('is-active', active);
        });
        applyOrderFilter();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        query = (searchInput.value || '').trim().toLowerCase();
        applyOrderFilter();
      });
    }

    applyOrderFilter();
  });

  var openModalEl = null;
  var lastTriggerEl = null;

  function openModal(modal, trigger) {
    if (!modal) return;
    lastTriggerEl = trigger || document.activeElement;
    openModalEl = modal;
    modal.removeAttribute('hidden');
    document.body.style.overflow = 'hidden';
    var firstFocus = modal.querySelector('button, [href], input, select, textarea');
    if (firstFocus) {
      try { firstFocus.focus(); } catch (e) {}
    }
  }

  function closeModal() {
    if (!openModalEl) return;
    openModalEl.setAttribute('hidden', 'hidden');
    document.body.style.overflow = '';
    if (lastTriggerEl && typeof lastTriggerEl.focus === 'function') {
      try { lastTriggerEl.focus(); } catch (e) {}
    }
    openModalEl = null;
    lastTriggerEl = null;
  }

  document.querySelectorAll('[data-esg-open-pay]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var oid = btn.getAttribute('data-esg-open-pay');
      openModal(document.getElementById('esg-pay-modal-' + oid), btn);
    });
  });

  document.querySelectorAll('[data-esg-open-cancel]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var oid = btn.getAttribute('data-esg-open-cancel');
      openModal(document.getElementById('esg-cancel-modal-' + oid), btn);
    });
  });

  document.querySelectorAll('[data-esg-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', closeModal);
  });

  document.querySelectorAll('.esg-modal-backdrop').forEach(function (backdrop) {
    backdrop.addEventListener('click', function (e) {
      if (e.target === backdrop) closeModal();
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && openModalEl) {
      closeModal();
    }
    if (e.key === 'Escape') {
      document.querySelectorAll('[data-esg-mobile-drawer]').forEach(function (dr) {
        if (!dr.hasAttribute('hidden')) {
          dr.setAttribute('hidden', 'hidden');
          document.body.classList.remove('esg-drawer-open');
          document.querySelectorAll('[data-esg-mobile-toggle]').forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
          var toggle = document.querySelector('[data-esg-mobile-toggle][aria-controls="' + dr.id + '"]');
          if (toggle && typeof toggle.focus === 'function') {
            try { toggle.focus(); } catch (err) {}
          }
        }
      });
    }
  });

  // Desktop navigation disclosures
  var navGroups = Array.prototype.slice.call(document.querySelectorAll('[data-esg-nav-group]'));
  function setNavGroup(group, open, pinned) {
    var button = group.querySelector('[data-esg-nav-toggle]');
    var panel = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!button || !panel) return;
    group.classList.toggle('is-open', open);
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    panel.hidden = !open;
    if (!open) group.removeAttribute('data-esg-nav-pinned');
    else if (pinned) group.setAttribute('data-esg-nav-pinned', 'true');
  }
  function openNavGroup(group, pinned) {
    navGroups.forEach(function (other) {
      if (other !== group) setNavGroup(other, false, false);
    });
    setNavGroup(group, true, pinned);
  }
  navGroups.forEach(function (group) {
    var button = group.querySelector('[data-esg-nav-toggle]');
    if (!button) return;
    group.addEventListener('pointerenter', function (event) {
      if (event.pointerType === 'mouse') openNavGroup(group, false);
    });
    group.addEventListener('pointerleave', function (event) {
      if (event.pointerType === 'mouse' && !group.hasAttribute('data-esg-nav-pinned') && !group.contains(document.activeElement)) {
        setNavGroup(group, false, false);
      }
    });
    button.addEventListener('click', function () {
      if (group.hasAttribute('data-esg-nav-pinned')) setNavGroup(group, false, false);
      else openNavGroup(group, true);
    });
    group.addEventListener('focusout', function (event) {
      if (!group.contains(event.relatedTarget)) setNavGroup(group, false, false);
    });
    group.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
        event.preventDefault();
        event.stopPropagation();
        setNavGroup(group, false, false);
        button.focus();
      }
    });
  });
  document.addEventListener('click', function (event) {
    navGroups.forEach(function (group) {
      if (!group.contains(event.target)) setNavGroup(group, false, false);
    });
  });

  // Account disclosure
  var accountControls = Array.prototype.slice.call(document.querySelectorAll('[data-esg-account]'));
  function closeAccount(control, returnFocus) {
    var button = control.querySelector('[data-esg-account-toggle]');
    var panel = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!button || !panel) return;
    button.setAttribute('aria-expanded', 'false');
    panel.hidden = true;
    if (returnFocus) button.focus();
  }
  accountControls.forEach(function (control) {
    var button = control.querySelector('[data-esg-account-toggle]');
    var panel = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!button || !panel) return;
    button.addEventListener('click', function () {
      var wasOpen = button.getAttribute('aria-expanded') === 'true';
      accountControls.forEach(function (other) { closeAccount(other, false); });
      if (!wasOpen) {
        button.setAttribute('aria-expanded', 'true');
        panel.hidden = false;
      }
    });
  });
  document.addEventListener('click', function (event) {
    accountControls.forEach(function (control) {
      if (!control.contains(event.target)) closeAccount(control, false);
    });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    accountControls.forEach(function (control) {
      var button = control.querySelector('[data-esg-account-toggle]');
      if (button && button.getAttribute('aria-expanded') === 'true') closeAccount(control, true);
    });
  });

  // 9. Mobile Header Drawer Toggle
  document.querySelectorAll('[data-esg-mobile-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('aria-controls');
      var drawer = targetId ? document.getElementById(targetId) : null;
      if (!drawer) return;
      var open = drawer.hasAttribute('hidden');
      if (open) {
        drawer.removeAttribute('hidden');
        btn.setAttribute('aria-expanded', 'true');
        document.body.classList.add('esg-drawer-open');
      } else {
        drawer.setAttribute('hidden', 'hidden');
        btn.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('esg-drawer-open');
      }
    });
  });

  // 10. Scroll-Drawn Vertical E -> S -> G Spine Progress
  var spines = document.querySelectorAll('[data-esg-spine]');
  if (spines.length > 0) {
    function syncSpines() {
      var vh = window.innerHeight || 800;
      spines.forEach(function (spine) {
        var bar = spine.querySelector('[data-esg-spine-progress]');
        var nodes = spine.querySelectorAll('[data-esg-node]');
        if (!bar) return;
        if (reducedMotion) {
          bar.style.height = 'calc(100% - 48px)';
          nodes.forEach(function (n) { n.classList.add('is-active'); });
          return;
        }
        var rect = spine.getBoundingClientRect();
        var total = Math.max(rect.height, 1);
        var ratio = Math.max(0.12, Math.min(1, (vh * 0.68 - rect.top) / total));
        bar.style.height = Math.round(ratio * 100) + '%';
        nodes.forEach(function (n, idx) {
          var threshold = idx === 0 ? 0.1 : (idx === 1 ? 0.45 : 0.8);
          n.classList.toggle('is-active', ratio >= threshold);
        });
      });
    }
    window.addEventListener('scroll', syncSpines, { passive: true });
    window.addEventListener('resize', syncSpines, { passive: true });
    syncSpines();
  }
})();
JS;
	}

	/**
	 * Register private Custom Post Type to persist B2B consultation inquiries.
	 */
	public static function register_inquiry_cpt(): void {
		register_post_type( self::INQUIRY_CPT, [
			'labels' => [
				'name'          => 'Yêu cầu Tư vấn B2B',
				'singular_name' => 'Yêu cầu Tư vấn',
				'menu_name'     => 'Tư vấn B2B',
				'all_items'     => 'Tất cả yêu cầu',
			],
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => [ 'title' ],
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'show_in_rest'        => false,
		] );
	}

	/**
	 * Add structured columns in WP Admin for B2B inquiries.
	 */
	public static function inquiry_admin_columns( array $columns ): array {
		return [
			'cb'           => $columns['cb'] ?? '<input type="checkbox" />',
			'title'        => 'Khách hàng / Doanh nghiệp',
			'work_email'   => 'Email',
			'phone'        => 'Số điện thoại',
			'company_size' => 'Quy mô',
			'needs'        => 'Nhu cầu',
			'date'         => 'Thời gian gửi',
		];
	}

	/**
	 * Render custom column values for esg_inquiry CPT.
	 */
	public static function inquiry_admin_column_content( string $column, int $post_id ): void {
		$value = get_post_meta( $post_id, '_esg_' . $column, true );
		if ( 'needs' === $column && is_array( $value ) ) {
			echo esc_html( implode( ', ', $value ) );
			return;
		}
		echo esc_html( is_scalar( $value ) ? (string) $value : '—' );
	}

	/**
	 * Register read-only detail metabox for inquiries in WP Admin.
	 */
	public static function register_inquiry_metabox(): void {
		add_meta_box(
			'esg_inquiry_details',
			'Chi tiết Yêu cầu Tư vấn B2B',
			static function ( \WP_Post $post ): void {
				$fields = [
					'Họ và tên'     => get_post_meta( $post->ID, '_esg_full_name', true ),
					'Email'         => get_post_meta( $post->ID, '_esg_work_email', true ),
					'Số điện thoại' => get_post_meta( $post->ID, '_esg_phone', true ),
					'Công ty'       => get_post_meta( $post->ID, '_esg_company_name', true ),
					'Quy mô'        => get_post_meta( $post->ID, '_esg_company_size', true ),
					'Nhu cầu'       => implode( ', ', (array) get_post_meta( $post->ID, '_esg_needs', true ) ),
					'Ghi chú'       => get_post_meta( $post->ID, '_esg_notes', true ),
				];
				echo '<table class="form-table"><tbody>';
				foreach ( $fields as $label => $val ) {
					echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( (string) $val ) ) . '</td></tr>';
				}
				echo '</tbody></table>';
			},
			self::INQUIRY_CPT,
			'normal',
			'high'
		);
	}

	/**
	 * Handle B2B Contact Form POST securely via admin-post.php.
	 */
	public static function handle_inquiry_submit(): void {
		$redirect_base = wp_get_referer() ?: home_url( '/lien-he/' );
		$redirect_base = remove_query_arg( [ 'inquiry', 'reason' ], $redirect_base );

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_safe_redirect( home_url( '/lien-he/' ) );
			exit;
		}

		$nonce = isset( $_POST[ self::INQUIRY_NONCE_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::INQUIRY_NONCE_NAME ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::INQUIRY_NONCE_ACT ) ) {
			self::redirect_inquiry_status( $redirect_base, 'error', 'nonce' );
		}

		// Honeypot check: bots fill hidden field; respond silently as success.
		if ( ! empty( $_POST['company_website'] ) ) {
			self::redirect_inquiry_status( $redirect_base, 'success' );
		}

		// Check rate limit upfront (max 5 valid submissions per 10 minutes per IP).
		$ip_hash = md5( self::get_client_ip() );
		$rl_key  = 'esg_inq_rl_' . $ip_hash;
		$count   = (int) get_transient( $rl_key );
		if ( $count >= 5 ) {
			self::redirect_inquiry_status( $redirect_base, 'error', 'rate_limit' );
		}

		$full_name    = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
		$work_email   = isset( $_POST['work_email'] ) ? sanitize_email( wp_unslash( $_POST['work_email'] ) ) : '';
		$phone_raw    = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$company_name = isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '';
		$size_raw     = isset( $_POST['company_size'] ) ? sanitize_key( wp_unslash( $_POST['company_size'] ) ) : '';
		$notes        = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( '' === $full_name || ! is_email( $work_email ) || ! preg_match( '/^[0-9+\-\.\s\(\)]{8,20}$/', $phone_raw ) ) {
			self::redirect_inquiry_status( $redirect_base, 'error', 'validation' );
		}

		set_transient( $rl_key, $count + 1, 10 * MINUTE_IN_SECONDS );

		$allowed_sizes = [
			'under-50' => 'Dưới 50 nhân sự (SME nhỏ)',
			'50-200'   => '50 – 200 nhân sự (SME vừa)',
			'over-200' => 'Trên 200 nhân sự (Doanh nghiệp lớn)',
		];
		$company_size_label = $allowed_sizes[ $size_raw ] ?? 'Chưa chọn';

		$allowed_needs = [
			'training'              => 'Đào tạo nội bộ ESG',
			'sustainability-report' => 'Lập báo cáo phát triển bền vững',
			'emissions-reduction'   => 'Đo lường và giảm phát thải doanh nghiệp',
			'bulk-pack-b'           => 'Mua Gói B cho nhiều tài khoản',
		];
		$needs_labels = [];
		if ( isset( $_POST['needs'] ) && is_array( $_POST['needs'] ) ) {
			foreach ( wp_unslash( $_POST['needs'] ) as $need_key ) {
				$clean_key = sanitize_key( (string) $need_key );
				if ( isset( $allowed_needs[ $clean_key ] ) ) {
					$needs_labels[] = $allowed_needs[ $clean_key ];
				}
			}
		}

		$title = $company_name ? sprintf( '%s (%s)', $full_name, $company_name ) : $full_name;
		$post_id = wp_insert_post( [
			'post_type'   => self::INQUIRY_CPT,
			'post_title'  => $title,
			'post_status' => 'private',
		], true );

		if ( is_wp_error( $post_id ) ) {
			self::redirect_inquiry_status( $redirect_base, 'error', 'server' );
		}

		update_post_meta( $post_id, '_esg_full_name', $full_name );
		update_post_meta( $post_id, '_esg_work_email', $work_email );
		update_post_meta( $post_id, '_esg_phone', $phone_raw );
		update_post_meta( $post_id, '_esg_company_name', $company_name );
		update_post_meta( $post_id, '_esg_company_size', $company_size_label );
		update_post_meta( $post_id, '_esg_needs', $needs_labels );
		update_post_meta( $post_id, '_esg_notes', $notes );

		// Send notification email (LocalWP routes this into Mailpit).
		$admin_email = sanitize_email( (string) get_option( 'admin_email' ) );
		if ( is_email( $admin_email ) ) {
			$subject = '[ESG Community] Yêu cầu tư vấn B2B mới: ' . $title;
			$body    = implode( "\n", [
				'Có yêu cầu tư vấn mới từ website ESG Community:',
				'',
				'Họ và tên: ' . $full_name,
				'Email: ' . $work_email,
				'Số điện thoại: ' . $phone_raw,
				'Công ty: ' . ( $company_name ?: '—' ),
				'Quy mô: ' . $company_size_label,
				'Nhu cầu: ' . ( $needs_labels ? implode( ', ', $needs_labels ) : '—' ),
				'Ghi chú: ' . ( $notes ?: '—' ),
				'',
				'Xem chi tiết tại WP Admin: ' . admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
			] );
			wp_mail( $admin_email, $subject, $body );
		}

		self::redirect_inquiry_status( $redirect_base, 'success' );
	}

	private static function redirect_inquiry_status( string $base, string $status, string $reason = '' ): void {
		$args = [ 'inquiry' => $status ];
		if ( '' !== $reason ) {
			$args['reason'] = $reason;
		}
		wp_safe_redirect( add_query_arg( $args, $base ) . '#inquiry-status' );
		exit;
	}

	private static function get_client_ip(): string {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '127.0.0.1';
	}

	/**
	 * Render secure B2B consultation form matching the Stitch card layout.
	 */
	public static function render_contact_form_shortcode( $atts = [] ): string {
		$atts    = shortcode_atts( [ 'compact' => 'no' ], (array) $atts, 'esg_contact_form' );
		$compact = 'yes' === $atts['compact'];
		$status = isset( $_GET['inquiry'] ) ? sanitize_key( wp_unslash( $_GET['inquiry'] ) ) : '';
		$reason = isset( $_GET['reason'] ) ? sanitize_key( wp_unslash( $_GET['reason'] ) ) : '';

		ob_start();
		?>
		<div id="inquiry-status">
			<?php if ( 'success' === $status ) : ?>
				<div role="status" class="mb-6 flex items-start gap-3 rounded-md border border-emerald-bright bg-eco-pill p-4 text-on-eco-pill">
					<span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">check_circle</span>
					<div class="font-body text-body-sm">
						<strong>Đã ghi nhận yêu cầu tư vấn!</strong> Đội ngũ chuyên gia ESG Community sẽ phản hồi đề xuất sơ bộ qua email trong vòng 24 giờ làm việc.
					</div>
				</div>
			<?php elseif ( 'error' === $status ) : ?>
				<?php
				$err_msg = 'Vui lòng kiểm tra lại Họ tên, Email hợp lệ và Số điện thoại.';
				if ( 'nonce' === $reason ) {
					$err_msg = 'Phiên gửi biểu mẫu đã hết hạn bảo mật. Vui lòng tải lại trang và thử lại.';
				} elseif ( 'rate_limit' === $reason ) {
					$err_msg = 'Bạn đã gửi quá nhiều yêu cầu liên tiếp. Vui lòng thử lại sau ít phút.';
				}
				?>
				<div role="alert" class="mb-6 flex items-start gap-3 rounded-md border border-error bg-error/10 p-4 text-error">
					<span class="material-symbols-outlined text-[20px] shrink-0" aria-hidden="true">error</span>
					<div class="font-body text-body-sm"><?php echo esc_html( $err_msg ); ?></div>
				</div>
			<?php endif; ?>
		</div>

		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="flex flex-col gap-5 esg-contact-form<?php echo $compact ? ' esg-contact-form--compact' : ''; ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::INQUIRY_ACTION ); ?>">
			<?php wp_nonce_field( self::INQUIRY_NONCE_ACT, self::INQUIRY_NONCE_NAME ); ?>
			<div class="esg-sr-trap" aria-hidden="true">
				<label for="esg-company-website">Website</label>
				<input id="esg-company-website" name="company_website" type="text" value="" tabindex="-1" autocomplete="off">
			</div>

			<div class="grid grid-cols-1 md:grid-cols-2 gap-5 esg-contact-fields">
				<div class="flex flex-col gap-1.5">
					<label for="full-name" data-design-text-token="label-md" class="font-label text-label-md text-pine-charcoal"><?php echo $compact ? 'Tên' : 'Họ và tên (*)'; ?></label>
					<input id="full-name" name="full_name" type="text" required maxlength="120" placeholder="<?php echo $compact ? 'Nhập tên của bạn' : 'Nguyễn Minh Anh'; ?>" class="h-11 w-full rounded-sm border border-border-strong bg-surface-card px-4 font-body text-body-md text-pine-charcoal placeholder:text-slate-green/60 focus:border-violet-cta focus:outline-none focus:ring-2 focus:ring-violet-cta/20">
				</div>

				<div class="flex flex-col gap-1.5">
					<label for="work-email" data-design-text-token="label-md" class="font-label text-label-md text-pine-charcoal"><?php echo $compact ? 'Email' : 'Email doanh nghiệp (*)'; ?></label>
					<input id="work-email" name="work_email" type="email" required maxlength="160" placeholder="<?php echo $compact ? 'Nhập email của bạn' : 'minhanh@congty.vn'; ?>" class="h-11 w-full rounded-sm border border-border-strong bg-surface-card px-4 font-body text-body-md text-pine-charcoal placeholder:text-slate-green/60 focus:border-violet-cta focus:outline-none focus:ring-2 focus:ring-violet-cta/20">
				</div>
				<?php if ( ! $compact ) : ?>
			</div>

			<div class="grid grid-cols-1 md:grid-cols-2 gap-5 esg-contact-fields">
				<?php endif; ?>
				<div class="flex flex-col gap-1.5">
					<label for="phone" data-design-text-token="label-md" class="font-label text-label-md text-pine-charcoal"><?php echo $compact ? 'Điện thoại' : 'Số điện thoại (*)'; ?></label>
					<input id="phone" name="phone" type="tel" required maxlength="20" pattern="[0-9+\-\.\s\(\)]{8,20}" placeholder="<?php echo $compact ? 'Nhập số điện thoại' : '0901 234 567'; ?>" class="h-11 w-full rounded-sm border border-border-strong bg-surface-card px-4 font-body text-body-md text-pine-charcoal placeholder:text-slate-green/60 focus:border-violet-cta focus:outline-none focus:ring-2 focus:ring-violet-cta/20">
				</div>

				<?php if ( ! $compact ) : ?>
				<div class="flex flex-col gap-1.5">
					<label for="company-size" data-design-text-token="label-md" class="font-label text-label-md text-pine-charcoal">Quy mô nhân sự</label>
					<select id="company-size" name="company_size" class="h-11 w-full rounded-sm border border-border-strong bg-surface-card px-4 font-body text-body-md text-pine-charcoal focus:border-violet-cta focus:outline-none focus:ring-2 focus:ring-violet-cta/20">
						<option value="">Chọn quy mô nhân sự</option>
						<option value="under-50">Dưới 50 nhân sự (SME nhỏ)</option>
						<option value="50-200">50 – 200 nhân sự (SME vừa)</option>
						<option value="over-200">Trên 200 nhân sự (Doanh nghiệp lớn)</option>
					</select>
				</div>
				<?php endif; ?>
			</div>

			<?php if ( ! $compact ) : ?>
			<div class="flex flex-col gap-1.5">
				<label for="company-name" data-design-text-token="label-md" class="font-label text-label-md text-pine-charcoal">Tên công ty / Tổ chức</label>
				<input id="company-name" name="company_name" type="text" maxlength="160" placeholder="Công ty TNHH Sản xuất Xanh Việt Nam" class="h-11 w-full rounded-sm border border-border-strong bg-surface-card px-4 font-body text-body-md text-pine-charcoal placeholder:text-slate-green/60 focus:border-violet-cta focus:outline-none focus:ring-2 focus:ring-violet-cta/20">
			</div>

			<fieldset class="flex flex-col gap-2.5">
				<legend data-design-text-token="label-md" class="font-label text-label-md text-pine-charcoal mb-1">Nhu cầu quan tâm</legend>
				<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
					<label class="flex min-h-[44px] min-w-0 cursor-pointer items-center gap-3 rounded-sm border border-border-subtle bg-mint-canvas px-4 py-2.5 transition-colors hover:border-forest-primary">
						<input type="checkbox" name="needs[]" value="training" class="h-4 w-4 shrink-0 rounded border-border-strong text-violet-cta focus:ring-violet-cta">
						<span data-design-text-token="body-sm" class="min-w-0 font-body text-body-sm leading-snug text-pine-charcoal">Đào tạo nội bộ ESG</span>
					</label>
					<label class="flex min-h-[44px] min-w-0 cursor-pointer items-center gap-3 rounded-sm border border-border-subtle bg-mint-canvas px-4 py-2.5 transition-colors hover:border-forest-primary">
						<input type="checkbox" name="needs[]" value="sustainability-report" class="h-4 w-4 shrink-0 rounded border-border-strong text-violet-cta focus:ring-violet-cta">
						<span data-design-text-token="body-sm" class="min-w-0 font-body text-body-sm leading-snug text-pine-charcoal">Lập báo cáo phát triển bền vững</span>
					</label>
					<label class="flex min-h-[44px] min-w-0 cursor-pointer items-center gap-3 rounded-sm border border-border-subtle bg-mint-canvas px-4 py-2.5 transition-colors hover:border-forest-primary">
						<input type="checkbox" name="needs[]" value="emissions-reduction" class="h-4 w-4 shrink-0 rounded border-border-strong text-violet-cta focus:ring-violet-cta">
						<span data-design-text-token="body-sm" class="min-w-0 font-body text-body-sm leading-snug text-pine-charcoal">Đo lường &amp; giảm phát thải doanh nghiệp</span>
					</label>
					<label class="flex min-h-[44px] min-w-0 cursor-pointer items-center gap-3 rounded-sm border border-border-subtle bg-mint-canvas px-4 py-2.5 transition-colors hover:border-forest-primary">
						<input type="checkbox" name="needs[]" value="bulk-pack-b" class="h-4 w-4 shrink-0 rounded border-border-strong text-violet-cta focus:ring-violet-cta">
						<span data-design-text-token="body-sm" class="min-w-0 font-body text-body-sm leading-snug text-pine-charcoal">Mua Gói B cho nhiều tài khoản</span>
					</label>
				</div>
			</fieldset>
			<?php endif; ?>

			<div class="flex flex-col gap-1.5">
				<label for="notes" data-design-text-token="label-md" class="font-label text-label-md text-pine-charcoal"><?php echo $compact ? 'Tin nhắn của bạn' : 'Ghi chú thêm'; ?></label>
				<textarea id="notes" name="notes" rows="<?php echo $compact ? '5' : '3'; ?>" maxlength="2000" placeholder="<?php echo $compact ? 'Nhập tin nhắn của bạn' : 'Chia sẻ ngắn gọn mục tiêu hoặc thời điểm dự kiến triển khai...'; ?>" class="w-full rounded-sm border border-border-strong bg-surface-card px-4 py-3 font-body text-body-md text-pine-charcoal placeholder:text-slate-green/60 focus:border-violet-cta focus:outline-none focus:ring-2 focus:ring-violet-cta/20"></textarea>
			</div>

			<button data-component-id="button-primary" data-component-type="button" data-component-variant="primary" type="submit" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-violet-start to-violet-end px-7 py-3.5 text-on-violet-cta shadow-md transition-transform duration-state-change hover:-translate-y-0.5 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-cta focus-visible:ring-offset-2">
				<span data-design-text-token="label-lg" class="font-label text-label-lg text-on-violet-cta"><?php echo $compact ? 'Gửi tin nhắn' : 'Gửi yêu cầu tư vấn'; ?></span>
				<?php if ( $compact ) : ?>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
				<?php else : ?>
					<span class="material-symbols-outlined text-[18px]" aria-hidden="true">chevron_right</span>
				<?php endif; ?>
			</button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render dynamic WordPress Blog Hub preserving the exact 2-tier Stitch layout.
	 */
	public static function render_blog_hub_shortcode(): string {
		$all_posts = get_posts( [
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 24,
			'orderby'        => 'date',
			'order'          => 'DESC',
		] );

		if ( empty( $all_posts ) ) {
			return '<div class="mx-auto max-w-[1280px] px-container-pad py-14 text-center text-slate-green">Chưa có bài viết nào được xuất bản.</div>';
		}

		$featured = [];
		$regular  = [];
		foreach ( $all_posts as $post_obj ) {
			if ( count( $featured ) < 2 && '1' === get_post_meta( $post_obj->ID, '_esg_featured_post', true ) ) {
				$featured[] = $post_obj;
			} else {
				$regular[] = $post_obj;
			}
		}
		if ( count( $featured ) < 2 ) {
			$featured = array_slice( $all_posts, 0, 2 );
			$regular  = array_slice( $all_posts, 2 );
		}

		$categories = get_categories( [
			'hide_empty' => true,
			'orderby'    => 'name',
		] );

		ob_start();
		?>
		<div class="stitch-wp-wrap" data-esg-blog>
			<main id="top" class="flex-1">
				<section class="relative overflow-hidden bg-surface-card pt-10 pb-8">
					<div class="esg-doc-hero-dots" aria-hidden="true"></div>
					<div class="relative z-10 mx-auto max-w-[1280px] px-container-pad text-center">
						<nav aria-label="Breadcrumb" class="inline-flex items-center gap-2">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" data-design-text-token="label-md" class="font-label text-label-md text-slate-green hover:text-violet-story">Trang chủ</a>
							<span class="material-symbols-outlined text-[16px] text-slate-green" aria-hidden="true">chevron_right</span>
							<span data-design-text-token="label-md" class="font-label text-label-md text-violet-story">Blog kiến thức</span>
						</nav>
						<h1 data-design-text-token="display-lg" class="mt-3 font-display text-display-lg text-pine-charcoal">
							Blog Kiến Thức ESG
						</h1>
					</div>
				</section>

				<section class="relative overflow-hidden pb-14 pt-2">
					<div class="pointer-events-none absolute inset-x-0 bottom-0 h-[72%] bg-violet-story" aria-hidden="true">
						<svg viewBox="0 0 1440 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full -translate-y-[98%]" preserveAspectRatio="none">
							<path d="M0 96C260 28 540 8 840 48C1080 80 1290 68 1440 20V120H0V96Z" fill="#8C50DF"></path>
						</svg>
					</div>

					<div class="relative z-10 mx-auto max-w-[1280px] px-container-pad">
						<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
							<?php foreach ( $featured as $idx => $fpost ) : ?>
								<?php
								$thumb_url = get_the_post_thumbnail_url( $fpost->ID, 'large' ) ?: '';
								$cats      = get_the_category( $fpost->ID );
								$cat_name  = ! empty( $cats ) ? $cats[0]->name : 'Kiến thức ESG';
								$pill_cls  = 0 === $idx ? 'bg-lavender-tint text-on-lavender-tint' : 'bg-cream-warm text-pine-charcoal';
								?>
								<a href="<?php echo esc_url( get_permalink( $fpost->ID ) ); ?>" class="group relative flex min-h-[400px] flex-col justify-end overflow-hidden rounded-xl shadow-lg bg-pine-charcoal">
									<?php if ( $thumb_url ) : ?>
										<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( get_the_title( $fpost->ID ) ); ?>" width="640" height="400" loading="eager" decoding="async" fetchpriority="high" class="absolute inset-0 h-full w-full object-cover transition-transform duration-surface-enter group-hover:scale-105">
									<?php endif; ?>
									<div class="absolute inset-0 bg-gradient-to-t from-pine-charcoal/90 via-pine-charcoal/45 to-transparent"></div>
									<div class="relative z-10 flex items-end justify-between gap-4 p-8">
										<div class="flex flex-col items-start gap-3">
											<div class="flex items-center gap-3">
												<span data-design-text-token="label-sm" class="inline-flex rounded-full px-3.5 py-1 font-label text-label-sm uppercase <?php echo esc_attr( $pill_cls ); ?>"><?php echo esc_html( $cat_name ); ?></span>
												<span data-design-text-token="body-sm" class="font-body text-body-sm text-on-forest-primary tabular-nums"><?php echo esc_html( get_the_date( 'd/m/Y', $fpost->ID ) ); ?></span>
											</div>
											<h2 data-design-text-token="headline-md" class="font-headline text-headline-md text-on-forest-primary text-balance">
												<?php echo esc_html( get_the_title( $fpost->ID ) ); ?>
											</h2>
										</div>
										<span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface-card/25 text-on-forest-primary transition-colors group-hover:bg-violet-cta">
											<span class="material-symbols-outlined text-[22px]" aria-hidden="true">chevron_right</span>
										</span>
									</div>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				</section>

				<section class="mx-auto max-w-[1280px] px-container-pad py-14">
					<div class="esg-blog-filter-bar flex flex-wrap items-center justify-between gap-3 rounded-full border border-border-subtle p-2">
						<div class="flex flex-wrap items-center gap-1.5">
							<button type="button" data-esg-cat="all" aria-pressed="true" data-design-text-token="label-md" class="rounded-full px-5 py-2.5 font-label text-label-md transition-colors duration-state-change">
								Tất cả
							</button>
							<?php foreach ( $categories as $cat ) : ?>
								<?php if ( 'uncategorized' === $cat->slug || 'chua-phan-loai' === $cat->slug ) { continue; } ?>
								<button type="button" data-esg-cat="<?php echo esc_attr( $cat->slug ); ?>" aria-pressed="false" data-design-text-token="label-md" class="rounded-full px-4 py-2.5 font-label text-label-md text-pine-charcoal hover:bg-surface-card hover:text-violet-story transition-colors duration-state-change">
									<?php echo esc_html( $cat->name ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="esg-blog-grid mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-10 items-stretch">
						<?php foreach ( $regular as $index => $rpost ) : ?>
							<?php
							$thumb_url  = get_the_post_thumbnail_url( $rpost->ID, 'medium_large' ) ?: '';
							$cats       = get_the_category( $rpost->ID );
							$cat_slugs  = wp_list_pluck( $cats, 'slug' );
							$cat_label  = ! empty( $cats ) ? $cats[0]->name : 'Blog';
							$badge_cls  = ( 0 === $index % 2 ) ? 'bg-lavender-tint text-on-lavender-tint' : 'bg-cream-warm text-pine-charcoal';
							$permalink  = get_permalink( $rpost->ID );
							?>
							<article class="esg-blog-card group flex h-full flex-col" data-cats="<?php echo esc_attr( implode( ',', $cat_slugs ) ); ?>">
								<a href="<?php echo esc_url( $permalink ); ?>" class="block overflow-hidden rounded-xl bg-lavender-tint" style="aspect-ratio:5/3">
									<?php if ( $thumb_url ) : ?>
										<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( get_the_title( $rpost->ID ) ); ?>" width="768" height="460" loading="lazy" decoding="async" class="h-full w-full object-cover transition-transform duration-surface-enter group-hover:scale-105">
									<?php endif; ?>
								</a>
								<div class="mt-4 flex items-center gap-3">
									<span data-design-text-token="label-sm" class="inline-flex rounded-full px-3 py-1 font-label text-label-sm uppercase <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( $cat_label ); ?></span>
									<span data-design-text-token="body-sm" class="font-body text-body-sm text-slate-green tabular-nums"><?php echo esc_html( get_the_date( 'd/m/Y', $rpost->ID ) ); ?></span>
								</div>
								<h3 data-design-text-token="title-lg" class="mt-2.5 font-title text-title-lg text-pine-charcoal group-hover:text-violet-story transition-colors duration-state-change text-balance">
									<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( get_the_title( $rpost->ID ) ); ?></a>
								</h3>
							</article>
						<?php endforeach; ?>
					</div>

					<nav class="esg-blog-pagination" data-esg-pagination aria-label="Phân trang bài viết" hidden></nav>
				</section>
			</main>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render 3 latest WordPress blog posts for Homepage preview section.
	 */
	public static function render_home_blog_preview_shortcode(): string {
		$posts = get_posts( [
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'orderby'        => 'date',
			'order'          => 'DESC',
		] );
		if ( empty( $posts ) ) {
			return '';
		}
		ob_start();
		?>
		<div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
			<?php foreach ( $posts as $idx => $p ) : ?>
				<?php
				$thumb_url = get_the_post_thumbnail_url( $p->ID, 'medium_large' ) ?: '';
				$cats      = get_the_category( $p->ID );
				$cat_name  = ! empty( $cats ) ? $cats[0]->name : 'Kiến thức ESG';
				$badge_cls = 0 === $idx % 2 ? 'bg-lavender-tint text-on-lavender-tint' : 'bg-cream-warm text-pine-charcoal';
				$link      = get_permalink( $p->ID );
				?>
				<article data-esg-reveal style="--esg-delay:<?php echo (int) ( $idx * 90 ); ?>ms" class="esg-card-lift group flex h-full flex-col rounded-xl border border-border-subtle bg-surface-card p-5 shadow-sm">
					<a href="<?php echo esc_url( $link ); ?>" class="block overflow-hidden rounded-md bg-lavender-tint">
						<?php if ( $thumb_url ) : ?>
							<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( get_the_title( $p->ID ) ); ?>" width="768" height="432" loading="lazy" decoding="async" class="h-48 w-full object-cover transition-transform duration-500 ease-out group-hover:scale-105">
						<?php endif; ?>
					</a>
					<div class="mt-4 flex items-center gap-3">
						<span data-design-text-token="label-sm" class="inline-flex rounded-full px-3 py-1 font-label text-label-sm uppercase <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( $cat_name ); ?></span>
						<span data-design-text-token="body-sm" class="font-body text-body-sm text-slate-green tabular-nums"><?php echo esc_html( get_the_date( 'd/m/Y', $p->ID ) ); ?></span>
					</div>
					<h3 data-design-text-token="title-lg" class="mt-3 font-title text-title-lg text-pine-charcoal group-hover:text-violet-story transition-colors duration-state-change text-balance">
						<a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( get_the_title( $p->ID ) ); ?></a>
					</h3>
				</article>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Wrap single blog article content in cohesive editorial typography + bottom funnel CTA.
	 */
	public static function enhance_single_post_prose( string $content ): string {
		if ( is_admin() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( false !== strpos( $content, 'esg-article-prose' ) ) {
			return $content;
		}
		$thumb_id  = get_post_thumbnail_id();
		$thumb_url = $thumb_id ? ( get_the_post_thumbnail_url( null, 'large' ) ?: wp_get_attachment_url( $thumb_id ) ) : '';
		$thumb_alt = $thumb_id ? ( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ?: get_the_title() ) : get_the_title();
		$hero_fig  = '';
		if ( $thumb_url ) {
			$hero_fig = '<figure class="esg-article-hero-fig"><img src="' . esc_url( $thumb_url ) . '" alt="' . esc_attr( $thumb_alt ) . '" width="1024" height="576" loading="eager" decoding="async" fetchpriority="high"></figure>';
		}
		$blog_url    = esg_content_url( 'blog-kien-thuc' );
		$pricing_url = esg_content_url( 'bang-gia' );
		$toolkit_url = esg_content_url( 'esg-quick-start-toolkit-bo-checklist-bieu-mau-pdf', 'product' );

		$current_id   = (int) get_the_ID();
		$cat_ids      = $current_id ? wp_get_post_categories( $current_id ) : [];
		$related_args = [
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 3,
			'post__not_in'        => $current_id ? [ $current_id ] : [],
			'orderby'             => 'date',
			'order'               => 'DESC',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		];
		if ( ! empty( $cat_ids ) ) {
			$related_args['category__in'] = $cat_ids;
		}
		$related_posts = get_posts( $related_args );
		if ( count( $related_posts ) < 3 && ! empty( $cat_ids ) ) {
			$exclude   = array_merge( $current_id ? [ $current_id ] : [], wp_list_pluck( $related_posts, 'ID' ) );
			$backfill  = get_posts( [
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => 3 - count( $related_posts ),
				'post__not_in'        => $exclude,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			] );
			$related_posts = array_merge( $related_posts, $backfill );
		}

		$related_html = '';
		if ( ! empty( $related_posts ) ) {
			$cards_html = '';
			foreach ( $related_posts as $rel_post ) {
				$rel_link  = get_permalink( $rel_post->ID );
				$rel_title = get_the_title( $rel_post->ID );
				$rel_thumb = get_the_post_thumbnail_url( $rel_post->ID, 'medium_large' ) ?: '';
				$rel_cats  = get_the_category( $rel_post->ID );
				$rel_cat   = ! empty( $rel_cats ) ? $rel_cats[0]->name : 'Kiến thức ESG';
				$thumb_el  = $rel_thumb
					? '<a href="' . esc_url( $rel_link ) . '" class="esg-related-post-thumb"><img src="' . esc_url( $rel_thumb ) . '" alt="' . esc_attr( $rel_title ) . '" width="768" height="432" loading="lazy" decoding="async"></a>'
					: '';
				$cards_html .= '<article class="esg-related-post-card">'
					. $thumb_el
					. '<div class="esg-related-post-body">'
					. '<div class="esg-related-meta">'
					. '<span class="esg-related-cat">' . esc_html( $rel_cat ) . '</span>'
					. '<span class="esg-related-date">' . esc_html( get_the_date( 'd/m/Y', $rel_post->ID ) ) . '</span>'
					. '</div>'
					. '<h3 class="esg-related-post-title"><a href="' . esc_url( $rel_link ) . '">' . esc_html( $rel_title ) . '</a></h3>'
					. '</div>'
					. '</article>';
			}
			$related_html = '<section class="esg-related-posts" aria-label="Bài viết liên quan">'
				. '<div class="esg-related-head">'
				. '<div>'
				. '<p class="esg-related-kicker">ĐỌC TIẾP CÙNG CHỦ ĐỀ</p>'
				. '<h2 class="esg-related-posts-title">Bài viết liên quan</h2>'
				. '</div>'
				. '<a href="' . esc_url( $blog_url ) . '" class="esg-btn-outline-sm">Xem tất cả bài viết &rarr;</a>'
				. '</div>'
				. '<div class="esg-related-posts-grid">' . $cards_html . '</div>'
				. '</section>';
		}

		$cta = '<aside class="esg-article-cta" aria-label="Hành động tiếp theo">'
			. '<div style="max-width:560px">'
			. '<p style="margin:0;font-size:12px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#6D28D9">LỘ TRÌNH HIỂU – HỌC – LÀM</p>'
			. '<p style="margin:6px 0 0;font-size:18px;font-weight:700;color:#14241E">Áp dụng kiến thức ESG vào doanh nghiệp &amp; sự nghiệp của bạn</p>'
			. '<p style="margin:4px 0 0;font-size:14px;color:#252D28">Khám phá 8 gói đào tạo thực hành phát triển bền vững hoặc tải ngay bộ ESG Quick-Start Toolkit PDF.</p>'
			. '</div>'
			. '<div style="display:flex;flex-wrap:wrap;gap:10px">'
			. '<a href="' . esc_url( $pricing_url ) . '" class="esg-btn-primary-sm">Khám phá 8 Gói ESG</a>'
			. '<a href="' . esc_url( $toolkit_url ) . '" class="esg-btn-outline-sm">Bộ Toolkit PDF</a>'
			. '<a href="' . esc_url( $blog_url ) . '" class="esg-btn-outline-sm">&larr; Blog Kiến Thức</a>'
			. '</div>'
			. '</aside>';

		return $hero_fig . '<div class="esg-article-prose">' . $content . '</div><div class="stitch-wp-wrap esg-article-after">' . $related_html . $cta . '</div>';
	}

	/**
	 * Render wavy purple multi-column footer showcase with concise ESG Community summary & policy links.
	 */
	public static function render_doc_footer_showcase(): void {
		$white_stamp = content_url( '/uploads/2026/12/esg-stamp-logo-white.webp' );
		$email       = class_exists( 'ESG_Channels' ) ? ESG_Channels::get( 'email' ) : 'hello@esgcommunity.vn';
		$socials     = class_exists( 'ESG_Channels' ) ? ESG_Channels::render_social_icons( 'footer' ) : '';

		$policy_items = [
			'chinh-sach-bao-mat'                            => 'Chính sách bảo mật',
			'chinh-sach-gia'                                => 'Chính sách giá',
			'quyen-va-nghia-vu-cua-cac-ben'                 => 'Quyền & nghĩa vụ các bên',
			'chinh-sach-thanh-toan'                         => 'Chính sách thanh toán',
			'chinh-sach-cham-dut-dich-vu-va-hoan-tien'      => 'Chấm dứt & hoàn tiền',
			'phuong-thuc-tiep-nhan-va-giai-quyet-khieu-nai' => 'Giải quyết khiếu nại',
			'chinh-sach-phuong-thuc-cung-cap-dich-vu'       => 'Phương thức cung cấp',
			'dieu-kien-han-che-khi-cung-cap-dich-vu'        => 'Điều kiện & hạn chế',
		];
		?>
		<section class="stitch-wp-wrap relative esg-site-footer" aria-label="Thông tin chân trang">
			<div class="w-full overflow-hidden leading-none">
				<svg viewBox="0 0 1440 48" fill="none" xmlns="http://www.w3.org/2000/svg" class="block h-10 w-full" preserveAspectRatio="none" aria-hidden="true">
					<path d="M0 24C120 4 240 4 360 24C480 44 600 44 720 24C840 4 960 4 1080 24C1200 44 1320 44 1440 24V48H0V24Z" fill="#4C1D95"></path>
				</svg>
			</div>
			<div class="bg-forest-primary text-on-forest-primary">
			<div class="mx-auto max-w-[1280px] px-container-pad py-12 esg-footer-wrap">
				<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-12 esg-footer-grid">
					<div class="lg:col-span-4 flex flex-col gap-4 esg-footer-brand">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-3.5 esg-footer-brand-logo">
							<img src="<?php echo esc_url( $white_stamp ); ?>" alt="ESG Community" width="68" height="96" loading="lazy" decoding="async" class="esg-footer-stamp">
						</a>
						<p class="font-body text-body-sm text-forest-muted-text max-w-prose esg-footer-description">
							Nền tảng kết nối tri thức, khóa học và công cụ thực hành Phát triển Bền vững tại Việt Nam theo lộ trình Hiểu – Học – Làm.
						</p>
						<a href="mailto:<?php echo esc_attr( $email ); ?>" class="esg-footer-link inline-flex items-center gap-2 font-label text-label-md text-on-forest-primary hover:text-forest-muted-text esg-footer-email">
							<?php echo self::get_ui_svg( 'mail', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php echo esc_html( $email ); ?></span>
						</a>
						<div class="esg-footer-socials"><?php echo $socials; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					</div>

					<div class="lg:col-span-2 flex flex-col gap-3">
						<h3 class="font-title text-title-md text-on-forest-primary uppercase">Khám Phá</h3>
						<ul class="list-none m-0 p-0 flex flex-col gap-2 font-body text-body-sm text-forest-muted-text">
							<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Trang Chủ</a></li>
							<li><a href="<?php echo esc_url( esg_content_url( 'gioi-thieu' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Về Chúng Tôi</a></li>
							<li><a href="<?php echo esc_url( esg_content_url( 'bang-gia' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Chúng Tôi Cung Cấp</a></li>
							<li><a href="<?php echo esc_url( esg_content_url( 'nguoi-huong-dan' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Người Hướng Dẫn</a></li>
							<li><a href="<?php echo esc_url( esg_content_url( 'lien-he' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Liên Hệ</a></li>
						</ul>
					</div>

					<div class="lg:col-span-2 flex flex-col gap-3">
						<h3 class="font-title text-title-md text-on-forest-primary uppercase">Kiến Thức &amp; Tài Khoản</h3>
						<ul class="list-none m-0 p-0 flex flex-col gap-2 font-body text-body-sm text-forest-muted-text">
							<li><a href="<?php echo esc_url( esg_content_url( 'blog-kien-thuc' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Blog kiến thức</a></li>
							<li><a href="<?php echo esc_url( esg_content_url( 'toolkit' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Toolkit thực hành</a></li>
							<li><a href="<?php echo esc_url( esg_content_url( 'huong-dan-su-dung' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Hướng dẫn sử dụng</a></li>
							<li><a href="<?php echo esc_url( esg_content_url( 'tai-khoan' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Tài khoản</a>/<a href="<?php echo esc_url( esg_content_url( 'gio-hang' ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">Giỏ hàng</a></li>
						</ul>
					</div>

					<div class="lg:col-span-4 flex flex-col gap-3">
						<h3 class="font-title text-title-md text-on-forest-primary uppercase">Chính Sách</h3>
						<ul class="list-none m-0 p-0 flex flex-col gap-2 font-body text-body-sm text-forest-muted-text">
							<?php foreach ( $policy_items as $p_slug => $p_label ) : ?>
								<li>
									<a href="<?php echo esc_url( esg_content_url( $p_slug ) ); ?>" class="esg-footer-link text-forest-muted-text hover:text-on-forest-primary">
										<?php echo esc_html( $p_label ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>

				<div class="esg-footer-legal">
					<div class="grid grid-cols-1 md:grid-cols-[1fr_auto] gap-6 items-end">
						<div class="font-body text-body-sm text-forest-muted-text">
							<p class="esg-footer-legal-title">ESG COMMUNITY</p>
							<p class="mt-1.5">Cộng đồng học tập và thực hành Phát triển Bền vững tại Việt Nam. &copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> ESG Community.</p>
							<p class="mt-1 text-xs opacity-90">Website đồ án môn Phần mềm Mã nguồn mở — Dự án mô phỏng phục vụ học tập, không hoạt động thương mại.</p>
						</div>
						<div class="esg-footer-policy-chips" aria-label="Liên kết chính sách và hỗ trợ">
							<a href="<?php echo esc_url( home_url( '/chinh-sach-bao-mat/' ) ); ?>" class="esg-footer-policy-chip">Bảo mật</a>
							<a href="<?php echo esc_url( home_url( '/chinh-sach-thanh-toan/' ) ); ?>" class="esg-footer-policy-chip">Thanh toán</a>
							<a href="<?php echo esc_url( esg_content_url( 'lien-he' ) ); ?>" class="esg-footer-policy-chip">Liên hệ</a>
						</div>
					</div>
				</div>
			</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Output floating 44x44px Zalo OA + Facebook quick-contact dock (hidden on cart & checkout).
	 */
	public static function render_floating_contact_dock(): void {
		if ( is_admin() ) {
			return;
		}
		if (
			( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() )
			|| is_page( [ 'gio-hang', 'thanh-toan', 'dang-nhap', 'dang-ky', 'tai-khoan' ] )
		) {
			return;
		}

		$zalo_url = ( class_exists( 'ESG_Channels' ) ? ESG_Channels::get( 'zalo' ) : '' ) ?: 'https://zalo.me/esgcommunity';
		$fb_url   = ( class_exists( 'ESG_Channels' ) ? ESG_Channels::get( 'facebook' ) : '' ) ?: 'https://www.facebook.com/esgcommunityvn';

		$zalo_svg = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/><text x="12" y="14.5" text-anchor="middle" font-size="8.5" font-weight="800" fill="currentColor" stroke="none" font-family="system-ui,sans-serif">Z</text></svg>';
		$fb_svg   = '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5H16l.4-3h-2.9V8.6c0-.87.24-1.46 1.5-1.46H16.5V4.47c-.26-.04-1.15-.12-2.2-.12-2.18 0-3.68 1.33-3.68 3.77v2.38H8v3h2.62V21h2.88Z"/></svg>';
		?>
		<aside class="esg-floating-dock" aria-label="Kênh hỗ trợ nhanh">
			<a href="<?php echo esc_url( $zalo_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Hỗ trợ nhanh qua Zalo OA ESG Community" title="Zalo OA ESG Community" class="esg-dock-btn esg-dock-btn--zalo">
				<?php echo $zalo_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
			<a href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Nhắn tin Facebook ESG Community" title="Facebook ESG Community" class="esg-dock-btn esg-dock-btn--fb">
				<?php echo $fb_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</aside>
		<?php
	}

	/**
	 * Load Material Symbols icon font non-blocking and enforce font-display=swap on Google Fonts links.
	 */
	public static function optimize_style_loader_tag( string $html, string $handle, string $href, string $media ): string {
		if ( is_admin() ) {
			return $html;
		}
		if ( 'esg-material-symbols' === $handle ) {
			return '<link rel="stylesheet" id="esg-material-symbols-css" href="' . esc_url( $href ) . '" media="print" onload="this.media=\'all\'">'
				. '<noscript><link rel="stylesheet" href="' . esc_url( $href ) . '" media="all"></noscript>' . "\n";
		}
		if ( false !== strpos( $href, 'fonts.googleapis.com/css' ) && false === strpos( $href, 'display=swap' ) ) {
			$swapped = add_query_arg( 'display', 'swap', $href );
			$html    = str_replace( esc_attr( $href ), esc_attr( $swapped ), $html );
			$html    = str_replace( $href, $swapped, $html );
		}
		return $html;
	}

	/**
	 * Ensure content images declare width/height, decoding=async, lazy loading (or hero fetchpriority=high).
	 */
	public static function optimize_content_images( string $content ): string {
		if ( is_admin() || false === stripos( $content, '<img' ) ) {
			return $content;
		}
		$upload = wp_upload_dir();
		$baseurl = isset( $upload['baseurl'] ) ? (string) $upload['baseurl'] : '';
		$basedir = isset( $upload['basedir'] ) ? (string) $upload['basedir'] : '';
		$is_hero = is_front_page();
		$index   = 0;

		return (string) preg_replace_callback(
			'/<img\b([^>]*)>/i',
			static function ( array $matches ) use ( &$index, $is_hero, $baseurl, $basedir ): string {
				$attrs = $matches[1];
				++$index;

				if ( ! preg_match( '/\bdecoding=/i', $attrs ) ) {
					$attrs .= ' decoding="async"';
				}
				if ( 1 === $index && $is_hero ) {
					if ( ! preg_match( '/\bfetchpriority=/i', $attrs ) ) {
						$attrs .= ' fetchpriority="high"';
					}
					if ( ! preg_match( '/\bloading=/i', $attrs ) ) {
						$attrs .= ' loading="eager"';
					}
				} elseif ( ! preg_match( '/\bloading=/i', $attrs ) && ! preg_match( '/\bfetchpriority\s*=\s*["\']high/i', $attrs ) ) {
					$attrs .= ' loading="lazy"';
				}

				if ( ( ! preg_match( '/\bwidth=/i', $attrs ) || ! preg_match( '/\bheight=/i', $attrs ) ) && preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $attrs, $src_m ) ) {
					$src = $src_m[1];
					$dims = null;
					if ( $baseurl && $basedir ) {
						$path_rel = preg_replace( '#^https?://[^/]+/wp-content/uploads/#i', '', $src );
						$local    = $basedir . '/' . ltrim( (string) $path_rel, '/' );
						if ( isset( self::$image_size_cache[ $local ] ) ) {
							$dims = self::$image_size_cache[ $local ];
						} elseif ( is_file( $local ) ) {
							$info = @getimagesize( $local );
							if ( is_array( $info ) && $info[0] > 0 && $info[1] > 0 ) {
								$dims = [ (int) $info[0], (int) $info[1] ];
								self::$image_size_cache[ $local ] = $dims;
							}
						}
					}
					$w = $dims ? $dims[0] : 1200;
					$h = $dims ? $dims[1] : 675;
					if ( ! preg_match( '/\bwidth=/i', $attrs ) ) {
						$attrs .= ' width="' . $w . '"';
					}
					if ( ! preg_match( '/\bheight=/i', $attrs ) ) {
						$attrs .= ' height="' . $h . '"';
					}
				}

				return '<img' . $attrs . '>';
			},
			$content
		);
	}

	/**
	 * Dynamically rewrite leftover `.local` DB URLs when deployed on another host/HTTPS origin.
	 */
	public static function rewrite_legacy_local_urls( string $value ): string {
		if ( '' === $value || false === strpos( $value, 'esg-community.local' ) ) {
			return $value;
		}
		$current_base = untrailingslashit( home_url() );
		if ( false !== strpos( $current_base, 'esg-community.local' ) ) {
			return $value;
		}
		return str_replace(
			[ 'https://esg-community.local', 'http://esg-community.local' ],
			$current_base,
			$value
		);
	}
}

ESG_Community_Core::init();

/**
 * Resolve a page or product URL by slug so links survive database imports.
 */
function esg_content_url( string $slug, string $post_type = 'page', string $fallback = '' ): string {
	static $cache = [];
	$key          = $post_type . ':' . $slug;
	if ( ! array_key_exists( $key, $cache ) ) {
		$post          = get_page_by_path( $slug, OBJECT, $post_type );
		$cache[ $key ] = ( $post instanceof WP_Post && $post_type === $post->post_type ) ? (string) get_permalink( $post ) : '';
	}
	if ( '' !== $cache[ $key ] ) {
		return $cache[ $key ];
	}
	return $fallback ?: ( 'product' === $post_type ? home_url( '/san-pham/' ) : home_url( '/' . $slug . '/' ) );
}

require_once __DIR__ . '/esg-modules/class-esg-channels.php';
require_once __DIR__ . '/esg-modules/class-esg-mentors.php';
require_once __DIR__ . '/esg-modules/class-esg-packages.php';
require_once __DIR__ . '/esg-modules/class-esg-vietqr.php';
require_once __DIR__ . '/esg-modules/class-esg-auth-portal.php';
require_once __DIR__ . '/esg-modules/class-esg-shopee-account.php';
require_once __DIR__ . '/esg-modules/class-esg-checkout-flow.php';

ESG_Channels::init();
ESG_Mentors::init();
ESG_Packages::init();
ESG_Auth_Portal::init();
ESG_Shopee_Account::init();
ESG_Checkout_Flow::init();
