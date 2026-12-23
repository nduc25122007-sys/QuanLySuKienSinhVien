# Cơ sở dữ liệu

```mermaid
erDiagram
    clubs ||--o{ events : "tổ chức"
    clubs |o--o{ users : "có ban tổ chức"
    clubs |o--o{ announcements : "đăng"
    users ||--o{ events : "tạo"
    users ||--o{ registrations : "đăng ký"
    users |o--o{ registrations : "điểm danh"
    events ||--o{ registrations : "nhận"
    users ||--o{ announcements : "viết"
    clubs {
        int id PK
        varchar name UK
        varchar leader
        text description
        datetime created_at
    }
    users {
        int id PK
        varchar student_code UK
        varchar full_name
        varchar email UK
        varchar password_hash
        enum role
        int club_id FK
        tinyint is_locked
        datetime created_at
    }
    events {
        int id PK
        int club_id FK
        int created_by FK
        varchar title
        text description
        varchar location
        datetime start_at
        datetime end_at
        datetime register_deadline
        int capacity
        enum status
        datetime created_at
    }
    registrations {
        int id PK
        int event_id FK
        int user_id FK
        enum status
        datetime registered_at
        datetime cancelled_at
        datetime attended_at
        int checked_by FK
    }
    announcements {
        int id PK
        int club_id FK
        int created_by FK
        varchar title
        text content
        datetime created_at
    }
```

## Quy tắc nghiệp vụ được kiểm tra ở đâu

| Quy tắc | Nơi kiểm tra |
|---|---|
| Không đăng ký trùng | CSDL: UNIQUE(event_id, user_id) |
| Hạn đăng ký không sau giờ bắt đầu | CSDL: CHECK |
| Chỉ đăng ký hợp lệ mới được điểm danh | CSDL: CHECK; PHP: UPDATE có điều kiện status='registered' |
| Không đăng ký khi hết hạn, đóng, đầy | PHP, trong transaction |
| Chỉ BTC của CLB hoặc admin được sửa sự kiện | PHP |
| Chỉ hủy đăng ký của mình trước hạn | PHP |

## Lưu ý cho người làm phần đăng ký

Trong một transaction:
1. `SELECT * FROM events WHERE id = ? FOR UPDATE`
2. Kiểm tra status, register_deadline, capacity (đếm registrations có status='registered').
3. Chưa có dòng thì INSERT; dòng đã 'cancelled' thì UPDATE về 'registered'.
4. COMMIT (lỗi thì ROLLBACK).

## Ý nghĩa các bảng

| Bảng | Lưu gì | Cột cần chú ý |
|---|---|---|
| clubs | Câu lạc bộ | name không trùng |
| users | Tài khoản | role: member, organizer, admin; club_id là CLB phụ trách; password_hash |
| events | Sự kiện | capacity = 0 là không giới hạn; status: open, closed, cancelled |
| registrations | Đăng ký và điểm danh | status: registered, cancelled; attended_at NULL là chưa điểm danh |
| announcements | Thông báo | club_id NULL là thông báo toàn hệ thống |

## Cài đặt

1. Import `database/schema.sql` (xóa và tạo lại 5 bảng).
2. Import `database/seed.sql`.
3. Sao chép `config/database.example.php` thành `config/database.php`.

Tài khoản mẫu (mật khẩu `Demo@123`): admin@example.com, btc.tinhoc@example.com, btc.kynang@example.com, sv1@example.com, sv2@example.com, sv3@example.com.

## Kiểm thử ràng buộc

Chạy trên dữ liệu mẫu mới nạp. Mỗi câu phải bị CSDL từ chối.

| STT | Tình huống | Câu lệnh |
|---|---|---|
| 1 | Đăng ký trùng | `INSERT INTO registrations (event_id,user_id) VALUES (2,4);` |
| 2 | Trùng email | `UPDATE users SET email='sv1@example.com' WHERE id=5;` |
| 3 | Trùng tên CLB | `INSERT INTO clubs (name,leader) VALUES ('CLB Tin học','A');` |
| 4 | Đăng ký sự kiện không tồn tại | `INSERT INTO registrations (event_id,user_id) VALUES (999,4);` |
| 5 | Điểm danh đăng ký đã hủy | `UPDATE registrations SET attended_at=NOW() WHERE event_id=1 AND user_id=6;` |
| 6 | Giờ kết thúc trước giờ bắt đầu | `UPDATE events SET end_at=start_at - INTERVAL 1 HOUR WHERE id=1;` |
| 7 | Hạn đăng ký sau giờ bắt đầu | `UPDATE events SET register_deadline=start_at + INTERVAL 1 DAY WHERE id=1;` |
| 8 | Xóa CLB đang có sự kiện | `DELETE FROM clubs WHERE id=1;` |
