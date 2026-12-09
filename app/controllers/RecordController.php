<?php
declare(strict_types=1);

final class RecordController
{
    private const CONFIG = [
        'users' => [
            'table' => 'users',
            'label' => 'Users',
            'fields' => ['username', 'email', 'role'],
        ],
        'counsellors' => [
            'table' => 'counsellors',
            'label' => 'Counsellors',
            'fields' => ['user_id', 'full_name', 'specialization', 'email'],
        ],
        'clients' => [
            'table' => 'clients',
            'label' => 'Clients',
            'fields' => ['user_id', 'full_name', 'phone', 'email'],
        ],
        'sessions' => [
            'table' => 'sessions',
            'label' => 'Sessions',
            'fields' => ['counsellor_id', 'client_id', 'session_date', 'mode', 'status', 'notes', 'decision_reason'],
        ],
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public function handle(string $action): never
    {
        verify_csrf();
        $entity = (string) ($_POST['entity'] ?? '');
        if (!isset(self::CONFIG[$entity])) {
            http_response_code(400);
            exit('Unknown record type.');
        }
        $this->authorize($entity, $action);

        if ($action === 'delete') {
            $this->delete($entity);
        }
        $this->save($entity);
    }

    private function authorize(string $entity, string $action): void
    {
        $role = current_user()['role'];
        if ($entity === 'users') {
            require_role(['admin']);
            return;
        }
        if ($role === 'admin') {
            return;
        }
        if ($role === 'counsellor' && in_array($entity, ['clients', 'counsellors'], true) && $action === 'save') {
            http_response_code(403);
            exit('Only administrators can change client or counsellor records.');
        }
        if ($role === 'counsellor' && $entity === 'sessions' && $action !== 'delete') {
            return;
        }
        if ($role === 'client' && $entity === 'sessions' && $action === 'save') {
            return;
        }
        http_response_code(403);
        exit('You do not have permission to change this record.');
    }

    private function save(string $entity): never
    {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $values = [];
        foreach (self::CONFIG[$entity]['fields'] as $field) {
            $values[$field] = trim((string) ($_POST[$field] ?? ''));
        }
        if ($entity === 'sessions' && current_user()['role'] === 'client') {
            if ($id !== null) {
                http_response_code(403);
                exit('Clients can request sessions but cannot edit an existing booking.');
            }
            $values['status'] = 'requested';
            $values['notes'] = '';
            $values['decision_reason'] = '';
        } elseif ($entity === 'sessions' && ($values['status'] ?? '') !== 'denied') {
            $values['decision_reason'] = '';
        }
        if ($entity === 'sessions' && $id !== null && current_user()['role'] === 'counsellor') {
            $statement = $this->pdo->prepare('SELECT counsellor_id, client_id FROM sessions WHERE id = ?');
            $statement->execute([$id]);
            $existingSession = $statement->fetch();
            if (!$existingSession
                || (int) $existingSession['counsellor_id'] !== (user_profile_id($this->pdo, 'counsellors') ?? 0)) {
                http_response_code(403);
                exit('You can only update sessions assigned to your counsellor account.');
            }
            $values['client_id'] = (string) $existingSession['client_id'];
        }
        $this->validate($entity, $values, $id);

        if ($entity === 'sessions') {
            $this->setSessionScope($values);
        }

        if ($entity === 'users') {
            $this->saveUser($values, $id);
        } else {
            $this->saveDomainRecord($entity, $values, $id);
        }

        flash('success', self::CONFIG[$entity]['label'] . ' record saved.');
        redirect('index.php?page=' . $entity);
    }

    private function validate(string $entity, array $values, ?int $id): void
    {
        $errors = [];
        if ($entity === 'users') {
            if (mb_strlen($values['username']) < 3 || mb_strlen($values['username']) > 60) {
                $errors[] = 'Username must be 3 to 60 characters.';
            }
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email.';
            }
            if (!in_array($values['role'], ['admin', 'counsellor', 'client'], true)) {
                $errors[] = 'Choose a valid user role.';
            }
            $password = (string) ($_POST['password'] ?? '');
            if (($id === null && strlen($password) < 10) || ($password !== '' && strlen($password) < 10)) {
                $errors[] = 'Passwords must be at least 10 characters.';
            }
        } elseif ($entity === 'counsellors' || $entity === 'clients') {
            if ($values['full_name'] === '' || mb_strlen($values['full_name']) > 120
                || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a name (up to 120 characters) and a valid email.';
            }
            if ($values['user_id'] !== '' && !filter_var($values['user_id'], FILTER_VALIDATE_INT)) {
                $errors[] = 'Choose a valid linked account.';
            } elseif ($values['user_id'] !== '') {
                $expectedRole = $entity === 'clients' ? 'client' : 'counsellor';
                $statement = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE id = ? AND role = ?');
                $statement->execute([(int) $values['user_id'], $expectedRole]);
                if ((int) $statement->fetchColumn() !== 1) {
                    $errors[] = 'Choose an account with the matching role.';
                }
            }
            if ($entity === 'counsellors' && ($values['specialization'] === '' || mb_strlen($values['specialization']) > 120)) {
                $errors[] = 'Enter a specialization (up to 120 characters).';
            }
            if ($entity === 'clients' && mb_strlen($values['phone']) > 30) {
                $errors[] = 'Phone number must be 30 characters or fewer.';
            }
        } else {
            if (!filter_var($values['counsellor_id'], FILTER_VALIDATE_INT)
                || !filter_var($values['client_id'], FILTER_VALIDATE_INT)) {
                $errors[] = 'Choose a counsellor and a client.';
            }
            $date = DateTime::createFromFormat('Y-m-d\TH:i', $values['session_date']);
            if (!$date || $date->format('Y-m-d\TH:i') !== $values['session_date']) {
                $errors[] = 'Choose a valid session date and time.';
            }
            if (!in_array($values['mode'], ['in_person', 'video', 'phone'], true)
                || !in_array($values['status'], ['requested', 'confirmed', 'denied', 'completed', 'cancelled'], true)) {
                $errors[] = 'Choose a valid session mode and status.';
            }
            if (mb_strlen($values['notes']) > 5000) {
                $errors[] = 'Session notes must be 5,000 characters or fewer.';
            }
            if (mb_strlen($values['decision_reason']) > 500) {
                $errors[] = 'The decision reason must be 500 characters or fewer.';
            }
            if (current_user()['role'] !== 'client' && $values['status'] === 'denied'
                && $values['decision_reason'] === '') {
                $errors[] = 'Enter a reason when denying a booking.';
            }
            if (current_user()['role'] === 'client') {
                $values['notes'] = '';
            }
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect('index.php?page=' . $entity . ($id ? '&edit=' . $id : '&new=1'));
        }
    }

    private function setSessionScope(array &$values): void
    {
        if (current_user()['role'] === 'client') {
            $profileId = user_profile_id($this->pdo, 'clients');
            if (!$profileId) {
                http_response_code(403);
                exit('Your account does not have a client profile. Contact an administrator.');
            }
            $values['client_id'] = (string) $profileId;
            $values['status'] = 'requested';
            $values['notes'] = '';
            $values['decision_reason'] = '';
        } elseif (current_user()['role'] === 'counsellor') {
            $profileId = user_profile_id($this->pdo, 'counsellors');
            if (!$profileId) {
                http_response_code(403);
                exit('Your account does not have a counsellor profile. Contact an administrator.');
            }
            $values['counsellor_id'] = (string) $profileId;
        }
    }

    private function saveUser(array $values, ?int $id): void
    {
        $password = (string) ($_POST['password'] ?? '');
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO users (username, email, role, password_hash) VALUES (?, ?, ?, ?)'
            );
            $statement->execute([
                $values['username'],
                strtolower($values['email']),
                $values['role'],
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            return;
        }

        if ($id === (int) current_user()['id'] && $values['role'] !== 'admin') {
            flash('error', 'You cannot remove your own administrator role.');
            redirect('index.php?page=users&edit=' . $id);
        }
        if ($password !== '') {
            $statement = $this->pdo->prepare(
                'UPDATE users SET username = ?, email = ?, role = ?, password_hash = ? WHERE id = ?'
            );
            $statement->execute([
                $values['username'], strtolower($values['email']), $values['role'],
                password_hash($password, PASSWORD_DEFAULT), $id,
            ]);
        } else {
            $statement = $this->pdo->prepare(
                'UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?'
            );
            $statement->execute([$values['username'], strtolower($values['email']), $values['role'], $id]);
        }
    }

    private function saveDomainRecord(string $entity, array $values, ?int $id): void
    {
        if ($entity === 'sessions') {
            $values['session_date'] = str_replace('T', ' ', $values['session_date']) . ':00';
            $values['decision_reason'] = $values['decision_reason'] === '' ? null : $values['decision_reason'];
        } elseif ($entity === 'counsellors' || $entity === 'clients') {
            $values['user_id'] = $values['user_id'] === '' ? null : (int) $values['user_id'];
            $values['email'] = strtolower($values['email']);
        }

        $fields = self::CONFIG[$entity]['fields'];
        if ($id === null) {
            $columns = implode(', ', $fields);
            $placeholders = implode(', ', array_fill(0, count($fields), '?'));
            $statement = $this->pdo->prepare(
                'INSERT INTO ' . self::CONFIG[$entity]['table'] . " ({$columns}) VALUES ({$placeholders})"
            );
            $statement->execute(array_values(array_intersect_key($values, array_flip($fields))));
            return;
        }

        $sets = implode(', ', array_map(static fn(string $field): string => "{$field} = ?", $fields));
        $statement = $this->pdo->prepare(
            'UPDATE ' . self::CONFIG[$entity]['table'] . " SET {$sets} WHERE id = ?"
        );
        $statement->execute([...array_values(array_intersect_key($values, array_flip($fields))), $id]);
    }

    private function delete(string $entity): never
    {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            http_response_code(400);
            exit('A valid record ID is required.');
        }
        if ($entity === 'users' && $id === (int) current_user()['id']) {
            flash('error', 'You cannot delete the account you are currently using.');
            redirect('index.php?page=users');
        }
        if ($entity === 'sessions' && current_user()['role'] === 'counsellor') {
            http_response_code(403);
            exit('Counsellors cannot delete session records.');
        }
        $statement = $this->pdo->prepare('DELETE FROM ' . self::CONFIG[$entity]['table'] . ' WHERE id = ?');
        $statement->execute([$id]);
        flash('success', self::CONFIG[$entity]['label'] . ' record deleted.');
        redirect('index.php?page=' . $entity);
    }
}
