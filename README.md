# QuanLySuKienSinhVien – Hệ thống Quản lý Sự kiện & Câu lạc bộ Sinh viên

## 1. Thành viên nhóm
- **[Nguyễn Đình Đức]** – `[225001984]` 
- **[Nguyễn Nam Phong]** – `[225002023]` 
- **[Nguyễn Hoàng Châu Anh]** – `[225001970]`
- **[Lê Thị Thanh Huyền]** – `[225002000]` 
- **[Nguyễn Phương Mai]** – `[225002012]` 

## 2. Mô tả bài toán (Chủ đề 6)
- **Mục tiêu:** Xây dựng cổng thông tin cho câu lạc bộ hoặc khoa để công bố sự kiện, nhận đăng ký trực tuyến, điểm danh và thống kê người tham gia.
- **Vai trò người dùng:**
  - **Khách / Thành viên:** Xem danh sách sự kiện, lọc sự kiện, đăng ký hoặc hủy đăng ký trước thời hạn.
  - **Ban tổ chức (CLB):** Tạo và cập nhật sự kiện, đóng đăng ký, quản lý danh sách tham gia và thực hiện điểm danh.
  - **Quản trị viên (Admin):** Quản lý câu lạc bộ, tài khoản người dùng và toàn bộ sự kiện trên hệ thống.

## 3. Công nghệ sử dụng
- **Backend:** PHP 8.x (PDO, kiến trúc MVC tự xây dựng)
- **Cơ sở dữ liệu:** MySQL (bảng mã `utf8mb4`)
- **Frontend:** HTML5, CSS3, JavaScript (Fetch API xử lý đăng ký/điểm danh bất đồng bộ)

## 4. Hướng dẫn cài đặt và chạy local
1. Đặt thư mục dự án vào `C:\xampp\htdocs\QuanLySuKienSinhVien`.
2. Bật Apache và MySQL trong XAMPP.
3. Trong phpMyAdmin, import `database/schema.sql` rồi `database/seed.sql`.
   Lưu ý: schema.sql xóa dữ liệu cũ.
4. Sao chép `config/database.example.php` thành `config/database.php`,
   sửa cổng và mật khẩu nếu cần.
5. Mở http://localhost/QuanLySuKienSinhVien/public/
### Yêu cầu môi trường
- PHP >= 8.0 (bật extension `pdo_mysql`)
- MySQL >= 8.0 hoặc MariaDB >= 10.4 (XAMPP / Laragon)
- Git

### Các bước chạy ứng dụng
1. **Clone repository về thư mục `htdocs` của XAMPP (`C:\xampp\htdocs\`):**
   ```bash
   git clone [https://github.com/](https://github.com/)<username-nhom-truong>/QuanLySuKienSinhVien.git
   cd QuanLySuKienSinhVien
## Vai trò & Tài khoản mẫu
- **Khách:** xem và lọc sự kiện (không cần đăng nhập).
- **Thành viên:** đăng ký, hủy đăng ký trước hạn.
- **Ban tổ chức** : quản lý sự kiện, người tham gia, điểm danh của CLB mình.
- **Admin** : quản lý CLB, tài khoản và toàn bộ sự kiện.
- Tài khoản demo (mật khẩu chung: `Demo@123`)
- Admin: `admin@example.com`
- Ban tổ chức: `btc.tinhoc@example.com`, `btc.kynang@example.com`
- Sinh viên: `sv1@example.com`, `sv2@example.com`, `sv3@example.com`

### Chức năng đã có
-Đăng ký, đăng nhập, phân quyền; quản lý CLB, sự kiện, tài khoản;
đăng ký và hủy sự kiện; điểm danh; lọc sự kiện.
### Route
- GET `?page=`: events, login, register, my_events, dashboard,
  event_form, attendance, clubs, users
- POST `action=`: register_account, login, logout, join_event,
  cancel_registration, save_event, toggle_event, delete_event,
  attendance, save_club, delete_club, set_role, toggle_user
   
Mặc định dự án sử dụng cổng MySQL 3306.
Nếu máy sử dụng cổng khác, cần điều chỉnh cấu hình kết nối database.
