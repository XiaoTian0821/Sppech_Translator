<?php
require_once __DIR__ . '/includes/auth_check.php';
requireAuth();

$languages = SUPPORTED_LANGUAGES;
$pageTitle = 'Translation History';
$extraScripts = ['history.js'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Translation History</h2>
        <p class="text-muted small mb-0">Search, review, or delete your past translations.</p>
    </div>
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary btn-sm">
        <i class="bi bi-mic-fill me-1"></i> New Translation
    </a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="searchInput" class="form-control" placeholder="Search original or translated text...">
            <button type="button" id="clearSearchBtn" class="btn btn-outline-secondary">Clear</button>
        </div>
    </div>
</div>

<div id="historyAlert" class="alert d-none" role="alert"></div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Languages</th>
                        <th>Original Text</th>
                        <th>Translated Text</th>
                        <th>Date &amp; Time</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody">
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Loading history...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.SUPPORTED_LANGUAGES = <?= json_encode($languages) ?>;
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
