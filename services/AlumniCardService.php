<?php
require_once __DIR__ . '/../providers/WeatherProvider.php';
require_once __DIR__ . '/../providers/QrCodeProvider.php';
require_once __DIR__ . '/../config/EnvLoader.php';

/**
 * Alumni Card Service (Service Layer)
 * Combines QrCodeProvider and WeatherProvider to build a verifiable Digital Alumni ID Card.
 */
class AlumniCardService {
    private WeatherProvider $weatherProvider;
    private QrCodeProvider $qrProvider;

    public function __construct(?WeatherProvider $weatherProvider = null, ?QrCodeProvider $qrProvider = null) {
        $this->weatherProvider = $weatherProvider ?? new WeatherProvider();
        $this->qrProvider = $qrProvider ?? new QrCodeProvider();
    }

    /**
     * Build Digital Alumni Card payload (QR URL + verification code + live city weather).
     */
    public function buildCard(array $user, string $prefix = ''): array {
        $userId = (int)($user['id'] ?? 0);
        $fullName = trim(($user['İsim'] ?? $user['isim'] ?? '') . ' ' . ($user['Soyisim'] ?? $user['soyisim'] ?? ''));
        $city = trim((string)($user['Şehir'] ?? $user['sehir'] ?? 'İstanbul'));
        if ($city === '') {
            $city = 'İstanbul';
        }

        $appUrl = rtrim(EnvLoader::get('APP_URL', 'http://localhost:8000'), '/');
        $verifyUrl = $appUrl . $prefix . '/users/' . $userId;
        $cardCode = sprintf('ALU-%04d-%s', $userId, strtoupper(substr(md5($verifyUrl . $fullName), 0, 6)));

        $qrImageUrl = $this->qrProvider->getQrImageUrl($verifyUrl, 160);
        $weather = $this->weatherProvider->getCityWeather($city);

        return [
            'user_id' => $userId,
            'full_name' => $fullName,
            'role' => $user['role'] ?? 'alumni',
            'department' => $user['Bölüm'] ?? $user['bolum'] ?? 'Belirtilmedi',
            'graduation_year' => $user['MezuniyetYılı'] ?? $user['mezuniyet_yili'] ?? '—',
            'position' => $user['Pozisyon'] ?? $user['pozisyon'] ?? 'Mezun Üye',
            'city' => $city,
            'card_code' => $cardCode,
            'verify_url' => $verifyUrl,
            'qr_image_url' => $qrImageUrl,
            'qr_provider' => $this->qrProvider->getProviderInfo(),
            'weather' => $weather,
        ];
    }
}
