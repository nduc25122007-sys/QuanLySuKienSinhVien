<?php

declare(strict_types=1);

function handleUserAction(
    string $action,
    PDO $pdo,
    bool $isAdmin
): void {
    if (!$isAdmin) {
        done('dashboard', 'Bạn không có quyền quản lý tài khoản.', [], 'error');
    }

    $id = (int)($_POST['id'] ?? 0);

    $stmt = $pdo->prepare(
        'SELECT id, role FROM users WHERE id = ?'
    );
    $stmt->execute([$id]);
    $target = $stmt->fetch();

    if (!$target || $target['role'] === 'admin') {
        done('users', 'Không thể thao tác với tài khoản này.', [], 'error');
    }

    if ($action === 'set_role') {
        $role = trim((string)($_POST['role'] ?? ''));
        $clubId = (int)($_POST['club_id'] ?? 0);

        if (!in_array($role, ['student', 'member', 'organizer'], true)) {
            done('users', 'Vai trò không hợp lệ.', [], 'error');
        }

        // Chuyển vai trò từ giao diện cũ sang database.
        if ($role === 'student') {
            $role = 'member';
        }

        if ($role === 'organizer') {
            $stmt = $pdo->prepare(
                'SELECT id FROM clubs WHERE id = ?'
            );
            $stmt->execute([$clubId]);

            if (!$stmt->fetch()) {
                done(
                    'users',
                    'Hãy chọn câu lạc bộ hợp lệ cho Ban tổ chức.',
                    [],
                    'error'
                );
            }
        } else {
            $clubId = null;
        }

        $stmt = $pdo->prepare(
            'UPDATE users
             SET role = ?, club_id = ?
             WHERE id = ? AND role <> ?'
        );

        $stmt->execute([
            $role,
            $clubId,
            $id,
            'admin'
        ]);

        done('users', 'Đã cập nhật vai trò.');
    }

    if ($action === 'toggle_user') {
        $stmt = $pdo->prepare(
            'UPDATE users
             SET is_locked = 1 - is_locked
             WHERE id = ? AND role <> ?'
        );

        $stmt->execute([$id, 'admin']);

        done('users', 'Đã cập nhật trạng thái tài khoản.');
    }

    done('users', 'Thao tác không hợp lệ.', [], 'error');
}