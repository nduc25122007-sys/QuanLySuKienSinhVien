<?php

declare(strict_types=1);

function handleAttendanceAction(
    PDO $pdo,
    array $events,
    callable $own
): void {
    $eventId = (int)($_POST['id'] ?? 0);
    $ev = find($events, $eventId);

    if (!$ev || !$own($ev)) {
        done('dashboard', 'Bạn không có quyền điểm danh sự kiện này.', [], 'error');
    }

    $checkedBy = (int)($_SESSION['user_id'] ?? 0);

    if ($checkedBy <= 0) {
        done('dashboard', 'Không xác định được người điểm danh.', [], 'error');
    }

    $attendedInput = isset($_POST['attended']) && is_array($_POST['attended'])
        ? $_POST['attended']
        : [];

    $removeUserId = (int)($_POST['remove'] ?? 0);
    $removed = false;

    try {
        $pdo->beginTransaction();

        // Khóa các bản đăng ký đang hoạt động của sự kiện.
        $stmt = $pdo->prepare(
            "SELECT user_id
             FROM registrations
             WHERE event_id = ? AND status = 'registered'
             FOR UPDATE"
        );

        $stmt->execute([$eventId]);
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Chuẩn bị câu lệnh cập nhật điểm danh.
        $stmt = $pdo->prepare(
            "UPDATE registrations
             SET attended_at = CASE
                    WHEN ? = 1 THEN COALESCE(attended_at, NOW())
                    ELSE NULL
                 END,
                 checked_by = CASE
                    WHEN ? = 1 THEN ?
                    ELSE NULL
                 END
             WHERE event_id = ?
             AND user_id = ?
             AND status = 'registered'"
        );

        foreach ($userIds as $userId) {
            $attended = isset($attendedInput[(string)$userId]) ? 1 : 0;

            $stmt->execute([
                $attended,
                $attended,
                $checkedBy,
                $eventId,
                $userId
            ]);
        }

        // Hủy đăng ký của người bị loại khỏi sự kiện.
        if ($removeUserId > 0) {
            $stmt = $pdo->prepare(
                "UPDATE registrations
                 SET status = 'cancelled',
                     cancelled_at = NOW(),
                     attended_at = NULL,
                     checked_by = NULL
                 WHERE event_id = ?
                 AND user_id = ?
                 AND status = 'registered'"
            );

            $stmt->execute([$eventId, $removeUserId]);

            $removed = $stmt->rowCount() > 0;
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        done(
            'attendance',
            'Không thể lưu điểm danh. Dữ liệu đã được hoàn tác.',
            ['event_id' => $eventId],
            'error'
        );
    }

    if ($removeUserId > 0) {
        done(
            'attendance',
            $removed
                ? 'Đã hủy đăng ký của người tham gia.'
                : 'Không tìm thấy người tham gia để xóa.',
            ['event_id' => $eventId],
            $removed ? 'success' : 'error'
        );
    }

    done('attendance', 'Đã lưu điểm danh.', ['event_id' => $eventId]);
}