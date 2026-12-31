<?php

declare(strict_types=1);

function handleClubAction(
    string $action,
    PDO $pdo,
    bool $isAdmin
): array {
    if (!$isAdmin) {
        done('dashboard', 'Bạn không có quyền quản lý câu lạc bộ.', [], 'error');
    }

    $id = (int)($_POST['id'] ?? 0);

    $existing = null;

    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT id FROM clubs WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch();
    }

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

        if ($id > 0 && !$existing) {
            done('clubs', 'Không tìm thấy câu lạc bộ.', [], 'error');
        }

        if (!$errors) {
            try {
                if ($existing) {
                    $stmt = $pdo->prepare(
                        'UPDATE clubs
                         SET name = ?, leader = ?, description = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $name,
                        $leader,
                        $description,
                        $id
                    ]);

                    done('clubs', 'Đã cập nhật câu lạc bộ.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO clubs (name, leader, description)
                         VALUES (?, ?, ?)'
                    );

                    $stmt->execute([
                        $name,
                        $leader,
                        $description
                    ]);

                    done('clubs', 'Đã thêm câu lạc bộ mới.');
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['name'] = 'Tên câu lạc bộ đã tồn tại.';
                } else {
                    throw $e;
                }
            }
        }

        return [
            'errors' => $errors,
            'old' => $old,
            'page' => 'clubs'
        ];
    }

    if ($action === 'delete_club') {
        if (!$existing) {
            done('clubs', 'Không tìm thấy câu lạc bộ.', [], 'error');
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM events WHERE club_id = ?'
        );

        $stmt->execute([$id]);

        if ((int)$stmt->fetchColumn() > 0) {
            done(
                'clubs',
                'Không thể xóa: câu lạc bộ đang có sự kiện.',
                [],
                'error'
            );
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM users WHERE club_id = ?'
        );

        $stmt->execute([$id]);

        if ((int)$stmt->fetchColumn() > 0) {
            done(
                'clubs',
                'Không thể xóa: câu lạc bộ vẫn còn thành viên.',
                [],
                'error'
            );
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM announcements WHERE club_id = ?'
        );

        $stmt->execute([$id]);

        if ((int)$stmt->fetchColumn() > 0) {
            done(
                'clubs',
                'Không thể xóa: câu lạc bộ vẫn còn thông báo.',
                [],
                'error'
            );
        }

        try {
            $stmt = $pdo->prepare(
                'DELETE FROM clubs WHERE id = ?'
            );

            $stmt->execute([$id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                done(
                    'clubs',
                    'Không thể xóa câu lạc bộ vì vẫn còn dữ liệu liên quan.',
                    [],
                    'error'
                );
            }

            throw $e;
        }

        done('clubs', 'Đã xóa câu lạc bộ.');
    }

    done('clubs', 'Thao tác không hợp lệ.', [], 'error');
}