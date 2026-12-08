<?php
require_once __DIR__ . '/MailProviderInterface.php';
require_once __DIR__ . '/../config/EnvLoader.php';

/**
 * Mailtrap Provider (Provider Layer)
 * Delivers emails via Mailtrap Sandbox HTTP API or Mailtrap SMTP (STARTTLS + AUTH LOGIN),
 * with an automatic local sandbox outbox fallback when credentials are not yet configured.
 */
class MailtrapProvider implements MailProviderInterface {
    private string $settingsFile;
    private string $outboxFile;
    private string $logFile;

    public function __construct() {
        $this->settingsFile = __DIR__ . '/../data/mail_settings.json';
        $this->outboxFile = __DIR__ . '/../data/mail_outbox.json';
        $this->logFile = __DIR__ . '/../logs/mail.logs';
    }

    /**
     * Load merged config: runtime Admin Panel settings override .env defaults.
     */
    public function getConfig(): array {
        $config = [
            'driver' => EnvLoader::get('MAIL_DRIVER', 'mailtrap'),
            'host' => EnvLoader::get('MAIL_HOST', 'sandbox.smtp.mailtrap.io'),
            'port' => (int)EnvLoader::get('MAIL_PORT', '2525'),
            'username' => EnvLoader::get('MAIL_USERNAME', ''),
            'password' => EnvLoader::get('MAIL_PASSWORD', ''),
            'encryption' => EnvLoader::get('MAIL_ENCRYPTION', 'tls'),
            'from_address' => EnvLoader::get('MAIL_FROM_ADDRESS', 'noreply@alumni.edu'),
            'from_name' => EnvLoader::get('MAIL_FROM_NAME', 'Alumni System'),
            'api_token' => EnvLoader::get('MAILTRAP_API_TOKEN', ''),
            'inbox_id' => EnvLoader::get('MAILTRAP_INBOX_ID', ''),
        ];

        if (file_exists($this->settingsFile)) {
            $runtime = json_decode(file_get_contents($this->settingsFile), true);
            if (is_array($runtime)) {
                foreach ($runtime as $key => $value) {
                    if ($value !== '' && $value !== null) {
                        $config[$key] = $key === 'port' ? (int)$value : $value;
                    }
                }
            }
        }

        return $config;
    }

    /**
     * Persist Mailtrap configuration from Admin Panel without overwriting existing secrets with blanks.
     */
    public function saveConfig(array $settings): bool {
        $current = [];
        if (file_exists($this->settingsFile)) {
            $decoded = json_decode(file_get_contents($this->settingsFile), true);
            if (is_array($decoded)) {
                $current = $decoded;
            }
        }

        $allowed = ['host', 'port', 'username', 'password', 'encryption', 'from_address', 'from_name', 'api_token', 'inbox_id'];
        foreach ($allowed as $field) {
            if (!array_key_exists($field, $settings)) {
                continue;
            }
            $val = trim((string)$settings[$field]);
            // Keep existing password/token if left blank during form update
            if (in_array($field, ['password', 'api_token'], true) && $val === '' && !empty($current[$field])) {
                continue;
            }
            $current[$field] = $field === 'port' ? (int)$val : $val;
        }

        $dir = dirname($this->settingsFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        return file_put_contents($this->settingsFile, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
    }

    /**
     * Check whether real Mailtrap SMTP or Sandbox API credentials are configured.
     */
    public function isLiveConfigured(?array $config = null): bool {
        $cfg = $config ?? $this->getConfig();
        $hasApi = !empty($cfg['api_token']) && !empty($cfg['inbox_id']);
        $hasSmtp = !empty($cfg['username'])
            && !empty($cfg['password'])
            && $cfg['username'] !== 'your_mailtrap_username'
            && $cfg['password'] !== 'your_mailtrap_password';

        return $hasApi || $hasSmtp;
    }

    public function getStatus(): array {
        $cfg = $this->getConfig();
        $hasApi = !empty($cfg['api_token']) && !empty($cfg['inbox_id']);
        $hasSmtp = !empty($cfg['username'])
            && !empty($cfg['password'])
            && $cfg['username'] !== 'your_mailtrap_username'
            && $cfg['password'] !== 'your_mailtrap_password';

        $mode = 'sandbox_fallback';
        if ($hasApi) {
            $mode = 'mailtrap_api';
        } elseif ($hasSmtp) {
            $mode = 'mailtrap_smtp';
        }

        return [
            'provider' => 'Mailtrap',
            'configured' => ($hasApi || $hasSmtp),
            'mode' => $mode,
            'host' => $cfg['host'],
            'port' => $cfg['port'],
            'from_address' => $cfg['from_address'],
            'from_name' => $cfg['from_name'],
            'has_smtp_credentials' => $hasSmtp,
            'has_api_credentials' => $hasApi,
        ];
    }

    /**
     * Send an email via Mailtrap Sandbox API, Mailtrap SMTP, or local sandbox fallback.
     */
    public function send(string $to, string $subject, string $htmlBody, string $textBody = ''): array {
        $cfg = $this->getConfig();
        $to = trim($to);
        $plainText = $textBody !== '' ? $textBody : trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody)));

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'mode' => 'validation_error',
                'message' => 'Geçersiz alıcı e-posta adresi: ' . $to,
            ];
        }

        $result = [
            'success' => false,
            'mode' => 'sandbox_fallback',
            'provider' => 'Mailtrap',
            'message' => '',
            'error' => null,
        ];

        // 1. Prefer Mailtrap Sandbox HTTP API if token + inbox_id are set
        if (!empty($cfg['api_token']) && !empty($cfg['inbox_id'])) {
            $apiResult = $this->sendViaHttpApi($cfg, $to, $subject, $htmlBody, $plainText);
            if ($apiResult['success']) {
                $result = $apiResult;
            } else {
                $result['error'] = $apiResult['error'];
            }
        }

        // 2. Otherwise try Mailtrap SMTP if username + password are configured
        if (!$result['success'] && !empty($cfg['username']) && !empty($cfg['password'])
            && $cfg['username'] !== 'your_mailtrap_username'
            && $cfg['password'] !== 'your_mailtrap_password') {
            $smtpResult = $this->sendViaSmtp($cfg, $to, $subject, $htmlBody, $plainText);
            if ($smtpResult['success']) {
                $result = $smtpResult;
            } else {
                $result['error'] = $smtpResult['error'];
            }
        }

        // 3. Fallback: log & store locally in Sandbox Outbox if live credentials missing or unreachable
        if (!$result['success']) {
            $reason = $result['error']
                ? 'Mailtrap bağlantısı başarısız olduğu için yerel Sandbox Outbox kaydına düşüldü: ' . $result['error']
                : 'Mailtrap kimlik bilgileri henüz girilmediği için e-posta yerel Sandbox Outbox içine kaydedildi.';

            $result = [
                'success' => true,
                'live_delivered' => false,
                'mode' => 'sandbox_fallback',
                'provider' => 'Mailtrap (Local Sandbox Outbox)',
                'message' => $reason,
                'error' => $result['error'],
            ];
        } else {
            $result['live_delivered'] = true;
        }

        $this->recordOutbox($to, $subject, $htmlBody, $plainText, $cfg, $result);
        $this->appendLog($to, $subject, $result);

        return $result;
    }

    /**
     * Send email using Mailtrap Sandbox HTTP API.
     */
    private function sendViaHttpApi(array $cfg, string $to, string $subject, string $htmlBody, string $textBody): array {
        if (!function_exists('curl_init')) {
            return ['success' => false, 'error' => 'cURL extension is not enabled'];
        }

        $url = 'https://sandbox.api.mailtrap.io/api/send/' . urlencode((string)$cfg['inbox_id']);
        $payload = json_encode([
            'from' => [
                'email' => $cfg['from_address'],
                'name' => $cfg['from_name'],
            ],
            'to' => [
                ['email' => $to],
            ],
            'subject' => $subject,
            'text' => $textBody,
            'html' => $htmlBody,
            'category' => 'Alumni System',
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $cfg['api_token'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['success' => false, 'error' => 'cURL error: ' . $curlError];
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success' => true,
                'mode' => 'mailtrap_api',
                'provider' => 'Mailtrap Sandbox API',
                'message' => 'E-posta Mailtrap Sandbox API üzerinden başarıyla gönderildi (HTTP ' . $httpCode . ').',
                'error' => null,
            ];
        }

        return ['success' => false, 'error' => "Mailtrap API HTTP {$httpCode}: " . substr((string)$response, 0, 200)];
    }

    /**
     * Send email directly over SMTP (STARTTLS + AUTH LOGIN) using PHP sockets.
     */
    private function sendViaSmtp(array $cfg, string $to, string $subject, string $htmlBody, string $textBody): array {
        $host = $cfg['host'];
        $port = (int)$cfg['port'];
        $timeout = 8;

        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, $timeout);
        if (!$socket) {
            return ['success' => false, 'error' => "SMTP bağlantı hatası ({$host}:{$port}): {$errstr}"];
        }

        stream_set_timeout($socket, $timeout);

        try {
            $this->expectSmtpCode($socket, 220);
            $this->sendSmtpCmd($socket, 'EHLO alumni.local', 250);

            if (($cfg['encryption'] ?? 'tls') === 'tls' && function_exists('stream_socket_enable_crypto')) {
                $this->sendSmtpCmd($socket, 'STARTTLS', 220);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('STARTTLS şifrelemesi başlatılamadı.');
                }
                $this->sendSmtpCmd($socket, 'EHLO alumni.local', 250);
            }

            $this->sendSmtpCmd($socket, 'AUTH LOGIN', 334);
            $this->sendSmtpCmd($socket, base64_encode($cfg['username']), 334);
            $this->sendSmtpCmd($socket, base64_encode($cfg['password']), 235);

            $this->sendSmtpCmd($socket, 'MAIL FROM:<' . $cfg['from_address'] . '>', 250);
            $this->sendSmtpCmd($socket, 'RCPT TO:<' . $to . '>', 250);
            $this->sendSmtpCmd($socket, 'DATA', 354);

            $boundary = 'bnd_' . bin2hex(random_bytes(8));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $fromHeader = '"' . addslashes($cfg['from_name']) . '" <' . $cfg['from_address'] . '>';

            $headers = [
                'Date: ' . date('r'),
                'From: ' . $fromHeader,
                'To: <' . $to . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $body = implode("\r\n", $headers) . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($textBody)) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--{$boundary}--\r\n.";

            fwrite($socket, $body . "\r\n");
            $this->expectSmtpCode($socket, 250);
            $this->sendSmtpCmd($socket, 'QUIT', 221);
            fclose($socket);

            return [
                'success' => true,
                'mode' => 'mailtrap_smtp',
                'provider' => 'Mailtrap SMTP',
                'message' => "E-posta Mailtrap SMTP ({$host}:{$port}) üzerinden başarıyla iletildi.",
                'error' => null,
            ];
        } catch (Throwable $e) {
            fclose($socket);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function sendSmtpCmd($socket, string $command, int $expectedCode): string {
        fwrite($socket, $command . "\r\n");
        return $this->expectSmtpCode($socket, $expectedCode);
    }

    private function expectSmtpCode($socket, int $expectedCode): string {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        $code = (int)substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new RuntimeException("Beklenen SMTP {$expectedCode}, alınan {$code}: " . trim($response));
        }

        return $response;
    }

    /**
     * Record outgoing email in local outbox JSON for Admin Panel inspection.
     */
    private function recordOutbox(string $to, string $subject, string $htmlBody, string $textBody, array $cfg, array $result): void {
        $entries = [];
        if (file_exists($this->outboxFile)) {
            $decoded = json_decode(file_get_contents($this->outboxFile), true);
            if (is_array($decoded)) {
                $entries = $decoded;
            }
        }

        array_unshift($entries, [
            'id' => bin2hex(random_bytes(6)),
            'to' => $to,
            'from' => $cfg['from_address'],
            'subject' => $subject,
            'text_preview' => mb_substr($textBody, 0, 220, 'UTF-8'),
            'html_body' => $htmlBody,
            'mode' => $result['mode'],
            'live_delivered' => $result['live_delivered'] ?? false,
            'status_message' => $result['message'],
            'sent_at' => date('Y-m-d H:i:s'),
        ]);

        // Keep last 50 emails
        $entries = array_slice($entries, 0, 50);

        $dir = dirname($this->outboxFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($this->outboxFile, json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function appendLog(string $to, string $subject, array $result): void {
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $line = sprintf(
            "[%s] [%s] TO=%s SUBJECT=\"%s\" MSG=\"%s\"\n",
            date('Y-m-d H:i:s'),
            strtoupper($result['mode'] ?? 'UNKNOWN'),
            $to,
            str_replace('"', "'", $subject),
            str_replace(["\n", "\r"], ' ', $result['message'] ?? '')
        );
        file_put_contents($this->logFile, $line, FILE_APPEND);
    }

    public function getOutbox(int $limit = 15): array {
        if (!file_exists($this->outboxFile)) {
            return [];
        }
        $decoded = json_decode(file_get_contents($this->outboxFile), true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_slice($decoded, 0, $limit);
    }
}
