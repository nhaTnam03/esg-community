<?php
/**
 * Demo Mentors Accordion (Homepage), Mentoring Hub (/nguoi-huong-dan/),
 * Team Grid (/gioi-thieu/), and Package Instructor Block.
 */

defined( 'ABSPATH' ) || exit;

final class ESG_Mentors {
	public static function init(): void {
		add_shortcode( 'esg_mentors_accordion', [ self::class, 'shortcode_accordion' ] );
		add_shortcode( 'esg_mentoring_hub', [ self::class, 'shortcode_hub' ] );
		add_shortcode( 'esg_team_grid', [ self::class, 'shortcode_team_grid' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'enqueue_assets' ], 32 );
	}

	private static function img_url( string $filename ): string {
		return content_url( '/uploads/2026/12/' . $filename );
	}

	/**
	 * Fictional/demo mentor profiles clearly labeled for the student course project.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_mentors(): array {
		return [
			[
				'slug'      => 'tran-minh-thu',
				'name'      => 'Trần Minh Thư',
				'role'      => 'Cố vấn Chiến lược ESG & Bán lẻ bền vững',
				'org'       => 'Nhóm chuyên gia ESG Community',
				'group'     => 'enterprise',
				'featured'  => true,
				'topic'     => 'Chiến lược ESG',
				'topics'    => [ 'Chiến lược ESG', 'Bán lẻ bền vững', 'Quản trị rủi ro', 'Đào tạo nội bộ', 'Chuỗi cung ứng' ],
				'quote'     => 'Chị Minh Thư giúp doanh nghiệp SME chuyển hóa mục tiêu ESG thành lộ trình hành động theo quý rõ ràng.',
				'bio'       => 'Hơn 10 năm kinh nghiệm thiết kế chương trình bền vững cho khối bán lẻ và sản xuất nhẹ tại Việt Nam, tập trung vào tiêu chí thực thi gọn nhẹ.',
				'image'     => 'esg-mentor-01-minh-thu.webp',
				'packages'  => [ 'org-a', 'org-b', 'org-c', 'org-p', 'cop-explorer', 'cop-practitioner' ],
			],
			[
				'slug'      => 'le-hoang-nam',
				'name'      => 'Lê Hoàng Nam',
				'role'      => 'Cố vấn Định hướng Nghề nghiệp Xanh & ESG',
				'org'       => 'Mạng lưới Mentor ESG Community',
				'group'     => 'individual',
				'featured'  => true,
				'topic'     => 'Định hướng nghề nghiệp',
				'topics'    => [ 'Định hướng nghề nghiệp', 'CV & Portfolio ESG', 'Kỹ năng phỏng vấn', 'Tư duy hệ thống', 'Nghề nghiệp xanh' ],
				'quote'     => 'Anh Hoàng Nam đồng hành cùng người trẻ xây dựng tư duy bền vững và lộ trình nghề nghiệp thực tế.',
				'bio'       => 'Chuyên gia cố vấn nghề nghiệp bền vững, hỗ trợ sinh viên và nhân sự trẻ chuyển ngành sang vai trò phân tích ESG, truyền thông xanh và vận hành có trách nhiệm.',
				'image'     => 'esg-mentor-02-hoang-nam.webp',
				'packages'  => [ 'youth-a', 'youth-b', 'youth-c', 'youth-c-plus', 'addon-youth-course' ],
			],
			[
				'slug'      => 'nguyen-khanh-vy',
				'name'      => 'Nguyễn Khánh Vy',
				'role'      => 'Chuyên gia Du lịch bền vững & DEI',
				'org'       => 'Hội đồng Nội dung ESG Community',
				'group'     => 'individual',
				'featured'  => true,
				'topic'     => 'Du lịch bền vững',
				'topics'    => [ 'Du lịch bền vững', 'Bình đẳng giới', 'DEI', 'Tác động xã hội', 'Quản lý dự án cộng đồng' ],
				'quote'     => 'Chị Khánh Vy kết nối góc nhìn phát triển cộng đồng với thiết kế trải nghiệm dịch vụ bền vững.',
				'bio'       => 'Phụ trách thiết kế học phần tác động xã hội, du lịch có trách nhiệm và đa dạng hòa nhập (DEI) cho cá nhân và doanh nghiệp dịch vụ.',
				'image'     => 'esg-mentor-03-khanh-vy.webp',
				'packages'  => [ 'youth-a', 'youth-b', 'youth-c', 'org-a', 'toolkit-pdf' ],
			],
			[
				'slug'      => 'pham-quoc-bao',
				'name'      => 'Phạm Quốc Bảo',
				'role'      => 'Cố vấn Kiểm kê Carbon & Net Zero',
				'org'       => 'Nhóm chuyên gia ESG Community',
				'group'     => 'enterprise',
				'featured'  => true,
				'topic'     => 'Net Zero & Carbon',
				'topics'    => [ 'Net Zero & Carbon', 'Kiểm kê GHG', 'Hiệu quả năng lượng', 'Kinh tế tuần hoàn', 'EPR' ],
				'quote'     => 'Anh Quốc Bảo hướng dẫn doanh nghiệp đo lường phát thải Phạm vi 1–2–3 bằng biểu mẫu đơn giản, dễ áp dụng.',
				'bio'       => 'Tập trung hỗ trợ doanh nghiệp sản xuất và logistics chuẩn hóa dữ liệu năng lượng, phát thải và phân loại rác thải nhựa theo quy định EPR.',
				'image'     => 'esg-mentor-04-quoc-bao.webp',
				'packages'  => [ 'org-b', 'org-c', 'org-p', 'addon-org-toolkit', 'cop-practitioner', 'cop-partner', 'toolkit-pdf' ],
			],
			[
				'slug'      => 'vo-thanh-ha',
				'name'      => 'Võ Thanh Hà',
				'role'      => 'Cố vấn Tài chính Xanh & Báo cáo CSI/ISSB',
				'org'       => 'Nhóm chuyên gia ESG Community',
				'group'     => 'enterprise',
				'featured'  => false,
				'topic'     => 'Tài chính xanh',
				'topics'    => [ 'Tài chính xanh', 'Báo cáo CSI', 'Chuẩn GRI / ISSB', 'Hồ sơ vay xanh', 'Quản trị minh bạch' ],
				'quote'     => 'Chị Thanh Hà giúp SME đọc hiểu các chỉ số CSI/ISSB để sẵn sàng tiếp cận nguồn vốn xanh.',
				'bio'       => 'Chuyên sâu về báo cáo phát triển bền vững cho doanh nghiệp vừa và nhỏ, chuẩn hóa số liệu tài chính – phi tài chính phục vụ đối tác và ngân hàng.',
				'image'     => 'esg-mentor-05-thanh-ha.webp',
				'packages'  => [ 'org-a', 'org-b', 'org-c', 'org-p', 'cop-explorer', 'cop-partner', 'addon-org-toolkit' ],
			],
			[
				'slug'      => 'dang-anh-khoa',
				'name'      => 'Đặng Anh Khoa',
				'role'      => 'Cố vấn Nhân sự Xanh & Năng lực Nội tại (IDGs)',
				'org'       => 'Mạng lưới Mentor ESG Community',
				'group'     => 'individual',
				'featured'  => false,
				'topic'     => 'Nhân sự & IDGs',
				'topics'    => [ 'Nhân sự & IDGs', 'Lãnh đạo bền vững', 'Văn hóa doanh nghiệp', 'Kỹ năng mềm', 'Dự án thực tế' ],
				'quote'     => 'Anh Anh Khoa đồng hành rèn luyện 5 nhóm năng lực nội tại IDGs cho thế hệ nhân sự trẻ.',
				'bio'       => 'Hướng dẫn học viên biến dự án học tập thành portfolio thực chiến và phát triển văn hóa làm việc gắn kết tại tổ chức.',
				'image'     => 'esg-mentor-06-anh-khoa.webp',
				'packages'  => [ 'youth-b', 'youth-c', 'youth-c-plus', 'addon-youth-course' ],
			],
		];
	}

	/**
	 * Fictional/demo core team members for /gioi-thieu/.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function get_team(): array {
		return [
			[
				'name'  => 'Bùi Hải Yến',
				'role'  => 'Trưởng nhóm Chương trình & Nội dung ESG (Hồ sơ minh họa)',
				'image' => 'esg-team-01-hai-yen.webp',
			],
			[
				'name'  => 'Trương Gia Huy',
				'role'  => 'Phụ trách Cộng đồng & Hỗ trợ Học viên (Hồ sơ minh họa)',
				'image' => 'esg-team-02-gia-huy.webp',
			],
			[
				'name'  => 'Hoàng Ngọc Linh',
				'role'  => 'Phụ trách Công cụ số & Dữ liệu (Hồ sơ minh họa)',
				'image' => 'esg-team-03-ngoc-linh.webp',
			],
		];
	}

	/**
	 * Return mentors assigned to a given package slug (fallback to first 2 featured).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_mentors_for_package( string $pkg_slug ): array {
		$all     = self::get_mentors();
		$matched = array_values(
			array_filter(
				$all,
				static fn( array $m ): bool => in_array( $pkg_slug, $m['packages'], true )
			)
		);
		if ( empty( $matched ) ) {
			return array_slice( $all, 0, 2 );
		}
		return array_slice( $matched, 0, 3 );
	}

	private static function contact_mentor_url( string $slug ): string {
		return add_query_arg( 'mentor', $slug, esg_content_url( 'lien-he' ) );
	}

	public static function enqueue_assets(): void {
		if ( is_admin() ) {
			return;
		}
		// Unlayered CSS ensures Blocksy resets never collapse spacing or typography on custom components.
		$css = <<<'CSS'
/* === ESG Mentors Accordion (Homepage) === */
.esg-mentor-sec{background:#FFFFFF;padding:64px 0;border-top:1px solid #EAE5F5}
.esg-mentor-wrap{max-width:1280px;margin:0 auto;padding:0 20px}
.esg-mentor-head{text-align:center;max-width:680px;margin:0 auto 38px}
.esg-mentor-eyebrow{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:9999px;background:#F3E8FF;color:#6D28D9;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;margin:0 0 12px}
.esg-mentor-h2{margin:0;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:clamp(30px,4vw,44px);font-weight:800;line-height:1.15;color:#14241E}
.esg-mentor-sub{margin:12px auto 0;font-family:"Be Vietnam Pro",sans-serif;font-size:15.5px;line-height:1.6;color:#52615B;max-width:600px}

.esg-acc-row{display:flex;gap:14px;height:410px;align-items:stretch}
.esg-acc-card{position:relative;flex:1 1 0;min-width:0;border-radius:20px;overflow:hidden;border:0;padding:0;background:#14241E;cursor:pointer;text-align:left;transition:flex-grow 420ms cubic-bezier(.22,1,.36,1),box-shadow 260ms ease}
.esg-acc-card:focus-visible{outline:3px solid #7C3AED;outline-offset:3px}
.esg-acc-card.is-active{flex-grow:2.55;background:#8C50DF;cursor:default;box-shadow:0 18px 42px -18px rgba(109,40,217,.5)}
.esg-acc-collapsed{position:relative;width:100%;height:100%;display:block}
.esg-acc-card.is-active .esg-acc-collapsed{display:none}
.esg-acc-collapsed img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block;transition:transform 420ms ease}
.esg-acc-card:not(.is-active):hover .esg-acc-collapsed img{transform:scale(1.04)}
.esg-acc-scrim{position:absolute;inset:0;background:linear-gradient(180deg,transparent 48%,rgba(17,17,17,.82) 100%)}
.esg-acc-topic-mini{position:absolute;left:16px;right:14px;bottom:16px;color:#FFFFFF;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;font-weight:700;line-height:1.35}

.esg-acc-expanded{display:none;height:100%;padding:26px;grid-template-columns:minmax(0,1fr) 240px;gap:20px;align-items:stretch;color:#FFFFFF;box-sizing:border-box;background:radial-gradient(circle at 12% 10%,rgba(255,255,255,.16),transparent 42%),linear-gradient(145deg,#8C50DF 0%,#7C3AED 100%)}
.esg-acc-card.is-active .esg-acc-expanded{display:grid}
.esg-acc-copy{display:flex;flex-direction:column;justify-content:space-between;min-width:0;gap:12px}
.esg-acc-quote{margin:0;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:18px;font-weight:700;line-height:1.38;color:#FFFFFF}
.esg-acc-bio{margin:10px 0 0;font-family:"Be Vietnam Pro",sans-serif;font-size:13.5px;line-height:1.55;color:rgba(255,255,255,.9)}
.esg-acc-person{margin-top:auto;padding-top:12px;border-top:1px solid rgba(255,255,255,.22)}
.esg-acc-name{margin:0;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:17px;font-weight:800;color:#FFFFFF}
.esg-acc-role{margin:3px 0 0;font-family:"Be Vietnam Pro",sans-serif;font-size:12.5px;line-height:1.4;color:rgba(255,255,255,.88)}
.esg-acc-profile-link{display:inline-flex;align-items:center;gap:6px;margin-top:10px;color:#FFFFFF;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;font-weight:700;text-decoration:underline;text-underline-offset:3px}
.esg-acc-photo{position:relative;border-radius:16px;overflow:hidden;background:#EDE4FF;height:100%}
.esg-acc-photo img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block}
.esg-acc-topic-pill{position:absolute;left:10px;right:10px;bottom:10px;display:block;text-align:center;padding:6px 10px;border-radius:9999px;background:#FFFFFF;color:#5B21B6;font-family:"Be Vietnam Pro",sans-serif;font-size:11.5px;font-weight:700;box-shadow:0 6px 14px rgba(0,0,0,.15);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.esg-mentor-cta-wrap{margin-top:28px;text-align:center}
.esg-mentor-hub-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:46px;padding:12px 30px;border-radius:9999px;background:#8C50DF;color:#FFFFFF!important;font-family:"Be Vietnam Pro",sans-serif;font-size:15px;font-weight:700;text-decoration:none;box-shadow:0 12px 26px -10px rgba(124,58,237,.55);transition:background-color 180ms ease,transform 180ms ease}
.esg-mentor-hub-btn:hover{background:#7C3AED;transform:translateY(-1px)}
.esg-mentor-demo-note{margin:12px auto 0;text-align:center;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;color:#64748B}

@media (max-width:1024px){
  .esg-acc-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));height:auto;gap:14px}
  .esg-acc-card{min-height:280px}
  .esg-acc-card.is-active{grid-column:1 / -1;min-height:320px}
  .esg-acc-expanded{grid-template-columns:minmax(0,1fr) 210px}
}
@media (max-width:640px){
  .esg-mentor-sec{padding:44px 0}
  .esg-acc-row{grid-template-columns:1fr}
  .esg-acc-card{min-height:220px}
  .esg-acc-card.is-active{min-height:auto}
  .esg-acc-expanded{grid-template-columns:1fr;padding:20px}
  .esg-acc-photo{height:240px;order:-1}
}

/* === Mentoring Hub (/nguoi-huong-dan/) === */
.esg-mhub{max-width:1200px;margin:0 auto;padding:48px 20px 72px}
.esg-mhub-hero{text-align:center;max-width:720px;margin:0 auto 36px}
.esg-mhub-h1{margin:10px 0 0;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:clamp(30px,4.4vw,48px);font-weight:800;line-height:1.14;color:#14241E;letter-spacing:-.02em}
.esg-mhub-toggle{display:inline-flex;align-items:center;gap:4px;margin-top:26px;padding:6px;border-radius:9999px;background:#FFFFFF;border:1px solid #EAE5F5;box-shadow:0 8px 24px -14px rgba(20,36,30,.18)}
.esg-mhub-tab{min-height:42px;padding:9px 26px;border-radius:9999px;border:0;background:transparent;color:#1F2937;font-family:"Be Vietnam Pro",sans-serif;font-size:14.5px;font-weight:700;cursor:pointer;transition:background-color 180ms ease,color 180ms ease}
.esg-mhub-tab[aria-pressed="true"]{background:#8C50DF;color:#FFFFFF}
.esg-mhub-tab:focus-visible{outline:2px solid #7C3AED;outline-offset:2px}
.esg-mhub-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;align-items:stretch}
.esg-mhub-card{display:flex;flex-direction:column;justify-content:space-between;background:#FFFFFF;border:1px solid #EAE5F5;border-radius:20px;padding:22px;box-shadow:0 12px 30px -22px rgba(20,36,30,.22);transition:transform 200ms ease,border-color 200ms ease,box-shadow 200ms ease}
.esg-mhub-card:hover{transform:translateY(-2px);border-color:#C4B5FD;box-shadow:0 18px 36px -22px rgba(109,40,217,.28)}
.esg-mhub-card[hidden]{display:none!important}
.esg-mhub-top{display:flex;align-items:center;gap:14px}
.esg-mhub-avatar{width:64px;height:64px;border-radius:9999px;object-fit:cover;object-position:center top;flex-shrink:0;background:#F3E8FF;border:2px solid #F3E8FF}
.esg-mhub-name{margin:0;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:17px;font-weight:800;line-height:1.25;color:#14241E}
.esg-mhub-role{margin:4px 0 0;font-family:"Be Vietnam Pro",sans-serif;font-size:13px;line-height:1.4;color:#52615B;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.esg-mhub-div{height:1px;background:#F1EDF9;margin:16px 0}
.esg-mhub-tags{display:flex;flex-wrap:wrap;gap:7px;align-items:center;margin-bottom:14px}
.esg-mhub-tag{display:inline-flex;align-items:center;padding:5px 11px;border-radius:9999px;background:#F8FAFC;border:1px solid #E2E8F0;color:#334155;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;font-weight:600;line-height:1.25}
.esg-mhub-more{display:inline-flex;align-items:center;justify-content:center;padding:5px 9px;border-radius:9999px;background:#DBEAFE;color:#1D4ED8;font-family:"Be Vietnam Pro",sans-serif;font-size:12px;font-weight:700}
.esg-mhub-bio{margin:0 0 18px;font-family:"Be Vietnam Pro",sans-serif;font-size:13.5px;line-height:1.55;color:#475569}
.esg-mhub-actions{display:flex;align-items:center;gap:10px;margin-top:auto}
.esg-mhub-icon-btn{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:10px;background:#8C50DF;color:#FFFFFF!important;text-decoration:none;flex-shrink:0;transition:background-color 160ms ease}
.esg-mhub-icon-btn:hover{background:#6D28D9}
.esg-mhub-book-btn{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:42px;padding:9px 16px;border-radius:9999px;background:#FAF8FF;border:1px solid #D4C5F0;color:#5B21B6!important;font-family:"Be Vietnam Pro",sans-serif;font-size:13.5px;font-weight:700;text-decoration:none;transition:background-color 160ms ease,border-color 160ms ease}
.esg-mhub-book-btn:hover{background:#8C50DF;border-color:#8C50DF;color:#FFFFFF!important}
@media (max-width:980px){.esg-mhub-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:640px){.esg-mhub-grid{grid-template-columns:1fr}.esg-mhub{padding:32px 16px 56px}}

/* === Package Single View Instructor Block === */
.esg-pkg-mentors{padding:36px 0;border-top:1px solid #EAE5F5;margin-top:24px}
.esg-pkg-mentors-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;margin-top:18px}
.esg-pkg-mentor-card{display:flex;flex-direction:column;gap:12px;border:1px solid #E9E3F5;border-radius:16px;background:#FAF8FF;padding:18px}

/* === Team Grid (/gioi-thieu/) === */
.esg-team-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:28px;margin-top:36px}
.esg-team-card{text-align:left}
.esg-team-photo{width:100%;aspect-ratio:1/1.05;border-radius:20px;overflow:hidden;background:#F3E8FF;box-shadow:0 12px 26px -18px rgba(20,36,30,.28)}
.esg-team-photo img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block}
.esg-team-name{margin:16px 0 0;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:19px;font-weight:800;color:#14241E}
.esg-team-role{margin:4px 0 0;font-family:"Be Vietnam Pro",sans-serif;font-size:14px;line-height:1.45;color:#52615B}
@media (max-width:860px){.esg-team-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:560px){.esg-team-grid{grid-template-columns:1fr}}

/* === About Us Bento Grid (DOC parity layout, original ESG copy) === */
.esg-about-marquee{display:grid;grid-template-columns:1fr 1.5fr 1fr;gap:20px;align-items:center;margin-top:36px}
.esg-about-marquee figure{margin:0;border-radius:22px;overflow:hidden;box-shadow:0 16px 36px -20px rgba(20,36,30,.25);background:#F3E8FF}
.esg-about-marquee figure img{width:100%;height:260px;object-fit:cover;display:block}
.esg-about-marquee figure.is-mid img{height:310px}
@media (max-width:768px){.esg-about-marquee{grid-template-columns:1fr}.esg-about-marquee figure img,.esg-about-marquee figure.is-mid img{height:220px}}
.esg-bento-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px;margin-top:38px}
.esg-bento-card{border-radius:24px;padding:30px;display:flex;flex-direction:column;justify-content:flex-start;min-height:250px;box-sizing:border-box}
.esg-bento-card h3{margin:0 0 12px;font-family:"Plus Jakarta Sans","Be Vietnam Pro",sans-serif;font-size:26px;font-weight:800;line-height:1.2}
.esg-bento-card p,.esg-bento-card li{margin:0;font-family:"Be Vietnam Pro",sans-serif;font-size:15px;line-height:1.6}
.esg-bento-card ul{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:8px}
.esg-bento-blue{background:#0284C7;color:#FFFFFF}
.esg-bento-green{background:#047857;color:#FFFFFF}
.esg-bento-purple{background:#8C50DF;color:#FFFFFF}
.esg-bento-blue h3,.esg-bento-green h3,.esg-bento-purple h3{color:#FFFFFF!important}
.esg-bento-white{background:#FFFFFF;color:#14241E;border:1px solid #EFEAE0;box-shadow:0 10px 26px -18px rgba(20,36,30,.15)}
.esg-bento-white h3{color:#7C3AED}
.esg-bento-photo{border-radius:24px;overflow:hidden;min-height:250px;background:#E2E8F0}
.esg-bento-photo img{width:100%;height:100%;min-height:250px;object-fit:cover;display:block}
@media (max-width:960px){.esg-bento-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:600px){.esg-bento-grid{grid-template-columns:1fr}.esg-bento-card{min-height:auto;padding:24px}.esg-bento-photo img{height:220px;min-height:220px}}

/* === Blog DOC Filter Bar & Pagination === */
.esg-blog-filter-bar{background:#F3F4F6!important;border-color:#E5E7EB!important}
.stitch-wp-wrap button[data-esg-cat][aria-pressed="true"]{background-color:#111111!important;color:#FFFFFF!important}
.esg-blog-pagination{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:44px;flex-wrap:wrap}
.esg-page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:40px;height:40px;padding:0 10px;border-radius:9999px;border:0;background:transparent;color:#14241E;font-family:"Be Vietnam Pro",sans-serif;font-size:14.5px;font-weight:700;cursor:pointer;transition:background-color 160ms ease,color 160ms ease}
.esg-page-btn:hover:not(:disabled):not(.is-active){background:#F3E8FF;color:#6D28D9}
.esg-page-btn.is-active{background:#8C50DF;color:#FFFFFF;box-shadow:0 8px 18px -8px rgba(124,58,237,.6)}
.esg-page-btn:disabled{opacity:.35;cursor:not-allowed}
.esg-page-btn:focus-visible{outline:2px solid #7C3AED;outline-offset:2px}
CSS;

		wp_register_style( 'esg-mentors-ui-css', false, [], '1.0.0' );
		wp_enqueue_style( 'esg-mentors-ui-css' );
		wp_add_inline_style( 'esg-mentors-ui-css', $css );

		$js = <<<'JS'
(function () {
  // Homepage mentor accordion (click + arrow keys)
  document.querySelectorAll('[data-esg-mentor-acc]').forEach(function (acc) {
    var cards = Array.prototype.slice.call(acc.querySelectorAll('[data-acc-card]'));
    function activate(target) {
      cards.forEach(function (c) {
        var on = c === target;
        c.classList.toggle('is-active', on);
        c.setAttribute('aria-expanded', on ? 'true' : 'false');
      });
    }
    cards.forEach(function (card, idx) {
      card.addEventListener('click', function (e) {
        if (e.target.closest('a')) return;
        activate(card);
      });
      card.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          if (e.target.closest('a')) return;
          e.preventDefault();
          activate(card);
        } else if (e.key === 'ArrowRight') {
          e.preventDefault();
          var next = cards[(idx + 1) % cards.length];
          activate(next);
          next.focus();
        } else if (e.key === 'ArrowLeft') {
          e.preventDefault();
          var prev = cards[(idx - 1 + cards.length) % cards.length];
          activate(prev);
          prev.focus();
        }
      });
    });
  });

  // Mentoring Hub toggle (Cá nhân / Doanh nghiệp)
  document.querySelectorAll('[data-esg-mhub]').forEach(function (hub) {
    var tabs = hub.querySelectorAll('[data-mhub-tab]');
    var cards = hub.querySelectorAll('[data-mhub-group]');
    function setGroup(grp) {
      tabs.forEach(function (t) {
        t.setAttribute('aria-pressed', t.getAttribute('data-mhub-tab') === grp ? 'true' : 'false');
      });
      cards.forEach(function (c) {
        if (grp === 'all' || c.getAttribute('data-mhub-group') === grp) {
          c.removeAttribute('hidden');
        } else {
          c.setAttribute('hidden', 'hidden');
        }
      });
    }
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        setGroup(tab.getAttribute('data-mhub-tab') || 'individual');
      });
    });
    var params = new URLSearchParams(window.location.search);
    var tParam = params.get('type');
    if (tParam === 'enterprise' || tParam === 'individual') {
      setGroup(tParam);
    } else {
      setGroup('individual');
    }
  });
})();
JS;
		wp_register_script( 'esg-mentors-ui-js', false, [], '1.0.0', true );
		wp_enqueue_script( 'esg-mentors-ui-js' );
		wp_add_inline_script( 'esg-mentors-ui-js', $js );
	}

	/**
	 * Homepage 4-card interactive accordion [esg_mentors_accordion].
	 */
	public static function shortcode_accordion(): string {
		$featured = array_values( array_filter( self::get_mentors(), static fn( array $m ): bool => ! empty( $m['featured'] ) ) );
		$featured = array_slice( $featured, 0, 4 );
		$hub_url  = esg_content_url( 'nguoi-huong-dan' );

		ob_start();
		?>
		<section id="mentors" class="esg-mentor-sec" aria-label="Mạng lưới người hướng dẫn">
			<div class="esg-mentor-wrap">
				<div class="esg-mentor-head">
					<span class="esg-mentor-eyebrow">Cố vấn &amp; Giảng viên</span>
					<h2 class="esg-mentor-h2">Mạng Lưới Người Hướng Dẫn</h2>
					<p class="esg-mentor-sub">Đội ngũ chuyên gia và cố vấn thực hành ESG đồng hành trong từng khóa học, bộ công cụ và phiên tư vấn 1-1.</p>
				</div>

				<div class="esg-acc-row" data-esg-mentor-acc>
					<?php foreach ( $featured as $idx => $m ) : ?>
						<?php
						$is_active = ( 1 === $idx );
						$img       = self::img_url( (string) $m['image'] );
						$book_url  = self::contact_mentor_url( (string) $m['slug'] );
						?>
						<div class="esg-acc-card<?php echo $is_active ? ' is-active' : ''; ?>" data-acc-card role="button" tabindex="0" aria-expanded="<?php echo $is_active ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $m['name'] . ' — ' . $m['topic'] ); ?>">
							<div class="esg-acc-collapsed">
								<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $m['name'] ); ?>" width="400" height="533" loading="lazy" decoding="async">
								<div class="esg-acc-scrim" aria-hidden="true"></div>
								<span class="esg-acc-topic-mini"><?php echo esc_html( (string) $m['topic'] ); ?></span>
							</div>
							<div class="esg-acc-expanded">
								<div class="esg-acc-copy">
									<div>
										<p class="esg-acc-quote"><?php echo esc_html( (string) $m['quote'] ); ?></p>
										<p class="esg-acc-bio"><?php echo esc_html( (string) $m['bio'] ); ?></p>
									</div>
									<div class="esg-acc-person">
										<p class="esg-acc-name"><?php echo esc_html( (string) $m['name'] ); ?></p>
										<p class="esg-acc-role"><?php echo esc_html( (string) $m['role'] ); ?></p>
										<a href="<?php echo esc_url( $book_url ); ?>" class="esg-acc-profile-link">Kết nối cố vấn &rarr;</a>
									</div>
								</div>
								<div class="esg-acc-photo">
									<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $m['name'] ); ?>" width="400" height="533" loading="lazy" decoding="async">
									<span class="esg-acc-topic-pill"><?php echo esc_html( (string) $m['topic'] ); ?></span>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="esg-mentor-cta-wrap">
					<a href="<?php echo esc_url( $hub_url ); ?>" class="esg-mentor-hub-btn">
						<span>Mentoring Hub</span>
						<span aria-hidden="true">&rarr;</span>
					</a>
					<p class="esg-mentor-demo-note">Hồ sơ cố vấn minh họa phục vụ đồ án môn Phần mềm Mã nguồn mở.</p>
				</div>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Mentoring Hub page shortcode [esg_mentoring_hub].
	 */
	public static function shortcode_hub(): string {
		$mentors = self::get_mentors();
		ob_start();
		?>
		<div class="stitch-wp-wrap" data-esg-mhub>
			<div class="esg-mhub">
				<div class="esg-mhub-hero">
					<span class="esg-mentor-eyebrow">Đội ngũ Cố vấn</span>
					<h1 class="esg-mhub-h1">Gặp những người có thể đồng hành cùng bạn</h1>
					<p class="esg-mentor-sub">Mỗi cố vấn đảm nhận một mảng thực hành chuyên sâu từ Chiến lược ESG, Net Zero, Tài chính xanh đến Định hướng nghề nghiệp. Chọn nhóm phù hợp để đặt lịch trao đổi.</p>
					<div class="esg-mhub-toggle" role="group" aria-label="Chọn nhóm cố vấn">
						<button type="button" class="esg-mhub-tab" data-mhub-tab="individual" aria-pressed="true">Cá nhân</button>
						<button type="button" class="esg-mhub-tab" data-mhub-tab="enterprise" aria-pressed="false">Doanh nghiệp</button>
					</div>
				</div>

				<div class="esg-mhub-grid">
					<?php foreach ( $mentors as $m ) : ?>
						<?php
						$topics     = (array) $m['topics'];
						$shown      = array_slice( $topics, 0, 3 );
						$extra      = max( 0, count( $topics ) - 3 );
						$extra_list = implode( ', ', array_slice( $topics, 3 ) );
						$book_url   = self::contact_mentor_url( (string) $m['slug'] );
						$img        = self::img_url( (string) $m['image'] );
						?>
						<article class="esg-mhub-card" data-mhub-group="<?php echo esc_attr( (string) $m['group'] ); ?>">
							<div>
								<div class="esg-mhub-top">
									<img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( (string) $m['name'] ); ?>" width="64" height="64" loading="eager" decoding="async" class="esg-mhub-avatar">
									<div style="min-width:0">
										<h2 class="esg-mhub-name"><?php echo esc_html( (string) $m['name'] ); ?></h2>
										<p class="esg-mhub-role"><?php echo esc_html( (string) $m['role'] ); ?></p>
									</div>
								</div>
								<div class="esg-mhub-div" aria-hidden="true"></div>
								<div class="esg-mhub-tags">
									<?php foreach ( $shown as $tp ) : ?>
										<span class="esg-mhub-tag"><?php echo esc_html( (string) $tp ); ?></span>
									<?php endforeach; ?>
									<?php if ( $extra > 0 ) : ?>
										<span class="esg-mhub-more" title="<?php echo esc_attr( $extra_list ); ?>">+<?php echo (int) $extra; ?></span>
									<?php endif; ?>
								</div>
								<p class="esg-mhub-bio"><?php echo esc_html( (string) $m['bio'] ); ?></p>
							</div>
							<div class="esg-mhub-actions">
								<a href="<?php echo esc_url( $book_url ); ?>" class="esg-mhub-icon-btn" aria-label="<?php echo esc_attr( 'Gửi tin nhắn cho ' . $m['name'] ); ?>" title="Gửi câu hỏi / kết nối">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.94 8.5H3.56V19.5H6.94V8.5ZM5.25 3.5C4.14 3.5 3.25 4.39 3.25 5.5C3.25 6.6 4.14 7.5 5.25 7.5C6.35 7.5 7.25 6.6 7.25 5.5C7.25 4.39 6.35 3.5 5.25 3.5ZM20.44 13.02C20.44 9.88 18.76 8.22 16.16 8.22C14.37 8.22 13.48 9.2 13.02 9.93V8.5H9.65C9.7 9.48 9.65 19.5 9.65 19.5H13.02V13.36C13.02 13.02 13.05 12.69 13.15 12.45C13.42 11.78 14.03 11.09 15.07 11.09C16.41 11.09 17.06 12.11 17.06 13.6V19.5H20.44V13.02Z"/></svg>
								</a>
								<a href="<?php echo esc_url( $book_url ); ?>" class="esg-mhub-book-btn">
									<span>Đặt lịch</span>
									<span aria-hidden="true">&rarr;</span>
								</a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>

				<p class="esg-mentor-demo-note" style="margin-top:28px">Lưu ý đồ án: Toàn bộ hồ sơ cố vấn trên trang này là nhân vật minh họa phục vụ học tập &amp; kiểm thử giao diện ESG Community.</p>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render assigned mentor cards inside single WooCommerce package view.
	 */
	public static function render_package_mentors_section( string $pkg_slug ): string {
		$mentors = self::get_mentors_for_package( $pkg_slug );
		if ( empty( $mentors ) ) {
			return '';
		}
		$hub_url = esg_content_url( 'nguoi-huong-dan' );
		ob_start();
		?>
		<section class="esg-pkg-mentors" aria-label="Giảng viên và cố vấn hướng dẫn">
			<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
				<div>
					<h2 class="font-label text-label-md uppercase tracking-wider text-slate-green/80" style="margin:0">GIẢNG VIÊN &amp; CỐ VẤN HƯỚNG DẪN</h2>
					<p style="margin:4px 0 0;font-size:13.5px;color:#52615B">Hồ sơ chuyên gia minh họa phụ trách học phần &amp; hỗ trợ giải đáp trong gói này.</p>
				</div>
				<a href="<?php echo esc_url( $hub_url ); ?>" class="esg-btn-outline-sm">Xem Mentoring Hub &rarr;</a>
			</div>
			<div class="esg-pkg-mentors-grid">
				<?php foreach ( $mentors as $m ) : ?>
					<article class="esg-pkg-mentor-card">
						<div class="esg-mhub-top">
							<img src="<?php echo esc_url( self::img_url( (string) $m['image'] ) ); ?>" alt="<?php echo esc_attr( (string) $m['name'] ); ?>" width="56" height="56" loading="eager" decoding="async" class="esg-mhub-avatar" style="width:56px;height:56px">
							<div style="min-width:0">
								<h3 style="margin:0;font-size:16px;font-weight:800;color:#14241E"><?php echo esc_html( (string) $m['name'] ); ?></h3>
								<p style="margin:2px 0 0;font-size:12.5px;color:#52615B;line-height:1.35"><?php echo esc_html( (string) $m['role'] ); ?></p>
							</div>
						</div>
						<p style="margin:0;font-size:13px;line-height:1.5;color:#475569"><?php echo esc_html( (string) $m['bio'] ); ?></p>
						<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:auto">
							<span class="esg-mhub-tag" style="background:#F3E8FF;border-color:#E9D5FF;color:#5B21B6"><?php echo esc_html( (string) $m['topic'] ); ?></span>
							<a href="<?php echo esc_url( self::contact_mentor_url( (string) $m['slug'] ) ); ?>" style="font-size:13px;font-weight:700;color:#6D28D9;text-decoration:none">Đặt lịch &rarr;</a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * 3-column static Team Grid shortcode [esg_team_grid] for /gioi-thieu/.
	 */
	public static function shortcode_team_grid(): string {
		$team = self::get_team();
		ob_start();
		?>
		<div class="esg-team-grid">
			<?php foreach ( $team as $member ) : ?>
				<article class="esg-team-card">
					<div class="esg-team-photo">
						<img src="<?php echo esc_url( self::img_url( $member['image'] ) ); ?>" alt="<?php echo esc_attr( $member['name'] ); ?>" width="480" height="504" loading="eager" decoding="async">
					</div>
					<h3 class="esg-team-name"><?php echo esc_html( $member['name'] ); ?></h3>
					<p class="esg-team-role"><?php echo esc_html( $member['role'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
