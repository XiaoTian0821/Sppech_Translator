<?php
require_once __DIR__ . '/includes/auth_check.php';
requireAuth();
require_once __DIR__ . '/config/database.php';

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$languages = SUPPORTED_LANGUAGES;

// 1. Total translations
$stmtTotal = $pdo->prepare('SELECT COUNT(*) AS total FROM translations WHERE user_id = :user_id');
$stmtTotal->execute(['user_id' => $userId]);
$totalTranslations = (int)$stmtTotal->fetch()['total'];

// 2. Most frequently used target languages
$stmtLangs = $pdo->prepare(
    'SELECT target_language, COUNT(*) AS usage_count
     FROM translations
     WHERE user_id = :user_id
     GROUP BY target_language
     ORDER BY usage_count DESC
     LIMIT 3'
);
$stmtLangs->execute(['user_id' => $userId]);
$frequentLanguages = $stmtLangs->fetchAll();

// 3. Recent translation activities
$stmtRecent = $pdo->prepare(
    'SELECT id, source_language, target_language, original_text, translated_text, created_at
     FROM translations
     WHERE user_id = :user_id
     ORDER BY created_at DESC
     LIMIT 5'
);
$stmtRecent->execute(['user_id' => $userId]);
$recentTranslations = $stmtRecent->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-speedometer2 text-primary me-2"></i>Dashboard</h2>
        <p class="text-muted small mb-0">Welcome back, <?= e($_SESSION['username']) ?>!</p>
    </div>
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary">
        <i class="bi bi-mic-fill me-1"></i> Open Speech Translator
    </a>
</div>

<!-- Stats Row -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3 fs-3">
                    <i class="bi bi-translate"></i>
                </div>
                <div>
                    <div class="text-muted small fw-semibold">Total Translations</div>
                    <div class="fs-3 fw-bold"><?= $totalTranslations ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm stat-card h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold mb-2">Most Frequent Target Languages</div>
                <?php if (empty($frequentLanguages)): ?>
                    <div class="text-muted small">No translations yet.</div>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($frequentLanguages as $row): ?>
                            <?php $langName = $languages[$row['target_language']]['name'] ?? strtoupper($row['target_language']); ?>
                            <span class="badge bg-info text-dark">
                                <?= e($langName) ?> (<?= (int)$row['usage_count'] ?>)
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm stat-card h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div class="text-muted small fw-semibold mb-2">Quick Actions</div>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-primary btn-sm flex-grow-1">
                        <i class="bi bi-mic me-1"></i> Translate
                    </a>
                    <a href="<?= BASE_URL ?>/history.php" class="btn btn-outline-secondary btn-sm flex-grow-1">
                        <i class="bi bi-clock-history me-1"></i> History
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Translation Activities -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Recent Translation Activities</span>
        <a href="<?= BASE_URL ?>/history.php" class="btn btn-sm btn-link text-decoration-none">View All</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentTranslations)): ?>
            <div class="p-4 text-center text-muted">
                No translations recorded yet. <a href="<?= BASE_URL ?>/index.php">Start translating!</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Languages</th>
                            <th>Original Text</th>
                            <th>Translated Text</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTranslations as $item): ?>
                            <?php
                            $srcName = $languages[$item['source_language']]['name'] ?? strtoupper($item['source_language']);
                            $tgtName = $languages[$item['target_language']]['name'] ?? strtoupper($item['target_language']);
                            ?>
                            <tr>
                                <td class="text-nowrap">
                                    <span class="badge bg-secondary"><?= e($srcName) ?></span>
                                    <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                    <span class="badge bg-primary"><?= e($tgtName) ?></span>
                                </td>
                                <td><?= e(mb_strimwidth($item['original_text'], 0, 60, '...')) ?></td>
                                <td><?= e(mb_strimwidth($item['translated_text'], 0, 60, '...')) ?></td>
                                <td class="text-muted small text-nowrap"><?= e(date('M d, Y H:i', strtotime($item['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
