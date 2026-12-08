<?php
// Forgot Password View
$actionUrl = $prefix . '/forgot-password';
$loginUrl = $prefix . '/login';
?>

<div style="max-width: 480px; margin: 1.5rem auto;">
    <div class="card" style="padding: 2.5rem 2rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📧</div>
            <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.5px;">
                Şifremi Unuttum
            </h1>
            <p style="color: var(--text-muted); font-size: 0.94rem; margin-top: 0.35rem;">
                Kayıtlı e-posta adresinizi girin; şifre sıfırlama bağlantısını Mailtrap üzerinden gönderelim.
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 0.85rem 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; font-size: 0.92rem; display: flex; align-items: center; gap: 0.5rem;">
                <span>⚠️</span>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; padding: 0.95rem 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; font-size: 0.92rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-weight: 600;">
                    <span>✅</span>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
                <?php if (!empty($previewLink)): ?>
                    <div style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px dashed #86efac; font-size: 0.85rem;">
                        <strong>Sandbox Önizleme Bağlantısı:</strong><br>
                        <a href="<?= htmlspecialchars($previewLink) ?>" style="color: #15803d; font-weight: 700; word-break: break-all;">
                            Şifre Sıfırlama Sayfasını Aç &rarr;
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars($actionUrl) ?>" method="POST">
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label for="email">Kayıtlı E-posta Adresi</label>
                <input type="email" id="email" name="email" placeholder="ornek@alumni.edu" required autofocus>
            </div>

            <button type="submit" class="btn" style="width: 100%; padding: 0.85rem; font-size: 1rem; justify-content: center;">
                📤 Sıfırlama E-postası Gönder
            </button>
        </form>

        <div style="text-align: center; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border); font-size: 0.92rem;">
            <a href="<?= htmlspecialchars($loginUrl) ?>" style="color: var(--primary); font-weight: 600; text-decoration: none;">
                &larr; Giriş Sayfasına Dön
            </a>
        </div>
    </div>
</div>
