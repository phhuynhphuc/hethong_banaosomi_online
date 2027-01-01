# Đề tài 04 — Xây dựng hệ thống bán áo sơ mi online

Website thương mại điện tử minh họa bằng PHP 8+, MySQL/MariaDB, PDO, HTML/CSS/JavaScript; giao diện và hướng dẫn bằng tiếng Việt, dùng được với XAMPP.

## Chức năng chính

- Tìm theo tên, thương hiệu hoặc SKU, lọc theo danh mục, chất liệu và giá thấp nhất của từng mẫu. Mỗi trang bộ sưu tập có tối đa 12 sản phẩm. Tổng tồn kho gồm tất cả kích cỡ.
- Gợi ý size theo chiều cao và cân nặng. Khách có đơn hoàn thành được chấm 1–5 sao và nhận xét một lần cho mỗi mẫu áo.
- Đăng ký, đăng nhập, hồ sơ thành viên, mật khẩu băm, phân quyền khách hàng/quản trị viên.
- Thêm và sửa danh mục, sản phẩm, ảnh và giá từng size S/M/L/XL/XXL/3XL/4XL/5XL/6XL. Có thể ngừng hoặc mở bán lại.
- Khi đặt hàng, khách xác nhận người nhận, số điện thoại, địa chỉ và ghi chú. Mỗi đơn lưu riêng các thông tin này, tên áo, SKU, size, đơn giá, phí giao hàng và phương thức thanh toán.
- Khách tự hủy được đơn chờ duyệt trừ VietQR. Với VietQR, khách liên hệ cửa hàng để kiểm tra tiền trước khi hủy. Quản trị viên duyệt hoặc từ chối từng đơn hay nhiều đơn cùng lúc. Từ chối phải có lý do.
- Đơn VietQR giữ áo đến khi duyệt hoặc từ chối, kể cả sau khi mã hết hạn. Kiểm tra tiền về và xử lý từng đơn để tránh giữ kho lâu. Với MariaDB đã cài, chạy database/upgrade-qr.sql trước khi cập nhật. Cửa hàng cần đối chiếu tiền kịp thời vì mã đã lưu vẫn có thể chuyển tiền sau hạn.
- Khi duyệt, hệ thống kiểm tra và trừ kho trong giao dịch. Sau đó quản trị viên lần lượt chọn **Bắt đầu giao hàng** và **Hoàn thành**. Với COD, xác nhận hoàn thành đồng thời xác nhận đã thu tiền.
- Với đơn **Đang giao**, chỉ hoàn kho khi đã nhận lại áo và kiểm tra còn bán được. Với đơn **Đã duyệt** hoặc **Đang giao** chưa thanh toán, quản trị viên nhập lý do rồi chọn **Hủy đơn và hoàn kho**. Khách xem lý do trong **Đơn hàng**. Hệ thống hoàn từng size đã xuất, ghi lịch sử `return` và đổi trạng thái trong một giao dịch. Đơn đã thanh toán cần quy trình hoàn tiền riêng.
- Nhập kho theo mã phiếu duy nhất, giảm kho theo size khi hàng hỏng hoặc nhập nhầm. Lịch sử hiển thị 30 biến động mới nhất kèm người thao tác, số lượng và lý do.
- Chat thành viên với quản trị viên bằng cập nhật định kỳ AJAX.
- Báo cáo doanh thu, số đơn, số sản phẩm, giờ bán nhiều sản phẩm nhất và top 5 sản phẩm bán chạy trong tuần.

## Cấu trúc mã nguồn

- `index.php`: điểm vào và chuyển hướng yêu cầu.
- `config.php`, `app/bootstrap.php`: cấu hình, phiên làm việc và nạp hàm dùng chung.
- `app/functions.php`: kết nối dữ liệu, xác thực, CSRF, URL và giao diện chung.
- `app/controllers/ActionController.php`, `app/actions.php`: điều phối request POST.
- `app/actions/`: nhận input/response theo nhóm thao tác; nghiệp vụ nằm trong `app/services/actions.php`, truy vấn và ghi dữ liệu trong `app/models/actions.php`.
- `app/services/orders.php` xử lý đặt hàng và trạng thái đơn. `app/services/vnpay.php` xử lý thanh toán thử nghiệm.
- `app/pages.php`, `app/admin-pages.php`: front controller định tuyến request.
- `app/controllers/`: điều phối request, kiểm tra quyền và nạp dữ liệu cho view.
- `app/models/`: truy vấn dữ liệu sản phẩm, đơn hàng, chat, báo cáo và quản trị.
- `app/pages/`, `app/admin/`: view giao diện khách hàng và quản trị.
- `database/schema.sql`: cấu trúc cơ sở dữ liệu và dữ liệu minh họa.
- `assets/`, `storage/`: giao diện tĩnh, ảnh tải lên và nhật ký ứng dụng.

## Cài đặt trên XAMPP

Yêu cầu PHP 8+ với các phần mở rộng `pdo_mysql`, `mbstring`, `fileinfo`, MySQL 8 hoặc MariaDB 10.4+. Bật `mod_rewrite` và cho phép `.htaccess` trong thư mục dự án. Quy trình dưới đây dùng cho lần cài mới. Nếu đã có dữ liệu, làm theo mục nâng cấp.

1. Đặt dự án dưới thư mục `htdocs` mà Apache của XAMPP đang phục vụ. Có thể giữ tên kho `hethong_banaosomi_online` hoặc đổi tên thư mục, ví dụ `somiviet`. Ứng dụng tự xác định đường dẫn từ thư mục đang chạy. Nếu cài nhiều bản XAMPP, hãy kiểm tra `DocumentRoot` trong `apache/conf/httpd.conf` của bản đang chạy.
2. Mở XAMPP Control Panel và khởi động **Apache** cùng **MySQL**.
3. Trong phpMyAdmin, nhập `database/schema.sql`. Tệp tạo cơ sở dữ liệu `somiviet`, bao gồm 24 mẫu áo, 216 biến thể và các bảng cho đơn hàng, đánh giá, thanh toán và giới hạn đăng nhập.
4. Mặc định ứng dụng dùng MySQL `127.0.0.1:3306`, cơ sở dữ liệu `somiviet`, người dùng `root`, mật khẩu rỗng. Có thể đặt biến môi trường `SOMIVIET_DB_HOST`, `SOMIVIET_DB_PORT`, `SOMIVIET_DB_NAME`, `SOMIVIET_DB_USER`, `SOMIVIET_DB_PASS`. Nếu đổi tên CSDL, sửa cả lệnh `CREATE DATABASE` và `USE` trong SQL.
5. Với cổng mặc định 80 của XAMPP, mở `http://localhost/somiviet/` hoặc `http://localhost/hethong_banaosomi_online/` theo tên thư mục. Nếu đã đổi cổng Apache, thêm cổng đó sau `localhost`.
6. Đăng nhập thử:
   - Quản trị: `admin` / `Admin@12345`
   - Khách hàng: `khachhang` / `Khach@12345`
7. Đăng nhập bằng từng tài khoản mẫu và đổi mật khẩu tại mục **Hồ sơ thành viên**; mật khẩu tối thiểu 8 ký tự. Không dùng tài khoản mẫu trên website công khai.

## Nâng cấp từ bản cũ

1. Sao lưu cơ sở dữ liệu và thư mục `storage/uploads/products`. Tạm dừng ghi đơn trong lúc nâng cấp.
2. Nhập `database/upgrade-store.sql` vào CSDL hiện có. Lệnh này mở rộng bảng `orders`, tạo bảng đánh giá, giới hạn đăng nhập và giao dịch VNPay. Giữ nguyên số tiền đơn cũ, mặc định phí bằng 0 và phương thức COD. Nếu còn đơn chờ duyệt hoặc đã duyệt thiếu địa chỉ, khách bổ sung một lần trong **Đơn hàng**.
3. Khi nâng cấp lần đầu, hai bản sao mẫu AS013 và AS015 được chuyển sang ngừng bán nếu tên và ảnh khớp với AS006 và AS003 tương ứng. Mã sản phẩm, kho và lịch sử được giữ lại. Có thể mở bán lại trong **Quản trị → Sản phẩm**.
4. `database/catalog-expansion.sql` chỉ cần cho bản cài cũ có 6 mẫu muốn bổ sung bộ sưu tập. Tệp thêm 10 mẫu, bỏ qua hai mã trùng và giữ nguyên giá, tồn kho đã có. Bản cài mới đã có bộ sưu tập trong `schema.sql`.
5. Với bản rất cũ, kiểm tra chỉ mục duy nhất của `inventory_receipts.reference_code`. Chỉ chạy `database/unique-receipt.sql` nếu còn thiếu chỉ mục này và đã xử lý mã phiếu trùng.
6. Nhập `database/upgrade-order-returns.sql` để bổ sung loại biến động `return` và đặt thương hiệu mặc định là **SƠ MI VIỆT**. Nếu đã nâng cấp bằng `upgrade-store.sql` trước đây, chỉ cần chạy tệp mới này. Nếu dùng tên CSDL khác, sửa dòng `USE somiviet` trước khi nhập. Bản cài mới từ `schema.sql` đã có các thay đổi này.

## Giao hàng và thanh toán

- Phí mặc định là **30.000 ₫ mỗi đơn**. Có thể đổi `SHIPPING_FEE` trong `config.php`. Hệ thống lưu `total_amount` gồm cả phí và lưu riêng `shipping_fee`. Khi giỏ hàng hoặc giá thay đổi trong lúc điền địa chỉ, khách phải kiểm tra lại trước khi gửi.
- COD dùng được ngay. Khách có thể sửa địa chỉ gợi ý từ lần đặt trước. Ghi chú chỉ áp dụng cho đơn đang tạo.
- Báo cáo dùng ngày duyệt `reviewed_at` theo giờ Việt Nam. Cả **Đã duyệt**, **Đang giao** và **Hoàn thành** đều được tính một lần. Doanh thu tiền áo bằng tổng đơn trừ phí giao hàng. Đây là giá trị đơn được duyệt, gồm cả khoản chờ thu. Phí giao hàng hiển thị riêng.
- Sau 5 lần đăng nhập sai trong 15 phút cho cùng tên đăng nhập và IP, cần chờ hết khoảng 15 phút tính từ lần sai đầu tiên. Đăng nhập thành công sẽ xóa bộ đếm của cặp đó.

### Bộ ảnh và bảng size

Với bản cũ đã có danh mục mẫu, nhập `database/upgrade-gallery.sql` trước khi dùng mã mới. Bản cài mới chỉ cần `schema.sql`. Mỗi mẫu có ba ảnh minh họa do AI tạo, lưu cục bộ trong `storage/uploads/products`, đuôi 00 (trước), 01 (sau), 02 (cổ). Thay ảnh chính bằng ảnh tải riêng sẽ ẩn bộ ảnh mẫu. Giá và tồn của tám mẫu mới là dữ liệu demo. Các mẫu cũ có thêm 3XL đến 6XL với tồn ban đầu bằng 0.

Mặc định chọn M nếu còn hàng. Mỗi cặp chiều cao và cân nặng chỉ gợi ý một size, ưu tiên cỡ nhỏ ở ô có hai lựa chọn. 2XL lưu dưới tên XXL để giữ liên kết với đơn cũ.

### Email đơn hàng và thời hạn thanh toán

Với cơ sở dữ liệu đã có VietQR, nhập `database/upgrade-customer.sql` một lần. Cài mới dùng `database/schema.sql`. Ngày sinh cũ được giữ lại. Khách có thể để trống email hoặc cập nhật trong **Hồ sơ** trước khi đặt hàng.

Chỉ gửi thư khi đặt hàng thành công và khi ghi nhận thanh toán lần đầu. Chuyển khoản MB cần cửa hàng xác nhận tiền về. Với COD, cửa hàng xác nhận đã thu tiền lúc hoàn thành đơn. VNPay chỉ gửi khi nhận xác nhận hợp lệ từ cổng thanh toán và ghi rõ giao dịch thử nghiệm. Không gửi thư riêng khi duyệt, giao, từ chối, hủy hoặc hoàn thành đơn đã trả tiền.

Để bật Gmail, tạo tệp `somiviet-mail.ini` cạnh thư mục `htdocs` của XAMPP hoặc đặt biến môi trường `SOMIVIET_MAIL_CONFIG` trỏ đến một tệp ngoài thư mục web. Chỉ cho tài khoản chạy PHP và người quản lý máy quyền đọc tệp. Bật xác minh hai bước và tạo [mật khẩu ứng dụng Google](https://myaccount.google.com/apppasswords). Điền vào hai dòng dưới đây, không dùng mật khẩu đăng nhập Gmail và không đưa tệp lên Git.

```ini
from="shop@example.com"
app_password=""
```

Cần PHP có OpenSSL và kết nối đến smtp.gmail.com cổng 465. Dự án kèm [PHPMailer 7.5.3](https://github.com/PHPMailer/PHPMailer/tree/8329e383f55ed60ac0b877fcc8d319ac0c7ceb44) trong `app/vendor/phpmailer` cùng giấy phép LGPL. Bỏ trống mật khẩu để tắt gửi thư. Nếu khách chưa nhập email thì bỏ qua. Lỗi kết nối tạm thời được thử lại một lần trước khi gửi nội dung. Lỗi gửi thư không ảnh hưởng đến đơn đã lưu. Các bài kiểm thử dòng lệnh không gửi ra ngoài.

### Chuyển khoản MB qua VietQR

Với cơ sở dữ liệu đã có COD và VNPay, chạy `database/upgrade-vietqr.sql` một lần. Cài mới dùng `database/schema.sql`. Tạo tệp `somiviet-mb.ini` cạnh thư mục `htdocs` của XAMPP, hoặc đặt biến môi trường `SOMIVIET_MB_CONFIG` trỏ tới tệp ngoài thư mục web. Điền số tài khoản MB vào `account` và tên người nhận vào `name`. Đặt giá trị trong dấu nháy kép. Không lưu tệp này trong Git.

Khi khách chọn chuyển khoản và đặt hàng, trang **Đơn hàng** hiển thị mã QR ngay trong 10 phút. Tải lại trang không gia hạn. Khách chưa chuyển tiền có thể lấy lại mã một lần cho mỗi đơn chưa thanh toán, chưa hủy hoặc từ chối. Thời hạn chỉ áp dụng trên website. Mã lưu bên ngoài vẫn có thể quét được. Cửa hàng cần kiểm tra tiền đến trước khi từ chối hoặc hủy đơn. Trình duyệt dùng [qrcode-generator 2.0.4](https://github.com/kazuhikoarase/qrcode-generator) (MIT) lưu cục bộ để hiện mã chứa tài khoản MB, tổng tiền gồm phí và mã đơn. Đối chiếu tên người nhận trên ứng dụng ngân hàng trước khi chuyển. Quản trị viên kiểm tra tài khoản đã nhận đúng số tiền và nội dung rồi bấm **Xác nhận đã nhận tiền** trước khi giao. Không có đồng bộ ngân hàng tự động. Kiểm tra giao dịch trước khi hủy, xử lý riêng khoản chuyển muộn hoặc trùng.

### VNPay Sandbox tùy chọn

Đăng ký thông tin thử nghiệm theo [tài liệu VNPay](https://sandbox.vnpayment.vn/apis/docs/thanh-toan-pay/pay.html). Đặt ba biến môi trường cho tiến trình PHP rồi khởi động lại máy chủ web.

| Biến | Giá trị |
| --- | --- |
| `SOMIVIET_VNP_TMN_CODE` | Mã website Sandbox của cửa hàng |
| `SOMIVIET_VNP_HASH_SECRET` | Khóa bí mật Sandbox do VNPay cấp, chỉ lưu trên máy chủ |
| `SOMIVIET_VNP_BASE_URL` | URL HTTPS công khai đến thư mục ứng dụng, ví dụ `https://shop.example/somiviet` |

Đăng ký URL IPN là `https://shop.example/somiviet/vnpay-ipn.php` trên VNPay và thay tên miền mẫu bằng địa chỉ thật. Máy chủ VNPay cần truy cập được URL này. Nếu chưa cấu hình VNPay, giỏ hàng sẽ ẩn tùy chọn này.

Khách chọn VNPay khi đặt, sau đó mở **Đơn hàng** và thanh toán khi cửa hàng đã duyệt kho. Liên kết chờ thanh toán có thời hạn 15 phút. Khách có thể thử lại khi giao dịch thất bại hoặc hết hạn. Trang trình duyệt quay về chỉ hiện thông báo. IPN xác minh chữ ký HMAC-SHA512, mã cửa hàng, mã giao dịch và số tiền trước khi cập nhật `paid_at`. Quản trị viên chỉ giao đơn VNPay khi đã có xác nhận.

## Kiểm thử tự động

Chạy tại thư mục dự án với bản PHP CLI có cùng phần mở rộng với website. Nếu lệnh `php` trên máy trỏ tới bản khác, thay bằng đường dẫn PHP trong XAMPP, ví dụ `D:/xampp/php84/php.exe`.

```powershell
php tests/kiem-tra-url.php
php tests/kiem-tra-ky-thuat.php
php tests/kiem-tra-rang-buoc.php
php tests/kiem-tra-ban-hang.php
```

Hai bài kiểm tra cuối dùng bảng tạm và cần quyền tạo bảng tạm. Bài kiểm tra bán hàng mô phỏng IPN bằng dữ liệu thử cục bộ. Kiểm thử giao dịch qua cổng VNPay cần merchant Sandbox đã cấu hình.

## Kiểm thử thủ công

- Mở trang chủ và danh sách sản phẩm khi chưa đăng nhập; tìm kiếm/lọc theo danh mục, chất liệu và giá.
- Mở sản phẩm, chọn từng size; size hết hàng không thể chọn.
- Thử mua khi chưa đăng nhập; đăng nhập hoặc tạo thành viên rồi thêm sản phẩm vào giỏ.
- Thêm áo cùng size để cộng dồn, kiểm tra số đỏ trên Giỏ hàng, xóa dòng hàng và gửi đơn, xác nhận đơn xuất hiện với trạng thái **Chờ duyệt**.
- Thử cho khách hủy đơn chờ duyệt. Sau khi duyệt, khách không thể tự hủy.
- Dùng tài khoản quản trị hủy một đơn COD đã duyệt và một đơn đang giao. Kiểm tra lý do trên tài khoản khách, đối chiếu từng size ở **Kho hàng** và thử gửi lại để kiểm tra không hoàn kho hai lần. Thử hủy đơn VNPay đã thanh toán và xác nhận hệ thống chặn thao tác.
- Đăng nhập quản trị, thêm loại áo với mã 5 ký tự; thử mã ngắn/trùng.
- Tạo sản phẩm và tồn kho cho từng size; thử tải ảnh JPG/PNG/WebP (≤3 MB) và thử file không phải ảnh.
- Duyệt đơn; xác nhận số kho size tương ứng giảm đúng số lượng. Thử duyệt đơn khác khi thiếu kho: đơn không được duyệt và kho không giảm một phần.
- Từ chối đơn và xác nhận bắt buộc lý do; thử duyệt nhiều đơn và xem kết quả từng đơn.
- Nhập kho, kiểm tra tồn kho thay đổi và lịch sử nhập.
- Chat từ tài khoản khách với quản trị; gửi tin ở hai phiên trình duyệt. Thử mở cuộc hội thoại bằng tài khoản không tham gia.
- Kiểm tra cùng một đơn ở ba trạng thái đã duyệt, đang giao, hoàn thành. Đối chiếu tiền áo, phí giao và tồn kho tại từng bước.

## Lưu ý bảo mật và trạng thái

- Trước khi triển khai công khai, bật HTTPS, tạo người dùng CSDL riêng, đổi mật khẩu hoặc khóa toàn bộ tài khoản mẫu, kiểm tra quyền truy cập tệp và sao lưu định kỳ.
- Ảnh tải lên lưu trong `storage/` và Apache được yêu cầu chặn truy cập trực tiếp; ứng dụng hỗ trợ ảnh mẫu dạng URL HTTPS.
- Tuần bắt đầu từ thứ Hai, kết thúc Chủ nhật. Giờ cao điểm tính số áo theo giờ khách đặt `created_at` của những đơn được duyệt trong kỳ. Biểu đồ hiện 0 ₫ cho ngày chưa có doanh thu đến hết hôm nay và bỏ qua các ngày tương lai. Đơn đã hủy được loại khỏi báo cáo. Top 5 luôn tính trong tuần hiện tại.
