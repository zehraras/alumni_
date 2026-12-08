<?php
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/JobPostingModel.php';
require_once __DIR__ . '/../middlewares/AuthMiddleware.php';
require_once __DIR__ . '/../services/AiCareerService.php';
require_once __DIR__ . '/../services/AlumniCardService.php';

/**
 * Services Controller (Controller -> Service -> Provider)
 * Handles AI Career Assistant and Digital Alumni Card (QR + City Weather) endpoints.
 */
class ServicesController {
    private UserModel $userModel;
    private JobPostingModel $jobPostingModel;
    private AiCareerService $aiCareerService;
    private AlumniCardService $alumniCardService;

    public function __construct() {
        $this->userModel = new UserModel();
        $this->jobPostingModel = new JobPostingModel();
        $this->aiCareerService = new AiCareerService();
        $this->alumniCardService = new AlumniCardService();
    }

    /**
     * Web UI: GET /services
     */
    public function index(string $prefix = ''): void {
        $authUser = AuthMiddleware::user();
        $users = $this->userModel->getAllUsers();
        $jobPostings = $this->jobPostingModel->getAll();

        // Determine target user for Digital Alumni Card & AI Advisor
        $selectedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : ($authUser['id'] ?? ($users[0]['id'] ?? 1));
        $targetUser = $this->userModel->getUserById((int)$selectedUserId) ?? $authUser ?? ($users[0] ?? [
            'id' => 1,
            'isim' => 'Zehra',
            'soyisim' => 'Aras',
            'bolum' => 'Yapay Zeka Mühendisliği',
            'sehir' => 'İstanbul',
            'pozisyon' => 'Yazılım Mühendisi',
            'role' => 'admin',
        ]);

        // Optional city override from query string for quick live Weather test
        if (!empty($_GET['city'])) {
            $targetUser['sehir'] = trim($_GET['city']);
            $targetUser['Şehir'] = trim($_GET['city']);
        }

        $alumniCard = $this->alumniCardService->buildCard($targetUser, $prefix);
        $aiStatus = $this->aiCareerService->getStatus();

        $aiOutput = $_SESSION['ai_advice_output'] ?? null;
        $selectedJobId = $_SESSION['ai_advice_job_id'] ?? ($jobPostings[0]['id'] ?? null);
        $selectedGoal = $_SESSION['ai_advice_goal'] ?? 'cover_letter';
        unset($_SESSION['ai_advice_output'], $_SESSION['ai_advice_job_id'], $_SESSION['ai_advice_goal']);

        $title = 'AI Asistanı & Dijital Mezun Kartı';
        $activePage = 'services';

        ob_start();
        require __DIR__ . '/../views/services/index.php';
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout.php';
    }

    /**
     * Web Action: POST /services/ai-advice
     */
    public function generateAiAdvice(string $prefix = ''): void {
        $authUser = AuthMiddleware::user();
        $userId = (int)($_POST['user_id'] ?? ($authUser['id'] ?? 1));
        $jobId = !empty($_POST['job_posting_id']) ? (int)$_POST['job_posting_id'] : null;
        $goal = in_array($_POST['goal'] ?? '', ['cover_letter', 'career_tips'], true) ? $_POST['goal'] : 'cover_letter';

        $user = $this->userModel->getUserById($userId) ?? $authUser ?? ['id' => 1, 'isim' => 'Mezun'];
        $job = $jobId ? $this->jobPostingModel->getById($jobId) : null;

        $advice = $this->aiCareerService->generateAdvice($user, $job, $goal);

        $_SESSION['ai_advice_output'] = $advice;
        $_SESSION['ai_advice_job_id'] = $jobId;
        $_SESSION['ai_advice_goal'] = $goal;

        header('Location: ' . $prefix . '/services?user_id=' . $userId . '#ai-assistant');
        exit;
    }

    /**
     * API: GET /api/services/alumni-card/{id}
     */
    public function apiAlumniCard(int $userId, string $prefix = ''): array {
        $user = $this->userModel->getUserById($userId);
        if (!$user) {
            http_response_code(404);
            return ['status' => 'error', 'code' => 404, 'message' => 'User not found.'];
        }

        $card = $this->alumniCardService->buildCard($user, $prefix);
        return [
            'status' => 'success',
            'code' => 200,
            'architecture' => 'ServicesController -> AlumniCardService -> QrCodeProvider + WeatherProvider',
            'data' => $card,
        ];
    }

    /**
     * API: POST /api/services/ai-advice
     */
    public function apiAiAdvice(array $input): array {
        $userId = (int)($input['user_id'] ?? 1);
        $jobId = !empty($input['job_posting_id']) ? (int)$input['job_posting_id'] : null;
        $goal = in_array($input['goal'] ?? '', ['cover_letter', 'career_tips'], true) ? $input['goal'] : 'cover_letter';

        $user = $this->userModel->getUserById($userId);
        if (!$user) {
            http_response_code(404);
            return ['status' => 'error', 'code' => 404, 'message' => 'User not found.'];
        }

        $job = $jobId ? $this->jobPostingModel->getById($jobId) : null;
        $advice = $this->aiCareerService->generateAdvice($user, $job, $goal);

        return [
            'status' => 'success',
            'code' => 200,
            'architecture' => 'ServicesController -> AiCareerService -> AiProvider',
            'data' => $advice,
        ];
    }
}
