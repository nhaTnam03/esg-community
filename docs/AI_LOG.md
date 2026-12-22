# NHẬT KÝ SỬ DỤNG AI CÓ TRÁCH NHIỆM (RESPONSIBLE AI USAGE LOG)

> Tài liệu minh chứng cho tiêu chí **C10 — Dùng AI có trách nhiệm (0.5đ — Buổi 11)**.
> Nguyên tắc cốt lõi: **AI không thay thế kỹ sư/biên tập viên.** Mọi mã nguồn, cấu hình bảo mật, số liệu và nội dung do AI tạo ra đều phải qua vòng kiểm chứng thực tế (*Human-in-the-loop*: đọc log, kiểm tra DB, test trình duyệt, rà soát pháp lý) trước khi nghiệm thu.

---

## 1. Quy trình kiểm chứng AI của nhóm (4 bước bắt buộc)

1. **Đặt Prompt có ràng buộc:** Nêu rõ kiến trúc WordPress (Blocksy Child Theme, WooCommerce, WindPress), chuẩn bảo mật (sanitize, nonce, không hardcode secret) và phạm vi sửa đổi.
2. **Đọc & đối chiếu đầu ra:** Không copy-paste mù; kiểm tra file log (`logs/php/error.log`, `logs/wordpress-debug.log`), cấu trúc DB (`app/sql/local.sql`), hành vi thực tế trên trình duyệt/WP Admin.
3. **Ghi nhận lỗi/thiếu sót của AI:** Phân loại rõ *Bug kỹ thuật*, *Ảo giác/Sai dữ liệu (Hallucination)*, *Lỗ hổng bảo mật*, hoặc *Sao chép nhầm thương hiệu*.
4. **Sửa lỗi & xác nhận lại:** Tự viết/chỉnh sửa bản vá sạch, chạy `php -l`, kiểm tra trên môi trường thật và lưu commit/tài liệu đối chứng.

---

## 2. Các trường hợp kiểm chứng & sửa lỗi AI thực tế trong dự án

### Case #01 — Tính năng Ví Xu (Coin Wallet) để lại bảng rác & lỗi `dbDelta` trong log PHP

- **Thời điểm & Bối cảnh:** Giai đoạn xây dựng hệ thống tài khoản và điểm thưởng (03/12/2026).
- **Đã hỏi AI gì (Prompt tóm tắt):** *"Tạo hoặc dọn dẹp module tài khoản thành viên và luồng thanh toán đơn giản cho WordPress + WooCommerce, loại bỏ phần Ví Xu không dùng nữa để code gọn dễ bảo vệ vấn đáp."*
- **AI đã làm sai / thiếu gì:**
  1. AI xóa lớp PHP `ESG_Coin_Wallet` khỏi thư mục `mu-plugins/`, nhưng **không viết script dọn bảng và options trong MySQL** (`uninstall` / cleanup).
  2. Trong lần chạy `ESG_Coin_Wallet::install_schema` trước đó qua WP-CLI, AI gọi `dbDelta()` sai quy ước định dạng khiến MySQL báo lỗi lặp lại nhiều lần.
- **Bằng chứng kiểm tra thực tế (Verification):**
  - Đọc `logs/php/error.log` (dòng `160–177`, timestamp `[03-Dec-2026 03:39:00 UTC]`): ghi nhận **3 lần liên tiếp** lỗi `WordPress database error Table 'wp_esg_coin_wallets' already exists for query CREATE TABLE wp_esg_coin_wallets ... made by ... ESG_Coin_Wallet::install_schema, dbDelta`.
  - Kiểm tra `app/sql/local.sql` (dòng `667–715` và `1256–1257`): vẫn còn nguyên 2 bảng mồ côi `wp_esg_coin_ledger`, `wp_esg_coin_wallets` và 2 bản ghi `wp_options` là `esg_coin_wallet_route_version`, `esg_coin_wallet_schema_version`.
- **Con người đã sửa như thế nào:**
  - Ghi nhận toàn bộ bảng/option mồ côi vào danh sách vệ sinh DB trước khi đóng gói sao lưu & deploy live.
  - Bổ sung công cụ dọn sạch an toàn (được bảo vệ bởi `manage_options` + `wp_nonce`) trong plugin `esg-rubric-suite` (`Settings -> ESG Rubric Suite`) để kiểm tra và xóa an toàn `wp_esg_coin_wallets`, `wp_esg_coin_ledger` và `esg_coin_wallet_*` khỏi database.

---

### Case #02 — Script đồng bộ nội dung/media trên Windows làm hỏng đường dẫn ảnh (`ID=203..218`) và lỗi Regex

- **Thời điểm & Bối cảnh:** Giai đoạn tạo hàng loạt bài viết & nhập media từ script PHP chạy trên Windows (02–03/12/2026).
- **Đã hỏi AI gì (Prompt tóm tắt):** *"Viết script PHP tự động nạp bộ ảnh ESG vào WordPress Media Library, tạo 20+ bài viết chuẩn SEO và đồng bộ đường dẫn nội dung."*
- **AI đã làm sai / thiếu gì:**
  1. **Lỗi tương thích Windows path khi ghi SQL/postmeta:** Đường dẫn tuyệt đối trên Windows chứa dấu `\` (`C:\Users\Nam\Local Sites\...`) không được chuẩn hóa qua `wp_normalize_path()` hoặc chuẩn bị bằng `$wpdb->prepare()` / `wp_insert_attachment()` đúng cách, dẫn tới dấu `\` bị nuốt sạch thành chuỗi chết `c:UsersNamLocal Sites...`.
  2. **Lỗi Regex & PHP 8.2 Deprecation:** Trong script `sync_full_doc_ecovadis_rebuild.php` (chạy dưới PHP `8.2.29`), AI viết pattern `preg_replace_callback` thiếu delimiter/escape cho dấu `?` và truyền `null` vào `preg_replace()`.
- **Bằng chứng kiểm tra thực tế (Verification):**
  - Kiểm tra `app/sql/local.sql` (dòng `2120–2166`): phát hiện **16 bản ghi attachment (`post_id = 203` đến `218`, `meta_id = 1070..1116`)** lưu giá trị `_wp_attached_file` lỗi dạng `'c:UsersNamLocal...'`.
  - Đọc `logs/wordpress-debug.log` (dòng `4–47`, timestamp `[02-Dec-2026 23:59:23 UTC]`): ghi nhận hàng loạt `PHP Warning: preg_replace_callback(): Unknown modifier '?'` tại dòng `1332` và `PHP Deprecated: preg_replace(): Passing null to parameter #3 ($subject)` tại dòng `1345`.
  - Đọc bảng bài viết trong DB: `0/22` bài viết có thẻ `<img>` trong phần thân (`post_content`), và `2` bài (`ID=175, 193`) thiếu thẻ `<h2>`.
- **Con người đã sửa như thế nào:**
  - Không giữ lại script tạm có lỗi trong mã nguồn chính thức của website.
  - Đánh dấu xóa 16 bản ghi attachment lỗi (`ID=203..218`) khỏi Media Library, sử dụng chuẩn `wp_upload_dir()` + `wp_normalize_path()` cho mọi thao tác media về sau.
  - Lên danh sách biên tập thủ công bổ sung `<h2>` cho các bài thiếu cấu trúc và chèn ảnh nội dung kèm `alt` tiếng Việt.

---

### Case #03 — AI cấu hình Security Header CSP quá chặt làm chặn Google Analytics (GA4) và API Chatbot

- **Thời điểm & Bối cảnh:** Rà soát bảo mật HTTP headers trong `app/public/wp-content/mu-plugins/esg-community-core.php` và tích hợp GA4 / AI Chatbot (Tiêu chí A4, B8, Điểm cộng).
- **Đã hỏi AI gì (Prompt tóm tắt):** *"Thêm các HTTP Security Headers chuẩn bảo mật cho WordPress (X-Frame-Options, Referrer-Policy, Content-Security-Policy) để chống XSS và clickjacking."*
- **AI đã làm sai / thiếu gì:**
  - Trong `ESG_Community_Core::send_security_headers()` (vị trí trước bản vá `esg-community-core.php:274–298`), AI sinh ra header `Content-Security-Policy` khóa cứng `script-src` chỉ nhận `'self'` (kèm `'unsafe-inline' 'unsafe-eval'`) và `connect-src` chỉ nhận `'self' blob:`.
  - **Hậu quả 1 (Block GA4):** Khi gắn thẻ Google Analytics 4 (`https://www.googletagmanager.com/gtag/js`), trình duyệt sẽ **chặn hoàn toàn** việc tải `gtag.js` và chặn request gửi dữ liệu về `google-analytics.com`!
  - **Hậu quả 2 (Mâu thuẫn bảo mật):** Dù khóa domain ngoài, AI lại bỏ qua việc đồng bộ với chính sách gọi REST/API nội bộ và Nginx config.
- **Bằng chứng kiểm tra thực tế (Verification):**
  - Đọc trực tiếp `app/public/wp-content/mu-plugins/esg-community-core.php` (trước bản vá dòng `285–297`): xác nhận `script-src` không có `https://www.googletagmanager.com` và `connect-src` không có `https://*.google-analytics.com` / `https://*.analytics.google.com`.
- **Con người đã sửa như thế nào:**
  - Cập nhật `send_security_headers()` cho phép có kiểm soát `https://www.googletagmanager.com` trong `script-src` và `https://*.google-analytics.com`, `https://*.analytics.google.com`, `https://www.googletagmanager.com` trong `connect-src` / `img-src`.
  - Giữ các lời gọi LLM (Gemini/Claude/Ollama) chạy **qua PHP backend REST API cùng origin** (`/wp-json/esg-ai/v1/chat`) kết hợp `ESG_MCP_Server` (`/wp-json/esg-ai/v1/mcp`) thay vì gọi thẳng từ trình duyệt, vừa tuân thủ CSP chặt chẽ vừa bảo vệ tuyệt đối API key ở server.

---

### Case #04 — "Bẫy môi trường Production" làm biến mất cổng VietQR và lỗi sao chép pháp nhân DOC ở Footer/Blog

- **Thời điểm & Bối cảnh:** Kiểm toán toàn diện logic E-commerce (A2), Nội dung (A3) và Pháp lý (B7) trước khi deploy ra tên miền `.id.vn`.
- **Đã hỏi AI gì (Prompt tóm tắt):** *"Xây dựng trang chủ, chân trang, bài blog mẫu và cổng thanh toán VietQR mô phỏng cho dự án website ESG theo mô hình Dear Our Community."*
- **AI đã làm sai / thiếu gì:**
  1. **Lỗi logic ẩn thanh toán khi lên mạng thật:** Trong `class-esg-vietqr.php` (trước bản vá: `10–12`, `494–499`, `584–587`), AI viết hàm `ESG_VietQR::is_public_environment()` trả về `true` nếu `WP_ENVIRONMENT_TYPE` không phải `local`/`development`. Vì `wp-config.php` mặc định dùng `'production'` trên host thật, nên ngay khi deploy lên `.id.vn`, cổng `WC_Gateway_ESG_Online` **tự biến mất khỏi Checkout** và trang Thank You **không hiện mã QR** — khiến site chỉ còn 1 phương thức thanh toán (`bacs`), rớt tiêu chí A2 (`>= 2` phương thức thanh toán thử)!
  2. **Lỗi đạo văn/mạo danh pháp nhân từ web tham chiếu:** Trong `render_doc_footer_showcase()` (trước bản vá: `esg-community-core.php:1772–1778`), AI giữ nguyên số ĐKKD `0317197732`, địa chỉ `92A Nguyễn Hữu Cảnh`, đại diện `Nguyễn Doãn Lê Huy`, và đường dẫn xác thực Bộ Công Thương `online.gov.vn/...` của **Dear Our Community**, chỉ đổi tên thành `CÔNG TY TNHH ESGCOMMUNITY`. Tương tự, 4 bài blog (`ID=175, 188, 189, 190`) còn sót tin tuyển dụng/email của DOC (`crystal@dearourcommunity.com`) và 1 bài (`ID=179`) lạc sang tiếng Anh.
- **Bằng chứng kiểm tra thực tế (Verification):**
  - Đọc trực tiếp `class-esg-vietqr.php` và `esg-community-core.php` trước khi vá.
  - Đối chiếu HTML thực tế của `dearourcommunity.com/vi` (xác nhận ĐKKD `0317197732` thuộc về DOC) và kiểm tra `wp_posts` trong `app/sql/local.sql`.
- **Con người đã sửa như thế nào:**
  - Chuẩn hóa **100% Đơn Online** trong `class-esg-vietqr.php` & `class-esg-checkout-flow.php`: thêm `is_gateway_blocked_in_env()` tôn trọng `test_mode` (mặc định `'yes'`), tách thêm cổng Online thứ 2 độc lập `WC_Gateway_ESG_EWallet_Sandbox` (`esg_ewallet_sandbox` — MoMo/VNPay/Visa Sandbox) bên cạnh `esg_online_pay` (VietQR) và `bacs`, tắt hoàn toàn `cod`, và bổ sung nút xác nhận test 1-click (`handle_sandbox_confirm_payment`) + tải PDF ngay trên trang Cảm ơn (`#esg-thankyou-downloads`).
  - Xóa toàn bộ ĐKKD `0317197732`, địa chỉ thật và badge Bộ Công Thương giả định khỏi `render_doc_footer_showcase()`; làm sạch `22/22` bài viết và thay 20 logo đối tác thật trên Trang `#21`.

---

### Case #05 — AI sửa tay file Cache của WindPress, trùng khối Related Posts & ngăn AI Chatbot bịa giá bằng MCP Server

- **Thời điểm & Bối cảnh:** Kiểm toán tích hợp Child Theme `blocksy-child`, `mu-plugins` và Trợ lý AI Chatbot (`esg-rubric-suite`).
- **Đã hỏi AI gì (Prompt tóm tắt):** *"Tích hợp Blocksy Child Theme, Related Posts, nút Zalo/FB và AI Chatbot tư vấn gói ESG trên WordPress."*
- **AI đã làm sai / thiếu gì:**
  1. **Sửa thẳng vào file cache sinh tự động:** Do WindPress chỉ quét post/page/block, AI từng chèn tay đoạn `/* === ESG MODULES TAILWIND EXT START === */` vào `uploads/windpress/cache/tailwind.css:305–482` (sẽ mất khi Rebuild Cache), đặt sai neo `#san-pham` thay vì `#bang-gia`, và ẩn nút Zalo khỏi Trang Liên hệ/Footer.
  2. **Xung đột nhân đôi Related Posts khi tích hợp đa module:** Khi ghép `blocksy-child` (bật `theme_mod_single_blog_post_has_related_posts = 'yes'`) cùng `esg-community-core.php` (`enhance_single_post_prose()` đã chèn `<section class="esg-related-posts">`), trang bài viết bị xuất hiện **2 khối "Bài viết liên quan" liên tiếp**; đồng thời `design-tokens.css` gán `--theme-palette-color-4` thành màu xám nhạt làm đổi màu heading ngoài `.stitch-wp-wrap`.
  3. **Nguy cơ AI Chatbot bịa giá/mã giảm giá (Hallucination):** Chatbot thông thường chỉ đọc system prompt tĩnh, dễ bịa giá gói VND, đọc nhầm mã giảm giá chưa kích hoạt, hoặc nhắc tới giao hàng COD dù hệ thống chỉ bán Đơn Online.
- **Bằng chứng kiểm tra thực tế (Verification):**
  - Kiểm toán chéo giữa `blocksy-child/functions.php`, `blocksy-child/assets/css/design-tokens.css`, `esg-community-core.php`, và thiết kế kiến trúc chatbot.
- **Con người đã sửa như thế nào:**
  - Tách 3 tầng token sạch trong `blocksy-child/assets/css/design-tokens.css` (giữ `--theme-palette-color-4: var(--color-foreground-body)`), bổ sung guard trong `blocksy-child/functions.php` trả về `'no'` cho Blocksy `.ct-related-posts` khi `ESG_Community_Core::enhance_single_post_prose` đang chạy, và cập nhật `windpress/data/main.css` đúng chuẩn `@theme`.
  - Xây dựng **WordPress MCP Server (`ESG_MCP_Server`, `/wp-json/esg-ai/v1/mcp`)** gồm 5 công cụ chỉ đọc truy vấn dữ liệu sống (`search_esg_packages`, `search_esg_articles`, `list_active_coupons`, `get_online_order_guide`, `lookup_online_order_status`), buộc `ESG_AI_Chatbot` luôn gọi `ESG_MCP_Server::dispatch_for_prompt()` để Neo dữ liệu thật (*grounded context*) trước khi trả lời.

---

## 3. Nhật ký kiểm chứng bổ sung (Buổi 11–12)

| Lần | Thành viên | Nhiệm vụ & Prompt tóm tắt | AI sai / thiếu gì? | Cách tự kiểm tra thực tế | Kết quả đã sửa (File / Post ID / Commit) |
|---|---|---|---|---|---|
| #06 | Hoàng Nhật Nam | Kiểm thử Pre-Launch QA (`woocommerce_get_country_locale` & nút nổi mobile) | AI chỉ set `required = false` trong `woocommerce_checkout_fields`, bỏ sót lớp `woocommerce_get_country_locale` khiến `billing_address_1` và `billing_city` vẫn hiện dấu `*` bắt buộc cho sản phẩm số; nút nổi Zalo/FB đè lên tab "Đăng nhập" trên mobile `375×667`. | Kiểm tra DOM & ảnh chụp màn hình trên trình duyệt (`375×667`), đối chiếu trực tiếp `class-esg-checkout-flow.php` và `esg-community-core.php`. | Thêm filter `woocommerce_default_address_fields` + `woocommerce_get_country_locale`, ẩn/hiện khối VAT theo checkbox `#esg_need_vat`, ẩn `.esg-floating-dock` ở các trang `/dang-nhap/`, `/dang-ky/`, `/tai-khoan/` và thêm dòng hướng dẫn mật khẩu mạnh. |
| #07 | Hoàng Nhật Nam | Đối chiếu file giao khách `uploads/esg-downloads/` & phân quyền bảo mật (Rubric A3, B8) | 7 file PDF cũ chỉ là bản tóm tắt 1–2 trang không dấu (còn ký tự lỗi `CoP\`, `later\`), CSV chỉ có 13/40 tiêu chí trong khi mô tả sản phẩm ghi "PDF 85 trang"; còn user `Admin` mặc định lộ qua `/wp-sitemap-users-1.xml` và file `local-by-flywheel-live-link-helper.php` chưa bị chặn trong `.gitignore`. | Giải nén kiểm tra stream PDF, đếm dòng CSV, gọi HTTP `/wp-sitemap-users-1.xml` và chạy `SELECT` chỉ đọc trên DB. | Sinh mới 7 PDF tiếng Việt có dấu + CSV đủ 40 tiêu chí (UTF-8 BOM), đồng bộ đúng số trang thực tế trên mô tả `Gói B`/`Toolkit`, xóa user `Admin` sang `esg_nam_admin`, tạo 3 role demo (`editor`, `shop_manager`, `customer`), tắt `users` sitemap và bổ sung `.gitignore` + bộ lọc ZIP backup. |
| #08 | Hoàng Nhật Nam | Nâng cấp UX Cố vấn, Về chúng tôi, Checkout 2 bước & Phân trang Blog | Nếu sao chép nguyên văn chữ/tên/ảnh người thật từ trang tham khảo sẽ vi phạm bản quyền & Rubric A3/B7; đồng thời rule CSS `#7C3AED !important` trên `button[data-esg-cat][aria-pressed="true"]` xung đột với kiểu nút lọc đen `#111111` mới. | Kiểm tra DOM & CSS precedence, đối chiếu bản quyền, chạy `php -l` và kiểm thử giao diện trực tiếp qua trình duyệt. | Tạo `class-esg-mentors.php` với 6 hồ sơ cố vấn & 3 thành viên hư cấu ghi rõ minh họa, viết lại 100% nội dung gốc cho 6 section `/gioi-thieu/`, tách rule `[data-esg-cat]` sang `#111111`, thêm phân trang `« ‹ 1..4 › »`, 5 trang hub mới (`/nguoi-huong-dan/`, `/e-learning/`, `/toolkit/`, `/media/`, `/huong-dan-su-dung/`) và 14 ảnh WebP mới (`11–98 KB`). |

---

## 4. Nhật ký kiểm chứng Live & hoàn thiện Rubric (22/12/2026)

### Case #09 — AI báo "đã đạt" theo self-audit nội bộ nhưng thiếu cấu hình live (GA4/GSC, cập nhật, backup/restore, PageSpeed, index)

- **Thời điểm & Bối cảnh:** Rà soát toàn bộ Rubric OSS 40% và tự đăng nhập WordPress Admin live `https://esgcommunity.id.vn/` để hoàn tất các tiêu chí còn thiếu (A3, A4, B8, B9).
- **Đã hỏi AI gì (Prompt tóm tắt):** *"Kiểm tra toàn dự án, tự đăng nhập bằng tài khoản đã cấp để làm nốt các tiêu chí Rubric còn thiếu, tự kiểm chứng rồi đồng bộ GitHub và báo cáo phát hiện."*
- **AI đã làm sai / thiếu gì:**
  1. **Self-audit chỉ kiểm tra cấu hình nội bộ, không kiểm tra tích hợp live:** Bảng `ESG Rubric Suite` báo A4 "ĐẠT" khi token GSC/GA4 mới chỉ được lưu trong option nội bộ; HTML live chưa hề có `gtag.js` hay thẻ xác minh Google. Tương tự, mục Bonus báo "ĐẠT" dựa trên class/tool schema trong khi endpoint `/wp-json/esg-ai/v1/mcp` live trả `503` do thiếu `ESG_MCP_TOKEN` và chatbot chưa có API key LLM (chỉ trả lời `provider: faq`).
  2. **Bỏ sót trạng thái vận hành:** Live còn 3 bản cập nhật (Blocksy, Blocksy Companion, WooCommerce), thư mục backup live trống (bản local không nằm trên host), và PageSpeed API không key bị `429` do hết quota dùng chung.
  3. **Gửi sitemap GSC chưa đúng:** Lần đầu nhập đường dẫn tương đối `wp-sitemap.xml` khiến GSC báo "Không thể tìm nạp"; phải gửi lại URL đầy đủ `https://esgcommunity.id.vn/wp-sitemap.xml` mới thành công (64 URL). Yêu cầu lập chỉ mục cũng bị giới hạn hạn ngạch ngày của Google (đã gửi thành công 11 URL trước khi chạm hạn ngạch).
- **Bằng chứng kiểm tra thực tế (Verification):**
  - HTML live có `googletagmanager.com/gtag/js?id=G-K8CCKPQQZ7` và `<meta name="google-site-verification" content="Z47-su_kCiYU_fLP_q4BGPkZMPkQ0lDlEMzAQyP58DA">`; GSC báo xác minh thành công bằng Google Analytics + Thẻ HTML, sitemap "Thành công — 64 trang đã khám phá".
  - WP Admin `update-core.php` báo WordPress 7.2 mới nhất, 0 plugin/theme chờ cập nhật; self-audit `ESG Rubric Suite` chuyển toàn bộ sang ĐẠT.
  - Backup live `esg-db-20261222-074400-live-verified-20261222.sql.gz` (53 bảng, 3.576 dòng, 5 MB SQL, SHA-256 `4475d5cd9783...`) + ZIP mã nguồn vượt qua `verify_backup`; khôi phục thử live thành công 157 câu lệnh SQL, tự tạo bản chụp an toàn `esg-db-20261222-074446-pre-restore.sql.gz`; frontend sau khôi phục vẫn HTTP 200 và giữ nguyên GA4/GSC.
  - PageSpeed Insights (Lighthouse 13.9.0, mobile, 22/12/2026 14:45 GMT+7): **Performance 80/100** (FCP 3,1s; LCP 4,2s; TBT 0ms; CLS 0; SI 3,3s), Accessibility 97, Best Practices 100, SEO 92.
  - Kiểm thử live: CAPTCHA toán học trả lỗi `Bảo mật: Kết quả phép tính xác minh chưa đúng hoặc đã hết hạn.` khi nhập sai; chatbot REST trả `200` (`provider: faq`, có `mcp_tools`); `/thanh-toan/` rỗng chuyển về `/gio-hang/`; thêm sản phẩm `#16` vào giỏ rồi mở `/thanh-toan/` thấy đủ 2 cổng `esg_online_pay` (VietQR) và `bacs`, giỏ có ô nhập mã giảm giá; WooCommerce Admin có 2 mã `esg10` (đã dùng 1) và `esg50k`; trang Tài khoản có đủ 4 user/role (`esg_nam_admin` — Quản lý, `esg_editor_demo` — Biên tập viên, `esg_shop_demo` — Quản lý cửa hàng, `esg_customer_demo` — Khách hàng); các trang chính, blog, tìm kiếm, liên hệ đều HTTP 200; Zalo/Facebook và JSON-LD hiện diện; HTTP chuyển HTTPS 301, TLS 1.3 (Let's Encrypt, hạn 22/03/2027), robots.txt 200 và sitemap index 200 (5 sitemap con).
- **Con người đã sửa như thế nào:**
  - Tạo GA4 account/property/stream qua Google Account đang đăng nhập, lưu `G-K8CCKPQQZ7` + token xác minh vào `ESG Rubric Suite`; tạo & xác minh property GSC, gửi lại sitemap URL đầy đủ thành công, gửi yêu cầu index cho trang chủ + blog + 9 bài (phần còn lại theo sitemap).
  - Cập nhật thành công 2 plugin và theme Blocksy qua WP Admin live; tạo backup đầy đủ (SQL + mã nguồn), kiểm tra toàn vẹn và khôi phục thử live; đo PageSpeed mobile qua giao diện PageSpeed Insights.
  - Cập nhật README (phiên bản, trạng thái live 22/12/2026) và bổ sung Case #09 này vào AI_LOG; đồng bộ nhóm file cấu hình mẫu `conf/` còn thiếu lên Git. Ghi nhận trung thực các điểm cần theo dõi: Google index cần thêm thời gian, MCP token/API key LLM chưa cấu hình trên live, và lịch sử Git hiện chỉ có 1 tác giả.
