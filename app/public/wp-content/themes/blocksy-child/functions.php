<?php
/**
 * ESG Community Child Theme Functions
 *
 * Ke thua theme cha Blocksy, nap CSS/JS theo dung thu tu phan tang (3-layer design tokens),
 * su dung filemtime() chong cache cu, defer JS va bat tinh nang bai viet lien quan mac dinh.
 *
 * @package ESG_Community_Child
 */

defined( 'ABSPATH' ) || exit;

/**
 * 1. Dang ky Theme Supports chuan WordPress (C11: giai thich tung tinh nang).
 */
add_action( 'after_setup_theme', static function (): void {
	// Tu dong quan ly the <title> chuan SEO boi WordPress / SEO plugin.
	add_theme_support( 'title-tag' );

	// Bat anh dai dien (Featured Image) cho bai viet va trang.
	add_theme_support( 'post-thumbnails' );

	// Ho tro video/iframe nhung co kha nang co gian responsive.
	add_theme_support( 'responsive-embeds' );

	// Ho tro tuy bien Logo thuong hieu trong Customizer.
	add_theme_support(
		'custom-logo',
		[
			'height'      => 128,
			'width'       => 128,
			'flex-height' => true,
			'flex-width'  => true,
		]
	);
} );

/**
 * 2. Nap CSS & JS cho Child Theme voi filemtime() va defer strategy (Toi uu PageSpeed B9).
 */
add_action( 'wp_enqueue_scripts', static function (): void {
	$child_dir  = get_stylesheet_directory();
	$child_uri  = get_stylesheet_directory_uri();
	$parent_ver = wp_get_theme( get_template() )->get( 'Version' ) ?: '1.0.0';

	// Nap style.css cua theme cha Blocksy.
	wp_enqueue_style(
		'blocksy-parent-style',
		get_template_directory_uri() . '/style.css',
		[],
		$parent_ver
	);

	// Dam bao CSS child theme nap sau stylesheet chinh cua Blocksy (ct-main-styles).
	$token_deps = wp_style_is( 'ct-main-styles', 'registered' )
		? [ 'blocksy-parent-style', 'ct-main-styles' ]
		: [ 'blocksy-parent-style' ];

	// Tang 1-3 Design Tokens (:root primitives, Blocksy palette mapping, --esg-* tokens).
	$tokens_path = $child_dir . '/assets/css/design-tokens.css';
	if ( file_exists( $tokens_path ) ) {
		wp_enqueue_style(
			'esg-design-tokens',
			$child_uri . '/assets/css/design-tokens.css',
			$token_deps,
			(string) filemtime( $tokens_path )
		);
	}

	// CSS sua loi UI/UX, touch target >= 44px, contrast WCAG AA, related posts, social dock.
	$ui_css_path = $child_dir . '/assets/css/esg-ui.css';
	if ( file_exists( $ui_css_path ) ) {
		wp_enqueue_style(
			'esg-child-ui',
			$child_uri . '/assets/css/esg-ui.css',
			file_exists( $tokens_path ) ? [ 'esg-design-tokens' ] : $token_deps,
			(string) filemtime( $ui_css_path )
		);
	}

	// Child theme style.css (de sinh vien co the override nhanh trong <10 phut khi bao ve C12).
	$child_style_path = $child_dir . '/style.css';
	if ( file_exists( $child_style_path ) ) {
		wp_enqueue_style(
			'esg-child-style',
			get_stylesheet_uri(),
			file_exists( $ui_css_path ) ? [ 'esg-child-ui' ] : $token_deps,
			(string) filemtime( $child_style_path )
		);
	}

	// Desktop layout uses the available screen width while keeping mobile styles unchanged.
	$desktop_layout_path = $child_dir . '/assets/css/esg-desktop-layout.css';
	if ( file_exists( $desktop_layout_path ) ) {
		wp_enqueue_style(
			'esg-desktop-layout',
			$child_uri . '/assets/css/esg-desktop-layout.css',
			file_exists( $child_style_path ) ? [ 'esg-child-style' ] : $token_deps,
			(string) filemtime( $desktop_layout_path )
		);
	}

	$footer_layout_path = $child_dir . '/assets/css/esg-footer-layout.css';
	if ( file_exists( $footer_layout_path ) ) {
		wp_enqueue_style(
			'esg-footer-layout',
			$child_uri . '/assets/css/esg-footer-layout.css',
			file_exists( $desktop_layout_path ) ? [ 'esg-desktop-layout' ] : $token_deps,
			(string) filemtime( $footer_layout_path )
		);
	}

	$home_sections_path = $child_dir . '/assets/css/esg-home-sections.css';
	if ( is_front_page() && file_exists( $home_sections_path ) ) {
		wp_enqueue_style(
			'esg-home-sections',
			$child_uri . '/assets/css/esg-home-sections.css',
			file_exists( $footer_layout_path ) ? [ 'esg-footer-layout' ] : [ 'esg-desktop-layout' ],
			(string) filemtime( $home_sections_path )
		);
	}

	// JS tuong tac A11y (modal Escape/focus-trap/return, keyboard tabs) nap voi strategy defer.
	$ui_js_path = $child_dir . '/assets/js/esg-ui.js';
	if ( file_exists( $ui_js_path ) ) {
		wp_enqueue_script(
			'esg-child-ui-js',
			$child_uri . '/assets/js/esg-ui.js',
			[],
			(string) filemtime( $ui_js_path ),
			[
				'in_footer' => true,
				'strategy'  => 'defer',
			]
		);
	}
}, 25 );

/**
 * 3. Bat tinh nang Bai viet lien quan (Related Posts) mac dinh cua Blocksy khi khong bi trung lap (A2).
 *    Neu ESG_Community_Core::enhance_single_post_prose() da render .esg-related-posts trong the_content,
 *    tat .ct-related-posts cua Blocksy de tranh hien thi 2 khoi Bai viet lien quan lien tiep.
 */
add_filter( 'theme_mod_single_blog_post_has_related_posts', static function ( $value ) {
	if (
		class_exists( 'ESG_Community_Core' )
		&& false !== has_filter( 'the_content', [ 'ESG_Community_Core', 'enhance_single_post_prose' ] )
	) {
		return 'no';
	}

	$mods = get_theme_mods();
	if ( ! is_array( $mods ) || ! array_key_exists( 'single_blog_post_has_related_posts', $mods ) ) {
		return 'yes';
	}
	return $value;
} );

add_filter( 'theme_mod_single_blog_post_related_label', static function ( $value ) {
	$mods = get_theme_mods();
	if ( ! is_array( $mods ) || ! array_key_exists( 'single_blog_post_related_label', $mods ) ) {
		return __( 'Bài viết liên quan', 'esg-community-child' );
	}
	return $value;
} );

/**
 * 4. Them thuoc tinh defer cho cac JS khong thiet yeu nham giam render-blocking tren Mobile (B9).
 */
add_filter( 'script_loader_tag', static function ( string $tag, string $handle, string $src ): string {
	if ( is_admin() ) {
		return $tag;
	}
	$defer_handles = [
		'ct-scripts',
		'sourcebuster-js',
		'wc-order-attribution',
		'esg-checkout-flow-js',
	];
	if ( in_array( $handle, $defer_handles, true ) && false === strpos( $tag, ' defer' ) && false === strpos( $tag, ' async' ) ) {
		return str_replace( ' src=', ' defer src=', $tag );
	}
	return $tag;
}, 20, 3 );

/* Keep the three ESG pillars inline and highlight key homepage phrases in purple. */
add_filter( 'the_content', static function ( string $content ): string {
	if ( ! is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	if ( str_contains( $content, 'mo-hinh-esg' ) ) {
		$updated = preg_replace_callback(
			'~(<section\b[^>]*\bid=["\']mo-hinh-esg["\'][^>]*>)(.*?)(</section>)~is',
			static function ( array $section ): string {
				$body = preg_replace_callback(
					'~(<h2\b[^>]*>)(.*?)(</h2>)~is',
					static function ( array $heading ): string {
						if ( ! str_contains( $heading[2], 'Ba Trụ Cột' ) ) {
							return $heading[0];
						}
						return $heading[1] . '<span class="esg-pillars-title-intro">Ba trụ cột </span>'
							. '<span class="esg-pillars-title-line esg-accent-purple">Môi Trường · Xã Hội · Quản Trị</span>' . $heading[3];
					},
					$section[2],
					1
				);
				return $section[1] . ( $body ?? $section[2] ) . $section[3];
			},
			$content,
			1
		);
		$content = $updated ?? $content;
	}

	if ( str_contains( $content, 'Phát triển bền vững và ESG từ bây giờ?' ) ) {
		$content = str_replace(
			'Phát triển bền vững và ESG từ bây giờ?',
			'<span class="esg-accent-purple">Phát triển bền vững và ESG từ bây giờ?</span>',
			$content
		);
	}

	return $content;
}, 40 );

/* Update the events and contact sections on the homepage. */
add_filter( 'the_content', static function ( string $content ): string {
	if ( ! is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$events = preg_replace(
		'~(<div\b[^>]*\bdata-esg-panel="qa-enterprise"[^>]*>).*?(</div>\s*)(?=(?:<!--.*?-->\s*)?<div\b[^>]*\bdata-esg-panel="qa-individual")~is',
		'$1<p class="esg-events-coming-soon">Sắp ra mắt</p>$2',
		$content,
		1
	);
	$content = $events ?? $content;
	$events = preg_replace_callback(
		'~(<section\b[^>]*\bid="monthly-qa"[^>]*>)(.*?)(</section>)~is',
		static function ( array $section ): string {
			$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
			$body = preg_replace_callback(
				'~\bsrc="(https?://[^"]+)"~i',
				static function ( array $image ) use ( $host ): string {
					if ( $host !== wp_parse_url( $image[1], PHP_URL_HOST ) ) {
						return $image[0];
					}
					return 'src="' . esc_url( wp_make_link_relative( $image[1] ) ) . '"';
				},
				$section[2]
			);
			return $section[1] . ( $body ?? $section[2] ) . $section[3];
		},
		$content,
		1
	);
	$content = $events ?? $content;

	$template = locate_template( 'template-parts/home-contact.php' );
	if ( $template ) {
		$contact = preg_replace_callback(
			'~<section\b[^>]*\bid=["\']contact["\'][^>]*>.*?</section>~is',
			static function () use ( $template ): string {
				ob_start();
				include $template;
				return (string) ob_get_clean();
			},
			$content,
			1
		);
		$content = $contact ?? $content;
	}

	return $content;
}, 50 );
