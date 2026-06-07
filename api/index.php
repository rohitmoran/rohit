<?php
require_once __DIR__ . '/../includes/session_polyfill.php';
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Auto-login demo user if not logged in
if (!isset($_SESSION['user_id'])) {
    $demo = $pdo->query("SELECT * FROM users WHERE email = 'demo@taskflow.io'")->fetch();
    if ($demo) {
        $_SESSION['user_id'] = $demo['id'];
        $_SESSION['user_name'] = $demo['name'];
        $_SESSION['user_email'] = $demo['email'];
    }
}

$user = getCurrentUser($pdo);
$stats = getStats($pdo, $user['id']);
$tasks = getTasks($pdo, $user['id']);
$categories = getCategories($pdo, $user['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TaskFlow — Smart Task Manager</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <div class="logo">
      <span class="logo-icon">⚡</span>
      <span class="logo-text">TaskFlow</span>
    </div>
    <button class="sidebar-toggle" id="sidebarToggle">☰</button>
  </div>

  <nav class="sidebar-nav">
    <a href="#" class="nav-item active" data-view="dashboard">
      <span class="nav-icon">◉</span><span class="nav-label">Dashboard</span>
    </a>
    <a href="#" class="nav-item" data-view="tasks">
      <span class="nav-icon">▦</span><span class="nav-label">All Tasks</span>
    </a>
    <a href="#" class="nav-item" data-view="today">
      <span class="nav-icon">◈</span><span class="nav-label">Today</span>
    </a>
    <a href="#" class="nav-item" data-view="upcoming">
      <span class="nav-icon">◷</span><span class="nav-label">Upcoming</span>
    </a>
  </nav>

  <div class="sidebar-categories">
    <p class="sidebar-section-title">Categories</p>
    <?php foreach ($categories as $cat): ?>
    <a href="#" class="nav-item category-item" data-category="<?= $cat['id'] ?>">
      <span class="cat-dot" style="background:<?= htmlspecialchars($cat['color']) ?>"></span>
      <span class="nav-label"><?= htmlspecialchars($cat['name']) ?></span>
      <span class="cat-count"><?= $cat['task_count'] ?></span>
    </a>
    <?php endforeach; ?>
    <button class="add-category-btn" id="addCategoryBtn">+ Add Category</button>
  </div>

  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
    <div class="user-info">
      <p class="user-name"><?= htmlspecialchars($user['name']) ?></p>
      <p class="user-email"><?= htmlspecialchars($user['email']) ?></p>
    </div>
    <a href="logout.php" class="logout-btn" title="Logout">⏏</a>
  </div>
</aside>

<!-- MAIN CONTENT -->
<main class="main-content" id="mainContent">

  <!-- TOP BAR -->
  <header class="topbar">
    <div class="topbar-left">
      <h1 class="page-title" id="pageTitle">Dashboard</h1>
      <p class="page-subtitle" id="pageSubtitle">
        <?= date('l, F j') ?> · <?= $stats['total'] ?> tasks total
      </p>
    </div>
    <div class="topbar-right">
      <div class="search-wrapper">
        <span class="search-icon">⌕</span>
        <input type="text" class="search-input" id="searchInput" placeholder="Search tasks...">
      </div>
      <button class="btn-primary" id="newTaskBtn">+ New Task</button>
    </div>
  </header>

  <!-- STATS CARDS -->
  <section class="stats-grid" id="statsSection">
    <div class="stat-card stat-total">
      <div class="stat-icon">◉</div>
      <div class="stat-info">
        <span class="stat-value"><?= $stats['total'] ?></span>
        <span class="stat-label">Total Tasks</span>
      </div>
      <div class="stat-ring" style="--pct:100%"></div>
    </div>
    <div class="stat-card stat-done">
      <div class="stat-icon">✓</div>
      <div class="stat-info">
        <span class="stat-value"><?= $stats['completed'] ?></span>
        <span class="stat-label">Completed</span>
      </div>
      <div class="stat-ring" style="--pct:<?= $stats['total'] ? round($stats['completed']/$stats['total']*100) : 0 ?>%"></div>
    </div>
    <div class="stat-card stat-pending">
      <div class="stat-icon">◷</div>
      <div class="stat-info">
        <span class="stat-value"><?= $stats['pending'] ?></span>
        <span class="stat-label">In Progress</span>
      </div>
      <div class="stat-ring" style="--pct:<?= $stats['total'] ? round($stats['pending']/$stats['total']*100) : 0 ?>%"></div>
    </div>
    <div class="stat-card stat-overdue">
      <div class="stat-icon">!</div>
      <div class="stat-info">
        <span class="stat-value"><?= $stats['overdue'] ?></span>
        <span class="stat-label">Overdue</span>
      </div>
      <div class="stat-ring" style="--pct:<?= $stats['total'] ? round($stats['overdue']/$stats['total']*100) : 0 ?>%"></div>
    </div>
  </section>

  <!-- PROGRESS BAR -->
  <section class="progress-section">
    <div class="progress-header">
      <span>Overall Progress</span>
      <span class="progress-pct"><?= $stats['total'] ? round($stats['completed']/$stats['total']*100) : 0 ?>%</span>
    </div>
    <div class="progress-track">
      <div class="progress-fill" style="width: <?= $stats['total'] ? round($stats['completed']/$stats['total']*100) : 0 ?>%"></div>
    </div>
  </section>

  <!-- TASKS TABLE -->
  <section class="tasks-section">
    <div class="tasks-header">
      <div class="tasks-filters">
        <button class="filter-btn active" data-filter="all">All</button>
        <button class="filter-btn" data-filter="pending">Active</button>
        <button class="filter-btn" data-filter="completed">Done</button>
        <button class="filter-btn" data-filter="high">High Priority</button>
      </div>
      <div class="tasks-sort">
        <select class="sort-select" id="sortSelect">
          <option value="created_at">Newest First</option>
          <option value="due_date">Due Date</option>
          <option value="priority">Priority</option>
          <option value="title">Name A-Z</option>
        </select>
      </div>
    </div>

    <div class="tasks-list" id="tasksList">
      <?php if (empty($tasks)): ?>
      <div class="empty-state">
        <div class="empty-icon">◎</div>
        <p>No tasks yet. Create your first task!</p>
      </div>
      <?php else: ?>
      <?php foreach ($tasks as $task): ?>
      <div class="task-item <?= $task['status'] === 'completed' ? 'task-done' : '' ?> priority-<?= $task['priority'] ?>"
           data-id="<?= $task['id'] ?>"
           data-status="<?= $task['status'] ?>"
           data-priority="<?= $task['priority'] ?>">
        <button class="task-check <?= $task['status'] === 'completed' ? 'checked' : '' ?>"
                onclick="toggleTask(<?= $task['id'] ?>)">
          <?= $task['status'] === 'completed' ? '✓' : '' ?>
        </button>
        <div class="task-body">
          <p class="task-title"><?= htmlspecialchars($task['title']) ?></p>
          <?php if ($task['description']): ?>
          <p class="task-desc"><?= htmlspecialchars($task['description']) ?></p>
          <?php endif; ?>
          <div class="task-meta">
            <?php if ($task['category_name']): ?>
            <span class="task-cat" style="background:<?= $task['category_color'] ?>22;color:<?= $task['category_color'] ?>">
              <?= htmlspecialchars($task['category_name']) ?>
            </span>
            <?php endif; ?>
            <?php if ($task['due_date']): ?>
            <span class="task-due <?= strtotime($task['due_date']) < time() && $task['status'] !== 'completed' ? 'overdue' : '' ?>">
              ◷ <?= date('M j', strtotime($task['due_date'])) ?>
            </span>
            <?php endif; ?>
            <span class="task-priority priority-badge-<?= $task['priority'] ?>">
              <?= ucfirst($task['priority']) ?>
            </span>
          </div>
        </div>
        <div class="task-actions">
          <button class="task-action-btn" onclick="editTask(<?= $task['id'] ?>, <?= htmlspecialchars(json_encode($task)) ?>)" title="Edit">✎</button>
          <button class="task-action-btn danger" onclick="deleteTask(<?= $task['id'] ?>)" title="Delete">✕</button>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
</main>

<!-- TASK MODAL -->
<div class="modal-overlay" id="taskModal">
  <div class="modal">
    <div class="modal-header">
      <h2 class="modal-title" id="modalTitle">New Task</h2>
      <button class="modal-close" id="modalClose">✕</button>
    </div>
    <form id="taskForm" method="POST" action="api/tasks.php">
      <input type="hidden" name="action" id="formAction" value="create">
      <input type="hidden" name="task_id" id="formTaskId" value="">

      <div class="form-group">
        <label class="form-label">Task Title *</label>
        <input type="text" name="title" id="formTitle" class="form-input" placeholder="What needs to be done?" required>
      </div>

      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" id="formDesc" class="form-textarea" placeholder="Add details..."></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Priority</label>
          <select name="priority" id="formPriority" class="form-select">
            <option value="low">Low</option>
            <option value="medium" selected>Medium</option>
            <option value="high">High</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category_id" id="formCategory" class="form-select">
            <option value="">None</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Due Date</label>
        <input type="date" name="due_date" id="formDueDate" class="form-input">
      </div>

      <div class="form-actions">
        <button type="button" class="btn-secondary" id="cancelBtn">Cancel</button>
        <button type="submit" class="btn-primary" id="submitBtn">Create Task</button>
      </div>
    </form>
  </div>
</div>

<!-- CATEGORY MODAL -->
<div class="modal-overlay" id="categoryModal">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h2 class="modal-title">New Category</h2>
      <button class="modal-close" id="catModalClose">✕</button>
    </div>
    <form id="categoryForm" method="POST" action="api/categories.php">
      <input type="hidden" name="action" value="create">
      <div class="form-group">
        <label class="form-label">Category Name</label>
        <input type="text" name="name" class="form-input" placeholder="e.g. Personal, Work..." required>
      </div>
      <div class="form-group">
        <label class="form-label">Color</label>
        <div class="color-picker">
          <?php
          $colors = ['#FF6B6B','#4ECDC4','#45B7D1','#96E6A1','#DDA0DD','#FFD93D','#FF8C42','#6C63FF'];
          foreach ($colors as $c): ?>
          <label class="color-opt">
            <input type="radio" name="color" value="<?= $c ?>" <?= $c === '#6C63FF' ? 'checked' : '' ?>>
            <span class="color-swatch" style="background:<?= $c ?>"></span>
          </label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-actions">
        <button type="button" class="btn-secondary" id="cancelCatBtn">Cancel</button>
        <button type="submit" class="btn-primary">Create</button>
      </div>
    </form>
  </div>
</div>

<!-- TOAST -->
<div class="toast" id="toast"></div>

<script src="assets/js/app.js"></script>
</body>
</html>
