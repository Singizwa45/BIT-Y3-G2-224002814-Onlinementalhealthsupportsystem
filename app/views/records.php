<?php
$entity = $page;
$entityLabels = [
    'users' => ['title' => 'User accounts', 'subtitle' => 'Manage secure MindWell accounts and access roles.'],
    'counsellors' => ['title' => 'Counsellors', 'subtitle' => 'Keep counsellor profiles and specializations up to date.'],
    'clients' => ['title' => 'Clients', 'subtitle' => 'Manage client contact details and linked accounts.'],
    'sessions' => ['title' => 'Sessions', 'subtitle' => 'Review requests, confirm or deny bookings, and record counsellor notes.'],
];
$title = $entityLabels[$entity]['title'];
$role = current_user()['role'];
if ($entity === 'users') {
    require_role(['admin']);
}
if ($entity === 'counsellors' && $role === 'client') {
    http_response_code(403);
    exit('Counsellor directory access is available to staff. Ask your administrator for help choosing a counsellor.');
}

$editing = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT) ?: null;
$creating = isset($_GET['new']) && $_GET['new'] === '1';
$isForm = $editing !== null || $creating;
$records = [];
$record = [];
$columns = [];
$error = '';

if ($entity === 'users') {
    $columns = ['username' => 'Username', 'email' => 'Email', 'role' => 'Role', 'created_at' => 'Joined'];
    if ($isForm && $editing) {
        $statement = $pdo->prepare('SELECT id, username, email, role FROM users WHERE id = ?');
        $statement->execute([$editing]);
        $record = $statement->fetch() ?: [];
    } elseif (!$isForm) {
        $records = $pdo->query('SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
    }
} elseif ($entity === 'counsellors') {
    $columns = ['full_name' => 'Name', 'specialization' => 'Specialization', 'email' => 'Email', 'account' => 'Linked account'];
    if ($isForm && $editing) {
        $statement = $pdo->prepare('SELECT id, user_id, full_name, specialization, email FROM counsellors WHERE id = ?');
        $statement->execute([$editing]);
        $record = $statement->fetch() ?: [];
    } elseif (!$isForm) {
        $records = $pdo->query('SELECT c.id, c.full_name, c.specialization, c.email, u.username AS account
                                FROM counsellors c LEFT JOIN users u ON u.id = c.user_id ORDER BY c.full_name')->fetchAll();
    }
} elseif ($entity === 'clients') {
    $columns = ['full_name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'account' => 'Linked account'];
    if ($isForm && $editing) {
        if ($role !== 'admin') {
            http_response_code(403);
            exit('Only administrators can edit client records.');
        }
        $statement = $pdo->prepare('SELECT id, user_id, full_name, phone, email FROM clients WHERE id = ?');
        $statement->execute([$editing]);
        $record = $statement->fetch() ?: [];
    } elseif (!$isForm) {
        if ($role === 'client') {
            $statement = $pdo->prepare('SELECT c.id, c.full_name, c.phone, c.email, u.username AS account
                FROM clients c LEFT JOIN users u ON u.id = c.user_id WHERE c.user_id = ?');
            $statement->execute([$user['id']]);
            $records = $statement->fetchAll();
        } elseif ($role === 'counsellor') {
            $statement = $pdo->prepare('SELECT DISTINCT c.id, c.full_name, c.phone, c.email, u.username AS account
                FROM clients c
                JOIN sessions s ON s.client_id = c.id
                LEFT JOIN users u ON u.id = c.user_id
                WHERE s.counsellor_id = ? ORDER BY c.full_name');
            $statement->execute([user_profile_id($pdo, 'counsellors') ?? 0]);
            $records = $statement->fetchAll();
        } else {
            $records = $pdo->query('SELECT c.id, c.full_name, c.phone, c.email, u.username AS account
                                    FROM clients c LEFT JOIN users u ON u.id = c.user_id ORDER BY c.full_name')->fetchAll();
        }
    }
} else {
    $columns = $role === 'client'
        ? ['session_date' => 'Date & time', 'counsellor_name' => 'Counsellor', 'mode' => 'Mode', 'status' => 'Status']
        : ['session_date' => 'Date & time', 'client_name' => 'Client', 'counsellor_name' => 'Counsellor', 'mode' => 'Mode', 'status' => 'Status'];
    $baseQuery = 'SELECT s.id, s.session_date, s.mode, s.status, s.notes, s.decision_reason,
                         c.full_name AS client_name, co.full_name AS counsellor_name,
                         s.client_id, s.counsellor_id
                  FROM sessions s JOIN clients c ON c.id = s.client_id
                  JOIN counsellors co ON co.id = s.counsellor_id';
    if ($isForm && $editing) {
        $statement = $pdo->prepare($baseQuery . ' WHERE s.id = ?');
        $statement->execute([$editing]);
        $record = $statement->fetch() ?: [];
        if ($role === 'counsellor' && (int) ($record['counsellor_id'] ?? 0) !== (user_profile_id($pdo, 'counsellors') ?? 0)) {
            http_response_code(403);
            exit('This session does not belong to your counsellor account.');
        }
        if ($role === 'client' && (int) ($record['client_id'] ?? 0) !== (user_profile_id($pdo, 'clients') ?? 0)) {
            http_response_code(403);
            exit('This session does not belong to your account.');
        }
    } elseif (!$isForm) {
        if ($role === 'client') {
            $statement = $pdo->prepare($baseQuery . ' WHERE s.client_id = ? ORDER BY s.session_date DESC');
            $statement->execute([user_profile_id($pdo, 'clients') ?? 0]);
            $records = $statement->fetchAll();
        } elseif ($role === 'counsellor') {
            $statement = $pdo->prepare($baseQuery . ' WHERE s.counsellor_id = ? ORDER BY s.session_date DESC');
            $statement->execute([user_profile_id($pdo, 'counsellors') ?? 0]);
            $records = $statement->fetchAll();
        } else {
            $records = $pdo->query($baseQuery . ' ORDER BY s.session_date DESC')->fetchAll();
        }
    }
}

if ($isForm && $editing && !$record) {
    http_response_code(404);
    exit('Record not found.');
}

$canCreate = can_manage_records($entity) || ($entity === 'sessions' && $role === 'client');
$canEdit = can_manage_records($entity);
$userOptions = [];
$counsellorOptions = [];
$clientOptions = [];
if ($isForm && in_array($entity, ['clients', 'counsellors'], true)) {
    $accountRole = $entity === 'clients' ? 'client' : 'counsellor';
    $statement = $pdo->prepare('SELECT id, username, email FROM users WHERE role = ? ORDER BY username');
    $statement->execute([$accountRole]);
    $userOptions = $statement->fetchAll();
}
if ($isForm && $entity === 'sessions') {
    if ($role === 'admin') {
        $counsellorOptions = $pdo->query('SELECT id, full_name, specialization FROM counsellors ORDER BY full_name')->fetchAll();
        $clientOptions = $pdo->query('SELECT id, full_name FROM clients ORDER BY full_name')->fetchAll();
    } elseif ($role === 'counsellor') {
        $statement = $pdo->prepare('SELECT id, full_name, specialization FROM counsellors WHERE id = ?');
        $statement->execute([user_profile_id($pdo, 'counsellors') ?? 0]);
        $counsellorOptions = $statement->fetchAll();
        $statement = $pdo->prepare('SELECT DISTINCT c.id, c.full_name FROM clients c
            JOIN sessions s ON s.client_id = c.id
            WHERE s.counsellor_id = ? ORDER BY c.full_name');
        $statement->execute([user_profile_id($pdo, 'counsellors') ?? 0]);
        $clientOptions = $statement->fetchAll();
    } else {
        $statement = $pdo->prepare('SELECT id, full_name FROM clients WHERE user_id = ?');
        $statement->execute([$user['id']]);
        $clientOptions = $statement->fetchAll();
        $counsellorOptions = $pdo->query('SELECT id, full_name, specialization FROM counsellors ORDER BY full_name')->fetchAll();
    }
}
?>
<section class="page-shell records-page">
    <div class="page-heading">
        <div><a class="back-link" href="index.php?page=dashboard">← Dashboard</a><p class="eyebrow">MINDWELL DIRECTORY</p><h1><?= e($entityLabels[$entity]['title']) ?></h1><p class="muted"><?= e($entityLabels[$entity]['subtitle']) ?></p></div>
        <?php if (!$isForm && $canCreate): ?><a class="button" href="index.php?page=<?= e($entity) ?>&new=1"><?= $entity === 'sessions' && $role === 'client' ? 'Book a session' : 'Add ' . rtrim($entity, 's') ?> <span>+</span></a><?php endif; ?>
    </div>

    <?php if ($isForm): ?>
        <div class="form-panel">
            <div class="panel-heading"><div><p class="eyebrow"><?= $editing ? 'UPDATE RECORD' : 'NEW RECORD' ?></p><h2><?= $editing ? 'Edit ' . rtrim($entity, 's') : ($entity === 'sessions' ? 'Request a session' : 'Add ' . rtrim($entity, 's')) ?></h2></div></div>
            <form method="post" action="index.php" class="record-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="entity" value="<?= e($entity) ?>">
                <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing ?>"><?php endif; ?>
                <?php if ($entity === 'users'): ?>
                    <label>Username<input name="username" maxlength="60" minlength="3" value="<?= e($record['username'] ?? '') ?>" required></label>
                    <label>Email<input type="email" name="email" maxlength="190" value="<?= e($record['email'] ?? '') ?>" required></label>
                    <label>Role<select name="role" required><?php foreach (['client', 'counsellor', 'admin'] as $option): ?><option value="<?= e($option) ?>" <?= ($record['role'] ?? 'client') === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option><?php endforeach; ?></select></label>
                    <label>Password<?= $editing ? ' (leave blank to keep current)' : '' ?><input type="password" name="password" minlength="10" <?= $editing ? '' : 'required' ?> autocomplete="new-password"></label>
                <?php elseif ($entity === 'counsellors' || $entity === 'clients'): ?>
                    <label>Linked <?= $entity === 'clients' ? 'client' : 'counsellor' ?> account <span class="optional">(optional)</span><select name="user_id"><option value="">No linked login</option><?php foreach ($userOptions as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (string) ($record['user_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['username'] . ' — ' . $option['email']) ?></option><?php endforeach; ?></select></label>
                    <label>Full name<input name="full_name" maxlength="120" value="<?= e($record['full_name'] ?? '') ?>" required></label>
                    <?php if ($entity === 'counsellors'): ?><label>Specialization<input name="specialization" maxlength="120" value="<?= e($record['specialization'] ?? '') ?>" required></label><?php else: ?><label>Phone number<input type="tel" name="phone" maxlength="30" value="<?= e($record['phone'] ?? '') ?>"></label><?php endif; ?>
                    <label>Email<input type="email" name="email" maxlength="190" value="<?= e($record['email'] ?? '') ?>" required></label>
                <?php else: ?>
                    <label>Counsellor<select name="counsellor_id" required><?php foreach ($counsellorOptions as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (string) ($record['counsellor_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['full_name'] . (isset($option['specialization']) ? ' · ' . $option['specialization'] : '')) ?></option><?php endforeach; ?></select></label>
                    <label>Client<select name="client_id" required><?php foreach ($clientOptions as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (string) ($record['client_id'] ?? '') === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['full_name']) ?></option><?php endforeach; ?></select></label>
                    <label>Date and time<input type="datetime-local" name="session_date" value="<?= e(isset($record['session_date']) ? date('Y-m-d\TH:i', strtotime($record['session_date'])) : '') ?>" required></label>
                    <label>Session mode<select name="mode" required><?php foreach (['in_person' => 'In person', 'video' => 'Video call', 'phone' => 'Phone call'] as $value => $label): ?><option value="<?= e($value) ?>" <?= ($record['mode'] ?? 'video') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                    <?php if ($role !== 'client'): ?><label>Status<select name="status" required><?php foreach (['requested', 'confirmed', 'denied', 'completed', 'cancelled'] as $value): ?><option value="<?= e($value) ?>" <?= ($record['status'] ?? 'requested') === $value ? 'selected' : '' ?>><?= e(ucfirst($value)) ?></option><?php endforeach; ?></select></label>
                    <label class="field-wide">Reason for denial <span class="optional">(required when status is denied; shown to the client)</span><textarea name="decision_reason" rows="3" maxlength="500"><?= e($record['decision_reason'] ?? '') ?></textarea></label>
                    <label class="field-wide">Counsellor notes <span class="optional">(private to staff)</span><textarea name="notes" rows="5" maxlength="5000"><?= e($record['notes'] ?? '') ?></textarea></label>
                    <?php else: ?><p class="notice field-wide">Your booking will be marked as requested. Your counsellor can confirm it and add private notes.</p><?php endif; ?>
                <?php endif; ?>
                <div class="form-actions field-wide"><a class="button button-quiet" href="index.php?page=<?= e($entity) ?>">Cancel</a><button class="button" type="submit"><?= $entity === 'sessions' && $role === 'client' ? 'Request session' : 'Save changes' ?> <span>→</span></button></div>
            </form>
        </div>
    <?php else: ?>
        <?php if ($entity === 'sessions'): ?><div class="notice records-notice"><?= $role === 'client' ? 'Your notes are private to the counsellor and are not displayed here. If a request is denied, the reason will appear with its status.' : 'Select Edit on a booking to confirm it, deny it with a reason, or update private counsellor notes.' ?></div><?php endif; ?>
        <?php if ($entity === 'counsellors' && $role === 'admin'): ?>
            <div class="search-panel"><label for="counsellor-search">Find a counsellor</label><input id="counsellor-search" type="search" placeholder="Search by name or specialization" autocomplete="off"><div id="search-results" class="search-results" aria-live="polite"></div></div>
        <?php endif; ?>
        <div class="table-wrap">
            <?php if (!$records): ?><div class="empty-state"><span>✦</span><h3>Nothing to show yet</h3><p>When records are added, they’ll appear here.</p></div>
            <?php else: ?>
                <table><thead><tr><?php foreach ($columns as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><?php if ($canEdit): ?><th><span class="sr-only">Actions</span></th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach ($records as $row): ?>
                        <tr>
                            <?php foreach ($columns as $key => $label): ?><td>
                                <?php if ($key === 'status'): ?><span class="status status-<?= e($row[$key]) ?>"><?= e(ucfirst($row[$key])) ?></span><?php if ($row[$key] === 'denied' && !empty($row['decision_reason'])): ?><small class="decision-reason">Reason: <?= e($row['decision_reason']) ?></small><?php endif; ?>
                                <?php elseif ($key === 'mode'): ?><?= e(ucfirst(str_replace('_', ' ', $row[$key]))) ?>
                                <?php elseif ($key === 'role'): ?><span class="role-pill"><?= e(ucfirst($row[$key])) ?></span>
                                <?php elseif ($key === 'session_date'): ?><?= e(date('d/m/y · g:i A', strtotime($row[$key]))) ?>
                                <?php elseif ($key === 'created_at'): ?><?= e(date('d/m/y', strtotime($row[$key]))) ?>
                                <?php else: ?><?= e($row[$key] ?? '—') ?><?php endif; ?>
                            </td><?php endforeach; ?>
                            <?php if ($canEdit): ?><td class="row-actions">
                                <a class="text-link" href="index.php?page=<?= e($entity) ?>&edit=<?= (int) $row['id'] ?>">Edit</a>
                                <?php if ($entity !== 'sessions' || $role === 'admin'): ?><form method="post" action="index.php" class="inline-form" data-confirm="Delete this record? This action cannot be undone."><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="entity" value="<?= e($entity) ?>"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="text-button text-danger" type="submit">Delete</button></form><?php endif; ?>
                            </td><?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
