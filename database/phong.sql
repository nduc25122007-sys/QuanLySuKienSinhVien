USE quanly_sukien;

-- Cau 1: Xem danh sach sinh vien dang ky su kien
SELECT
    e.title AS ten_su_kien,
    u.student_code AS ma_sinh_vien,
    u.full_name AS ho_ten,
    r.status AS trang_thai
FROM registrations r
JOIN events e ON r.event_id = e.id
JOIN users u ON r.user_id = u.id
WHERE r.status = 'registered'
ORDER BY e.title;


-- Cau 2: Xem so luong sinh vien dang ky moi su kien
SELECT
    e.id AS ma_su_kien,
    e.title AS ten_su_kien,
    e.capacity AS suc_chua,
    COUNT(r.id) AS so_luong_dang_ky
FROM events e
LEFT JOIN registrations r
    ON e.id = r.event_id
    AND r.status = 'registered'
GROUP BY e.id, e.title, e.capacity
ORDER BY e.id;


-- Cau 3: Xem lich su dang ky cua sinh vien SV001
SELECT
    u.student_code AS ma_sinh_vien,
    u.full_name AS ho_ten,
    e.title AS ten_su_kien,
    r.status AS trang_thai,
    r.registered_at AS ngay_dang_ky,
    r.cancelled_at AS ngay_huy
FROM registrations r
JOIN users u ON r.user_id = u.id
JOIN events e ON r.event_id = e.id
WHERE u.student_code = 'SV001'
ORDER BY r.registered_at DESC;