<?php

declare(strict_types=1);

/**
 * Xử lý đăng ký và hủy đăng ký sự kiện cho Thành viên (Sinh viên).
 */
function handleStudentEventAction(string $action, array $events, array &$registrations, array $user): void {
    $eventId = (int)($_POST['event_id'] ?? $_POST['id'] ?? 0);
    $userId = (int)$user['id'];
    $ev = find($events, $eventId);

    if (!$ev) {
        done('events', 'Không tìm thấy sự kiện.', [], 'error');
    }

    if ($action === 'join_event') {
        if (registered($registrations, $eventId, $userId)) {
            done('my_events', 'Bạn đã đăng ký sự kiện này rồi.', [], 'error');
        }
        $reason = closedReason($ev, $registrations);
        if ($reason !== '') {
            done('events', 'Sự kiện không còn nhận đăng ký (' . $reason . ').', [], 'error');
        }
        $registrations[] = [
            'event_id' => $eventId,
            'user_id' => $userId,
            'attended' => false,
            'registered_at' => date('Y-m-d H:i:s'),
        ];
        saveJson('registrations.json', $registrations);
        done('my_events', 'Đăng ký tham gia thành công!');
    }

    if ($action === 'cancel_registration') {
        $deadline = (string)($ev['deadline'] ?? $ev['date'] ?? '');
        if ($deadline !== '' && date('Y-m-d') > $deadline) {
            done('my_events', 'Đã quá hạn hủy đăng ký.', [], 'error');
        }

        $foundIndex = null;
        foreach ($registrations as $idx => $r) {
            if ((int)$r['event_id'] === $eventId && (int)$r['user_id'] === $userId) {
                $foundIndex = $idx;
                break;
            }
        }
        if ($foundIndex === null) {
            done('my_events', 'Bạn chưa đăng ký sự kiện này.', [], 'error');
        }
        if (!empty($registrations[$foundIndex]['attended'])) {
            done('my_events', 'Không thể hủy vì bạn đã được điểm danh.', [], 'error');
        }

        unset($registrations[$foundIndex]);
        $registrations = array_values($registrations);
        saveJson('registrations.json', $registrations);
        done('my_events', 'Đã hủy đăng ký thành công.');
    }

    done('events', 'Thao tác không hợp lệ.', [], 'error');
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
