# ESG Community Platform — WordPress + WooCommerce + Blocksy Child + WindPress

> Nền tảng tri thức, đào tạo và thương mại điện tử Phát triển Bền vững (ESG) tại Việt Nam — xây dựng trên **WordPress 7.2**, **Blocksy Child Theme**, **WooCommerce 11.3.2**, **WindPress (Tailwind CSS)** và mã nguồn tùy biến phát hành theo giấy phép **GPL-2.0-or-later**.

---

## 1. Tổng quan Dự án & Chức năng

**ESG Community** kết nối người trẻ, chuyên gia và doanh nghiệp SME tiếp cận thực hành ESG qua 4 trụ cột:
1. **Knowledge Hub, Cố vấn & Blog Chuyên đề:** Kho bài viết chuẩn SEO (`22` bài tiếng Việt phân chuyên mục, phân trang `« ‹ 1 2 3 4 › »`), tìm kiếm nhanh, hình minh họa WebP, bài viết liên quan; cùng mạng lưới **Người hướng dẫn** (`/nguoi-huong-dan/`), **E-Learning** (`/e-learning/`), **Toolkit** (`/toolkit/`), **Media** (`/media/`) và **Hướng dẫn sử dụng** (`/huong-dan-su-dung/`).
2. **Giải pháp & Gói Đào tạo / CoP (100% Đơn Online — WooCommerce):**
   - Khối Doanh nghiệp (`Gói A/B/C/P`), khối Cá nhân (`Gói A/B/C/C+`), CoP & Toolkit PDF; nút CTA chuẩn khóa học (`Đăng ký ngay`) kèm khối giảng viên/cố vấn hướng dẫn và giao diện thanh toán 2 bước `Đăng ký` gọn sạch (`1 Đơn hàng` — `2 Thanh toán`).
   - Hỗ trợ `>= 2` phương thức thanh toán Online (`esg_online_pay` VietQR, `bacs`; thêm `esg_ewallet_sandbox` khi `WP_ENVIRONMENT_TYPE=local`), tắt COD/địa chỉ giao hàng vật lý (bỏ bắt buộc địa chỉ ở cả `woocommerce_default_address_fields` và `woocommerce_get_country_locale`), mã giảm giá (`ESG10`, `ESG50K`), hóa đơn VAT ẩn/hiện theo checkbox và mở khóa tài liệu số tức thì sau khi xác nhận đơn Online.
   - *Lưu ý:* Website đồ án môn Phần mềm Mã nguồn mở — Dự án mô phỏng phục vụ học tập, không hoạt động thương mại.
3. **WordPress MCP Server & Trợ lý AI Chatbot:**
   - **MCP Server (`ESG_MCP_Server`):** Endpoint JSON-RPC 2.0 `/wp-json/esg-ai/v1/mcp` cung cấp 5 công cụ chỉ đọc truy vấn dữ liệu sống của website (yêu cầu Bearer token `ESG_MCP_TOKEN`).
   - **AI Chatbot (`ESG_AI_Chatbot`):** Lấy dữ liệu trực tiếp qua MCP Server trước khi gọi Gemini/Claude/Ollama hoặc FAQ nội bộ.
4. **Phân quyền Vai trò, Bảo mật, Sao lưu/Khôi phục & Tối ưu Kỹ thuật:**
   - **Phân quyền RBAC rõ ràng (Rubric B8):** Không dùng tài khoản `Admin` mặc định; sử dụng quản trị viên riêng (`esg_nam_admin`) và 3 vai trò demo tách biệt (`editor`: `esg_editor_demo`, `shop_manager`: `esg_shop_demo`, `customer`: `esg_customer_demo`); tắt hoàn toàn `users` sitemap (`/wp-sitemap-users-1.xml`) để chống lộ danh sách tài khoản.
   - **Chống tấn công đăng nhập:** Khóa IP sau **5 lần** nhập sai trong 15 phút kết hợp **CAPTCHA toán học nhẹ (không dùng API ngoài)** trên cả `/wp-login.php` (đăng nhập, quên mật khẩu, đăng ký), form WooCommerce (`/tai-khoan/`) và cổng `[esg_auth_portal]`; ép **mật khẩu mạnh** (`>= 8` ký tự gồm chữ hoa, chữ thường, số và ký tự đặc biệt) kèm gợi ý trực tiếp trên form đăng ký.
   - **Bảo vệ tệp số & URL động:** Chặn HTTP trực tiếp tới `uploads/esg-downloads/` và `woocommerce_uploads/` trên Nginx (`restrictions.conf.hbs`) & Apache (`.htaccess`); tự động ánh xạ URL `.local` sang tên miền chạy thực tế khi đổi `home_url()`.
   - **Sao lưu & Khôi phục (`ESG_Backup_Restore`):** Tích hợp trực tiếp tại *Cài đặt -> ESG Rubric Suite*, xuất DB `.sql.gz` + `.meta.json` (SHA-256) + tùy chọn ZIP mã nguồn tùy biến (đã loại trừ `local-by-flywheel-*.php`) vào thư mục `backups/esg-db/` (ngoài webroot và bị `.gitignore` chặn), hỗ trợ kiểm tra toàn vẹn & khôi phục an toàn (tự tạo bản chụp `pre-restore` trước khi ghi đè).
   - **SEO & Tốc độ Mobile:** Có `robots.txt` và `/wp-sitemap.xml` chuẩn (loại trang tiện ích & users sitemap); gộp/tải bất đồng bộ `Material Symbols` + `display=swap`; thêm `defer` cho script không thiết yếu; bổ sung `width`/`height`/`decoding="async"`/`loading="lazy"` (`fetchpriority="high"` cho ảnh Hero) và nén ảnh `uploads/` sang **WebP <= 150KB**.

---

## 2. Cấu trúc Mã nguồn Chính

```text
esg-community/
├── .gitignore                                # Chặn wp-config.php, *.sql, backups/, logs/, uploads/, WP core
├── LICENSE                                   # GNU General Public License v2.0 (GPL-2.0-or-later)
├── README.md                                 # Tài liệu kiến trúc, bảo mật, bản quyền & tự kiểm tra
├── CREDITS.md                                # Danh mục kiểm kê 100% theme, plugin, mu-plugins, font & ảnh
├── docs/                                     # AI_LOG.md (nhật ký sử dụng AI có trách nhiệm)
├── conf/                                     # Mẫu cấu hình Nginx/PHP/MySQL
└── app/public/
    ├── wp-config-sample.php                  # Mẫu cấu hình WordPress (không chứa mật khẩu/API key thật)
    └── wp-content/
        ├── themes/blocksy-child/             # Child Theme Blocksy (tokens CSS, UI CSS/JS, defer JS)
        ├── plugins/esg-rubric-suite/         # SEO/GA4/GSC, MCP Server, AI Chatbot, Checklist, Backup/Restore
        └── mu-plugins/                       # Hardening, Math CAPTCHA, Strong PW, WebP/Image opt, Shop flows
```

---

## 3. Bảo mật Cấu hình (`wp-config-sample.php`)

- Tuyệt đối không lưu `wp-config.php`, tệp `.env`, tệp `.sql`/`.sql.gz`, mật khẩu DB hay API key trong phạm vi theo dõi mã nguồn.
- Các khóa/biến môi trường (`ESG_GSC_TOKEN`, `ESG_GA4_ID`, `ESG_GEMINI_API_KEY`, `ESG_CLAUDE_API_KEY`, `ESG_MCP_TOKEN`, `DISALLOW_FILE_EDIT`) được đọc an toàn từ hằng số định nghĩa cục bộ trong `wp-config.php` hoặc tùy chọn WP Admin.

---

## 4. Tóm tắt Giấy phép & Nguồn gốc (License Summary)

Chi tiết đầy đủ 100% thành phần và bảng đối chiếu ảnh xem tại [CREDITS.md](CREDITS.md).

| Nhóm thành phần | Thành phần / Số lượng | Giấy phép | Nguồn gốc |
|---|---|---|---|
| **Nền tảng Core** | WordPress `7.2` (`vi`) | **GPL-2.0-or-later** | WordPress.org |
| **Themes** | `blocksy-child` `1.0.0` (active), `blocksy` `2.1.63` (parent), `twentytwentyfive` `1.5` (mặc định dự phòng) | **GPL-2.0-or-later** | Tự phát triển / CreativeThemes / WordPress.org |
| **Plugins tùy biến & OSS** | `esg-rubric-suite` `1.0.0`, `blocksy-companion` `2.1.63` | **GPL-2.0-or-later** | Tự phát triển / CreativeThemes (WP.org) |
| **Plugins GPLv3 & MIT** | `woocommerce` `11.3.2`, `windpress` `3.2.95` (+ Tailwind CSS bundled) | **GPL-3.0-or-later** / **MIT** | Automattic / WindPress / Tailwind Labs |
| **MU-Plugins** | `esg-community-core.php` + 7 mô-đun (`esg-modules/*`) | **GPL-2.0-or-later** | ESG Community Engineering (tự phát triển) |
| **Fonts & Icons** | Be Vietnam Pro, Plus Jakarta Sans, Material Symbols, Inline SVG | **OFL-1.1** / **Apache-2.0** / **GPL-2.0-or-later** | Google Fonts / Nội bộ |
| **Ảnh & Đồ họa** | 47 tệp WebP/PNG trong `uploads/2026/12/` (`<= 144 KB`) + 1 placeholder WooCommerce | **GPL-2.0-or-later** / **GPL-3.0-or-later** / Minh họa dự án | Nội bộ ESG Community & minh họa ESG |

---

## 5. Tài liệu & Giấy phép

- **Giấy phép mã nguồn tùy biến:** **GNU General Public License v2.0 or later (`GPL-2.0-or-later`)** — xem [LICENSE](LICENSE).
- **Nhật ký dùng AI có trách nhiệm:** [docs/AI_LOG.md](docs/AI_LOG.md).
