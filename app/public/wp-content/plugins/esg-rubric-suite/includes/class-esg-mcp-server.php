<?php
/**
 * Mô-đun WordPress MCP Server (Model Context Protocol — JSON-RPC 2.0):
 * - Cung cấp endpoint MCP chuẩn tại POST /wp-json/esg-ai/v1/mcp và Server Card tại GET /wp-json/esg-ai/v1/mcp.
 * - Mở 5 công cụ chỉ đọc (read-only tools) truy vấn dữ liệu sống từ WordPress/WooCommerce cho AI Chatbot và MCP Client ngoài.
 * - Bắt buộc xác thực Bearer token qua hằng số ESG_MCP_TOKEN trong wp-config.php (fail-closed nếu chưa cấu hình; không lưu bí mật trong Git).
 *
 * @package ESG_Rubric_Suite
 */

defined( 'ABSPATH' ) || exit;

final class ESG_MCP_Server {

	private const REST_NS          = 'esg-ai/v1';
	private const PROTOCOL_VERSION = '2024-11-05';
	private const SERVER_NAME      = 'esg-community-mcp';
	private const SERVER_VERSION   = '1.0.0';
	private const RATE_LIMIT_MAX   = 60;
	private const RATE_WINDOW      = 5 * MINUTE_IN_SECONDS;

	/** Đăng ký route GET (Server Card) và POST (JSON-RPC 2.0) vào REST API của WordPress. */
	public static function init(): void {
		add_action( 'rest_api_init', [ self::class, 'register_rest_routes' ] );
	}

	/** Khai báo endpoint /wp-json/esg-ai/v1/mcp hỗ trợ GET manifest và POST JSON-RPC. */
	public static function register_rest_routes(): void {
		register_rest_route( self::REST_NS, '/mcp', [
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ self::class, 'handle_server_card' ],
				'permission_callback' => [ self::class, 'verify_bearer_auth' ],
			],
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ self::class, 'handle_json_rpc' ],
				'permission_callback' => [ self::class, 'verify_bearer_auth' ],
			],
		] );
	}

	/**
	 * Bắt buộc Bearer token ESG_MCP_TOKEN (fail-closed nếu chưa cấu hình) và giới hạn 60 yêu cầu / 5 phút / IP.
	 *
	 * @return true|WP_Error
	 */
	public static function verify_bearer_auth( WP_REST_Request $request ) {
		if ( ! defined( 'ESG_MCP_TOKEN' ) || ! is_string( ESG_MCP_TOKEN ) || '' === trim( ESG_MCP_TOKEN ) ) {
			return new WP_Error( 'esg_mcp_not_configured', 'MCP endpoint chưa được cấu hình ESG_MCP_TOKEN.', [ 'status' => 503 ] );
		}
		$auth = (string) $request->get_header( 'Authorization' );
		if ( ! preg_match( '/^\s*Bearer\s+(.+)\s*$/i', $auth, $m ) || ! hash_equals( trim( ESG_MCP_TOKEN ), trim( $m[1] ) ) ) {
			return new WP_Error( 'esg_mcp_unauthorized', 'Thiếu hoặc sai Bearer token ESG_MCP_TOKEN.', [ 'status' => 401 ] );
		}
		if ( ! self::consume_rate_limit() ) {
			return new WP_Error(
				'esg_mcp_rate_limited',
				'Bạn đã gửi quá ' . self::RATE_LIMIT_MAX . ' yêu cầu MCP trong 5 phút. Vui lòng thử lại sau.',
				[ 'status' => 429 ]
			);
		}
		return true;
	}

	/** Giới hạn tần suất yêu cầu MCP theo IP bằng Transient (cùng cơ chế với AI Chatbot). */
	private static function consume_rate_limit(): bool {
		$ip  = filter_var( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '', FILTER_VALIDATE_IP ) ?: 'unknown';
		$key = 'esg_mcp_rl_' . md5( $ip );
		$now = time();
		$st  = get_transient( $key );
		if ( ! is_array( $st ) || (int) ( $st['expires'] ?? 0 ) <= $now ) {
			$st = [ 'count' => 0, 'expires' => $now + self::RATE_WINDOW ];
		}
		if ( (int) ( $st['count'] ?? 0 ) >= self::RATE_LIMIT_MAX ) {
			return false;
		}
		$st['count'] = (int) $st['count'] + 1;
		set_transient( $key, $st, max( 1, (int) $st['expires'] - $now ) );
		return true;
	}

	/** Trả về Server Card / Manifest JSON khi gọi GET /wp-json/esg-ai/v1/mcp. */
	public static function handle_server_card(): WP_REST_Response {
		$has_token = defined( 'ESG_MCP_TOKEN' ) && is_string( ESG_MCP_TOKEN ) && '' !== trim( ESG_MCP_TOKEN );
		return rest_ensure_response( [
			'name'            => self::SERVER_NAME,
			'version'         => self::SERVER_VERSION,
			'protocolVersion' => self::PROTOCOL_VERSION,
			'transport'       => 'streamable-http-jsonrpc',
			'endpoint'        => esc_url_raw( rest_url( self::REST_NS . '/mcp' ) ),
			'authRequired'    => $has_token,
			'capabilities'    => [ 'tools' => new stdClass() ],
			'tools'           => self::get_tools_schema(),
		] );
	}

	/** Xử lý các thông điệp MCP JSON-RPC 2.0 (initialize, notifications/initialized, ping, tools/list, tools/call). */
	public static function handle_json_rpc( WP_REST_Request $request ): WP_REST_Response {
		$body   = $request->get_json_params();
		$body   = is_array( $body ) ? $body : [];
		$id     = $body['id'] ?? null;
		$method = isset( $body['method'] ) ? (string) $body['method'] : '';
		$params = isset( $body['params'] ) && is_array( $body['params'] ) ? $body['params'] : [];

		if ( '2.0' !== (string) ( $body['jsonrpc'] ?? '' ) || '' === $method ) {
			return self::rpc_error( $id, -32600, 'Invalid JSON-RPC 2.0 request.', 400 );
		}
		if ( 'notifications/initialized' === $method ) {
			return null === $id ? new WP_REST_Response( null, 204 ) : self::rpc_result( $id, new stdClass() );
		}
		if ( 'ping' === $method ) {
			return self::rpc_result( $id, new stdClass() );
		}
		if ( 'initialize' === $method ) {
			return self::rpc_result( $id, [
				'protocolVersion' => self::PROTOCOL_VERSION,
				'capabilities'    => [ 'tools' => new stdClass() ],
				'serverInfo'      => [ 'name' => self::SERVER_NAME, 'version' => self::SERVER_VERSION ],
			] );
		}
		if ( 'tools/list' === $method ) {
			return self::rpc_result( $id, [ 'tools' => self::get_tools_schema() ] );
		}
		if ( 'tools/call' === $method ) {
			$name = sanitize_key( (string) ( $params['name'] ?? '' ) );
			$args = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : [];
			$res  = self::call_tool( $name, $args );
			if ( is_wp_error( $res ) ) {
				return self::rpc_error( $id, -32602, $res->get_error_message(), 400 );
			}
			return self::rpc_result( $id, [
				'content' => [ [ 'type' => 'text', 'text' => wp_json_encode( $res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ] ],
				'isError' => false,
			] );
		}
		return self::rpc_error( $id, -32601, 'Method not found: ' . $method, 404 );
	}

	/** Định nghĩa JSON Schema cho 5 công cụ MCP chỉ đọc của ESG Community. */
	public static function get_tools_schema(): array {
		return [
			[
				'name'        => 'search_esg_packages',
				'description' => 'Tìm kiếm các gói giải pháp & tài liệu WooCommerce đang bán (giá VND, link mua Online hoặc liên hệ).',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'query' => [ 'type' => 'string', 'description' => 'Từ khóa tìm kiếm tên gói' ],
						'group' => [ 'type' => 'string', 'description' => 'Nhóm: enterprise | individual | cop | addon' ],
					],
				],
			],
			[
				'name'        => 'search_esg_articles',
				'description' => 'Tìm bài viết kiến thức ESG đang xuất bản theo từ khóa hoặc chuyên mục.',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'query'    => [ 'type' => 'string', 'description' => 'Từ khóa tiêu đề/nội dung' ],
						'category' => [ 'type' => 'string', 'description' => 'Slug hoặc tên chuyên mục' ],
					],
				],
			],
			[
				'name'        => 'list_active_coupons',
				'description' => 'Liệt kê các mã giảm giá WooCommerce đang phát hành (vd: ESG10, ESG50K).',
				'inputSchema' => [ 'type' => 'object', 'properties' => new stdClass() ],
			],
			[
				'name'        => 'get_online_order_guide',
				'description' => 'Lấy danh sách cổng thanh toán Online đang bật, link Giỏ hàng/Thanh toán và kênh Zalo/Facebook/Email.',
				'inputSchema' => [ 'type' => 'object', 'properties' => new stdClass() ],
			],
			[
				'name'        => 'lookup_online_order_status',
				'description' => 'Tra cứu trạng thái đơn Online (bắt buộc nhập đúng cả order_id và billing_email để bảo vệ PII).',
				'inputSchema' => [
					'type'       => 'object',
					'required'   => [ 'order_id', 'billing_email' ],
					'properties' => [
						'order_id'      => [ 'type' => 'integer', 'description' => 'Mã đơn hàng WooCommerce' ],
						'billing_email' => [ 'type' => 'string', 'description' => 'Email thanh toán khớp với đơn hàng' ],
					],
				],
			],
		];
	}

	/** Thực thi một công cụ MCP theo tên (dùng chung cho cả HTTP JSON-RPC và Chatbot nội bộ). */
	public static function call_tool( string $name, array $args = [] ) {
		return match ( $name ) {
			'search_esg_packages'        => self::tool_search_packages( $args ),
			'search_esg_articles'        => self::tool_search_articles( $args ),
			'list_active_coupons'        => self::tool_list_coupons(),
			'get_online_order_guide'     => self::tool_online_order_guide(),
			'lookup_online_order_status' => self::tool_lookup_order( $args ),
			default                      => new WP_Error( 'esg_mcp_unknown_tool', 'Công cụ MCP không tồn tại: ' . $name ),
		};
	}

	/** Tự động chọn & chạy các công cụ MCP phù hợp với câu hỏi tiếng Việt để cung cấp ngữ cảnh sống cho Chatbot. */
	public static function dispatch_for_prompt( string $prompt ): array {
		$q     = mb_strtolower( $prompt, 'UTF-8' );
		$tools = [];
		$data  = [];
		$links = [];

		// Chỉ tra cứu đơn hàng khi có cả số mã đơn và email hợp lệ trong câu hỏi.
		if ( preg_match( '/(?:#|đơn\s*(?:hàng)?\s*#?)(\d{1,8})/iu', $prompt, $om ) && preg_match( '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $prompt, $em ) ) {
			$tools[]                          = 'lookup_online_order_status';
			$data['lookup_online_order_status'] = self::tool_lookup_order( [ 'order_id' => (int) $om[1], 'billing_email' => $em[0] ] );
		}
		if ( preg_match( '/(gói|giá|doanh nghiệp|cá nhân|sinh viên|cop|toolkit|sản phẩm|khóa học|mua|đặt)/u', $q ) ) {
			$tools[]                    = 'search_esg_packages';
			$data['search_esg_packages'] = self::tool_search_packages( [ 'query' => $prompt ] );
		}
		if ( preg_match( '/(mã|giảm|coupon|voucher|ưu đãi|esg10|esg50k|khuyến mãi)/u', $q ) ) {
			$tools[]                     = 'list_active_coupons';
			$data['list_active_coupons'] = self::tool_list_coupons();
		}
		if ( preg_match( '/(thanh toán|online|vietqr|ví|momo|vnpay|bacs|chuyển khoản|đơn hàng|tải|pdf|hóa đơn|vat|liên hệ|zalo|facebook|tư vấn)/u', $q ) ) {
			$tools[]                        = 'get_online_order_guide';
			$data['get_online_order_guide'] = self::tool_online_order_guide();
		}
		if ( preg_match( '/(bài viết|blog|tin|kiến thức|esg|bền vững|phát thải|môi trường|báo cáo|carbon|nhân sự|nghề nghiệp|hướng dẫn|tài chính xanh)/u', $q ) ) {
			$tools[]                    = 'search_esg_articles';
			$data['search_esg_articles'] = self::tool_search_articles( [ 'query' => $prompt ] );
		}
		if ( empty( $tools ) ) {
			$tools                       = [ 'search_esg_packages', 'get_online_order_guide' ];
			$data['search_esg_packages'] = self::tool_search_packages( [] );
			$data['get_online_order_guide'] = self::tool_online_order_guide();
		}

		$lines = [ '[DỮ LIỆU TRỰC TIẾP TỪ ESG MCP SERVER]' ];
		foreach ( $data as $tool_name => $payload ) {
			$lines[] = $tool_name . ': ' . wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		if ( ! empty( $data['search_esg_packages']['items'] ) ) {
			foreach ( array_slice( $data['search_esg_packages']['items'], 0, 2 ) as $pkg ) {
				$links[] = [ 'label' => $pkg['name'], 'url' => $pkg['permalink'] ];
			}
		}
		if ( ! empty( $data['search_esg_articles']['items'] ) ) {
			foreach ( array_slice( $data['search_esg_articles']['items'], 0, 2 ) as $art ) {
				$links[] = [ 'label' => $art['title'], 'url' => $art['permalink'] ];
			}
		}
		if ( ! empty( $data['get_online_order_guide']['checkout_url'] ) ) {
			$links[] = [ 'label' => 'Thanh toán Online', 'url' => $data['get_online_order_guide']['checkout_url'] ];
		}

		return [
			'tools'        => array_values( array_unique( $tools ) ),
			'data'         => $data,
			'context_text' => implode( "\n", $lines ),
			'links'        => array_slice( $links, 0, 3 ),
		];
	}

	/** Tool 1: Truy vấn sản phẩm WooCommerce sống (giá VND, loại mua Online hay Liên hệ). */
	private static function tool_search_packages( array $args ): array {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return [ 'count' => 0, 'items' => [] ];
		}
		$query   = sanitize_text_field( (string) ( $args['query'] ?? '' ) );
		$group   = sanitize_key( (string) ( $args['group'] ?? '' ) );
		$all     = wc_get_products( [ 'status' => 'publish', 'limit' => 24, 'orderby' => 'menu_order', 'order' => 'ASC' ] );
		$items   = [];
		$matched = [];
		$ck_url  = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/thanh-toan/' );

		foreach ( $all as $prod ) {
			$pid        = $prod->get_id();
			$pkg_group  = (string) get_post_meta( $pid, '_esg_pkg_group', true );
			$is_contact = '1' === (string) get_post_meta( $pid, '_esg_pkg_is_contact', true );
			$price      = (int) round( (float) $prod->get_price() );
			$unit       = (string) ( get_post_meta( $pid, '_esg_pkg_unit', true ) ?: 'VND' );
			if ( '' !== $group && $group !== $pkg_group ) {
				continue;
			}
			$row = [
				'id'                      => $pid,
				'name'                    => self::plain_text( (string) $prod->get_name() ),
				'group'                   => $pkg_group ?: 'general',
				'price_vnd'               => $price,
				'price_formatted'         => $is_contact ? 'Liên hệ tư vấn' : number_format( $price, 0, ',', '.' ) . ' ' . $unit,
				'is_contact_only'         => $is_contact,
				'instant_online_download' => ! $is_contact && $prod->is_downloadable(),
				'permalink'               => get_permalink( $pid ),
				'add_to_checkout_url'     => $is_contact ? home_url( '/lien-he/' ) : add_query_arg( [ 'add-to-cart' => $pid, 'esg_go_checkout' => '1' ], $ck_url ),
			];
			$items[] = $row;
			if ( '' !== $query && ( false !== mb_stripos( $row['name'] . ' ' . $pkg_group, $query ) || self::match_any_token( $row['name'] . ' ' . $pkg_group, $query ) ) ) {
				$matched[] = $row;
			}
		}
		$out = ! empty( $matched ) ? $matched : $items;
		return [ 'count' => count( $out ), 'items' => array_slice( $out, 0, 8 ) ];
	}

	/** So khớp từ khóa thông minh cho câu hỏi tiếng Việt tự nhiên (hỗ trợ cả nhóm gói). */
	private static function match_any_token( string $haystack, string $query ): bool {
		$q   = mb_strtolower( $query, 'UTF-8' );
		$map = [ 'doanh nghiệp' => 'enterprise', 'cá nhân' => 'individual', 'sinh viên' => 'individual', 'cop' => 'cop', 'toolkit' => 'toolkit' ];
		foreach ( $map as $vn => $en ) {
			if ( false !== mb_stripos( $q, $vn ) && false !== mb_stripos( $haystack, $en ) ) {
				return true;
			}
		}
		$tokens = preg_split( '/[\s,?.!;:]+/u', $q ) ?: [];
		foreach ( $tokens as $tok ) {
			if ( mb_strlen( $tok, 'UTF-8' ) >= 3 && ! in_array( $tok, [ 'các', 'gói', 'giá', 'của', 'cho', 'tôi', 'hỏi', 'nào', 'với', 'bài', 'viết', 'xem', 'esg' ], true ) ) {
				if ( false !== mb_stripos( $haystack, $tok ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Tool 2: Tìm bài viết kiến thức ESG đang xuất bản (kèm chuyên mục, tóm tắt, link). */
	private static function tool_search_articles( array $args ): array {
		$query = sanitize_text_field( (string) ( $args['query'] ?? '' ) );
		$cat   = sanitize_text_field( (string) ( $args['category'] ?? '' ) );
		$qargs = [ 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 25 ];
		if ( '' !== $cat ) {
			$qargs['category_name'] = sanitize_title( $cat );
		}
		$all   = get_posts( $qargs );
		$hits  = [];
		foreach ( $all as $p ) {
			$cats = wp_get_post_categories( $p->ID, [ 'fields' => 'names' ] );
			$hay  = $p->post_title . ' ' . implode( ' ', is_array( $cats ) ? $cats : [] ) . ' ' . wp_strip_all_tags( $p->post_content );
			if ( '' === $query || false !== mb_stripos( $hay, $query ) || self::match_any_token( $hay, $query ) ) {
				$hits[] = $p;
			}
		}
		$posts = array_slice( ! empty( $hits ) ? $hits : $all, 0, 5 );
		$items = [];
		foreach ( $posts as $p ) {
			$cats    = wp_get_post_categories( $p->ID, [ 'fields' => 'names' ] );
			$raw_ex  = has_excerpt( $p ) ? get_the_excerpt( $p ) : wp_strip_all_tags( strip_shortcodes( $p->post_content ) );
			$items[] = [
				'id'         => $p->ID,
				'title'      => self::plain_text( (string) get_the_title( $p ) ),
				'categories' => is_array( $cats ) ? $cats : [],
				'excerpt'    => self::plain_text( wp_trim_words( $raw_ex, 24, '...' ) ),
				'permalink'  => get_permalink( $p ),
			];
		}
		return [ 'count' => count( $items ), 'items' => $items ];
	}

	/** Tool 3: Liệt kê các mã giảm giá (shop_coupon) đang hoạt động trong WooCommerce. */
	private static function tool_list_coupons(): array {
		$enabled = 'yes' === get_option( 'woocommerce_enable_coupons' );
		$posts   = get_posts( [ 'post_type' => 'shop_coupon', 'post_status' => 'publish', 'posts_per_page' => 15 ] );
		$items   = [];
		foreach ( $posts as $p ) {
			$cp      = class_exists( 'WC_Coupon' ) ? new WC_Coupon( $p->ID ) : null;
			$items[] = [
				'code'          => $cp ? strtoupper( $cp->get_code() ) : strtoupper( $p->post_title ),
				'discount_type' => $cp ? $cp->get_discount_type() : (string) get_post_meta( $p->ID, 'discount_type', true ),
				'amount'        => $cp ? (float) $cp->get_amount() : (float) get_post_meta( $p->ID, 'coupon_amount', true ),
				'description'   => self::plain_text( (string) ( $cp ? $cp->get_description() : $p->post_excerpt ) ),
			];
		}
		return [ 'coupons_enabled' => $enabled, 'count' => count( $items ), 'items' => $items ];
	}

	/** Tool 4: Trả về cổng thanh toán Online đang bật, URL đặt hàng và kênh hỗ trợ ESG_Channels. */
	private static function tool_online_order_guide(): array {
		$gateways = [];
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gw ) {
				if ( 'cod' === $id || ! isset( $gw->enabled ) || 'yes' !== $gw->enabled ) {
					continue; // Chỉ liệt kê các phương thức thanh toán Online (loại bỏ COD).
				}
				if ( 'esg_online_pay' === $id && class_exists( 'ESG_VietQR' ) && method_exists( 'ESG_VietQR', 'is_gateway_blocked_in_env' ) && ESG_VietQR::is_gateway_blocked_in_env() ) {
					continue;
				}
				if ( 'esg_ewallet_sandbox' === $id && class_exists( 'ESG_VietQR' ) && method_exists( 'ESG_VietQR', 'is_public_environment' ) && ESG_VietQR::is_public_environment() ) {
					continue;
				}
				$gateways[] = [ 'id' => $id, 'title' => self::plain_text( (string) $gw->get_title() ) ];
			}
		}
		$channels = class_exists( 'ESG_Channels' ) ? ESG_Channels::get_all() : [];
		return [
			'order_mode'      => 'Đơn Online (giao tài liệu số & kích hoạt trực tuyến)',
			'online_gateways' => $gateways,
			'cart_url'        => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/gio-hang/' ),
			'checkout_url'    => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/thanh-toan/' ),
			'account_url'     => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/tai-khoan/' ),
			'channels'        => [
				'email'    => (string) ( $channels['email'] ?? 'hello@esgcommunity.vn' ),
				'zalo'     => (string) ( $channels['zalo'] ?? '' ),
				'facebook' => (string) ( $channels['facebook'] ?? '' ),
			],
		];
	}

	/** Tool 5: Tra cứu đơn Online khi khớp đồng thời order_id và billing_email (bảo vệ PII tuyệt đối). */
	private static function tool_lookup_order( array $args ): array {
		$order_id = absint( $args['order_id'] ?? 0 );
		$email    = strtolower( trim( sanitize_email( (string) ( $args['billing_email'] ?? '' ) ) ) );
		if ( $order_id <= 0 || ! is_email( $email ) || ! function_exists( 'wc_get_order' ) ) {
			return [ 'found' => false, 'message' => 'Cần cung cấp đúng mã đơn hàng và email thanh toán để tra cứu.' ];
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return [ 'found' => false, 'message' => 'Không tìm thấy đơn hàng khớp với mã đơn và email đã nhập.' ];
		}
		$order_email = strtolower( trim( (string) $order->get_billing_email() ) );
		if ( '' === $order_email || ! hash_equals( $order_email, $email ) ) {
			return [ 'found' => false, 'message' => 'Không tìm thấy đơn hàng khớp với mã đơn và email đã nhập.' ];
		}
		$dls = $order->get_downloadable_items();
		return [
			'found'                => true,
			'order_id'             => $order->get_id(),
			'status'               => $order->get_status(),
			'status_label'         => function_exists( 'wc_get_order_status_name' ) ? self::plain_text( wc_get_order_status_name( $order->get_status() ) ) : $order->get_status(),
			'payment_method_title' => self::plain_text( (string) $order->get_payment_method_title() ),
			'total_formatted'      => self::plain_text( (string) $order->get_formatted_order_total() ),
			'downloadable_count'   => is_array( $dls ) ? count( $dls ) : 0,
		];
	}

	/** Chuẩn hóa văn bản thuần UTF-8 (giải mã HTML entities và đổi NBSP thành khoảng trắng chuẩn). */
	private static function plain_text( string $text ): string {
		$decoded = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/\x{00A0}|\s+/u', ' ', $decoded ) );
	}

	private static function rpc_result( $id, $result ): WP_REST_Response {
		return new WP_REST_Response( [ 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ], 200 );
	}

	private static function rpc_error( $id, int $code, string $message, int $http_status = 400 ): WP_REST_Response {
		return new WP_REST_Response( [ 'jsonrpc' => '2.0', 'id' => $id, 'error' => [ 'code' => $code, 'message' => $message ] ], $http_status );
	}
}
