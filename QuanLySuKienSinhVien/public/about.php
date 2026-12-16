<?php
$groupInfo = [
    'group_name' => 'Nhóm 06 – Học phần Lập trình Web',
    'topic_code' => 'Chủ đề 6',
    'project_name' => 'Hệ thống Quản lý Sự kiện & Câu lạc bộ Sinh viên',
    'description' => 'Xây dựng cổng thông tin cho câu lạc bộ hoặc khoa nhằm công bố sự kiện, tiếp nhận đăng ký trực tuyến, kiểm soát số chỗ, điểm danh người tham gia và thống kê kết quả tổ chức.',
    'tech_stack' => ['PHP 8.x', 'MySQL', 'PDO', 'Kiến trúc MVC', 'HTML5 / CSS3', 'JavaScript (Fetch API)']
];

$members = [
    ['name' => 'Nguyễn Đình Đức', 'student_id' => '225001984'],
    ['name' => 'Nguyễn Nam Phong',   'student_id' => '225002023'],
    ['name' => 'Nguyễn Hoàng Châu Anh',     'student_id' => '225001970'],
    ['name' => 'Lê Thị Thanh Huyền',   'student_id' => '225002000'],
    ['name' => 'Nguyễn Phương Mai',  'student_id' => '225002012']
];

$features = [
    'Phân quyền 3 vai trò: Khách/Thành viên, Ban tổ chức câu lạc bộ và Quản trị viên (Admin).',
    'Quản lý (CRUD) danh sách câu lạc bộ, sự kiện và thông báo.',
    'Đăng ký và hủy đăng ký sự kiện có kiểm tra giới hạn số chỗ, trùng lặp và thời hạn ở phía server.',
    'Điểm danh người tham dự và xuất thống kê số lượt đăng ký/tham gia theo từng sự kiện.',
    'Tìm kiếm, lọc sự kiện theo câu lạc bộ, thời gian và trạng thái mở/đóng.',
    'Tích hợp Fetch API (JSON) để cập nhật số chỗ còn lại và trạng thái điểm danh không tải lại trang.'
];

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giới thiệu nhóm - <?= e($groupInfo['project_name']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container">
        <header class="hero">
            <span class="badge"><?= e($groupInfo['topic_code']) ?> • <?= e($groupInfo['group_name']) ?></span>
            <h1><?= e($groupInfo['project_name']) ?></h1>
            <p><?= e($groupInfo['description']) ?></p>
        </header>

        <section class="card">
            <h2>1. Danh sách thành viên</h2>
            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Họ và tên</th>
                        <th>Mã sinh viên</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $index => $member): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($member['name']) ?></td>
                            <td><?= e($member['student_id']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section class="card">
            <h2>2. Các chức năng dự kiến của đề tài</h2>
            <ul>
                <?php foreach ($features as $feature): ?>
                    <li><?= e($feature) ?></li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="card">
            <h2>3. Công nghệ sử dụng</h2>
            <p><?= e(implode(' • ', $groupInfo['tech_stack'])) ?></p>
        </section>
    </div>
</body>
</html>