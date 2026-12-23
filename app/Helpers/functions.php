<?php

declare(strict_types=1);

define('DATA_DIR', dirname(__DIR__, 2) . '/database/data/');

/**
 * Đọc dữ liệu từ tệp JSON trong database/data/.
 * Chỉ tự tạo tệp mới khi chưa tồn tại (tránh ghi đè file ở mỗi request GET).
 */
function loadJson(string $name, array $default = []): array {
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    $path = DATA_DIR . $name;
    if (!file_exists($path)) {
        saveJson($name, $default);
        return $default;
    }
    $raw = file_get_contents($path);
    if ($raw === false) {
        return $default;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

/**
 * Ghi dữ liệu ra tệp JSON có khóa LOCK_EX.
 */
function saveJson(string $name, array $data): void {
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    file_put_contents(
        DATA_DIR . $name,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}

/**
 * Mã hóa đầu ra HTML để phòng chống XSS.
 */
function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Chuyển hướng theo chuẩn PRG (Post-Redirect-Get).
 */
function go(string $page, array $params = []): void {
    $query = array_merge(['page' => $page], $params);
    header('Location: index.php?' . http_build_query($query));
    exit;
}

/**
 * Gán thông báo flash vào session.
 */
function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'] = $msg;
    $_SESSION['flash_type'] = $type;
}

/**
 * Gán thông báo flash rồi chuyển hướng về trang chỉ định.
 */
function done(string $page, string $msg, array $params = [], string $type = 'success'): void {
    flash($msg, $type);
    go($page, $params);
}

/**
 * Tìm một bản ghi theo khóa id trong danh sách mảng.
 */
function find(array $list, mixed $id): ?array {
    $target = (int)$id;
    if ($target <= 0) {
        return null;
    }
    foreach ($list as $item) {
        if ((int)($item['id'] ?? 0) === $target) {
            return $item;
        }
    }
    return null;
}

/**
 * Sinh ID số nguyên tăng dần (tránh trùng ID khi tạo nhiều bản ghi cùng giây bằng time()).
 */
function nextId(array $list, int $start = 1): int {
    $max = $start - 1;
    foreach ($list as $item) {
        $id = (int)($item['id'] ?? 0);
        if ($id > $max) {
            $max = $id;
        }
    }
    return $max + 1;
}

/**
 * Đếm tổng số lượt đăng ký của một sự kiện.
 */
function total(array $regs, mixed $eventId): int {
    $eid = (int)$eventId;
    return count(array_filter($regs, fn(array $r): bool => (int)($r['event_id'] ?? 0) === $eid));
}

/**
 * Đếm số lượt đã điểm danh có mặt của một sự kiện.
 */
function totalAttended(array $regs, mixed $eventId): int {
    $eid = (int)$eventId;
    return count(array_filter(
        $regs,
        fn(array $r): bool => (int)($r['event_id'] ?? 0) === $eid && !empty($r['attended'])
    ));
}

/**
 * Kiểm tra một người dùng đã đăng ký sự kiện hay chưa.
 */
function registered(array $registrations, mixed $eventId, mixed $userId): bool {
    $eid = (int)$eventId;
    $uid = (int)$userId;
    foreach ($registrations as $r) {
        if ((int)($r['event_id'] ?? 0) === $eid && (int)($r['user_id'] ?? 0) === $uid) {
            return true;
        }
    }
    return false;
}

/**
 * Trả về lý do sự kiện không còn nhận đăng ký (chuỗi rỗng = đang mở).
 */
function closedReason(array $ev, array $regs): string {
    if (!($ev['open'] ?? true)) {
        return 'Đã đóng';
    }
    $deadline = (string)($ev['deadline'] ?? $ev['date'] ?? '');
    if ($deadline !== '' && date('Y-m-d') > $deadline) {
        return 'Hết hạn';
    }
    $capacity = (int)($ev['capacity'] ?? 0);
    if ($capacity > 0 && total($regs, $ev['id'] ?? 0) >= $capacity) {
        return 'Hết chỗ';
    }
    return '';
}

/**
 * Kiểm tra chuỗi ngày có đúng định dạng YYYY-MM-DD và là ngày có thật.
 */
function isValidDate(string $date): bool {
    $dt = DateTime::createFromFormat('!Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/**
 * Lọc danh sách sự kiện dùng chung cho Khách và Thành viên.
 */
function filterEvents(array $events, array $registrations, string $query, int $clubId, bool $onlyOpen): array {
    return array_values(array_filter(
        $events,
        function (array $ev) use ($registrations, $query, $clubId, $onlyOpen): bool {
            $matchName = $query === '' || mb_stripos((string)($ev['name'] ?? ''), $query, 0, 'UTF-8') !== false;
            $matchClub = $clubId === 0 || (int)($ev['club_id'] ?? 0) === $clubId;
            $matchOpen = !$onlyOpen || closedReason($ev, $registrations) === '';
            return $matchName && $matchClub && $matchOpen;
        }
    ));
}

/**
 * Khởi tạo và lấy CSRF token trong session hiện tại.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * In trường input ẩn chứa CSRF token cho form POST.
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Kiểm tra CSRF token gửi lên qua POST.
 */
function verifyCsrf(): bool {
    $submitted = (string)($_POST['csrf_token'] ?? '');
    return $submitted !== '' && hash_equals(csrfToken(), $submitted);
}

/**
 * Tạo nút submit dạng POST an toàn (đã escape HTML và đính kèm CSRF token).
 */
function btn(
    string $action,
    mixed $id,
    string $label,
    string $class = 'text-btn',
    string $ask = '',
    string $title = ''
): string {
    $confirmAttr = '';
    if ($ask !== '') {
        $confirmJs = json_encode($ask, JSON_UNESCAPED_UNICODE);
        $confirmAttr = ' onsubmit="return confirm(' . e((string)$confirmJs) . ')"';
    }
    $titleAttr = $title !== '' ? ' title="' . e($title) . '"' : '';
    return '<form method="post"' . $confirmAttr . '>'
        . csrfField()
        . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<input type="hidden" name="id" value="' . e((int)$id) . '">'
        . '<button type="submit" class="' . e($class) . '"' . $titleAttr . '>' . e($label) . '</button>'
        . '</form>';
}
