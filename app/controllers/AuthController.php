<?php
declare(strict_types=1);

final class AuthController
{
    public function __construct(private PDO $pdo)
    {
    }

    public function handle(string $action): never
    {
        verify_csrf();

        if ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('success', 'You have signed out.');
            redirect('index.php?page=home');
        }

        if ($action === 'login') {
            $this->login();
        }

        $this->register();
    }

    private function login(): never
    {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            flash('error', 'Enter a valid email address and password.');
            redirect('index.php?page=login');
        }

        $statement = $this->pdo->prepare(
            'SELECT id, username, email, password_hash, role FROM users WHERE email = ?'
        );
        $statement->execute([$email]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            flash('error', 'The email or password was not recognised.');
            redirect('index.php?page=login');
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        unset($_SESSION['csrf_token']);
        redirect('index.php?page=dashboard');
    }

    private function register(): never
    {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || mb_strlen($name) > 120 || mb_strlen($username) < 3
            || mb_strlen($username) > 60 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($password) < 10 || mb_strlen($phone) > 30) {
            flash('error', 'Enter your name, a username (at least 3 characters), valid email, phone, and a password of at least 10 characters.');
            redirect('index.php?page=register');
        }

        try {
            $this->pdo->beginTransaction();
            $statement = $this->pdo->prepare(
                'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, "client")'
            );
            $statement->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $this->pdo->lastInsertId();

            $statement = $this->pdo->prepare(
                'INSERT INTO clients (user_id, full_name, phone, email) VALUES (?, ?, ?, ?)'
            );
            $statement->execute([$userId, $name, $phone, $email]);
            $this->pdo->commit();
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                flash('error', 'That email or username is already registered.');
                redirect('index.php?page=register');
            }
            throw $exception;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $userId,
            'username' => $username,
            'email' => $email,
            'role' => 'client',
        ];
        unset($_SESSION['csrf_token']);
        flash('success', 'Your account is ready. You can now book a session.');
        redirect('index.php?page=dashboard');
    }
}
