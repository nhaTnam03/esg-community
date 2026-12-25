<?php
/**
 * Mô-đun Trợ lý AI Chatbot ESG tích hợp WordPress MCP Server (Bonus +1đ):
 * - Endpoint REST POST /wp-json/esg-ai/v1/chat xác thực Nonce, giới hạn 15 req/5 phút/IP, tối đa 500 ký tự.
 * - Luôn gọi ESG_MCP_Server::dispatch_for_prompt() trước để lấy dữ liệu sống (gói, coupon, cổng Online, bài viết, đơn hàng).
 * - Hỗ trợ 3 backend (Gemini, Claude, Local Ollama) + tổng hợp trả lời trực tiếp từ MCP khi ở chế độ FAQ/fallback.
 * - API key đọc từ hằng số ESG_GEMINI_API_KEY / ESG_CLAUDE_API_KEY hoặc option, KHÔNG lộ ra HTML/JS.
 *
 * @package ESG_Rubric_Suite
 */

defined( 'ABSPATH' ) || exit;

final class ESG_AI_Chatbot {

	private const REST_NS        = 'esg-ai/v1';
	private const RATE_LIMIT_MAX = 15;
	private const RATE_WINDOW    = 5 * MINUTE_IN_SECONDS;
	private const MAX_PROMPT_LEN = 500;
	private const GEMINI_MODEL    = 'gemini-3.5-flash-lite';
	private const GEMINI_ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';
	private const GEMINI_TIMEOUT = 20;

	/** Lỗi gần nhất khi gọi LLM (lưu tạm để hiển thị trong trang quản trị). */
	private static ?string $last_error = null;

	/** Đăng ký REST API, nạp CSS/JS (defer + filemtime) và chèn widget ở wp_footer. */
	public static function init(): void {
		add_action( 'rest_api_init', [ self::class, 'register_rest_routes' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue_assets' ] );
		add_action( 'wp_footer', [ self::class, 'render_widget' ], 30 );
		add_action( 'admin_post_esg_test_gemini', [ self::class, 'handle_test_gemini' ] );
	}

	/** Ẩn widget trên trang quản trị, Thanh toán và Đăng nhập/Đăng ký/Tài khoản để không che nút thao tác. */
	private static function should_render_widget(): bool {
		return ! is_admin() && ! is_feed()
			&& ! ( ( function_exists( 'is_checkout' ) && is_checkout() ) || is_page( [ 'thanh-toan', 'dang-nhap', 'dang-ky', 'tai-khoan' ] ) || ( function_exists( 'is_account_page' ) && is_account_page() ) );
	}

	/** Nạp CSS/JS bằng filemtime() và truyền duy nhất REST URL + Nonce (không có API key). */
	public static function enqueue_assets(): void {
		if ( ! self::should_render_widget() ) {
			return;
		}
		wp_enqueue_style( 'esg-ai-chatbot', ESG_RS_URL . 'assets/chatbot.css', [], (string) filemtime( ESG_RS_PATH . 'assets/chatbot.css' ) );
		wp_enqueue_script( 'esg-ai-chatbot', ESG_RS_URL . 'assets/chatbot.js', [], (string) filemtime( ESG_RS_PATH . 'assets/chatbot.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
		wp_localize_script( 'esg-ai-chatbot', 'esgChatbotConfig', [ 'restUrl' => esc_url_raw( rest_url( self::REST_NS . '/chat' ) ), 'nonce' => wp_create_nonce( 'wp_rest' ), 'maxLen' => self::MAX_PROMPT_LEN ] );
	}

	/** Đăng ký route POST /wp-json/esg-ai/v1/chat với permission_callback xác thực Nonce. */
	public static function register_rest_routes(): void {
		register_rest_route( self::REST_NS, '/chat', [
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => [ self::class, 'handle_chat_request' ],
			'permission_callback' => [ self::class, 'verify_chat_nonce' ],
		] );
	}

	/** Kiểm tra X-WP-Nonce cho cả khách vãng lai (WP core chỉ tự kiểm tra với user đã đăng nhập). */
	public static function verify_chat_nonce( WP_REST_Request $request ) {
		$nonce = (string) ( $request->get_header( 'X-WP-Nonce' ) ?: $request->get_param( '_wpnonce' ) );
		return wp_verify_nonce( $nonce, 'wp_rest' ) ? true : new WP_Error( 'esg_invalid_nonce', 'Phiên làm việc hết hạn. Vui lòng tải lại trang.', [ 'status' => 403 ] );
	}

	/** Làm sạch prompt -> giới hạn IP -> truy vấn MCP Server -> gọi LLM hoặc tổng hợp từ dữ liệu MCP sống. */
	public static function handle_chat_request( WP_REST_Request $request ) {
		$prompt = trim( preg_replace( '/\s+/', ' ', sanitize_textarea_field( wp_strip_all_tags( (string) $request->get_param( 'prompt' ) ) ) ) );
		if ( '' === $prompt ) {
			return new WP_Error( 'esg_empty_prompt', 'Vui lòng nhập câu hỏi về ESG trước khi gửi.', [ 'status' => 400 ] );
		}
		$prompt = mb_substr( $prompt, 0, self::MAX_PROMPT_LEN, 'UTF-8' );
		if ( ! self::consume_rate_limit() ) {
			return new WP_Error( 'esg_rate_limited', 'Bạn đã gửi quá 15 câu hỏi trong 5 phút. Vui lòng thử lại sau.', [ 'status' => 429 ] );
		}

		$opts       = ESG_Rubric_Suite::get_settings();
		$backend    = (string) ( $opts['ai_backend'] ?? 'faq' );
		$mcp        = ESG_MCP_Server::dispatch_for_prompt( $prompt );
		$system     = 'Bạn là Trợ lý AI của ESG Community Việt Nam. Chỉ trả lời dựa trên [DỮ LIỆU TRỰC TIẾP TỪ ESG MCP SERVER] kèm theo; '
			. 'tuyệt đối không bịa giá tiền, mã giảm giá hay URL, và chỉ hướng dẫn Đơn Online (VietQR, Ví điện tử/Thẻ Online, BACS — KHÔNG nhắc COD). Trả lời tiếng Việt súc tích (<160 từ).';
		$llm_input  = "Câu hỏi khách hàng: {$prompt}\n\n" . $mcp['context_text'];
		$llm_reply  = 'faq' === $backend ? null : self::call_llm_backend( $backend, $opts, $system, $llm_input );
		$reply_text = is_string( $llm_reply ) ? trim( $llm_reply ) : '';
		$used       = '' !== $reply_text ? $backend : 'faq';

		return rest_ensure_response( [
			'reply'     => '' !== $reply_text ? $reply_text : self::synthesize_mcp_reply( $prompt, $mcp ),
			'provider'  => $used,
			'fallback'  => ( 'faq' === $used && 'faq' !== $backend ),
			'mcp_tools' => $mcp['tools'],
			'links'     => array_slice( $mcp['links'], 0, 3 ),
		] );
	}

	/** Gọi Gemini / Claude / Ollama ở phía PHP server với dữ liệu MCP; trả null nếu thiếu key hoặc lỗi API. */
	private static function call_llm_backend( string $backend, array $opts, string $system, string $user_content ): ?string {
		if ( 'gemini' === $backend ) {
			$key = self::resolve_secret( 'ESG_GEMINI_API_KEY', 'gemini_api_key' );
			if ( '' === $key ) {
				self::remember_gemini_error( 'Chưa cấu hình Google Gemini API Key.' );
				return null;
			}
			$data = self::post_json( self::GEMINI_ENDPOINT . self::GEMINI_MODEL . ':generateContent', [ 'x-goog-api-key' => $key ], [
				'system_instruction' => [ 'parts' => [ [ 'text' => $system ] ] ],
				'contents'           => [ [ 'role' => 'user', 'parts' => [ [ 'text' => $user_content ] ] ] ],
				'generationConfig'   => [ 'temperature' => 0.3, 'maxOutputTokens' => 1024 ],
			], self::GEMINI_TIMEOUT );
			if ( ! is_array( $data ) ) {
				self::remember_gemini_error( self::$last_error ?: 'Không gọi được Gemini API.' );
				return null;
			}
			$text = self::extract_gemini_text( $data );
			if ( null === $text ) {
				self::remember_gemini_error( self::$last_error ?: 'Gemini không trả lời.' );
				return null;
			}
			delete_transient( 'esg_gemini_last_error' );
			return $text;
		}
		if ( 'claude' === $backend && '' !== ( $key = self::resolve_secret( 'ESG_CLAUDE_API_KEY', 'claude_api_key' ) ) ) {
			$data = self::post_json( 'https://api.anthropic.com/v1/messages', [ 'x-api-key' => $key, 'anthropic-version' => '2023-06-01' ], [
				'model' => 'claude-haiku-5-5', 'max_tokens' => 512, 'system' => $system, 'messages' => [ [ 'role' => 'user', 'content' => $user_content ] ],
			] );
			$content = $data['content'] ?? null;
			if ( is_array( $content ) ) {
				foreach ( $content as $block ) {
					if ( is_array( $block ) && 'text' === ( $block['type'] ?? '' ) && isset( $block['text'] ) && '' !== trim( (string) $block['text'] ) ) {
						return trim( (string) $block['text'] );
					}
				}
			}
			return null;
		}
		if ( 'ollama' === $backend ) {
			$url = (string) ( $opts['ollama_endpoint'] ?? 'http://localhost:11434/api/chat' );
			if ( ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ), [ 'http', 'https' ], true ) ) {
				return null;
			}
			// Dùng wp_remote_post thay vì wp_safe_remote_post để không bị chặn localhost Ollama.
			$data = self::post_json( $url, [], [
				'model' => ( $opts['ollama_model'] ?? 'llama3.2' ) ?: 'llama3.2', 'stream' => false,
				'messages' => [ [ 'role' => 'system', 'content' => $system ], [ 'role' => 'user', 'content' => $user_content ] ],
			], 20 );
			return $data['message']['content'] ?? null;
		}
		return null;
	}

	/** Tách phần trả lời văn bản từ response generateContent (bỏ qua thought part); ghi lỗi nếu không có. */
	private static function extract_gemini_text( array $data ): ?string {
		if ( isset( $data['error']['message'] ) ) {
			self::$last_error = 'Gemini báo lỗi: ' . (string) $data['error']['message'];
			return null;
		}
		$cand = $data['candidates'][0] ?? null;
		if ( ! is_array( $cand ) ) {
			$block = (string) ( $data['promptFeedback']['blockReason'] ?? '' );
			self::$last_error = 'Gemini không trả về ứng viên' . ( '' !== $block ? ' (blockReason: ' . $block . ')' : '' ) . '.';
			return null;
		}
		$texts = [];
		$parts = $cand['content']['parts'] ?? null;
		if ( is_array( $parts ) ) {
			foreach ( $parts as $part ) {
				if ( ! is_array( $part ) || ! isset( $part['text'] ) || ! empty( $part['thought'] ) ) {
					continue;
				}
				$piece = trim( (string) $part['text'] );
				if ( '' !== $piece ) {
					$texts[] = $piece;
				}
			}
		}
		if ( empty( $texts ) ) {
			$finish = (string) ( $cand['finishReason'] ?? '' );
			self::$last_error = 'Gemini không có nội dung trả lời' . ( '' !== $finish ? ' (finishReason: ' . $finish . ')' : '' ) . '.';
			return null;
		}
		return implode( "\n", $texts );
	}

	/** Lưu lỗi Gemini gần nhất vào transient để admin xem trong trang cài đặt. */
	private static function remember_gemini_error( string $message ): void {
		set_transient( 'esg_gemini_last_error', [ 'time' => time(), 'message' => $message ], HOUR_IN_SECONDS );
	}

	/** Gửi 1 yêu cầu thử tới Gemini bằng key đã lưu để kiểm tra kết nối từ máy chủ. */
	public static function test_gemini_key(): array {
		$key = self::resolve_secret( 'ESG_GEMINI_API_KEY', 'gemini_api_key' );
		if ( '' === $key ) {
			return [ 'ok' => false, 'message' => 'Chưa có Google Gemini API Key. Hãy dán key và lưu cấu hình trước.' ];
		}
		self::$last_error = null;
		$data = self::post_json( self::GEMINI_ENDPOINT . self::GEMINI_MODEL . ':generateContent', [ 'x-goog-api-key' => $key ], [
			'contents'         => [ [ 'role' => 'user', 'parts' => [ [ 'text' => 'Trả lời đúng một từ: OK' ] ] ] ],
			'generationConfig' => [ 'temperature' => 0, 'maxOutputTokens' => 64 ],
		], self::GEMINI_TIMEOUT );
		if ( ! is_array( $data ) ) {
			return [ 'ok' => false, 'message' => 'Gọi Gemini thất bại — ' . ( self::$last_error ?: 'không rõ lỗi.' ) ];
		}
		$text = self::extract_gemini_text( $data );
		if ( null === $text ) {
			return [ 'ok' => false, 'message' => 'Gemini phản hồi nhưng không có nội dung — ' . ( self::$last_error ?: 'không rõ lỗi.' ) ];
		}
		return [ 'ok' => true, 'message' => sprintf( 'Kết nối Gemini thành công (model %s). Phản hồi thử: %s', self::GEMINI_MODEL, mb_substr( (string) preg_replace( '/\s+/u', ' ', $text ), 0, 100 ) ) ];
	}

	/** Xử lý nút "Kiểm tra kết nối Gemini ngay" (admin-post, yêu cầu quyền + nonce). */
	public static function handle_test_gemini(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không đủ quyền thực hiện thao tác.', 403 );
		}
		check_admin_referer( 'esg_test_gemini' );
		$result = self::test_gemini_key();
		if ( ! empty( $result['ok'] ) ) {
			delete_transient( 'esg_gemini_last_error' );
		}
		set_transient( 'esg_gemini_test_result', $result, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=esg-rubric-suite&esg_gemini_tested=1#ai-chatbot' ) );
		exit;
	}

	/** Helper gửi HTTP POST JSON, lưu lại lỗi gần nhất để chẩn đoán trong admin. */
	private static function post_json( string $url, array $headers, array $payload, int $timeout = 15 ): ?array {
		self::$last_error = null;
		$res = wp_remote_post( $url, [ 'timeout' => $timeout, 'headers' => array_merge( [ 'Content-Type' => 'application/json' ], $headers ), 'body' => wp_json_encode( $payload ) ] );
		if ( is_wp_error( $res ) ) {
			self::$last_error = 'Lỗi kết nối máy chủ: ' . $res->get_error_message();
			return null;
		}
		$code    = (int) wp_remote_retrieve_response_code( $res );
		$body    = (string) wp_remote_retrieve_body( $res );
		$decoded = json_decode( $body, true );
		if ( 200 !== $code ) {
			$msg = is_array( $decoded ) ? (string) ( $decoded['error']['message'] ?? '' ) : '';
			if ( '' === $msg ) {
				$msg = trim( wp_strip_all_tags( $body ) );
			}
			self::$last_error = sprintf( 'HTTP %d%s', $code, '' !== $msg ? ': ' . mb_substr( $msg, 0, 300 ) : '' );
			return null;
		}
		if ( ! is_array( $decoded ) ) {
			self::$last_error = 'API trả về dữ liệu không phải JSON hợp lệ.';
			return null;
		}
		return $decoded;
	}

	/** Giới hạn 15 yêu cầu / 5 phút theo IP bằng Transient. */
	private static function consume_rate_limit(): bool {
		$ip  = filter_var( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '', FILTER_VALIDATE_IP ) ?: 'unknown';
		$key = 'esg_ai_rl_' . md5( $ip );
		$now = time();
		$st  = get_transient( $key );
		if ( ! is_array( $st ) || (int) ( $st['expires'] ?? 0 ) <= $now ) {
			$st = [ 'count' => 0, 'expires' => $now + self::RATE_WINDOW ];
		}
		if ( (int) $st['count'] >= self::RATE_LIMIT_MAX ) {
			return false;
		}
		$st['count'] = (int) $st['count'] + 1;
		set_transient( $key, $st, max( 1, (int) $st['expires'] - $now ) );
		return true;
	}

	/** Đọc API key từ hằng số wp-config.php trước rồi mới rơi về WP option. */
	public static function resolve_secret( string $const_name, string $option_key ): string {
		if ( defined( $const_name ) && is_string( constant( $const_name ) ) && '' !== trim( constant( $const_name ) ) ) {
			return trim( constant( $const_name ) );
		}
		return trim( (string) ( ESG_Rubric_Suite::get_settings()[ $option_key ] ?? '' ) );
	}

	/** Tổng hợp câu trả lời tiếng Việt trực tiếp từ dữ liệu sống của các công cụ MCP (chế độ FAQ/Fallback). */
	private static function synthesize_mcp_reply( string $prompt, array $mcp ): string {
		$data  = $mcp['data'] ?? [];
		$parts = [];

		if ( isset( $data['lookup_online_order_status'] ) ) {
			$ord = $data['lookup_online_order_status'];
			if ( ! empty( $ord['found'] ) ) {
				$parts[] = sprintf( 'Đơn Online #%d hiện ở trạng thái "%s" (%s, tổng %s). Số tài liệu có thể tải: %d.', $ord['order_id'], $ord['status_label'], $ord['payment_method_title'], $ord['total_formatted'], $ord['downloadable_count'] );
			} else {
				$parts[] = (string) ( $ord['message'] ?? 'Không tìm thấy đơn hàng khớp với thông tin đã nhập.' );
			}
		} elseif ( preg_match( '/(kiểm tra|tra cứu|trạng thái)\s*đơn/iu', $prompt ) ) {
			$parts[] = 'Để tra cứu đơn Online an toàn, vui lòng nhắn kèm mã đơn và email thanh toán (ví dụ: Kiểm tra đơn #123 email@example.com).';
		}

		if ( ! empty( $data['search_esg_packages']['items'] ) ) {
			$list = [];
			foreach ( array_slice( $data['search_esg_packages']['items'], 0, 4 ) as $pkg ) {
				$tag    = $pkg['is_contact_only'] ? 'Liên hệ' : ( $pkg['instant_online_download'] ? 'Tải Online ngay' : 'Đơn Online' );
				$list[] = sprintf( '• %s: %s (%s)', $pkg['name'], $pkg['price_formatted'], $tag );
			}
			$parts[] = "Các gói giải pháp ESG hiện có:\n" . implode( "\n", $list );
		}

		if ( isset( $data['list_active_coupons'] ) ) {
			$cp = $data['list_active_coupons'];
			if ( ! empty( $cp['coupons_enabled'] ) && ! empty( $cp['items'] ) ) {
				$codes = array_map( static fn( $c ) => $c['code'] . ( 'percent' === $c['discount_type'] ? ' (-' . $c['amount'] . '%)' : ' (-' . number_format( (float) $c['amount'], 0, ',', '.' ) . 'đ)' ), array_slice( $cp['items'], 0, 4 ) );
				$parts[] = 'Mã giảm giá đang áp dụng: ' . implode( ', ', $codes ) . ' (nhập tại Giỏ hàng hoặc Thanh toán Online).';
			} else {
				$parts[] = 'Hiện chưa có mã giảm giá công khai nào đang bật.';
			}
		}

		if ( ! empty( $data['get_online_order_guide'] ) ) {
			$g   = $data['get_online_order_guide'];
			$gws = array_map( static fn( $gw ) => $gw['title'], $g['online_gateways'] ?? [] );
			$parts[] = sprintf(
				"Quy trình Đơn Online (100%% trực tuyến):\n1. Chọn gói -> 2. Áp mã ưu đãi -> 3. Thanh toán Online (%s) -> 4. Tải PDF ngay tại trang Cảm ơn & Tài khoản.\nHỗ trợ: %s",
				$gws ? implode( ', ', $gws ) : 'Chuyển khoản / VietQR Online',
				$g['channels']['email'] ?? 'hello@esgcommunity.vn'
			);
		}

		if ( ! empty( $data['search_esg_articles']['items'] ) ) {
			$arts = array_map( static fn( $a ) => '• ' . $a['title'], array_slice( $data['search_esg_articles']['items'], 0, 3 ) );
			$parts[] = "Bài viết kiến thức ESG liên quan:\n" . implode( "\n", $arts );
		}

		return ! empty( $parts )
			? implode( "\n\n", $parts )
			: 'Xin chào! Bạn có thể hỏi về gói ESG, mã giảm giá (ESG10/ESG50K), cách thanh toán Đơn Online, bài viết ESG hoặc tra cứu đơn (#ID + email).';
	}

	/** Render widget trợ lý nổi WCAG (nút >=44x44px, Escape đóng, vùng aria-live). */
	public static function render_widget(): void {
		if ( ! self::should_render_widget() ) {
			return;
		}
		?>
		<div class="esg-ai-root" data-esg-ai-widget>
			<button type="button" id="esg-ai-toggle" class="esg-ai-toggle" aria-expanded="false" aria-controls="esg-ai-panel" aria-label="Mở trợ lý AI ESG">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
				<span class="esg-ai-toggle-label">Hỏi AI ESG</span>
			</button>
			<section id="esg-ai-panel" class="esg-ai-panel" role="dialog" aria-modal="false" aria-labelledby="esg-ai-title" hidden>
				<header class="esg-ai-header">
					<div><h2 id="esg-ai-title" class="esg-ai-title">Trợ lý AI ESG</h2><p class="esg-ai-subtitle">Tra cứu gói, mã ưu đãi &amp; kiến thức ESG</p></div>
					<button type="button" id="esg-ai-close" class="esg-ai-close" aria-label="Đóng trợ lý AI">&times;</button>
				</header>
				<div id="esg-ai-messages" class="esg-ai-messages" role="log" aria-live="polite" aria-atomic="false">
					<div class="esg-ai-msg esg-ai-msg--bot">Xin chào! Tôi có thể hỗ trợ bạn xem gói ESG, mã ưu đãi, hướng dẫn Đơn Online và bài viết kiến thức.</div>
				</div>
				<div class="esg-ai-chips" aria-label="Gợi ý câu hỏi nhanh">
					<button type="button" class="esg-ai-chip" data-esg-prompt="Các gói giải pháp ESG có gì?">Gói ESG?</button>
					<button type="button" class="esg-ai-chip" data-esg-prompt="Mã giảm giá và thanh toán Online?">Mã ưu đãi &amp; Online</button>
					<button type="button" class="esg-ai-chip" data-esg-prompt="Tìm bài viết kiến thức ESG">Bài viết ESG</button>
				</div>
				<form id="esg-ai-form" class="esg-ai-form">
					<label for="esg-ai-input" class="screen-reader-text">Nhập câu hỏi về ESG</label>
					<input id="esg-ai-input" type="text" maxlength="500" autocomplete="off" placeholder="Hỏi về ESG..." required>
					<button type="submit" id="esg-ai-send" class="esg-ai-send">Gửi</button>
				</form>
			</section>
		</div>
		<?php
	}

	/** Làm sạch cài đặt AI; giữ nguyên API key cũ trong DB nếu admin không nhập mới. */
	public static function sanitize_settings( array $in, array $prev ): array {
		$backend = (string) ( $in['ai_backend'] ?? 'faq' );
		$gemini  = ! empty( $in['clear_gemini_key'] ) ? '' : ( trim( (string) ( $in['gemini_api_key'] ?? '' ) ) ?: (string) ( $prev['gemini_api_key'] ?? '' ) );
		$claude  = ! empty( $in['clear_claude_key'] ) ? '' : ( trim( (string) ( $in['claude_api_key'] ?? '' ) ) ?: (string) ( $prev['claude_api_key'] ?? '' ) );
		$ollama  = esc_url_raw( trim( (string) ( $in['ollama_endpoint'] ?? 'http://localhost:11434/api/chat' ) ) );
		return [
			'ai_backend'      => in_array( $backend, [ 'faq', 'gemini', 'claude', 'ollama' ], true ) ? $backend : 'faq',
			'gemini_api_key'  => sanitize_text_field( $gemini ),
			'claude_api_key'  => sanitize_text_field( $claude ),
			'ollama_endpoint' => $ollama ?: 'http://localhost:11434/api/chat',
			'ollama_model'    => sanitize_text_field( (string) ( $in['ollama_model'] ?? 'llama3.2' ) ) ?: 'llama3.2',
		];
	}

	/** Render cài đặt AI Chatbot và thông tin kết nối WordPress MCP Server cho Antigravity / Claude Desktop. */
	public static function render_settings_fields( array $opts ): void {
		$c_gem    = defined( 'ESG_GEMINI_API_KEY' ) && '' !== trim( (string) ESG_GEMINI_API_KEY );
		$c_cla    = defined( 'ESG_CLAUDE_API_KEY' ) && '' !== trim( (string) ESG_CLAUDE_API_KEY );
		$db_g     = '' !== trim( (string) ( $opts['gemini_api_key'] ?? '' ) );
		$db_c     = '' !== trim( (string) ( $opts['claude_api_key'] ?? '' ) );
		$has_mcp_tok = defined( 'ESG_MCP_TOKEN' ) && is_string( ESG_MCP_TOKEN ) && '' !== trim( ESG_MCP_TOKEN );
		$mcp_url     = esc_url_raw( rest_url( self::REST_NS . '/mcp' ) );
		$mcp_entry   = [ 'url' => $mcp_url ] + ( $has_mcp_tok ? [ 'headers' => [ 'Authorization' => 'Bearer <ESG_MCP_TOKEN>' ] ] : [] );
		$mcp_json    = wp_json_encode( [ 'mcpServers' => [ 'esg-community' => $mcp_entry ] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		$test_url    = add_query_arg( [ 'action' => 'esg_test_gemini', '_wpnonce' => wp_create_nonce( 'esg_test_gemini' ) ], admin_url( 'admin-post.php' ) );
		?>
		<h2 id="ai-chatbot">2. Cấu hình Trợ lý AI Chatbot &amp; WordPress MCP Server (Bonus +1đ)</h2>
		<p class="description">API key xử lý phía PHP server (ưu tiên <code>wp-config.php</code>) và không xuất ra HTML/JS. Mọi chế độ đều lấy dữ liệu sống từ MCP Server.</p>
		<p style="margin:8px 0 0;"><a class="button" href="<?php echo esc_url( $test_url ); ?>">Kiểm tra kết nối Gemini ngay</a> <span class="description">Gửi thử 1 câu tới Google bằng key đã lưu để xem lỗi cụ thể (nếu có).</span></p>
		<?php
		$test_res = get_transient( 'esg_gemini_test_result' );
		if ( isset( $_GET['esg_gemini_tested'] ) && is_array( $test_res ) ) {
			$test_ok = ! empty( $test_res['ok'] );
			echo '<div class="notice ' . ( $test_ok ? 'notice-success' : 'notice-error' ) . '" style="margin:10px 0;padding:8px 12px;"><p style="margin:4px 0;"><strong>Kiểm tra Gemini:</strong> ' . esc_html( (string) ( $test_res['message'] ?? '' ) ) . '</p></div>';
			delete_transient( 'esg_gemini_test_result' );
		}
		$last_err = get_transient( 'esg_gemini_last_error' );
		if ( is_array( $last_err ) && ! empty( $last_err['message'] ) ) {
			echo '<div class="notice notice-warning" style="margin:10px 0;padding:8px 12px;"><p style="margin:4px 0;"><strong>Lỗi Gemini gần nhất khi chatbot trả lời</strong> (' . esc_html( wp_date( 'H:i d/m/Y', (int) ( $last_err['time'] ?? time() ) ) ) . '): ' . esc_html( (string) $last_err['message'] ) . '</p></div>';
		}
		?>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="esg_ai_backend">Backend AI đang dùng</label></th>
				<td><select id="esg_ai_backend" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[ai_backend]">
					<option value="faq" <?php selected( $opts['ai_backend'], 'faq' ); ?>>MCP + FAQ ESG nội bộ (Không cần API key)</option>
					<option value="gemini" <?php selected( $opts['ai_backend'], 'gemini' ); ?>>Google Gemini (<?php echo esc_html( self::GEMINI_MODEL ); ?> + MCP)</option>
					<option value="claude" <?php selected( $opts['ai_backend'], 'claude' ); ?>>Anthropic Claude (claude-haiku-5-5 + MCP)</option>
					<option value="ollama" <?php selected( $opts['ai_backend'], 'ollama' ); ?>>Local Ollama (Self-hosted + MCP)</option>
				</select></td></tr>
			<?php foreach ( [ [ 'gemini_api_key', 'Google Gemini API Key', 'ESG_GEMINI_API_KEY', 'clear_gemini_key', $c_gem, $db_g, 'AIza...' ], [ 'claude_api_key', 'Anthropic Claude API Key', 'ESG_CLAUDE_API_KEY', 'clear_claude_key', $c_cla, $db_c, 'sk-ant-...' ] ] as [ $k, $lbl, $cn, $clr, $has_c, $has_db, $ph ] ) : ?>
			<tr><th scope="row"><label for="esg_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $lbl ); ?></label></th>
				<td><input id="esg_<?php echo esc_attr( $k ); ?>" type="password" autocomplete="new-password" class="regular-text" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[<?php echo esc_attr( $k ); ?>]" value="" placeholder="<?php echo $has_db ? 'Đã lưu key (nhập mới để đổi)' : esc_attr( $ph ); ?>" <?php disabled( $has_c ); ?>>
				<?php if ( $has_c ) : ?> <span style="color:#065f46;font-weight:600;">Đang dùng hằng số <code><?php echo esc_html( $cn ); ?></code></span>
				<?php elseif ( $has_db ) : ?> <label style="margin-left:8px;"><input type="checkbox" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[<?php echo esc_attr( $clr ); ?>]" value="1"> Xóa key</label><?php endif; ?></td></tr>
			<?php endforeach; ?>
			<tr><th scope="row"><label for="esg_ollama_endpoint">Ollama Endpoint &amp; Model</label></th>
				<td><input id="esg_ollama_endpoint" type="url" class="regular-text" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[ollama_endpoint]" value="<?php echo esc_attr( $opts['ollama_endpoint'] ?? 'http://localhost:11434/api/chat' ); ?>">
				<input id="esg_ollama_model" type="text" class="small-text" style="width:130px;" name="<?php echo esc_attr( ESG_RS_OPT_KEY ); ?>[ollama_model]" value="<?php echo esc_attr( $opts['ollama_model'] ?? 'llama3.2' ); ?>" aria-label="Ollama model"></td></tr>
			<tr><th scope="row">WordPress MCP Endpoint</th>
				<td><code><?php echo esc_html( $mcp_url ); ?></code>
				<p class="description">5 công cụ MCP: <code>search_esg_packages</code>, <code>search_esg_articles</code>, <code>list_active_coupons</code>, <code>get_online_order_guide</code>, <code>lookup_online_order_status</code>. <?php echo defined( 'ESG_MCP_TOKEN' ) && ESG_MCP_TOKEN ? 'Đang bảo vệ bằng <code>ESG_MCP_TOKEN</code>.' : 'Có thể đặt <code>ESG_MCP_TOKEN</code> trong <code>wp-config.php</code> để bật Bearer Auth.'; ?></p>
				<textarea readonly rows="7" class="large-text code" style="margin-top:6px;background:#f8fafc;"><?php echo esc_textarea( (string) $mcp_json ); ?></textarea></td></tr>
		</table>
		<?php
	}
}
