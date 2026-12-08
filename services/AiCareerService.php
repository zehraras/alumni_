<?php
require_once __DIR__ . '/../providers/AiProvider.php';

/**
 * AI Career Service (Service Layer)
 * Combines Alumni user profile + Job Posting data to compute match score and generate AI advice/cover letter.
 */
class AiCareerService {
    private AiProvider $aiProvider;

    public function __construct(?AiProvider $aiProvider = null) {
        $this->aiProvider = $aiProvider ?? new AiProvider();
    }

    public function getStatus(): array {
        return $this->aiProvider->getStatus();
    }

    /**
     * Generate tailored cover letter or career advice for a user & optional job posting.
     */
    public function generateAdvice(array $user, ?array $jobPosting = null, string $goal = 'cover_letter'): array {
        $fullName = trim(($user['İsim'] ?? $user['isim'] ?? '') . ' ' . ($user['Soyisim'] ?? $user['soyisim'] ?? ''));
        $department = $user['Bölüm'] ?? $user['bolum'] ?? '';
        $position = $user['Pozisyon'] ?? $user['pozisyon'] ?? '';
        $city = $user['Şehir'] ?? $user['sehir'] ?? '';

        $jobTitle = $jobPosting['title'] ?? '';
        $company = $jobPosting['company'] ?? '';
        $jobLocation = $jobPosting['location'] ?? '';
        $requirements = $jobPosting['requirements'] ?? ($jobPosting['description'] ?? '');

        $matchScore = $this->calculateMatchScore($department, $position, $city, $jobPosting);

        $prompt = $goal === 'cover_letter'
            ? "Sen bir üniversite mezun kariyer danışmanısın. Türkçe, profesyonel ve etkileyici bir iş başvurusu ön yazısı (cover letter) yaz.\n"
              . "Aday: {$fullName}, Bölüm: {$department}, Mevcut Pozisyon: {$position}, Şehir: {$city}.\n"
              . "Hedef İlan: {$jobTitle} @ {$company} ({$jobLocation}). Gereksinimler: {$requirements}."
            : "Sen bir üniversite mezun kariyer koçusun. Aşağıdaki mezun için 4 maddelik Türkçe kariyer tavsiyesi ve CV geliştirme önerisi ver.\n"
              . "Aday: {$fullName}, Bölüm: {$department}, Pozisyon: {$position}, Şehir: {$city}.\n"
              . ($jobTitle ? "Hedef İlan: {$jobTitle} @ {$company}. Gereksinimler: {$requirements}." : '');

        $aiResult = $this->aiProvider->generateText($prompt, [
            'user_name' => $fullName,
            'department' => $department,
            'position' => $position,
            'city' => $city,
            'job_title' => $jobTitle,
            'company' => $company,
            'goal' => $goal,
        ]);

        return [
            'goal' => $goal,
            'match_score' => $matchScore,
            'provider' => $aiResult['provider'] ?? 'AI Engine',
            'live_ai' => $aiResult['live_ai'] ?? false,
            'generated_text' => $aiResult['text'] ?? '',
            'generated_at' => date('d.m.Y H:i:s'),
        ];
    }

    private function calculateMatchScore(string $department, string $position, string $city, ?array $job): int {
        if (!$job) {
            return 85;
        }

        $score = 65;
        $haystack = mb_strtolower(
            ($job['title'] ?? '') . ' ' . ($job['description'] ?? '') . ' ' . ($job['requirements'] ?? ''),
            'UTF-8'
        );

        foreach (preg_split('/\s+/', mb_strtolower($department . ' ' . $position, 'UTF-8')) as $kw) {
            if (mb_strlen($kw, 'UTF-8') >= 4 && str_contains($haystack, $kw)) {
                $score += 7;
            }
        }

        if ($city !== '' && !empty($job['location']) && stripos($job['location'], $city) !== false) {
            $score += 10;
        }

        return min(98, $score);
    }
}
