<?php
/**
 * Plugin Name:       ESG Rubric Suite
 * Plugin URI:        https://github.com/esg-community
 * Description:       Plugin mô-đun cho ESG Community: SEO & GA4/GSC (A4, B9), Trợ lý AI Chatbot đa backend (Bonus +1đ) và Tự kiểm tra Rubric theo DB.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            ESG Community Team
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       esg-rubric-suite
 *
 * @package ESG_Rubric_Suite
 */

defined( 'ABSPATH' ) || exit; // Chặn truy cập trực tiếp ngoài luồng WordPress (B8).

define( 'ESG_RS_VERSION', '1.0.0' );
define( 'ESG_RS_PATH', plugin_dir_path( __FILE__ ) );
define( 'ESG_RS_URL', plugin_dir_url( __FILE__ ) );
define( 'ESG_RS_OPT_KEY', 'esg_rubric_suite_settings' );

// Nạp 4 mô-đun đơn trách nhiệm để sinh viên dễ bảo trì & giải thích trong Vấn đáp C11.
require_once ESG_RS_PATH . 'includes/class-esg-seo-analytics.php';
require_once ESG_RS_PATH . 'includes/class-esg-mcp-server.php';
require_once ESG_RS_PATH . 'includes/class-esg-ai-chatbot.php';
require_once ESG_RS_PATH . 'includes/class-esg-compliance-checklist.php';
require_once ESG_RS_PATH . 'includes/class-esg-backup-restore.php';

/** Lớp điều phối chính: khởi tạo 3 mô-đun và gom cấu hình về Settings -> ESG Rubric Suite. */
final class ESG_Rubric_Suite {

	/** Giá trị mặc định lưu trong wp_options khi chưa cấu hình. */
	public static function defaults(): array {
		return [
			'gsc_token'       => '',
			'ga4_id'          => '',
			'seo_description' => 'Nền tảng kết nối tri thức, khóa học và công cụ thực hành Phát triển Bền vững (ESG) tại Việt Nam.',
			'ai_backend'      => 'faq', // Chọn: faq | gemini | claude | ollama.
			'gemini_api_key'  => '',
			'claude_api_key'  => '',
			'ollama_endpoint' => 'http://localhost:11434/api/chat',
			'ollama_model'    => 'llama3.2',
		];
	}

	/** Trả về cấu hình hiện tại đã hợp nhất với giá trị mặc định. */
	public static function get_settings(): array {
		$saved = get_option( ESG_RS_OPT_KEY, [] );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : [] );
	}

	/** Khởi chạy các mô-đun con và gắn hook trang Cài đặt trong WP Admin. */
	public static function init(): void {
		ESG_SEO_Analytics::init();
		ESG_MCP_Server::init();
		ESG_AI_Chatbot::init();
		ESG_Compliance_Checklist::init();
		ESG_Backup_Restore::init();
		add_action( 'admin_menu', [ self::class, 'register_admin_page' ] );
		add_action( 'admin_init', [ self::class, 'register_settings' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [ self::class, 'add_plugin_link' ] );
	}

	/** Đăng ký trang Settings -> ESG Rubric Suite chỉ cho quyền manage_options. */
	public static function register_admin_page(): void {
		add_options_page( 'ESG Rubric Suite', 'ESG Rubric Suite', 'manage_options', 'esg-rubric-suite', [ self::class, 'render_settings_page' ] );
	}

	/** Thêm nút truy cập nhanh vào trang Danh sách Plugin. */
	public static function add_plugin_link( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=esg-rubric-suite' ) ) . '">Cài đặt &amp; Audit</a>' );
		return $links;
	}

	/** Đăng ký nhóm tùy chọn với WordPress Settings API (có nonce & sanitize callback). */
	public static function register_settings(): void {
		register_setting( 'esg_rubric_suite_group', ESG_RS_OPT_KEY, [ 'type' => 'array', 'sanitize_callback' => [ self::class, 'sanitize_settings' ], 'default' => self::defaults() ] );
	}

	/** Hợp nhất dữ liệu đã làm sạch từ mô-đun SEO và AI Chatbot trước khi lưu DB. */
	public static function sanitize_settings( $raw ): array {
		$in   = is_array( $raw ) ? $raw : [];
		$prev = self::get_settings();
		return array_merge( ESG_SEO_Analytics::sanitize_settings( $in, $prev ), ESG_AI_Chatbot::sanitize_settings( $in, $prev ) );
	}

	/** Hiển thị trang quản trị hợp nhất Bảng Self-Audit Rubric và Form cấu hình. */
	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opts = self::get_settings();
		echo '<div class="wrap"><h1>ESG Rubric Suite &mdash; SEO, GA4, AI Chatbot &amp; Live Audit</h1>';
		ESG_Compliance_Checklist::render_dashboard();
		echo '<form method="post" action="options.php" style="margin-top:20px;">';
		settings_fields( 'esg_rubric_suite_group' );
		ESG_SEO_Analytics::render_settings_fields( $opts );
		ESG_AI_Chatbot::render_settings_fields( $opts );
		submit_button( 'Lưu cấu hình SEO, GA4 & AI Chatbot' );
		echo '</form>';
		ESG_Backup_Restore::render_admin_panel();
		echo '</div>';
	}
}

ESG_Rubric_Suite::init();
