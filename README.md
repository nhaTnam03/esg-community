# ESG Community — Học và thực hành phát triển bền vững

![Ảnh minh họa ESG Community](docs/images/readme-banner.webp)

> **ESG Community** là website mô phỏng phục vụ đồ án môn học *Phần mềm Mã nguồn mở*. Website giúp người trẻ, sinh viên, chuyên gia và doanh nghiệp nhỏ tiếp cận kiến thức, khóa học và tài liệu về **phát triển bền vững (ESG)**.
>
> 🌐 Website đang chạy thật: **https://esgcommunity.id.vn/**

---

## 1. ESG là gì?

**ESG** là viết tắt của 3 từ tiếng Anh:

- **E — Environment (Môi trường):** bảo vệ môi trường, tiết kiệm năng lượng, giảm rác thải.
- **S — Social (Xã hội):** con người, giáo dục, cộng đồng, bình đẳng và sức khỏe.
- **G — Governance (Quản trị):** minh bạch, trách nhiệm và quản lý công bằng.

![Ba trụ cột ESG](docs/images/esg-pillars.webp)

*(Hình minh họa 3 trụ cột Môi trường — Xã hội — Quản trị)*

---

## 2. Website này dùng để làm gì?

1. **Đọc bài viết dễ hiểu:** 22 bài blog tiếng Việt về ESG, CSR, tài chính xanh, COP31, kỹ năng bền vững... Có chuyên mục, tìm kiếm, bài viết liên quan và ảnh minh họa.
2. **Tìm người hướng dẫn và tài liệu học:** các trang Giới thiệu, Người hướng dẫn, E-Learning, Toolkit, Media và Hướng dẫn sử dụng.
3. **Chọn gói học và thanh toán thử:** 14 sản phẩm/gói đào tạo cho doanh nghiệp và cá nhân; có giỏ hàng, mã giảm giá (`esg10`, `esg50k`) và 2 cách thanh toán mô phỏng: **VietQR** và **chuyển khoản ngân hàng**.
4. **Liên hệ nhanh:** form liên hệ, Zalo và Facebook.
5. **Hỏi trợ lý ảo:** chatbot trả lời câu hỏi về gói học, mã giảm giá, bài viết và đơn hàng.

> ⚠️ **Lưu ý:** Đây là website đồ án phục vụ học tập, không hoạt động thương mại. Thanh toán chỉ là mô phỏng, không trừ tiền thật.

![Cộng đồng ESG](docs/images/esg-community.webp)

---

## 3. Điểm nổi bật

- **Xem tốt trên điện thoại:** điểm PageSpeed mobile **80/100**, tốc độ tải nhanh, ảnh được nén sang định dạng WebP nhẹ.
- **Bảo mật cơ bản:** bắt buộc mật khẩu mạnh, có câu hỏi xác minh (CAPTCHA) khi đăng nhập/đăng ký, tạm khóa sau 5 lần nhập sai trong 15 phút.
- **Không lộ thông tin nhạy cảm:** không đưa mật khẩu, file cấu hình `wp-config.php`, file backup hay API key lên GitHub.
- **Sao lưu và khôi phục thật:** quản trị viên có thể tạo file sao lưu cơ sở dữ liệu + mã nguồn, kiểm tra toàn vẹn và khôi phục lại; đã thử khôi phục thực tế trên website live.
- **SEO cơ bản:** có `sitemap.xml`, `robots.txt`, kết nối Google Search Console và Google Analytics 4.
- **Ghi lại cách dùng AI:** có nhật ký AI ghi rõ AI làm sai gì và con người đã kiểm tra, sửa lại thế nào.

---

## 4. Công nghệ sử dụng (giải thích đơn giản)

| Thành phần | Dùng để làm gì |
|---|---|
| **WordPress 7.2** | Bộ khung quản trị nội dung của website |
| **WooCommerce 11.4.1** | Quản lý sản phẩm, giỏ hàng, mã giảm giá và thanh toán |
| **Blocksy + Blocksy Child** | Giao diện website và phần giao diện tự chỉnh riêng |
| **WindPress (Tailwind CSS)** | Viết và tối ưu giao diện nhanh, gọn |
| **Plugin `esg-rubric-suite`** | Plugin tự viết: quản lý SEO, GA4/Search Console, chatbot, MCP, sao lưu/khôi phục và bảng tự kiểm tra Rubric |
| **MU-Plugins (`mu-plugins/`)** | Các mô-đun tự viết chạy tự động: bảo mật, CAPTCHA, mật khẩu mạnh, nén ảnh, luồng thanh toán, phân quyền... |
| **Google Analytics 4 & Search Console** | Đo lượt truy cập và theo dõi website trên Google |
| **MCP Server + AI Chatbot** | Cung cấp dữ liệu thật cho chatbot trả lời, hạn chế việc AI tự bịa thông tin |

---

## 5. Cấu trúc thư mục chính

```text
esg-community/
├── README.md                 # Giới thiệu dự án (file bạn đang đọc)
├── LICENSE                   # Giấy phép gốc GNU GPL v2.0 bằng tiếng Anh
├── LICENSE-SIMPLE.md         # Giải thích giấy phép bằng tiếng Việt dễ hiểu
├── CREDITS.md                # Danh sách thành phần, giấy phép và nguồn ảnh
├── docs/
│   ├── AI_LOG.md             # Nhật ký dùng AI có trách nhiệm
│   └── images/               # Ảnh minh họa dùng trong README
├── conf/                     # Mẫu cấu hình máy chủ (Nginx/PHP/MySQL), không chứa mật khẩu thật
└── app/public/
    ├── wp-config-sample.php  # File mẫu cấu hình WordPress
    └── wp-content/
        ├── themes/blocksy-child/       # Giao diện tự phát triển
        ├── plugins/esg-rubric-suite/   # Plugin tự phát triển
        └── mu-plugins/                 # Các mô-đun bảo mật và chức năng tự động
```

---

## 6. Tài khoản và phân quyền

Website có 4 vai trò tách biệt để dễ kiểm thử:

| Vai trò | Tài khoản demo | Quyền chính |
|---|---|---|
| Quản lý website | `esg_nam_admin` | Toàn quyền quản trị |
| Biên tập viên | `esg_editor_demo` | Viết và quản lý bài blog |
| Quản lý cửa hàng | `esg_shop_demo` | Quản lý sản phẩm, đơn hàng, mã giảm giá |
| Khách hàng | `esg_customer_demo` | Mua hàng và xem tài khoản cá nhân |

*(Mật khẩu chỉ cấp cho giảng viên khi vấn đáp/thao tác tại chỗ, không lưu trong GitHub.)*

---

## 7. Giấy phép — hiểu đơn giản

Mã nguồn tự phát triển của dự án dùng giấy phép **GPL-2.0-or-later** (GNU General Public License v2.0 hoặc mới hơn).

Nói ngắn gọn:

- ✅ Được **sử dụng, sửa chữa và chia sẻ** miễn phí.
- ✅ Nếu phát hành lại bản đã sửa, cần **giữ giấy phép mở** và **ghi nguồn**.
- ❌ Không được biến thành phần mềm đóng, không được xóa thông tin tác giả.
- Ảnh, nội dung và thương hiệu trong dự án là tài sản nội bộ hoặc minh họa tự tạo, không sao chép từ website khác.

📄 Văn bản pháp lý gốc: [LICENSE](LICENSE) · Bản giải thích dễ hiểu: [LICENSE-SIMPLE.md](LICENSE-SIMPLE.md) · Danh mục thành phần và nguồn ảnh: [CREDITS.md](CREDITS.md)

---

## 8. Tình trạng kiểm tra thực tế (22/12/2026)

- ✅ Website live hoạt động bình thường, tự chuyển từ HTTP sang HTTPS.
- ✅ Có 22 bài viết, 14 sản phẩm, 2 mã giảm giá và 2 phương thức thanh toán mô phỏng.
- ✅ Đã kết nối Google Analytics 4 (`G-K8CCKPQQZ7`) và xác minh Google Search Console thành công; Google đã đọc sitemap gồm **64 URL**.
- ⏳ Một số URL đã được gửi yêu cầu lập chỉ mục; Google cần thêm 1–3 ngày để hiển thị đầy đủ trên kết quả tìm kiếm.
- ✅ PageSpeed mobile: **80/100** (Accessibility 97, Best Practices 100, SEO 92).
- ✅ WordPress, giao diện và plugin đã cập nhật mới nhất, không còn bản chờ cập nhật.
- ✅ Đã tạo bản sao lưu đầy đủ và **khôi phục thử thành công** trên website live (157 câu lệnh SQL), dữ liệu và giao diện vẫn hoạt động bình thường.
- ✅ Trang quản trị có đủ 4 vai trò; giỏ hàng, mã giảm giá, CAPTCHA đăng nhập sai đều đã kiểm thử.
- ⏳ Còn cần cấu hình `ESG_MCP_TOKEN` và API key AI (Gemini/Claude/Ollama) trên website live để chatbot dùng mô hình AI đầy đủ; hiện chatbot đang trả lời bằng dữ liệu nội bộ (FAQ/MCP).
- ℹ️ Lịch sử Git hiện chỉ có 1 tác giả; nếu yêu cầu mỗi thành viên có commit riêng, cần các thành viên tự thực hiện thêm.

---

## 9. Tài liệu liên quan

- 🌐 Website: https://esgcommunity.id.vn/
- 🤖 Nhật ký sử dụng AI có trách nhiệm: [docs/AI_LOG.md](docs/AI_LOG.md)
- 📄 Giấy phép dễ hiểu: [LICENSE-SIMPLE.md](LICENSE-SIMPLE.md)
- 📋 Nguồn gốc mã nguồn, giấy phép và ảnh: [CREDITS.md](CREDITS.md)
