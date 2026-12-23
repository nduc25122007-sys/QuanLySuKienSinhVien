<?php

declare(strict_types=1);

/**
 * Xử lý phân quyền và khóa/mở khóa tài khoản người dùng (chỉ dành cho Admin).
 */
function handleUserAction(string $action, array &$users, array $clubs, bool $isAdmin): void {
    if (!$isAdmin) {
        done('dashboard', 'Bạn không có quyền quản lý tài khoản.', [], 'error');
    }

    $id = (int)($_POST['id'] ?? 0);
    $target = find($users, $id);

    if (!$target || ($target['role'] ?? '') === 'admin') {
        done('users', 'Không thể thao tác với tài khoản này.', [], 'error');
    }

    if ($action === 'set_role') {
        $role = trim((string)($_POST['role'] ?? ''));
        $clubId = (int)($_POST['club_id'] ?? 0);
        if (!in_array($role, ['student', 'organizer'], true)) {
            done('users', 'Vai trò không hợp lệ.', [], 'error');
        }
        if ($role === 'organizer' && !find($clubs, $clubId)) {
            done('users', 'Hãy chọn câu lạc bộ hợp lệ cho Ban tổ chức.', [], 'error');
        }
        foreach ($users as &$u) {
            if ((int)$u['id'] === $id) {
                $u['role'] = $role;
                $u['club_id'] = $role === 'organizer' ? $clubId : 0;
                break;
            }
        }
        unset($u);
        saveJson('users.json', $users);
        done('users', 'Đã cập nhật vai trò.');
    }

    if ($action === 'toggle_user') {
        foreach ($users as &$u) {
            if ((int)$u['id'] === $id) {
                $u['locked'] = empty($u['locked']);
                break;
            }
        }
        unset($u);
        saveJson('users.json', $users);
        done('users', 'Đã cập nhật trạng thái tài khoản.');
    }

    done('users', 'Thao tác không hợp lệ.', [], 'error');
}
