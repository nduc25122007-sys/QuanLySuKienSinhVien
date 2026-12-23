<?php

declare(strict_types=1);

/**
 * Xử lý các thao tác xác thực: đăng ký tài khoản, đăng nhập và đăng xuất.
 *
 * @return array{errors: array<string,string>, old: array<string,string>, page: string}
 */
function handleAuthAction(string $action, array &$users): array {
    $errors = [];
    $old = [];

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }

    if ($action === 'register_account') {
        $name = trim((string)($_POST['name'] ?? ''));
        $studentId = trim((string)($_POST['student_id'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $old = [
            'name' => $name,
            'student_id' => $studentId,
            'email' => $email,
        ];

        $nameLen = mb_strlen($name, 'UTF-8');
        if ($name === '') {
            $errors['name'] = 'Vui lòng nhập họ và tên.';
        } elseif ($nameLen < 2 || $nameLen > 100) {
            $errors['name'] = 'Họ và tên phải từ 2 đến 100 ký tự.';
        }

        if ($studentId === '') {
            $errors['student_id'] = 'Vui lòng nhập mã sinh viên.';
        } elseif (!preg_match('/^[A-Za-z0-9_-]{3,20}$/', $studentId)) {
            $errors['student_id'] = 'Mã sinh viên dài 3–20 ký tự, chỉ gồm chữ, số, dấu _ hoặc -.';
        }

        if ($email === '') {
            $errors['email'] = 'Vui lòng nhập email.';
        } elseif (mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email chưa đúng định dạng.';
        }

        if ($password === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif (strlen($password) > 128) {
            $errors['password'] = 'Mật khẩu không được vượt quá 128 ký tự.';
        }

        if ($confirm === '') {
            $errors['confirm_password'] = 'Vui lòng nhập lại mật khẩu.';
        } elseif ($password !== $confirm) {
            $errors['confirm_password'] = 'Mật khẩu xác nhận không khớp.';
        }

        if (!$errors) {
            foreach ($users as $u) {
                if (strtolower((string)$u['email']) === $email) {
                    $errors['email'] = 'Email này đã được sử dụng.';
                }
                if (strtolower((string)$u['student_id']) === strtolower($studentId)) {
                    $errors['student_id'] = 'Mã sinh viên này đã được sử dụng.';
                }
            }
        }

        if (!$errors) {
            $users[] = [
                'id' => nextId($users, 1),
                'name' => $name,
                'student_id' => $studentId,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'student',
                'club_id' => 0,
            ];
            saveJson('users.json', $users);
            done('login', 'Tạo tài khoản thành công. Mời bạn đăng nhập.');
        }

        return ['errors' => $errors, 'old' => $old, 'page' => 'register'];
    }

    if ($action === 'login') {
        $account = trim((string)($_POST['account'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $old = ['account' => $account];

        if ($account === '') {
            $errors['account'] = 'Vui lòng nhập email hoặc mã sinh viên.';
        }
        if ($password === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        }

        if (!$errors) {
            $found = null;
            foreach ($users as $u) {
                if (
                    strtolower((string)$u['email']) === strtolower($account)
                    || strtolower((string)$u['student_id']) === strtolower($account)
                ) {
                    if (password_verify($password, (string)$u['password'])) {
                        $found = $u;
                    }
                    break;
                }
            }

            if ($found && !empty($found['locked'])) {
                $errors['general'] = 'Tài khoản đã bị khóa.';
            } elseif ($found) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$found['id'],
                    'name' => (string)$found['name'],
                    'student_id' => (string)$found['student_id'],
                    'email' => (string)$found['email'],
                    'role' => (string)$found['role'],
                    'club_id' => (int)($found['club_id'] ?? 0),
                ];
                $target = in_array($found['role'], ['admin', 'organizer'], true) ? 'dashboard' : 'events';
                go($target);
            } else {
                $errors['general'] = 'Tài khoản hoặc mật khẩu chưa chính xác.';
            }
        }

        return ['errors' => $errors, 'old' => $old, 'page' => 'login'];
    }

    return ['errors' => $errors, 'old' => $old, 'page' => 'login'];
}
