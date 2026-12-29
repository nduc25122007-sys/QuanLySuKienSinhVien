<?php

declare(strict_types=1);

session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Database.php';
require_once $rootDir . '/app/Helpers/functions.php';
require_once $rootDir . '/app/Controllers/AuthController.php';
require_once $rootDir . '/app/Controllers/EventController.php';
require_once $rootDir . '/app/Controllers/AttendanceController.php';
require_once $rootDir . '/app/Controllers/ClubController.php';
require_once $rootDir . '/app/Controllers/UserController.php';

$pdo = Database::connect();

// Nạp dữ liệu demo từ database/data/ (chỉ tạo mới file khi chưa tồn tại)
$users = loadJson('users.json', [[
    'id' => 1,
    'name' => 'Quản trị viên',
    'student_id' => 'ADMIN',
    'email' => 'admin@gmail.com',
    'password' => password_hash('admin123', PASSWORD_DEFAULT),
    'role' => 'admin',
    'club_id' => 0,
]]);

$events = loadJson('events.json', [
    ['id' => 101, 'club_id' => 1, 'name' => 'Ngày hội CLB IT', 'date' => '2026-12-25', 'time' => '08:00 - 11:00', 'place' => 'Hội trường A', 'description' => 'Gặp gỡ, giao lưu và khám phá các câu lạc bộ công nghệ.', 'status' => 'Sắp diễn ra', 'open' => true],
    ['id' => 102, 'club_id' => 2, 'name' => 'Workshop Kỹ năng mềm', 'date' => '2026-12-28', 'time' => '14:00 - 16:00', 'place' => 'Phòng 101', 'description' => 'Rèn luyện kỹ năng giao tiếp và làm việc nhóm.', 'status' => 'Sắp diễn ra', 'open' => true],
    ['id' => 103, 'club_id' => 2, 'name' => 'Gala Chào tân sinh viên', 'date' => '2027-01-05', 'time' => '18:00 - 21:00', 'place' => 'Sân trường', 'description' => 'Đêm giao lưu văn nghệ và kết nối sinh viên.', 'status' => 'Sắp diễn ra', 'open' => true],
]);

$registrations = loadJson('registrations.json', []);

$clubs = loadJson('clubs.json', [
    ['id' => 1, 'name' => 'CLB Tin học', 'leader' => 'Chưa cập nhật', 'description' => 'Lập trình và công nghệ.'],
    ['id' => 2, 'name' => 'CLB Kỹ năng', 'leader' => 'Chưa cập nhật', 'description' => 'Rèn luyện kỹ năng mềm.'],
]);

// Khởi tạo dữ liệu bổ sung một lần (không ghi đè file JSON ở mỗi request GET)
$eventsDirty = false;
foreach ($events as &$ev) {
    if (!isset($ev['club_id'])) {
        $ev['club_id'] = ((int)$ev['id'] === 101) ? 1 : 2;
        $eventsDirty = true;
    }
}
unset($ev);
if ($eventsDirty) {
    saveJson('events.json', $events);
}

if (!in_array('BTC01', array_column($users, 'student_id'), true)) {
    $users[] = [
        'id' => nextId($users, 2),
        'name' => 'BTC CLB Tin học',
        'student_id' => 'BTC01',
        'email' => 'btc@gmail.com',
        'password' => password_hash('btc123', PASSWORD_DEFAULT),
        'role' => 'organizer',
        'club_id' => 1,
    ];
    saveJson('users.json', $users);
}

// Đồng bộ thông tin phiên đăng nhập và buộc đăng xuất nếu tài khoản bị xóa hoặc bị khóa
$user = null;
if (!empty($_SESSION['user']['id'])) {
    $me = find($users, $_SESSION['user']['id']);
    if (!$me || !empty($me['locked'])) {
        unset($_SESSION['user']);
        if ($me && !empty($me['locked'])) {
            done('login', 'Tài khoản của bạn đã bị khóa.', [], 'error');
        }
    } else {
        $_SESSION['user'] = [
            'id' => (int)$me['id'],
            'name' => (string)$me['name'],
            'student_id' => (string)$me['student_id'],
            'email' => (string)$me['email'],
            'role' => (string)$me['role'],
            'club_id' => (int)($me['club_id'] ?? 0),
        ];
        $user = $_SESSION['user'];
    }
}

if ($user !== null) {

    $sql = 'SELECT id
            FROM users
            WHERE student_code = ?';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $user['student_id']
    ]);

    $databaseUser = $stmt->fetch();

    if ($databaseUser) {

        $user['id'] = (int)$databaseUser['id'];

    } else {

        unset($_SESSION['user']);

        $user = null;
    }
}

$isLoggedIn = $user !== null;
$isAdmin = $isLoggedIn && $user['role'] === 'admin';
$isManager = $isLoggedIn && in_array($user['role'], ['admin', 'organizer'], true);
$myClub = $isLoggedIn ? (int)($user['club_id'] ?? 0) : 0;
$own = fn(?array $ev): bool => $ev !== null && ($isAdmin || (int)($ev['club_id'] ?? 0) === $myClub);

// Lấy và xóa flash message
$message = (string)($_SESSION['flash'] ?? '');
$messageType = (string)($_SESSION['flash_type'] ?? 'success');
unset($_SESSION['flash'], $_SESSION['flash_type']);

$page = (string)($_GET['page'] ?? ($isManager ? 'dashboard' : 'events'));
$errors = [];
$old = [];

$sql = 'SELECT * FROM events';

$stmt = $pdo->query($sql);

$events = $stmt->fetchAll();

foreach ($events as &$event) {

    $event['name'] = $event['title'];

    $event['date'] = date(
        'Y-m-d',
        strtotime($event['start_at'])
    );

    $event['time'] =
        date('H:i', strtotime($event['start_at']))
        . ' - ' .
        date('H:i', strtotime($event['end_at']));

    $event['place'] = $event['location'];

    $event['deadline'] = $event['register_deadline'];

    $event['open'] = $event['status'] === 'open';
}

unset($event);

$sql = "SELECT
            event_id,
            user_id,
            registered_at,
            attended_at
        FROM registrations
        WHERE status = 'registered'";

$stmt = $pdo->query($sql);

$registrations = $stmt->fetchAll();

foreach ($registrations as &$registration) {

    $registration['attended'] =
        $registration['attended_at'] !== null;
}

unset($registration);

// Định tuyến xử lý POST (kiểm tra CSRF cho mọi form thay đổi dữ liệu)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if (!verifyCsrf()) {
        $fallback = $isLoggedIn ? ($isManager ? 'dashboard' : 'events') : 'login';
        done($fallback, 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.', [], 'error');
    }

    if (in_array($action, ['register_account', 'login', 'logout'], true)) {
        $result = handleAuthAction($action, $users);
        $errors = $result['errors'];
        $old = $result['old'];
        $page = $result['page'];
    } elseif (!$isLoggedIn) {
        go('login');
    } elseif ($isManager) {
        if (in_array($action, ['save_event', 'toggle_event', 'delete_event'], true)) {
            $result = handleManageEventAction($action, $events, $registrations, $clubs, $isAdmin, $myClub, $own);
            $errors = $result['errors'];
            $old = $result['old'];
            $page = $result['page'];
        } elseif ($action === 'attendance') {
            handleAttendanceAction($events, $registrations, $own);
        } elseif (in_array($action, ['save_club', 'delete_club'], true)) {
            $result = handleClubAction($action, $clubs, $events, $isAdmin);
            $errors = $result['errors'];
            $old = $result['old'];
            $page = $result['page'];
        } elseif (in_array($action, ['set_role', 'toggle_user'], true)) {
            handleUserAction($action, $users, $clubs, $isAdmin);
        } else {
            done('dashboard', 'Thao tác không hợp lệ.', [], 'error');
        }
    } elseif (in_array($action, ['join_event', 'cancel_registration'], true)) {
        handleStudentEventAction($action, $pdo, $user);
    } else {
        done('events', 'Bạn không có quyền thực hiện thao tác này.', [], 'error');
    }
}

// Chuẩn bị dữ liệu lọc sự kiện dùng chung cho Khách và Thành viên
$fq = trim((string)($_GET['q'] ?? ''));
$fc = (int)($_GET['club'] ?? 0);
$fo = !empty($_GET['open']);
$shown = filterEvents($events, $registrations, $fq, $fc, $fo);

// Hiển thị giao diện cho Khách (chưa đăng nhập)
if (!$isLoggedIn) {
    if ($page === 'events') {
        require $rootDir . '/app/Views/events/guest.php';
        exit;
    }
    if (!in_array($page, ['login', 'register'], true)) {
        go('login');
    }
    $pageTitle = $page === 'register' ? 'Tạo tài khoản' : 'Đăng nhập';
    $contentView = $rootDir . '/app/Views/auth/' . $page . '.php';
    require $rootDir . '/app/Views/layouts/auth_layout.php';
    exit;
}

// Hiển thị giao diện cho Admin / Ban tổ chức
if ($isManager) {
    $titles = [
        'dashboard' => 'Tổng quan',
        'events' => 'Quản lý sự kiện',
        'event_form' => 'Thông tin sự kiện',
        'attendance' => 'Người tham gia & điểm danh',
        'clubs' => 'Quản lý câu lạc bộ',
        'users' => 'Quản lý tài khoản',
    ];
    if (!isset($titles[$page]) || (!$isAdmin && in_array($page, ['clubs', 'users'], true))) {
        $page = 'dashboard';
    }

    $mine = array_values(array_filter($events, $own));
    $myRegs = array_values(array_filter($registrations, fn(array $r): bool => $own(find($events, $r['event_id']))));
    $students = array_values(array_filter($users, fn(array $u): bool => ($u['role'] ?? '') !== 'admin'));
    $adminSearch = trim((string)($_GET['q'] ?? ''));

    $eventFormData = ($page === 'event_form' && !empty($old))
        ? $old
        : (find($mine, $_GET['id'] ?? 0) ?? []);
    $clubFormData = ($page === 'clubs' && !empty($old))
        ? $old
        : (find($clubs, $_GET['id'] ?? 0) ?? []);

    $viewMap = [
        'dashboard' => '/app/Views/admin/dashboard.php',
        'events' => '/app/Views/admin/events.php',
        'event_form' => '/app/Views/events/event_form.php',
        'attendance' => '/app/Views/admin/attendance.php',
        'clubs' => '/app/Views/admin/clubs.php',
        'users' => '/app/Views/admin/users.php',
    ];

    $pageTitle = $titles[$page];
    $contentView = $rootDir . $viewMap[$page];
    require $rootDir . '/app/Views/layouts/app_layout.php';
    exit;
}

// Hiển thị giao diện cho Thành viên (Sinh viên)
$studentTitles = [
    'events' => 'Sự kiện',
    'my_events' => 'Sự kiện của tôi',
];
if (!isset($studentTitles[$page])) {
    go('events');
}
$pageTitle = $studentTitles[$page];
$contentView = $rootDir . '/app/Views/events/' . ($page === 'my_events' ? 'my_events.php' : 'index.php');
require $rootDir . '/app/Views/layouts/app_layout.php';
