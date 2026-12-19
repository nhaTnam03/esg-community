<?php
/**
 * Lightweight Database & Custom Code Backup + Integrity Verification + Restore for ESG Rubric Suite.
 *
 * Stores compressed `.sql.gz`, `.meta.json` (SHA-256 checksums) and optional custom-code `.zip`
 * outside `app/public/` (under `backups/esg-db/`, excluded from Git via `.gitignore`).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ESG_Backup_Restore {

	private const ACTION_CREATE   = 'esg_rs_create_backup';
	private const ACTION_VERIFY   = 'esg_rs_verify_backup';
	private const ACTION_RESTORE  = 'esg_rs_restore_backup';
	private const ACTION_DOWNLOAD = 'esg_rs_download_backup';
	private const ACTION_DELETE   = 'esg_rs_delete_backup';
	private const LAST_EVENT_OPT  = 'esg_rs_backup_last_event';
	private const FOOTER_MARKER   = '-- ESG_BACKUP_COMPLETE';

	public static function init(): void {
		add_action( 'admin_post_' . self::ACTION_CREATE, [ self::class, 'handle_create' ] );
		add_action( 'admin_post_' . self::ACTION_VERIFY, [ self::class, 'handle_verify' ] );
		add_action( 'admin_post_' . self::ACTION_RESTORE, [ self::class, 'handle_restore' ] );
		add_action( 'admin_post_' . self::ACTION_DOWNLOAD, [ self::class, 'handle_download' ] );
		add_action( 'admin_post_' . self::ACTION_DELETE, [ self::class, 'handle_delete' ] );
	}

	/**
	 * Resolve backup directory outside web root (`backups/esg-db/`) with web fallback protection.
	 */
	public static function get_backup_dir(): string {
		$site_root = dirname( untrailingslashit( ABSPATH ), 2 );
		$preferred = wp_normalize_path( $site_root . '/backups/esg-db' );

		if ( self::ensure_protected_dir( $preferred ) ) {
			return $preferred;
		}

		$fallback = wp_normalize_path( WP_CONTENT_DIR . '/esg-backups' );
		self::ensure_protected_dir( $fallback );
		return $fallback;
	}

	private static function ensure_protected_dir( string $dir ): bool {
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		if ( ! wp_is_writable( $dir ) ) {
			return false;
		}

		$htaccess = $dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents(
				$htaccess,
				"<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n"
			);
		}
		$index = $dir . '/index.php';
		if ( ! file_exists( $index ) ) {
			@file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}
		return true;
	}

	/**
	 * Sanitize and resolve a backup filename safely inside `get_backup_dir()`.
	 */
	public static function resolve_safe_path( string $filename, string $ext = 'sql.gz' ): string {
		$base = basename( trim( $filename ) );
		if ( 'zip' === $ext ) {
			if ( ! preg_match( '/^esg-code-\d{8}-\d{6}(?:-[a-z0-9_-]+)?\.zip$/', $base ) ) {
				return '';
			}
		} elseif ( ! preg_match( '/^esg-db-\d{8}-\d{6}(?:-[a-z0-9_-]+)?\.sql\.gz$/', $base ) ) {
			return '';
		}

		$dir      = self::get_backup_dir();
		$full     = wp_normalize_path( $dir . '/' . $base );
		$real_dir = realpath( $dir );
		if ( ! $real_dir ) {
			return '';
		}
		$real_dir = wp_normalize_path( $real_dir );
		if ( file_exists( $full ) ) {
			$real_file = realpath( $full );
			if ( ! $real_file ) {
				return '';
			}
			$real_file = wp_normalize_path( $real_file );
			return ( 0 === strpos( $real_file, $real_dir . '/' ) ) ? $real_file : '';
		}
		return ( 0 === strpos( $full, $real_dir . '/' ) ) ? $full : '';
	}

	/**
	 * Export all WordPress database tables into compressed `.sql.gz` + `.meta.json` (+ optional custom code `.zip`).
	 *
	 * @return array{ok:bool,filename?:string,zip_file?:string,tables?:int,rows?:int,gz_bytes?:int,sql_sha256?:string,error?:string}
	 */
	public static function create_backup( string $note = '', bool $include_code_zip = false ): array {
		global $wpdb;

		if ( ! function_exists( 'gzopen' ) ) {
			return [ 'ok' => false, 'error' => 'Máy chủ PHP chưa bật tiện ích zlib (gzopen).' ];
		}

		@set_time_limit( 180 );
		$dir   = self::get_backup_dir();
		$stamp = gmdate( 'Ymd-His' );
		$slug  = sanitize_title( $note );
		$slug  = $slug ? '-' . substr( $slug, 0, 24 ) : '';
		$base  = 'esg-db-' . $stamp . $slug;
		$file  = $base . '.sql.gz';
		$path  = $dir . '/' . $file;

		$suffix = 1;
		while ( file_exists( $path ) && $suffix < 50 ) {
			$base = 'esg-db-' . $stamp . $slug . '-' . $suffix;
			$file = $base . '.sql.gz';
			$path = $dir . '/' . $file;
			++$suffix;
		}

		$gz = @gzopen( $path, 'wb9' );
		if ( ! $gz ) {
			return [ 'ok' => false, 'error' => 'Không thể mở tệp sao lưu để ghi: ' . $file ];
		}

		$sql_hash = hash_init( 'sha256' );
		$write    = static function ( string $chunk ) use ( $gz, $sql_hash ): void {
			gzwrite( $gz, $chunk );
			hash_update( $sql_hash, $chunk );
		};

		$write(
			"-- ESG Community Database Backup\n"
			. '-- Generated UTC: ' . gmdate( 'c' ) . "\n"
			. '-- Site URL: ' . get_site_url() . "\n"
			. '-- Table Prefix: ' . $wpdb->prefix . "\n\n"
			. "SET NAMES utf8mb4;\n"
			. "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n"
			. "SET FOREIGN_KEY_CHECKS = 0;\n"
			. "SET AUTOCOMMIT = 0;\n\n"
		);

		$tables = $wpdb->get_col( 'SHOW TABLES' );
		if ( empty( $tables ) ) {
			gzclose( $gz );
			@unlink( $path );
			return [ 'ok' => false, 'error' => 'Không đọc được danh sách bảng cơ sở dữ liệu.' ];
		}

		$table_count = 0;
		$row_total   = 0;
		$chunk_size  = 200;

		foreach ( $tables as $table ) {
			$table_ident = '`' . str_replace( '`', '``', (string) $table ) . '`';
			$create_row  = $wpdb->get_row( "SHOW CREATE TABLE {$table_ident}", ARRAY_N );
			if ( empty( $create_row[1] ) ) {
				continue;
			}

			++$table_count;
			$write( "\n-- Table structure for {$table_ident}\n" );
			$write( "DROP TABLE IF EXISTS {$table_ident};\n" );
			$write( rtrim( (string) $create_row[1], ";\r\n" ) . ";\n\n" );

			$offset = 0;
			while ( true ) {
				$rows = $wpdb->get_results(
					"SELECT * FROM {$table_ident} LIMIT {$chunk_size} OFFSET {$offset}",
					ARRAY_A
				);
				if ( empty( $rows ) ) {
					break;
				}

				$cols       = array_keys( $rows[0] );
				$col_idents = implode(
					',',
					array_map( static fn( $c ) => '`' . str_replace( '`', '``', (string) $c ) . '`', $cols )
				);

				$values_sql = [];
				foreach ( $rows as $row ) {
					$vals = [];
					foreach ( $cols as $c ) {
						$v = $row[ $c ];
						if ( null === $v ) {
							$vals[] = 'NULL';
						} elseif ( is_int( $v ) || is_float( $v ) ) {
							$vals[] = (string) $v;
						} else {
							// Remove WP placeholder hashes that $wpdb->_real_escape() substitutes for literal '%'.
							$vals[] = "'" . $wpdb->remove_placeholder_escape( $wpdb->_real_escape( (string) $v ) ) . "'";
						}
					}
					$values_sql[] = '(' . implode( ',', $vals ) . ')';
					++$row_total;
				}

				$write( "INSERT INTO {$table_ident} ({$col_idents}) VALUES\n" . implode( ",\n", $values_sql ) . ";\n" );

				if ( count( $rows ) < $chunk_size ) {
					break;
				}
				$offset += $chunk_size;
			}
		}

		$write( "\nCOMMIT;\nSET FOREIGN_KEY_CHECKS = 1;\nSET AUTOCOMMIT = 1;\n" . self::FOOTER_MARKER . "\n" );
		gzclose( $gz );

		$sql_sha256 = hash_final( $sql_hash );
		clearstatcache( true, $path );
		$gz_bytes  = (int) @filesize( $path );
		$gz_sha256 = (string) @hash_file( 'sha256', $path );

		$zip_file    = '';
		$zip_sha256  = '';
		$zip_skipped = 0;
		$warnings    = [];
		if ( $include_code_zip ) {
			if ( ! class_exists( 'ZipArchive' ) ) {
				$warnings[] = 'Máy chủ PHP chưa bật tiện ích ZipArchive nên không thể tạo ZIP mã nguồn.';
			} else {
				$zip_res = self::create_custom_code_zip( $dir, 'esg-code-' . substr( $base, 7 ) . '.zip' );
				if ( ! empty( $zip_res['ok'] ) ) {
					$zip_file    = (string) $zip_res['zip_file'];
					$zip_sha256  = (string) $zip_res['zip_sha256'];
					$zip_skipped = (int) ( $zip_res['skipped'] ?? 0 );
				} else {
					$warnings[] = 'Không thể tạo ZIP mã nguồn: ' . (string) ( $zip_res['error'] ?? 'lỗi không xác định' );
				}
			}
		}
		if ( $zip_skipped > 0 ) {
			$warnings[] = sprintf( 'Bỏ qua %d tệp không thêm được vào ZIP mã nguồn.', $zip_skipped );
		}

		$user = wp_get_current_user();
		$meta = [
			'version'      => '1.0',
			'filename'     => $file,
			'created_at'   => gmdate( 'c' ),
			'site_url'     => get_site_url(),
			'home_url'     => get_home_url(),
			'table_prefix' => $wpdb->prefix,
			'tables'       => $table_count,
			'rows'         => $row_total,
			'gz_bytes'     => $gz_bytes,
			'gz_sha256'    => $gz_sha256,
			'sql_sha256'   => $sql_sha256,
			'zip_file'     => $zip_file,
			'zip_sha256'   => $zip_sha256,
			'warnings'     => $warnings,
			'note'         => sanitize_text_field( $note ),
			'created_by'   => ( $user && $user->exists() ) ? $user->user_login : 'cli',
		];

		@file_put_contents(
			$dir . '/' . $base . '.meta.json',
			wp_json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
		);

		$event_msg = sprintf( 'Đã sao lưu %d bảng (%d dòng), SHA-256: %s', $table_count, $row_total, substr( $sql_sha256, 0, 12 ) );
		if ( ! empty( $warnings ) ) {
			$event_msg .= ' | Cảnh báo: ' . implode( ' ', $warnings );
		}
		self::record_event( 'create', $file, true, $event_msg );

		return [
			'ok'         => true,
			'filename'   => $file,
			'zip_file'   => $zip_file,
			'tables'     => $table_count,
			'rows'       => $row_total,
			'gz_bytes'   => $gz_bytes,
			'sql_sha256' => $sql_sha256,
			'warnings'   => $warnings,
		];
	}

	/**
	 * Zip custom code directories (child theme, custom plugin, mu-plugins) excluding logs/secrets.
	 *
	 * @return array{ok:bool,zip_file?:string,zip_sha256?:string,skipped?:int,error?:string}
	 */
	private static function create_custom_code_zip( string $dir, string $zip_name ): array {
		$zip_path = $dir . '/' . $zip_name;
		$zip      = new ZipArchive();
		$opened   = $zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		if ( true !== $opened ) {
			return [ 'ok' => false, 'error' => 'Không mở được tệp ZIP để ghi (mã lỗi: ' . (string) $opened . ').' ];
		}

		$targets = [
			'themes/blocksy-child'       => WP_CONTENT_DIR . '/themes/blocksy-child',
			'plugins/esg-rubric-suite'   => WP_CONTENT_DIR . '/plugins/esg-rubric-suite',
			'mu-plugins'                 => WP_CONTENT_DIR . '/mu-plugins',
		];

		$added   = 0;
		$skipped = 0;
		foreach ( $targets as $prefix => $root ) {
			if ( ! is_dir( $root ) ) {
				continue;
			}
			$it = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS )
			);
			foreach ( $it as $file ) {
				if ( ! $file->isFile() ) {
					continue;
				}
				$rel = ltrim( str_replace( [ $root, '\\' ], [ '', '/' ], $file->getPathname() ), '/' );
				if ( preg_match( '/\.(log|sql|bak|tmp|env)$/i', $rel ) || preg_match( '/^local-by-flywheel-.*\.php$/i', basename( $rel ) ) ) {
					continue;
				}
				$src = $file->getPathname();
				if ( ! is_readable( $src ) || ! $zip->addFile( $src, $prefix . '/' . $rel ) ) {
					++$skipped;
					continue;
				}
				++$added;
			}
		}

		if ( $added < 1 ) {
			$zip->close();
			@unlink( $zip_path );
			return [ 'ok' => false, 'error' => 'Không có tệp mã nguồn nào được thêm vào ZIP.' ];
		}

		if ( true !== $zip->close() ) {
			@unlink( $zip_path );
			return [ 'ok' => false, 'error' => 'Không ghi hoàn tất được tệp ZIP mã nguồn (ZipArchive::close thất bại).' ];
		}

		clearstatcache( true, $zip_path );
		if ( ! file_exists( $zip_path ) || (int) @filesize( $zip_path ) < 1 ) {
			return [ 'ok' => false, 'error' => 'Tệp ZIP mã nguồn không tồn tại hoặc rỗng sau khi ghi.' ];
		}
		return [
			'ok'         => true,
			'zip_file'   => $zip_name,
			'zip_sha256' => (string) @hash_file( 'sha256', $zip_path ),
			'skipped'    => $skipped,
		];
	}

	/**
	 * Verify SHA-256 checksums, gzip stream readability, DDL structure and completion marker.
	 *
	 * @return array{valid:bool,errors:array<int,string>,tables:int,sql_bytes:int,sql_sha256:string,gz_sha256:string,meta:array<string,mixed>}
	 */
	public static function verify_backup( string $filename ): array {
		$path = self::resolve_safe_path( $filename, 'sql.gz' );
		if ( ! $path || ! is_file( $path ) ) {
			return [
				'valid'      => false,
				'errors'     => [ 'Không tìm thấy tệp sao lưu hợp lệ.' ],
				'tables'     => 0,
				'sql_bytes'  => 0,
				'sql_sha256' => '',
				'gz_sha256'  => '',
				'meta'       => [],
			];
		}

		$meta_path = preg_replace( '/\.sql\.gz$/', '.meta.json', $path );
		$meta      = [];
		if ( $meta_path && is_file( $meta_path ) ) {
			$decoded = json_decode( (string) @file_get_contents( $meta_path ), true );
			if ( is_array( $decoded ) ) {
				$meta = $decoded;
			}
		}

		$errors    = [];
		$gz_sha256 = (string) @hash_file( 'sha256', $path );
		if ( ! empty( $meta['gz_sha256'] ) && ! hash_equals( (string) $meta['gz_sha256'], $gz_sha256 ) ) {
			$errors[] = 'Checksum SHA-256 của tệp nén .sql.gz không khớp.';
		}

		$gz = @gzopen( $path, 'rb' );
		if ( ! $gz ) {
			$errors[] = 'Không giải nén được luồng gzip.';
			return [
				'valid'      => false,
				'errors'     => $errors,
				'tables'     => 0,
				'sql_bytes'  => 0,
				'sql_sha256' => '',
				'gz_sha256'  => $gz_sha256,
				'meta'       => $meta,
			];
		}

		$hash_ctx  = hash_init( 'sha256' );
		$sql_bytes = 0;
		$tail      = '';
		$tables    = 0;

		while ( ! gzeof( $gz ) ) {
			$chunk = gzread( $gz, 65536 );
			if ( false === $chunk ) {
				$errors[] = 'Lỗi đọc dữ liệu giải nén.';
				break;
			}
			if ( '' === $chunk ) {
				continue;
			}
			hash_update( $hash_ctx, $chunk );
			$sql_bytes += strlen( $chunk );
			$tables    += substr_count( $chunk, 'CREATE TABLE `' );
			$tail       = substr( $tail . $chunk, -256 );
		}
		gzclose( $gz );

		$sql_sha256 = hash_final( $hash_ctx );

		if ( $sql_bytes < 128 || $tables < 1 ) {
			$errors[] = 'Bản sao lưu không chứa cấu trúc bảng SQL hợp lệ.';
		}
		if ( false === strpos( $tail, self::FOOTER_MARKER ) ) {
			$errors[] = 'Thiếu dấu kết thúc toàn vẹn (' . self::FOOTER_MARKER . ').';
		}
		if ( ! empty( $meta['sql_sha256'] ) && ! hash_equals( (string) $meta['sql_sha256'], $sql_sha256 ) ) {
			$errors[] = 'Checksum SHA-256 của dữ liệu SQL giải nén không khớp.';
		}
		if ( ! empty( $meta['zip_file'] ) && ! empty( $meta['zip_sha256'] ) ) {
			$zpath = self::resolve_safe_path( (string) $meta['zip_file'], 'zip' );
			if ( ! $zpath || ! is_file( $zpath ) ) {
				$errors[] = 'Thiếu tệp ZIP mã nguồn đi kèm.';
			} elseif ( ! hash_equals( (string) $meta['zip_sha256'], (string) @hash_file( 'sha256', $zpath ) ) ) {
				$errors[] = 'Checksum SHA-256 của tệp ZIP mã nguồn không khớp.';
			}
		}

		return [
			'valid'      => empty( $errors ),
			'errors'     => $errors,
			'tables'     => $tables,
			'sql_bytes'  => $sql_bytes,
			'sql_sha256' => $sql_sha256,
			'gz_sha256'  => $gz_sha256,
			'meta'       => $meta,
		];
	}

	/**
	 * Verify integrity, optionally snapshot current DB, and restore SQL statements cleanly.
	 *
	 * @return array{ok:bool,statements?:int,safety_backup?:string,error?:string}
	 */
	public static function restore_backup( string $filename, bool $create_safety_snapshot = true ): array {
		global $wpdb;

		@set_time_limit( 300 );
		$check = self::verify_backup( $filename );
		if ( empty( $check['valid'] ) ) {
			return [
				'ok'    => false,
				'error' => 'Kiểm tra toàn vẹn thất bại: ' . implode( ' ', $check['errors'] ),
			];
		}

		$safety_file = '';
		if ( $create_safety_snapshot ) {
			$snap = self::create_backup( 'pre-restore' );
			if ( empty( $snap['ok'] ) ) {
				return [
					'ok'    => false,
					'error' => 'Không tạo được bản chụp an toàn trước khi khôi phục: ' . ( $snap['error'] ?? '' ),
				];
			}
			$safety_file = (string) ( $snap['filename'] ?? '' );
		}

		$path = self::resolve_safe_path( $filename, 'sql.gz' );
		$gz   = @gzopen( $path, 'rb' );
		if ( ! $gz ) {
			return [ 'ok' => false, 'error' => 'Không mở được tệp nén để khôi phục.' ];
		}

		$sql = '';
		while ( ! gzeof( $gz ) ) {
			$chunk = gzread( $gz, 65536 );
			if ( false === $chunk ) {
				gzclose( $gz );
				return [ 'ok' => false, 'error' => 'Lỗi giải nén dữ liệu khi khôi phục.' ];
			}
			$sql .= $chunk;
		}
		gzclose( $gz );

		$statements = self::split_sql_statements( $sql );
		if ( empty( $statements ) ) {
			return [ 'ok' => false, 'error' => 'Không có câu lệnh SQL hợp lệ để thực thi.' ];
		}

		$dbh = $wpdb->dbh;
		if ( ! ( $dbh instanceof mysqli ) ) {
			return [ 'ok' => false, 'error' => 'Kết nối MySQLi không khả dụng để khôi phục.' ];
		}

		$executed = 0;
		mysqli_query( $dbh, 'SET FOREIGN_KEY_CHECKS = 0' );
		foreach ( $statements as $stmt ) {
			if ( '' === $stmt ) {
				continue;
			}
			if ( false === mysqli_query( $dbh, $stmt ) ) {
				$err = mysqli_error( $dbh );
				mysqli_query( $dbh, 'SET FOREIGN_KEY_CHECKS = 1' );
				return [
					'ok'            => false,
					'safety_backup' => $safety_file,
					'error'         => sprintf( 'Lỗi SQL tại câu lệnh #%d: %s', $executed + 1, $err ),
				];
			}
			++$executed;
		}
		mysqli_query( $dbh, 'SET FOREIGN_KEY_CHECKS = 1' );
		wp_cache_flush();

		self::record_event( 'restore', $filename, true, sprintf( 'Đã khôi phục %d câu lệnh SQL (tệp an toàn: %s)', $executed, $safety_file ?: 'không' ) );

		return [
			'ok'            => true,
			'statements'    => $executed,
			'safety_backup' => $safety_file,
		];
	}

	/**
	 * Quote/comment-aware SQL statement splitter.
	 *
	 * @return array<int,string>
	 */
	private static function split_sql_statements( string $sql ): array {
		$statements = [];
		$len        = strlen( $sql );
		$buf        = '';
		$in_single  = false;
		$in_double  = false;
		$in_bt      = false;
		$escaped    = false;

		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $sql[ $i ];

			if ( $escaped ) {
				$buf    .= $ch;
				$escaped = false;
				continue;
			}

			if ( ( $in_single || $in_double ) && '\\' === $ch ) {
				$buf    .= $ch;
				$escaped = true;
				continue;
			}

			if ( ! $in_single && ! $in_double && ! $in_bt ) {
				// Skip single-line `--` comments
				if ( '-' === $ch && $i + 1 < $len && '-' === $sql[ $i + 1 ] ) {
					$nl = strpos( $sql, "\n", $i );
					if ( false === $nl ) {
						break;
					}
					$i = $nl;
					continue;
				}
				// Skip `/* ... */` block comments except MySQL conditional `/*!`
				if ( '/' === $ch && $i + 1 < $len && '*' === $sql[ $i + 1 ] && ( $i + 2 >= $len || '!' !== $sql[ $i + 2 ] ) ) {
					$end = strpos( $sql, '*/', $i + 2 );
					if ( false === $end ) {
						break;
					}
					$i = $end + 1;
					continue;
				}
			}

			if ( "'" === $ch && ! $in_double && ! $in_bt ) {
				$in_single = ! $in_single;
			} elseif ( '"' === $ch && ! $in_single && ! $in_bt ) {
				$in_double = ! $in_double;
			} elseif ( '`' === $ch && ! $in_single && ! $in_double ) {
				$in_bt = ! $in_bt;
			} elseif ( ';' === $ch && ! $in_single && ! $in_double && ! $in_bt ) {
				$trimmed = trim( $buf );
				if ( '' !== $trimmed ) {
					$statements[] = $trimmed;
				}
				$buf = '';
				continue;
			}

			$buf .= $ch;
		}

		$trimmed = trim( $buf );
		if ( '' !== $trimmed ) {
			$statements[] = $trimmed;
		}
		return $statements;
	}

	/**
	 * List existing backups sorted newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function list_backups(): array {
		$dir   = self::get_backup_dir();
		$files = glob( $dir . '/esg-db-*.sql.gz' );
		if ( ! $files ) {
			return [];
		}

		rsort( $files );
		$items = [];
		foreach ( $files as $path ) {
			$base      = basename( $path );
			$meta_file = preg_replace( '/\.sql\.gz$/', '.meta.json', $path );
			$meta      = [];
			if ( $meta_file && is_file( $meta_file ) ) {
				$decoded = json_decode( (string) @file_get_contents( $meta_file ), true );
				if ( is_array( $decoded ) ) {
					$meta = $decoded;
				}
			}
			$items[] = [
				'filename'   => $base,
				'created_at' => (string) ( $meta['created_at'] ?? gmdate( 'c', (int) filemtime( $path ) ) ),
				'gz_bytes'   => (int) @filesize( $path ),
				'tables'     => (int) ( $meta['tables'] ?? 0 ),
				'rows'       => (int) ( $meta['rows'] ?? 0 ),
				'sql_sha256' => (string) ( $meta['sql_sha256'] ?? '' ),
				'zip_file'   => (string) ( $meta['zip_file'] ?? '' ),
				'note'       => (string) ( $meta['note'] ?? '' ),
			];
		}
		return $items;
	}

	private static function record_event( string $type, string $file, bool $ok, string $message ): void {
		update_option(
			self::LAST_EVENT_OPT,
			[
				'type'    => $type,
				'file'    => $file,
				'ok'      => $ok,
				'message' => $message,
				'at'      => gmdate( 'c' ),
			],
			false
		);
	}

	private static function admin_redirect( string $status, string $message ): void {
		$url = add_query_arg(
			[
				'page'           => 'esg-rubric-suite',
				'esg_bk_status'  => $status,
				'esg_bk_message' => rawurlencode( $message ),
			],
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	public static function handle_create(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_admin_referer( self::ACTION_CREATE );

		$note        = isset( $_POST['backup_note'] ) ? sanitize_text_field( wp_unslash( $_POST['backup_note'] ) ) : 'manual';
		$include_zip = ! empty( $_POST['include_code_zip'] );
		$res         = self::create_backup( $note, $include_zip );

		if ( empty( $res['ok'] ) ) {
			self::admin_redirect( 'error', (string) ( $res['error'] ?? 'Sao lưu thất bại.' ) );
		}

		$msg = sprintf(
			'Tạo bản sao lưu %s thành công (%d bảng, %d dòng, SHA-256: %s...).',
			$res['filename'],
			$res['tables'],
			$res['rows'],
			substr( (string) $res['sql_sha256'], 0, 12 )
		);
		if ( ! empty( $res['zip_file'] ) ) {
			$msg .= ' Kèm ZIP mã nguồn: ' . $res['zip_file'] . '.';
		}
		$warnings = isset( $res['warnings'] ) && is_array( $res['warnings'] ) ? $res['warnings'] : [];
		if ( ! empty( $warnings ) ) {
			self::admin_redirect( 'warning', $msg . ' CẢNH BÁO: ' . implode( ' ', $warnings ) );
		}
		self::admin_redirect( 'success', $msg );
	}

	public static function handle_verify(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		$file = isset( $_POST['backup_file'] ) ? sanitize_text_field( wp_unslash( $_POST['backup_file'] ) ) : '';
		check_admin_referer( self::ACTION_VERIFY . ':' . $file );

		$res = self::verify_backup( $file );
		if ( empty( $res['valid'] ) ) {
			self::admin_redirect( 'error', 'Kiểm tra thất bại (' . $file . '): ' . implode( ' ', $res['errors'] ) );
		}

		self::admin_redirect(
			'success',
			sprintf(
				'Toàn vẹn hợp lệ (%s): %d bảng, %s SQL, SHA-256 %s...',
				$file,
				$res['tables'],
				size_format( $res['sql_bytes'] ),
				substr( $res['sql_sha256'], 0, 12 )
			)
		);
	}

	public static function handle_restore(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		$file = isset( $_POST['backup_file'] ) ? sanitize_text_field( wp_unslash( $_POST['backup_file'] ) ) : '';
		check_admin_referer( self::ACTION_RESTORE . ':' . $file );

		$res = self::restore_backup( $file, true );
		if ( empty( $res['ok'] ) ) {
			self::admin_redirect( 'error', (string) ( $res['error'] ?? 'Khôi phục thất bại.' ) );
		}

		self::admin_redirect(
			'success',
			sprintf(
				'Khôi phục thành công %d câu lệnh SQL từ %s (đã tạo bản chụp an toàn %s trước khi ghi đè).',
				$res['statements'],
				$file,
				$res['safety_backup']
			)
		);
	}

	public static function handle_download(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		$file = isset( $_GET['backup_file'] ) ? sanitize_text_field( wp_unslash( $_GET['backup_file'] ) ) : '';
		$kind = isset( $_GET['kind'] ) && 'zip' === $_GET['kind'] ? 'zip' : 'sql.gz';
		check_admin_referer( self::ACTION_DOWNLOAD . ':' . $file );

		$path = self::resolve_safe_path( $file, $kind );
		if ( ! $path || ! is_file( $path ) ) {
			wp_die( 'Tệp sao lưu không tồn tại.', 404 );
		}

		header( 'Content-Description: File Transfer' );
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . basename( $path ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path );
		exit;
	}

	public static function handle_delete(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		$file = isset( $_POST['backup_file'] ) ? sanitize_text_field( wp_unslash( $_POST['backup_file'] ) ) : '';
		check_admin_referer( self::ACTION_DELETE . ':' . $file );

		$path = self::resolve_safe_path( $file, 'sql.gz' );
		if ( $path && is_file( $path ) ) {
			$meta_file = preg_replace( '/\.sql\.gz$/', '.meta.json', $path );
			if ( $meta_file && is_file( $meta_file ) ) {
				$decoded = json_decode( (string) @file_get_contents( $meta_file ), true );
				if ( is_array( $decoded ) && ! empty( $decoded['zip_file'] ) ) {
					$zpath = self::resolve_safe_path( (string) $decoded['zip_file'], 'zip' );
					if ( $zpath && is_file( $zpath ) ) {
						@unlink( $zpath );
					}
				}
				@unlink( $meta_file );
			}
			@unlink( $path );
			self::admin_redirect( 'success', 'Đã xóa bản sao lưu ' . $file . '.' );
		}
		self::admin_redirect( 'error', 'Không tìm thấy bản sao lưu để xóa.' );
	}

	public static function render_admin_panel(): void {
		$dir     = self::get_backup_dir();
		$backups = self::list_backups();

		if ( isset( $_GET['esg_bk_status'], $_GET['esg_bk_message'] ) ) {
			$st  = sanitize_key( wp_unslash( $_GET['esg_bk_status'] ) );
			$msg = sanitize_text_field( rawurldecode( wp_unslash( $_GET['esg_bk_message'] ) ) );
			$cls = 'success' === $st ? 'notice notice-success' : ( 'warning' === $st ? 'notice notice-warning' : 'notice notice-error' );
			echo '<div class="' . esc_attr( $cls ) . ' is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
		?>
		<hr style="margin:28px 0">
		<h2>Sao lưu &amp; Khôi phục CSDL (Backup &amp; Restore)</h2>
		<p>Thư mục lưu trữ (ngoài Git &amp; ngoài public webroot): <code><?php echo esc_html( $dir ); ?></code></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin:14px 0 20px">
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_CREATE ); ?>">
			<?php wp_nonce_field( self::ACTION_CREATE ); ?>
			<label>
				Ghi chú:
				<input type="text" name="backup_note" value="manual" class="regular-text" style="width:180px">
			</label>
			<label>
				<input type="checkbox" name="include_code_zip" value="1">
				Kèm ZIP mã nguồn tùy biến (`blocksy-child`, `esg-rubric-suite`, `mu-plugins`)
			</label>
			<button type="submit" class="button button-primary">Tạo bản sao lưu ngay</button>
		</form>

		<?php if ( empty( $backups ) ) : ?>
			<p><em>Chưa có bản sao lưu nào trong <code>backups/esg-db/</code>.</em></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:1080px">
				<thead>
					<tr>
						<th>Tệp sao lưu (.sql.gz)</th>
						<th>Thời gian (UTC)</th>
						<th>Dung lượng</th>
						<th>Bảng / Dòng</th>
						<th>SHA-256 (SQL)</th>
						<th>Thao tác</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $backups as $b ) : ?>
						<?php $fn = (string) $b['filename']; ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $fn ); ?></strong>
								<?php if ( ! empty( $b['note'] ) ) : ?>
									<br><small>Ghi chú: <?php echo esc_html( $b['note'] ); ?></small>
								<?php endif; ?>
								<?php if ( ! empty( $b['zip_file'] ) ) : ?>
									<br><small>ZIP: <?php echo esc_html( $b['zip_file'] ); ?></small>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $b['created_at'] ); ?></td>
							<td><?php echo esc_html( size_format( (int) $b['gz_bytes'] ) ); ?></td>
							<td><?php echo esc_html( (int) $b['tables'] . ' / ' . (int) $b['rows'] ); ?></td>
							<td><code><?php echo esc_html( $b['sql_sha256'] ? substr( $b['sql_sha256'], 0, 14 ) . '...' : 'N/A' ); ?></code></td>
							<td style="display:flex;flex-wrap:wrap;gap:6px">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
									<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_VERIFY ); ?>">
									<input type="hidden" name="backup_file" value="<?php echo esc_attr( $fn ); ?>">
									<?php wp_nonce_field( self::ACTION_VERIFY . ':' . $fn ); ?>
									<button type="submit" class="button button-small">Kiểm tra</button>
								</form>
								<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => self::ACTION_DOWNLOAD, 'backup_file' => $fn ], admin_url( 'admin-post.php' ) ), self::ACTION_DOWNLOAD . ':' . $fn ) ); ?>">Tải SQL.GZ</a>
								<?php if ( ! empty( $b['zip_file'] ) ) : ?>
									<a class="button button-small" href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => self::ACTION_DOWNLOAD, 'kind' => 'zip', 'backup_file' => $b['zip_file'] ], admin_url( 'admin-post.php' ) ), self::ACTION_DOWNLOAD . ':' . $b['zip_file'] ) ); ?>">Tải ZIP</a>
								<?php endif; ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('Xác nhận khôi phục CSDL từ bản sao lưu này? Hệ thống sẽ tự tạo 1 bản chụp an toàn trước khi ghi đè.');">
									<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_RESTORE ); ?>">
									<input type="hidden" name="backup_file" value="<?php echo esc_attr( $fn ); ?>">
									<?php wp_nonce_field( self::ACTION_RESTORE . ':' . $fn ); ?>
									<button type="submit" class="button button-small button-secondary">Khôi phục</button>
								</form>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return confirm('Xóa vĩnh viễn bản sao lưu này?');">
									<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_DELETE ); ?>">
									<input type="hidden" name="backup_file" value="<?php echo esc_attr( $fn ); ?>">
									<?php wp_nonce_field( self::ACTION_DELETE . ':' . $fn ); ?>
									<button type="submit" class="button button-small button-link-delete">Xóa</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}
}
