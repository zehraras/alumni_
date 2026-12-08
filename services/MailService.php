<?php
require_once __DIR__ . '/../providers/MailProviderInterface.php';
require_once __DIR__ . '/../providers/MailtrapProvider.php';
require_once __DIR__ . '/../config/EnvLoader.php';

/**
 * Mail Service (Service Layer)
 * Orchestrates email templates and delivery via MailProviderInterface (MailtrapProvider).
 */
class MailService {
    private MailProviderInterface $provider;

    public function __construct(?MailProviderInterface $provider = null) {
        $this->provider = $provider ?? new MailtrapProvider();
    }

    public function getStatus(): array {
        return $this->provider->getStatus();
    }

    public function getConfig(): array {
        return $this->provider->getConfig();
    }

    public function saveSettings(array $settings): bool {
        return $this->provider->saveConfig($settings);
    }

    public function getOutbox(int $limit = 15): array {
        if (method_exists($this->provider, 'getOutbox')) {
            return $this->provider->getOutbox($limit);
        }
        return [];
    }

    /**
     * Send an arbitrary test email from the Admin Panel.
     */
    public function sendTestEmail(string $to, string $subject = '', string $message = ''): array {
        $subject = trim($subject) !== '' ? trim($subject) : 'Alumni System - Mailtrap Test E-postası';
        $bodyText = trim($message) !== ''
            ? trim($message)
            : 'Bu e-posta Alumni System Yönetim Paneli üzerinden Mailtrap entegrasyonunu doğrulamak için gönderilmiştir.';

        $html = $this->renderTemplate(
            'Mailtrap Bağlantı Testi Başarılı',
            '<p style="margin:0 0 14px 0;">Merhaba,</p>'
            . '<p style="margin:0 0 14px 0;">' . nl2br(htmlspecialchars($bodyText)) . '</p>'
            . '<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:12px 16px;color:#1e40af;font-size:13px;">'
            . '<strong>Zaman Damgası:</strong> ' . date('d.m.Y H:i:s') . '<br>'
            . '<strong>Mimari Akış:</strong> AdminController &rarr; MailService &rarr; MailtrapProvider'
            . '</div>'
        );

        return $this->provider->send($to, $subject, $html, $bodyText);
    }

    /**
     * Send welcome email upon new user registration.
     */
    public function sendWelcomeEmail(array $user): array {
        $to = $user['email'] ?? '';
        if (empty($to)) {
            return ['success' => false, 'message' => 'Kullanıcı e-postası bulunamadı.'];
        }

        $name = trim(($user['isim'] ?? $user['İsim'] ?? '') . ' ' . ($user['soyisim'] ?? $user['Soyisim'] ?? ''));
        $role = ucfirst($user['role'] ?? 'alumni');
        $appUrl = rtrim(EnvLoader::get('APP_URL', 'http://localhost:8000'), '/');

        $subject = 'Alumni System\'e Hoş Geldiniz, ' . ($user['isim'] ?? 'Mezun') . '!';
        $html = $this->renderTemplate(
            'Aramıza Hoş Geldiniz! 🎓',
            '<p style="margin:0 0 14px 0;">Merhaba <strong>' . htmlspecialchars($name) . '</strong>,</p>'
            . '<p style="margin:0 0 14px 0;">Alumni Yönetim ve Kariyer Platformu kaydınız başarıyla oluşturuldu. Artık mezunlar dizinine erişebilir, güncel iş ilanlarına başvurabilir ve AI Kariyer Asistanı araçlarından yararlanabilirsiniz.</p>'
            . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;margin:16px 0;font-size:14px;">'
            . '<div><strong>E-posta:</strong> ' . htmlspecialchars($to) . '</div>'
            . '<div><strong>Üyelik Rolü:</strong> ' . htmlspecialchars($role) . '</div>'
            . (!empty($user['bolum']) ? '<div><strong>Bölüm:</strong> ' . htmlspecialchars($user['bolum']) . '</div>' : '')
            . '</div>'
            . '<p style="margin:20px 0 0 0;"><a href="' . htmlspecialchars($appUrl . '/profile') . '" style="display:inline-block;background:#2563eb;color:#ffffff;padding:10px 20px;border-radius:6px;text-decoration:none;font-weight:600;">Profilime Git &rarr;</a></p>'
        );

        $text = "Merhaba {$name},\n\nAlumni System kaydınız başarıyla oluşturuldu.\nRolünüz: {$role}\nProfil: {$appUrl}/profile\n";

        return $this->provider->send($to, $subject, $html, $text);
    }

    /**
     * Send password reset email with secure token URL.
     */
    public function sendPasswordResetEmail(array $user, string $resetUrl, string $token): array {
        $to = $user['email'] ?? '';
        if (empty($to)) {
            return ['success' => false, 'message' => 'Kullanıcı e-postası bulunamadı.'];
        }

        $name = trim(($user['isim'] ?? $user['İsim'] ?? '') . ' ' . ($user['soyisim'] ?? $user['Soyisim'] ?? ''));
        $subject = 'Alumni System - Şifre Sıfırlama Talebi';

        $html = $this->renderTemplate(
            'Şifre Sıfırlama Talebi 🔐',
            '<p style="margin:0 0 14px 0;">Merhaba <strong>' . htmlspecialchars($name) . '</strong>,</p>'
            . '<p style="margin:0 0 14px 0;">Hesabınız için bir şifre sıfırlama talebi aldık. Yeni şifrenizi belirlemek için aşağıdaki bağlantıya tıklayabilirsiniz (1 saat geçerlidir):</p>'
            . '<p style="margin:20px 0;"><a href="' . htmlspecialchars($resetUrl) . '" style="display:inline-block;background:#2563eb;color:#ffffff;padding:11px 22px;border-radius:6px;text-decoration:none;font-weight:600;">Şifremi Sıfırla &rarr;</a></p>'
            . '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;font-size:12px;color:#475569;word-break:break-all;">'
            . '<strong>Doğrudan Bağlantı:</strong><br>' . htmlspecialchars($resetUrl) . '<br><br>'
            . '<strong>Sıfırlama Token:</strong> <code>' . htmlspecialchars($token) . '</code>'
            . '</div>'
            . '<p style="margin:14px 0 0 0;font-size:13px;color:#64748b;">Bu talebi siz oluşturmadıysanız bu e-postayı güvenle görmezden gelebilirsiniz.</p>'
        );

        $text = "Merhaba {$name},\n\nŞifrenizi sıfırlamak için bağlantıyı açın:\n{$resetUrl}\n\nToken: {$token}\n";

        return $this->provider->send($to, $subject, $html, $text);
    }

    /**
     * Shared HTML email layout wrapper.
     */
    private function renderTemplate(string $heading, string $innerHtml): string {
        return '<!DOCTYPE html><html lang="tr"><body style="margin:0;padding:24px;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Arial,sans-serif;color:#0f172a;">'
            . '<div style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">'
            . '<div style="background:#1e3a8a;color:#ffffff;padding:20px 24px;font-size:18px;font-weight:700;">🎓 AlumniSystem</div>'
            . '<div style="padding:24px;line-height:1.6;">'
            . '<h2 style="margin:0 0 16px 0;font-size:20px;color:#0f172a;">' . htmlspecialchars($heading) . '</h2>'
            . $innerHtml
            . '</div>'
            . '<div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 24px;font-size:12px;color:#64748b;text-align:center;">'
            . 'Alumni Management System &bull; Automated Mail Service (Mailtrap)'
            . '</div></div></body></html>';
    }
}
