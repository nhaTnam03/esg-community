# CREDITS & OPEN-SOURCE LICENSE REGISTRY — ESG COMMUNITY

> Tài liệu kiểm kê 100% thành phần WordPress Core, Theme, Plugin, MU-Plugins, Fonts/Icons và tài sản hình ảnh thực tế trên hệ thống `esg-community`, kèm giấy phép mã nguồn mở và trạng thái rà soát bản bẻ khóa (`nulled`).

---

## 1. Mã nguồn WordPress, Theme, Plugin & MU-Plugins (0 tệp nulled/crack)

Kết quả quét toàn bộ cây mã nguồn (`app/public/wp-content/`) xác nhận **100% thành phần cài từ nguồn chính thống hoặc tự phát triển nội bộ**, **0 tập tin bẻ khóa (`nulled`) hay mã độc mã hóa**.

| Thành phần | Phiên bản | Tác giả / Nguồn gốc | Giấy phép | Tệp kiểm chứng trên hệ thống |
|---|---|---|---|---|
| **WordPress Core** | `7.2` (`vi`) | WordPress Contributors (`wordpress.org`) | **GPL-2.0-or-later** | `app/public/wp-includes/version.php`, `app/public/license.txt` |
| **ESG Community Child** (`blocksy-child`, active) | `1.0.0` | ESG Community Team | **GPL-2.0-or-later** | `app/public/wp-content/themes/blocksy-child/style.css`, `LICENSE` |
| **Blocksy** (Parent Theme, active parent) | `2.1.63` | CreativeThemes (`creativethemes.com/blocksy/`) | **GPL-2.0-or-later** | `app/public/wp-content/themes/blocksy/style.css` |
| **Twenty Twenty-Five** (inactive) | `1.5` | WordPress.org | **GPL-2.0-or-later** | `app/public/wp-content/themes/twentytwentyfive/style.css` |
| **ESG Rubric Suite** (`esg-rubric-suite`, active) | `1.0.0` | ESG Community Team (tự phát triển) | **GPL-2.0-or-later** | `app/public/wp-content/plugins/esg-rubric-suite/esg-rubric-suite.php`, `includes/class-esg-backup-restore.php` |
| **Blocksy Companion** (active) | `2.1.63` | CreativeThemes (WordPress.org) | **GPL-2.0-or-later** | `app/public/wp-content/plugins/blocksy-companion/blocksy-companion.php` |
| **WooCommerce** (active) | `11.3.2` | Automattic (`woocommerce.com`) | **GPL-3.0-or-later** (`GPLv3`) | `app/public/wp-content/plugins/woocommerce/woocommerce.php`, `readme.txt` |
| **WindPress** (active) | `3.2.95` | WindPress / Joshua Gugun Siagian (`windpress.jooo.si`) | **GPL-3.0-or-later** | `app/public/wp-content/plugins/windpress/windpress.php`, `readme.txt` |
| ↳ *Tailwind CSS (bundled)* | `3.4.19` / `4.3.3` | Tailwind Labs | **MIT** | `app/public/wp-content/plugins/windpress/readme.txt` |
| **ESG Community Core & Security** (`mu-plugins`) | `1.0.0` | ESG Community Engineering (tự phát triển) | **GPL-2.0-or-later** | `app/public/wp-content/mu-plugins/esg-community-core.php` |
| ↳ *6 mô-đun ESG (`mu-plugins/esg-modules/`)* | `1.0.0` | ESG Community Engineering | **GPL-2.0-or-later** | `class-esg-auth-portal.php`, `class-esg-channels.php`, `class-esg-checkout-flow.php`, `class-esg-packages.php`, `class-esg-shopee-account.php`, `class-esg-vietqr.php` |

> **Tương thích giấy phép:** WordPress Core, Blocksy và các mô-đun tự phát triển dùng **GPL-2.0-or-later** (cho phép kết hợp hợp lệ với WooCommerce/WindPress phát hành theo **GPL-3.0-or-later** và Tailwind CSS theo **MIT**).

---

## 2. Fonts, Icons & Đồ họa Vector nội bộ

| Tài nguyên | Nguồn gốc | Giấy phép | Ghi chú tối ưu |
|---|---|---|---|
| **Be Vietnam Pro** | Google Fonts (`fonts.googleapis.com`) | **SIL Open Font License 1.1 (OFL-1.1)** | Hợp nhất vào `esg-google-fonts` kèm `display=swap`, gỡ handle trùng từ Blocksy. |
| **Plus Jakarta Sans** | Google Fonts (`fonts.googleapis.com`) | **SIL Open Font License 1.1 (OFL-1.1)** | Nạp cùng chuỗi `esg-google-fonts` với `display=swap`. |
| **Material Symbols Outlined** | Google Fonts / Material Design | **Apache-2.0** | Nạp bất đồng bộ (`media="print" onload="this.media='all'"`) + `display=swap` để không chặn render mobile. |
| **Inline SVG Icons (Header, Social, Cart, Chatbot)** | Code SVG nội bộ | **GPL-2.0-or-later** | Không phụ thuộc thư viện icon thương mại ngoài. |

---

## 3. Vệ sinh Tài sản Kế thừa & Kiểm kê 100% Ảnh đang sử dụng (WebP <= 150KB)

### 3.1. Tài sản rác / kế thừa thương hiệu ngoài ĐÃ XÓA VẬT LÝ
- Đã gỡ thông tin pháp nhân ngoài (`0317197732`, `92A Nguyễn Hữu Cảnh`, email `dearourcommunity.com`) khỏi theme/plugin/bài viết.
- **Đã xóa vật lý & khỏi DB:** `app/public/local-xdebuginfo.php` (kèm loại bỏ `logs/*.log` và `uploads/wc-logs/*.log`, giữ `.htaccess` / `index.html`), `uploads/2026/12/da-thong-bao-bo-cong-thuong.png`, toàn bộ thư mục `uploads/2026/12/partners/` (`20` file logo doanh nghiệp ngoài), Attachment mồ côi `#17` (`AIF0020441863031-3x4occ.pdf` cùng `4` ảnh thu nhỏ), `14` bản revision cũ chứa tham chiếu `partners/` hoặc DOC, và `5` log debug `wc-logs/place-order-debug-*.log`. File `mu-plugins/local-by-flywheel-live-link-helper.php` chỉ phục vụ LocalWP nên đã chặn trong `.gitignore` và loại trừ khỏi gói ZIP backup.

### 3.2. Danh sách đầy đủ 100% ảnh hiện còn trong Media Library (`uploads/`)

Toàn bộ ảnh chụp/minh họa bài viết, sản phẩm và dấu tròn lớn đã được nén/chuyển đổi sang **WebP (`<= 144 KB`)** bằng PHP GD; `0` tệp `> 150 KB` còn lại trong `uploads/`.

| Tệp trong `uploads/` | Dung lượng | Vị trí sử dụng | Nguồn gốc & Bản quyền |
|---|---|---|---|
| `woocommerce-placeholder.webp` (`#7`) | Mặc định WooCommerce | Ảnh thay thế mặc định WooCommerce | WooCommerce (Automattic) — **GPL-3.0-or-later** |
| `2026/12/esg-stamp-logo-hires.webp` (`#129`) | `39.9 KB` | Logo header (`custom_logo`), Portal Đăng nhập | Đồ họa nội bộ ESG Community — **GPL-2.0-or-later** |
| `2026/12/esg-stamp-logo-white.webp` | `42.2 KB` | Logo footer nền tím | Đồ họa nội bộ ESG Community — **GPL-2.0-or-later** |
| `2026/12/esg-favicon-512.png` (`#130`) | `74.6 KB` | Site Icon (`site_icon`, đã nén PNG-8) | Đồ họa nội bộ ESG Community — **GPL-2.0-or-later** |
| `2026/12/Logo.webp` (`#62`) | `16.6 KB` | Ảnh logo dự phòng trong Media Library | Đồ họa nội bộ ESG Community — **GPL-2.0-or-later** |
| `2026/12/Anh-1-Wordpress.webp` (`#40`) | `98.8 KB` | Ảnh bìa Hero Trang chủ (`#21`), Bài `#189` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (không logo/watermark thương mại) — **GPL-2.0-or-later** |
| `2026/12/esg-academy-goi-a-cover.webp` (`#68`) | `38.4 KB` | Sản phẩm Gói A & Bài `#190` | Đồ họa bìa gói đào tạo nội bộ ESG Community — **GPL-2.0-or-later** |
| `2026/12/esg-quick-start-toolkit-cover.webp` (`#67`) | `29.4 KB` | Sản phẩm Toolkit & Bài `#174` | Đồ họa bìa tài liệu nội bộ ESG Community — **GPL-2.0-or-later** |
| `2026/12/esg-carbon-data-analytics.webp` (`#155`) | `93.1 KB` | Trang chủ (`#21`) & Bài `#193` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-circular-economy-pack.webp` (`#156`) | `139.8 KB` | Sản phẩm Gói B/C & Bài `#192` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-community-impact-events.webp` (`#168`) | `94.6 KB` | Giới thiệu (`#25`) & Bài `#188` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-doi-thoai-da-nganh.webp` (`#64`) | `115.5 KB` | Sản phẩm Workshop & Bài `#175` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-du-lich-ben-vung.webp` (`#65`) | `118.6 KB` | Sản phẩm & Bài `#72` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-employee-financial-wellbeing.webp` (`#161`) | `108.7 KB` | Bài `#180` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-epr-plastic-recycling.webp` (`#167`) | `132.0 KB` | Sản phẩm & Bài `#194` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-ethical-local-shopping.webp` (`#165`) | `143.9 KB` | Bài `#186` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-governance-boardroom.webp` (`#158`) | `114.1 KB` | Giới thiệu (`#25`) & Bài `#184` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-inclusive-youth-employment.webp` (`#164`) | `66.2 KB` | Bài `#185` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-inner-development-leadership.webp` (`#162`) | `136.9 KB` | Sản phẩm & Bài `#181` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-lifelong-learning-campus.webp` (`#160`) | `137.1 KB` | Sản phẩm & Bài `#179` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-mindful-sustainable-living.webp` (`#163`) | `74.6 KB` | Bài `#182` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-nang-luong-net-zero.webp` (`#66`) | `122.0 KB` | Sản phẩm & Bài `#173` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-social-impact-team.webp` (`#154`) | `115.9 KB` | Giới thiệu (`#25`) & Bài `#183` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-student-finance-planning.webp` (`#166`) | `59.1 KB` | Sản phẩm & Bài `#187` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-supply-chain-audit.webp` (`#153`) | `106.3 KB` | Trang chủ (`#21`) & Bài `#191` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-youth-climate-action.webp` (`#159`) | `132.3 KB` | Bài `#178` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-youth-green-career.webp` (`#157`) | `143.1 KB` | Sản phẩm & Bài `#177` | Ảnh minh họa biên tập nội bộ dự án học tập ESG Community (đã nén WebP, không watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-green-finance-sme-report.webp` (`#325`) | `49.5 KB` | Ảnh minh họa thứ 2 bài `#174, #175, #179, #184` | Ảnh biên tập AI tạo riêng cho dự án ESG Community (không logo/watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-solar-green-logistics.webp` (`#326`) | `76.3 KB` | Ảnh minh họa thứ 2 bài `#173, #191` | Ảnh biên tập AI tạo riêng cho dự án ESG Community (không logo/watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-youth-sustainability-workshop.webp` (`#327`) | `68.8 KB` | Ảnh minh họa thứ 2 bài `#177, #180, #181, #182, #187` | Ảnh biên tập AI tạo riêng cho dự án ESG Community (không logo/watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-women-stem-renewable.webp` (`#328`) | `65.7 KB` | Ảnh minh họa thứ 2 bài `#183, #185, #189` | Ảnh biên tập AI tạo riêng cho dự án ESG Community (không logo/watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-circular-epr-sorting.webp` (`#329`) | `66.2 KB` | Ảnh minh họa thứ 2 bài `#186, #192, #194` | Ảnh biên tập AI tạo riêng cho dự án ESG Community (không logo/watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-eco-tourism-lodge-vn.webp` (`#330`) | `119.1 KB` | Ảnh minh họa thứ 2 bài `#72, #178` | Ảnh biên tập AI tạo riêng cho dự án ESG Community (không logo/watermark) — **GPL-2.0-or-later** |
| `2026/12/esg-green-corporate-workplace.webp` (`#353`) | `101.2 KB` | Ảnh minh họa thứ 2 bài `#188, #190, #193` | Ảnh biên tập AI tạo riêng cho dự án ESG Community (không logo/watermark) — **GPL-2.0-or-later** |

---

## 4. Ghi nhận tham khảo mô hình nghiệp vụ

- Cấu trúc giáo dục & cộng đồng ESG (Knowledge Hub, Gói đào tạo Doanh nghiệp & Cá nhân, Cộng đồng Thực hành CoP) tham khảo mô hình công khai phục vụ mục đích học thuật, đồng thời tách biệt hoàn toàn thương hiệu, pháp nhân, giao diện mã nguồn và dữ liệu nội bộ của **ESG Community**.
