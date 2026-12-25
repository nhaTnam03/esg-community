<?php
/**
 * Mô-đun SEO & Analytics (Rubric A4 + B9):
 * - Gắn thẻ meta Google Search Console và GA4 gtag.js bất đồng bộ trong wp_head.
 * - Hỗ trợ hằng số ESG_GSC_TOKEN / ESG_GA4_ID trong wp-config.php (không lưu bí mật lên Git).
 * - Xuất Meta Description, Canonical, OpenGraph & JSON-LD (tự nhường nếu có Yoast/Rank Math).
 * - Lọc robots_txt và loại các trang tiện ích khỏi /wp-sitemap.xml của WordPress core.
 *
 * @package ESG_Rubric_Suite
 */

defined( 'ABSPATH' ) || exit;

final class ESG_SEO_Analytics {

	private const UTILITY_SLUGS = [ 'gio-hang', 'thanh-toan', 'tai-khoan', 'dang-nhap', 'dang-ky' ];

	/** Đăng ký hook head, robots_txt và bộ lọc sitemap WordPress core. */
	public static function init(): void {
		add_action( 'wp_head', [ self::class, 'maybe_remove_core_canonical' ], 1 );
		add_action( 'wp_head', [ self::class, 'output_head_tags' ], 2 );
		add_filter( 'robots_txt', [ self::class, 'filter_robots_txt' ], 20, 2 );
		add_filter( 'wp_sitemaps_posts_query_args', [ self::class, 'filter_sitemap_pages' ], 10, 2 );
		add_filter( 'wp_sitemaps_add_provider', [ self::class, 'disable_users_sitemap' ], 10, 2 );
	}

	/** Tắt sitemap users để không lộ username/author slug (Rubric B8). */
	public static function disable_users_sitemap( $provider, string $name ) {
		return 'users' === $name ? false : $provider;
	}

	/** Kiểm tra Yoast SEO hoặc Rank Math đang bật để tránh xuất trùng thẻ SEO/Schema. */
	public static function has_external_seo_plugin(): bool {
		return defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) || defined( 'RANK_MATH_VERSION' ) || class_exists( 'Rank_Math' );
	}

	/** Lấy token xác minh GSC (ưu tiên hằng số ESG_GSC_TOKEN trong wp-config.php). */
	public static function get_gsc_token(): string {
		$raw = ( defined( 'ESG_GSC_TOKEN' ) && is_string( ESG_GSC_TOKEN ) && '' !== trim( ESG_GSC_TOKEN ) ) ? ESG_GSC_TOKEN : (string) ( ESG_Rubric_Suite::get_settings()['gsc_token'] ?? '' );
		return self::extract_gsc_token( $raw );
	}

	/** Tách phần mã content="..." nếu quản trị viên dán cả thẻ <meta> GSC. */
	private static function extract_gsc_token( string $raw ): string {
		$raw = trim( $raw );
		return sanitize_text_field( preg_match( '/content=["\']([^"\']+)["\']/i', $raw, $m ) ? $m[1] : $raw );
	}

	/** Lấy GA4 Measurement ID hợp lệ dạng G-XXXXXXXXXX (ưu tiên hằng số ESG_GA4_ID). */
	public static function get_ga4_id(): string {
		$raw = ( defined( 'ESG_GA4_ID' ) && is_string( ESG_GA4_ID ) && '' !== trim( ESG_GA4_ID ) ) ? ESG_GA4_ID : (string) ( ESG_Rubric_Suite::get_settings()['ga4_id'] ?? '' );
		$id  = strtoupper( trim( $raw ) );
		return preg_match( '/^G-[A-Z0-9]{4,20}$/', $id ) ? $id : '';
	}

	/** Gỡ rel_canonical mặc định khi module tự xuất canonical để không trùng thẻ. */
	public static function maybe_remove_core_canonical(): void {
		if ( ! is_admin() && ! self::has_external_seo_plugin() && ! is_search() && ! is_404() ) {
			remove_action( 'wp_head', 'rel_canonical' );
		}
	}

	/** Xuất GSC verification, async GA4 gtag.js và fallback Meta/OpenGraph/JSON-LD. */
	public static function output_head_tags(): void {
		if ( is_admin() || is_feed() ) {
			return;
		}
		if ( '' !== ( $gsc = self::get_gsc_token() ) ) {
			printf( "<meta name=\"google-site-verification\" content=\"%s\">\n", esc_attr( $gsc ) );
		}
		if ( '' !== ( $ga4 = self::get_ga4_id() ) ) {
			printf( "<script async src=\"https://www.googletagmanager.com/gtag/js?id=%s\"></script>\n", esc_attr( $ga4 ) );
			printf( "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',%s);</script>\n", wp_json_encode( $ga4 ) );
		}
		if ( ! self::has_external_seo_plugin() ) {
			self::render_seo_meta_and_schema(); // Tự bỏ qua khi Yoast hoặc Rank Math đang bật.
		}
	}

	/** Xuất Meta Description, Canonical, OpenGraph và JSON-LD Organization / Article. */
	private static function render_seo_meta_and_schema(): void {
		$opts      = ESG_Rubric_Suite::get_settings();
		$site_name = get_bloginfo( 'name' ) ?: 'ESG Community';
		$fallback  = (string) ( $opts['seo_description'] ?: get_bloginfo( 'description' ) );
		$url       = home_url( '/' );
		$desc      = $fallback;
		$og_type   = 'website';
		$img       = '';

		if ( is_singular() && ( $post = get_queried_object() ) instanceof WP_Post ) {
			$url     = wp_get_canonical_url( $post ) ?: get_permalink( $post );
			$raw     = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			$desc    = wp_trim_words( $raw, 28, '...' ) ?: $fallback;
			$img     = (string) get_the_post_thumbnail_url( $post, 'large' );
			$og_type = is_singular( 'post' ) ? 'article' : 'website';
		} elseif ( function_exists( 'is_shop' ) && is_shop() && ( $shop_id = (int) wc_get_page_id( 'shop' ) ) > 0 ) {
			$url = (string) ( get_permalink( $shop_id ) ?: $url );
		} elseif ( is_home() && ! is_front_page() && ( $posts_id = (int) get_option( 'page_for_posts' ) ) > 0 ) {
			$url = (string) ( get_permalink( $posts_id ) ?: $url );
		} elseif ( is_post_type_archive() ) {
			$link = get_post_type_archive_link( (string) get_query_var( 'post_type' ) );
			$url  = is_string( $link ) ? $link : $url;
		} elseif ( ( is_category() || is_tag() || is_tax() ) && ( $term = get_queried_object() ) instanceof WP_Term ) {
			$link = get_term_link( $term );
			$url  = is_string( $link ) ? $link : $url;
			$td   = trim( wp_strip_all_tags( term_description( $term ) ) );
			$desc = '' !== $td ? wp_trim_words( $td, 28, '...' ) : $fallback;
		}
		if ( '' === $img && ( $logo_id = (int) get_theme_mod( 'custom_logo' ) ) > 0 ) {
			$img = (string) ( wp_get_attachment_image_url( $logo_id, 'full' ) ?: '' );
		}
		$desc = mb_substr( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $desc ) ) ), 0, 160, 'UTF-8' );
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
		if ( ! is_search() && ! is_404() ) {
			printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
		}

		$og = [ 'og:locale' => 'vi_VN', 'og:type' => $og_type, 'og:title' => wp_get_document_title(), 'og:description' => $desc, 'og:url' => $url, 'og:site_name' => $site_name ] + ( $img ? [ 'og:image' => $img ] : [] );
		foreach ( $og as $prop => $val ) {
			printf( "<meta property=\"%s\" content=\"%s\">\n", esc_attr( $prop ), in_array( $prop, [ 'og:url', 'og:image' ], true ) ? esc_url( $val ) : esc_attr( $val ) );
		}

		$org = [ '@context' => 'https://schema.org', '@type' => 'Organization', 'name' => $site_name, 'url' => home_url( '/' ), 'description' => $fallback ] + ( $img && ! is_singular( 'post' ) ? [ 'logo' => $img ] : [] );
		echo '<script type="application/ld+json">' . wp_json_encode( $org, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
		if ( is_singular( 'post' ) && isset( $post ) && $post instanceof WP_Post ) {
			$art = [
				'@context' => 'https://schema.org', '@type' => 'Article', 'headline' => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ), 'description' => $desc,
				'datePublished' => get_the_date( DATE_W3C, $post ), 'dateModified' => get_the_modified_date( DATE_W3C, $post ), 'mainEntityOfPage' => $url,
				'author' => [ '@type' => 'Person', 'name' => get_the_author_meta( 'display_name', (int) $post->post_author ) ?: $site_name ],
				'publisher' => [ '@type' => 'Organization', 'name' => $site_name ],
			] + ( $img ? [ 'image' => [ $img ] ] : [] );
			echo '<script type="application/ld+json">' . wp_json_encode( $art, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
		}
	}

	/** Tùy biến robots.txt: chặn giỏ hàng/thanh toán/tài khoản/tìm kiếm, mở admin-ajax.php và khai báo Sitemap. */
	public static function filter_robots_txt( string $output, string $public ): string {
		return '0' === (string) $public ? $output : "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /gio-hang/\nDisallow: /thanh-toan/\nDisallow: /tai-khoan/\nDisallow: /?s=\n\nSitemap: " . esc_url_raw( home_url( '/wp-sitemap.xml' ) ) . "\n";
	}

	/** Loại các trang tiện ích (giỏ hàng, thanh toán, tài khoản, đăng nhập/ký) khỏi /wp-sitemap.xml. */
	public static function filter_sitemap_pages( array $args, string $post_type ): array {
		if ( 'page' !== $post_type ) {
			return $args;
		}
		$exclude = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : [];
		foreach ( self::UTILITY_SLUGS as $slug ) {
			if ( ( $page = get_page_by_path( $slug, OBJECT, 'page' ) ) instanceof WP_Post ) {
				$exclude[] = (int) $page->ID;
			}
		}
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( [ 'cart', 'checkout', 'myaccount' ] as $k ) {
				if ( ( $pid = (int) wc_get_page_id( $k ) ) > 0 ) {
					$exclude[] = $pid;
				}
			}
		}
		$args['post__not_in'] = array_values( array_unique( array_filter( array_map( 'intval', $exclude ) ) ) );
		return $args;
	}

	/** Làm sạch input SEO & GA4; giữ nguyên giá trị DB cũ nếu ô bị khóa do đang dùng hằng số. */
	public static function sanitize_settings( array $in, array $prev = [] ): array {
		$c_gsc   = defined( 'ESG_GSC_TOKEN' ) && '' !== trim( (string) ESG_GSC_TOKEN );
		$c_ga4   = defined( 'ESG_GA4_ID' ) && '' !== trim( (string) ESG_GA4_ID );
		$raw_ga4 = $c_ga4 && ! isset( $in['ga4_id'] ) ? (string) ( $prev['ga4_id'] ?? '' ) : (string) ( $in['ga4_id'] ?? '' );
		$ga4     = strtoupper( sanitize_text_field( $raw_ga4 ) );
		return [
			'gsc_token'       => $c_gsc && ! isset( $in['gsc_token'] ) ? (string) ( $prev['gsc_token'] ?? '' ) : self::extract_gsc_token( (string) ( $in['gsc_token'] ?? '' ) ),
			'ga4_id'          => preg_match( '/^G-[A-Z0-9]{4,20}$/', $ga4 ) ? $ga4 : '',
			'seo_description' => sanitize_textarea_field( (string) ( $in['seo_description'] ?? '' ) ),
		];
	}

	/** Render bảng cài đặt GSC, GA4 và mô tả SEO trên Settings -> ESG Rubric Suite. */
	public static function render_settings_fields( array $opts ): void {
		$c_gsc = defined( 'ESG_GSC_TOKEN' ) && '' !== trim( (string) ESG_GSC_TOKEN );
		$c_ga4 = defined( 'ESG_GA4_ID' ) && '' !== trim( (string) ESG_GA4_ID );
		?>
		<h2 id="seo-analytics">1. Cấu hình SEO, Google Search Console &amp; GA4 (A4 + B9)</h2>
		<?php if ( self::has_external_seo_plugin() ) : ?>
			<p class="description"><strong>Lưu ý:</strong> Yoast SEO / Rank Math đang bật — plugin tự nhường Meta/OG/JSON-LD, chỉ xuất GSC, GA4, <code>robots.txt</code> và lọc Sitemap.</p>
		<?php endif; ?>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="esg_gsc_token">Google Search Console Token</label></th>
				<td><input id="esg_gsc_token" type="text" class="regular-text" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[gsc_token]" value="<?php echo esc_attr( $opts['gsc_token'] ?? '' ); ?>" placeholder="Mã content trong thẻ meta GSC" <?php disabled( $c_gsc ); ?>>
				<p class="description"><?php echo $c_gsc ? 'Đang ưu tiên hằng số <code>ESG_GSC_TOKEN</code> (wp-config.php).' : 'Khuyên dùng <code>ESG_GSC_TOKEN</code> trong <code>wp-config.php</code> để giữ ngoài Git.'; ?></p></td></tr>
			<tr><th scope="row"><label for="esg_ga4_id">GA4 Measurement ID</label></th>
				<td><input id="esg_ga4_id" type="text" class="regular-text" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[ga4_id]" value="<?php echo esc_attr( $opts['ga4_id'] ?? '' ); ?>" placeholder="G-XXXXXXXXXX" <?php disabled( $c_ga4 ); ?>>
				<p class="description"><?php echo $c_ga4 ? 'Đang ưu tiên hằng số <code>ESG_GA4_ID</code> (wp-config.php).' : 'Định dạng <code>G-XXXXXXXXXX</code>; tự chèn async <code>gtag.js</code> vào <code>wp_head</code>.'; ?></p></td></tr>
			<tr><th scope="row"><label for="esg_seo_desc">Mô tả SEO mặc định (Fallback)</label></th>
				<td><textarea id="esg_seo_desc" rows="2" class="large-text" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[seo_description]"><?php echo esc_textarea( $opts['seo_description'] ?? '' ); ?></textarea></td></tr>
		</table>
		<?php
	}
}
