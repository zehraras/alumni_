<?php
// Reset Password View
$actionUrl = $prefix . '/reset-password';
$forgotUrl = $prefix . '/forgot-password';
$loginUrl = $prefix . '/login';
?>

<div style="max-width: 480px; margin: 1.5rem auto;">
    <div class="card" style="padding: 2.5rem 2rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🔑</div>
            <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Yeni Şifre Belirle
            </h1>
            <?php if (!empty($validUser)): ?>
                <p style="color: var(--text-muted); font-size: 0.94rem; margin-top: 0.35rem;">
                    <strong><?= htmlspecialchars($validUser['email'] ?? '') ?></strong> hesabı için yeni şifrenizi oluşturun.
                </p>
            <?php endif; ?>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 0.85rem 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; font-size: 0.92rem; display: flex; align-items: center; gap: 0.5rem;">
                <span>⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (empty($validUser)): ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 1.25rem; border-radius: var(--radius-md); text-align: center;">
                <p style="margin-bottom: 1rem; font-size: 0.95rem;">
                    Bu şifre sıfırlama bağlantısı geçersiz veya süresi dolmuş.
                </p>
                <a href="<?= htmlspecialchars($forgotUrl) ?>" class="btn" style="font-size: 0.9rem;">
                    Yeni Sıfırlama Bağlantısı İste &rarr;
                </a>
            </div>
        <?php else: ?>
            <form action="<?= htmlspecialchars($actionUrl) ?>" method="POST">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                <div class="form-group">
                    <label for="password">Yeni Şifre <span style="color: var(--danger);">*</span></label>
                    <input type="password" id="password" name="password" placeholder="En az 6 karakter" required minlength="6" autofocus>
                </div>

                <div class="form-group" style="margin-bottom: 1.75rem;">
                    <label for="password_confirm">Yeni Şifre Tekrarı <span style="color: var(--danger);">*</span></label>
                    <input type="password" id="password_confirm" name="password_confirm" placeholder="Şifrenizi tekrar giriniz" required minlength="6">
                </div>

                <button type="submit" class="btn" style="width: 100%; padding: 0.85rem; font-size: 1rem; justify-content: center;">
                    💾 Şifremi Güncelle
                </button>
            </form>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border); font-size: 0.92rem;">
            <a href="<?= htmlspecialchars($loginUrl) ?>" style="color: var(--primary); font-weight: 600; text-decoration: none;">
                &larr; Giriş Sayfasına Dön
            </a>
        </div>
    </div>
</div>
