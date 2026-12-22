# Đề tài 04 — Xây dựng hệ thống bán áo sơ mi online

Website thương mại điện tử minh họa bằng PHP 8+, MySQL/MariaDB, PDO, HTML/CSS/JavaScript; giao diện và hướng dẫn bằng tiếng Việt, dùng được với XAMPP.

## Chức năng chính

- Khách vãng lai xem, tìm kiếm và lọc sản phẩm; cần đăng nhập mới được mua.
- Đăng ký, đăng nhập, hồ sơ thành viên, mật khẩu băm, phân quyền khách hàng/quản trị viên.
- Danh mục mã 5 ký tự, sản phẩm, chất liệu, giá theo mẫu áo, tồn kho theo size S/M/L/XL/XXL.
- Giỏ hàng và đơn chờ duyệt: khách có thể hủy trước khi được xử lý; sau khi duyệt không thể hủy/đổi trả.
- Quản trị viên duyệt từng đơn hoặc nhiều đơn, từ chối bắt buộc có lý do. Khi duyệt hệ thống kiểm tra và trừ kho trong giao dịch cơ sở dữ liệu.
- Nhập kho có lịch sử biến động.
- Chat thành viên với quản trị viên bằng cập nhật định kỳ AJAX.
- Báo cáo doanh thu, số đơn, số sản phẩm, giờ bán nhiều sản phẩm nhất và top 5 sản phẩm bán chạy trong tuần.

## Cấu trúc mã nguồn

- `index.php`: điểm vào và chuyển hướng yêu cầu.
- `config.php`, `app/bootstrap.php`: cấu hình, phiên làm việc và nạp hàm dùng chung.
- `app/functions.php`: kết nối dữ liệu, xác thực, CSRF, URL và giao diện chung.
- `app/controllers/ActionController.php`, `app/actions.php`: điều phối request POST.
- `app/actions/`: nhận input/response theo nhóm thao tác; nghiệp vụ nằm trong `app/services/actions.php`, truy vấn và ghi dữ liệu trong `app/models/actions.php`.
- `app/services/orders.php`: nghiệp vụ tạo và duyệt đơn có giao dịch tồn kho.
- `app/pages.php`, `app/admin-pages.php`: front controller định tuyến request.
- `app/controllers/`: điều phối request, kiểm tra quyền và nạp dữ liệu cho view.
- `app/models/`: truy vấn dữ liệu sản phẩm, đơn hàng, chat, báo cáo và quản trị.
- `app/pages/`, `app/admin/`: view giao diện khách hàng và quản trị.
- `database/schema.sql`: cấu trúc cơ sở dữ liệu và dữ liệu minh họa.
- `assets/`, `storage/`: giao diện tĩnh, ảnh tải lên và nhật ký ứng dụng.

## Cài đặt trên XAMPP

1. Đặt thư mục `somiviet` dưới thư mục `htdocs` mà Apache của XAMPP đang phục vụ. Nếu cài nhiều bản XAMPP, hãy kiểm tra `DocumentRoot` trong `apache/conf/httpd.conf` của bản đang chạy.
2. Mở XAMPP Control Panel và khởi động **Apache** cùng **MySQL**.
3. Vào `http://localhost:8080/phpmyadmin/`, chọn **Import**, tải `database/schema.sql`, rồi bấm **Import**. Tệp SQL dùng `CREATE TABLE IF NOT EXISTS` và dữ liệu mẫu có thể chạy lại; không xóa bảng hiện có.
4. Mặc định XAMPP dùng MySQL `127.0.0.1`, cơ sở dữ liệu `somiviet`, người dùng `root`, mật khẩu rỗng. Nếu cài đặt của bạn khác, đặt biến môi trường `SOMIVIET_DB_HOST`, `SOMIVIET_DB_NAME`, `SOMIVIET_DB_USER`, `SOMIVIET_DB_PASS` hoặc điều chỉnh giá trị mặc định trong `config.php`. Không dùng cấu hình root/mật khẩu rỗng trên máy chủ Internet.
5. Mở `http://localhost:8080/somiviet/`.
6. Đăng nhập thử:
   - Quản trị: `admin` / `Admin@12345`
   - Khách hàng: `khachhang` / `Khach@12345`
7. Đăng nhập bằng từng tài khoản mẫu và đổi mật khẩu tại mục **Hồ sơ thành viên**; mật khẩu tối thiểu 8 ký tự. Không dùng tài khoản mẫu trên website công khai.

## Kiểm thử thủ công

- Mở trang chủ và danh sách sản phẩm khi chưa đăng nhập; tìm kiếm/lọc theo danh mục, chất liệu và giá.
- Mở sản phẩm, chọn từng size; size hết hàng không thể chọn.
- Thử mua khi chưa đăng nhập; đăng nhập hoặc tạo thành viên rồi thêm sản phẩm vào giỏ.
- Đổi số lượng, xóa dòng hàng, gửi đơn; xác nhận đơn xuất hiện với trạng thái **Chờ duyệt**.
- Hủy đơn khi chờ duyệt; thử lại trên đơn đã duyệt và xác nhận thao tác bị từ chối.
- Đăng nhập quản trị, thêm loại áo với mã 5 ký tự; thử mã ngắn/trùng.
- Tạo sản phẩm và tồn kho cho từng size; thử tải ảnh JPG/PNG/WebP (≤3 MB) và thử file không phải ảnh.
- Duyệt đơn; xác nhận số kho size tương ứng giảm đúng số lượng. Thử duyệt đơn khác khi thiếu kho: đơn không được duyệt và kho không giảm một phần.
- Từ chối đơn và xác nhận bắt buộc lý do; thử duyệt nhiều đơn và xem kết quả từng đơn.
- Nhập kho, kiểm tra tồn kho thay đổi và lịch sử nhập.
- Chat từ tài khoản khách với quản trị; gửi tin ở hai phiên trình duyệt. Thử mở cuộc hội thoại bằng tài khoản không tham gia.
- Xem báo cáo tuần/tháng/quý; dữ liệu chỉ tính đơn đã duyệt.

## Lưu ý bảo mật và trạng thái

- Đây là bản chạy thử tại XAMPP, chưa nên đưa thẳng ra Internet. Cần HTTPS, mật khẩu database riêng, đổi thông tin demo, sao lưu định kỳ, giới hạn đăng nhập/chat, quy trình đổi mật khẩu và rà soát bảo mật.
- Ảnh tải lên lưu trong `storage/` và Apache được yêu cầu chặn truy cập trực tiếp; ứng dụng hỗ trợ ảnh mẫu dạng URL HTTPS.
- Báo cáo tính doanh thu trên đơn được duyệt, thời gian máy chủ `Asia/Ho_Chi_Minh`; tuần từ thứ Hai đến Chủ nhật. Giờ cao điểm được xác định theo tổng số sản phẩm bán ra trong từng giờ.
- Email, cổng thanh toán, phí vận chuyển, gửi thông báo, đổi trả và theo dõi giao hàng chưa được tích hợp.
