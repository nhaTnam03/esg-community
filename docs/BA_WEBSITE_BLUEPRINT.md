# BẢN PHÂN TÍCH NGHIỆP VỤ & KIẾN TRÚC TRIỂN KHAI WEBSITE ESG COMMUNITY (SENIOR BA BLUEPRINT)

> **Vai trò tài liệu:** Phân tích bản chất toàn diện các yêu cầu đánh giá môn học/dự án (12 tiêu chí Rubric A1–C12 + Điểm cộng +1đ + Quy tắc trừ điểm), đối chiếu mô hình tham chiếu **Dear Our Community (`/vi`)** với kiến trúc thực tế của nền tảng **ESG Community (WordPress 7.1.5 + WooCommerce 11.3.1 + Blocksy Child + WindPress)**, qua đó chỉ rõ *"bản chất phải làm thế nào"* để không chỉ **Đạt** mà còn **Đáp ứng Tốt / Xuất sắc** và bảo vệ thành công khi vấn đáp.

---

## MỤC LỤC
1. [Định vị BA & Đối chiếu Mô hình Nghiệp vụ (DOC vs ESG Community)](#1-định-vị-ba--đối-chiếu-mô-hình-nghiệp-vụ-doc-vs-esg-community)
2. [Phân tích "Bản chất" 12 Tiêu chí Rubric + Điểm cộng + Điểm trừ](#2-phân-tích-bản-chất-12-tiêu-chí-rubric--điểm-cộng--điểm-trừ)
3. [Ma trận Hiện trạng (As-Is) vs Kiến trúc Khắc phục (To-Be)](#3-ma-trận-hiện-trạng-as-is-vs-kiến-trúc-khắc-phục-to-be)
4. [Đặc tả Chức năng (User Stories & Acceptance Criteria)](#4-đặc-tả-chức-năng-user-stories--acceptance-criteria)
5. [Kiến trúc Design System 3 Tầng & Chiến lược UI/UX – PageSpeed Mobile](#5-kiến-trúc-design-system-3-tầng--chiến-lược-uiux--pagespeed-mobile)
6. [Playbook Thực thi Theo Từng Buổi (Buổi 2 → Buổi 12) & Ngân hàng Vấn đáp](#6-playbook-thực-thi-theo-từng-buổi-buổi-2--buổi-12--ngân-hàng-vấn-đáp)

---

## 1. Định vị BA & Đối chiếu Mô hình Nghiệp vụ (DOC vs ESG Community)

### 1.1. Bản chất bài toán kinh doanh (Business Problem)
Một website ESG không phải là "shop bán hàng thông thường" hay "blog cá nhân đơn lẻ". Dưới góc độ Business Analyst, nó là một **Nền tảng Tri thức & Chuyển đổi Đa luồng (Knowledge-to-Commerce & B2B/B2C Lead Generation Platform)** phục vụ hai nhóm khách hàng có hành trình khác hẳn nhau:
1. **Khối Cá nhân / Người trẻ (B2C):** Cần lộ trình tiếp cận ESG dễ hiểu, nội dung định hướng nghề nghiệp bền vững, khóa học nền tảng chi phí hợp lý và cộng đồng trao đổi (Facebook Group / Zalo / CoP).
2. **Khối Doanh nghiệp SMEs & Đối tác (B2B):** Cần bằng chứng năng lực/uy tín (*Social Proof*), công cụ tự đánh giá nhanh (Quickscan / Checklist), gói đào tạo nhân sự theo ngành (*Sản xuất, Thương mại, F&B, Bán lẻ & Dịch vụ*), hóa đơn VAT, và kênh liên hệ/tư vấn trực tiếp cho gói triển khai chuyên sâu.

### 1.2. Đối chiếu mô hình tham chiếu (`dearourcommunity.com/vi`) vs `ESG Community` (WordPress)
Khi khảo sát thực tế `https://www.dearourcommunity.com/vi` (chạy Next.js + LiteSpeed) và đối chiếu sang hệ sinh thái WordPress của dự án:

| Trụ cột nghiệp vụ | Mô hình tham chiếu `dearourcommunity.com/vi` | Thiết kế tương ứng trên `ESG Community` (WordPress) | Điểm cải tiến BA (Khác biệt & Tốt hơn bản gốc) |
|---|---|---|---|
| **Cấu trúc điều hướng (IA)** | Top Nav (`Trang Chủ`, `Chúng Tôi Cung Cấp`, `Về Chúng Tôi`, `Kiến Thức`, `Người Hướng Dẫn`, `Cộng Đồng`, `Media` — đang "Sắp Ra Mắt", `Liên Hệ`, `EN`). | Top Nav tinh gọn (`Trang Chủ`, `Giải Pháp & Bảng Giá`, `Giới Thiệu`, `Blog & Kiến Thức`, `Liên Hệ`, tìm kiếm `?s=`, giỏ hàng AJAX, tài khoản). | Loại bỏ hoàn toàn trang rỗng kiểu *"Sắp Ra Mắt"*; sửa link neo `#bang-gia` & `?tab=individual` hoạt động chính xác; bổ sung `<main id="main-content">` & `skip-link` (khắc phục lỗi thiếu `<main>` của DOC). |
| **Danh mục Sản phẩm / Dịch vụ** | **B2B:** `Gói A` (1M/tài khoản, 4 ngành), `Gói B` (4M/tài khoản + Quickscan + Toolkit), `Gói C` (CoP), `Gói P` (Đối tác).<br>**Cá nhân:** `Gói A/B/C/C+`.<br>**CoP:** `Explorer` (8M/năm), `Practitioner` (12M/năm), `Partner` (25M/năm). | **14 sản phẩm WooCommerce (100% Đơn Online)** (4 B2B, 4 Cá nhân, 3 CoP, 1 Toolkit PDF, 2 Add-ons): 12 sản phẩm ảo tải tài liệu số (`VND`), 2 gói cao cấp (`Gói C`, `Gói P`) luồng yêu cầu tư vấn (`_esg_pkg_is_contact`). | Áp dụng quy trình **Đơn Online thuần túy** (tắt COD & địa chỉ ship vật lý): `>= 2` cổng Online (`esg_online_pay` VietQR + `esg_ewallet_sandbox` MoMo/VNPay/Visa + `bacs`), coupon `ESG10`/`ESG50K`, hóa đơn VAT B2B (`ESG_Checkout_Flow`), xác nhận test 1-click & tải PDF tức thì tại trang Cảm ơn (`#esg-thankyou-downloads`). |
| **Knowledge Hub & SEO Blog** | `/vi/knowledge-hub` (12 chip lọc chủ đề), `/vi/blog` (phân trang `1..6`, tag chuyên mục), JSON-LD `WebSite`/`Organization`, OG/hreflang. | **22 bài viết tiếng Việt sạch thương hiệu** qua 5 chuyên mục (*Đối thoại xã hội, Kiến thức ESG, Cơ hội nghề nghiệp, Phân tích thị trường, Phỏng vấn chuyên gia*), mỗi bài đủ `H2` & `<figure><img>`, `[esg_blog_hub]` lọc chuyên mục + `?s=` search. | Bổ sung **Bài viết liên quan** ở cuối bài (`enhance_single_post_prose()` + guard chống trùng trong `blocksy-child`), lọc trang tiện ích khỏi `/wp-sitemap.xml`, và xuất Meta Description + Canonical + OG + JSON-LD `Organization/Article` qua `ESG_SEO_Analytics`. |
| **Chuyển đổi & Hỗ trợ AI** | Form liên hệ, email, FB Group, (nhưng thiếu chatbot tương tác & thiếu e-commerce checkout tích hợp trực tiếp). | Form `[esg_contact_form]` (lưu CPT `esg_inquiry` + nonce + honeypot + rate-limit), nút **Zalo OA + Facebook** đa điểm chạm, + **WordPress MCP Server (`ESG_MCP_Server`) & AI Chatbot ESG** (`/wp-json/esg-ai/v1/mcp` & `/chat`). | Chuyển đổi liền mạch 2 tốc độ: **Self-serve** (mua Online dùng Coupon `ESG10`/`ESG50K` + VietQR/eWallet Sandbox) và **High-touch** (Form tư vấn B2B + Zalo/FB + AI Chatbot đọc dữ liệu sống qua MCP Server). |

> [!IMPORTANT]
> **Nguyên tắc ranh giới pháp lý BA:** Học hỏi *cấu trúc nghiệp vụ và luồng trải nghiệm*, tuyệt đối **KHÔNG** sao chép danh tính pháp nhân (ĐKKD `0317197732`, địa chỉ `92A Nguyễn Hữu Cảnh`, badge `online.gov.vn`), bài tuyển dụng, hay logo đối tác như thể tổ chức thật của mình. Đây là lỗi chí mạng đã được phát hiện trong kiểm toán và xử lý ở phần To-Be.

---

## 2. Phân tích "Bản chất" 12 Tiêu chí Rubric + Điểm cộng + Điểm trừ

### 2.0. Toán học Điểm số Rubric: "Nếu làm chuẩn có được max 10 điểm không?"

Câu trả lời ngắn gọn của BA: **CÓ — hoàn toàn có thể đạt tối đa `10.0 / 10.0` điểm** nếu nhóm kết hợp hoàn thành chuẩn 12 tiêu chí (A–C) **cộng thêm phần Điểm cộng (`+1.0đ`)** và **tránh tuyệt đối 2 quy tắc điểm trừ**. Cụ thể:

| Nhóm tiêu chí | Các đầu mục thành phần | Cách tính điểm & Ý nghĩa thực chiến |
|---|---|---|
| **Phần A — Giao diện, Chức năng, Nội dung, Tùy biến (`3.5đ`)** | `A1 (0.5đ)` + `A2 (1.0đ)` + `A3 (1.0đ)` + `A4 (1.0đ)` | **Cốt lõi sản phẩm (Product Core).** Chấm trực tiếp trên website đang chạy về tính năng, dữ liệu thật, độ sạch thương hiệu và độ hoàn chỉnh SEO/GA4/GSC. |
| **Phần B — Vận hành, Git, Bản quyền, Bảo mật, SEO/Tốc độ (`2.5đ` theo 5 mục `0.5đ` / khung tổng `3.0đ`)** | `B5 (0.5đ)` + `B6 (0.5đ)` + `B7 (0.5đ)` + `B8 (0.5đ)` + `B9 (0.5đ)` | **Kỷ luật kỹ thuật & vận hành.** Lưu ý: theo khung rubric tổng (`A 3.5 + B 3.0 + C 3.5 = 10.0`), tổng 3 phần là `10.0đ`; còn nếu cộng đúng 5 đầu mục `0.5đ` trong bảng tóm tắt (`5 × 0.5 = 2.5đ`) thì tổng cứng `A + B + C = 9.5đ`. |
| **Phần C — AI có trách nhiệm, Vấn đáp, Thao tác tại chỗ (`3.5đ`)** | `C10 (0.5đ)` + `C11 (1.5đ)` + `C12 (1.5đ)` | **Năng lực làm chủ của sinh viên.** Riêng Vấn đáp + Thao tác tại chỗ đã chiếm `3.0đ` (30% tổng điểm) — chống tình trạng thuê/nhờ AI làm hộ mà không hiểu. |
| **Điểm cộng (`+1.0đ` tối đa, tổng không quá `10.0`)** | AI Chatbot tích hợp website (Buổi 11) + Gửi PR mã nguồn mở (Buổi 8) | **Vũ khí chiến lược để chạm `10/10`:** Kể cả khi phần nền tính là `9.5đ` hoặc nhóm bị trừ nhẹ `0.5–1.0đ` ở một lỗi nhỏ ngoài ý muốn, `+1.0đ` điểm cộng giúp kéo tổng điểm lên **`10.0/10.0`** (chặn trần theo quy chế `tổng <= 10`). |
| **Điểm trừ & Mất điểm (`-1.0đ` / `0đ` phần không hiểu)** | Lộ `wp-config.php`/mật khẩu/API key hoặc dùng bản nulled (`-1.0đ`); không giải thích được phần nào (`0đ` phần đó) | **Điểm nghẽn chí mạng:** Chỉ cần lỡ đẩy `wp-config.php` lên GitHub là bị trừ thẳng `-1.0đ`, còn không giải thích được code sẽ mất trắng `A4 (1.0đ)` hoặc `C11/C12 (3.0đ)`. |

> [!TIP]
> **Chiến lược giữ trọn `10.0đ`:** Nhóm đã được trang bị sẵn **WordPress MCP Server (`ESG_MCP_Server`) + AI Chatbot đa backend** (cho phần Điểm cộng AI) và `.gitignore` chặn bí mật (tránh `-1.0đ`). Việc quyết định `10/10` nằm ở: (1) gửi 1 Pull Request OSS thật ở Buổi 8, (2) đưa site lên `.id.vn` + HTTPS + index đủ `>= 20` bài + PageSpeed Mobile `>= 50`, và (3) từng thành viên hiểu thuộc lòng phần mình phụ trách để qua trọn `C11 + C12`.

---

Trong phần này, từng tiêu chí được mổ xẻ theo 5 chiều: **(1) Tại sao giảng viên chấm tiêu chí này (Bản chất)?**, **(2) Mức Đạt vs Mức Tốt/Xuất sắc**, **(3) Cách GV kiểm tra thực tế**, **(4) Bẫy sinh viên hay rớt**, và **(5) Giải pháp kiến trúc chuẩn**.

---

### A1. Giao diện & đáp ứng (0.5đ — Buổi 2)
- **Bản chất:** Kiểm tra tư duy tổ chức thông tin (IA) và tính khả dụng đa thiết bị. Website phải mang bản sắc đúng chủ đề ESG (chuyên nghiệp, tin cậy, xanh/hiện đại), điều hướng rõ ràng và *dùng được mượt mà trên màn hình điện thoại (375px–390px) lẫn máy tính (1280px–1440px)* — không phải cài theme mặc định rồi để mặc sống chết.
- **Đạt vs Tốt/Xuất sắc:**
  - *Đạt:* Chủ đề nhận diện rõ, menu không bị vỡ/chồng chéo, hiển thị đủ nội dung trên Mobile & Desktop.
  - *Tốt/Xuất sắc:* Có hệ thống Design Token 3 tầng thống nhất (không lỗi dấu tiếng Việt), nút bấm Mobile đạt tối thiểu `44x44px` với khoảng cách `>= 8px`, độ tương phản chữ/nền đạt WCAG AA (`>= 4.5:1`), sticky header có `scroll-padding-top` để không che tiêu đề khi nhảy anchor, hỗ trợ `prefers-reduced-motion` và phím `Tab/Escape` cho modal/menu.
- **Cách GV chấm:** Mở DevTools Responsive (`375px`, `768px`, `1440px`), bấm thử menu mobile, kiểm tra tràn ngang (`overflow-x`), kiểm tra menu dropdown và tương phản chữ.
- **Bẫy thường gặp:** Dropdown menu bị lệch, link menu trỏ sai ID (`#san-pham` trong khi trang dùng `#bang-gia`), nút mobile `38x38px` quá nhỏ gây bấm nhầm, chữ xám nhạt `/40` khó đọc trên nền sáng.
- **Giải pháp kiến trúc:** Chuẩn hóa trong `blocksy-child/assets/css/design-tokens.css` & `esg-ui.css` + đồng bộ link/tab trong `esg-community-core.php`.

---

### A2. Chức năng theo chủ đề (1.0đ — Buổi 2)
- **Bản chất:** Đánh giá khả năng thiết kế **luồng nghiệp vụ khép kín (end-to-end)** đúng bản chất website:
  1. *Thương mại điện tử (100% Đơn Online):* Xem gói → Thêm giỏ → Nhập mã giảm giá (`ESG10` / `ESG50K`) → Chọn `>= 2` phương thức thanh toán Online thử nghiệm (tắt hoàn toàn COD & địa chỉ ship vật lý) → Đặt đơn → Xác nhận thanh toán Sandbox → Mở khóa và tải tài liệu PDF tức thì.
  2. *Tin tức/Blog:* Duyệt theo chuyên mục → Tìm kiếm từ khóa → Đọc bài → Tiếp tục đọc qua **Bài liên quan** (giảm Bounce Rate).
  3. *Chuyển đổi mọi site:* Gửi thông tin qua Form liên hệ có kiểm soát spam + Bấm nút **Zalo / Facebook** kết nối nhanh.
- **Đạt vs Tốt/Xuất sắc:**
  - *Đạt:* Có sản phẩm, giỏ hàng, `>= 2` phương thức thanh toán ở chế độ test, áp dụng được mã giảm giá; Blog có chuyên mục, ô tìm kiếm, khối bài viết liên quan; có form liên hệ và nút Zalo/Facebook.
  - *Tốt/Xuất sắc:* Có **2 cổng Online độc lập rõ ràng** (`esg_online_pay` VietQR 24/7 sinh mã QR chuẩn EMVCo + copy nhanh; `esg_ewallet_sandbox` MoMo QR / VNPay QR / Visa Sandbox tự động hoàn tất thanh toán thử nghiệm) cùng `bacs`, tắt hoàn toàn `cod` trên giỏ hàng số; trang Cảm ơn có nút xác nhận test 1-click cho cả khách vãng lai lẫn thành viên và hiển thị nút tải PDF trực tiếp (`#esg-thankyou-downloads`); file PDF trả phí bị chặn HTTP trực tiếp qua cả `.htaccess` lẫn Nginx `restrictions.conf.hbs`; form liên hệ lưu CPT `esg_inquiry` kèm nonce + honeypot + rate-limit; Zalo + Facebook xuất hiện ở Trang Liên hệ, Footer và Floating Dock (ẩn ở Checkout).
- **Cách GV chấm:** Tự thêm sản phẩm vào giỏ, nhập thử mã coupon (`ESG10` hoặc `ESG50K`), tới Checkout đếm xem có đủ `>= 2` cổng thanh toán Online không (không bắt nhập địa chỉ ship rườm rà), bấm Đặt hàng và thử xác nhận mở khóa tải PDF; mở 1 bài blog kiểm tra chuyên mục, tìm kiếm và cuộn xuống cuối bài xem có Bài liên quan; vào trang Liên hệ gửi form và tìm nút Zalo/FB.
- **Bẫy thường gặp (đã từng dính trong repo cũ và đã xử lý):**
  - Tắt tùy chọn `woocommerce_enable_coupons = no` hoặc quên tạo `shop_coupon`.
  - Hàm `is_public_environment()` tự động ẩn cổng VietQR khi chạy ở `production` → lên domain `.id.vn` bị mất cổng thanh toán!
  - Nút Zalo chỉ render ở `variant="compact"` (trang chi tiết gói), biến mất ở Trang Liên hệ và Footer.
  - Để file PDF trả phí trong `uploads/esg-downloads/` mà không chặn HTTP trực tiếp trên Nginx (lưu ý Nginx bỏ qua `.htaccess`).
- **Giải pháp kiến trúc:** Nâng cấp `class-esg-vietqr.php` (`WC_Gateway_ESG_Online` + `WC_Gateway_ESG_EWallet_Sandbox` + `handle_sandbox_confirm_payment`), `class-esg-checkout-flow.php` (thuần Đơn Online + `render_thankyou_downloads()`), `class-esg-channels.php`, `esg-community-core.php` (Related Posts + Floating Dock), chặn `esg-downloads/` ở cả `uploads/esg-downloads/.htaccess` & `conf/nginx/includes/restrictions.conf.hbs`, và nút 1-click kiểm tra/bật cổng Online trong `esg-rubric-suite`.

---

### A3. Nội dung (1.0đ — Buổi 2, 11)
- **Bản chất:** Kiểm tra **trách nhiệm biên tập & độ tin cậy tri thức**. Thời đại AI, sinh viên rất dễ dùng LLM sinh 20 bài viết rồi dán nguyên xi (dính số liệu bịa, văn phong sáo rỗng, hoặc cạo từ trang mẫu mà sót tên thương hiệu/email của người khác). Ngoài ra, website chỉ có giá trị SEO thật khi bài viết đạt cấu trúc chuẩn SEO và **được Google index thực sự**.
- **Đạt vs Tốt/Xuất sắc:**
  - *Đạt:* `>= 20` bài viết đúng chủ đề ESG, đã kiểm chứng thông tin (không bịa đặt rõ rệt), ảnh có tự chụp hoặc ghi nguồn, cấu trúc SEO cơ bản (H1, H2, Slug sạch, Alt ảnh, Meta Description), tất cả bài viết đã index lên Google.
  - *Tốt/Xuất sắc:* 100% nội dung sạch thương hiệu *Dear Our Community* (không sót tin tuyển dụng/email DOC, không lạc bài tiếng Anh), số liệu vĩ mô có trích nguồn & năm (ADB, ManpowerGroup, LinkedIn, Bộ TN&MT), mỗi bài có `>= 1` ảnh minh họa trong nội dung (`post_content`) với thuộc tính `alt` mô tả tự nhiên, kiểm tra `site:domain.id.vn` và Google Search Console thấy toàn bộ bài viết đạt trạng thái **Indexed**.
- **Cách GV chấm:** Search cụm từ nhạy cảm / thương hiệu nguồn trên site, kiểm tra danh sách bài viết (`>= 20` bài), mở thử 2–3 bài bất kỳ soi thẻ H1/H2/Alt ảnh/nguồn số liệu, và gõ `site:tenmien.id.vn` trên Google hoặc xem tab *Pages (Indexed)* trong Google Search Console.
- **Bẫy thường gặp:** Còn sót bài tuyển dụng/email DOC (`ID=175, 188, 189, 190`), bài tiếng Anh lạc đề (`ID=179`), `0/22` bài có ảnh trong thân bài, thiếu thẻ `<h2>` (`ID=175, 193`), 16 attachment lỗi đường dẫn Windows (`ID=203..218`), và chạy trên `.local` nên 0 bài được Google index.

---

### A4. Theme & Plugin tùy biến (1.0đ — Buổi 4)
- **Bản chất:** Đánh giá khả năng mở rộng hệ thống WordPress đúng chuẩn kỹ thuật (**Child Theme** + **Custom Plugin** dùng Action/Filter Hooks & Shortcode) — đảm bảo khi cập nhật theme cha/plugin gốc không mất code — đồng thời kết nối công cụ đo lường chuẩn công nghiệp (**Google Search Console + Google Analytics 4**). Điểm mấu chốt: **sinh viên phải giải thích được code của chính mình** (dù có dùng AI hỗ trợ).
- **Đạt vs Tốt/Xuất sắc:**
  - *Đạt:* Có `blocksy-child` (hoặc 1 plugin nhỏ do nhóm làm), chạy không lỗi PHP, giải thích được vai trò từng file/hook; đã gắn xác minh GSC và mã đo GA4 thấy dữ liệu realtime.
  - *Tốt/Xuất sắc:* Tách bạch rành mạch: `blocksy-child` lo Giao diện/Design Tokens/Theme Support (`filemtime()`, `defer`), `esg-rubric-suite` lo SEO/GA4/GSC/Chatbot/Audit theo mô hình 3 lớp đơn trách nhiệm (SRP), bảo mật chuẩn WordPress (`ABSPATH`, `sanitize_*`, `esc_*`, `wp_nonce`), comment tiếng Việt rõ ràng; đồng thời mở CSP đúng mức để `gtag.js` chạy thông suốt.
- **Cách GV chấm:** Mở danh sách Themes & Plugins trong WP Admin và mở thư mục code trên GitHub; hỏi ngẫu nhiên *"File `functions.php` làm gì? Tại sao dùng `filemtime()`? Hook `wp_head` / `robots_txt` hoạt động thế nào?"*; mở tab Realtime trong GA4 và GSC kiểm tra xác minh.
- **Bẫy thường gặp:**
  - Để AI sinh 6.000 dòng code phức tạp quá mức trong `mu-plugins` mà không có Child Theme và thành viên không hiểu → **dính quy tắc 0 điểm phần không giải thích được**.
  - Bật Security Header CSP quá chặt (`script-src 'self'`) làm **GA4 bị trình duyệt chặn im lặng**.

---

### B5. Tên miền & HTTPS (0.5đ — Buổi 5)
- **Bản chất:** Đưa sản phẩm thoát khỏi máy cá nhân (`localhost` / `.local`) lên môi trường Internet công khai có định danh tên miền (`.id.vn` miễn phí cho công dân/SV Việt Nam hoặc tên miền riêng) và mã hóa truyền tải **HTTPS (TLS/SSL)**.
- **Đạt vs Tốt/Xuất sắc:** Truy cập được bằng tên miền riêng qua `https://` có chứng chỉ hợp lệ (ổ khóa trình duyệt), không cảnh báo bảo mật, không lỗi mixed-content (`http://` ảnh/file tải về), có redirect tự động `http://` → `https://`.
- **Cách GV chấm:** Gõ thẳng URL tên miền từ máy giảng viên, kiểm tra chứng chỉ SSL, mở DevTools Console/Network xem có lỗi mixed-content hoặc link trỏ về `esg-community.local` không.
- **Bẫy thường gặp:** Quên chạy `wp search-replace` dẫn tới trang chủ có 67 link và 12 file PDF tải về vẫn trỏ `http://esg-community.local`; chứng chỉ SSL hết hạn/tự ký; đăng ký tên miền `.id.vn` sát ngày chấm chưa kịp trỏ DNS.

---

### B6. Git & GitHub (0.5đ — Buổi 7)
- **Bản chất:** Đánh giá kỷ luật kỹ thuật phần mềm cộng tác: quản lý mã nguồn sạch (chỉ track code tự viết, loại bỏ file rác/bí mật), tài liệu hóa cho người khác cài được (`README.md`, `LICENSE`), và **minh chứng quá trình làm việc nhóm thực tế xuyên suốt nhiều tuần** (không phải làm 1 cục sát hạn rồi đẩy lên).
- **Đạt vs Tốt/Xuất sắc:** Repo có đủ `README.md`, `LICENSE`, `.gitignore`; lịch sử commit rải đều qua nhiều tuần và **mọi thành viên trong nhóm đều có tài khoản GitHub tham gia commit**; tuyệt đối không chứa `wp-config.php`, file `.sql`, mật khẩu, API key.
- **Cách GV chấm:** Mở tab *Insights → Contributors* và *Commits* trên GitHub để xem biểu đồ commit theo tuần của từng thành viên; mở `.gitignore` và quét cây thư mục xem có `wp-config.php` hay file `.sql` lọt lên không.
- **Bẫy thường gặp:** Khởi tạo Git ở thư mục `app/public/` rồi `git add .` → đẩy cả core WordPress lẫn `wp-config.php` chứa mật khẩu DB (**bị -1đ ngay lập tức!**); hoặc chỉ 1 bạn làm toàn bộ commit vào tuần cuối.

---

### B7. Giấy phép & ghi nguồn (0.5đ — Buổi 3)
- **Bản chất:** Đào tạo nhận thức pháp lý về phần mềm mã nguồn mở (OSS Licenses: GPL, MIT, Apache, SIL OFL) và đạo đức sở hữu trí tuệ đối với hình ảnh/thương hiệu. Nói **KHÔNG** với phần mềm bẻ khóa (nulled/crack — vốn thường cài mã độc backdoor và vi phạm bản quyền).
- **Đạt vs Tốt/Xuất sắc:** Có tài liệu/trang liệt kê đầy đủ Theme, Plugin, Font, Icon, Hình ảnh đã sử dụng kèm tên giấy phép/nguồn gốc; 100% cài đặt từ bản sạch chính thống; có `LICENSE` (GPL-2.0-or-later) khớp với hệ sinh thái WordPress/Blocksy.
- **Cách GV chấm:** Hỏi *"WordPress dùng giấy phép gì? Nếu dùng Tailwind (MIT) hoặc Blocksy (GPLv2+) thì code nhóm phải phát hành giấy phép gì?"*; kiểm tra danh sách plugin có bản Pro bẻ khóa không; bấm kiểm tra ngẫu nhiên nguồn ảnh và logo đối tác trên web.
- **Bẫy thường gặp:** Gắn 20 logo tập đoàn lớn (KPMG, PwC, British Council...) và huy hiệu Bộ Công Thương giả định mà không ghi chú minh họa học thuật hoặc không thay bằng đồ họa tự thiết kế; không ghi nguồn 21 ảnh bài viết.

---

### B8. Bảo mật & sao lưu (0.5đ — Buổi 10)
- **Bản chất:** Website WordPress thực tế bị quét dò mật khẩu tự động hàng ngày. Tiêu chí yêu cầu hai lớp năng lực sống còn của người quản trị hệ thống: **(1) Phòng thủ chủ động** (mật khẩu mạnh, đổi username khỏi `Admin`, chặn brute-force/CAPTCHA, tắt XML-RPC/User Enum, cập nhật mới nhất, bảo vệ file trả phí) và **(2) Khả năng phục hồi thảm họa** (tạo bản backup đầy đủ DB + files và *chứng minh khôi phục chạy lại được*).
- **Đạt vs Tốt/Xuất sắc:**
  - Mật khẩu quản trị mạnh, không dùng tài khoản tên `Admin`.
  - Chặn đăng nhập sai nhiều lần trên **cả `/wp-login.php` lẫn form đăng nhập tùy biến** (hoặc có Turnstile/reCAPTCHA).
  - Các thành phần Core/Theme/Plugin được cập nhật đầy đủ; `DISALLOW_FILE_EDIT = true`; xóa `local-xdebuginfo.php`; chặn tải trực tiếp file PDF trong `uploads/esg-downloads/`.
  - Có bản sao lưu qua UpdraftPlus/WPVivid (hoặc bộ DB + `wp-content` hoàn chỉnh) kèm **minh chứng (ảnh chụp/video/test site) đã Restore thành công**.
- **Cách GV chấm:** Kiểm tra danh sách Users xem có user `Admin` yếu không; thử nhập sai mật khẩu tại `/wp-login.php` 5–6 lần xem có bị khóa tạm không; kiểm tra tab Updates; yêu cầu mở bản sao lưu và hỏi quy trình khôi phục khi web sập.
- **Bẫy thường gặp:** Để user `ID=1` tên `Admin`; chỉ rate-limit trang `/dang-nhap/` tùy biến mà quên khóa `/wp-login.php`; có file `.sql` nhưng chưa bao giờ thử restore nên không biết file lỗi hay thiếu thư mục `uploads/`.

---

### B9. SEO & tốc độ (0.5đ — Buổi 10)
- **Bản chất:** Kiểm tra kỹ thuật giúp Googlebot hiểu đúng cấu trúc crawl (`robots.txt` + `sitemap.xml`) và trải nghiệm tải trang thực tế trên mạng di động (**Mobile PageSpeed Insights `>= 50` điểm** — mức sàn tối thiểu để người dùng không bỏ trang).
- **Đạt vs Tốt/Xuất sắc:**
  - Có Sitemap (`/wp-sitemap.xml` hoặc `/sitemap_index.xml`) sạch (loại bỏ `/gio-hang/`, `/thanh-toan/`, `/tai-khoan/`).
  - Có `robots.txt` hợp lệ và sinh viên giải thích được ý nghĩa `User-agent`, `Disallow`, `Allow`, `Sitemap`.
  - Chạy `https://pagespeed.web.dev/` trên **tab Mobile** đạt `>= 50` (mục tiêu khuyến nghị `>= 70`): ảnh nén WebP, icon header dùng inline SVG thay vì font icon `display=block`, JS tải với `defer`, CSS tách gọn.
- **Cách GV chấm:** Mở `/robots.txt` và `/wp-sitemap.xml` trực tiếp trên trình duyệt; chạy PageSpeed Insights ngay tại lớp với URL `.id.vn` và xem điểm **Mobile** (không tính điểm Desktop).
- **Bẫy thường gặp:** Ảnh trang chủ/logo nặng `350–518 KB` dạng PNG/JPG chưa nén WebP; tải `Material Symbols Outlined` với `display=block` gây chặn hiển thị văn bản/LCP; để `blog_public = 0` trong WP Settings → Reading khiến toàn bộ site `Disallow: /`.

---

### C10. Dùng AI có trách nhiệm (0.5đ — Buổi 11)
- **Bản chất:** Giảng viên biết sinh viên dùng AI, nhưng muốn kiểm tra **năng lực tư duy phản biện & kiểm chứng (Human-in-the-loop)**. Người làm chủ AI là người phát hiện ra AI bịa số liệu, viết code hở bảo mật hoặc gây xung đột môi trường, rồi tự kiểm tra và sửa lại chính xác.
- **Đạt vs Tốt/Xuất sắc:** Có file nhật ký (`docs/AI_LOG.md`) ghi rõ **ít nhất 3 lần**: *(1) Prompt/câu hỏi cho AI là gì → (2) AI sai/thiếu/hallucinate chỗ nào → (3) Đã dùng log/DB/trình duyệt kiểm tra và tự sửa ra sao*. Xuất sắc hơn khi gắn trực tiếp với lỗi thật trong lịch sử mã nguồn của nhóm (như 5 case thực tế đã ghi trong `docs/AI_LOG.md`).
- **Cách GV chấm:** Đọc `docs/AI_LOG.md` và đối chiếu với file/commit thật trên repo; hỏi lại chi tiết 1 tình huống trong nhật ký để chắc chắn nhóm tự kiểm tra thật.

---

### C11. Vấn đáp (1.5đ — Buổi 12)
- **Bản chất:** Đánh giá đóng góp cá nhân thực chất và nền tảng kiến thức web/mã nguồn mở. Trình bày bằng slide PowerPoint mạch lạc phần mình phụ trách và trả lời đúng tối thiểu **1 câu hỏi lý thuyết cốt lõi** (Giấy phép GPL vs MIT, Git/PR/merge, DNS `A`/`CNAME`, HTTPS/SSL, WordPress Hook/CPT/WooCommerce, SEO `robots.txt`/`sitemap`).
- **Rủi ro mất điểm:** Không giải thích được phần code mình nhận trách nhiệm → **không tính điểm phần đó**. Vì vậy nhóm cần nắm rõ kiến trúc 3 khối (`blocksy-child`, `esg-rubric-suite`, `mu-plugins`) và phân công rành mạch từng thành viên trước buổi bảo vệ.

---

### C12. Thao tác tại chỗ (1.5đ — Buổi 12)
- **Bản chất:** Kiểm tra phản xạ kỹ thuật thực tế dưới áp lực thời gian: trong **10 phút**, giảng viên giao 1 thay đổi nhỏ bất kỳ trên website/repo (VD: *đổi màu nút chính, ẩn/hiện 1 mục giao diện, thêm 1 trường/đoạn text bằng hook hoặc child theme, tạo coupon/bài mới, hoặc sửa 1 lỗi nhỏ rồi `git commit` + `git push`*), yêu cầu chạy đúng và giải thích được dòng vừa sửa.
- **Chiến lược đáp ứng tốt:** Nhờ có `blocksy-child/assets/css/design-tokens.css` (đổi màu cả site tại 1 biến CSS) và `esg-rubric-suite` (tách 3 file nhỏ có comment tiếng Việt), sinh viên định vị ngay vị trí sửa trong chưa đầy 1 phút thay vì lạc trong 1.800 dòng inline CSS cũ.

---

### Điểm cộng (+1.0đ tối đa, tổng điểm <= 10)
1. **Tích hợp AI Chatbot kết hợp WordPress MCP Server vào website (Buổi 11):**
   - **Kiến trúc thực tế (`esg-rubric-suite`):** Gồm `ESG_MCP_Server` (`includes/class-esg-mcp-server.php`) mở endpoint chuẩn **Model Context Protocol (JSON-RPC 2.0)** tại `GET/POST /wp-json/esg-ai/v1/mcp` (`esg-community-mcp` v1.0.0, `protocolVersion: 2024-11-05`) cùng `ESG_AI_Chatbot` (`includes/class-esg-ai-chatbot.php`).
   - **5 công cụ MCP chỉ đọc truy vấn dữ liệu sống WordPress/WooCommerce:**
     1) `search_esg_packages`: truy vấn giá VND, nhóm gói (`enterprise`/`individual`/`cop`/`addon`), link mua Online.
     2) `search_esg_articles`: tìm bài viết ESG đang xuất bản theo từ khóa/chuyên mục.
     3) `list_active_coupons`: liệt kê mã giảm giá thật (`ESG10`, `ESG50K`) và trạng thái bật coupon.
     4) `get_online_order_guide`: lấy danh sách cổng thanh toán Online đang bật (trừ COD), URL Giỏ hàng/Thanh toán/Tài khoản, và kênh Zalo/FB/Email.
     5) `lookup_online_order_status`: tra cứu tiến độ đơn Online (bắt buộc nhập cả `order_id` và `billing_email` kiểm tra bằng `hash_equals()` để chống rò rỉ PII).
   - **Cơ chế chống bịa dữ liệu (Grounded AI):** Trước mỗi lượt trả lời, `ESG_AI_Chatbot::handle_chat_request()` luôn gọi `ESG_MCP_Server::dispatch_for_prompt($prompt)` để bơm dữ liệu thật (`[DỮ LIỆU TRỰC TIẾP TỪ ESG MCP SERVER]`) vào **Google Gemini**, **Anthropic Claude**, **Local Ollama**, hoặc tự tổng hợp câu trả lời FAQ (`synthesize_mcp_reply()`) kèm tối đa 3 liên kết an toàn. API key chỉ đọc tại PHP server (`wp-config.php`), có rate-limit `15 req/5 phút`, ẩn widget tại trang Thanh toán. Ngoài ra, client ngoài (Antigravity / Claude Desktop) có thể kết nối trực tiếp vào `/wp-json/esg-ai/v1/mcp` (bảo vệ bằng `Authorization: Bearer <ESG_MCP_TOKEN>` tùy chọn).
2. **Gửi Pull Request cho dự án mã nguồn mở (Buổi 8):** Mỗi nhóm cần chọn 1 repo OSS thật (ví dụ sửa tài liệu tiếng Việt, typo, i18n, hoặc bug nhỏ ở plugin/theme/công cụ trên GitHub), fork → tạo nhánh → mở PR hợp lệ và gắn link PR vào `README.md` + Slide.

### Quy tắc Điểm trừ (Cảnh báo đỏ)
- **Trừ `-1.0đ`:** Lộ mật khẩu, API key, `wp-config.php`, file `.sql` lên GitHub hoặc sử dụng theme/plugin bẻ khóa (nulled).
- **0 điểm phần tương ứng:** Phần nào sinh viên không giải thích được cách hoạt động sẽ không được tính điểm phần đó.

---

## 3. Ma trận Hiện trạng (As-Is) vs Kiến trúc Khắc phục (To-Be)

Bảng đối chiếu các lỗi đã phát hiện từ quá trình kiểm toán mã nguồn/log/DB ban đầu, những gì **ĐÃ ĐƯỢC TRIỂN KHAI & CẬP NHẬT TRÊN DB LOCAL**, và những gì **NHÓM CẦN HOÀN THIỆN KHI ĐƯA LÊN HOSTING `.id.vn`**:

| Hạng mục / Rubric | Lỗi kiểm toán ban đầu (As-Is) | Trạng thái ĐÃ HOÀN TẤT (Code + Live DB Local) | Việc CÒN LẠI trên Hosting `.id.vn` / Nhóm |
|---|---|---|---|
| **B6 — Git & Bảo mật Secret** | Chưa có `.git`, `.gitignore`, `README.md`, `LICENSE`. Nguy cơ cao commit nhầm `wp-config.php` & `local.sql`. | **ĐÃ TẠO ĐỦ:** `.gitignore` (chặn `wp-config.php`, `*.sql`, `uploads/`, `logs/`, `backups/`, `local-xdebuginfo.php`, `WP core`), `LICENSE` (GPLv2), `README.md`, `CREDITS.md`, `docs/AI_LOG.md`. | Khởi tạo Git, kiểm tra `git status` không lộ file nhạy cảm, đẩy lên GitHub và **duy trì commit rải đều hàng tuần cho mọi thành viên**. |
| **A1, A4, C12 — Child Theme & CSS Tokens** | Chạy trực tiếp parent `blocksy` (`2.1.63`), sửa tay `uploads/windpress/cache/tailwind.css:305–482`, touch target `<44px`, thiếu 6 utility classes (`text-title-sm`...). | **ĐÃ HOÀN TẤT:** Tạo `themes/blocksy-child/` (`style.css`, `theme.json` v3, `design-tokens.css` 3 tầng, `esg-ui.css`, `esg-ui.js` defer, `functions.php` dùng `filemtime()`), cập nhật `windpress/data/main.css`, và **đã kích hoạt `blocksy-child` trên DB** (sao chép nguyên vẹn 14 `theme_mods_blocksy`). | Chỉ kiểm tra trực quan Responsive `375px / 768px / 1440px` sau khi deploy lên domain `.id.vn`. |
| **A2 — 100% Đơn Online (`>=2` cổng) & Coupon** | `woocommerce_enable_coupons = no`, `0` coupon. `is_public_environment()` tự tắt VietQR ở `production`. File `uploads/esg-downloads/` chưa bị chặn trên Nginx/Apache. | **ĐÃ HOÀN TẤT:** Bật `woocommerce_enable_coupons = 'yes'`, tạo coupon **`ESG10`** (10%) & **`ESG50K`** (50.000đ); tắt `cod` (`enabled='no'` + filter gỡ khỏi giỏ hàng số), bật **`esg_online_pay`** (VietQR), **`esg_ewallet_sandbox`** (MoMo/VNPay/Visa Sandbox) và **`bacs`**; thêm xác nhận test 1-click & tải PDF tức thì tại Thank You; chặn `esg-downloads/` trên cả `.htaccess` và `conf/nginx/includes/restrictions.conf.hbs`. | Test đặt 1 đơn hàng Online giả lập trên host thật `.id.vn` sau khi `wp search-replace`. |
| **A2 — Blog Related Posts & Zalo/FB** | Chưa bật Related Posts; nút Zalo ẩn ở Trang Liên hệ & Footer; link `#san-pham` & `?tab=youth` lệch neo; khi ghép Child Theme từng bị trùng 2 khối Related Posts. | **ĐÃ HOÀN TẤT:** Bổ sung `.esg-related-posts` trong `esg-community-core.php` + guard trong `blocksy-child/functions.php` tắt `.ct-related-posts` tránh trùng lặp; hiển thị Zalo + Facebook ở cả Liên hệ/Footer/Floating Dock; sửa toàn bộ link sang `#bang-gia` & `?tab=individual`. | Kiểm tra hiển thị nút Zalo/FB và Related Posts trên URL live `.id.vn`. |
| **A3 & B7 — Sạch thương hiệu DOC & Bản quyền** | Footer mạo danh ĐKKD `0317197732` + địa chỉ `92A Nguyễn Hữu Cảnh` + badge Bộ Công Thương; Trang `#21` dùng 20 logo thật (`partners/`); blog sót DOC (`#175, #179, #188, #189, #190`); `0/22` bài có ảnh thân bài; 16 media lỗi (`#203..#218`). | **ĐÃ HOÀN TẤT TRÊN CODE & DB LOCAL:** Gỡ 100% ĐKKD/BCT khỏi Footer; thay 20 logo đối tác thật trên Trang `#21` bằng 8 thẻ minh họa học thuật; làm sạch **`22/22` bài viết** (`22/22` có `<h2>`, `22/22` có `<figure><img>`, `0` nhắc DOC, `#179/#189/#190` viết mới chuẩn ESG VN); xóa `#203..#218` khỏi DB. | 1) Điền đủ bảng nguồn ảnh trong [CREDITS.md](../CREDITS.md) và nén các ảnh nặng sang **WebP (`<= 120 KB`)**.<br>2) Xóa file vật lý `da-thong-bao-bo-cong-thuong.png` / thư mục `partners/` không còn dùng.<br>3) Submit sitemap & index đủ `>= 20` bài trên Google Search Console. |
| **A4, B9, Bonus — SEO, GA4, GSC & MCP + AI** | Chưa có GSC, GA4, SEO metadata/Schema, bộ lọc Sitemap & `robots.txt`; CSP chặn GA4; chưa có AI Chatbot/MCP. | **ĐÃ HOÀN TẤT TRÊN CODE & ĐÃ KÍCH HOẠT PLUGIN:** Kích hoạt `plugins/esg-rubric-suite/` gồm `ESG_SEO_Analytics`, **`ESG_MCP_Server` (`/wp-json/esg-ai/v1/mcp`, 5 tools)**, **`ESG_AI_Chatbot` (`/wp-json/esg-ai/v1/chat`)** luôn grounding dữ liệu sống từ MCP, và `ESG_Compliance_Checklist`; mở CSP an toàn cho GA4/GTM. | Khai báo `ESG_GSC_TOKEN`, `ESG_GA4_ID`, `ESG_GEMINI_API_KEY` (hoặc Claude/Ollama) & `ESG_MCP_TOKEN` (nếu cần) vào `wp-config.php` trên host; đo **PageSpeed Insights Mobile `>= 50`** và gửi **1 PR OSS**. |
| **B8 — Bảo mật & DB Hygiene** | Chưa chặn brute-force `/wp-login.php`, còn bảng rác `wp_esg_coin_*`, user duy nhất là `Admin`, chưa có backup/restore, còn `local-xdebuginfo.php`. | **ĐÃ HOÀN TẤT PHẦN MỀM & DB:** Đã khóa brute-force `/wp-login.php` (5 lần/15 phút), chặn `pingback.ping`, rate-limit quên mật khẩu; đã xóa sạch bảng rác `wp_esg_coin_wallets`, `wp_esg_coin_ledger` & options cũ. | 1) **Bắt buộc trước khi đưa lên mạng:** Tạo user Admin mới tên khó đoán + mật khẩu mạnh → xóa user `Admin` (tạm giữ ở LocalWP cho nút One-click admin).<br>2) Xóa `local-xdebuginfo.php` trên host.<br>3) Cài **UpdraftPlus/WPVivid** sao lưu + **test Restore thành công**. |

---

## 4. Đặc tả Chức năng (User Stories & Acceptance Criteria)

### US-01: Mua gói dịch vụ / tài liệu ESG 100% Đơn Online với Mã giảm giá & >= 2 Cổng Thanh toán (A2)
- **As a** Khách hàng Cá nhân hoặc Doanh nghiệp SME,
- **I want to** chọn gói dịch vụ (`Gói A/B` hoặc `Toolkit`), áp dụng mã giảm giá (`ESG10` / `ESG50K`) và hoàn tất **Đơn hàng Online** qua ít nhất 2 cổng thanh toán Online thử nghiệm (VietQR 24/7 / Ví điện tử & Thẻ Online Sandbox / BACS) mà không bị hỏi địa chỉ giao hàng vật lý hay COD,
- **So that** tôi xuất hóa đơn VAT (nếu cần), xác nhận thanh toán thử nghiệm nhanh và tải tài liệu PDF ngay lập tức trên trang Cảm ơn.
- **Acceptance Criteria (AC):**
  - `AC1`: `woocommerce_enable_coupons === 'yes'` và có `shop_coupon` hợp lệ (`ESG10` giảm 10%, `ESG50K` giảm 50.000đ cho đơn từ 400.000đ). Nhập mã ở Giỏ hàng/Thanh toán cập nhật đúng tổng tiền VND.
  - `AC2`: Trang Thanh toán **ẩn địa chỉ giao hàng vật lý** (`woocommerce_cart_needs_shipping_address => false`), **tắt hoàn toàn COD** (`filter_online_only_gateways()` + `woocommerce_cod_settings`), nút đặt đơn ghi `'Đặt Đơn Online & Thanh Toán'`, và hiển thị `>= 2` cổng Online khả dụng trên cả `.local` lẫn `.id.vn` (`esg_online_pay`, `esg_ewallet_sandbox`, `bacs`).
  - `AC3`: Khi chọn `esg_ewallet_sandbox` (MoMo / VNPay / Visa Sandbox) ở chế độ `test_mode='yes'`, đơn chuyển ngay sang `processing` và mở khóa tài liệu; khi chọn `esg_online_pay` (VietQR), trang Cảm ơn hiển thị mã QR SVG + nút xác nhận ***"Xác nhận Thanh toán Online Thành công (Chế độ Test)"*** (`esg_sandbox_confirm_payment`, kiểm tra nonce + `order_key` hoặc chủ đơn) cho cả khách vãng lai lẫn thành viên.
  - `AC4`: Ngay khi đơn đạt `processing`/`completed`, khối `#esg-thankyou-downloads` hiển thị nút **"Tải xuống PDF"** trực tiếp cho người mua, đồng thời URL trực tiếp vào `uploads/esg-downloads/` trả về `403 Forbidden` trên cả Apache (`.htaccess`) lẫn Nginx (`restrictions.conf.hbs`).

### US-02: Đọc, Lọc & Tìm kiếm Tri thức ESG kèm Bài liên quan (A2, A3)
- **As a** Người đọc tìm hiểu về ESG,
- **I want to** lọc bài viết theo chuyên mục, tìm kiếm theo từ khóa và thấy các bài viết liên quan ở cuối bài,
- **So that** tôi dễ dàng đào sâu kiến thức mà không bị ngắt quãng trải nghiệm.
- **Acceptance Criteria (AC):**
  - `AC1`: Tồn tại `>= 20` bài viết tiếng Việt sạch thương hiệu khác, mỗi bài có cấu trúc `H1` + `>= 2` thẻ `H2` + tối thiểu `1` ảnh có `alt` + mô tả ngắn SEO.
  - `AC2`: `[esg_blog_hub]` lọc tức thì theo chuyên mục, đồng bộ tham số `?cat=`, và thanh tìm kiếm `?s=` trả về đúng kết quả.
  - `AC3`: Cuối mỗi bài viết đơn (`single.php`) hiển thị tối đa `3` bài viết liên quan cùng chuyên mục (qua Blocksy Related Posts và/hoặc `.esg-related-posts`).

### US-03: Kết nối Tư vấn Đa kênh, WordPress MCP Server & AI Chatbot ESG (A2, Bonus +1đ)
- **As a** Khách truy cập cần giải đáp nhanh (hoặc MCP Client bên ngoài cần truy vấn dữ liệu ESG),
- **I want to** gửi biểu mẫu liên hệ, bấm nút Zalo OA/Facebook, hoặc hỏi Trợ lý AI Chatbot được kết nối trực tiếp với **WordPress MCP Server**,
- **So that** tôi nhận được câu trả lời chính xác theo giá gói, coupon và tình trạng đơn Online thực tế trong database.
- **Acceptance Criteria (AC):**
  - `AC1`: Biểu mẫu `[esg_contact_form]` kiểm tra nonce, honeypot, validate trường bắt buộc trước khi cộng bộ đếm rate-limit (`5 lần / 10 phút`), lưu vào CPT `esg_inquiry`.
  - `AC2`: Nút **Zalo OA** và **Facebook** hiển thị rõ ràng ở Trang Liên hệ, Footer và Floating Dock (`>= 44x44px`), tự ẩn tại trang Thanh toán.
  - `AC3`: Endpoint MCP `GET/POST /wp-json/esg-ai/v1/mcp` cài đặt chuẩn JSON-RPC 2.0 (`initialize`, `notifications/initialized`, `ping`, `tools/list`, `tools/call`) với 5 tools chỉ đọc (`search_esg_packages`, `search_esg_articles`, `list_active_coupons`, `get_online_order_guide`, `lookup_online_order_status` yêu cầu khớp cả `order_id` và `billing_email`) và tùy chọn Bearer Auth qua `ESG_MCP_TOKEN`.
  - `AC4`: Chatbot `POST /wp-json/esg-ai/v1/chat` xác thực `X-WP-Nonce`, giới hạn `15 req / 5 phút`, lọc prompt tối đa `500` ký tự, luôn gọi `ESG_MCP_Server::dispatch_for_prompt()` lấy dữ liệu sống trước khi gọi Gemini/Claude/Ollama hoặc tổng hợp câu trả lời FAQ, trả về `mcp_tools` + tối đa `3` `links` render an toàn bằng `document.createElement('a')` (không `innerHTML`), hỗ trợ phím `Escape` đóng hộp thoại.

### US-04: Bảo mật Hệ thống & Đo lường SEO/Analytics (A4, B8, B9)
- **As a** Quản trị viên hệ thống,
- **I want to** khóa tấn công dò mật khẩu, ẩn danh sách user, xuất `robots.txt` + Sitemap sạch và theo dõi GA4/GSC,
- **So that** website vận hành an toàn và đạt hiệu quả tìm kiếm cao.
- **Acceptance Criteria (AC):**
  - `AC1`: Nhập sai mật khẩu `>= 5` lần tại `/wp-login.php` trong 15 phút bị chặn tạm (`WP_Error`); `xmlrpc_enabled` trả `false` và tắt `pingback.ping`; `/wp-json/wp/v2/users` chặn người chưa đăng nhập; `?author=N` bị chuyển hướng.
  - `AC2`: Không còn user tên `Admin`; `DISALLOW_FILE_EDIT = true`; không lộ file debug `local-xdebuginfo.php`.
  - `AC3`: `/robots.txt` chặn `/wp-admin/`, `/gio-hang/`, `/thanh-toan/`, `/tai-khoan/`, `/?s=` và khai báo `Sitemap: .../wp-sitemap.xml`; `/wp-sitemap.xml` loại bỏ các trang tiện ích; thẻ GSC & GA4 `gtag.js` tải thành công không bị CSP chặn.

---

## 5. Kiến trúc Design System 3 Tầng & Chiến lược UI/UX – PageSpeed Mobile

### 5.1. Kiến trúc Token 3 tầng (đã triển khai tại `blocksy-child/assets/css/design-tokens.css` & `theme.json`)
1. **Tầng 1 — Primitive Tokens (Giá trị gốc & Thang nhịp 4/8px):**
   - Bảng màu thương hiệu & sinh thái: Tím chủ đạo (`--palette-violet-600: #7C3AED`, `--palette-violet-700: #6D28D9`, `--palette-violet-900: #4C1D95`), Nền tím nhạt (`#FAF8FF`), Kem ấm (`#FDF6E9`), Xanh Eco (`#059669`), Xanh Tin cậy (`#0369A1`), Chữ chính (`#14241E`), Chữ phụ đạt tương phản AA (`--palette-slate-600: #475569`).
   - Typography hỗ trợ đầy đủ dấu tiếng Việt: Heading `"Plus Jakarta Sans", "Be Vietnam Pro"`, Body `"Be Vietnam Pro"` (`line-height >= 1.5` để tránh dính dấu mũ/thanh điệu).
   - Nhịp khoảng cách `4px/8px` (`--space-1: 0.25rem` → `--space-18: 4.5rem`) và bo góc nhất quán (`8px`, `16px`, `20px`, `24px`, `9999px`).
2. **Tầng 2 — Semantic Tokens & Ánh xạ Blocksy:**
   - Gắn biến ngữ nghĩa (`--color-background`, `--color-surface`, `--color-primary`, `--color-muted-foreground`, `--color-eco`, `--color-destructive`) ánh xạ thẳng sang `--theme-palette-color-1..8` của Blocksy và bộ 15 slug màu trong `theme.json` v3.
3. **Tầng 3 — Component Tokens (`--esg-*`):**
   - Chuẩn hóa kích thước Header (`--esg-hdr-height: 4.625rem`, `--esg-scroll-offset: 88px`), nút tối thiểu (`--esg-touch-min: 2.75rem` = `44px`, `--esg-touch-gap: var(--space-2)`), bo góc Card (`--esg-card-bg`, `--esg-card-radius`), Input (`--esg-input-min-height: 2.875rem`), tỷ lệ ảnh WooCommerce (`--esg-wc-card-aspect: 4 / 3`) và Focus Ring `--esg-focus-ring` (`3px`) chuẩn WCAG 2.2.

### 5.2. Chiến lược đạt Mobile PageSpeed Insights `>= 50` (Mục tiêu `70–85`)
1. **Loại bỏ Font Icon chặn render (`display=block`):** Chuyển các icon điều hướng/social/UI sang **inline `<svg aria-hidden="true">`** (chi phí `~0 KB` request ngoài), chuyển `Material Symbols` fallback (nếu còn nội dung DB dùng) sang `display=swap`.
2. **Nén & Định dạng lại Hình ảnh nặng:** Chuyển 21 ảnh `esg-*.jpg` và logo `esg-stamp-logo-hires.png` (`351 KB`) sang **WebP (`<= 80–120 KB`)**, đặt `fetchpriority="high"` + `loading="eager"` cho ảnh Hero LCP, và `loading="lazy"` + `aspect-ratio` cố định cho thẻ bài viết/sản phẩm nhằm triệt tiêu CLS.
3. **Không chặn Main-thread JS/CSS:** WindPress chạy ở `mode="cached"` (không nạp Play CDN JS runtime), mọi script tùy biến (`esg-ui.js`, `chatbot.js`) nạp với `strategy => 'defer'` và phiên bản `filemtime()`.
4. **Kiểm tra sạch:** Sau khi deploy lên `.id.vn`, chạy PageSpeed Insights trên 2 URL đại diện: Trang chủ (`/`) và 1 Bài blog chi tiết.

---

## 6. Playbook Thực thi Theo Từng Buổi (Buổi 2 → Buổi 12) & Ngân hàng Vấn đáp

### 6.1. Lộ trình hành động ĐÃ XONG ở Local vs Việc NHÓM CẦN LÀM ở Hosting & Buổi 2–12

> [!NOTE]
> **Đã hoàn tất tự động trên môi trường Local (Sẵn sàng Deploy):** `blocksy-child` & `esg-rubric-suite` (kèm MCP Server + AI Chatbot) đã được kích hoạt; DB Local đã sạch `22/22` bài viết có `<h2>` & `<figure><img>` (không còn chữ Dear Our Community), Trang `#21` đã gỡ badge BCT & 20 logo đối tác thật, `#203..#218` & bảng rác `wp_esg_coin_*` đã xóa, Coupon `ESG10`/`ESG50K` & `>= 2` cổng Online (`esg_online_pay`, `esg_ewallet_sandbox`, `bacs`) đã bật và `cod` đã tắt. Dưới đây là các việc **NHÓM BẮT BUỘC THỰC HIỆN** trên Hosting thật / GitHub / buổi bảo vệ:

| Giai đoạn | Việc nhóm CẦN THỰC HIỆN trên Hosting `.id.vn` / GitHub / Lớp học | Minh chứng phải lưu lại |
|---|---|---|
| **Buổi 2 & 3 (Hoàn thiện Nguồn ảnh & Nén WebP)** | 1. Mở **Settings → ESG Rubric Suite** kiểm tra bảng Self-Audit toàn bộ xanh.<br>2. Điền nguồn xác thực từng ảnh đang dùng vào bảng trong [CREDITS.md](../CREDITS.md) (thay ảnh nếu chưa rõ nguồn) và nén các ảnh nặng sang **WebP (`<= 120 KB`)**.<br>3. Dọn nốt file vật lý `da-thong-bao-bo-cong-thuong.png` và thư mục `uploads/2026/12/partners/` trên host/media nếu không còn lưu trữ. | Bảng nguồn ảnh trong `CREDITS.md` điền đủ 100%; ảnh chụp luồng Đặt Đơn Online áp dụng `ESG10`/`ESG50K` và tải PDF tại trang Cảm ơn. |
| **Buổi 4 & 5 (Domain `.id.vn`, HTTPS, GSC, GA4)** | 1. Đăng ký tên miền `.id.vn`, trỏ DNS, bật SSL Let's Encrypt (`https://`).<br>2. Upload code lên host, cấu hình `wp-config.php` riêng trên host, chạy `wp search-replace 'http://esg-community.local' 'https://domain.id.vn' --all-tables`.<br>3. **Xóa `local-xdebuginfo.php`** trên host.<br>4. Nhập `ESG_GSC_TOKEN` & `ESG_GA4_ID` vào `wp-config.php` (hoặc Settings plugin) và xác minh quyền sở hữu trên GSC + kiểm tra GA4 Realtime. | URL `.id.vn` có ổ khóa xanh HTTPS; ảnh chụp GSC *"Ownership verified"* & GA4 Realtime có lượt truy cập. |
| **Buổi 7 & 8 (Git Workflow & OSS PR)** | 1. Khởi tạo Git ở root `esg-community/`, chạy `git status` kiểm tra chắc chắn **KHÔNG** thấy `wp-config.php` hay `*.sql`, đẩy lên GitHub.<br>2. Chia nhánh/task để **tất cả thành viên** commit rải đều hàng tuần (nội dung, CSS tokens, kiểm thử, tài liệu).<br>3. Thực hiện **ít nhất 1 Pull Request thật** vào dự án mã nguồn mở trên GitHub (VD: fix docs/i18n/bug). | Biểu đồ *GitHub Contributors* rải đều nhiều tuần; link PR công khai gắn vào `README.md` và Slide. |
| **Buổi 10 (Bảo mật Admin, Backup, SEO, PageSpeed)** | 1. Tạo user Admin mới tên khó đoán (VD: `esg_qtv_2026`), mật khẩu 16+ ký tự → **xóa user `Admin`** (chỉ giữ trên LocalWP nếu dùng One-click admin, tuyệt đối xóa trước khi public!).<br>2. Thử đăng nhập sai 5 lần vào `/wp-login.php` để chụp bằng chứng khóa brute-force.<br>3. Cài **UpdraftPlus** hoặc **WPVivid**, tạo bản backup (DB + Uploads + Themes + Plugins) và **test Restore sang bản dự phòng thành công**.<br>4. Submit `/wp-sitemap.xml` vào GSC, kiểm tra `/robots.txt`, dùng *URL Inspection* đẩy index đủ `>= 20` bài.<br>5. Chạy PageSpeed Insights tab **Mobile** đạt `>= 50` điểm. | Ảnh chụp khóa login sai; ảnh chụp Restore thành công; kết quả `site:domain.id.vn` hiển thị `>= 20` bài; ảnh chụp Mobile PageSpeed `>= 50`. |
| **Buổi 11 (AI có trách nhiệm & MCP Chatbot)** | 1. Cập nhật thêm các vòng kiểm chứng nội dung/PageSpeed thực tế vào [docs/AI_LOG.md](AI_LOG.md).<br>2. Khai báo `ESG_GEMINI_API_KEY` (hoặc Claude/Ollama) và tùy chọn `ESG_MCP_TOKEN` trong `wp-config.php` trên host để demo Chatbot trả lời trực tiếp dữ liệu sống từ MCP Server. | File `docs/AI_LOG.md` đầy đủ minh chứng; demo Chatbot hỏi giá gói / mã `ESG10` / tra cứu đơn Online trên web live. |
| **Buổi 12 (Vấn đáp & Thao tác tại chỗ 10 phút)** | Tổ chức diễn tập nhóm: mỗi bạn thuyết trình 3–5 phút phần phụ trách + tập sửa 1 yêu cầu CSS/PHP/MCP trong `<10 phút` và `git push`. | Slide PowerPoint phân công rõ ràng; danh sách file từng thành viên nắm chắc 100%. |

---

### 6.2. Ngân hàng Câu hỏi Vấn đáp (C11) & Kịch bản Thao tác tại chỗ (C12)

#### A. Câu hỏi lý thuyết & kiến trúc dự án hay gặp (C11)
1. **Tại sao phải tạo `blocksy-child` mà không sửa thẳng vào thư mục `themes/blocksy`?**
   → *Trả lời:* Mọi thay đổi trực tiếp trong theme cha sẽ bị **xóa sạch khi Blocksy cập nhật phiên bản mới**. Child theme chỉ cần `style.css` (khai báo `Template: blocksy`) và `functions.php` để kế thừa và ghi đè an toàn.
2. **Tại sao trong `functions.php` lại dùng `filemtime()` và `strategy => 'defer'`?**
   → *Trả lời:* `filemtime()` lấy timestamp sửa file mới nhất làm chuỗi `?ver=...`, giúp trình duyệt **tự nhận CSS/JS mới ngay lập tức (cache-busting)** mỗi khi nhóm sửa code mà không cần xóa cache thủ công. `defer` giúp trình duyệt tải JS song song và chạy sau khi parse HTML, cải thiện FCP/LCP trên Mobile.
3. **WordPress, Blocksy và Tailwind CSS dùng giấy phép gì? Có xung đột không?**
   → *Trả lời:* WordPress Core & Blocksy dùng **GPL-2.0-or-later**; WooCommerce & WindPress dùng **GPL-3.0-or-later**; Tailwind CSS dùng **MIT**. Giấy phép MIT cho phép tích hợp tự do vào phần mềm GPL mà không xung đột (gọi là *GPL-compatible*), nhưng toàn bộ code mở rộng PHP của dự án phải phát hành theo GPL-2.0-or-later (tệp `LICENSE`).
4. **`robots.txt` và `wp-sitemap.xml` khác nhau vai trò gì?**
   → *Trả lời:* `robots.txt` là "biển chỉ dẫn / hàng rào" cho bot tìm kiếm biết **những đường dẫn nào không nên crawl** (`/wp-admin/`, `/gio-hang/`, `/thanh-toan/`, `/?s=`) để tiết kiệm crawl budget và tránh trùng lặp. `wp-sitemap.xml` là "bản đồ danh sách các URL chuẩn" muốn Google ưu tiên lập chỉ mục (đã loại các trang tiện ích).
5. **Tại sao tuyệt đối không đẩy `wp-config.php` lên GitHub? Nếu cấu hình GA4/API Key thì cất ở đâu?**
   → *Trả lời:* `wp-config.php` chứa `DB_PASSWORD`, 8 khóa `AUTH_KEY/SALT` và thông tin nhạy cảm; lộ lên repo public sẽ dẫn đến chiếm quyền DB/site (và bị trừ `-1đ`). Nhóm chặn file này bằng `.gitignore`, chỉ giữ `wp-config-sample.php` làm mẫu và khai báo hằng số `ESG_GA4_ID`, `ESG_GEMINI_API_KEY` trong `wp-config.php` riêng trên máy/host (server PHP đọc được, JS trình duyệt không bao giờ thấy).
6. **Phân biệt `A` record và `CNAME` khi trỏ tên miền `.id.vn`, và HTTPS hoạt động ra sao?**
   → *Trả lời:* `A` record trỏ tên miền về địa chỉ **IPv4** cụ thể của máy chủ hosting; `CNAME` trỏ tên miền phụ (như `www`) sang một tên miền khác. HTTPS sử dụng chứng chỉ số SSL/TLS (ví dụ Let's Encrypt) để xác thực danh tính máy chủ và mã hóa dữ liệu trao đổi giữa trình duyệt người dùng và server, ngăn nghe lén/chỉnh sửa gói tin.
7. **WordPress MCP Server (`ESG_MCP_Server`) là gì và tại sao AI Chatbot cần gọi MCP trước khi trả lời?**
   → *Trả lời:* MCP (Model Context Protocol) là giao thức chuẩn hóa (JSON-RPC 2.0 qua `/wp-json/esg-ai/v1/mcp`) giúp AI gọi các công cụ chỉ đọc có kiểm soát thay vì tự đoán dữ liệu. Khi người dùng hỏi giá gói hay mã giảm giá, `ESG_AI_Chatbot` gọi `ESG_MCP_Server::dispatch_for_prompt()` để đọc giá VND, coupon (`ESG10`, `ESG50K`) và bài viết thật từ DB WordPress, ngăn AI bịa thông tin (*hallucination*). Khi tra đơn hàng (`lookup_online_order_status`), tool bắt buộc đối chiếu cả `order_id` lẫn `billing_email` bằng `hash_equals()` để không lộ dữ liệu cá nhân người khác.
8. **Luồng "Đơn Online" trên website xử lý khác gì với bán hàng ship COD truyền thống?**
   → *Trả lời:* Vì sản phẩm là khóa học/tài liệu số PDF, `ESG_Checkout_Flow` ẩn địa chỉ giao hàng vật lý (`woocommerce_cart_needs_shipping_address => false`) và loại bỏ cổng `cod` (`filter_online_only_gateways()`), chỉ giữ `>= 2` cổng Online (`esg_online_pay` VietQR, `esg_ewallet_sandbox` MoMo/VNPay/Visa Sandbox, `bacs`). Khi thanh toán Sandbox hoặc xác nhận `esg_sandbox_confirm_payment` (kiểm tra nonce + `order_key`), hệ thống chuyển đơn sang `processing`, chạy `unlock_order_deliverables()` và hiển thị nút tải PDF trực tiếp trên trang Cảm ơn (`#esg-thankyou-downloads`), còn file gốc trong `uploads/esg-downloads/` bị khóa HTTP trực tiếp trên cả `.htaccess` và Nginx `restrictions.conf.hbs`.

#### B. Kịch bản Luyện tập Thao tác tại chỗ 10 phút (C12)
1. **Đề mẫu 1 (Đổi màu nút/thương hiệu toàn trang):**
   - *Vị trí sửa:* `app/public/wp-content/themes/blocksy-child/assets/css/design-tokens.css` → sửa biến `--palette-violet-600` (hoặc `--color-primary`).
   - *Lý do chạy nhanh:* Toàn bộ nút, liên kết active và bảng màu Blocksy (`--theme-palette-color-1`) tham chiếu biến này nên đổi đồng loạt toàn site chỉ với 1 dòng CSS.
2. **Đề mẫu 2 (Thêm 1 mục thông tin / nút / banner ngắn dưới mỗi bài viết hoặc footer):**
   - *Vị trí sửa:* Hook trong `blocksy-child/functions.php` (VD: `add_filter('the_content', ...)` hoặc `add_action('wp_footer', ...)`) kèm hàm escape `esc_html()` / `esc_url()`.
3. **Đề mẫu 3 (Cập nhật `robots.txt` chặn thêm 1 URL hoặc loại trang khỏi sitemap):**
   - *Vị trí sửa:* `app/public/wp-content/plugins/esg-rubric-suite/includes/class-esg-seo-analytics.php` (hằng số `UTILITY_SLUGS` hoặc mảng `$rules` trong `filter_robots_txt()`).
4. **Đề mẫu 4 (Tạo nhanh 1 mã giảm giá mới hoặc kiểm tra cổng Online & commit sạch lên Git):**
   - *Thao tác:* WooCommerce → Marketing → Coupons → Add coupon (hoặc dùng **Settings → ESG Rubric Suite** kiểm tra bảng Live Self-Audit, kiểm tra `git diff` → `git add <file>` → `git commit -m "..."` → `git push`).
