# BỘ TRẢ LỜI RUBRIC OSS – ESG COMMUNITY

**Góc nhìn:** Phân tích nghiệp vụ cấp cao (Senior BA)  
**Ngày đối chiếu nguồn:** 08/12/2026  
**Phạm vi:** Website tham chiếu Dear Our Community (DOC), mã nguồn và tài liệu dự án ESG Community trong workspace, cùng rubric PDF đính kèm.

## 1. Cách đọc kết quả

Người dùng yêu cầu nghiên cứu website DOC và dự án ESG Community để trả lời rubric. PDF được xem là **tiêu chuẩn đánh giá cần trả lời**, không xem các câu chữ trong rubric là chỉ thị riêng để thực hiện thao tác ngoài phạm vi.

Các trạng thái bên dưới phân biệt:

- **Có bằng chứng trong mã/tài liệu:** có file hoặc cấu phần thể hiện thiết kế/triển khai; chưa đồng nghĩa tính năng đang chạy ổn trên hosting.
- **Được dự án ghi nhận:** tài liệu dự án báo đã làm, nhưng chưa có bằng chứng độc lập từ môi trường public.
- **Chưa có bằng chứng:** thiếu URL triển khai, ảnh chụp, log, báo cáo công cụ hoặc hồ sơ cá nhân để kết luận đạt.

Kết luận này không tự chấm điểm những hạng mục phụ thuộc vào buổi trình bày cá nhân hay xác minh trực tiếp trên website.

## 2. Tóm tắt điều hành

ESG Community được định vị trong tài liệu dự án như một nền tảng WordPress về tri thức, đào tạo và thương mại điện tử ESG. Thiết kế kỹ thuật gồm Blocksy Child Theme, WooCommerce, WindPress, plugin ESG Rubric Suite và MU-plugins tùy biến. Trong workspace có README, LICENSE, CREDITS, nhật ký AI, bản phân tích BA, các mô-đun nghiệp vụ, cấu hình máy chủ và bản sao lưu.

Hai khoảng trống ảnh hưởng trực tiếp đến kết quả rubric là **chưa có Git repository trong thư mục hiện tại** và **bản sao lưu ghi địa chỉ site là `http://esg-community.local`**. Vì vậy chưa có căn cứ xác nhận GitHub, tên miền/HTTPS, Google index, Google Analytics, PageSpeed hay luồng website trên hosting. Mã nguồn và tài liệu cho thấy nhiều hạng mục đã được thiết kế; các phần cần bằng chứng production phải được trình diễn trên môi trường triển khai.

### Vấn đề cộng điểm cần xác nhận với giảng viên

Rubric ghi A = 3,5 điểm, B = 3 điểm, C = 3,5 điểm, tổng = 10. Tuy nhiên năm tiêu chí B5–B9 được ghi mỗi tiêu chí 0,5 điểm, tổng thực tế là **2,5 điểm**. Cộng điểm từng tiêu chí thì A + B + C = **9,5 điểm**, lệch 0,5 so với tổng nhóm B và tổng điểm ghi ở rubric. Điểm cộng là tối đa +1, tổng không quá 10; rubric không phân bổ cụ thể phần 0,5 còn thiếu hoặc cách áp dụng điểm cộng. Cần hỏi giảng viên cách tính chính thức, không tự gán 0,5 điểm vào tiêu chí nào.

## 3. Dữ liệu nghiệp vụ rút ra từ website DOC

### 3.1. Định vị và các nhóm người dùng

DOC trình bày hai nhu cầu liên kết với nhau: giúp người trẻ tiếp cận kiến thức/cơ hội nghề nghiệp bền vững, đồng thời giúp doanh nghiệp xây năng lực và đưa ESG vào hoạt động thực tế. Website dùng chuyên gia, doanh nghiệp, trường đại học, cộng đồng thực hành và học liệu để làm cầu nối giữa các nhóm này. Đây là mô hình tham khảo phù hợp để phân tích sản phẩm ESG Community; thông tin nhận diện của DOC không phải dữ liệu của dự án.

### 3.2. Cấu trúc thông tin và hành trình người dùng

Thanh điều hướng liên kết đến Trang chủ, Chúng tôi cung cấp, Về chúng tôi, Kiến thức, Người hướng dẫn, Cộng đồng, Media, Liên hệ và bản tiếng Anh. Nội dung được chia thành các bề mặt khám phá chính:

| Bề mặt | Vai trò nghiệp vụ quan sát được |
|---|---|
| Trang chủ | Truyền tải giá trị, giới thiệu chủ đề, chương trình, sự kiện, số liệu và bằng chứng xã hội; dẫn người dùng đến gói hoặc liên hệ. |
| Chúng tôi cung cấp | Cho phép phân nhánh khách hàng doanh nghiệp/cá nhân, so sánh gói, xem quyền lợi và bắt đầu đăng ký hoặc liên hệ. |
| Kiến thức / E-Learning / Blog | Hỗ trợ tự học qua khóa học, toolkit, video và bài viết; tạo kênh tìm kiếm/khám phá nội dung. |
| Cộng đồng thực hành (CoP) | Bán tư cách thành viên theo cấp; tổ chức học hỏi, chia sẻ kinh nghiệm và kết nối người thực hành. |
| Mentoring Hub | Tìm chuyên gia và đặt lịch tư vấn theo nhu cầu. |
| Liên hệ | Thu lead qua form, email và kênh xã hội. |
| Hướng dẫn và chính sách | Giải thích cách mua/học/đặt dịch vụ, thanh toán, giá, hoàn tiền, quyền/nghĩa vụ, khiếu nại, bảo mật và điều kiện cung cấp. |
| Media | Trang hiện trả trạng thái “Sắp ra mắt”; đây là điểm cần tránh nếu mục tiêu là trải nghiệm hoàn chỉnh. |

### 3.3. Danh mục giải pháp và giá hiển thị

**Doanh nghiệp:** Trang Chúng tôi cung cấp giới thiệu Gói A (1.000.000 VND/tài khoản) về nền tảng thực hành ESG theo ngành; Gói B (4.000.000 VND/tài khoản) bổ sung Quickscan, toolkit và chia sẻ chuyên gia; Gói C là cộng đồng thực hành, giá liên hệ; Gói P là đối tác triển khai sáng kiến, giá liên hệ. Các ngành được nêu gồm sản xuất, thương mại, F&B, bán lẻ và dịch vụ.

**Cá nhân:** Chính sách giá công khai Gói A 1.000.000 VND, Gói B 3.000.000 VND, Gói C 6.000.000 VND và Gói D 10.000.000 VND, với hành trình từ định hướng, ứng dụng, dự án thực tế đến mentoring 1:1. Gói mentoring riêng được báo theo mentor/lịch/hình thức.

**Cộng đồng CoP:** Website nêu Explorer 8.000.000 VND/năm (hoặc 700.000/tháng), Practitioner 12.000.000/năm (hoặc 1.200.000/tháng, tối thiểu 3 tháng), Partner 25.000.000/năm (hoặc 2.400.000/tháng, tối thiểu 6 tháng). Trang CoP hiển thị chương trình dùng thử miễn phí đến 28/02/2027 tại thời điểm khảo sát.

**Chất lượng dữ liệu giá cần lưu ý:** Trang gói doanh nghiệp và Chính sách giá không thống nhất thời hạn truy cập tài liệu: trang gói mô tả Gói A 12 tháng, còn chính sách giá nêu 3 tháng. Trang gói không nêu rõ thời hạn Gói B như chính sách giá (6 tháng). Chính sách giá được ghi cập nhật ngày 15/07/2026. Trước khi dùng các điều khoản này làm benchmark, cần xác nhận với DOC. Tên gói cá nhân trên chính sách giá hiện là A–D; tài liệu blueprint trong workspace lại ghi A/B/C/C+. Không được trộn hai bộ dữ liệu.

### 3.4. Nội dung, số liệu và bằng chứng tin cậy

Trang Chúng tôi cung cấp đang hiển thị 7 khóa học, 3 toolkit và hơn 19.000 học viên. Trang chủ trình bày các số liệu về việc làm xanh ở Đông Nam Á, khó khăn tuyển nhân sự ESG và tỷ lệ người lao động có kỹ năng xanh; website ghi nguồn ADB (2022), ManpowerGroup (2024) và LinkedIn (2023). Đây là **số liệu do website công bố**, không phải kết quả kiểm toán độc lập trong báo cáo này.

Các chủ đề được nhắc trên trang chủ gồm tư duy hệ thống, tác động xã hội, truyền thông tác động, nền tảng/thực hành ESG, stakeholder mapping, gây quỹ bền vững, bình đẳng giới, kinh tế tuần hoàn, giải pháp dựa trên tự nhiên, năng lượng tái tạo và quản trị nước. Knowledge Hub có các video/nghiên cứu tình huống về bán lẻ, du lịch-khách sạn, Water-Energy-Food Nexus và thực hành bền vững cho SME. Blog chứa nội dung về ESG, khí hậu, nghề nghiệp, tài chính cá nhân và các câu chuyện/chương trình của DOC.

Trang gói cũng hiển thị một sự kiện ngày 07/07/2026 dưới nhãn “Sự kiện sắp diễn ra”. Tính đến ngày khảo sát 08/12/2026, ngày này đã qua; đây là dấu hiệu nội dung sự kiện cần có quy trình hết hạn/cập nhật tự động.

Website dùng lời chứng thực, logo đối tác và câu chuyện học viên để củng cố niềm tin. Với ESG Community, chỉ nên học cách tổ chức bằng chứng xã hội; không sao chép tên/logo, lời chứng thực, thông tin pháp nhân hoặc tuyên bố quan hệ đối tác của DOC nếu chưa được cho phép.

### 3.5. Liên hệ và giao dịch dịch vụ

Trang Liên hệ hiển thị form với tên, email, điện thoại và nội dung tin nhắn, cùng email liên hệ và mạng xã hội. Chính sách và User Guide mô tả các luồng riêng cho E-Learning, thanh toán, truy cập khóa học, mentoring, khiếu nại và hoàn phí. BA lesson: cùng một website có nhiều journey (học trực tuyến, mua toolkit/gói, đặt mentoring, đăng ký CoP), mỗi journey cần trạng thái, điều kiện kích hoạt, hỗ trợ và chính sách sau giao dịch riêng.

## 4. Tóm tắt dự án ESG Community trong workspace

### 4.1. Kiến trúc và năng lực được thiết kế

- WordPress + WooCommerce, Blocksy Child Theme, WindPress/Tailwind; mã giao diện tùy biến ở child theme.
- Plugin ESG Rubric Suite gồm các lớp SEO/Analytics, MCP Server, AI Chatbot, compliance checklist và backup/restore.
- MU-plugins chia mô-đun gói, checkout, thanh toán VietQR/e-wallet sandbox, kênh liên hệ, xác thực và tài khoản.
- Tài liệu dự án mô tả Knowledge Hub/blog, nhóm gói doanh nghiệp/cá nhân/CoP, tài liệu số, form liên hệ, coupon, sitemap/robots và bảo vệ file tải.
- Mã nguồn MCP khai báo endpoint REST `/wp-json/esg-ai/v1/mcp`; plugin khai báo endpoint chatbot `/wp-json/esg-ai/v1/chat`. MCP có 5 tool đọc dữ liệu WordPress/WooCommerce; tra cứu đơn yêu cầu mã đơn và email thanh toán. Đây là bằng chứng hiện diện trong mã, chưa phải xác nhận endpoint production đã chạy.

### 4.2. Trạng thái bằng chứng trong môi trường hiện tại

| Hạng mục | Bằng chứng thấy được | Kết luận nghiệp vụ |
|---|---|---|
| Tài liệu dự án | `README.md`, `BA_WEBSITE_BLUEPRINT.md`, `AI_LOG.md`, `CREDITS.md`, `LICENSE` | Nền tảng hồ sơ dự án khá đầy đủ; một số nội dung trong blueprint cần cập nhật theo trạng thái và rubric gốc. |
| Mã tùy biến | Child theme, plugin ESG Rubric Suite, MU-plugins và cấu hình Nginx/PHP | Có cấu trúc kiến trúc và mô-đun thể hiện trong mã; không suy ra đã nghiệm thu hành vi. |
| Bản sao lưu | Metadata ghi ngày 08/12/2026, 52 bảng, 2.785 dòng và URL `http://esg-community.local` | Có hiện vật sao lưu; URL xác nhận đây là môi trường local. Metadata/bản backup không thay thế bằng chứng khôi phục thành công. |
| Git/GitHub | Không thấy thư mục `.git` tại workspace; chưa có remote/repo URL trong thông tin cung cấp | Chưa thể chứng minh commit, đóng góp từng thành viên, GitHub hoặc lịch sử nhiều tuần. |
| Secret/config | Có `app/public/wp-config.php`; `.gitignore` loại trừ file này, SQL, backup, logs và local debug file | Không đọc hoặc công bố giá trị bí mật. `.gitignore` tốt là kiểm soát tương lai, không phải bằng chứng lịch sử repo chưa từng lộ secret. |
| Local debug file | `app/public/local-xdebuginfo.php` tồn tại | Cần loại khỏi bản triển khai production theo tài liệu của chính dự án. |
| Domain, GSC, GA4, PSI, Google index | Không có URL public hoặc ảnh/log kết quả trong workspace được cung cấp | Chưa thể kết luận đạt. |
| Số bài và sản phẩm | Blueprint ghi 22 bài đã làm sạch và 14 sản phẩm; README mô tả các mục tiêu nội dung/giao dịch | Xem là khai báo của tài liệu cho đến khi đối chiếu trực tiếp database/WP Admin và URL đang chạy. Không chứng minh bài đã được Google index. |

## 5. Trả lời từng tiêu chí trong rubric

### A1. Giao diện và đáp ứng – 0,5 điểm

**Câu trả lời mẫu:** Website được tổ chức quanh các tác vụ chính của người dùng ESG: tìm kiến thức, xem giải pháp/gói, kết nối chuyên gia/cộng đồng và liên hệ. Giao diện cần nhận diện rõ, điều hướng nhất quán, không tràn ngang và giữ khả năng sử dụng ở điện thoại lẫn desktop. ESG Community có Blocksy Child Theme cùng design tokens và CSS/JS giao diện; đây là nền tảng tùy biến phù hợp.

**Hiện trạng:** Có bằng chứng về child theme và design tokens trong mã. Chưa có ảnh chụp/URL live chứng minh hiển thị tốt ở thiết bị thật hoặc kích thước 375px, 768px, 1440px.

**Cần trình:** mở trang chủ, gói, bài viết và checkout ở mobile/desktop; thao tác menu và CTA; chứng minh không che anchor, không tràn ngang, chữ dễ đọc và thao tác bàn phím được. Chỉ tuyên bố WCAG AA nếu có phép đo tương phản/kiểm tra thực tế.

### A2. Chức năng theo chủ đề – 1 điểm

**Câu trả lời mẫu:** Luồng có thể chứng minh của dự án cần khép kín từ khám phá nội dung/gói đến hành động: duyệt gói, dùng giỏ hàng/coupon, chọn ít nhất hai cổng thanh toán thử, hoàn tất đơn sandbox và truy cập tài liệu số; với nội dung, người dùng lọc/tìm bài và đi tiếp sang bài liên quan; với lead, gửi form hoặc dùng Zalo/Facebook.

**Hiện trạng:** Các mô-đun checkout, VietQR/e-wallet sandbox, xử lý Thank You/tải số, form/kênh và bài liên quan hiện diện trong code/tài liệu. Tài liệu ghi đã có các coupon `ESG10` và `ESG50K`; chưa có bằng chứng giao dịch thử từ môi trường public.

**Cần trình:** một giao dịch test từ đầu đến cuối; hai phương thức thanh toán hiển thị; mã coupon được áp dụng; đơn có trạng thái rõ; quyền tải phụ thuộc vào đơn hợp lệ; form gửi được; tìm kiếm/chuyên mục/bài liên quan hoạt động; Zalo/Facebook dẫn đúng kênh. Không dùng đơn thật hoặc cổng production để chứng minh test.

### A3. Nội dung – 1 điểm

**Câu trả lời mẫu:** Nội dung ESG phải hữu ích, đúng chủ đề, có cấu trúc SEO, ảnh được cấp quyền/ghi nguồn và số liệu có nguồn/năm. Tài liệu hiện trạng của dự án ghi 22 bài được làm sạch và có cấu trúc/ảnh minh họa. Tuy nhiên tiêu chí còn yêu cầu 20 bài đã được Google index; local `.local` không thể chứng minh phần này.

**Hiện trạng:** Tài liệu dự án khai báo 22 bài và từng ghi nhận các vấn đề nội dung/media đã sửa. Đây là bằng chứng quản lý nội dung ở mức tài liệu; không có báo cáo Search Console hoặc URL production thể hiện 20 trang Indexed.

**Cần trình:** danh sách ít nhất 20 URL public; lấy mẫu kiểm tra H1/H2, slug, meta description, alt, nguồn hình/số liệu; đối chiếu Search Console > Pages/Indexing để chứng minh trạng thái Indexed, phân biệt “đã submit” với “đã index”.

### A4. Theme, plugin tùy biến, Google Console và Analytics – 1 điểm

**Câu trả lời mẫu:** Child theme chứa hành vi/diện mạo phụ thuộc giao diện và không sửa trực tiếp parent theme. Plugin ESG Rubric Suite giữ nghiệp vụ dùng chung như SEO/Analytics, MCP/chatbot và checklist; MU-plugin chứa chức năng nền tảng bắt buộc tải cùng WordPress. Chia lớp như vậy giảm coupling và giúp cập nhật parent theme ít ảnh hưởng code tùy biến.

**Hiện trạng:** Các thư mục/lớp tương ứng tồn tại; entrypoint plugin gọi MCP và chatbot. Mã/tài liệu mô tả khả năng cấu hình GSC/GA4, nhưng không có bằng chứng ownership verification hoặc dữ liệu realtime.

**Cần trình:** mở WP Admin để chỉ vị trí plugin/theme, giải thích một hook/shortcode cụ thể, chỉ đường đi một request; sau đó chứng minh GSC đã xác minh và GA4 Realtime nhận page view. Tránh trình bày “có field cấu hình” như tương đương “đã kết nối”.

### B5. Tên miền và HTTPS – 0,5 điểm

**Câu trả lời mẫu:** Tiêu chí yêu cầu site truy cập công khai qua tên miền riêng và TLS hợp lệ. Metadata sao lưu hiện ghi `http://esg-community.local`; vì vậy bằng chứng hiện có chỉ xác nhận local, chưa xác nhận tiêu chí.

**Cần trình:** URL public mở được từ mạng ngoài, chứng chỉ TLS hợp lệ, redirect HTTP sang HTTPS, không có mixed content hoặc URL `.local` trong link/media. Chuẩn bị domain và hosting trước buổi chấm.

### B6. Git và GitHub – 0,5 điểm

**Câu trả lời mẫu:** Repository cần có README, LICENSE, .gitignore; commit theo tiến độ và có đóng góp từng thành viên; không commit `wp-config.php`, database, mật khẩu hay API key.

**Hiện trạng:** Ba tài liệu README/LICENSE/.gitignore có trong thư mục, nhưng workspace chưa có `.git` nên không chứng minh được repository, lịch sử commit, contributor hay GitHub. Đây là khoảng trống rõ nhất của tiêu chí hiện tại.

**Cần trình:** repo GitHub được cung cấp; Insights/Contributors hoặc lịch sử commit; `.gitignore`; kiểm tra cả working tree và lịch sử để phát hiện secret. Nếu secret từng bị commit, xóa file đơn thuần không đủ: cần thu hồi/rotate credential và xử lý lịch sử theo hướng dẫn giảng viên.

### B7. Giấy phép và ghi nguồn – 0,5 điểm

**Câu trả lời mẫu:** Dự án cần ghi rõ giấy phép và nguồn cho WordPress, theme, plugin, font/icon và ảnh; mã tự phát triển có LICENSE nhất quán; không dùng phần mềm nulled. `CREDITS.md` và LICENSE đang cung cấp nền tảng kiểm kê.

**Hiện trạng:** Có registry thành phần/giấy phép và danh mục nguồn. Việc tài liệu tự ghi “0 nulled” chưa thay thế kiểm tra nguồn cài đặt và quyền sử dụng từng ảnh/logo.

**Cần trình:** đối chiếu từng thành phần đang bật với bảng credits; mở chứng cứ nguồn tải; chọn ngẫu nhiên ảnh để chỉ nguồn/giấy phép; phân biệt logo đối tác thật với hình minh họa học thuật. Chỉ giữ tài sản có quyền sử dụng rõ ràng.

### B8. Bảo mật và sao lưu – 0,5 điểm

**Câu trả lời mẫu:** Có hai năng lực phải chứng minh: giảm khả năng bị xâm nhập (mật khẩu mạnh, hạn chế brute-force/CAPTCHA, cập nhật, bảo vệ file tải, quản trị secret) và khôi phục hoạt động sau sự cố (backup đủ database/files, kiểm tra khả năng restore).

**Hiện trạng:** Có mô-đun xác thực, bảo mật, backup/restore và một bộ SQL nén/ZIP/metadata. Nhưng chưa có biên bản/ảnh/video restore; file `local-xdebuginfo.php` vẫn hiện diện trong cây app. Tài liệu blueprint còn liệt kê user `Admin` local như việc phải xử lý trước production.

**Cần trình:** cấu hình tài khoản và rate limit; bản backup có phạm vi/thời điểm/checksum; restore vào môi trường staging; xác nhận trang, media, đơn hàng và đăng nhập sau restore; xóa debug artifact và kiểm tra quyền truy cập file tải trước khi deploy.

### B9. SEO và tốc độ – 0,5 điểm

**Câu trả lời mẫu:** Sitemap liệt kê URL muốn crawler khám phá; robots.txt hướng dẫn crawl nhưng không đảm bảo index. PageSpeed mobile phải đạt ít nhất 50 theo rubric. Mã SEO/robots/sitemap và tối ưu hình ảnh có mặt trong tài liệu/mã, nhưng chưa có URL hoặc kết quả đo.

**Hiện trạng:** Chưa có bằng chứng truy cập được `/robots.txt`, sitemap của ESG Community, Google Search Console hoặc PageSpeed Mobile trên domain public.

**Cần trình:** mở trực tiếp robots.txt/sitemap; giải thích User-agent/Disallow/Sitemap; kiểm tra sitemap không chứa giỏ hàng/thanh toán/tài khoản; chụp PageSpeed Insights Mobile của URL public và ghi lại ngày đo. Điểm desktop không thay cho Mobile.

### C10. Dùng AI có trách nhiệm – 0,5 điểm

**Câu trả lời mẫu:** Nhật ký AI phải ghi câu hỏi/prompt, đầu ra sai hoặc thiếu, cách con người đối chiếu và thay đổi sau kiểm chứng. `docs/AI_LOG.md` hiện ghi 5 trường hợp, vượt yêu cầu tối thiểu 3 về số lượng trên hồ sơ.

**Hiện trạng:** Nhật ký mô tả lỗi dbDelta/bảng mồ côi, lỗi đường dẫn media/regex, CSP làm chặn GA4, rủi ro ẩn payment/copy nhầm nhận diện DOC và lỗi cache/Related Posts/MCP grounding. Đây là tài liệu minh chứng mạnh; rubric yêu cầu có thể đối chiếu phần thực tế nên cần chuẩn bị log/code liên quan và mỗi thành viên hiểu case mình kể.

### C11. Vấn đáp cá nhân – 1,5 điểm

**Câu trả lời mẫu:** “Phần em phụ trách là **[điền đúng phân công trong PowerPoint]**. Người dùng/nhu cầu là **[pain point]**; em chọn **[file/module/hook]** vì **[lý do kiến trúc]**. Đầu vào được kiểm tra bằng **[sanitize/nonce/capability]**, xử lý ở **[luồng]**, kết quả được kiểm chứng bằng **[log/trình duyệt/DB]**. Giới hạn hiện tại là **[nói đúng gap]**.”

Rubric chấm riêng từng sinh viên, nhưng chưa có danh sách thành viên, phân công hay PowerPoint trong workspace. Không thể điền phần “em phụ trách” thay cho người học. Mỗi sinh viên nên gắn một mô-đun cụ thể với bằng chứng và chuẩn bị ít nhất một câu lý thuyết.

**Ngân hàng câu hỏi và câu trả lời luyện tập:**

1. **Vì sao dùng child theme?** Parent theme chứa sản phẩm gốc; child theme cho phép thay CSS, hook và template mà giảm nguy cơ mất chỉnh sửa khi cập nhật parent. Phần riêng của dự án phải nằm ở child theme hoặc plugin, không sửa trực tiếp parent.
2. **Hook khác shortcode thế nào?** Hook gắn hành vi vào điểm mở rộng của WordPress/WooCommerce; shortcode là giao diện chèn một khối chức năng vào nội dung. Cả hai cần kiểm tra dữ liệu đầu vào và escape đầu ra theo ngữ cảnh.
3. **Vì sao không để API key trong JavaScript hoặc Git?** Trình duyệt/repository có thể bị đọc. Key nên ở server-side secret/config; khi nghi ngờ bị lộ cần rotate vì xóa khỏi file không làm credential cũ mất hiệu lực.
4. **MCP hỗ trợ chatbot ra sao?** Nó đưa ra các công cụ dữ liệu có cấu trúc để chatbot tra cứu gói, bài viết, coupon, hướng dẫn đơn online hoặc trạng thái đơn có điều kiện xác minh. Cơ chế này giảm phụ thuộc vào tri thức tĩnh; vẫn cần xử lý “không tìm thấy” và không tiết lộ dữ liệu cá nhân.
5. **Vì sao tra cứu đơn cần mã đơn và email?** Đó là đối chiếu bổ sung để giảm rủi ro người khác đoán mã đơn. Kết quả trả về phải tối thiểu hóa dữ liệu cá nhân.
6. **Sitemap có đảm bảo Google index không?** Không. Sitemap giúp phát hiện URL; Google quyết định crawl/index theo chất lượng và chính sách. Chỉ Search Console/Google Search xác nhận được trạng thái index.
7. **GPL khác MIT ở điểm nào?** GPL là copyleft: phân phối tác phẩm phái sinh chịu điều kiện cấp phép tương thích của GPL; MIT cho phép tái sử dụng rộng hơn với điều kiện giữ thông báo bản quyền/giấy phép. Cần xem đúng license của từng dependency, không suy ra license ảnh từ license phần mềm.
8. **Backup khác restore thế nào?** Backup là bản sao; restore là quy trình đọc bản sao để khôi phục hệ thống. Chỉ có file backup không chứng minh dữ liệu dùng được hoặc quy trình khôi phục đầy đủ.
9. **Vì sao không sửa cache CSS do WindPress sinh?** Cache có thể bị tạo lại và mất chỉnh sửa. Thay đổi phải đặt ở nguồn được build như token/theme source, rồi tái tạo cache.
10. **Làm gì khi GA4 không nhận dữ liệu?** Kiểm tra cấu hình Measurement ID, page source/network, CSP, consent, chặn tracking của trình duyệt và GA4 Realtime; phân biệt lỗi cấu hình với độ trễ dữ liệu.

### C12. Thao tác tại chỗ – 1,5 điểm

**Câu trả lời mẫu:** Chọn thay đổi nhỏ, có thể kiểm chứng trong 10 phút, giải thích trước-sau và tự thao tác. Ví dụ: thay một token màu trong child theme rồi mở trang responsive để chứng minh phạm vi ảnh hưởng; hoặc cập nhật một đoạn nội dung/alt và kiểm tra trang render. Nếu giảng viên yêu cầu commit, làm trên repository đã được chuẩn bị.

**Kịch bản 10 phút:**

| Thời gian | Việc làm | Kết quả cần nói rõ |
|---|---|---|
| 0–1 phút | Nhắc lại yêu cầu và xác định trang/file liên quan | Chốt phạm vi nhỏ, không sửa parent theme hoặc secret. |
| 1–3 phút | Tìm token/selector hoặc template đang sở hữu giao diện đó | Giải thích vì sao sửa đúng lớp. |
| 3–6 phút | Sửa một giá trị hoặc một nội dung có kiểm soát | Nêu trước/sau và ảnh hưởng mong đợi. |
| 6–8 phút | Làm mới trang, kiểm tra desktop/mobile và console cơ bản | Xác nhận thay đổi đúng, không vỡ layout. |
| 8–10 phút | Tóm tắt file đã đổi; commit nếu repository/đề bài yêu cầu | Nêu rủi ro và cách hoàn tác. |

Chưa có bằng chứng sinh viên đã thực hiện một thay đổi tại chỗ; đây là phần cần luyện, không phải năng lực có thể suy ra từ code có sẵn.

## 6. Điểm cộng và quy tắc trừ

### Điểm cộng tối đa +1

- **AI chatbot:** mã có lớp Chatbot/MCP và endpoint được khai báo; có cơ sở để trình diễn nếu plugin được kích hoạt, cấu hình backend và website chạy đúng. Cần live demo một câu hỏi về gói/coupon, chứng minh dữ liệu được tra từ nguồn thật và chatbot không tự bịa khi thiếu dữ liệu.
- **Pull Request OSS:** chưa có `.git`/GitHub URL hoặc PR link trong workspace; hiện chưa đủ bằng chứng cho phần này. Một PR được gửi phải có repository, thay đổi có ý nghĩa, mô tả và lịch sử trạng thái review.
- Rubric không nêu tỷ trọng riêng cho hai hoạt động trong +1. Cần hỏi cách cộng và điều kiện chấp nhận; không mặc định mỗi hoạt động được 0,5.

### Trừ 1 điểm / mất điểm phần không giải thích được

Rubric nêu lộ mật khẩu/API key/`wp-config.php` hoặc dùng bản nulled sẽ bị trừ 1 điểm; phần sinh viên không giải thích được thì không tính điểm phần đó. Trong workspace, `wp-config.php` đang tồn tại cục bộ và được `.gitignore` loại trừ. Vì chưa có Git history/remote, không thể kết luận file chưa từng được đẩy lên nơi khác. Cần kiểm tra repo khi có URL; không đưa giá trị secret vào slide, log, báo cáo hay ảnh chụp.

## 7. Ưu tiên hoàn thiện trước buổi chấm

1. **Chốt phạm vi chấm:** cung cấp URL ESG Community đang deploy, tài khoản demo phù hợp và GitHub URL; phân vai từng sinh viên đúng với PowerPoint.
2. **Xử lý khoảng trống triển khai:** domain/HTTPS, chuyển local URL, loại debug file, cấu hình GSC/GA4 và xác nhận không lộ credential.
3. **Tạo evidence pack:** luồng mua thử + coupon + hai payment sandbox; form và kênh; 20 URL bài; báo cáo Indexed; robots/sitemap; PageSpeed Mobile; backup và biên bản restore; ảnh responsive.
4. **Rà soát pháp lý/nội dung:** hoàn tất nguồn ảnh/logo/font; loại asset không có quyền; kiểm tra mọi bài, alt, số liệu và tên thương hiệu; không gắn nhận diện/đối tác DOC như của ESG Community.
5. **Chốt điểm:** hỏi giảng viên về chênh lệch 0,5 điểm nhóm B và cách tính bonus/trừ điểm; lưu câu trả lời để cả nhóm dùng cùng một cách hiểu.
6. **Luyện năng lực cá nhân:** mỗi thành viên chuẩn bị một mô-đun mình thật sự hiểu, một câu lý thuyết và ít nhất hai thao tác nhỏ có thể thực hiện trong 10 phút.

## 8. Nguồn đối chiếu

### Website DOC

- [Trang chủ](https://www.dearourcommunity.com/vi)
- [Chúng tôi cung cấp](https://www.dearourcommunity.com/vi/what-we-offer)
- [Chính sách giá](https://www.dearourcommunity.com/vi/policies/chinh-sach-gia)
- [Cộng đồng thực hành ESG](https://www.dearourcommunity.com/vi/cop)
- [Knowledge Hub](https://www.dearourcommunity.com/vi/knowledge-hub)
- [Blog](https://www.dearourcommunity.com/vi/blog)
- [Mentoring Hub](https://www.dearourcommunity.com/vi/mentoring-hub)
- [Media](https://www.dearourcommunity.com/vi/media)
- [User Guide](https://www.dearourcommunity.com/vi/document)
- [Chính sách cung cấp dịch vụ](https://www.dearourcommunity.com/vi/policies/chinh-sach-phuong-thuc-cung-cap-dich-vu)
- [Chính sách thanh toán](https://www.dearourcommunity.com/vi/policies/chinh-sach-thanh-toan)

### Workspace dự án

- `README.md`, `CREDITS.md`, `LICENSE`
- `docs/BA_WEBSITE_BLUEPRINT.md`, `docs/AI_LOG.md`
- `app/public/wp-content/themes/blocksy-child/`
- `app/public/wp-content/plugins/esg-rubric-suite/`
- `app/public/wp-content/mu-plugins/`
- `backups/esg-db/esg-db-20261208-034125-verified-clean.meta.json`
- `conf/nginx/` và `conf/php/`

