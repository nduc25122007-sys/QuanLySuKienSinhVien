<?php

declare(strict_types=1);

function handleAuthAction(string $action, PDO $pdo): array {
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
            'email' => $email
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
        } elseif (
            mb_strlen($email, 'UTF-8') > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $errors['email'] = 'Email chưa đúng định dạng.';
        }

        if ($password === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Mật khẩu không được vượt quá 72 byte.';
        }

        if ($confirm === '') {
            $errors['confirm_password'] = 'Vui lòng nhập lại mật khẩu.';
        } elseif ($password !== $confirm) {
            $errors['confirm_password'] = 'Mật khẩu xác nhận không khớp.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare(
                'SELECT email, student_code
                 FROM users
                 WHERE email = ? OR student_code = ?'
            );

            $stmt->execute([$email, $studentId]);
            $existing = $stmt->fetchAll();

            foreach ($existing as $u) {
                if (strtolower($u['email']) === $email) {
                    $errors['email'] = 'Email này đã được sử dụng.';
                }

                if (strtolower($u['student_code']) === strtolower($studentId)) {
                    $errors['student_id'] = 'Mã sinh viên này đã được sử dụng.';
                }
            }
        }

        if (!$errors) {
            $stmt = $pdo->prepare(
                'INSERT INTO users
                 (full_name, student_code, email, password_hash, role)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $studentId,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                'member'
            ]);

            done('login', 'Tạo tài khoản thành công. Mời bạn đăng nhập.');
        }

        return [
            'errors' => $errors,
            'old' => $old,
            'page' => 'register'
        ];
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
            $stmt = $pdo->prepare(
                'SELECT id, full_name, student_code, email,
                        password_hash, role, club_id, is_locked
                 FROM users
                 WHERE email = ? OR student_code = ?
                 LIMIT 1'
            );

            $stmt->execute([$account, $account]);
            $found = $stmt->fetch();

            if (
                $found
                && password_verify($password, $found['password_hash'])
            ) {
                if ($found['is_locked']) {
                    $errors['general'] = 'Tài khoản đã bị khóa.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user'] = [
                        'id' => (int)$found['id'],
                        'name' => $found['full_name'],
                        'student_id' => $found['student_code'],
                        'email' => $found['email'],
                        'role' => $found['role'],
                        'club_id' => (int)($found['club_id'] ?? 0)
                    ];

                    $target = in_array(
                        $found['role'],
                        ['admin', 'organizer'],
                        true
                    ) ? 'dashboard' : 'events';

                    go($target);
                }
            } else {
                $errors['general'] = 'Tài khoản hoặc mật khẩu chưa chính xác.';
            }
        }

        return [
            'errors' => $errors,
            'old' => $old,
            'page' => 'login'
        ];
    }

    return [
        'errors' => $errors,
        'old' => $old,
        'page' => 'login'
    ];
}