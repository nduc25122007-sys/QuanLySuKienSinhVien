<?php

declare(strict_types=1);

/**
 * Xử lý đăng ký và hủy đăng ký sự kiện cho Thành viên (Sinh viên).
 */
function handleStudentEventAction(
    string $action,
    PDO $pdo,
    array $user
): void {
    $eventId = (int)($_POST['event_id'] ?? $_POST['id'] ?? 0);
    $userId = (int)$user['id'];

    if ($eventId <= 0) {
        done('events', 'Mã sự kiện không hợp lệ.', [], 'error');
    }

    try {
        $pdo->beginTransaction();

        $sql = 'SELECT * FROM events WHERE id = ? FOR UPDATE';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$eventId]);

        $event = $stmt->fetch();

        if (!$event) {
            $pdo->rollBack();
            done('events', 'Không tìm thấy sự kiện.', [], 'error');
        }

        $sql = 'SELECT * FROM registrations
                WHERE event_id = ? AND user_id = ?
                FOR UPDATE';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$eventId, $userId]);

        $registration = $stmt->fetch();

        if ($action === 'join_event') {

            if ($event['status'] !== 'open') {
                $pdo->rollBack();
                done('events', 'Sự kiện đã đóng đăng ký.', [], 'error');
            }

            if (strtotime($event['register_deadline']) < time()) {
                $pdo->rollBack();
                done('events', 'Đã hết hạn đăng ký.', [], 'error');
            }

            if ($registration &&
                $registration['status'] === 'registered') {

                $pdo->rollBack();
                done('my_events', 'Bạn đã đăng ký sự kiện này rồi.', [], 'error');
            }

            $sql = 'SELECT COUNT(*)
                    FROM registrations
                    WHERE event_id = ?
                    AND status = ?';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$eventId, 'registered']);

            $total = (int)$stmt->fetchColumn();

            if ($event['capacity'] > 0 &&
                $total >= $event['capacity']) {

                $pdo->rollBack();
                done('events', 'Sự kiện đã hết chỗ.', [], 'error');
            }

            if ($registration) {
                $sql = 'UPDATE registrations
                        SET status = ?,
                            registered_at = NOW(),
                            cancelled_at = NULL
                        WHERE id = ?';

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    'registered',
                    $registration['id']
                ]);

            } else {
                $sql = 'INSERT INTO registrations
                        (event_id, user_id, status)
                        VALUES (?, ?, ?)';

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $eventId,
                    $userId,
                    'registered'
                ]);
            }

            $pdo->commit();

            done('my_events', 'Đăng ký thành công!');
        }

        if ($action === 'cancel_registration') {

            if (!$registration ||
                $registration['status'] !== 'registered') {

                $pdo->rollBack();
                done('my_events', 'Bạn chưa đăng ký sự kiện này.', [], 'error');
            }

            if (strtotime($event['register_deadline']) < time()) {
                $pdo->rollBack();
                done('my_events', 'Đã quá hạn hủy đăng ký.', [], 'error');
            }

            if ($registration['attended_at'] !== null) {
                $pdo->rollBack();
                done('my_events', 'Bạn đã được điểm danh.', [], 'error');
            }

            $sql = 'UPDATE registrations
                    SET status = ?,
                        cancelled_at = NOW()
                    WHERE event_id = ?
                    AND user_id = ?';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'cancelled',
                $eventId,
                $userId
            ]);

            $pdo->commit();

            done('my_events', 'Hủy đăng ký thành công!');
        }

        $pdo->rollBack();

        done('events', 'Thao tác không hợp lệ.', [], 'error');

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        done('events', 'Có lỗi xảy ra khi xử lý đăng ký.', [], 'error');
    }
}

/**
 * Xử lý CRUD và đóng/mở sự kiện cho Ban tổ chức và Quản trị viên.
 *
 * @return array{errors: array<string,string>, old: array<string,mixed>, page: string}
 */
function handleManageEventAction(
    string $action,
    array &$events,
    array &$registrations,
    array $clubs,
    bool $isAdmin,
    int $myClub,
    callable $own
): array {
    global $pdo, $user;

$id = (int)($_POST['id'] ?? 0);
$existing = $id > 0 ? find($events, $id) : null;

if ($action === 'toggle_event' || $action === 'delete_event') {
    if (!$existing || !$own($existing)) {
        done('events', 'Bạn không có quyền thao tác với sự kiện này.', [], 'error');
    }

    try {
        if ($action === 'toggle_event') {
            $status = $existing['open'] ? 'closed' : 'open';

            $stmt = $pdo->prepare(
                'UPDATE events SET status = ? WHERE id = ?'
            );

            $stmt->execute([$status, $id]);

            done('events', 'Đã đổi trạng thái đăng ký.');
        }

        $stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
        $stmt->execute([$id]);

        done('events', 'Đã xóa sự kiện.');

    } catch (PDOException $e) {
        error_log($e->getMessage());
        done('events', 'Không thể thực hiện thao tác.', [], 'error');
    }
}

if ($action === 'save_event') {
    if ($id > 0 && (!$existing || !$own($existing))) {
        done('events', 'Bạn không có quyền chỉnh sửa sự kiện này.', [], 'error');
    }

    $name = trim($_POST['name'] ?? '');
    $clubId = $isAdmin ? (int)($_POST['club_id'] ?? 0) : $myClub;
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');
    $deadline = trim($_POST['deadline'] ?? '');
    $capacityRaw = trim($_POST['capacity'] ?? '0');
    $place = trim($_POST['place'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $old = [
        'id' => $id,
        'name' => $name,
        'club_id' => $clubId,
        'date' => $date,
        'time' => $time,
        'deadline' => $deadline,
        'capacity' => $capacityRaw,
        'place' => $place,
        'description' => $description
    ];

    $errors = [];

    if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
        $errors['name'] = 'Tên sự kiện phải từ 3 đến 150 ký tự.';
    }

    if (!find($clubs, $clubId)) {
        $errors['club_id'] = 'Câu lạc bộ không hợp lệ.';
    }

    if (!isValidDate($date)) {
        $errors['date'] = 'Ngày tổ chức không hợp lệ.';
    }

    if (!isValidDate($deadline) || $deadline > $date) {
        $errors['deadline'] = 'Hạn đăng ký không hợp lệ.';
    }

    if (!preg_match('/^([0-2][0-9]:[0-5][0-9])\s*-\s*([0-2][0-9]:[0-5][0-9])$/', $time, $matches)) {
        $errors['time'] = 'Nhập thời gian theo dạng 08:00 - 11:00.';
    } else {
        $startTime = $matches[1];
        $endTime = $matches[2];

        if ($startTime >= $endTime || substr($startTime, 0, 2) > 23 || substr($endTime, 0, 2) > 23) {
            $errors['time'] = 'Giờ kết thúc phải sau giờ bắt đầu.';
        }
    }

    if (!ctype_digit($capacityRaw) || (int)$capacityRaw > 100000) {
        $errors['capacity'] = 'Số chỗ không hợp lệ.';
    }

    $capacity = (int)$capacityRaw;

    if ($existing && $capacity > 0 && $capacity < total($registrations, $id)) {
        $errors['capacity'] = 'Số chỗ nhỏ hơn số người đã đăng ký.';
    }

    if ($place === '' || mb_strlen($place) > 150) {
        $errors['place'] = 'Địa điểm không hợp lệ.';
    }

    if (mb_strlen($description) > 1000) {
        $errors['description'] = 'Mô tả tối đa 1000 ký tự.';
    }

    if ($errors) {
        return [
            'errors' => $errors,
            'old' => $old,
            'page' => 'event_form'
        ];
    }

    $startAt = $date . ' ' . $startTime . ':00';
    $endAt = $date . ' ' . $endTime . ':00';
    $deadlineAt = $deadline . ' 00:00:00';

    try {
        if ($existing) {
            $sql = 'UPDATE events SET
                    title = ?,
                    club_id = ?,
                    start_at = ?,
                    end_at = ?,
                    register_deadline = ?,
                    capacity = ?,
                    location = ?,
                    description = ?
                    WHERE id = ?';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $name,
                $clubId,
                $startAt,
                $endAt,
                $deadlineAt,
                $capacity,
                $place,
                $description,
                $id
            ]);

            done('events', 'Đã cập nhật sự kiện.');
        }

        $sql = 'INSERT INTO events
                (title, club_id, created_by, start_at, end_at,
                 register_deadline, capacity, location, description, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $name,
            $clubId,
            (int)$user['id'],
            $startAt,
            $endAt,
            $deadlineAt,
            $capacity,
            $place,
            $description,
            'open'
        ]);

        done('events', 'Đã thêm sự kiện mới.');

    } catch (PDOException $e) {
        error_log($e->getMessage());
        done('event_form', 'Không thể lưu sự kiện.', [], 'error');
    }
}

done('events', 'Thao tác không hợp lệ.', [], 'error');
}