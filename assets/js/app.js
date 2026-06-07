/* ═══════════════════════════════════════════
   TaskFlow · Frontend JS
═══════════════════════════════════════════ */

// ── State ──────────────────────────────────
const state = {
  filter: 'all',
  search: '',
  sort: 'created_at',
  editingId: null,
};

// ── DOM refs ───────────────────────────────
const tasksList     = document.getElementById('tasksList');
const taskModal     = document.getElementById('taskModal');
const categoryModal = document.getElementById('categoryModal');
const taskForm      = document.getElementById('taskForm');
const categoryForm  = document.getElementById('categoryForm');
const searchInput   = document.getElementById('searchInput');
const sortSelect    = document.getElementById('sortSelect');
const toast         = document.getElementById('toast');
const sidebar       = document.getElementById('sidebar');

// ── Toast ──────────────────────────────────
let toastTimer;
function showToast(msg, type = 'success') {
  clearTimeout(toastTimer);
  toast.textContent = msg;
  toast.className = `toast show ${type}`;
  toastTimer = setTimeout(() => toast.classList.remove('show'), 3000);
}

// ── Modals ─────────────────────────────────
function openModal(modal) {
  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(modal) {
  modal.classList.remove('open');
  document.body.style.overflow = '';
}

// Task modal open (new)
document.getElementById('newTaskBtn').addEventListener('click', () => {
  document.getElementById('modalTitle').textContent  = 'New Task';
  document.getElementById('formAction').value        = 'create';
  document.getElementById('formTaskId').value        = '';
  document.getElementById('submitBtn').textContent   = 'Create Task';
  taskForm.reset();
  state.editingId = null;
  openModal(taskModal);
});

document.getElementById('modalClose').addEventListener('click', () => closeModal(taskModal));
document.getElementById('cancelBtn').addEventListener('click', () => closeModal(taskModal));
document.getElementById('catModalClose').addEventListener('click', () => closeModal(categoryModal));
document.getElementById('cancelCatBtn').addEventListener('click', () => closeModal(categoryModal));
document.getElementById('addCategoryBtn').addEventListener('click', () => openModal(categoryModal));

// Close on backdrop click
[taskModal, categoryModal].forEach(m => {
  m.addEventListener('click', e => { if (e.target === m) closeModal(m); });
});

// ── Edit Task ──────────────────────────────
window.editTask = function(id, task) {
  document.getElementById('modalTitle').textContent      = 'Edit Task';
  document.getElementById('formAction').value            = 'update';
  document.getElementById('formTaskId').value            = id;
  document.getElementById('formTitle').value             = task.title || '';
  document.getElementById('formDesc').value              = task.description || '';
  document.getElementById('formPriority').value          = task.priority || 'medium';
  document.getElementById('formCategory').value          = task.category_id || '';
  document.getElementById('formDueDate').value           = task.due_date ? task.due_date.slice(0,10) : '';
  document.getElementById('submitBtn').textContent       = 'Save Changes';
  state.editingId = id;
  openModal(taskModal);
};

// ── Toggle Task ────────────────────────────
window.toggleTask = async function(id) {
  const item  = document.querySelector(`.task-item[data-id="${id}"]`);
  const btn   = item?.querySelector('.task-check');
  const fd    = new FormData();
  fd.append('action', 'toggle');
  fd.append('task_id', id);

  try {
    const res  = await fetch('api/tasks.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
      // Optimistic UI
      if (data.status === 'completed') {
        btn.classList.add('checked');
        btn.textContent = '✓';
        item.classList.add('task-done');
        item.dataset.status = 'completed';
      } else {
        btn.classList.remove('checked');
        btn.textContent = '';
        item.classList.remove('task-done');
        item.dataset.status = 'pending';
      }
      updateStats();
      applyClientFilter();
    }
  } catch { showToast('Network error', 'error'); }
};

// ── Delete Task ────────────────────────────
window.deleteTask = async function(id) {
  if (!confirm('Delete this task?')) return;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('task_id', id);

  try {
    const res  = await fetch('api/tasks.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
      const el = document.querySelector(`.task-item[data-id="${id}"]`);
      if (el) {
        el.style.opacity = '0';
        el.style.transform = 'translateX(-20px)';
        el.style.transition = 'all 0.3s ease';
        setTimeout(() => el.remove(), 300);
      }
      showToast('Task deleted');
      updateStats();
    }
  } catch { showToast('Network error', 'error'); }
};

// ── Submit Task Form ───────────────────────
taskForm.addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('submitBtn');
  btn.textContent = '...';
  btn.disabled = true;

  try {
    const res  = await fetch('api/tasks.php', { method: 'POST', body: new FormData(taskForm) });
    const data = await res.json();

    if (data.success) {
      closeModal(taskModal);
      showToast(state.editingId ? 'Task updated ✓' : 'Task created ✓');
      // Reload the task list from server
      await loadTasks();
      updateStats();
    } else {
      showToast(data.error || 'Error saving task', 'error');
    }
  } catch { showToast('Network error', 'error'); }
  finally {
    btn.disabled = false;
    btn.textContent = state.editingId ? 'Save Changes' : 'Create Task';
  }
});

// ── Submit Category Form ───────────────────
categoryForm.addEventListener('submit', async e => {
  e.preventDefault();
  try {
    const res  = await fetch('api/categories.php', { method: 'POST', body: new FormData(categoryForm) });
    const data = await res.json();
    if (data.success) {
      closeModal(categoryModal);
      categoryForm.reset();
      showToast('Category created ✓');
      addCategoryToSidebar(data.category);
      addCategoryToSelect(data.category);
    } else {
      showToast(data.error || 'Error', 'error');
    }
  } catch { showToast('Network error', 'error'); }
});

function addCategoryToSidebar(cat) {
  const nav = document.querySelector('.sidebar-categories');
  const btn = document.getElementById('addCategoryBtn');
  const el  = document.createElement('a');
  el.className = 'nav-item category-item';
  el.dataset.category = cat.id;
  el.setAttribute('href', '#');
  el.innerHTML = `
    <span class="cat-dot" style="background:${cat.color}"></span>
    <span class="nav-label">${cat.name}</span>
    <span class="cat-count">0</span>`;
  el.addEventListener('click', e => { e.preventDefault(); filterByCategory(cat.id, el); });
  nav.insertBefore(el, btn);
}

function addCategoryToSelect(cat) {
  const sel = document.getElementById('formCategory');
  const opt = document.createElement('option');
  opt.value = cat.id;
  opt.textContent = cat.name;
  sel.appendChild(opt);
}

// ── Load Tasks ─────────────────────────────
async function loadTasks() {
  const params = new URLSearchParams({
    filter: state.filter,
    sort:   state.sort,
    search: state.search,
  });

  try {
    const res  = await fetch(`api/tasks.php?${params}`);
    const data = await res.json();
    if (data.tasks !== undefined) {
      renderTasks(data.tasks);
    }
  } catch { showToast('Failed to load tasks', 'error'); }
}

function renderTasks(tasks) {
  if (!tasks.length) {
    tasksList.innerHTML = `
      <div class="empty-state">
        <div class="empty-icon">◎</div>
        <p>No tasks found</p>
      </div>`;
    return;
  }

  tasksList.innerHTML = tasks.map((t, i) => `
    <div class="task-item ${t.status === 'completed' ? 'task-done' : ''} priority-${t.priority}"
         data-id="${t.id}" data-status="${t.status}" data-priority="${t.priority}"
         style="--i:${i}">
      <button class="task-check ${t.status === 'completed' ? 'checked' : ''}"
              onclick="toggleTask(${t.id})">${t.status === 'completed' ? '✓' : ''}</button>
      <div class="task-body">
        <p class="task-title">${escHtml(t.title)}</p>
        ${t.description ? `<p class="task-desc">${escHtml(t.description)}</p>` : ''}
        <div class="task-meta">
          ${t.category_name ? `<span class="task-cat" style="background:${t.category_color}22;color:${t.category_color}">${escHtml(t.category_name)}</span>` : ''}
          ${t.due_date ? `<span class="task-due ${isOverdue(t) ? 'overdue' : ''}">◷ ${formatDate(t.due_date)}</span>` : ''}
          <span class="priority-badge-${t.priority}">${t.priority.charAt(0).toUpperCase()+t.priority.slice(1)}</span>
        </div>
      </div>
      <div class="task-actions">
        <button class="task-action-btn" onclick='editTask(${t.id}, ${JSON.stringify(t)})' title="Edit">✎</button>
        <button class="task-action-btn danger" onclick="deleteTask(${t.id})" title="Delete">✕</button>
      </div>
    </div>`).join('');
}

// ── Filters & Sort ─────────────────────────
document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    state.filter = btn.dataset.filter;
    loadTasks();
  });
});

sortSelect.addEventListener('change', () => {
  state.sort = sortSelect.value;
  loadTasks();
});

// ── Search ─────────────────────────────────
let searchTimer;
searchInput.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    state.search = searchInput.value.trim();
    loadTasks();
  }, 300);
});

// ── Nav views ──────────────────────────────
document.querySelectorAll('.nav-item[data-view]').forEach(item => {
  item.addEventListener('click', e => {
    e.preventDefault();
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    item.classList.add('active');

    const view = item.dataset.view;
    const titleMap = { dashboard: 'Dashboard', tasks: 'All Tasks', today: "Today's Tasks", upcoming: 'Upcoming' };
    document.getElementById('pageTitle').textContent = titleMap[view] || view;

    if (view === 'today') {
      state.filter = 'today';
    } else if (view === 'upcoming') {
      state.filter = 'all';
      state.sort = 'due_date';
      sortSelect.value = 'due_date';
    } else {
      state.filter = 'all';
    }
    loadTasks();
  });
});

function filterByCategory(catId, el) {
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  el.classList.add('active');
  state.filter = 'category';

  const params = new URLSearchParams({ filter: 'category', category_id: catId, sort: state.sort });
  fetch(`api/tasks.php?${params}`)
    .then(r => r.json())
    .then(d => d.tasks && renderTasks(d.tasks));
}

// ── Category sidebar click ─────────────────
document.querySelectorAll('.category-item').forEach(el => {
  el.addEventListener('click', e => {
    e.preventDefault();
    filterByCategory(el.dataset.category, el);
  });
});

// ── Client-side filter (after toggle) ──────
function applyClientFilter() {
  const items = document.querySelectorAll('.task-item');
  items.forEach(item => {
    const status   = item.dataset.status;
    const priority = item.dataset.priority;
    let show = true;

    if (state.filter === 'pending'   && status   !== 'pending')   show = false;
    if (state.filter === 'completed' && status   !== 'completed') show = false;
    if (state.filter === 'high'      && priority !== 'high')      show = false;

    item.style.display = show ? '' : 'none';
  });
}

// ── Stats update ───────────────────────────
async function updateStats() {
  // Recount from DOM
  const items     = document.querySelectorAll('.task-item');
  const total     = items.length;
  const completed = document.querySelectorAll('.task-item.task-done').length;
  const pending   = total - completed;
  const overdue   = document.querySelectorAll('.task-due.overdue').length;
  const pct       = total ? Math.round(completed / total * 100) : 0;

  const vals = document.querySelectorAll('.stat-value');
  if (vals[0]) vals[0].textContent = total;
  if (vals[1]) vals[1].textContent = completed;
  if (vals[2]) vals[2].textContent = pending;
  if (vals[3]) vals[3].textContent = overdue;

  const fill = document.querySelector('.progress-fill');
  const pctEl = document.querySelector('.progress-pct');
  if (fill)  fill.style.width = pct + '%';
  if (pctEl) pctEl.textContent = pct + '%';
}

// ── Sidebar toggle (mobile) ────────────────
document.getElementById('sidebarToggle').addEventListener('click', () => {
  sidebar.classList.toggle('open');
});
document.addEventListener('click', e => {
  if (window.innerWidth < 900 && !sidebar.contains(e.target)) {
    sidebar.classList.remove('open');
  }
});

// ── Helpers ────────────────────────────────
function escHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function formatDate(d) {
  const dt = new Date(d + 'T00:00:00');
  return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}
function isOverdue(t) {
  return t.status !== 'completed' && t.due_date && new Date(t.due_date) < new Date(new Date().toDateString());
}
