<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_auth(): void
{
    if (!current_user()) {
        flash('error', 'Please sign in to continue.');
        redirect('index.php?page=login');
    }
}

function require_role(array $roles): void
{
    require_auth();
    if (!in_array(current_user()['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    if ($submitted === '' || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        exit('The form expired or could not be verified. Go back and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function user_profile_id(PDO $pdo, string $table): ?int
{
    if (!in_array($table, ['clients', 'counsellors'], true)) {
        throw new InvalidArgumentException('Unknown profile type.');
    }
    $statement = $pdo->prepare("SELECT id FROM {$table} WHERE user_id = ?");
    $statement->execute([current_user()['id']]);
    $id = $statement->fetchColumn();
    return $id === false ? null : (int) $id;
}

function can_manage_records(string $entity): bool
{
    $role = current_user()['role'] ?? '';
    if ($role === 'admin') {
        return true;
    }
    return $entity === 'sessions' && $role === 'counsellor';
}
