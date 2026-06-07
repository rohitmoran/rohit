# ⚡ TaskFlow — Full Stack PHP Task Manager

A beautiful, fully functional task management web app built with PHP, SQLite, and vanilla JS.

## ✦ Features
- **Dashboard** with live stats (total, completed, pending, overdue)
- **Task CRUD** — create, edit, delete, toggle status
- **Categories** with color coding
- **Priorities** (high / medium / low) with visual indicators
- **Due dates** with overdue detection
- **Search** tasks in real time
- **Filter** by status / priority
- **Sort** by date, priority, or name
- **User auth** — login, register, sessions
- **Responsive** — works on mobile

## ✦ Tech Stack
| Layer    | Tech                          |
|----------|-------------------------------|
| Backend  | PHP 8+ (sessions, PDO)        |
| Database | SQLite 3 (zero config)        |
| Frontend | Vanilla JS + CSS Variables    |
| Fonts    | Syne + DM Sans (Google Fonts) |

## ✦ Quick Start

### Requirements
- PHP 8.0+ with PDO & SQLite extensions
- Any web server (Apache, Nginx) OR PHP built-in server

### Run with PHP Built-in Server
```bash
cd taskflow/
php -S localhost:8080
```
Then open: **http://localhost:8080**

### Demo Login
- **Email:** demo@taskflow.io
- **Password:** demo123

> The app auto-seeds demo data on first run. The SQLite database (`taskflow.db`) is created automatically.

## ✦ Project Structure
```
taskflow/
├── index.php              # Main dashboard
├── login.php              # Login page
├── register.php           # Registration page
├── logout.php             # Session destroy
├── taskflow.db            # SQLite DB (auto-created)
├── includes/
│   ├── db.php             # DB connection + schema + seed
│   └── auth.php           # Auth helpers + data functions
├── api/
│   ├── tasks.php          # Tasks REST API (CRUD)
│   └── categories.php     # Categories API
└── assets/
    ├── css/style.css      # All styles
    └── js/app.js          # Frontend logic
```

## ✦ API Endpoints

### Tasks — `api/tasks.php`
| Method | Action   | Description          |
|--------|----------|----------------------|
| POST   | create   | Create new task      |
| POST   | update   | Update existing task |
| POST   | toggle   | Toggle complete/pending |
| POST   | delete   | Delete task          |
| GET    | —        | List tasks (with filters) |

**GET params:** `filter`, `sort`, `search`, `category_id`

### Categories — `api/categories.php`
| Method | Action | Description       |
|--------|--------|-------------------|
| POST   | create | Create category   |
| POST   | delete | Delete category   |
| GET    | —      | List categories   |
