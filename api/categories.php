<?php
// ─────────────────────────────────────────────
//  TaskFlow · Categories API  (api/categories.php)
// ─────────────────────────────────────────────
require_once '../includes/auth.php';
requireAuth();
require_once '../includes/db.php';

$uid    = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($method === 'POST') {
    switch ($action) {
        case 'create':
            $name  = htmlspecialchars(trim($_POST['name'] ?? ''), ENT_QUOTES);
            $color = preg_match('/^#[0-9A-Fa-f]{6}$/', $_POST['color'] ?? '') ? $_POST['color'] : '#6C63FF';
            if (!$name) jsonResponse(['error' => 'Name required'], 400);

            // Limit categories per user
            $cnt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE user_id=?");
            $cnt->execute([$uid]);
            if ((int)$cnt->fetchColumn() >= 20) jsonResponse(['error' => 'Max 20 categories'], 400);

            $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)");
            $stmt->execute([$uid, $name, $color]);
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'category' => ['id' => $id, 'name' => $name, 'color' => $color, 'task_count' => 0]]);
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("DELETE FROM categories WHERE id=? AND user_id=?")->execute([$id, $uid]);
            jsonResponse(['success' => true]);
            break;

        default:
            jsonResponse(['error' => 'Unknown action'], 400);
    }
} elseif ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(t.id) AS task_count
        FROM categories c LEFT JOIN tasks t ON t.category_id=c.id AND t.status='pending'
        WHERE c.user_id=? GROUP BY c.id ORDER BY c.name ASC
    ");
    $stmt->execute([$uid]);
    jsonResponse(['categories' => $stmt->fetchAll()]);
} else {
    jsonResponse(['error' => 'Method not allowed'], 405);
}
