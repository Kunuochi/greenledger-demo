<?php

// BaseController is the parent of every controller.
// Controllers process input, call models and choose a view. No HTML here.
abstract class BaseController
{
    // Every controller must provide its own index() (POLYMORPHISM).
    abstract public function index(): void;

    // Shows a view between the shared header and footer.
    protected function render(string $view, array $data = []): void
    {
        $data['currentPage'] = $_GET['page'] ?? 'dashboard';
        $data['isAdmin'] = ($_SESSION['role'] ?? '') === 'admin';
        $data['canEditRecords'] = in_array($_SESSION['role'] ?? '', ['user', 'admin'], true);
        $data['flash'] = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        extract($data);
        $views = __DIR__ . '/../views';
        require "$views/header_view.php";
        require "$views/$view.php";
        require "$views/footer_view.php";
    }

    protected function redirect(string $page): void
    {
        header("Location: index.php?page=$page");
        exit;
    }

    // Saves a one-time notification message.
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    protected function recordStaffActivity(
        string $eventType,
        ?string $entityType,
        ?int $entityId,
        string $description
    ): void {
        if (($_SESSION['role'] ?? '') !== 'user') {
            return;
        }

        $userId = $this->readId($_SESSION['user_id'] ?? null);
        $fullName = $_SESSION['full_name'] ?? null;
        if ($userId === 0 || !is_string($fullName) || $fullName === '') {
            throw new RuntimeException('The staff activity could not be recorded.');
        }

        $sessionKey = $_SESSION['staff_activity_session_key'] ?? null;
        if (!is_string($sessionKey) || !preg_match('/^[a-f0-9]{64}$/D', $sessionKey)) {
            $sessionKey = bin2hex(random_bytes(32));
            $_SESSION['staff_activity_session_key'] = $sessionKey;
            (new StaffActivity())->record(
                $userId,
                $fullName,
                $sessionKey,
                'session_start',
                null,
                null,
                'Activity tracking started for an existing login.'
            );
        }

        (new StaffActivity())->record(
            $userId,
            $fullName,
            $sessionKey,
            $eventType,
            $entityType,
            $entityId,
            $description
        );
    }

    // Data may only be changed by a POST request with a valid security token.
    protected function requireValidPost(string $returnPage): void
    {
        $token = $_POST['csrf'] ?? '';
        $valid = $_SERVER['REQUEST_METHOD'] === 'POST'
            && is_string($token)
            && !empty($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $token);

        if (!$valid) {
            $this->setFlash('danger', 'The request could not be verified. Please try again.');
            $this->redirect($returnPage);
        }
    }

    // Returns a valid positive id, or 0.
    protected function readId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        return $id === false ? 0 : $id;
    }
}
