# Danh sách kiểm thử thủ công — AOSOMI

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
- [ ] Thêm, sửa số lượng, xóa sản phẩm trong giỏ.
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
