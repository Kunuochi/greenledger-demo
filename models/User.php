<?php

// User model: login accounts.
class User extends BaseModel
{
    protected string $table      = 'users';
    protected string $primaryKey = 'user_id';

    private string $fullName     = '';
    private string $username     = '';
    private string $passwordHash = '';
    private string $password     = '';   // used only while logging in
    private string $passwordConfirmation = '';

    public function getFullName(): string { return $this->fullName; }
    public function getUsername(): string { return $this->username; }

    public function setFullName(mixed $value): void { $this->fullName = $this->clean($value); }
    public function setUsername(mixed $value): void { $this->username = strtolower($this->clean($value)); }

    public function setPassword(mixed $value): void
    {
        // Passwords are not trimmed: spaces may be part of a password.
        $this->password = is_string($value) ? $value : '';
    }

    public function setPasswordConfirmation(mixed $value): void
    {
        $this->passwordConfirmation = is_string($value) ? $value : '';
    }

    public function fill(array $input): void
    {
        $this->setFullName($input['full_name'] ?? '');
        $this->setUsername($input['username'] ?? '');
        $this->setPassword($input['password'] ?? '');
        $this->setPasswordConfirmation($input['password_confirmation'] ?? '');
        $this->passwordHash = $this->clean($input['password_hash'] ?? '');
    }

    // Validation for the login form.
    public function validate(): array
    {
        $errors = [];
        if (!preg_match('/^[a-z0-9_]{4,30}$/D', $this->username)) {
            $errors[] = 'Username must be 4-30 letters, numbers or underscores.';
        }
        if ($this->password === '') {
            $errors[] = 'Password is required.';
        }
        return $errors;
    }

    public function createAccount(): array
    {
        $errors = $this->validateRegistration();
        if ($errors) {
            return $errors;
        }

        try {
            $this->query(
                'INSERT INTO users (full_name, username, password_hash, role)
                 VALUES (:full_name, :username, :password_hash, :role)',
                [
                    'full_name' => $this->fullName,
                    'username' => $this->username,
                    'password_hash' => password_hash($this->password, PASSWORD_DEFAULT),
                    'role' => 'student',
                ]
            );
            return [];
        } catch (PDOException $e) {
            error_log($e->getMessage());
            if ((string) $e->getCode() === '23505') {
                return ['That username is already taken.'];
            }
            return ['The account could not be created. Please try again.'];
        }
    }

    private function validateRegistration(): array
    {
        $errors = [];
        $this->checkText($errors, $this->fullName, 'Full name', 100);

        if (!preg_match('/^[a-z0-9_]{4,30}$/D', $this->username)) {
            $errors[] = 'Username must be 4-30 letters, numbers or underscores.';
        }
        if (strlen($this->password) < 8 || strlen($this->password) > 72) {
            $errors[] = 'Password must be 8-72 bytes.';
        }
        if ($this->password !== $this->passwordConfirmation) {
            $errors[] = 'Password confirmation does not match.';
        }
        return $errors;
    }

    protected function toRow(): array
    {
        return [
            'full_name'     => $this->fullName,
            'username'      => $this->username,
            'password_hash' => $this->passwordHash,
        ];
    }

    public function getAll(): array
    {
        return $this->query('SELECT user_id, full_name FROM users ORDER BY full_name')->fetchAll();
    }

    // Returns the user record if the username and password are correct.
    public function authenticate(): ?array
    {
        $sql  = 'SELECT user_id, full_name, password_hash, role FROM users WHERE username = :username';
        $user = $this->query($sql, ['username' => $this->username])->fetch();

        if ($user && password_verify($this->password, $user['password_hash'])) {
            return $user;
        }
        return null;
    }
}
