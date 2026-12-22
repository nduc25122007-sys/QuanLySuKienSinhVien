CAMPUSCONNECT - QUẢN LÝ SỰ KIỆN VÀ CÂU LẠC BỘ SINH VIÊN

1. Cách chạy bằng XAMPP
- Giải nén thư mục QuanLySuKienSinhVien vào C:\xampp\htdocs\
- Mở XAMPP Control Panel, bật Apache.
- Mở trình duyệt và truy cập: http://localhost/QuanLySuKienSinhVien/
- Tài khoản quản trị mẫu:
  Email: admin@gmail.com
  Mật khẩu: admin123

2. Các chức năng
- Đăng nhập và đăng ký tài khoản sinh viên.
- Xem danh sách sự kiện.
- Quản trị viên thêm, sửa, xóa sự kiện.
- Sinh viên đăng ký và hủy đăng ký sự kiện.
- Quản trị viên xem danh sách đăng ký và cập nhật điểm danh.

3. Dữ liệu
Dữ liệu demo được lưu trong các tệp JSON tại thư mục data.
Đây là phiên bản bài tập cơ bản, phù hợp chạy thử trên localhost.
Khi triển khai thực tế cần bổ sung CSRF protection, phân quyền chi tiết,
kiểm tra thời hạn đăng ký và chuyển sang cơ sở dữ liệu MySQL.

4. Vai trò
- Khách: xem và lọc sự kiện (không cần đăng nhập).
- Thành viên: đăng ký, hủy đăng ký trước hạn.
- Ban tổ chức (btc@gmail.com / btc123): quản lý sự kiện, người tham gia, điểm danh của CLB mình.
- Admin (admin@gmail.com / admin123): quản lý CLB, tài khoản và toàn bộ sự kiện.
