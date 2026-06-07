<?php
require_once __DIR__ . '/session_polyfill.php';
// ─────────────────────────────────────────────
//  TaskFlow · Auth & Data Helpers
// ─────────────────────────────────────────────

function getCurrentUser(PDO $pdo): array {
    global $_SESSION;
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    return $user;
}

function getStats(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("
        SELECT
          COUNT(*) AS total,
          SUM(status='completed') AS completed,
          SUM(status='pending') AS pending,
          SUM(status='pending' AND due_date < DATE('now')) AS overdue
        FROM tasks WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return [
        'total'     => (int)($row['total'] ?? 0),
        'completed' => (int)($row['completed'] ?? 0),
        'pending'   => (int)($row['pending'] ?? 0),
        'overdue'   => (int)($row['overdue'] ?? 0),
    ];
}

function getTasks(PDO $pdo, int $userId, string $sort = 'created_at'): array {
    $allowed = ['created_at', 'due_date', 'priority', 'title'];
    if (!in_array($sort, $allowed)) $sort = 'created_at';

    $order = $sort === 'priority'
        ? "CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END ASC"
        : "t.$sort DESC";

    $stmt = $pdo->prepare("
        SELECT t.*, c.name AS category_name, c.color AS category_color
        FROM tasks t
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.user_id = ?
        ORDER BY t.status ASC, $order
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getCategories(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(t.id) AS task_count
        FROM categories c
        LEFT JOIN tasks t ON t.category_id = c.id AND t.status = 'pending'
        WHERE c.user_id = ?
        GROUP BY c.id
        ORDER BY c.name ASC
    ");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function requireAuth(): void {
    session_start();
    global $_SESSION;
    if (!isset($_SESSION['user_id'])) {
        jsonResponse(['error' => 'Unauthorized'], 401);
    }
}
