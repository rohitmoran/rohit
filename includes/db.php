<?php
// ─────────────────────────────────────────────
//  TaskFlow · Database Connection & Setup
// ─────────────────────────────────────────────

if (getenv('VERCEL') === '1' || getenv('AWS_LAMBDA_FUNCTION_NAME')) {
    define('DB_PATH', '/tmp/taskflow.db');
} else {
    define('DB_PATH', __DIR__ . '/../taskflow.db');
}

$db_url = getenv('DATABASE_URL');
$driver = 'sqlite';
$dsn = 'sqlite:' . DB_PATH;
$user = null;
$password = null;

if ($db_url) {
    $parsed = parse_url($db_url);
    if ($parsed) {
        $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : '';
        if ($scheme === 'postgres' || $scheme === 'postgresql') {
            $driver = 'pgsql';
            $host = $parsed['host'] ?? '';
            $port = $parsed['port'] ?? 5432;
            $dbname = ltrim($parsed['path'] ?? '', '/');
            $user = $parsed['user'] ?? '';
            $password = $parsed['pass'] ?? '';
            $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require";
        } elseif ($scheme === 'mysql') {
            $driver = 'mysql';
            $host = $parsed['host'] ?? '';
            $port = $parsed['port'] ?? 3306;
            $dbname = ltrim($parsed['path'] ?? '', '/');
            $user = $parsed['user'] ?? '';
            $password = $parsed['pass'] ?? '';
            $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
        }
    }
} elseif (getenv('DB_HOST')) {
    $driver = getenv('DB_DRIVER') ?: 'mysql';
    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $dbname = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');
    
    if ($driver === 'pgsql') {
        $port = $port ?: 5432;
        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require";
    } else {
        $port = $port ?: 3306;
        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";
    }
}

try {
    if ($driver === 'sqlite') {
        $pdo = new PDO($dsn);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON;');
    } else {
        $pdo = new PDO($dsn, $user, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

// ── Create tables depending on the driver ──────
if ($driver === 'sqlite') {
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        name        TEXT NOT NULL,
        email       TEXT UNIQUE NOT NULL,
        password    TEXT NOT NULL,
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS categories (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id     INTEGER NOT NULL,
        name        TEXT NOT NULL,
        color       TEXT DEFAULT '#6C63FF',
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS tasks (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id     INTEGER NOT NULL,
        category_id INTEGER,
        title       TEXT NOT NULL,
        description TEXT,
        priority    TEXT DEFAULT 'medium' CHECK(priority IN ('low','medium','high')),
        status      TEXT DEFAULT 'pending' CHECK(status IN ('pending','completed')),
        due_date    DATE,
        created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    );
    ");
} elseif ($driver === 'pgsql') {
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id          SERIAL PRIMARY KEY,
        name        VARCHAR(255) NOT NULL,
        email       VARCHAR(255) UNIQUE NOT NULL,
        password    VARCHAR(255) NOT NULL,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS categories (
        id          SERIAL PRIMARY KEY,
        user_id     INTEGER NOT NULL,
        name        VARCHAR(255) NOT NULL,
        color       VARCHAR(50) DEFAULT '#6C63FF',
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS tasks (
        id          SERIAL PRIMARY KEY,
        user_id     INTEGER NOT NULL,
        category_id INTEGER,
        title       VARCHAR(255) NOT NULL,
        description TEXT,
        priority    VARCHAR(50) DEFAULT 'medium' CHECK(priority IN ('low','medium','high')),
        status      VARCHAR(50) DEFAULT 'pending' CHECK(status IN ('pending','completed')),
        due_date    DATE,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    );
    ");
} elseif ($driver === 'mysql') {
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS users (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        name        VARCHAR(255) NOT NULL,
        email       VARCHAR(255) UNIQUE NOT NULL,
        password    VARCHAR(255) NOT NULL,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS categories (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        user_id     INT NOT NULL,
        name        VARCHAR(255) NOT NULL,
        color       VARCHAR(50) DEFAULT '#6C63FF',
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CREATE TABLE IF NOT EXISTS tasks (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        user_id     INT NOT NULL,
        category_id INT NULL,
        title       VARCHAR(255) NOT NULL,
        description TEXT,
        priority    VARCHAR(50) DEFAULT 'medium',
        status      VARCHAR(50) DEFAULT 'pending',
        due_date    DATE NULL,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

// ── Seed demo user & data ──────────────────────
$stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
$stmt->execute(['demo@taskflow.io']);
$existing = $stmt->fetch();

if (!$existing) {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
    $stmt->execute(['Alex Johnson', 'demo@taskflow.io', password_hash('demo123', PASSWORD_DEFAULT)]);
    $uid = $pdo->lastInsertId();

    if (!$uid) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=?");
        $stmt->execute(['demo@taskflow.io']);
        $uid = $stmt->fetchColumn();
    }

    $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)")
        ->execute([$uid, 'Work', '#6C63FF']);
    $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)")
        ->execute([$uid, 'Personal', '#4ECDC4']);
    $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)")
        ->execute([$uid, 'Health', '#96E6A1']);
    $pdo->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)")
        ->execute([$uid, 'Learning', '#FFD93D']);

    $stmt = $pdo->prepare("SELECT id FROM categories WHERE user_id=? ORDER BY id");
    $stmt->execute([$uid]);
    $cats = $stmt->fetchAll();
    $c = array_column($cats, 'id');

    $today  = date('Y-m-d');
    $tom    = date('Y-m-d', strtotime('+1 day'));
    $next   = date('Y-m-d', strtotime('+3 days'));
    $past   = date('Y-m-d', strtotime('-2 days'));

    $stmt = $pdo->prepare("
    INSERT INTO tasks (user_id, category_id, title, description, priority, status, due_date) 
    VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([$uid, $c[0], 'Launch product landing page', 'Finalize copy, hero image, and CTA buttons', 'high', 'pending', $tom]);
    $stmt->execute([$uid, $c[0], 'Team standup meeting', 'Daily sync at 9am with dev team', 'medium', 'completed', $today]);
    $stmt->execute([$uid, $c[2], 'Morning workout routine', '30 min cardio + 20 min strength', 'medium', 'pending', $today]);
    $stmt->execute([$uid, $c[3], 'Read Clean Code chapter 5', 'Focus on error handling patterns', 'low', 'pending', $next]);
    $stmt->execute([$uid, $c[0], 'Fix login bug on mobile', 'Safari viewport issue with keyboard', 'high', 'pending', $past]);
    $stmt->execute([$uid, $c[0], 'Write quarterly report', 'Q2 metrics and analysis', 'high', 'pending', $tom]);
    $stmt->execute([$uid, $c[1], 'Grocery shopping', 'Vegetables, fruits, and protein', 'low', 'completed', $past]);
    $stmt->execute([$uid, $c[1], 'Update portfolio website', 'Add new project case studies', 'medium', 'pending', $next]);
}
