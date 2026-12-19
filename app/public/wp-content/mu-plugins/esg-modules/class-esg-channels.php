<?php
/**
 * Centralized ESG Community Brand Logo, Email & Multi-Channel Social Connections.
 * Powers Contact Page, Footer, Package Sidebars, Account Support & WP Admin Settings.
 */

defined( 'ABSPATH' ) || exit;

final class ESG_Channels {
	private const OPT_KEY = 'esg_brand_channels_settings';

	public static function init(): void {
		add_action( 'admin_menu', [ self::class, 'register_admin_page' ] );
		add_action( 'admin_init', [ self::class, 'register_settings' ] );

		add_shortcode( 'esg_social_channels', [ self::class, 'shortcode_social_channels' ] );
		add_shortcode( 'esg_brand_email', [ self::class, 'shortcode_brand_email' ] );
	}

	public static function defaults(): array {
		return [
			'brand_name'     => 'ESG COMMUNITY VIỆT NAM',
			'email'          => 'hello@esgcommunity.vn',
			'address'        => 'TP. Hồ Chí Minh, Việt Nam',
			'hours'          => 'Thứ 2 – Thứ 6 (08:30 – 17:30)',
			'facebook'       => 'https://www.facebook.com/esgcommunityvn',
			'facebook_group' => 'https://www.facebook.com/groups/esgcommunityvn',
			'instagram'      => 'https://www.instagram.com/esgcommunityvn',
			'linkedin'       => 'https://www.linkedin.com/company/esgcommunityvn/',
			'tiktok'         => 'https://www.tiktok.com/@esgcommunityvn',
			'youtube'        => 'https://www.youtube.com/@esgcommunityvn',
			'zalo'           => 'https://zalo.me/esgcommunity',
		];
	}

	public static function get_all(): array {
		$saved = get_option( self::OPT_KEY, [] );
		$saved = is_array( $saved ) ? array_filter( $saved, static fn( $v ) => is_string( $v ) && '' !== trim( $v ) ) : [];
		return array_merge( self::defaults(), $saved );
	}

	public static function get( string $key ): string {
		$all = self::get_all();
		return (string) ( $all[ $key ] ?? '' );
	}

	public static function get_logo_url( string $size = 'medium_large' ): string {
		$custom_id = (int) get_theme_mod( 'custom_logo' );
		if ( $custom_id > 0 ) {
			$url = wp_get_attachment_image_url( $custom_id, $size ) ?: wp_get_attachment_url( $custom_id );
			if ( $url ) {
				return $url;
			}
		}
		return content_url( '/uploads/2026/12/esg-stamp-logo-hires.webp' );
	}

	/**
	 * Render channel social icons & Zalo OA button in consistent SVG vector styling across Contact, Footer & Package sidebars.
	 */
	public static function render_social_icons( string $variant = 'contact' ): string {
		$cfg   = self::get_all();
		$items = [
			'facebook'  => [ 'label' => 'Facebook ESG Community', 'url' => $cfg['facebook'] ],
			'instagram' => [ 'label' => 'Instagram ESG Community', 'url' => $cfg['instagram'] ],
			'linkedin'  => [ 'label' => 'LinkedIn ESG Community', 'url' => $cfg['linkedin'] ],
			'tiktok'    => [ 'label' => 'TikTok ESG Community', 'url' => $cfg['tiktok'] ],
			'youtube'   => [ 'label' => 'YouTube ESG Community', 'url' => $cfg['youtube'] ],
		];

		if ( 'footer' === $variant ) {
			unset( $items['tiktok'] );
		}

		$svgs = [
			'facebook'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5H16l.4-3h-2.9V8.6c0-.87.24-1.46 1.5-1.46H16.5V4.47c-.26-.04-1.15-.12-2.2-.12-2.18 0-3.68 1.33-3.68 3.77v2.38H8v3h2.62V21h2.88Z"/></svg>',
			'instagram' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.6" r="1.2" fill="currentColor" stroke="none"/></svg>',
			'linkedin'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.94 8.5H3.56V19.5H6.94V8.5ZM5.25 3.5C4.14 3.5 3.25 4.39 3.25 5.5C3.25 6.6 4.14 7.5 5.25 7.5C6.35 7.5 7.25 6.6 7.25 5.5C7.25 4.39 6.35 3.5 5.25 3.5ZM20.44 13.02C20.44 9.88 18.76 8.22 16.16 8.22C14.37 8.22 13.48 9.21 13.02 9.93V8.5H9.65C9.7 9.48 9.65 19.5 9.65 19.5H13.02V13.36C13.02 13.02 13.05 12.69 13.15 12.45C13.42 11.78 14.03 11.09 15.07 11.09C16.41 11.09 17.06 12.11 17.06 13.6V19.5H20.44V13.02Z"/></svg>',
			'tiktok'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 5.82A4.28 4.28 0 0 1 15.54 3h-3.09v12.4a2.59 2.59 0 0 1-2.59 2.5 2.59 2.59 0 0 1-2.6-2.59 2.6 2.6 0 0 1 3.44-2.46V9.68a5.69 5.69 0 0 0-.84-.07A5.68 5.68 0 0 0 4.18 15.3 5.68 5.68 0 0 0 9.86 21a5.68 5.68 0 0 0 5.68-5.68V9.01a7.34 7.34 0 0 0 4.28 1.37V7.3a4.28 4.28 0 0 1-3.22-1.48Z"/></svg>',
			'youtube'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.58 7.19a2.5 2.5 0 0 0-1.76-1.77C18.26 5 12 5 12 5s-6.26 0-7.82.42A2.5 2.5 0 0 0 2.42 7.2 26.2 26.2 0 0 0 2 12a26.2 26.2 0 0 0 .42 4.81 2.5 2.5 0 0 0 1.76 1.77C5.74 19 12 19 12 19s6.26 0 7.82-.42a2.5 2.5 0 0 0 1.76-1.77A26.2 26.2 0 0 0 22 12a26.2 26.2 0 0 0-.42-4.81ZM10 15V9l5.2 3-5.2 3Z"/></svg>',
			'zalo'      => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/><text x="12" y="14.5" text-anchor="middle" font-size="8" font-weight="800" fill="currentColor" stroke="none" font-family="system-ui,sans-serif">Z</text></svg>',
		];

		$wrap_cls = 'footer' === $variant ? 'flex flex-wrap items-center gap-3 mt-1' : 'flex flex-wrap items-center gap-3';
		$html     = '<div class="' . esc_attr( $wrap_cls ) . '">';
		foreach ( $items as $key => $info ) {
			if ( '' === trim( (string) $info['url'] ) ) {
				continue;
			}
			$btn_cls = 'footer' === $variant
				? 'esg-social-circle esg-social-circle--footer'
				: 'esg-social-circle esg-social-circle--light';
			$html .= sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" aria-label="%s" title="%s" class="%s">%s</a>',
				esc_url( $info['url'] ),
				esc_attr( $info['label'] ),
				esc_attr( $info['label'] ),
				esc_attr( $btn_cls ),
				$svgs[ $key ]
			);
		}
		if ( in_array( $variant, [ 'compact', 'contact', 'footer' ], true ) && '' !== trim( (string) $cfg['zalo'] ) ) {
			$zalo_cls = 'footer' === $variant
				? 'esg-social-zalo esg-social-zalo--footer'
				: 'esg-btn-outline-sm text-violet-cta';
			$html .= sprintf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" aria-label="Kết nối Zalo OA ESG Community" class="%s">%s<span>Kết nối Zalo OA</span></a>',
				esc_url( $cfg['zalo'] ),
				esc_attr( $zalo_cls ),
				$svgs['zalo']
			);
		}
		$html .= '</div>';
		return $html;
	}

	public static function shortcode_social_channels( $atts = [] ): string {
		$a = shortcode_atts( [ 'variant' => 'contact' ], (array) $atts, 'esg_social_channels' );
		return self::render_social_icons( sanitize_key( $a['variant'] ) );
	}

	public static function shortcode_brand_email(): string {
		$email = self::get( 'email' );
		return '<a href="mailto:' . esc_attr( $email ) . '" class="font-semibold text-violet-cta hover:underline">' . esc_html( $email ) . '</a>';
	}

	public static function register_admin_page(): void {
		add_options_page(
			'Kết nối Kênh & Mạng Xã Hội',
			'Kết nối Kênh & MXH',
			'manage_options',
			'esg-brand-channels',
			[ self::class, 'render_admin_page' ]
		);
	}

	public static function register_settings(): void {
		register_setting( 'esg_brand_channels_group', self::OPT_KEY, [
			'sanitize_callback' => static function ( $raw ): array {
				$in  = is_array( $raw ) ? $raw : [];
				$out = [];
				$out['brand_name'] = sanitize_text_field( $in['brand_name'] ?? 'ESG COMMUNITY VIỆT NAM' );
				$out['email']      = sanitize_email( $in['email'] ?? 'hello@esgcommunity.vn' ) ?: 'hello@esgcommunity.vn';
				$out['address']    = sanitize_text_field( $in['address'] ?? '' );
				$out['hours']      = sanitize_text_field( $in['hours'] ?? '' );
				foreach ( [ 'facebook', 'facebook_group', 'instagram', 'linkedin', 'tiktok', 'youtube', 'zalo' ] as $k ) {
					$out[ $k ] = esc_url_raw( trim( (string) ( $in[ $k ] ?? '' ) ) );
				}
				return $out;
			},
		] );
	}

	public static function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$cfg    = self::get_all();
		$labels = [
			'brand_name'     => [ 'Tên thương hiệu / Pháp nhân', 'text' ],
			'email'          => [ 'Email hỗ trợ chính thức', 'email' ],
			'address'        => [ 'Địa chỉ liên hệ', 'text' ],
			'hours'          => [ 'Giờ làm việc', 'text' ],
			'facebook'       => [ 'Facebook Fanpage URL', 'url' ],
			'facebook_group' => [ 'Facebook Group Cộng Đồng URL', 'url' ],
			'instagram'      => [ 'Instagram URL', 'url' ],
			'linkedin'       => [ 'LinkedIn URL', 'url' ],
			'tiktok'         => [ 'TikTok URL', 'url' ],
			'youtube'        => [ 'YouTube Channel URL', 'url' ],
			'zalo'           => [ 'Zalo OA / Hỗ trợ URL', 'url' ],
		];
		?>
		<div class="wrap">
			<h1>Cấu hình Logo, Email &amp; Kết nối Kênh Mạng Xã Hội</h1>
			<p>Các đường dẫn tại đây được đồng bộ tự động tới trang Liên hệ, Footer, Chi tiết Gói giải pháp và Cộng đồng.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'esg_brand_channels_group' ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( $labels as $key => [ $label, $type ] ) : ?>
						<tr>
							<th scope="row"><label for="esg_ch_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<input id="esg_ch_<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $type ); ?>" class="regular-text" name="<?php echo esc_attr( self::OPT_KEY ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $cfg[ $key ] ?? '' ); ?>">
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button( 'Lưu cấu hình kênh kết nối' ); ?>
			</form>
		</div>
		<?php
	}
}
