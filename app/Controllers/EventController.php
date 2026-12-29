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
    $id = (int)($_POST['id'] ?? 0);
    $existing = $id > 0 ? find($events, $id) : null;

    if ($action === 'toggle_event' || $action === 'delete_event') {
        if (!$existing || !$own($existing)) {
            done('events', 'Bạn không có quyền thao tác với sự kiện này.', [], 'error');
        }
        if ($action === 'toggle_event') {
            foreach ($events as &$ev) {
                if ((int)$ev['id'] === $id) {
                    $ev['open'] = !($ev['open'] ?? true);
                    break;
                }
            }
            unset($ev);
            saveJson('events.json', $events);
            done('events', 'Đã đổi trạng thái đăng ký.');
        }
        $events = array_values(array_filter($events, fn(array $ev): bool => (int)$ev['id'] !== $id));
        $registrations = array_values(array_filter($registrations, fn(array $r): bool => (int)$r['event_id'] !== $id));
        saveJson('events.json', $events);
        saveJson('registrations.json', $registrations);
        done('events', 'Đã xóa sự kiện.');
    }

    if ($action === 'save_event') {
        if ($id > 0 && (!$existing || !$own($existing))) {
            done('dashboard', 'Bạn không có quyền chỉnh sửa sự kiện này.', [], 'error');
        }

        $name = trim((string)($_POST['name'] ?? ''));
        $clubId = $isAdmin ? (int)($_POST['club_id'] ?? 0) : $myClub;
        $date = trim((string)($_POST['date'] ?? ''));
        $time = trim((string)($_POST['time'] ?? ''));
        $deadline = trim((string)($_POST['deadline'] ?? ''));
        $capacityRaw = trim((string)($_POST['capacity'] ?? '0'));
        $place = trim((string)($_POST['place'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        $old = [
            'id' => $existing ? $id : 0,
            'name' => $name,
            'club_id' => $clubId,
            'date' => $date,
            'time' => $time,
            'deadline' => $deadline,
            'capacity' => $capacityRaw,
            'place' => $place,
            'description' => $description,
        ];

        $errors = [];

        $nameLen = mb_strlen($name, 'UTF-8');
        if ($name === '') {
            $errors['name'] = 'Vui lòng nhập tên sự kiện.';
        } elseif ($nameLen < 3 || $nameLen > 150) {
            $errors['name'] = 'Tên sự kiện phải từ 3 đến 150 ký tự.';
        }

        if (!find($clubs, $clubId)) {
            $errors['club_id'] = 'Vui lòng chọn câu lạc bộ tổ chức hợp lệ.';
        }

        if ($date === '') {
            $errors['date'] = 'Vui lòng chọn ngày tổ chức.';
        } elseif (!isValidDate($date)) {
            $errors['date'] = 'Ngày tổ chức không hợp lệ.';
        }

        if ($time === '') {
            $errors['time'] = 'Vui lòng nhập khung thời gian.';
        } elseif (mb_strlen($time, 'UTF-8') > 50) {
            $errors['time'] = 'Khung thời gian không được vượt quá 50 ký tự.';
        }

        if ($deadline === '') {
            $errors['deadline'] = 'Vui lòng chọn hạn đăng ký.';
        } elseif (!isValidDate($deadline)) {
            $errors['deadline'] = 'Hạn đăng ký không hợp lệ.';
        } elseif (!isset($errors['date']) && $deadline > $date) {
            $errors['deadline'] = 'Hạn đăng ký không được sau ngày tổ chức.';
        }

        $capacity = 0;
        if ($capacityRaw === '') {
            $capacity = 0;
        } elseif (!ctype_digit($capacityRaw)) {
            $errors['capacity'] = 'Số chỗ phải là số nguyên không âm (0 = không giới hạn).';
        } else {
            $capacity = (int)$capacityRaw;
            if ($capacity > 100000) {
                $errors['capacity'] = 'Số chỗ tối đa không hợp lệ.';
            } elseif ($existing && $capacity > 0 && $capacity < total($registrations, $id)) {
                $errors['capacity'] = 'Số chỗ nhỏ hơn số người đã đăng ký (' . total($registrations, $id) . ').';
            }
        }

        if ($place === '') {
            $errors['place'] = 'Vui lòng nhập địa điểm.';
        } elseif (mb_strlen($place, 'UTF-8') > 150) {
            $errors['place'] = 'Địa điểm không được vượt quá 150 ký tự.';
        }

        if (mb_strlen($description, 'UTF-8') > 1000) {
            $errors['description'] = 'Mô tả không được vượt quá 1000 ký tự.';
        }

        if (!$errors) {
            $item = [
                'id' => $existing ? $id : nextId($events, 101),
                'name' => $name,
                'club_id' => $clubId,
                'date' => $date,
                'time' => $time,
                'deadline' => $deadline,
                'capacity' => $capacity,
                'place' => $place,
                'description' => $description,
                'open' => $existing ? (bool)($existing['open'] ?? true) : true,
                'status' => $existing ? (string)($existing['status'] ?? 'Sắp diễn ra') : 'Sắp diễn ra',
            ];
            if ($existing) {
                $events = array_map(
                    fn(array $ev): array => (int)$ev['id'] === $id ? $item : $ev,
                    $events
                );
            } else {
                $events[] = $item;
            }
            saveJson('events.json', $events);
            done('events', $existing ? 'Đã cập nhật sự kiện.' : 'Đã thêm sự kiện mới.');
        }

        return ['errors' => $errors, 'old' => $old, 'page' => 'event_form'];
    }

    done('events', 'Thao tác không hợp lệ.', [], 'error');
}
