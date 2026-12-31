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

// Lấy danh sách người dùng từ MySQL
$sql = 'SELECT
            id,
            student_code AS student_id,
            full_name AS name,
            email,
            password_hash AS password,
            role,
            club_id,
            is_locked AS locked
        FROM users';

$users = $pdo->query($sql)->fetchAll();

// Lấy danh sách câu lạc bộ từ MySQL
$sql = 'SELECT id, name, leader, description
        FROM clubs';

$clubs = $pdo->query($sql)->fetchAll();

// Kiểm tra phiên đăng nhập
$user = null;

if (!empty($_SESSION['user']['id'])) {
    $stmt = $pdo->prepare(
        'SELECT
            id,
            student_code AS student_id,
            full_name AS name,
            email,
            role,
            club_id,
            is_locked AS locked
         FROM users
         WHERE id = ?'
    );

    $stmt->execute([$_SESSION['user']['id']]);

    $me = $stmt->fetch();

    if (!$me || !empty($me['locked'])) {
        unset($_SESSION['user']);

        if ($me && !empty($me['locked'])) {
            done('login', 'Tài khoản của bạn đã bị khóa.', [], 'error');
        }
    } else {
        $_SESSION['user'] = [
            'id' => (int)$me['id'],
            'name' => $me['name'],
            'student_id' => $me['student_id'],
            'email' => $me['email'],
            'role' => $me['role'],
            'club_id' => (int)($me['club_id'] ?? 0),
        ];

        $user = $_SESSION['user'];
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
    r.event_id,
    r.user_id,
    u.student_code AS student_id,
    r.registered_at,
    r.attended_at
FROM registrations r
JOIN users u ON u.id = r.user_id
WHERE r.status = 'registered'";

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
        $result = handleAuthAction($action, $pdo);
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
            $result = handleClubAction($action, $pdo, $isAdmin);
            $errors = $result['errors'];
            $old = $result['old'];
            $page = $result['page'];
        } elseif (in_array($action, ['set_role', 'toggle_user'], true)) {
            handleUserAction($action, $pdo, $isAdmin);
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
