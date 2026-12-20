<?php
/**
 * 50/50 Split Authentication Portal (Login, Register, Forgot Password)
 * with Configurable Server-Side Google & Facebook OAuth 2.0 + WCAG 2.2 AA Form UX.
 */

defined( 'ABSPATH' ) || exit;

final class ESG_Auth_Portal {
	private const OPT_SOCIAL   = 'esg_social_auth_settings';
	private const LOGIN_ACT    = 'esg_auth_login';
	private const REG_ACT      = 'esg_auth_register';
	private const FORGOT_ACT   = 'esg_auth_forgot';
	private const OAUTH_START  = 'esg_oauth_start';
	private const OAUTH_CB     = 'esg_oauth_callback';

	public static function init(): void {
		add_shortcode( 'esg_auth_portal', [ self::class, 'render_auth_shortcode' ] );

		add_action( 'template_redirect', [ self::class, 'redirect_logged_in_auth_pages' ] );
		add_action( 'admin_menu', [ self::class, 'register_social_settings_page' ] );
		add_action( 'admin_init', [ self::class, 'register_social_settings' ] );

		add_action( 'admin_post_nopriv_' . self::LOGIN_ACT, [ self::class, 'handle_login' ] );
		add_action( 'admin_post_' . self::LOGIN_ACT, [ self::class, 'handle_login' ] );

		add_action( 'admin_post_nopriv_' . self::REG_ACT, [ self::class, 'handle_register' ] );
		add_action( 'admin_post_' . self::REG_ACT, [ self::class, 'handle_register' ] );

		add_action( 'admin_post_nopriv_' . self::FORGOT_ACT, [ self::class, 'handle_forgot' ] );
		add_action( 'admin_post_' . self::FORGOT_ACT, [ self::class, 'handle_forgot' ] );

		add_action( 'admin_post_nopriv_' . self::OAUTH_START, [ self::class, 'handle_oauth_start' ] );
		add_action( 'admin_post_' . self::OAUTH_START, [ self::class, 'handle_oauth_start' ] );

		add_action( 'admin_post_nopriv_' . self::OAUTH_CB, [ self::class, 'handle_oauth_callback' ] );
		add_action( 'admin_post_' . self::OAUTH_CB, [ self::class, 'handle_oauth_callback' ] );
	}

	/**
	 * Resolve public Login and Register page URLs reliably.
	 */
	public static function get_auth_url( string $mode = 'login', string $redirect = '' ): string {
		$slug = ( 'register' === $mode ) ? 'dang-ky' : 'dang-nhap';
		$page = get_page_by_path( $slug );
		$base = $page ? get_permalink( $page->ID ) : wc_get_page_permalink( 'myaccount' );
		if ( ! $page && 'login' !== $mode ) {
			$base = add_query_arg( 'mode', $mode, $base );
		} elseif ( 'forgot' === $mode ) {
			$base = add_query_arg( 'mode', 'forgot', $base );
		}
		if ( '' !== $redirect ) {
			$base = add_query_arg( 'redirect', rawurlencode( $redirect ), $base );
		}
		return (string) $base;
	}

	/**
	 * Redirect already signed-in users away from standalone /dang-nhap/ or /dang-ky/.
	 */
	public static function redirect_logged_in_auth_pages(): void {
		if ( ! is_user_logged_in() || is_admin() ) {
			return;
		}
		if ( is_page( [ 'dang-nhap', 'dang-ky' ] ) ) {
			$raw_redir = isset( $_GET['redirect'] ) ? wp_unslash( $_GET['redirect'] ) : '';
			$target    = self::safe_redirect_target( (string) $raw_redir );
			wp_safe_redirect( $target );
			exit;
		}
	}

	/**
	 * Strict Open-Redirect defense (only allows same-host URLs, defaults to My Account).
	 */
	private static function safe_redirect_target( string $raw ): string {
		$fallback = wc_get_page_permalink( 'myaccount' ) ?: home_url( '/' );
		if ( '' === trim( $raw ) ) {
			return $fallback;
		}
		$decoded = rawurldecode( trim( $raw ) );
		return wp_validate_redirect( $decoded, $fallback );
	}

	private static function client_ip_hash(): string {
		$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ) );
		return substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 24 );
	}

	private static function store_flash_and_redirect( string $url, array $errors, array $old = [], string $notice = '', string $notice_type = 'info' ): void {
		$tok = wp_generate_password( 20, false, false );
		set_transient(
			'esg_auth_flash_' . $tok,
			[
				'errors'      => $errors,
				'old'         => $old,
				'notice'      => $notice,
				'notice_type' => $notice_type,
			],
			120
		);
		wp_safe_redirect( add_query_arg( 'esg_tok', $tok, $url ) );
		exit;
	}

	/**
	 * Handle Secure Customer Login.
	 */
	public static function handle_login(): void {
		$redir_param = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : '';
		$safe_target = self::safe_redirect_target( (string) $redir_param );
		$back_url    = self::get_auth_url( 'login', $redir_param ? (string) $redir_param : '' );

		if ( empty( $_POST['esg_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_auth_nonce'] ) ), 'esg_auth_action' ) ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Phiên làm việc hết hạn. Vui lòng tải lại trang và thử lại.' ] );
		}

		$rate_key = 'esg_login_rate_' . self::client_ip_hash();
		$attempts = (int) get_transient( $rate_key );
		if ( $attempts >= 5 ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Bạn đã thử đăng nhập sai quá 5 lần. Vui lòng đợi 15 phút trước khi thử lại.' ] );
		}

		$login_input = isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '';
		$password    = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$remember    = ! empty( $_POST['remember'] );

		$errors = [];
		if ( ! ESG_Community_Core::verify_math_captcha( 'portal_login' ) ) {
			$errors['esg-math-portal_login'] = 'Kết quả phép tính xác minh chưa đúng hoặc đã hết hạn.';
		}
		if ( '' === trim( $login_input ) ) {
			$errors['esg-login-email'] = 'Vui lòng nhập Email hoặc Tên đăng nhập.';
		}
		if ( '' === $password ) {
			$errors['esg-login-pass'] = 'Vui lòng nhập mật khẩu.';
		}
		if ( ! empty( $errors ) ) {
			self::store_flash_and_redirect( $back_url, $errors, [ 'email' => $login_input ] );
		}

		$username = $login_input;
		if ( is_email( $login_input ) ) {
			$user_by_email = get_user_by( 'email', sanitize_email( $login_input ) );
			if ( $user_by_email ) {
				$username = $user_by_email->user_login;
			}
		}

		$creds = [
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => $remember,
		];
		ESG_Community_Core::set_portal_captcha_verified( true );
		try {
			$user = wp_signon( $creds, is_ssl() );
		} finally {
			ESG_Community_Core::set_portal_captcha_verified( false );
		}

		if ( is_wp_error( $user ) ) {
			set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
			if ( 'esg_login_rate_limited' === $user->get_error_code() ) {
				self::store_flash_and_redirect(
					$back_url,
					[ 'global' => wp_strip_all_tags( $user->get_error_message() ) ],
					[ 'email' => $login_input ]
				);
			}
			self::store_flash_and_redirect(
				$back_url,
				[ 'esg-login-email' => 'Email/Tên đăng nhập hoặc mật khẩu không chính xác. Vui lòng kiểm tra lại.' ],
				[ 'email' => $login_input ]
			);
		}

		delete_transient( $rate_key );
		wp_set_current_user( $user->ID );
		wp_safe_redirect( $safe_target );
		exit;
	}

	/**
	 * Handle Secure Customer Registration (Forces lowest privilege role: customer).
	 */
	public static function handle_register(): void {
		$redir_param = isset( $_POST['redirect_to'] ) ? wp_unslash( $_POST['redirect_to'] ) : '';
		$safe_target = self::safe_redirect_target( (string) $redir_param );
		$back_url    = self::get_auth_url( 'register', $redir_param ? (string) $redir_param : '' );

		if ( empty( $_POST['esg_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_auth_nonce'] ) ), 'esg_auth_action' ) ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Phiên làm việc không hợp lệ. Vui lòng thử lại.' ] );
		}

		// Honeypot anti-bot trap
		if ( ! empty( $_POST['esg_company_site'] ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}

		$rate_key = 'esg_reg_rate_' . self::client_ip_hash();
		$count    = (int) get_transient( $rate_key );
		if ( $count >= 6 ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Hệ thống phát hiện nhiều lượt tạo tài khoản từ địa chỉ này. Vui lòng thử lại sau 1 giờ.' ] );
		}

		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$password   = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$confirm    = isset( $_POST['password_confirm'] ) ? (string) wp_unslash( $_POST['password_confirm'] ) : '';
		$agreed     = ! empty( $_POST['terms_agreed'] );

		$old = compact( 'first_name', 'last_name', 'email', 'phone' );
		$errors = [];

		if ( '' === $last_name ) {
			$errors['esg-reg-last'] = 'Vui lòng nhập Họ của bạn.';
		}
		if ( '' === $first_name ) {
			$errors['esg-reg-first'] = 'Vui lòng nhập Tên của bạn.';
		}
		if ( ! is_email( $email ) ) {
			$errors['esg-reg-email'] = 'Địa chỉ Email không hợp lệ.';
		} elseif ( email_exists( $email ) ) {
			$errors['esg-reg-email'] = 'Email này đã được đăng ký. Vui lòng chuyển sang Đăng nhập hoặc Quên mật khẩu.';
		}
		$clean_phone = preg_replace( '/\s+/', '', $phone );
		if ( '' === $clean_phone || ! preg_match( '/^(0|\+84)[0-9]{8,10}$/', $clean_phone ) ) {
			$errors['esg-reg-phone'] = 'Số điện thoại Việt Nam chưa đúng định dạng (VD: 0912345678).';
		}
		$pw_check = ESG_Community_Core::validate_strong_password( $password );
		if ( is_wp_error( $pw_check ) ) {
			$errors['esg-reg-pass'] = $pw_check->get_error_message();
		}
		if ( $password !== $confirm ) {
			$errors['esg-reg-confirm'] = 'Mật khẩu nhập lại chưa khớp.';
		}
		if ( ! ESG_Community_Core::verify_math_captcha( 'portal_register' ) ) {
			$errors['esg-math-portal_register'] = 'Kết quả phép tính xác minh chưa đúng hoặc đã hết hạn.';
		}
		if ( ! $agreed ) {
			$errors['esg-reg-terms'] = 'Bạn cần đồng ý với Quyền và nghĩa vụ của các bên & Chính sách bảo mật trước khi tạo tài khoản.';
		}

		if ( ! empty( $errors ) ) {
			self::store_flash_and_redirect( $back_url, $errors, $old );
		}

		// Ensure registration is enabled programmatically for WooCommerce customer role only
		$base_login = sanitize_user( strstr( $email, '@', true ) ?: 'esguser', true );
		$user_login = $base_login;
		$suffix     = 1;
		while ( username_exists( $user_login ) ) {
			$user_login = $base_login . $suffix;
			$suffix++;
		}

		$user_id = wp_insert_user( [
			'user_login'   => $user_login,
			'user_pass'    => $password,
			'user_email'   => $email,
			'first_name'   => $first_name,
			'last_name'    => $last_name,
			'display_name' => trim( $last_name . ' ' . $first_name ),
			'role'         => 'customer',
		] );

		if ( is_wp_error( $user_id ) ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Không thể tạo tài khoản lúc này: ' . $user_id->get_error_message() ], $old );
		}

		set_transient( $rate_key, $count + 1, HOUR_IN_SECONDS );
		update_user_meta( $user_id, 'billing_first_name', $first_name );
		update_user_meta( $user_id, 'billing_last_name', $last_name );
		update_user_meta( $user_id, 'billing_email', $email );
		update_user_meta( $user_id, 'billing_phone', $clean_phone );
		update_user_meta( $user_id, 'esg_preferred_online_channel', 'vietqr' );

		// Sign in freshly created customer safely
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		do_action( 'wp_login', $user_login, get_user_by( 'id', $user_id ) );

		wp_safe_redirect( add_query_arg( 'welcome', '1', $safe_target ) );
		exit;
	}

	/**
	 * Handle Forgot Password (IP rate-limited + uniform response prevents email enumeration).
	 */
	public static function handle_forgot(): void {
		$back_url = self::get_auth_url( 'forgot' );
		if ( empty( $_POST['esg_auth_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['esg_auth_nonce'] ) ), 'esg_auth_action' ) ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Phiên làm việc không hợp lệ.' ] );
		}

		$rate_key = 'esg_forgot_rate_' . self::client_ip_hash();
		$attempts = (int) get_transient( $rate_key );
		if ( $attempts >= 5 ) {
			self::store_flash_and_redirect(
				$back_url,
				[ 'global' => 'Bạn đã gửi quá nhiều yêu cầu khôi phục mật khẩu. Vui lòng đợi 15 phút trước khi thử lại.' ]
			);
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! ESG_Community_Core::verify_math_captcha( 'portal_forgot' ) ) {
			self::store_flash_and_redirect( $back_url, [ 'esg-math-portal_forgot' => 'Kết quả phép tính xác minh chưa đúng hoặc đã hết hạn.' ], [ 'email' => $email ] );
		}
		if ( ! is_email( $email ) ) {
			self::store_flash_and_redirect( $back_url, [ 'esg-forgot-email' => 'Vui lòng nhập Email hợp lệ.' ], [ 'email' => $email ] );
		}

		set_transient( $rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
		if ( email_exists( $email ) ) {
			@retrieve_password( $email );
		}
		self::store_flash_and_redirect(
			$back_url,
			[],
			[],
			'Nếu địa chỉ email tồn tại trong hệ thống, hướng dẫn đặt lại mật khẩu đã được gửi tới hộp thư của bạn.',
			'success'
		);
	}

	/**
	 * Start OAuth 2.0 Flow for Google or Facebook with cryptographic CSRF state.
	 */
	public static function handle_oauth_start(): void {
		$provider = isset( $_GET['provider'] ) ? sanitize_key( wp_unslash( $_GET['provider'] ) ) : '';
		$mode     = isset( $_GET['mode'] ) && 'register' === $_GET['mode'] ? 'register' : 'login';
		$redir    = isset( $_GET['redirect'] ) ? wp_unslash( $_GET['redirect'] ) : '';
		$back_url = self::get_auth_url( $mode, (string) $redir );

		$oauth_nonce = isset( $_GET['esg_oauth_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['esg_oauth_nonce'] ) ) : '';
		if ( '' === $oauth_nonce || ! wp_verify_nonce( $oauth_nonce, 'esg_oauth_start' ) ) {
			self::store_flash_and_redirect(
				$back_url,
				[ 'global' => 'Liên kết xác thực mạng xã hội đã hết hạn hoặc không hợp lệ. Vui lòng tải lại trang và thử lại.' ]
			);
		}

		if ( ! in_array( $provider, [ 'google', 'facebook' ], true ) ) {
			wp_safe_redirect( $back_url );
			exit;
		}

		$opts = (array) get_option( self::OPT_SOCIAL, [] );
		$cb   = admin_url( 'admin-post.php?action=' . self::OAUTH_CB . '&provider=' . $provider );

		if ( 'google' === $provider ) {
			$client_id = trim( (string) ( $opts['google_client_id'] ?? '' ) );
			$secret    = trim( (string) ( $opts['google_client_secret'] ?? '' ) );
			if ( '' === $client_id || '' === $secret ) {
				self::store_flash_and_redirect(
					$back_url,
					[],
					[],
					'Đăng nhập nhanh bằng Google sẵn sàng kích hoạt: Quản trị viên cần điền Google Client ID & Secret tại WordPress Admin → Cài đặt → Đăng nhập Google & FB.',
					'info'
				);
			}
			$state = bin2hex( random_bytes( 24 ) );
			set_transient( 'esg_oauth_state_' . $state, [
				'provider' => 'google',
				'redirect' => self::safe_redirect_target( (string) $redir ),
				'link_uid' => is_user_logged_in() ? get_current_user_id() : 0,
			], 10 * MINUTE_IN_SECONDS );

			$auth_url = add_query_arg( [
				'client_id'     => $client_id,
				'redirect_uri'  => $cb,
				'response_type' => 'code',
				'scope'         => 'openid email profile',
				'state'         => $state,
				'prompt'        => 'select_account',
			], 'https://accounts.google.com/o/oauth2/v2/auth' );
			wp_redirect( $auth_url ); // phpcs:ignore WordPress.Security.SafeRedirect -- OAuth provider URL
			exit;
		}

		// Facebook OAuth 2.0
		$app_id     = trim( (string) ( $opts['facebook_app_id'] ?? '' ) );
		$app_secret = trim( (string) ( $opts['facebook_app_secret'] ?? '' ) );
		if ( '' === $app_id || '' === $app_secret ) {
			self::store_flash_and_redirect(
				$back_url,
				[],
				[],
				'Đăng nhập nhanh bằng Facebook sẵn sàng kích hoạt: Quản trị viên cần điền Facebook App ID & App Secret tại WordPress Admin → Cài đặt → Đăng nhập Google & FB.',
				'info'
			);
		}
		$state = bin2hex( random_bytes( 24 ) );
		set_transient( 'esg_oauth_state_' . $state, [
			'provider' => 'facebook',
			'redirect' => self::safe_redirect_target( (string) $redir ),
			'link_uid' => is_user_logged_in() ? get_current_user_id() : 0,
		], 10 * MINUTE_IN_SECONDS );

		$fb_url = add_query_arg( [
			'client_id'     => $app_id,
			'redirect_uri'  => $cb,
			'state'         => $state,
			'scope'         => 'email,public_profile',
			'response_type' => 'code',
		], 'https://www.facebook.com/v19.0/dialog/oauth' );
		wp_redirect( $fb_url ); // phpcs:ignore WordPress.Security.SafeRedirect -- OAuth provider URL
		exit;
	}

	/**
	 * Handle Server-Side OAuth 2.0 Callback with Single-Use State Verification & Privilege Protection.
	 */
	public static function handle_oauth_callback(): void {
		$provider = isset( $_GET['provider'] ) ? sanitize_key( wp_unslash( $_GET['provider'] ) ) : '';
		$state    = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code     = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$back_url = self::get_auth_url( 'login' );

		if ( '' === $state || '' === $code || ! in_array( $provider, [ 'google', 'facebook' ], true ) ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Phản hồi xác thực mạng xã hội bị hủy hoặc không hợp lệ.' ] );
		}

		$saved = get_transient( 'esg_oauth_state_' . $state );
		delete_transient( 'esg_oauth_state_' . $state );
		if ( ! is_array( $saved ) || ( $saved['provider'] ?? '' ) !== $provider ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Mã bảo mật OAuth State hết hạn hoặc không khớp (chống CSRF).' ] );
		}

		$opts = (array) get_option( self::OPT_SOCIAL, [] );
		$cb   = admin_url( 'admin-post.php?action=' . self::OAUTH_CB . '&provider=' . $provider );

		$email      = '';
		$first_name = '';
		$last_name  = '';
		$ext_id     = '';

		if ( 'google' === $provider ) {
			$token_resp = wp_remote_post( 'https://oauth2.googleapis.com/token', [
				'timeout' => 12,
				'body'    => [
					'code'          => $code,
					'client_id'     => trim( (string) ( $opts['google_client_id'] ?? '' ) ),
					'client_secret' => trim( (string) ( $opts['google_client_secret'] ?? '' ) ),
					'redirect_uri'  => $cb,
					'grant_type'    => 'authorization_code',
				],
			] );
			if ( is_wp_error( $token_resp ) ) {
				self::store_flash_and_redirect( $back_url, [ 'global' => 'Lỗi kết nối tới Google OAuth.' ] );
			}
			$tok_data = json_decode( wp_remote_retrieve_body( $token_resp ), true );
			$access   = $tok_data['access_token'] ?? '';
			if ( '' === $access ) {
				self::store_flash_and_redirect( $back_url, [ 'global' => 'Không nhận được Access Token từ Google.' ] );
			}
			$info_resp = wp_remote_get( 'https://openidconnect.googleapis.com/v1/userinfo', [
				'timeout' => 12,
				'headers' => [ 'Authorization' => 'Bearer ' . $access ],
			] );
			$info = json_decode( wp_remote_retrieve_body( $info_resp ), true );
			if ( empty( $info['email'] ) || empty( $info['email_verified'] ) ) {
				self::store_flash_and_redirect( $back_url, [ 'global' => 'Tài khoản Google chưa xác minh Email.' ] );
			}
			$email      = sanitize_email( $info['email'] );
			$first_name = sanitize_text_field( $info['given_name'] ?? '' );
			$last_name  = sanitize_text_field( $info['family_name'] ?? '' );
			$ext_id     = sanitize_text_field( $info['sub'] ?? '' );
		} else {
			$tok_url = add_query_arg( [
				'client_id'     => trim( (string) ( $opts['facebook_app_id'] ?? '' ) ),
				'redirect_uri'  => $cb,
				'client_secret' => trim( (string) ( $opts['facebook_app_secret'] ?? '' ) ),
				'code'          => $code,
			], 'https://graph.facebook.com/v19.0/oauth/access_token' );
			$token_resp = wp_remote_get( $tok_url, [ 'timeout' => 12 ] );
			if ( is_wp_error( $token_resp ) ) {
				self::store_flash_and_redirect( $back_url, [ 'global' => 'Lỗi kết nối tới Facebook OAuth.' ] );
			}
			$tok_data = json_decode( wp_remote_retrieve_body( $token_resp ), true );
			$access   = $tok_data['access_token'] ?? '';
			if ( '' === $access ) {
				self::store_flash_and_redirect( $back_url, [ 'global' => 'Không nhận được Access Token từ Facebook.' ] );
			}
			$me_url    = add_query_arg( [ 'fields' => 'id,first_name,last_name,name,email', 'access_token' => $access ], 'https://graph.facebook.com/v19.0/me' );
			$info_resp = wp_remote_get( $me_url, [ 'timeout' => 12 ] );
			$info      = json_decode( wp_remote_retrieve_body( $info_resp ), true );
			if ( empty( $info['email'] ) ) {
				self::store_flash_and_redirect( $back_url, [ 'global' => 'Facebook chưa cung cấp Email cho tài khoản này. Vui lòng đăng ký bằng Email.' ] );
			}
			$email      = sanitize_email( $info['email'] );
			$first_name = sanitize_text_field( $info['first_name'] ?? '' );
			$last_name  = sanitize_text_field( $info['last_name'] ?? '' );
			$ext_id     = sanitize_text_field( $info['id'] ?? '' );
		}

		$link_uid = (int) ( $saved['link_uid'] ?? 0 );
		if ( $link_uid > 0 ) {
			update_user_meta( $link_uid, 'esg_oauth_' . $provider . '_id', $ext_id );
			wp_safe_redirect( add_query_arg( [ 'tab' => 'payment', 'linked' => $provider ], wc_get_page_permalink( 'myaccount' ) ) );
			exit;
		}

		$user = get_user_by( 'email', $email );
		if ( $user ) {
			// Defense-in-depth: never auto-sign into high-privilege Admin accounts via OAuth unless explicitly pre-linked
			if ( user_can( $user, 'manage_options' ) && get_user_meta( $user->ID, 'esg_oauth_' . $provider . '_id', true ) !== $ext_id ) {
				self::store_flash_and_redirect( $back_url, [ 'global' => 'Tài khoản quản trị không cho phép đăng nhập OAuth tự động chưa liên kết. Vui lòng dùng mật khẩu.' ] );
			}
			update_user_meta( $user->ID, 'esg_oauth_' . $provider . '_id', $ext_id );
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, true, is_ssl() );
			wp_safe_redirect( $saved['redirect'] ?: wc_get_page_permalink( 'myaccount' ) );
			exit;
		}

		// Create new WooCommerce Customer securely
		$base_login = sanitize_user( strstr( $email, '@', true ) ?: 'esguser', true );
		$user_login = $base_login;
		$idx        = 1;
		while ( username_exists( $user_login ) ) {
			$user_login = $base_login . $idx;
			$idx++;
		}
		$uid = wp_insert_user( [
			'user_login'   => $user_login,
			'user_pass'    => wp_generate_password( 24, true, true ),
			'user_email'   => $email,
			'first_name'   => $first_name ?: 'Học viên',
			'last_name'    => $last_name ?: 'ESG',
			'display_name' => trim( $last_name . ' ' . $first_name ) ?: $base_login,
			'role'         => 'customer',
		] );
		if ( is_wp_error( $uid ) ) {
			self::store_flash_and_redirect( $back_url, [ 'global' => 'Không thể khởi tạo tài khoản từ ' . ucfirst( $provider ) . '.' ] );
		}
		update_user_meta( $uid, 'billing_first_name', $first_name );
		update_user_meta( $uid, 'billing_last_name', $last_name );
		update_user_meta( $uid, 'billing_email', $email );
		update_user_meta( $uid, 'esg_oauth_' . $provider . '_id', $ext_id );
		update_user_meta( $uid, 'esg_preferred_online_channel', 'vietqr' );

		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, true, is_ssl() );
		wp_safe_redirect( add_query_arg( 'welcome', '1', $saved['redirect'] ?: wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}

	/**
	 * WP Admin -> Settings -> Social Auth OAuth Configuration.
	 */
	public static function register_social_settings_page(): void {
		add_options_page(
			'Đăng nhập Google & Facebook',
			'Đăng nhập Google & FB',
			'manage_options',
			'esg-social-auth',
			[ self::class, 'render_social_settings_page' ]
		);
	}

	public static function register_social_settings(): void {
		register_setting( 'esg_social_auth_group', self::OPT_SOCIAL, [
			'sanitize_callback' => static function ( $raw ): array {
				$in   = is_array( $raw ) ? $raw : [];
				$prev = (array) get_option( self::OPT_SOCIAL, [] );
				$g_sec  = trim( sanitize_text_field( $in['google_client_secret'] ?? '' ) );
				$fb_sec = trim( sanitize_text_field( $in['facebook_app_secret'] ?? '' ) );
				return [
					'google_client_id'     => sanitize_text_field( $in['google_client_id'] ?? '' ),
					'google_client_secret' => '' !== $g_sec ? $g_sec : (string) ( $prev['google_client_secret'] ?? '' ),
					'facebook_app_id'      => sanitize_text_field( $in['facebook_app_id'] ?? '' ),
					'facebook_app_secret'  => '' !== $fb_sec ? $fb_sec : (string) ( $prev['facebook_app_secret'] ?? '' ),
				];
			},
		] );
	}

	public static function render_social_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$opts   = (array) get_option( self::OPT_SOCIAL, [] );
		$cb_g   = admin_url( 'admin-post.php?action=' . self::OAUTH_CB . '&provider=google' );
		$cb_fb  = admin_url( 'admin-post.php?action=' . self::OAUTH_CB . '&provider=facebook' );
		?>
		<div class="wrap">
			<h1>Cấu hình Đăng nhập OAuth 2.0 (Google &amp; Facebook)</h1>
			<p>Nhập App ID &amp; Secret từ Google Cloud Console và Meta for Developers để bật đăng nhập 1 chạm thật cho khách hàng.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'esg_social_auth_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Google Callback URI</th>
						<td><code><?php echo esc_html( $cb_g ); ?></code></td>
					</tr>
					<tr>
						<th scope="row"><label for="esg_g_id">Google Client ID</label></th>
						<td><input id="esg_g_id" type="text" class="regular-text" name="<?php echo esc_attr( self::OPT_SOCIAL ); ?>[google_client_id]" value="<?php echo esc_attr( $opts['google_client_id'] ?? '' ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="esg_g_sec">Google Client Secret</label></th>
						<td><input id="esg_g_sec" type="password" autocomplete="new-password" class="regular-text" name="<?php echo esc_attr( self::OPT_SOCIAL ); ?>[google_client_secret]" value="" placeholder="<?php echo ! empty( $opts['google_client_secret'] ) ? 'Đã lưu secret (nhập mới để đổi)' : ''; ?>"></td>
					</tr>
					<tr>
						<th scope="row">Facebook Redirect URI</th>
						<td><code><?php echo esc_html( $cb_fb ); ?></code></td>
					</tr>
					<tr>
						<th scope="row"><label for="esg_fb_id">Facebook App ID</label></th>
						<td><input id="esg_fb_id" type="text" class="regular-text" name="<?php echo esc_attr( self::OPT_SOCIAL ); ?>[facebook_app_id]" value="<?php echo esc_attr( $opts['facebook_app_id'] ?? '' ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="esg_fb_sec">Facebook App Secret</label></th>
						<td><input id="esg_fb_sec" type="password" autocomplete="new-password" class="regular-text" name="<?php echo esc_attr( self::OPT_SOCIAL ); ?>[facebook_app_secret]" value="" placeholder="<?php echo ! empty( $opts['facebook_app_secret'] ) ? 'Đã lưu secret (nhập mới để đổi)' : ''; ?>"></td>
					</tr>
				</table>
				<?php submit_button( 'Lưu cấu hình OAuth' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render 50/50 Split Authentication Portal (Login / Register / Forgot Password).
	 */
	public static function render_auth_shortcode( $atts = [] ): string {
		$atts = shortcode_atts( [ 'mode' => 'login' ], (array) $atts );
		$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : sanitize_key( $atts['mode'] );
		if ( ! in_array( $mode, [ 'login', 'register', 'forgot' ], true ) ) {
			$mode = 'login';
		}

		$flash = [];
		if ( ! empty( $_GET['esg_tok'] ) ) {
			$tok = sanitize_text_field( wp_unslash( $_GET['esg_tok'] ) );
			$raw = get_transient( 'esg_auth_flash_' . $tok );
			if ( is_array( $raw ) ) {
				$flash = $raw;
				delete_transient( 'esg_auth_flash_' . $tok );
			}
		}

		$errors      = $flash['errors'] ?? [];
		$old         = $flash['old'] ?? [];
		$notice      = $flash['notice'] ?? '';
		$notice_type = $flash['notice_type'] ?? 'info';

		$logo_url    = class_exists( 'ESG_Channels' ) ? ESG_Channels::get_logo_url( 'medium' ) : ( wp_get_attachment_image_url( 62, 'medium' ) ?: content_url( '/uploads/2026/12/esg-stamp-logo-hires.webp' ) );
		$redirect_to = isset( $_GET['redirect'] ) ? (string) wp_unslash( $_GET['redirect'] ) : '';
		$login_url   = self::get_auth_url( 'login', $redirect_to );
		$reg_url     = self::get_auth_url( 'register', $redirect_to );
		$forgot_url  = self::get_auth_url( 'forgot', $redirect_to );
		$oauth_nonce = wp_create_nonce( 'esg_oauth_start' );
		$google_url  = admin_url( 'admin-post.php?action=' . self::OAUTH_START . '&provider=google&mode=' . $mode . ( $redirect_to ? '&redirect=' . rawurlencode( $redirect_to ) : '' ) . '&esg_oauth_nonce=' . rawurlencode( $oauth_nonce ) );
		$fb_url      = admin_url( 'admin-post.php?action=' . self::OAUTH_START . '&provider=facebook&mode=' . $mode . ( $redirect_to ? '&redirect=' . rawurlencode( $redirect_to ) : '' ) . '&esg_oauth_nonce=' . rawurlencode( $oauth_nonce ) );
		$privacy_url = esg_content_url( 'chinh-sach-bao-mat' );
		$terms_url   = esg_content_url( 'quyen-va-nghia-vu-cua-cac-ben' );

		ob_start();
		?>
		<div class="stitch-wp-wrap">
			<section class="esg-auth-shell">
				<!-- Left Column: Atmospheric Violet Branding Panel -->
				<div class="esg-auth-brand relative overflow-hidden flex flex-col justify-center text-on-forest-primary">
					<div class="esg-auth-grid-bg" aria-hidden="true"></div>
					<div class="esg-auth-orbit esg-auth-orbit--lg" aria-hidden="true"></div>
					<div class="esg-auth-orbit esg-auth-orbit--sm" aria-hidden="true"></div>

					<div class="relative z-10 max-w-xl">
						<h2 class="font-display text-display-lg-mobile md:text-[42px] font-bold leading-[1.2] text-on-forest-primary text-balance">
							Giải pháp toàn diện cho cả tổ chức và cá nhân để xây dựng <span class="esg-auth-highlight">năng lực bền vững</span>
						</h2>
						<p class="mt-6 font-label text-label-md uppercase tracking-wider text-forest-muted-text">
							CHUYÊN MÔN QUỐC TẾ – HIỂU BIẾT ĐỊA PHƯƠNG
						</p>
						<div class="esg-auth-stats mt-6 text-body-sm text-forest-muted-text tabular-nums">
							<span><strong class="text-on-forest-primary font-bold">19.000+</strong> người trẻ</span>
							<span class="esg-dot" aria-hidden="true">&bull;</span>
							<span><strong class="text-on-forest-primary font-bold">150</strong> công ty &amp; tổ chức</span>
							<span class="esg-dot" aria-hidden="true">&bull;</span>
							<span><strong class="text-on-forest-primary font-bold">100+</strong> chuyên gia</span>
						</div>
					</div>
				</div>

				<!-- Right Column: Crisp White Form Area -->
				<div class="esg-auth-form-col">
					<div class="esg-auth-form-inner">
						<div class="flex items-center justify-between gap-4">
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-2.5">
								<img src="<?php echo esc_url( $logo_url ); ?>" alt="ESG Community" class="h-12 w-auto rounded-sm">
							</a>
							<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-1.5 font-label text-label-sm text-slate-green hover:text-violet-cta">
								<?php echo self::icon_svg( 'arrow_back', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>Trang chủ</span>
							</a>
						</div>

						<!-- Mode Switcher Pills -->
						<div class="esg-auth-tabs inline-flex rounded-full bg-mint-canvas p-1 border border-border-subtle">
							<a href="<?php echo esc_url( $login_url ); ?>" class="rounded-full px-5 py-2 font-label text-label-sm transition-colors <?php echo ( 'register' !== $mode ) ? 'bg-violet-cta text-on-violet-cta shadow-sm' : 'text-slate-green hover:text-violet-cta'; ?>">
								Đăng nhập
							</a>
							<a href="<?php echo esc_url( $reg_url ); ?>" class="rounded-full px-5 py-2 font-label text-label-sm transition-colors <?php echo ( 'register' === $mode ) ? 'bg-violet-cta text-on-violet-cta shadow-sm' : 'text-slate-green hover:text-violet-cta'; ?>">
								Đăng ký tài khoản
							</a>
						</div>

						<?php if ( 'register' === $mode ) : ?>
							<h1 class="esg-auth-title font-headline text-headline-lg-mobile md:text-headline-md text-pine-charcoal">Tạo tài khoản</h1>
							<p class="esg-auth-subtitle font-body text-body-md text-slate-green">Tham gia cộng đồng ESG Community &amp; quản lý đơn hàng trực tuyến</p>
						<?php elseif ( 'forgot' === $mode ) : ?>
							<h1 class="esg-auth-title font-headline text-headline-lg-mobile md:text-headline-md text-pine-charcoal">Quên mật khẩu?</h1>
							<p class="esg-auth-subtitle font-body text-body-md text-slate-green">Nhập email tài khoản để nhận hướng dẫn đặt lại mật khẩu an toàn</p>
						<?php else : ?>
							<h1 class="esg-auth-title font-headline text-headline-lg-mobile md:text-headline-md text-pine-charcoal">Chào mừng trở lại</h1>
							<p class="esg-auth-subtitle font-body text-body-md text-slate-green">Đăng nhập để tiếp tục học tập và quản lý đơn hàng</p>
						<?php endif; ?>

						<?php if ( ! empty( $notice ) ) : ?>
							<div role="status" class="mt-5 rounded-lg border px-4 py-3 text-body-sm <?php echo ( 'success' === $notice_type ) ? 'border-emerald-bright bg-eco-pill text-on-eco-pill' : 'border-border-strong bg-lavender-tint text-on-lavender-tint'; ?>">
								<?php echo esc_html( $notice ); ?>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $errors ) ) : ?>
							<div id="esg-auth-error-summary" role="alert" tabindex="-1" class="mt-5 rounded-lg border border-error bg-error/10 px-4 py-3 text-body-sm text-error">
								<strong class="block font-semibold">Vui lòng kiểm tra lại thông tin:</strong>
								<ul class="mt-1.5 list-disc pl-5 space-y-1">
									<?php foreach ( $errors as $fid => $msg ) : ?>
										<li>
											<?php if ( 'global' !== $fid ) : ?>
												<a href="#<?php echo esc_attr( $fid ); ?>" class="underline text-error"><?php echo esc_html( $msg ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $msg ); ?>
											<?php endif; ?>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif; ?>

						<?php if ( 'register' === $mode ) : ?>
							<!-- REGISTER FORM -->
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="esg-auth-form flex flex-col gap-4" novalidate>
								<input type="hidden" name="action" value="<?php echo esc_attr( self::REG_ACT ); ?>">
								<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
								<?php wp_nonce_field( 'esg_auth_action', 'esg_auth_nonce' ); ?>
								<div class="esg-sr-trap" aria-hidden="true">
									<input type="text" name="esg_company_site" tabindex="-1" autocomplete="off">
								</div>

								<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
									<div>
										<label for="esg-reg-last" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Họ</label>
										<div class="esg-input-box">
											<?php echo self::icon_svg( 'person' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<input id="esg-reg-last" name="last_name" type="text" required autocomplete="family-name" placeholder="Nguyễn" value="<?php echo esc_attr( $old['last_name'] ?? '' ); ?>">
										</div>
									</div>
									<div>
										<label for="esg-reg-first" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Tên</label>
										<div class="esg-input-box">
											<?php echo self::icon_svg( 'person' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<input id="esg-reg-first" name="first_name" type="text" required autocomplete="given-name" placeholder="Văn A" value="<?php echo esc_attr( $old['first_name'] ?? '' ); ?>">
										</div>
									</div>
								</div>

								<div>
									<label for="esg-reg-email" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Email</label>
									<div class="esg-input-box">
										<?php echo self::icon_svg( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input id="esg-reg-email" name="email" type="email" required autocomplete="email" placeholder="you@example.com" value="<?php echo esc_attr( $old['email'] ?? '' ); ?>">
									</div>
								</div>

								<div>
									<label for="esg-reg-phone" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Số điện thoại</label>
									<div class="esg-input-box">
										<?php echo self::icon_svg( 'call' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input id="esg-reg-phone" name="phone" type="tel" required autocomplete="tel" placeholder="0912 345 678" value="<?php echo esc_attr( $old['phone'] ?? '' ); ?>">
									</div>
								</div>

								<div>
									<label for="esg-reg-pass" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Mật khẩu</label>
									<div class="esg-input-box">
										<?php echo self::icon_svg( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input id="esg-reg-pass" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="esg-reg-pass-hint" placeholder="Tối thiểu 8 ký tự">
										<button type="button" data-esg-pw-toggle="esg-reg-pass" aria-label="Hiện mật khẩu" aria-pressed="false" class="esg-pw-btn">
											<?php echo self::eye_toggle_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
									</div>
									<p id="esg-reg-pass-hint" class="mt-1.5 font-body text-[12px] leading-snug text-slate-green">Mật khẩu mạnh: tối thiểu 8 ký tự, gồm chữ hoa (A–Z), chữ thường (a–z), chữ số (0–9) và ký tự đặc biệt (VD: !@#$%).</p>
								</div>

								<div>
									<label for="esg-reg-confirm" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Nhập lại mật khẩu</label>
									<div class="esg-input-box">
										<?php echo self::icon_svg( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input id="esg-reg-confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password" placeholder="Nhập lại mật khẩu">
										<button type="button" data-esg-pw-toggle="esg-reg-confirm" aria-label="Hiện mật khẩu xác nhận" aria-pressed="false" class="esg-pw-btn">
											<?php echo self::eye_toggle_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
									</div>
								</div>

								<?php ESG_Community_Core::render_math_captcha_field( 'portal_register', 'portal' ); ?>

								<label class="flex items-start gap-2.5 text-body-sm text-slate-green cursor-pointer">
									<input id="esg-reg-terms" type="checkbox" name="terms_agreed" value="1" class="mt-1 h-4 w-4 shrink-0" required>
									<span>
										Bằng cách đăng ký, bạn đồng ý với
													<a href="<?php echo esc_url( $terms_url ); ?>" class="font-semibold text-violet-cta hover:underline">Quyền và nghĩa vụ của các bên</a> và
										<a href="<?php echo esc_url( $privacy_url ); ?>" class="font-semibold text-violet-cta hover:underline">Chính sách bảo mật</a> của ESG Community.
									</span>
								</label>

								<button type="submit" class="esg-auth-submit mt-1">Tạo tài khoản</button>
							</form>

							<div class="esg-auth-divider flex items-center gap-3 text-body-sm text-slate-green/70">
								<span class="h-px flex-1 bg-border-subtle"></span>
								<span>hoặc tiếp tục với</span>
								<span class="h-px flex-1 bg-border-subtle"></span>
							</div>

							<?php echo self::render_social_buttons( $google_url, $fb_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

							<p class="esg-auth-switch text-center text-body-sm text-slate-green">
								Đã có tài khoản?
								<a href="<?php echo esc_url( $login_url ); ?>" class="font-semibold text-violet-cta hover:underline">Đăng nhập</a>
							</p>

						<?php elseif ( 'forgot' === $mode ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="esg-auth-form flex flex-col gap-4" novalidate>
								<input type="hidden" name="action" value="<?php echo esc_attr( self::FORGOT_ACT ); ?>">
								<?php wp_nonce_field( 'esg_auth_action', 'esg_auth_nonce' ); ?>
								<div>
									<label for="esg-forgot-email" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Email đăng ký</label>
									<div class="esg-input-box">
										<?php echo self::icon_svg( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input id="esg-forgot-email" name="email" type="email" required autocomplete="email" placeholder="you@example.com" value="<?php echo esc_attr( $old['email'] ?? '' ); ?>">
									</div>
								</div>
								<?php ESG_Community_Core::render_math_captcha_field( 'portal_forgot', 'portal' ); ?>
								<button type="submit" class="esg-auth-submit mt-2">Gửi liên kết khôi phục</button>
							</form>
							<p class="esg-auth-switch text-center text-body-sm text-slate-green">
								Nhớ lại mật khẩu? <a href="<?php echo esc_url( $login_url ); ?>" class="font-semibold text-violet-cta hover:underline">Quay lại Đăng nhập</a>
							</p>

						<?php else : ?>
							<!-- LOGIN FORM -->
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="esg-auth-form flex flex-col gap-4" novalidate>
								<input type="hidden" name="action" value="<?php echo esc_attr( self::LOGIN_ACT ); ?>">
								<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
								<?php wp_nonce_field( 'esg_auth_action', 'esg_auth_nonce' ); ?>

								<div>
									<label for="esg-login-email" class="block font-label text-label-sm text-pine-charcoal mb-1.5">Email</label>
									<div class="esg-input-box">
										<?php echo self::icon_svg( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input id="esg-login-email" name="email" type="email" required autocomplete="email" placeholder="you@example.com" value="<?php echo esc_attr( $old['email'] ?? '' ); ?>">
									</div>
								</div>

								<div>
									<div class="mb-1.5 flex items-center justify-between gap-2">
										<label for="esg-login-pass" class="font-label text-label-sm text-pine-charcoal">Mật khẩu</label>
										<a href="<?php echo esc_url( $forgot_url ); ?>" class="font-label text-label-sm text-violet-cta hover:underline">Quên mật khẩu?</a>
									</div>
									<div class="esg-input-box">
										<?php echo self::icon_svg( 'lock' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<input id="esg-login-pass" name="password" type="password" required autocomplete="current-password" placeholder="Nhập mật khẩu">
										<button type="button" data-esg-pw-toggle="esg-login-pass" aria-label="Hiện mật khẩu" aria-pressed="false" class="esg-pw-btn">
											<?php echo self::eye_toggle_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</button>
									</div>
								</div>

								<?php ESG_Community_Core::render_math_captcha_field( 'portal_login', 'portal' ); ?>

								<label class="inline-flex items-center gap-2 text-body-sm text-slate-green cursor-pointer">
									<input type="checkbox" name="remember" value="1" checked class="h-4 w-4">
									<span>Ghi nhớ đăng nhập</span>
								</label>

								<button type="submit" class="esg-auth-submit mt-1">Đăng nhập</button>
							</form>

							<div class="esg-auth-divider flex items-center gap-3 text-body-sm text-slate-green/70">
								<span class="h-px flex-1 bg-border-subtle"></span>
								<span>hoặc tiếp tục với</span>
								<span class="h-px flex-1 bg-border-subtle"></span>
							</div>

							<?php echo self::render_social_buttons( $google_url, $fb_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

							<p class="esg-auth-switch text-center text-body-sm text-slate-green">
								Chưa có tài khoản?
								<a href="<?php echo esc_url( $reg_url ); ?>" class="font-semibold text-violet-cta hover:underline">Đăng ký</a>
							</p>
						<?php endif; ?>
					</div>
				</div>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function icon_svg( string $name, int $size = 18, string $class = '' ): string {
		$paths = [
			'arrow_back' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
			'person'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
			'mail'       => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
			'call'       => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
			'lock'       => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			'eye'        => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
			'eye_off'    => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/>',
		];
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		$cls = '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '';
		return sprintf(
			'<svg%s width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0">%s</svg>',
			$cls,
			$size,
			$size,
			$paths[ $name ]
		);
	}

	private static function eye_toggle_html(): string {
		return self::icon_svg( 'eye', 18, 'esg-eye-open' ) . str_replace( '<svg', '<svg hidden', self::icon_svg( 'eye_off', 18, 'esg-eye-off' ) );
	}

	private static function render_social_buttons( string $google_url, string $fb_url ): string {
		$g_svg = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/><path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/><path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/><path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/></svg>';
		$fb_svg = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1877F2"/><path fill="#FFFFFF" d="M13.5 19v-6.5h2.2l.35-2.6H13.5V8.3c0-.75.22-1.26 1.3-1.26h1.38V4.7c-.24-.03-1.06-.1-2.02-.1-2 0-3.36 1.22-3.36 3.45v1.85H8.5v2.6h2.3V19h2.7Z"/></svg>';
		return sprintf(
			'<div class="esg-auth-social-grid">
				<a href="%s" class="esg-social-btn">%s<span>Google</span></a>
				<a href="%s" class="esg-social-btn">%s<span>Facebook</span></a>
			</div>',
			esc_url( $google_url ),
			$g_svg,
			esc_url( $fb_url ),
			$fb_svg
		);
	}
}
