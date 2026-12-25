<?php
/**
 * Mô-đun Tự Kiểm Tra Tuân Thủ Rubric & Sửa DB An Toàn (BA Live Self-Audit):
 * - Quét trạng thái thực tế trong WordPress/WooCommerce cho A1-A4, B7-B9 và Bonus (MCP + AI).
 * - Đảm bảo mô hình 100% Đơn Online (tắt COD, kích hoạt >= 2 cổng thanh toán Online).
 * - Cung cấp nút sửa nhanh bảo vệ bằng wp_nonce và quyền manage_options.
 *
 * @package ESG_Rubric_Suite
 */

defined( 'ABSPATH' ) || exit;

final class ESG_Compliance_Checklist {

	private const ACTION_KEY   = 'esg_rubric_action';
	private const ALLOWED_MSGS = [
		'coupon_ok' => 'Đã bật WooCommerce Coupon và tạo mã ưu đãi ESG10 (giảm 10%).',
		'online_ok' => 'Đã bật các cổng thanh toán Online (VietQR, Ví điện tử Sandbox, BACS) và tắt COD.',
		'orphan_ok' => 'Đã dọn sạch bảng rác esg_coin_wallets / esg_coin_ledger và option cũ.',
		'wc_missing' => 'WooCommerce chưa được kích hoạt nên không thể thao tác Coupon/Gateway.',
	];

	/** Gắn hook admin-post.php xử lý an toàn các nút thao tác nhanh trong dashboard. */
	public static function init(): void {
		add_action( 'admin_post_' . self::ACTION_KEY, [ self::class, 'handle_safe_action' ] );
	}

	/** Thu thập trạng thái sống từ WP/DB cho từng hạng mục trong Rubric chấm điểm. */
	public static function collect_checks(): array {
		global $wpdb;
		$checks = [];

		// 1. A1 + A4: Blocksy Child Theme.
		$theme    = wp_get_theme();
		$is_child = is_child_theme() && 'blocksy' === strtolower( (string) $theme->get_template() );
		$checks[] = [ 'A1 / A4', 'Blocksy Child Theme đang kích hoạt', $is_child ? 'pass' : 'fail', sprintf( 'Theme: %s (Template: %s)', $theme->get( 'Name' ), $theme->get( 'Template' ) ?: $theme->get_template() ) ];

		// 2. A3: >= 20 bài viết, cảnh báo sót thương hiệu DOC, thiếu H2 hoặc thiếu ảnh.
		$pub_count = (int) ( wp_count_posts( 'post' )->publish ?? 0 );
		$doc_hits  = $no_h2 = $no_img = $no_thumb = [];
		foreach ( get_posts( [ 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1 ] ) as $p ) {
			if ( false !== stripos( $p->post_title . ' ' . $p->post_content, 'Dear Our Community' ) || false !== stripos( $p->post_content, 'dearourcommunity.com' ) ) {
				$doc_hits[] = '#' . $p->ID;
			}
			if ( false === stripos( $p->post_content, '<h2' ) ) {
				$no_h2[] = '#' . $p->ID;
			}
			if ( false === stripos( $p->post_content, '<img' ) ) {
				$no_img[] = '#' . $p->ID;
			}
			if ( ! get_post_thumbnail_id( $p->ID ) ) {
				$no_thumb[] = '#' . $p->ID;
			}
		}
		$a3_warn  = ! empty( $doc_hits ) || ! empty( $no_h2 ) || ! empty( $no_img ) || ! empty( $no_thumb );
		$checks[] = [ 'A3', 'Nội dung >= 20 bài sạch thương hiệu & chuẩn SEO', $pub_count < 20 ? 'fail' : ( $a3_warn ? 'warn' : 'pass' ), sprintf( 'Publish: %d | Sót DOC: %s | Thiếu H2: %s | Thiếu <img>: %d | Thiếu thumb: %d', $pub_count, $doc_hits ? implode( ',', $doc_hits ) : '0', $no_h2 ? implode( ',', $no_h2 ) : '0', count( $no_img ), count( $no_thumb ) ) ];

		// 3. A2: WooCommerce Coupon & >= 1 shop_coupon.
		$wc_on    = class_exists( 'WooCommerce' );
		$cp_on    = 'yes' === get_option( 'woocommerce_enable_coupons' );
		$cp_count = (int) ( wp_count_posts( 'shop_coupon' )->publish ?? 0 );
		$checks[] = [ 'A2', 'WooCommerce Coupon đã bật & >= 1 shop_coupon', ( $wc_on && $cp_on && $cp_count >= 1 ) ? 'pass' : 'fail', $wc_on ? sprintf( 'enable_coupons=%s | Coupon=%d', $cp_on ? 'yes' : 'no', $cp_count ) : 'WooCommerce chưa bật' ];

		// 4. A2: >= 2 cổng thanh toán Online (loại trừ COD & kiểm tra chặn môi trường của ESG_VietQR).
		$online_gws  = [];
		$cod_enabled = false;
		if ( $wc_on && function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gw ) {
				$is_on = isset( $gw->enabled ) && 'yes' === $gw->enabled;
				if ( 'cod' === $id ) {
					$cod_enabled = $is_on;
					continue;
				}
				if ( ! $is_on ) {
					continue;
				}
				if ( 'esg_online_pay' === $id && class_exists( 'ESG_VietQR' ) && method_exists( 'ESG_VietQR', 'is_gateway_blocked_in_env' ) && ESG_VietQR::is_gateway_blocked_in_env() ) {
					continue;
				}
				if ( 'esg_ewallet_sandbox' === $id && class_exists( 'ESG_VietQR' ) && method_exists( 'ESG_VietQR', 'is_public_environment' ) && ESG_VietQR::is_public_environment() ) {
					continue;
				}
				$online_gws[] = $id;
			}
		}
		$gw_status = count( $online_gws ) >= 2 ? ( $cod_enabled ? 'warn' : 'pass' ) : 'fail';
		$gw_detail = ( $online_gws ? 'Cổng Online bật: ' . implode( ', ', $online_gws ) : 'Chưa có cổng Online nào bật' ) . ( $cod_enabled ? ' (CẢNH BÁO: COD vẫn đang bật!)' : ' (COD đã tắt)' );
		$checks[]  = [ 'A2', '>= 2 cổng thanh toán Online đang kích hoạt (100% Đơn Online)', $gw_status, $gw_detail ];

		// 5. A4: GA4 & GSC.
		$ga4      = ESG_SEO_Analytics::get_ga4_id();
		$gsc      = ESG_SEO_Analytics::get_gsc_token();
		$checks[] = [ 'A4', 'Google Analytics 4 & Search Console', ( $ga4 && $gsc ) ? 'pass' : ( ( $ga4 || $gsc ) ? 'warn' : 'fail' ), sprintf( 'GA4: %s | GSC: %s', $ga4 ?: 'Chưa gắn', $gsc ? 'Đã gắn' : 'Chưa gắn' ) ];

		// 6. B8: Admin username != "Admin", Login Lockout + Math CAPTCHA, Strong Password & Hardening.
		$weak_adm = false;
		foreach ( get_users( [ 'role' => 'administrator', 'fields' => [ 'user_login' ] ] ) as $u ) {
			if ( 'admin' === strtolower( (string) $u->user_login ) ) {
				$weak_adm = true;
			}
		}
		$file_off   = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
		$xdbg       = file_exists( ABSPATH . 'local-xdebuginfo.php' );
		$captcha_ok = method_exists( 'ESG_Community_Core', 'verify_math_captcha' ) && method_exists( 'ESG_Community_Core', 'validate_strong_password' );
		$checks[]   = [ 'B8', 'Đăng nhập Lockout + Math CAPTCHA + Mật khẩu mạnh', ( ! $weak_adm && $file_off && ! $xdbg && $captcha_ok ) ? 'pass' : 'warn', sprintf( 'User "Admin": %s | CAPTCHA+StrongPW: %s | DISALLOW_FILE_EDIT: %s | local-xdebuginfo.php: %s', $weak_adm ? 'CẢNH BÁO TỒN TẠI' : 'An toàn', $captcha_ok ? 'Bật (WP+WC+Portal)' : 'Thiếu', $file_off ? 'true' : 'false', $xdbg ? 'Còn file' : 'Sạch' ) ];

		// 6b. B8: Pending Core/Theme/Plugin Updates & Verified Backups.
		$upd_core    = get_site_transient( 'update_core' );
		$upd_themes  = get_site_transient( 'update_themes' );
		$upd_plugins = get_site_transient( 'update_plugins' );
		$core_wait   = 0;
		if ( is_object( $upd_core ) && ! empty( $upd_core->updates ) && is_array( $upd_core->updates ) ) {
			foreach ( $upd_core->updates as $cu ) {
				if ( isset( $cu->response ) && 'latest' !== $cu->response ) {
					++$core_wait;
				}
			}
		}
		$theme_wait  = ( is_object( $upd_themes ) && ! empty( $upd_themes->response ) && is_array( $upd_themes->response ) ) ? array_keys( $upd_themes->response ) : [];
		$plugin_wait = ( is_object( $upd_plugins ) && ! empty( $upd_plugins->response ) && is_array( $upd_plugins->response ) ) ? array_keys( $upd_plugins->response ) : [];
		$upd_ok      = ( 0 === $core_wait && empty( $theme_wait ) && empty( $plugin_wait ) );
		$checks[]    = [ 'B8 / Upd', 'Trạng thái cập nhật Core / Theme / Plugin', $upd_ok ? 'pass' : 'warn', sprintf( 'Core: %s | Theme chờ: %s | Plugin chờ: %s', $core_wait ? $core_wait . ' bản' : 'Mới nhất', empty( $theme_wait ) ? '0' : implode( ', ', $theme_wait ), empty( $plugin_wait ) ? '0' : implode( ', ', $plugin_wait ) ) ];

		$bk_list  = class_exists( 'ESG_Backup_Restore' ) ? ESG_Backup_Restore::list_backups() : [];
		$bk_cnt   = count( $bk_list );
		$bk_last  = $bk_cnt > 0 ? (string) ( $bk_list[0]['filename'] ?? '' ) : '';
		$checks[] = [ 'B8 / Bak', 'Sao lưu & Khôi phục DB ngoài Git (backups/)', $bk_cnt > 0 ? 'pass' : 'warn', $bk_cnt > 0 ? sprintf( '%d bản sao lưu (mới nhất: %s)', $bk_cnt, $bk_last ) : 'Chưa tạo bản sao lưu nào' ];

		// 7. B9: blog_public == 1 & Sitemap.
		$pub      = '1' === (string) get_option( 'blog_public' );
		$sm_on    = function_exists( 'wp_sitemaps_get_server' ) && wp_sitemaps_get_server()->sitemaps_enabled();
		$http_ok  = self::probe_sitemap_reachable();
		$checks[] = [ 'B9', 'blog_public=1 & /wp-sitemap.xml khả dụng', ( $pub && $sm_on ) ? ( $http_ok ? 'pass' : 'warn' ) : 'fail', sprintf( 'blog_public=%s | Sitemap=%s | HTTP=%s', $pub ? '1' : '0', $sm_on ? 'Bật' : 'Tắt', $http_ok ? '200 OK' : 'Chưa loopback được' ) ];

		// 8. B7 / Bonus: Bảng rác coin & MCP Server + AI Chatbot.
		$orphans   = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'esg_coin_wallets' ) )
			|| (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'esg_coin_ledger' ) );
		$checks[]  = [ 'B7 / DB', 'Vệ sinh bảng rác wp_esg_coin_*', $orphans ? 'warn' : 'pass', $orphans ? 'Còn bảng rác esg_coin_wallets / esg_coin_ledger' : 'Không còn bảng rác' ];
		$mcp_ready = class_exists( 'ESG_MCP_Server' );
		$mcp_tools = $mcp_ready ? count( ESG_MCP_Server::get_tools_schema() ) : 0;
		$backend   = strtolower( (string) ( ESG_Rubric_Suite::get_settings()['ai_backend'] ?? 'faq' ) );
		$ai_ready  = $mcp_ready && 'faq' !== $backend;
		$checks[]  = [ 'Bonus', 'WordPress MCP Server & Trợ lý AI Chatbot', $ai_ready ? 'pass' : ( $mcp_ready ? 'warn' : 'fail' ), sprintf( 'MCP /wp-json/esg-ai/v1/mcp (%d tools) | AI: %s%s', $mcp_tools, strtoupper( $backend ), 'faq' === $backend ? ' (chưa bật LLM API)' : '' ) ];

		return $checks;
	}

	/** Thử HTTP HEAD /wp-sitemap.xml (cache 5 phút để không làm chậm màn hình Settings). */
	private static function probe_sitemap_reachable(): bool {
		if ( isset( $_GET['esg_recheck'] ) ) {
			delete_transient( 'esg_rs_sitemap_probe' );
		}
		if ( false !== ( $cached = get_transient( 'esg_rs_sitemap_probe' ) ) ) {
			return '1' === $cached;
		}
		$res = wp_remote_head( home_url( '/wp-sitemap.xml' ), [ 'timeout' => 2, 'sslverify' => false ] );
		$ok  = ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res );
		set_transient( 'esg_rs_sitemap_probe', $ok ? '1' : '0', 5 * MINUTE_IN_SECONDS );
		return $ok;
	}

	/** Render bảng trạng thái Live Self-Audit và các nút hành động có nonce. */
	public static function render_dashboard(): void {
		$msg_code = isset( $_GET['esg_msg'] ) ? sanitize_key( (string) wp_unslash( $_GET['esg_msg'] ) ) : '';
		if ( isset( self::ALLOWED_MSGS[ $msg_code ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( self::ALLOWED_MSGS[ $msg_code ] ) . '</p></div>';
		}
		$badges = [ 'pass' => [ 'ĐẠT', '#d1fae5', '#065f46' ], 'warn' => [ 'LƯU Ý', '#fef3c7', '#92400e' ], 'fail' => [ 'CHƯA ĐẠT', '#fee2e2', '#991b1b' ] ];
		echo '<div class="card" style="max-width:100%;margin-top:12px;padding:16px 20px;"><h2 style="margin-top:0;">Bảng Tự Kiểm Tra Rubric (Live DB &amp; WP Self-Audit)</h2>';
		echo '<table class="widefat striped"><thead><tr><th style="width:90px;">Tiêu chí</th><th>Hạng mục</th><th style="width:110px;">Trạng thái</th><th>Dữ liệu thực tế</th></tr></thead><tbody>';
		foreach ( self::collect_checks() as [ $code, $title, $status, $detail ] ) {
			[ $lbl, $bg, $fg ] = $badges[ $status ] ?? $badges['warn'];
			echo '<tr><td><strong>' . esc_html( $code ) . '</strong></td><td>' . esc_html( $title ) . '</td>';
			echo '<td><span style="display:inline-block;padding:2px 9px;border-radius:999px;font-weight:600;font-size:12px;background:' . esc_attr( $bg ) . ';color:' . esc_attr( $fg ) . ';">' . esc_html( $lbl ) . '</span></td>';
			echo '<td>' . esc_html( $detail ) . '</td></tr>';
		}
		echo '</tbody></table><h3 style="margin:16px 0 8px;">Công cụ sửa nhanh an toàn (1-Click Setup &amp; Cleanup)</h3><div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">';
		self::render_action_button( 'enable_coupon_esg10', 'Bật Coupon & Tạo mã ESG10 (10%)', 'button-primary' );
		self::render_action_button( 'enable_online_gateways', 'Bật >= 2 cổng Online & Tắt COD', 'button-secondary' );
		self::render_action_button( 'drop_orphan_coin_tables', 'Dọn bảng rác esg_coin_*', 'button-secondary', 'Xóa 2 bảng rác esg_coin_wallets và esg_coin_ledger?' );
		echo '<a class="button" href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank" rel="noopener noreferrer">Mở /wp-sitemap.xml</a>';
		echo '<a class="button" href="' . esc_url( home_url( '/robots.txt' ) ) . '" target="_blank" rel="noopener noreferrer">Mở /robots.txt</a>';
		echo '<a class="button" href="' . esc_url( rest_url( 'esg-ai/v1/mcp' ) ) . '" target="_blank" rel="noopener noreferrer">Mở MCP Manifest</a>';
		echo '<a class="button" href="' . esc_url( admin_url( 'options-general.php?page=esg-rubric-suite&esg_recheck=1' ) ) . '">Kiểm tra lại HTTP</a></div></div>';
	}

	/** Tạo form POST tới admin-post.php kèm wp_nonce_field chống CSRF. */
	private static function render_action_button( string $task, string $label, string $cls, string $confirm = '' ): void {
		$js = $confirm ? ' onclick="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ');"' : '';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:0;">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION_KEY ) . '"><input type="hidden" name="esg_task" value="' . esc_attr( $task ) . '">';
		wp_nonce_field( self::ACTION_KEY );
		echo '<button type="submit" class="button ' . esc_attr( $cls ) . '"' . $js . '>' . esc_html( $label ) . '</button></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** Thực thi tác vụ DB an toàn sau khi xác minh quyền manage_options và check_admin_referer. */
	public static function handle_safe_action(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không đủ quyền thực hiện thao tác.', 403 );
		}
		check_admin_referer( self::ACTION_KEY );
		delete_transient( 'esg_rs_sitemap_probe' );

		$task = isset( $_POST['esg_task'] ) ? sanitize_key( (string) wp_unslash( $_POST['esg_task'] ) ) : '';
		$msg  = 'wc_missing';
		if ( 'enable_coupon_esg10' === $task && class_exists( 'WooCommerce' ) ) {
			update_option( 'woocommerce_enable_coupons', 'yes' );
			if ( function_exists( 'wc_get_coupon_id_by_code' ) && ! wc_get_coupon_id_by_code( 'ESG10' ) && class_exists( 'WC_Coupon' ) ) {
				$cp = new WC_Coupon();
				$cp->set_code( 'ESG10' );
				$cp->set_discount_type( 'percent' );
				$cp->set_amount( 10 );
				$cp->set_individual_use( true );
				$cp->set_description( 'Mã ưu đãi ESG Community giảm 10%' );
				$cp->save();
			}
			$msg = 'coupon_ok';
		} elseif ( 'enable_online_gateways' === $task && class_exists( 'WooCommerce' ) ) {
			foreach ( [ 'esg_online_pay', 'esg_ewallet_sandbox', 'bacs' ] as $gw_id ) {
				$opt = is_array( $cur = get_option( 'woocommerce_' . $gw_id . '_settings', [] ) ) ? $cur : [];
				$opt['enabled'] = 'yes';
				if ( 'bacs' !== $gw_id && empty( $opt['test_mode'] ) ) {
					$opt['test_mode'] = 'no';
				}
				update_option( 'woocommerce_' . $gw_id . '_settings', $opt );
			}
			$cod            = is_array( $cur = get_option( 'woocommerce_cod_settings', [] ) ) ? $cur : [];
			$cod['enabled'] = 'no';
			update_option( 'woocommerce_cod_settings', $cod );
			$msg = 'online_ok';
		} elseif ( 'drop_orphan_coin_tables' === $task ) {
			global $wpdb;
			foreach ( [ 'esg_coin_wallets', 'esg_coin_ledger' ] as $suffix ) {
				$wpdb->query( "DROP TABLE IF EXISTS `{$wpdb->prefix}{$suffix}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", 'esg_coin_wallet_%' ) );
			$msg = 'orphan_ok';
		}

		wp_safe_redirect( admin_url( 'options-general.php?page=esg-rubric-suite&esg_msg=' . $msg ) );
		exit;
	}
}
