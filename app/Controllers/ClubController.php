<?php

declare(strict_types=1);

/**
 * Xử lý quản lý câu lạc bộ (chỉ dành cho Admin).
 *
 * @return array{errors: array<string,string>, old: array<string,mixed>, page: string}
 */
function handleClubAction(string $action, array &$clubs, array $events, bool $isAdmin): array {
    if (!$isAdmin) {
        done('dashboard', 'Bạn không có quyền quản lý câu lạc bộ.', [], 'error');
    }

    $id = (int)($_POST['id'] ?? 0);
    $existing = $id > 0 ? find($clubs, $id) : null;

    if ($action === 'save_club') {
        $name = trim((string)($_POST['name'] ?? ''));
        $leader = trim((string)($_POST['leader'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        $old = [
            'id' => $existing ? $id : 0,
            'name' => $name,
            'leader' => $leader,
            'description' => $description,
        ];
        $errors = [];

        $nameLen = mb_strlen($name, 'UTF-8');
        if ($name === '') {
            $errors['name'] = 'Vui lòng nhập tên câu lạc bộ.';
        } elseif ($nameLen < 2 || $nameLen > 100) {
            $errors['name'] = 'Tên câu lạc bộ phải từ 2 đến 100 ký tự.';
        }

        $leaderLen = mb_strlen($leader, 'UTF-8');
        if ($leader === '') {
            $errors['leader'] = 'Vui lòng nhập tên chủ nhiệm.';
        } elseif ($leaderLen < 2 || $leaderLen > 100) {
            $errors['leader'] = 'Tên chủ nhiệm phải từ 2 đến 100 ký tự.';
        }

        if (mb_strlen($description, 'UTF-8') > 500) {
            $errors['description'] = 'Mô tả không được vượt quá 500 ký tự.';
        }

        if (!$errors) {
            $item = [
                'id' => $existing ? $id : nextId($clubs, 1),
                'name' => $name,
                'leader' => $leader,
                'description' => $description,
            ];
            if ($existing) {
                $clubs = array_map(
                    fn(array $c): array => (int)$c['id'] === $id ? $item : $c,
                    $clubs
                );
            } else {
                $clubs[] = $item;
            }
            saveJson('clubs.json', $clubs);
            done('clubs', $existing ? 'Đã cập nhật câu lạc bộ.' : 'Đã thêm câu lạc bộ mới.');
        }

        return ['errors' => $errors, 'old' => $old, 'page' => 'clubs'];
    }

    if ($action === 'delete_club') {
        if (!$existing) {
            done('clubs', 'Không tìm thấy câu lạc bộ.', [], 'error');
        }
        foreach ($events as $ev) {
            if ((int)($ev['club_id'] ?? 0) === $id) {
                done('clubs', 'Không thể xóa: câu lạc bộ đang có sự kiện.', [], 'error');
            }
        }
        $clubs = array_values(array_filter($clubs, fn(array $c): bool => (int)$c['id'] !== $id));
        saveJson('clubs.json', $clubs);
        done('clubs', 'Đã xóa câu lạc bộ.');
    }

    done('clubs', 'Thao tác không hợp lệ.', [], 'error');
}
