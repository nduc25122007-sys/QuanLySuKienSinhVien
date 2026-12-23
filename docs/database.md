# Cơ sở dữ liệu

```mermaid
erDiagram
    clubs ||--o{ users : "có ban tổ chức"
    clubs ||--o{ events : "tổ chức"
    clubs |o--o{ announcements : "đăng"
    users ||--o{ events : "tạo"
    users ||--o{ registrations : "đăng ký"
    events ||--o{ registrations : "nhận"
    users ||--o{ announcements : "viết"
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
