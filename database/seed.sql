-- Dữ liệu mẫu. Chạy sau schema.sql. Mật khẩu mọi tài khoản: Demo@123
USE quanly_sukien;
SET NAMES utf8mb4;

INSERT INTO clubs (id, name, leader, description) VALUES
(1,'CLB Tin học','Trưởng CLB Tin học','Lập trình và công nghệ.'),
(2,'CLB Kỹ năng','Trưởng CLB Kỹ năng','Rèn luyện kỹ năng mềm.');

INSERT INTO users (id, student_code, full_name, email, password_hash, role, club_id) VALUES
(1,'ADMIN','Quản trị viên','admin@example.com','$2y$10$/1q.KzYeCPrDrpcw.WxfdOJjh4MjC1gTyCYrBemXMNHHbfpM6RgnG','admin',NULL),
(2,'BTC01','BTC CLB Tin học','btc.tinhoc@example.com','$2y$10$/1q.KzYeCPrDrpcw.WxfdOJjh4MjC1gTyCYrBemXMNHHbfpM6RgnG','organizer',1),
(3,'BTC02','BTC CLB Kỹ năng','btc.kynang@example.com','$2y$10$/1q.KzYeCPrDrpcw.WxfdOJjh4MjC1gTyCYrBemXMNHHbfpM6RgnG','organizer',2),
(4,'SV001','Sinh viên Một','sv1@example.com','$2y$10$/1q.KzYeCPrDrpcw.WxfdOJjh4MjC1gTyCYrBemXMNHHbfpM6RgnG','member',NULL),
(5,'SV002','Sinh viên Hai','sv2@example.com','$2y$10$/1q.KzYeCPrDrpcw.WxfdOJjh4MjC1gTyCYrBemXMNHHbfpM6RgnG','member',NULL),
(6,'SV003','Sinh viên Ba','sv3@example.com','$2y$10$/1q.KzYeCPrDrpcw.WxfdOJjh4MjC1gTyCYrBemXMNHHbfpM6RgnG','member',NULL);

-- Ngày tính theo lúc nạp dữ liệu nên demo không bị hết hạn
INSERT INTO events (id, club_id, created_by, title, location, start_at, end_at, register_deadline, capacity, status) VALUES
(1,1,2,'Ngày hội CLB IT (còn chỗ)','Hội trường A', NOW()+INTERVAL 10 DAY, NOW()+INTERVAL 10 DAY+INTERVAL 3 HOUR, NOW()+INTERVAL 8 DAY, 50,'open'),
(2,1,2,'Workshop Git (đã đầy)','Phòng 101', NOW()+INTERVAL 7 DAY, NOW()+INTERVAL 7 DAY+INTERVAL 2 HOUR, NOW()+INTERVAL 5 DAY, 2,'open'),
(3,2,3,'Kỹ năng thuyết trình (hết hạn)','Phòng 202', NOW()+INTERVAL 1 DAY, NOW()+INTERVAL 1 DAY+INTERVAL 2 HOUR, NOW()-INTERVAL 1 DAY, 30,'open'),
(4,2,3,'Giao lưu cuối tuần (đã đóng)','Sân trường', NOW()+INTERVAL 14 DAY, NOW()+INTERVAL 14 DAY+INTERVAL 3 HOUR, NOW()+INTERVAL 12 DAY, 0,'closed'),
(5,1,2,'Nhập môn PHP (đã diễn ra)','Phòng máy 3', NOW()-INTERVAL 10 DAY, NOW()-INTERVAL 10 DAY+INTERVAL 2 HOUR, NOW()-INTERVAL 12 DAY, 40,'closed');

INSERT INTO registrations (event_id, user_id, status, registered_at, cancelled_at, attended_at, checked_by) VALUES
(2,4,'registered',NOW(),NULL,NULL,NULL),
(2,5,'registered',NOW(),NULL,NULL,NULL),
(1,6,'cancelled',NOW()-INTERVAL 1 DAY,NOW(),NULL,NULL),
(5,4,'registered',NOW()-INTERVAL 15 DAY,NULL,NOW()-INTERVAL 10 DAY,2),
(5,5,'registered',NOW()-INTERVAL 14 DAY,NULL,NULL,NULL);

INSERT INTO announcements (club_id, created_by, title, content) VALUES
(NULL,1,'Chào mừng','Cổng sự kiện sinh viên đã hoạt động.'),
(1,2,'Lịch sinh hoạt','CLB Tin học sinh hoạt vào tối thứ Sáu.');
