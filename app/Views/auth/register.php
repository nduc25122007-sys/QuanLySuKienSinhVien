<div class="form-icon">＋</div>
<div class="eyebrow center">BẮT ĐẦU KẾT NỐI</div>
<h2>Tạo tài khoản</h2>
<p class="muted center">Tham gia cộng đồng sinh viên ngay hôm nay.</p>

<?php if (!empty($errors['general'])): ?>
    <div class="alert error"><?= e($errors['general']) ?></div>
<?php endif; ?>

<form method="post" class="form-stack">
    <?= csrfField() ?>
    <input type="hidden" name="action" value="register_account">
    <label>
        Họ và tên
        <input
            name="name"
            value="<?= e($old['name'] ?? '') ?>"
            placeholder="Nguyễn Văn A"
            class="<?= isset($errors['name']) ? 'is-invalid' : '' ?>"
            required
        >
        <?php if (isset($errors['name'])): ?>
            <small class="field-error"><?= e($errors['name']) ?></small>
        <?php endif; ?>
    </label>
    <label>
        Mã sinh viên
        <input
            name="student_id"
            value="<?= e($old['student_id'] ?? '') ?>"
            placeholder="225000000"
            class="<?= isset($errors['student_id']) ? 'is-invalid' : '' ?>"
            required
        >
        <?php if (isset($errors['student_id'])): ?>
            <small class="field-error"><?= e($errors['student_id']) ?></small>
        <?php endif; ?>
    </label>
    <label>
        Email
        <input
            type="email"
            name="email"
            value="<?= e($old['email'] ?? '') ?>"
            placeholder="ban@email.com"
            class="<?= isset($errors['email']) ? 'is-invalid' : '' ?>"
            required
        >
        <?php if (isset($errors['email'])): ?>
            <small class="field-error"><?= e($errors['email']) ?></small>
        <?php endif; ?>
    </label>
    <div class="two-fields">
        <label>
            Mật khẩu
            <input
                type="password"
                name="password"
                placeholder="••••••••"
                autocomplete="new-password"
                class="<?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                required
            >
            <?php if (isset($errors['password'])): ?>
                <small class="field-error"><?= e($errors['password']) ?></small>
            <?php endif; ?>
        </label>
        <label>
            Nhập lại
            <input
                type="password"
                name="confirm_password"
                placeholder="••••••••"
                autocomplete="new-password"
                class="<?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                required
            >
            <?php if (isset($errors['confirm_password'])): ?>
                <small class="field-error"><?= e($errors['confirm_password']) ?></small>
            <?php endif; ?>
        </label>
    </div>
    <button type="submit" class="btn primary full">Tạo tài khoản <span>→</span></button>
</form>
<p class="switch-auth">Đã có tài khoản? <a href="index.php?page=login">Đăng nhập</a></p>
