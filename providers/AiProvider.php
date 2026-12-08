<?php
require_once __DIR__ . '/../config/EnvLoader.php';

/**
 * AI Provider (Provider Layer)
 * Integrates Google Gemini or OpenAI REST APIs when AI_API_KEY is configured,
 * with a deterministic career advisor fallback when running without an API key.
 */
class AiProvider {
    private string $providerName;
    private string $apiKey;
    private string $model;

    public function __construct() {
        $this->providerName = strtolower(EnvLoader::get('AI_PROVIDER', 'gemini'));
        $this->apiKey = EnvLoader::get('AI_API_KEY', '');
        $this->model = EnvLoader::get('AI_MODEL', 'gemini-2.0-flash');
    }

    public function getStatus(): array {
        $isLive = $this->apiKey !== '';
        return [
            'provider' => $isLive ? ucfirst($this->providerName) . ' (' . $this->model . ')' : 'Smart Career Engine (Fallback)',
            'configured' => $isLive,
            'driver' => $isLive ? $this->providerName : 'local_fallback',
        ];
    }

    /**
     * Send prompt to external LLM provider or fall back cleanly.
     */
    public function generateText(string $prompt, array $context = []): array {
        if ($this->apiKey !== '' && function_exists('curl_init')) {
            if ($this->providerName === 'openai') {
                $res = $this->callOpenAi($prompt);
                if ($res['success']) {
                    return $res;
                }
            } else {
                $res = $this->callGemini($prompt);
                if ($res['success']) {
                    return $res;
                }
            }
        }

        return [
            'success' => true,
            'live_ai' => false,
            'provider' => 'Smart Alumni Career Engine (Local Fallback)',
            'text' => $this->buildSmartFallback($context),
        ];
    }

    private function callGemini(string $prompt): array {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . urlencode($this->model)
            . ':generateContent?key=' . urlencode($this->apiKey);

        $payload = json_encode([
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payload,
        ]);

        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && $raw) {
            $data = json_decode($raw, true);
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            if ($text !== '') {
                return [
                    'success' => true,
                    'live_ai' => true,
                    'provider' => 'Google Gemini (' . $this->model . ')',
                    'text' => $text,
                ];
            }
        }

        return ['success' => false];
    }

    private function callOpenAi(string $prompt): array {
        $payload = json_encode([
            'model' => $this->model !== 'gemini-2.0-flash' ? $this->model : 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => 'Sen üniversite mezunları için çalışan Türkçe kariyer danışmanısın.'],
                ['role' => 'user', 'content' => $prompt],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);

        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && $raw) {
            $data = json_decode($raw, true);
            $text = $data['choices'][0]['message']['content'] ?? '';
            if ($text !== '') {
                return [
                    'success' => true,
                    'live_ai' => true,
                    'provider' => 'OpenAI',
                    'text' => $text,
                ];
            }
        }

        return ['success' => false];
    }

    private function buildSmartFallback(array $ctx): string {
        $name = $ctx['user_name'] ?? 'Değerli Mezun';
        $dept = $ctx['department'] ?: 'Mühendislik / Teknoloji';
        $position = $ctx['position'] ?: 'Uzman Adayı';
        $city = $ctx['city'] ?: 'Türkiye';
        $jobTitle = $ctx['job_title'] ?? '';
        $company = $ctx['company'] ?? '';
        $goal = $ctx['goal'] ?? 'cover_letter';

        if ($goal === 'cover_letter' && $jobTitle !== '') {
            return "Sayın {$company} İnsan Kaynakları Ekibi,\n\n"
                . "{$dept} mezunu ve aktif olarak {$position} alanında çalışan {$name} olarak, kurumunuz bünyesindeki \"{$jobTitle}\" pozisyonu için başvuruda bulunmaktan büyük heyecan duyuyorum.\n\n"
                . "Akademik geçmişim ve {$city} merkezli profesyonel tecrübelerim doğrultusunda; ekip çalışmasına yatkın, problem çözme odaklı ve sürekli öğrenmeye açık yaklaşımımla {$company} hedeflerine doğrudan katkı sağlayabileceğime inanıyorum.\n\n"
                . "Özgeçmişimi değerlendirmeye ayırdığınız vakit için teşekkür eder, bir ön görüşmede deneyimlerimi detaylıca paylaşmayı dilerim.\n\n"
                . "Saygılarımla,\n{$name}";
        }

        $targetLabel = $jobTitle !== '' ? "{$company} - {$jobTitle}" : $position;
        return "🎯 Kişiselleştirilmiş Kariyer Analizi ({$name})\n\n"
            . "1. Profil Özeti: {$dept} geçmişiniz ve '{$position}' deneyiminiz, '{$targetLabel}' hedefi ile güçlü bir temel oluşturuyor.\n"
            . "2. Öne Çıkarılacak Güçlü Yönler: Mezun ağındaki bağlantılarınızı kullanarak {$city} ekosistemindeki referans kanallarını aktif tutun.\n"
            . "3. Gelişim Önerisi: Başvurularınızda ölçülebilir proje çıktılarınızı (yüzde iyileşme, geliştirilen modüller, kullanılan teknolojiler) ilk 3 maddede vurgulayın.\n"
            . "4. Sonraki Adım: İş İlanları bölümünden ilana özel ön yazınızı kopyalayıp doğrudan başvuru formuna ekleyebilirsiniz.";
    }
}
