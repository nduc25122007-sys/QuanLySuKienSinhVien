<div class="form-icon">✦</div>
<div class="eyebrow center">CHÀO MỪNG BẠN TRỞ LẠI</div>
<h2>Đăng nhập</h2>
<p class="muted center">Đăng nhập để không bỏ lỡ hoạt động thú vị.</p>

<?php if ($message !== ''): ?>
    <div class="alert <?= $messageType === 'error' ? 'error' : 'success' ?>"><?= e($message) ?></div>
<?php endif; ?>
<?php if (!empty($errors['general'])): ?>
    <div class="alert error"><?= e($errors['general']) ?></div>
<?php endif; ?>

<form method="post" class="form-stack">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="login">
    <label>
        Email hoặc mã sinh viên
        <input
            name="account"
            value="<?= e($old['account'] ?? '') ?>"
            autocomplete="username"
            class="<?= isset($errors['account']) ? 'is-invalid' : '' ?>"
            required
        >
        <?php if (isset($errors['account'])): ?>
            <small class="field-error"><?= e($errors['account']) ?></small>
        <?php endif; ?>
    </label>
    <label>
        Mật khẩu
        <input
            type="password"
            name="password"
            autocomplete="current-password"
            class="<?= isset($errors['password']) ? 'is-invalid' : '' ?>"
            required
        >
        <?php if (isset($errors['password'])): ?>
            <small class="field-error"><?= e($errors['password']) ?></small>
        <?php endif; ?>
    </label>
    <button type="submit" class="btn primary full">Đăng nhập <span>→</span></button>
</form>
<p class="switch-auth">Chưa có tài khoản? <a href="index.php?page=register">Đăng ký ngay</a></p>
