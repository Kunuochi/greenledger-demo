<?php

// Login, registration and logout.
class AuthController extends BaseController
{
    public function index(): void
    {
        $this->login();
    }

    public function login(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $this->redirect('dashboard');
        }

        $errors = [];
        $user   = new User();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireValidPost('auth');
            $user->fill($_POST);
            $errors = $user->validate();

            if (!$errors) {
                $account = $user->authenticate();
                if ($account) {
                    session_regenerate_id(true);   // prevents session fixation
                    $activitySessionKey = null;
                    if ($account['role'] === 'user') {
                        $activitySessionKey = bin2hex(random_bytes(32));
                        (new StaffActivity())->record(
                            (int) $account['user_id'],
                            (string) $account['full_name'],
                            $activitySessionKey,
                            'login',
                            null,
                            null,
                            'Logged in.'
                        );
                    } elseif ($account['role'] === 'student') {
                        (new StaffActivity())->record(
                            (int) $account['user_id'],
                            (string) $account['full_name'],
                            bin2hex(random_bytes(32)),
                            'login',
                            null,
                            null,
                            'Student logged in.'
                        );
                    }
                    $_SESSION['user_id']   = $account['user_id'];
                    $_SESSION['full_name'] = $account['full_name'];
                    $_SESSION['role']      = $account['role'];
                    if ($activitySessionKey !== null) {
                        $_SESSION['staff_activity_session_key'] = $activitySessionKey;
                    }
                    $this->redirect('dashboard');
                }
                $errors[] = 'Incorrect username or password.';
            }
        }

        $this->render('login_view', [
            'errors'   => $errors,
            'username' => $user->getUsername(),
        ]);
    }

    public function register(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $this->redirect('dashboard');
        }

        $user = new User();
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireValidPost('auth&action=register');
            $user->fill($_POST);
            $errors = $user->createAccount();

            if (!$errors) {
                $this->setFlash('success', 'Account created. You can now log in.');
                $this->redirect('auth');
            }
        }

        $this->render('register_view', [
            'errors' => $errors,
            'fullName' => $user->getFullName(),
            'username' => $user->getUsername(),
        ]);
    }

    public function logout(): void
    {
        $this->requireValidPost('dashboard');
        $this->recordStaffActivity('logout', null, null, 'Logged out.');
        $_SESSION = [];
        session_regenerate_id(true);
        $this->setFlash('success', 'You have logged out.');
        $this->redirect('auth');
    }
}
