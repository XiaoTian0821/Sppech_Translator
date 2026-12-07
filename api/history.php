<?php
/**
 * Translation History API Endpoint
 * GET: List or search user's translation history
 * DELETE: Delete a specific translation record owned by the user
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireAuthAPI();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');

    if ($search !== '') {
        $stmt = $pdo->prepare(
            'SELECT id, source_language, target_language, original_text, translated_text, created_at
             FROM translations
             WHERE user_id = :user_id
               AND (original_text LIKE :search OR translated_text LIKE :search)
             ORDER BY created_at DESC'
        );
        $stmt->execute([
            'user_id' => $userId,
            'search'  => '%' . $search . '%',
        ]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, source_language, target_language, original_text, translated_text, created_at
             FROM translations
             WHERE user_id = :user_id
             ORDER BY created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
    }

    $records = $stmt->fetchAll();
    echo json_encode(['success' => true, 'data' => $records]);
    exit;
}

if ($method === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);
    $recordId = (int)($input['id'] ?? $_GET['id'] ?? 0);

    if ($recordId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid record ID.']);
        exit;
    }

    // Ensure the user can only delete their own record
    $stmt = $pdo->prepare('DELETE FROM translations WHERE id = :id AND user_id = :user_id');
    $stmt->execute([
        'id'      => $recordId,
        'user_id' => $userId,
    ]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Record deleted.']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Record not found or access denied.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
