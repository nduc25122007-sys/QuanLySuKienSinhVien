<?php

declare(strict_types=1);

/**
 * Xử lý lưu điểm danh và xóa người tham gia khỏi sự kiện (Admin / Ban tổ chức).
 */
function handleAttendanceAction(array $events, array &$registrations, callable $own): void {
    $eventId = (int)($_POST['id'] ?? 0);
    $ev = find($events, $eventId);

    if (!$ev || !$own($ev)) {
        done('dashboard', 'Bạn không có quyền điểm danh sự kiện này.', [], 'error');
    }

    $attendedInput = isset($_POST['attended']) && is_array($_POST['attended']) ? $_POST['attended'] : [];
    $removeUserId = (int)($_POST['remove'] ?? 0);

    foreach ($registrations as &$r) {
        if ((int)$r['event_id'] === $eventId) {
            $uid = (string)$r['user_id'];
            $r['attended'] = isset($attendedInput[$uid]);
        }
    }
    unset($r);

    $removed = false;
    if ($removeUserId > 0) {
        $before = count($registrations);
        $registrations = array_values(array_filter(
            $registrations,
            fn(array $r): bool => !((int)$r['event_id'] === $eventId && (int)$r['user_id'] === $removeUserId)
        ));
        $removed = count($registrations) < $before;
    }

    saveJson('registrations.json', $registrations);

    if ($removeUserId > 0) {
        done(
            'attendance',
            $removed ? 'Đã xóa người tham gia.' : 'Không tìm thấy người tham gia để xóa.',
            ['event_id' => $eventId],
            $removed ? 'success' : 'error'
        );
    }

    done('attendance', 'Đã lưu điểm danh.', ['event_id' => $eventId]);
}
