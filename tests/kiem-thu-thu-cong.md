# Danh sách kiểm thử thủ công — SƠ MI VIỆT

## Cài đặt
- [ ] Nhập `database/schema.sql` qua phpMyAdmin.
- [ ] Mở trang chủ, kiểm tra tiếng Việt và ảnh minh họa.
- [ ] Đăng nhập được bằng hai tài khoản thử trong README.

## Thành viên và phân quyền
- [ ] Đăng ký thành viên; tên đăng nhập trùng được báo lỗi dễ hiểu.
- [ ] Mật khẩu lưu trong cơ sở dữ liệu ở dạng băm, không phải văn bản rõ.
- [ ] Tài khoản khách không mở được trang quản trị bằng cách nhập địa chỉ trực tiếp.
- [ ] Khách chưa đăng nhập không thêm giỏ hoặc đặt hàng.
- [ ] Gửi biểu mẫu thiếu mã CSRF bị từ chối.

## Sản phẩm, giỏ hàng và đơn hàng
- [ ] Tìm kiếm và lọc theo danh mục, chất liệu, khoảng giá.
- [ ] Không chọn được size hết hàng; giá và tổng tiền tính phía máy chủ.
- [ ] Trên Apache XAMPP, thêm áo và kiểm tra yêu cầu POST tới /somiviet/index.php trả về 200. Kiểm tra vẫn ở trang sản phẩm và số đỏ tăng đúng tổng số áo. Mở giỏ, kiểm tra số lượng chỉ đọc rồi xóa sản phẩm.
- [ ] Gửi đơn lưu tên, mã, size, giá và số lượng; chưa trừ kho ở bước này.
- [ ] Khách chỉ xem được đơn của mình; đơn đang chờ duyệt có thể hủy.
- [ ] Đơn đã duyệt hoặc từ chối không thể sửa hay hủy.

## Quản trị và kho hàng
- [ ] Tạo danh mục với mã đúng 5 ký tự; thử mã ngắn và mã trùng.
- [ ] Tạo sản phẩm, tồn kho riêng từng size; thử mã sản phẩm trùng và giá không hợp lệ.
- [ ] Duyệt đơn làm giảm đúng tồn kho size và ghi lịch sử biến động.
- [ ] Đơn thiếu hàng không được duyệt, không trừ kho một phần.
- [ ] Không thể từ chối đơn nếu chưa ghi lý do; khách xem được lý do.
- [ ] Duyệt nhiều đơn cùng lúc và kiểm tra kết quả riêng từng đơn.
- [ ] Nhập kho làm tăng đúng size và ghi phiếu nhập.
- [ ] Ảnh sai định dạng, giả loại tệp hoặc lớn hơn 3 MB bị từ chối.

## Chat và báo cáo
- [ ] Khách trò chuyện với quản trị viên; tin mới xuất hiện qua cập nhật định kỳ.
- [ ] Người không tham gia không thể đọc hoặc gửi tin trong cuộc hội thoại.
- [ ] Tin nhắn chứa HTML/JavaScript chỉ hiển thị dạng chữ, không được thực thi.
- [ ] Báo cáo tuần/tháng/quý không tính đơn hủy, từ chối hoặc chờ duyệt.
- [ ] Giờ cao điểm tính theo số sản phẩm trong các đơn được duyệt từng giờ; top 5 tính theo lượng bán trong tuần.
- [ ] Đối chiếu biểu đồ và bảng; kiểm tra trường hợp chưa có dữ liệu.

## Nghiệm thu giao hàng và bán hàng

- [ ] Đăng ký và đổi mật khẩu 8 ký tự. Thử 7 ký tự và 5 lần đăng nhập sai. Kiểm tra trang đăng nhập đã ẩn thông tin mẫu.
- [ ] Lọc từ 520.000 ₫ không thấy AS001. Lọc đến 500.000 ₫ vẫn tính tồn XXL. Chuyển trang giữ bộ lọc.
- [ ] Chọn 170 cm, 65 kg rồi tăng chiều cao lên 175 cm, kiểm tra size gợi ý đổi từ M sang L.
- [ ] Đặt 2 chiếc AS001 size S bằng COD. Kiểm tra 998.000 ₫ tiền hàng, 30.000 ₫ phí và 1.028.000 ₫ tổng đơn.
- [ ] Đổi địa chỉ khi đặt đơn thứ hai. Xem lại thông tin ở cả màn hình khách và quản trị. Giữ nguyên địa chỉ, giá và tên trên đơn đầu khi sửa sản phẩm.
- [ ] Sửa tên, mã, danh mục, ảnh tải lên và giá XXL. Kiểm tra giá size khác và tồn từng size. Thử mã sản phẩm, mã và tên danh mục trùng.
- [ ] Giảm kho khi hàng hỏng. Thử số âm, vượt tồn, thiếu lý do và gửi lại cùng phiếu. Đối chiếu lịch sử với kho.
- [ ] Duyệt, giao và hoàn thành. Kiểm tra kho chỉ giảm một lần, doanh thu, số lượng, biểu đồ, giờ cao điểm và top 5 giữ nguyên. Xác nhận thu COD.
- [ ] Chỉ chủ đơn hoàn thành được đánh giá một lần mỗi sản phẩm, kể cả mua nhiều size. Kiểm tra HTML trong nhận xét và ghi chú được hiển thị dưới dạng chữ.
- [ ] Với merchant Sandbox, đặt đơn VNPay, duyệt và thanh toán. Kiểm tra thông báo trình duyệt, IPN, mua lại sau giao dịch thất bại và trạng thái thanh toán trước khi giao.
