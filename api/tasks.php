<?php
// ─────────────────────────────────────────────
//  TaskFlow · Tasks API  (api/tasks.php)
// ─────────────────────────────────────────────
require_once '../includes/auth.php';
requireAuth();
require_once '../includes/db.php';

$uid = $_SESSION['user_id'];

// ── Determine method ───────────────────────────
$method  = $_SERVER['REQUEST_METHOD'];
$action  = $_POST['action'] ?? $_GET['action'] ?? '';
$task_id = (int)($_POST['task_id'] ?? $_GET['id'] ?? 0);

// ── Helpers ────────────────────────────────────
function sanitize(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// ── Route ──────────────────────────────────────
if ($method === 'POST') {
    switch ($action) {
        // CREATE
        case 'create':
            $title       = sanitize($_POST['title'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $priority    = in_array($_POST['priority'] ?? '', ['low','medium','high'])
                           ? $_POST['priority'] : 'medium';
            $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
            $due_date    = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

            if (!$title) jsonResponse(['error' => 'Title is required'], 400);

            // Validate category belongs to user
            if ($category_id) {
                $chk = $pdo->prepare("SELECT id FROM categories WHERE id=? AND user_id=?");
                $chk->execute([$category_id, $uid]);
                if (!$chk->fetch()) $category_id = null;
            }

            $stmt = $pdo->prepare("
                INSERT INTO tasks (user_id, category_id, title, description, priority, due_date)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$uid, $category_id, $title, $description, $priority, $due_date]);
            $newId = $pdo->lastInsertId();

            // Fetch full task with category
            $stmt2 = $pdo->prepare("
                SELECT t.*, c.name AS category_name, c.color AS category_color
                FROM tasks t LEFT JOIN categories c ON t.category_id=c.id
                WHERE t.id=?
            ");
            $stmt2->execute([$newId]);
            jsonResponse(['success' => true, 'task' => $stmt2->fetch()]);
            break;

        // UPDATE
        case 'update':
            if (!$task_id) jsonResponse(['error' => 'Task ID required'], 400);
            // Verify ownership
            $own = $pdo->prepare("SELECT id FROM tasks WHERE id=? AND user_id=?");
            $own->execute([$task_id, $uid]);
            if (!$own->fetch()) jsonResponse(['error' => 'Not found'], 404);

            $title       = sanitize($_POST['title'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $priority    = in_array($_POST['priority'] ?? '', ['low','medium','high'])
                           ? $_POST['priority'] : 'medium';
            $category_id = (int)($_POST['category_id'] ?? 0) ?: null;
            $due_date    = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

            if (!$title) jsonResponse(['error' => 'Title required'], 400);

            $stmt = $pdo->prepare("
                UPDATE tasks SET title=?, description=?, priority=?, category_id=?,
                due_date=?, updated_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=?
            ");
            $stmt->execute([$title,$description,$priority,$category_id,$due_date,$task_id,$uid]);
            jsonResponse(['success' => true]);
            break;

        // TOGGLE STATUS
        case 'toggle':
            if (!$task_id) jsonResponse(['error' => 'Task ID required'], 400);
            $own = $pdo->prepare("SELECT status FROM tasks WHERE id=? AND user_id=?");
            $own->execute([$task_id, $uid]);
            $row = $own->fetch();
            if (!$row) jsonResponse(['error' => 'Not found'], 404);

            $newStatus = $row['status'] === 'completed' ? 'pending' : 'completed';
            $pdo->prepare("UPDATE tasks SET status=?, updated_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=?")
                ->execute([$newStatus, $task_id, $uid]);
            jsonResponse(['success' => true, 'status' => $newStatus]);
            break;

        // DELETE
        case 'delete':
            if (!$task_id) jsonResponse(['error' => 'Task ID required'], 400);
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id=? AND user_id=?");
            $stmt->execute([$task_id, $uid]);
            if ($stmt->rowCount() === 0) jsonResponse(['error' => 'Not found'], 404);
            jsonResponse(['success' => true]);
            break;

        default:
            jsonResponse(['error' => 'Unknown action'], 400);
    }
}

// GET — list tasks (optional filter)
elseif ($method === 'GET') {
    $sort   = $_GET['sort'] ?? 'created_at';
    $filter = $_GET['filter'] ?? 'all';
    $search = trim($_GET['search'] ?? '');

    $where  = 'WHERE t.user_id = :uid';
    $params = [':uid' => $uid];

    if ($filter === 'pending')   { $where .= " AND t.status='pending'"; }
    if ($filter === 'completed') { $where .= " AND t.status='completed'"; }
    if ($filter === 'high')      { $where .= " AND t.priority='high'"; }
    if ($filter === 'today')     { $where .= " AND t.due_date = DATE('now')"; }
    if ($filter === 'overdue')   { $where .= " AND t.due_date < DATE('now') AND t.status='pending'"; }
    if ($filter === 'category' && isset($_GET['category_id'])) {
        $where .= " AND t.category_id = :cat_id";
        $params[':cat_id'] = (int)$_GET['category_id'];
    }
    if ($search) {
        $where .= " AND (t.title LIKE :s OR t.description LIKE :s)";
        $params[':s'] = "%$search%";
    }

    $allowed = ['created_at','due_date','priority','title'];
    if (!in_array($sort, $allowed)) $sort = 'created_at';
    $order = $sort === 'priority'
        ? "CASE t.priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END"
        : "t.$sort DESC";

    $stmt = $pdo->prepare("
        SELECT t.*, c.name AS category_name, c.color AS category_color
        FROM tasks t LEFT JOIN categories c ON t.category_id=c.id
        $where ORDER BY t.status ASC, $order
    ");
    $stmt->execute($params);
    jsonResponse(['tasks' => $stmt->fetchAll()]);
}

else {
    jsonResponse(['error' => 'Method not allowed'], 405);
}
