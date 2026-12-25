# Nhật ký sử dụng AI có trách nhiệm

> Đây là bằng chứng cho tiêu chí **C10 — Dùng AI có trách nhiệm**. Mục đích là ghi lại AI đã làm gì, AI sai ở đâu và **con người đã kiểm tra, sửa lại như thế nào**. Nhóm không xem AI là người làm thay; mọi kết quả của AI đều phải được kiểm tra lại.

---

## 1. Quy trình kiểm tra AI của nhóm (4 bước)

1. **Yêu cầu rõ ràng:** nói rõ mục tiêu, công nghệ đang dùng và giới hạn an toàn (không lộ mật khẩu, không tự bịa dữ liệu).
2. **Đọc lại kết quả:** không copy-paste ngay; kiểm tra file, cơ sở dữ liệu, giao diện và log lỗi.
3. **Ghi lại lỗi của AI:** phân loại lỗi kỹ thuật, thông tin sai, lỗi bảo mật hoặc sao chép nhầm thương hiệu.
4. **Tự sửa và kiểm tra lại:** viết bản sửa, chạy kiểm tra cú pháp, thử trên website thật rồi mới hoàn thành.

---

## 2. Chín lần AI làm sai và cách con người sửa

### Case #01 — Xóa tính năng nhưng để lại bảng rác trong cơ sở dữ liệu

- **Giao cho AI:** dọn lại module tài khoản, bỏ tính năng “Ví Xu” không dùng nữa.
- **AI làm sai:** xóa code nhưng không xóa 2 bảng và 2 tùy chọn còn sót trong MySQL; còn gọi hàm tạo bảng sai cách khiến log báo lỗi “bảng đã tồn tại” 3 lần.
- **Cách kiểm tra:** đọc log PHP và mở file SQL, thấy rõ bảng `wp_esg_coin_wallets`, `wp_esg_coin_ledger` vẫn còn.
- **Cách sửa:** thêm công cụ dọn dẹp an toàn trong plugin `esg-rubric-suite`, chỉ người quản trị mới dùng được và có mã xác nhận (nonce).

### Case #02 — Script nhập ảnh trên Windows làm hỏng đường dẫn

- **Giao cho AI:** viết script tự nhập ảnh và tạo 20+ bài viết chuẩn SEO.
- **AI làm sai:** đường dẫn Windows có dấu `\` bị biến thành chuỗi lỗi `c:UsersNam...`; đoạn tìm-thay-thế viết sai regex; 16 ảnh bị lưu sai đường dẫn, nhiều bài thiếu ảnh và tiêu đề phụ.
- **Cách kiểm tra:** đối chiếu bảng ảnh trong database, đọc log WordPress và đếm số bài có `<h2>`, `<img>`.
- **Cách sửa:** bỏ script lỗi, xóa 16 ảnh hỏng, dùng hàm chuẩn của WordPress để xử lý đường dẫn, bổ sung tiêu đề phụ và ảnh có mô tả tiếng Việt.

### Case #03 — Cấu hình bảo mật quá chặt làm hỏng Google Analytics

- **Giao cho AI:** thêm các lớp bảo mật cho website (chống XSS, chống nhúng iframe lạ).
- **AI làm sai:** chặn toàn bộ tên miền ngoài, khiến trình duyệt không tải được Google Analytics và không gửi được dữ liệu.
- **Cách kiểm tra:** đọc lại phần cấu hình bảo mật, đối chiếu danh sách tên miền được phép.
- **Cách sửa:** chỉ mở đúng tên miền cần thiết của Google; giữ API key ở phía máy chủ, không đưa ra trình duyệt.

### Case #04 — “Bẫy môi trường thật” làm mất cổng thanh toán và lộ thông tin thương hiệu khác

- **Giao cho AI:** làm trang chủ, footer, blog mẫu và cổng thanh toán VietQR mô phỏng.
- **AI làm sai:** cổng thanh toán tự ẩn khi chạy trên tên miền thật, chỉ còn 1 cách thanh toán; footer và 4 bài viết còn sót số giấy phép, địa chỉ, email của một thương hiệu khác.
- **Cách kiểm tra:** đối chiếu mã nguồn, mở website thật và so sánh thông tin pháp nhân.
- **Cách sửa:** sửa điều kiện hiển thị thanh toán, thêm cổng thanh toán thử thứ hai, xóa toàn bộ thông tin của thương hiệu khác khỏi footer và 22 bài viết.

### Case #05 — Sửa nhầm file cache, trùng khối bài liên quan và nguy cơ chatbot bịa giá

- **Giao cho AI:** tích hợp giao diện, bài viết liên quan, nút Zalo/Facebook và chatbot tư vấn gói học.
- **AI làm sai:** sửa trực tiếp vào file cache tự sinh (lần sau sẽ mất), chèn trùng 2 khối “Bài viết liên quan”, đổi màu chữ ngoài ý muốn; chatbot có thể tự bịa giá hoặc mã giảm giá.
- **Cách kiểm tra:** so sánh giao diện thật, kiểm tra thứ tự CSS và luồng trả lời chatbot.
- **Cách sửa:** sửa đúng file nguồn, thêm lớp chặn khối liên quan bị trùng, tạo **MCP Server** để chatbot đọc dữ liệu thật (giá, mã giảm giá, đơn hàng) trước khi trả lời.

### Case #06 — Lỗi giao diện đặt hàng trên điện thoại

- **Giao cho AI:** kiểm tra trước khi ra mắt, sửa form thanh toán và nút liên hệ nổi trên mobile.
- **AI làm sai:** vẫn bắt nhập địa chỉ dù sản phẩm là hàng số; nút Zalo/Facebook che nút đăng nhập trên màn hình nhỏ.
- **Cách kiểm tra:** mở trình duyệt ở kích thước 375×667, chụp màn hình và kiểm tra DOM.
- **Cách sửa:** bỏ bắt buộc địa chỉ cho sản phẩm số, ẩn nút nổi ở các trang đăng nhập/tài khoản, thêm gợi ý mật khẩu mạnh.

### Case #07 — Tài liệu tải về và phân quyền chưa đúng

- **Giao cho AI:** kiểm tra file PDF/CSV giao cho khách và quyền truy cập.
- **AI làm sai:** PDF cũ chỉ 1–2 trang, thiếu dấu, CSV chỉ có 13/40 tiêu chí; tài khoản `Admin` mặc định vẫn lộ qua sitemap.
- **Cách kiểm tra:** mở thử PDF, đếm dòng CSV, gọi thử URL sitemap người dùng.
- **Cách sửa:** tạo lại 7 PDF tiếng Việt có dấu và CSV đủ 40 tiêu chí, đổi tài khoản admin sang tên riêng, tạo 3 tài khoản demo, tắt sitemap người dùng.

### Case #08 — Nguy cơ sao chép nội dung và xung đột giao diện

- **Giao cho AI:** nâng cấp trang cố vấn, giới thiệu, thanh toán 2 bước và phân trang blog.
- **AI làm sai:** có xu hướng lấy nguyên tên/ảnh người thật từ trang tham khảo; một quy tắc CSS màu tím đè lên nút lọc màu đen.
- **Cách kiểm tra:** đối chiếu bản quyền, kiểm tra thứ tự CSS và chạy kiểm tra cú pháp PHP.
- **Cách sửa:** viết lại 100% nội dung, dùng nhân vật minh họa hư cấu, tách quy tắc CSS, thêm 5 trang mới và 14 ảnh WebP nhẹ.

### Case #09 — Bảng tự kiểm tra báo “đạt” nhưng website thật chưa cấu hình

- **Giao cho AI:** rà soát Rubric, tự đăng nhập website live và làm nốt các mục còn thiếu.
- **AI làm sai:** bảng tự kiểm tra chỉ nhìn cấu hình nội bộ nên báo đạt, trong khi website thật chưa có Google Analytics/Search Console, còn 3 bản cập nhật, thư mục backup trống và MCP chưa có token.
- **Cách kiểm tra:** xem mã HTML thật, đăng nhập quản trị, đo PageSpeed, tạo backup và khôi phục thử.
- **Cách sửa:** gắn GA4 `G-K8CCKPQQZ7`, xác minh Search Console, gửi sitemap 62 URL, cập nhật plugin/giao diện, tạo backup đầy đủ và khôi phục thử 157 câu lệnh SQL trên live; đo PageSpeed mobile được 80/100. Ghi nhận trung thực: Google cần thêm thời gian index, MCP/API key AI chưa cấu hình và lịch sử Git hiện chỉ có 1 tác giả.

---

## 3. Kết quả

- Đã ghi lại **9 trường hợp** AI làm sai hoặc thiếu, vượt yêu cầu tối thiểu 3 trường hợp.
- Mỗi trường hợp đều có: yêu cầu đã giao, lỗi của AI, cách kiểm tra thực tế và cách sửa của con người.
- Các bài học chính: không tin ngay kết quả AI, luôn kiểm tra trên website thật, không đưa bí mật lên GitHub và phải thử khôi phục backup chứ không chỉ tạo backup.
