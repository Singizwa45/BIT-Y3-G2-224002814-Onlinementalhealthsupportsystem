<?php
$user = current_user();
$roleLabel = ucfirst($user['role']);
$statement = $pdo->query('SELECT COUNT(*) FROM users');
$userCount = (int) $statement->fetchColumn();
$statement = $pdo->query('SELECT COUNT(*) FROM counsellors');
$counsellorCount = (int) $statement->fetchColumn();
$statement = $pdo->query('SELECT COUNT(*) FROM clients');
$clientCount = (int) $statement->fetchColumn();
$pendingRequestCount = 0;

if ($user['role'] === 'client') {
    $profileId = user_profile_id($pdo, 'clients');
    $statement = $pdo->prepare(
        'SELECT s.session_date, s.mode, s.status, s.decision_reason, c.full_name AS counsellor_name
         FROM sessions s JOIN counsellors c ON c.id = s.counsellor_id
         WHERE s.client_id = ? ORDER BY s.session_date DESC LIMIT 5'
    );
    $statement->execute([$profileId ?? 0]);
    $upcoming = $statement->fetchAll();
} elseif ($user['role'] === 'counsellor') {
    $profileId = user_profile_id($pdo, 'counsellors');
    $statement = $pdo->prepare("SELECT COUNT(*) FROM sessions WHERE counsellor_id = ? AND status = 'requested'");
    $statement->execute([$profileId ?? 0]);
    $pendingRequestCount = (int) $statement->fetchColumn();
    $statement = $pdo->prepare(
        'SELECT s.session_date, s.mode, s.status, s.decision_reason, c.full_name AS client_name
         FROM sessions s JOIN clients c ON c.id = s.client_id
         WHERE s.counsellor_id = ? ORDER BY s.session_date DESC LIMIT 5'
    );
    $statement->execute([$profileId ?? 0]);
    $upcoming = $statement->fetchAll();
} else {
    $pendingRequestCount = (int) $pdo->query("SELECT COUNT(*) FROM sessions WHERE status = 'requested'")->fetchColumn();
    $statement = $pdo->query(
        'SELECT s.session_date, s.mode, s.status, s.decision_reason, c.full_name AS client_name, co.full_name AS counsellor_name
         FROM sessions s JOIN clients c ON c.id = s.client_id
         JOIN counsellors co ON co.id = s.counsellor_id
         ORDER BY s.session_date DESC LIMIT 5'
    );
    $upcoming = $statement->fetchAll();
}
?>
<section class="dashboard-page page-shell">
    <div class="dashboard-heading">
        <div><p class="eyebrow">YOUR MINDWELL SPACE</p><h1>Good to see you, <?= e($user['username']) ?>.</h1><p class="muted">Here’s a little overview of your support journey.</p></div>
        <span class="role-pill"><?= e($roleLabel) ?> account</span>
    </div>
    <?php if ($user['role'] === 'admin'): ?>
        <div class="stats-grid">
            <a class="stat-card" href="index.php?page=users"><span>Registered users</span><strong><?= $userCount ?></strong><small>Manage accounts <b>→</b></small></a>
            <a class="stat-card" href="index.php?page=counsellors"><span>Counsellors</span><strong><?= $counsellorCount ?></strong><small>View counsellors <b>→</b></small></a>
            <a class="stat-card" href="index.php?page=clients"><span>Clients</span><strong><?= $clientCount ?></strong><small>View clients <b>→</b></small></a>
            <a class="stat-card" href="index.php?page=sessions"><span>Session records</span><strong><?= (int) $pdo->query('SELECT COUNT(*) FROM sessions')->fetchColumn() ?></strong><small>Manage sessions <b>→</b></small></a>
            <a class="stat-card stat-card-pending" href="index.php?page=sessions"><span>Sessions to review</span><strong><?= $pendingRequestCount ?></strong><small>Confirm or deny requests <b>→</b></small></a>
        </div>
    <?php else: ?>
        <div class="dashboard-welcome">
            <span class="welcome-icon">♡</span>
            <div><h2><?= $user['role'] === 'client' ? 'Your next step can start today.' : 'Your counselling dashboard' ?></h2><p><?= $user['role'] === 'client' ? 'Browse counsellors and request a session when you are ready.' : 'You have ' . $pendingRequestCount . ' booking request' . ($pendingRequestCount === 1 ? '' : 's') . ' to review.' ?></p></div>
            <?php if ($user['role'] === 'client'): ?><a class="button" href="index.php?page=sessions&new=1">Book a session <span>→</span></a><?php else: ?><a class="button" href="index.php?page=sessions">Review bookings <span>→</span></a><?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="dashboard-lower">
        <div class="panel">
            <div class="panel-heading"><div><p class="eyebrow">RECENT ACTIVITY</p><h2><?= $user['role'] === 'client' ? 'Your sessions' : 'Recent sessions' ?></h2></div><a class="text-link" href="index.php?page=sessions">View all →</a></div>
            <?php if (!$upcoming): ?>
                <div class="empty-state"><span>✦</span><h3>No sessions just yet</h3><p><?= $user['role'] === 'client' ? 'When you book a session, it will appear here.' : 'New bookings will show up here.' ?></p></div>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($upcoming as $session): ?>
                        <article class="activity-item"><span class="activity-date"><?= e(date('d/m/y', strtotime($session['session_date']))) ?></span><div><strong><?= e($user['role'] === 'client' ? $session['counsellor_name'] : ($user['role'] === 'counsellor' ? $session['client_name'] : $session['client_name'] . ' · ' . $session['counsellor_name'])) ?></strong><small><?= e(ucfirst(str_replace('_', ' ', $session['mode']))) ?> · <?= e(date('g:i A', strtotime($session['session_date']))) ?></small></div><span class="status status-<?= e($session['status']) ?>"><?= e(ucfirst($session['status'])) ?></span></article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <aside class="wellbeing-card"><span class="wellbeing-flower">✳</span><p class="eyebrow">A GENTLE REMINDER</p><h2>Progress doesn't have to be perfect.</h2><p>Showing up for yourself is enough. Take things one moment at a time.</p><span class="wellbeing-sign">With care, MindWell</span></aside>
    </div>
</section>
