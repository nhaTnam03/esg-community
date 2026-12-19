<?php
/**
 * Local Pure-PHP ISO/IEC 18004 QR SVG Encoder, EMVCo VietQR Payload Builder,
 * and Custom WooCommerce Online Payment Gateway (VietQR / MoMo / VNPay / ATM).
 */

defined( 'ABSPATH' ) || exit;

final class ESG_VietQR {
	public static function is_public_environment(): bool {
		return ! function_exists( 'wp_get_environment_type' ) || ! in_array( wp_get_environment_type(), [ 'local', 'development' ], true );
	}

	/**
	 * Read WooCommerce ESG Online gateway settings merged with safe defaults.
	 */
	public static function get_gateway_settings(): array {
		$saved = get_option( 'woocommerce_esg_online_pay_settings', [] );
		$saved = is_array( $saved ) ? $saved : [];
		return array_merge(
			[
				'enabled'      => 'yes',
				'test_mode'    => 'no',
				'bank_bin'     => '970422',
				'bank_name'    => 'ViettelPay (MBBank)',
				'bank_account' => '',
				'bank_owner'   => '',
			],
			$saved
		);
	}

	/**
	 * Whether sandbox test mode is enabled (always false on public environments).
	 */
	public static function is_test_mode_enabled(): bool {
		if ( self::is_public_environment() ) {
			return false;
		}
		$settings = self::get_gateway_settings();
		return 'yes' === (string) ( $settings['test_mode'] ?? 'no' );
	}

	/**
	 * Block VietQR UI/gateway on public environments only when no real bank account is configured.
	 */
	public static function is_gateway_blocked_in_env(): bool {
		return self::is_public_environment() && '' === self::get_bank_config()['account'];
	}

	/**
	 * Resolve active bank config from gateway settings, falling back to WooCommerce BACS accounts then demo defaults.
	 */
	public static function get_bank_config(): array {
		$settings = self::get_gateway_settings();
		$bin      = trim( (string) ( $settings['bank_bin'] ?? '' ) );
		$name     = trim( (string) ( $settings['bank_name'] ?? '' ) );
		$account  = trim( (string) ( $settings['bank_account'] ?? '' ) );
		$owner    = trim( (string) ( $settings['bank_owner'] ?? '' ) );

		if ( '' === $account ) {
			$bacs = get_option( 'woocommerce_bacs_accounts', [] );
			if ( is_array( $bacs ) && ! empty( $bacs[0] ) && is_array( $bacs[0] ) ) {
				$account = trim( (string) ( $bacs[0]['account_number'] ?? '' ) );
				if ( '' === $name && ! empty( $bacs[0]['bank_name'] ) ) {
					$name = trim( (string) $bacs[0]['bank_name'] );
				}
				if ( '' === $owner && ! empty( $bacs[0]['account_name'] ) ) {
					$owner = trim( (string) $bacs[0]['account_name'] );
				}
			}
		}

		return [
			'bin'     => '' !== $bin ? $bin : '970422',
			'name'    => '' !== $name ? $name : 'ViettelPay (MBBank)',
			'account' => $account,
			'owner'   => $owner,
		];
	}

	/**
	 * Render crisp inline SVG icon without blocking on external icon font stylesheets.
	 */
	public static function ui_svg( string $name, int $size = 18 ): string {
		$paths = [
			'folder_zip'    => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/><path d="M12 11v6"/><path d="m9.5 14.5 2.5 2.5 2.5-2.5"/>',
			'content_copy'  => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
			'check_circle'  => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
			'chevron_right' => '<path d="m9 18 6-6-6-6"/>',
			'bolt'          => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
		];
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return sprintf(
			'<svg width="%d" height="%d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
			$size,
			$size,
			$paths[ $name ]
		);
	}

	/**
	 * Handle 1-click Sandbox payment confirmation on Thank You page for both guests (order_key) & logged-in owners.
	 */
	public static function handle_sandbox_confirm_payment(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( 'Method Not Allowed.', 405 );
		}
		if ( ! self::is_test_mode_enabled() || self::is_gateway_blocked_in_env() ) {
			wp_die( 'Chế độ thử nghiệm thanh toán Online hiện không khả dụng.', 403 );
		}

		$oid   = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$nonce = isset( $_POST['esg_sandbox_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['esg_sandbox_nonce'] ) ) : '';
		if ( $oid <= 0 || '' === $nonce || ! wp_verify_nonce( $nonce, 'esg_sandbox_pay_' . $oid ) ) {
			wp_die( 'Phiên bảo mật không hợp lệ. Vui lòng tải lại trang và thử lại.', 403 );
		}

		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $oid ) : null;
		if ( ! $order instanceof WC_Order ) {
			wp_die( 'Không tìm thấy đơn hàng.', 404 );
		}

		$posted_key = isset( $_POST['order_key'] ) ? sanitize_text_field( wp_unslash( $_POST['order_key'] ) ) : '';
		$order_key  = (string) $order->get_order_key();
		$valid_key  = ( '' !== $posted_key && '' !== $order_key && hash_equals( $order_key, $posted_key ) );
		$is_owner   = is_user_logged_in() && ( (int) $order->get_customer_id() === get_current_user_id() || current_user_can( 'manage_woocommerce' ) );
		if ( ! $valid_key && ! $is_owner ) {
			wp_die( 'Bạn không có quyền xác nhận thanh toán cho đơn hàng này.', 403 );
		}

		$thankyou_url = $order->get_checkout_order_received_url();
		if ( in_array( $order->get_status(), [ 'processing', 'completed' ], true ) ) {
			wp_safe_redirect( $thankyou_url );
			exit;
		}
		if ( ! in_array( $order->get_status(), [ 'pending', 'on-hold' ], true ) ) {
			wp_die( 'Trạng thái đơn hàng hiện tại không thể xác nhận thanh toán.', 400 );
		}

		$order->update_meta_data( '_esg_sandbox_paid_at', wp_date( 'H:i d/m/Y' ) );
		$order->update_status( 'processing', 'Đơn Online đã xác nhận thanh toán thử nghiệm (VietQR Sandbox Test Mode).' );
		$order->save();

		if ( class_exists( 'ESG_Checkout_Flow' ) ) {
			ESG_Checkout_Flow::unlock_order_deliverables( $order );
		}

		wp_safe_redirect( add_query_arg( 'esg_sandbox_paid', '1', $thankyou_url ) . '#esg-thankyou-downloads' );
		exit;
	}

	/**
	 * EMVCo TLV helper: Tag (2 digits) + Length (2 digits) + Value.
	 */
	private static function tlv( string $tag, string $value ): string {
		return $tag . str_pad( (string) strlen( $value ), 2, '0', STR_PAD_LEFT ) . $value;
	}

	/**
	 * CRC-16/CCITT-FALSE checksum over ASCII bytes (polynomial 0x1021, init 0xFFFF).
	 */
	public static function crc16( string $data ): string {
		$crc = 0xFFFF;
		$len = strlen( $data );
		for ( $i = 0; $i < $len; $i++ ) {
			$crc ^= ( ord( $data[ $i ] ) << 8 );
			for ( $b = 0; $b < 8; $b++ ) {
				if ( $crc & 0x8000 ) {
					$crc = ( ( $crc << 1 ) ^ 0x1021 ) & 0xFFFF;
				} else {
					$crc = ( $crc << 1 ) & 0xFFFF;
				}
			}
		}
		return strtoupper( str_pad( dechex( $crc ), 4, '0', STR_PAD_LEFT ) );
	}

	/**
	 * Build NAPAS VietQR EMVCo string for Vietnam bank transfer.
	 */
	public static function build_payload( string $bank_bin, string $account_no, int $amount, string $description ): string {
		$bank_info   = self::tlv( '00', $bank_bin ) . self::tlv( '01', $account_no );
		$merchant    = self::tlv( '00', 'A000000727' ) . self::tlv( '01', $bank_info ) . self::tlv( '02', 'QRIBFTTA' );
		$clean_desc  = preg_replace( '/[^A-Za-z0-9 ]/', '', remove_accents( $description ) );
		$clean_desc  = '' === trim( (string) $clean_desc ) ? 'ESG' : $clean_desc;
		$clean_desc  = substr( trim( $clean_desc ), 0, 25 );

		$payload  = self::tlv( '00', '01' );
		$payload .= self::tlv( '01', $amount > 0 ? '12' : '11' );
		$payload .= self::tlv( '38', $merchant );
		$payload .= self::tlv( '53', '704' );
		if ( $amount > 0 ) {
			$payload .= self::tlv( '54', (string) $amount );
		}
		$payload .= self::tlv( '58', 'VN' );
		if ( '' !== $clean_desc ) {
			$payload .= self::tlv( '62', self::tlv( '08', $clean_desc ) );
		}
		$payload .= '6304';
		return $payload . self::crc16( $payload );
	}

	/**
	 * Render crisp inline SVG QR code offline (ISO/IEC 18004 Versions 1-8, ECC Level M, Byte Mode).
	 */
	public static function render_svg( string $text, int $px = 196, string $fg = '#14241E' ): string {
		$matrix = self::encode_qr_matrix( $text );
		if ( empty( $matrix ) ) {
			return '';
		}
		$n      = count( $matrix );
		$quiet  = 2;
		$total  = $n + 2 * $quiet;
		$path   = '';
		for ( $r = 0; $r < $n; $r++ ) {
			for ( $c = 0; $c < $n; $c++ ) {
				if ( $matrix[ $r ][ $c ] ) {
					$x     = $c + $quiet;
					$y     = $r + $quiet;
					$path .= "M{$x},{$y}h1v1h-1z";
				}
			}
		}
		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" role="img" aria-label="Mã QR thanh toán VietQR" shape-rendering="crispEdges"><rect width="%1$d" height="%1$d" fill="#FFFFFF"/><path d="%3$s" fill="%4$s"/></svg>',
			$total,
			$px,
			$path,
			esc_attr( $fg )
		);
	}

	/**
	 * Generate GF(256) Reed-Solomon tables and compute ISO 18004 matrix.
	 */
	private static function encode_qr_matrix( string $text ): array {
		$bytes     = array_values( unpack( 'C*', $text ) ?: [] );
		$byte_len  = count( $bytes );

		// ECC Level M specs: [version => [total_data_cw, ec_per_block, g1_blocks, g1_data, g2_blocks, g2_data, align_coords]]
		$specs = [
			1 => [ 16, 10, 1, 16, 0, 0, [] ],
			2 => [ 28, 16, 1, 28, 0, 0, [ 6, 18 ] ],
			3 => [ 44, 26, 1, 44, 0, 0, [ 6, 22 ] ],
			4 => [ 64, 18, 2, 32, 0, 0, [ 6, 26 ] ],
			5 => [ 86, 24, 2, 43, 0, 0, [ 6, 30 ] ],
			6 => [ 108, 16, 4, 27, 0, 0, [ 6, 34 ] ],
			7 => [ 124, 18, 4, 31, 0, 0, [ 6, 22, 38 ] ],
			8 => [ 154, 22, 2, 38, 2, 39, [ 6, 24, 42 ] ],
		];

		$ver = 0;
		foreach ( $specs as $v => $s ) {
			// Byte mode: 4-bit mode + 8-bit count (for v1..9) + data + 4-bit terminator
			if ( ( 12 + $byte_len * 8 ) <= ( $s[0] * 8 ) ) {
				$ver = $v;
				break;
			}
		}
		if ( 0 === $ver ) {
			return [];
		}

		[ $total_data_cw, $ec_len, $g1_blk, $g1_cw, $g2_blk, $g2_cw, $align ] = $specs[ $ver ];

		// Build data bit stream (Byte mode = 0100, count 8 bits for V1..V9)
		$bits = [];
		self::push_bits( $bits, 0b0100, 4 );
		self::push_bits( $bits, $byte_len, 8 );
		foreach ( $bytes as $b ) {
			self::push_bits( $bits, $b, 8 );
		}
		$max_bits = $total_data_cw * 8;
		$term     = min( 4, $max_bits - count( $bits ) );
		if ( $term > 0 ) {
			self::push_bits( $bits, 0, $term );
		}
		while ( count( $bits ) % 8 !== 0 ) {
			$bits[] = 0;
		}
		$data_cws = [];
		for ( $i = 0; $i < count( $bits ); $i += 8 ) {
			$val = 0;
			for ( $j = 0; $j < 8; $j++ ) {
				$val = ( $val << 1 ) | $bits[ $i + $j ];
			}
			$data_cws[] = $val;
		}
		$pad_bytes = [ 0xEC, 0x11 ];
		$pi        = 0;
		while ( count( $data_cws ) < $total_data_cw ) {
			$data_cws[] = $pad_bytes[ $pi % 2 ];
			$pi++;
		}

		// Split blocks & compute RS EC codewords
		$blocks_data = [];
		$blocks_ec   = [];
		$offset      = 0;
		for ( $b = 0; $b < $g1_blk; $b++ ) {
			$blk           = array_slice( $data_cws, $offset, $g1_cw );
			$offset       += $g1_cw;
			$blocks_data[] = $blk;
			$blocks_ec[]   = self::rs_encode( $blk, $ec_len );
		}
		for ( $b = 0; $b < $g2_blk; $b++ ) {
			$blk           = array_slice( $data_cws, $offset, $g2_cw );
			$offset       += $g2_cw;
			$blocks_data[] = $blk;
			$blocks_ec[]   = self::rs_encode( $blk, $ec_len );
		}

		// Interleave data codewords + EC codewords
		$final_cws = [];
		$max_data  = max( $g1_cw, $g2_cw );
		for ( $i = 0; $i < $max_data; $i++ ) {
			foreach ( $blocks_data as $blk ) {
				if ( isset( $blk[ $i ] ) ) {
					$final_cws[] = $blk[ $i ];
				}
			}
		}
		for ( $i = 0; $i < $ec_len; $i++ ) {
			foreach ( $blocks_ec as $ec ) {
				$final_cws[] = $ec[ $i ];
			}
		}

		$size     = $ver * 4 + 17;
		$modules  = array_fill( 0, $size, array_fill( 0, $size, false ) );
		$reserved = array_fill( 0, $size, array_fill( 0, $size, false ) );

		// 3 Finder patterns + separators
		self::place_finder( $modules, $reserved, $size, 0, 0 );
		self::place_finder( $modules, $reserved, $size, 0, $size - 7 );
		self::place_finder( $modules, $reserved, $size, $size - 7, 0 );

		// Alignment patterns (skip corners overlapping finder patterns)
		if ( ! empty( $align ) ) {
			$cnt = count( $align );
			for ( $ia = 0; $ia < $cnt; $ia++ ) {
				for ( $ja = 0; $ja < $cnt; $ja++ ) {
					if ( ( 0 === $ia && 0 === $ja ) || ( 0 === $ia && $cnt - 1 === $ja ) || ( $cnt - 1 === $ia && 0 === $ja ) ) {
						continue;
					}
					self::place_align( $modules, $reserved, $align[ $ia ], $align[ $ja ] );
				}
			}
		}

		// Timing patterns
		for ( $i = 8; $i < $size - 8; $i++ ) {
			$dark               = ( $i % 2 ) === 0;
			$modules[6][ $i ]   = $dark;
			$reserved[6][ $i ]  = true;
			$modules[ $i ][6]   = $dark;
			$reserved[ $i ][6]  = true;
		}

		// Dark module & reserve format info areas
		$modules[ 4 * $ver + 9 ][8]  = true;
		$reserved[ 4 * $ver + 9 ][8] = true;
		for ( $i = 0; $i < 9; $i++ ) {
			if ( 8 === $i ) {
				continue;
			}
			$reserved[8][ $i ] = true;
			$reserved[ $i ][8] = true;
		}
		$reserved[8][8] = true;
		for ( $i = $size - 8; $i < $size; $i++ ) {
			$reserved[8][ $i ] = true;
			$reserved[ $i ][8] = true;
		}

		// Version info for V >= 7
		if ( $ver >= 7 ) {
			$vbits = self::bch_version( $ver );
			for ( $i = 0; $i < 18; $i++ ) {
				$bit = ( ( $vbits >> $i ) & 1 ) === 1;
				$r   = (int) floor( $i / 3 );
				$c   = $size - 11 + ( $i % 3 );
				$modules[ $r ][ $c ]  = $bit;
				$reserved[ $r ][ $c ] = true;
				$modules[ $c ][ $r ]  = $bit;
				$reserved[ $c ][ $r ] = true;
			}
		}

		// Place interleaved bits in zigzag order
		$bit_idx    = 0;
		$total_bits = count( $final_cws ) * 8;
		$dir        = -1;
		for ( $right = $size - 1; $right >= 1; $right -= 2 ) {
			if ( 6 === $right ) {
				$right = 5;
			}
			for ( $step = 0; $step < $size; $step++ ) {
				$r = ( -1 === $dir ) ? ( $size - 1 - $step ) : $step;
				for ( $dx = 0; $dx < 2; $dx++ ) {
					$c = $right - $dx;
					if ( $reserved[ $r ][ $c ] ) {
						continue;
					}
					$bit = false;
					if ( $bit_idx < $total_bits ) {
						$cw  = $final_cws[ (int) floor( $bit_idx / 8 ) ];
						$bit = ( ( $cw >> ( 7 - ( $bit_idx % 8 ) ) ) & 1 ) === 1;
						$bit_idx++;
					}
					$modules[ $r ][ $c ] = $bit;
				}
			}
			$dir *= -1;
		}

		// Try all 8 masks, choose minimum ISO 18004 penalty score
		$best_score  = PHP_INT_MAX;
		$best_matrix = [];
		for ( $m = 0; $m < 8; $m++ ) {
			$cand = $modules;
			for ( $r = 0; $r < $size; $r++ ) {
				for ( $c = 0; $c < $size; $c++ ) {
					if ( ! $reserved[ $r ][ $c ] && self::mask_bit( $m, $r, $c ) ) {
						$cand[ $r ][ $c ] = ! $cand[ $r ][ $c ];
					}
				}
			}
			self::apply_format( $cand, $size, $m );
			$sc = self::penalty( $cand, $size );
			if ( $sc < $best_score ) {
				$best_score  = $sc;
				$best_matrix = $cand;
			}
		}

		return $best_matrix;
	}

	private static function push_bits( array &$bits, int $val, int $len ): void {
		for ( $i = $len - 1; $i >= 0; $i-- ) {
			$bits[] = ( $val >> $i ) & 1;
		}
	}

	private static function rs_encode( array $data, int $ec_len ): array {
		static $exp = null, $log = null;
		if ( null === $exp ) {
			$exp = array_fill( 0, 512, 0 );
			$log = array_fill( 0, 256, 0 );
			$v   = 1;
			for ( $i = 0; $i < 255; $i++ ) {
				$exp[ $i ]       = $v;
				$exp[ $i + 255 ] = $v;
				$log[ $v ]       = $i;
				$v             <<= 1;
				if ( $v & 0x100 ) {
					$v ^= 0x11D;
				}
			}
		}
		// Build generator polynomial
		$gen = [ 1 ];
		for ( $i = 0; $i < $ec_len; $i++ ) {
			$next = array_fill( 0, count( $gen ) + 1, 0 );
			$root = $exp[ $i ];
			foreach ( $gen as $idx => $coef ) {
				$next[ $idx ]     ^= $coef;
				$next[ $idx + 1 ] ^= ( 0 === $coef || 0 === $root ) ? 0 : $exp[ $log[ $coef ] + $log[ $root ] ];
			}
			$gen = $next;
		}
		$res = array_pad( $data, count( $data ) + $ec_len, 0 );
		$n   = count( $data );
		for ( $i = 0; $i < $n; $i++ ) {
			$factor = $res[ $i ];
			if ( 0 !== $factor ) {
				$lf = $log[ $factor ];
				for ( $j = 0; $j < count( $gen ); $j++ ) {
					if ( 0 !== $gen[ $j ] ) {
						$res[ $i + $j ] ^= $exp[ $lf + $log[ $gen[ $j ] ] ];
					}
				}
			}
		}
		return array_slice( $res, $n );
	}

	private static function place_finder( array &$m, array &$res, int $size, int $top, int $left ): void {
		for ( $r = -1; $r <= 7; $r++ ) {
			for ( $c = -1; $c <= 7; $c++ ) {
				$rr = $top + $r;
				$cc = $left + $c;
				if ( $rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size ) {
					continue;
				}
				$in_box          = ( $r >= 0 && $r <= 6 && $c >= 0 && $c <= 6 );
				$on_border       = ( 0 === $r || 6 === $r || 0 === $c || 6 === $c );
				$in_center       = ( $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4 );
				$m[ $rr ][ $cc ] = $in_box && ( $on_border || $in_center );
				$res[ $rr ][ $cc ] = true;
			}
		}
	}

	private static function place_align( array &$m, array &$res, int $cr, int $cc ): void {
		for ( $r = -2; $r <= 2; $r++ ) {
			for ( $c = -2; $c <= 2; $c++ ) {
				$m[ $cr + $r ][ $cc + $c ]   = ( 2 === abs( $r ) || 2 === abs( $c ) || ( 0 === $r && 0 === $c ) );
				$res[ $cr + $r ][ $cc + $c ] = true;
			}
		}
	}

	private static function mask_bit( int $m, int $r, int $c ): bool {
		switch ( $m ) {
			case 0: return ( ( $r + $c ) % 2 ) === 0;
			case 1: return ( $r % 2 ) === 0;
			case 2: return ( $c % 3 ) === 0;
			case 3: return ( ( $r + $c ) % 3 ) === 0;
			case 4: return ( ( (int) floor( $r / 2 ) + (int) floor( $c / 3 ) ) % 2 ) === 0;
			case 5: return ( ( ( $r * $c ) % 2 ) + ( ( $r * $c ) % 3 ) ) === 0;
			case 6: return ( ( ( ( $r * $c ) % 2 ) + ( ( $r * $c ) % 3 ) ) % 2 ) === 0;
			default: return ( ( ( ( $r + $c ) % 2 ) + ( ( $r * $c ) % 3 ) ) % 2 ) === 0;
		}
	}

	private static function bch_format( int $mask ): int {
		// ECC Level M = 00
		$data = ( 0b00 << 3 ) | ( $mask & 0b111 );
		$rem  = $data << 10;
		while ( ( $msb = self::bit_length( $rem ) ) >= 11 ) {
			$rem ^= ( 0x537 << ( $msb - 11 ) );
		}
		return ( ( $data << 10 ) | $rem ) ^ 0x5412;
	}

	private static function bch_version( int $ver ): int {
		$rem = $ver << 12;
		while ( ( $msb = self::bit_length( $rem ) ) >= 13 ) {
			$rem ^= ( 0x1F25 << ( $msb - 13 ) );
		}
		return ( $ver << 12 ) | $rem;
	}

	private static function bit_length( int $v ): int {
		$l = 0;
		while ( $v > 0 ) {
			$v >>= 1;
			$l++;
		}
		return $l;
	}

	private static function apply_format( array &$m, int $size, int $mask ): void {
		$fmt = self::bch_format( $mask );
		for ( $i = 0; $i <= 5; $i++ ) {
			$b             = ( ( $fmt >> $i ) & 1 ) === 1;
			$m[8][ $i ]    = $b;
			$m[ $size - 1 - $i ][8] = $b;
		}
		$m[8][7]         = ( ( $fmt >> 6 ) & 1 ) === 1;
		$m[ $size - 7 ][8] = $m[8][7];
		$m[8][8]         = ( ( $fmt >> 7 ) & 1 ) === 1;
		$m[8][ $size - 8 ] = $m[8][8];
		$m[7][8]         = ( ( $fmt >> 8 ) & 1 ) === 1;
		$m[8][ $size - 7 ] = $m[7][8];
		for ( $i = 9; $i <= 14; $i++ ) {
			$b                    = ( ( $fmt >> $i ) & 1 ) === 1;
			$m[ 14 - $i ][8]      = $b;
			$m[8][ $size - 15 + $i ] = $b;
		}
	}

	private static function penalty( array $m, int $size ): int {
		$score = 0;
		// Rule 1: adjacent runs >= 5
		for ( $r = 0; $r < $size; $r++ ) {
			$run_r = 1;
			$run_c = 1;
			for ( $c = 1; $c < $size; $c++ ) {
				$run_r = ( $m[ $r ][ $c ] === $m[ $r ][ $c - 1 ] ) ? $run_r + 1 : 1;
				if ( 5 === $run_r ) {
					$score += 3;
				} elseif ( $run_r > 5 ) {
					$score += 1;
				}
				$run_c = ( $m[ $c ][ $r ] === $m[ $c - 1 ][ $r ] ) ? $run_c + 1 : 1;
				if ( 5 === $run_c ) {
					$score += 3;
				} elseif ( $run_c > 5 ) {
					$score += 1;
				}
			}
		}
		// Rule 2: 2x2 blocks
		for ( $r = 0; $r < $size - 1; $r++ ) {
			for ( $c = 0; $c < $size - 1; $c++ ) {
				$v = $m[ $r ][ $c ];
				if ( $v === $m[ $r ][ $c + 1 ] && $v === $m[ $r + 1 ][ $c ] && $v === $m[ $r + 1 ][ $c + 1 ] ) {
					$score += 3;
				}
			}
		}
		return $score;
	}
}

/**
 * Custom WooCommerce Online Payment Gateways (Test/Sandbox Mode):
 * 1. WC_Gateway_ESG_Online (esg_online_pay) - VietQR 24/7 QR Bank Transfer
 * 2. WC_Gateway_ESG_EWallet_Sandbox (esg_ewallet_sandbox) - Instant MoMo / VNPay / Visa Sandbox
 */
add_action( 'admin_post_nopriv_esg_sandbox_confirm_payment', [ 'ESG_VietQR', 'handle_sandbox_confirm_payment' ] );
add_action( 'admin_post_esg_sandbox_confirm_payment', [ 'ESG_VietQR', 'handle_sandbox_confirm_payment' ] );

add_action( 'plugins_loaded', static function () {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	final class WC_Gateway_ESG_Online extends WC_Payment_Gateway {
		public function __construct() {
			$this->id                 = 'esg_online_pay';
			$this->method_title       = 'Thanh toán Online VietQR 24/7 (Quét mã QR Ngân hàng)';
			$this->method_description = 'Tạo mã VietQR EMVCo động theo từng đơn hàng với nút sao chép 1 chạm; hỗ trợ đối soát thanh toán thủ công (và nút xác nhận thử nghiệm chỉ bật ở Local/Dev).';
			$this->has_fields         = true;
			$this->init_form_fields();
			$this->init_settings();
			$this->title       = $this->get_option( 'title', 'Thanh toán Online VietQR 24/7 (Quét mã QR Ngân hàng)' );
			$this->description = $this->get_option( 'description', 'Quét mã VietQR ngân hàng 24/7 tự động điền đúng số tiền & nội dung chuyển khoản; tài liệu số được mở khóa sau khi hệ thống đối soát thanh toán.' );
			$this->enabled     = $this->get_option( 'enabled', 'yes' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );
		}

		/**
		 * Block gateway on public environments only when no real receiving bank account is set.
		 */
		public function is_available() {
			if ( ESG_VietQR::is_gateway_blocked_in_env() ) {
				return false;
			}
			return parent::is_available();
		}

		public function init_form_fields(): void {
			$this->form_fields = [
				'enabled'      => [
					'title'   => 'Kích hoạt',
					'type'    => 'checkbox',
					'label'   => 'Bật cổng thanh toán Online VietQR 24/7',
					'default' => 'yes',
				],
				'test_mode'    => [
					'title'       => 'Chế độ Test (chỉ Local/Dev)',
					'type'        => 'checkbox',
					'label'       => 'Bật nút xác nhận thanh toán thử nghiệm 1 chạm trên trang Cảm ơn',
					'description' => 'Tự động khóa trên môi trường Staging/Production để khách không tự mở khóa tài liệu số miễn phí.',
					'default'     => 'no',
				],
				'title'        => [
					'title'   => 'Tiêu đề hiển thị',
					'type'    => 'text',
					'default' => 'Thanh toán Online VietQR 24/7 (Quét mã QR Ngân hàng)',
				],
				'description'  => [
					'title'   => 'Mô tả',
					'type'    => 'textarea',
					'default' => 'Quét mã VietQR ngân hàng 24/7 tự động điền đúng số tiền & nội dung chuyển khoản; tài liệu số được mở khóa sau khi hệ thống đối soát thanh toán.',
				],
				'bank_bin'     => [
					'title'   => 'Mã BIN ngân hàng (NAPAS)',
					'type'    => 'text',
					'default' => '970422',
				],
				'bank_name'    => [
					'title'   => 'Tên ngân hàng hiển thị',
					'type'    => 'text',
					'default' => 'ViettelPay (MBBank)',
				],
				'bank_account' => [
					'title'   => 'Số tài khoản nhận tiền',
					'type'    => 'text',
					'default' => '',
				],
				'bank_owner'   => [
					'title'   => 'Tên chủ tài khoản',
					'type'    => 'text',
					'default' => '',
				],
			];
		}

		public function payment_fields(): void {
			if ( $this->description ) {
				echo '<p style="margin-bottom:10px;color:#252D28;font-size:14px;">' . esc_html( $this->description ) . '</p>';
			}
			$bank = ESG_VietQR::get_bank_config();
			echo '<input type="hidden" name="esg_online_channel" value="vietqr">';
			echo '<p style="margin:0 0 8px;font-size:12.5px;color:#475569;font-style:italic;">Website đồ án môn Phần mềm Mã nguồn mở — Dự án mô phỏng phục vụ học tập, không hoạt động thương mại.</p>';
			printf(
				'<div style="padding:10px 12px;border:1px solid #D4C5F0;border-radius:10px;background:#FFFFFF;font-size:13.5px;color:#14241E;"><strong>Chuyển khoản nhanh NAPAS 24/7:</strong> %s &bull; STK <code style="color:#4C1D95;font-weight:700;">%s</code> (Mã QR tạo tự động ở bước tiếp theo).</div>',
				esc_html( $bank['name'] ),
				esc_html( $bank['account'] )
			);
		}

		public function process_payment( $order_id ): array {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return [ 'result' => 'fail' ];
			}
			$order->update_meta_data( '_esg_online_channel', 'vietqr' );
			$order->update_status( 'on-hold', 'Đơn hàng Online đang chờ quét mã VietQR 24/7.' );
			$order->save();

			if ( is_user_logged_in() ) {
				update_user_meta( get_current_user_id(), 'esg_preferred_online_channel', 'vietqr' );
			}

			wc_reduce_stock_levels( $order_id );
			if ( function_exists( 'WC' ) && WC()->cart ) {
				WC()->cart->empty_cart();
			}

			return [
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			];
		}
	}

	final class WC_Gateway_ESG_EWallet_Sandbox extends WC_Payment_Gateway {
		public function __construct() {
			$this->id                 = 'esg_ewallet_sandbox';
			$this->method_title       = 'Thanh toán Ví điện tử & Thẻ Online — MoMo / VNPay / Visa';
			$this->method_description = 'Cổng thanh toán Online (MoMo / VNPay / Thẻ quốc tế) — tự động kích hoạt tài liệu số khi thanh toán thành công trong chế độ Local/Dev; tự động khóa trên Production.';
			$this->has_fields         = true;
			$this->init_form_fields();
			$this->init_settings();
			$this->title       = $this->get_option( 'title', 'Thanh toán Ví điện tử & Thẻ Online — MoMo / VNPay / Visa' );
			$this->description = $this->get_option( 'description', 'Thanh toán Online qua Ví MoMo, cổng VNPay hoặc thẻ quốc tế; tài liệu số được mở khóa sau khi xác nhận thanh toán.' );
			$this->enabled     = $this->get_option( 'enabled', 'yes' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );
		}

		public function is_available() {
			if ( ESG_VietQR::is_public_environment() ) {
				return false;
			}
			return parent::is_available();
		}

		public function init_form_fields(): void {
			$this->form_fields = [
				'enabled'     => [
					'title'   => 'Kích hoạt',
					'type'    => 'checkbox',
					'label'   => 'Bật cổng thanh toán Ví điện tử & Thẻ Online',
					'default' => 'yes',
				],
				'test_mode'   => [
					'title'       => 'Chế độ Test / Sandbox tức thì',
					'type'        => 'checkbox',
					'label'       => 'Cho phép thanh toán thử nghiệm tức thì (tự động chuyển sang Đang xử lý & mở khóa PDF)',
					'description' => 'Chỉ có hiệu lực trên môi trường Local/Dev; tự động tắt trên Production.',
					'default'     => 'no',
				],
				'title'       => [
					'title'   => 'Tiêu đề hiển thị',
					'type'    => 'text',
					'default' => 'Thanh toán Ví điện tử & Thẻ Online — MoMo / VNPay / Visa',
				],
				'description' => [
					'title'   => 'Mô tả',
					'type'    => 'textarea',
					'default' => 'Chọn ví điện tử hoặc thẻ thanh toán để đặt đơn Online & tải tài liệu PDF sau khi thanh toán được xác nhận.',
				],
			];
		}

		public function payment_fields(): void {
			if ( $this->description ) {
				echo '<p style="margin-bottom:10px;color:#252D28;font-size:14px;">' . esc_html( $this->description ) . '</p>';
			}
			$pref = is_user_logged_in() ? (string) get_user_meta( get_current_user_id(), 'esg_preferred_online_channel', true ) : '';
			$pref = in_array( $pref, [ 'momo', 'vnpay', 'card' ], true ) ? $pref : 'momo';
			$channels = [
				'momo'  => 'MoMo QR Sandbox (Ví điện tử MoMo)',
				'vnpay' => 'VNPay QR / ATM Sandbox (Thẻ nội địa NAPAS)',
				'card'  => 'Thẻ Quốc tế Visa / Mastercard Demo',
			];
			echo '<div class="esg-online-channels" style="display:grid;gap:8px;">';
			foreach ( $channels as $key => $label ) {
				printf(
					'<label style="display:flex;align-items:center;gap:8px;min-height:44px;padding:10px 12px;border:1px solid #D4C5F0;border-radius:10px;background:#FFFFFF;cursor:pointer;font-size:14px;"><input type="radio" name="esg_ewallet_channel" value="%s" %s> <span>%s</span></label>',
					esc_attr( $key ),
					checked( $pref, $key, false ),
					esc_html( $label )
				);
			}
			echo '</div>';
		}

		public function process_payment( $order_id ): array {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return [ 'result' => 'fail' ];
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce Checkout verifies nonce before process_payment
			$raw_channel = isset( $_POST['esg_ewallet_channel'] ) ? sanitize_key( wp_unslash( $_POST['esg_ewallet_channel'] ) ) : 'momo';
			$channel     = in_array( $raw_channel, [ 'momo', 'vnpay', 'card' ], true ) ? $raw_channel : 'momo';
			$labels      = [
				'momo'  => 'MoMo QR Sandbox',
				'vnpay' => 'VNPay QR / ATM Sandbox',
				'card'  => 'Thẻ Quốc tế Visa / Mastercard Demo',
			];
			$ch_label = $labels[ $channel ] ?? strtoupper( $channel );

			$order->update_meta_data( '_esg_online_channel', $channel );
			if ( ! ESG_VietQR::is_public_environment() && 'yes' === $this->get_option( 'test_mode', 'no' ) ) {
				$order->update_meta_data( '_esg_sandbox_paid_at', wp_date( 'H:i d/m/Y' ) );
				$order->update_status( 'processing', 'Đơn Online đã thanh toán thử nghiệm qua ' . $ch_label . '.' );
				$order->save();
				if ( class_exists( 'ESG_Checkout_Flow' ) ) {
					ESG_Checkout_Flow::unlock_order_deliverables( $order );
				}
			} else {
				$order->update_status( 'on-hold', 'Đơn hàng Online đang chờ xác nhận thanh toán (' . $ch_label . ').' );
				$order->save();
			}

			if ( is_user_logged_in() ) {
				update_user_meta( get_current_user_id(), 'esg_preferred_online_channel', $channel );
			}

			wc_reduce_stock_levels( $order_id );
			if ( function_exists( 'WC' ) && WC()->cart ) {
				WC()->cart->empty_cart();
			}

			return [
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			];
		}
	}

	add_filter( 'woocommerce_payment_gateways', static function ( array $gateways ): array {
		$gateways[] = 'WC_Gateway_ESG_Online';
		$gateways[] = 'WC_Gateway_ESG_EWallet_Sandbox';
		return $gateways;
	} );
}, 20 );

/**
 * Display interactive VietQR & Online Payment card with 1-click Copy buttons,
 * 3-step bank transfer guide, Sandbox Test confirmation, and Next-Step CTA on WooCommerce Thank You page.
 */
add_action( 'woocommerce_thankyou', static function ( $order_id ): void {
	if ( ESG_VietQR::is_gateway_blocked_in_env() ) {
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order || ! in_array( $order->get_payment_method(), [ 'esg_online_pay', 'esg_ewallet_sandbox', 'bacs' ], true ) ) {
		return;
	}

	$status        = $order->get_status();
	$oid           = $order->get_id();
	$onum          = $order->get_order_number();
	$account_base  = wc_get_page_permalink( 'myaccount' ) ?: home_url( '/tai-khoan/' );
	$orders_url    = add_query_arg( 'tab', 'orders', $account_base );
	$downloads_url = add_query_arg( 'tab', 'downloads', $account_base );
	$pricing_url   = esg_content_url( 'bang-gia' );

	if ( in_array( $status, [ 'processing', 'completed' ], true ) ) {
		$sandbox_at = (string) $order->get_meta( '_esg_sandbox_paid_at' );
		?>
		<section class="stitch-wp-wrap my-6 rounded-xl border border-emerald-bright bg-eco-pill p-6 md:p-8 shadow-sm">
			<div class="flex flex-wrap items-center justify-between gap-4">
				<div class="max-w-xl">
					<span class="inline-flex rounded-full bg-surface-card px-3 py-1 font-label text-label-sm text-on-eco-pill uppercase">
						<?php echo $sandbox_at ? 'ĐÃ XÁC NHẬN THANH TOÁN ONLINE (TEST MODE)' : 'ĐÃ XÁC NHẬN THANH TOÁN ONLINE'; ?>
					</span>
					<h2 class="mt-3 font-headline text-headline-md text-pine-charcoal">
						Bước tiếp theo: Tải ngay Tài Liệu Số &amp; Kích hoạt Lộ trình
					</h2>
					<p class="mt-1.5 font-body text-body-md text-pine-charcoal">
						Đơn Online #<?php echo esc_html( $onum ); ?> đã mở khóa toàn bộ Sổ tay PDF, biểu mẫu thực hành &amp; quyền lợi gói học của bạn ngay bên dưới.
					</p>
				</div>
				<div class="flex flex-wrap gap-3">
					<a href="#esg-thankyou-downloads" class="esg-btn-primary-sm">
						<?php echo ESG_VietQR::ui_svg( 'folder_zip', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span>Tải Tài Liệu PDF Ngay</span>
					</a>
					<?php if ( is_user_logged_in() ) : ?>
						<a href="<?php echo esc_url( $downloads_url ); ?>" class="esg-btn-outline-sm">
							<span>Kho Tài Liệu (Tài khoản)</span>
						</a>
						<a href="<?php echo esc_url( $orders_url ); ?>" class="esg-btn-outline-sm">
							<span>Xem Đơn Mua</span>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
		return;
	}

	if ( ! in_array( $status, [ 'pending', 'on-hold' ], true ) ) {
		return;
	}

	$amount      = (int) round( (float) $order->get_total() );
	$desc        = 'ESG' . $onum;
	$bank        = ESG_VietQR::get_bank_config();
	$bank_acc    = $bank['account'];
	$qr_payload  = ESG_VietQR::build_payload( $bank['bin'], $bank_acc, $amount, $desc );
	$qr_svg      = ESG_VietQR::render_svg( $qr_payload, 204, '#14241E' );
	$channel     = (string) $order->get_meta( '_esg_online_channel' ) ?: ( 'bacs' === $order->get_payment_method() ? 'bacs' : 'vietqr' );
	$channel_map = [
		'vietqr' => 'VietQR Ngân hàng 24/7',
		'momo'   => 'Ví MoMo QR Sandbox',
		'vnpay'  => 'Cổng VNPay / ATM Sandbox',
		'card'   => 'Thẻ Visa / Mastercard Demo',
		'bacs'   => 'Chuyển khoản ' . $bank['name'] . ' 24/7',
	];
	$is_owner    = is_user_logged_in() && ( (int) $order->get_customer_id() === get_current_user_id() );
	$test_on     = ESG_VietQR::is_test_mode_enabled();
	?>
	<section class="stitch-wp-wrap my-6 rounded-xl border border-border-strong bg-surface-card p-6 md:p-8 shadow-md">
		<p class="mb-4 rounded-lg border border-border-subtle bg-cream-warm px-3 py-2 text-body-sm text-pine-charcoal">Website đồ án môn Phần mềm Mã nguồn mở — Dự án mô phỏng phục vụ học tập, không hoạt động thương mại.</p>
		<div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
			<div class="md:col-span-4 flex flex-col items-center justify-center rounded-xl border border-border-subtle bg-mint-canvas p-5 text-center">
				<?php if ( $qr_svg ) : ?>
					<?php echo $qr_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self-generated safe SVG ?>
				<?php else : ?>
					<span class="font-body text-body-sm text-slate-green">Không thể tạo mã QR. Vui lòng kiểm tra thông tin chuyển khoản hoặc liên hệ hỗ trợ.</span>
				<?php endif; ?>
				<span class="mt-3 font-label text-label-sm text-forest-primary font-semibold"><?php echo esc_html( $bank['name'] ); ?> &bull; NAPAS 24/7</span>
				<?php if ( $qr_svg ) : ?>
					<span class="mt-1 font-body text-body-sm text-slate-green">Quét bằng App Ngân hàng / MoMo / VNPay</span>
				<?php endif; ?>
			</div>

			<div class="md:col-span-8 flex flex-col gap-3">
				<div class="flex flex-wrap items-center gap-2">
					<span class="inline-flex w-max rounded-full bg-lavender-tint px-3 py-1 font-label text-label-sm text-on-lavender-tint">
						<?php echo esc_html( $channel_map[ $channel ] ?? 'Thanh toán Online 24/7' ); ?>
					</span>
					<span class="inline-flex rounded-full bg-cream-warm px-3 py-1 font-label text-label-sm text-pine-charcoal">
						Chủ TK: <?php echo esc_html( $bank['owner'] ); ?>
					</span>
				</div>

				<h2 class="font-headline text-headline-md text-pine-charcoal">
					Hoàn tất thanh toán Online đơn #<?php echo esc_html( $onum ); ?>
				</h2>

				<div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-lg bg-mint-canvas p-4 border border-border-subtle text-body-sm">
					<div class="flex items-center justify-between gap-2">
						<div><span class="text-slate-green block">Ngân hàng</span><strong class="text-pine-charcoal"><?php echo esc_html( $bank['name'] ); ?></strong></div>
					</div>
					<div class="flex items-center justify-between gap-2">
						<div><span class="text-slate-green block">Số tài khoản</span><strong class="text-forest-primary tabular-nums"><?php echo esc_html( $bank_acc ); ?></strong></div>
						<button type="button" class="esg-copy-btn" data-esg-copy="<?php echo esc_attr( $bank_acc ); ?>" aria-label="Sao chép số tài khoản">
							<?php echo ESG_VietQR::ui_svg( 'content_copy', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span data-esg-copy-label>Sao chép STK</span>
						</button>
					</div>
					<div class="flex items-center justify-between gap-2">
						<div><span class="text-slate-green block">Số tiền</span><strong class="text-violet-cta tabular-nums"><?php echo esc_html( number_format( $amount, 0, ',', '.' ) ); ?> ₫</strong></div>
						<button type="button" class="esg-copy-btn" data-esg-copy="<?php echo esc_attr( (string) $amount ); ?>" aria-label="Sao chép số tiền">
							<?php echo ESG_VietQR::ui_svg( 'content_copy', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span data-esg-copy-label>Sao chép Số tiền</span>
						</button>
					</div>
					<div class="flex items-center justify-between gap-2">
						<div><span class="text-slate-green block">Nội dung CK</span><strong class="text-violet-cta tabular-nums"><?php echo esc_html( $desc ); ?></strong></div>
						<button type="button" class="esg-copy-btn" data-esg-copy="<?php echo esc_attr( $desc ); ?>" aria-label="Sao chép nội dung chuyển khoản">
							<?php echo ESG_VietQR::ui_svg( 'content_copy', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span data-esg-copy-label>Sao chép Nội dung CK</span>
						</button>
					</div>
				</div>
				<span class="esg-sr-trap" aria-live="polite" data-esg-copy-status></span>

				<!-- 3-Step QR Bank Transfer Guide -->
				<div class="esg-qr-steps" aria-label="Hướng dẫn chuyển khoản VietQR 3 bước">
					<div class="esg-qr-step-card">
						<p class="font-semibold text-pine-charcoal"><span class="esg-qr-step-num">1</span>Mở App Ngân hàng / MoMo</p>
						<p class="mt-1 text-slate-green">Chọn tính năng Quét QR hoặc Chuyển khoản nhanh 24/7.</p>
					</div>
					<div class="esg-qr-step-card">
						<p class="font-semibold text-pine-charcoal"><span class="esg-qr-step-num">2</span>Quét mã hoặc nhập STK</p>
						<p class="mt-1 text-slate-green">Kiểm tra đúng số tiền &amp; nội dung CK <strong><?php echo esc_html( $desc ); ?></strong>.</p>
					</div>
					<div class="esg-qr-step-card">
						<p class="font-semibold text-pine-charcoal"><span class="esg-qr-step-num">3</span>Xác nhận &amp; Nhận tài liệu</p>
						<p class="mt-1 text-slate-green">Sau khi chuyển khoản, gửi yêu cầu đối soát để đội ngũ kiểm tra giao dịch và mở khóa tài liệu số PDF.</p>
					</div>
				</div>

				<div class="mt-2 flex flex-wrap items-center gap-3">
					<?php if ( $test_on ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline-block">
							<input type="hidden" name="action" value="esg_sandbox_confirm_payment">
							<input type="hidden" name="order_id" value="<?php echo (int) $oid; ?>">
							<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
							<?php wp_nonce_field( 'esg_sandbox_pay_' . $oid, 'esg_sandbox_nonce' ); ?>
							<button type="submit" class="esg-btn-primary-sm">
								<?php echo ESG_VietQR::ui_svg( 'bolt', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>Xác nhận Thanh toán Online Thành công (Chế độ Test)</span>
							</button>
						</form>
					<?php endif; ?>
					<?php if ( $is_owner ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="inline-block">
							<input type="hidden" name="action" value="esg_confirm_online_payment">
							<input type="hidden" name="order_id" value="<?php echo (int) $oid; ?>">
							<input type="hidden" name="channel" value="<?php echo esc_attr( $channel ); ?>">
							<?php wp_nonce_field( 'esg_order_act_' . $oid, 'esg_order_nonce' ); ?>
							<button type="submit" class="<?php echo $test_on ? 'esg-btn-outline-sm' : 'esg-btn-primary-sm'; ?>">
								<?php echo ESG_VietQR::ui_svg( 'check_circle', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span>Gửi yêu cầu đối soát thủ công</span>
							</button>
						</form>
					<?php endif; ?>
					<?php if ( is_user_logged_in() ) : ?>
						<a href="<?php echo esc_url( $orders_url ); ?>" class="esg-btn-outline-sm">
							<span>Quản lý đơn hàng</span>
							<?php echo ESG_VietQR::ui_svg( 'chevron_right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $pricing_url ); ?>" class="esg-btn-outline-sm">
						<span>Xem các gói ESG khác</span>
					</a>
				</div>
			</div>
		</div>
	</section>
	<?php
}, 5 );
