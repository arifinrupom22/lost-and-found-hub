<?php
/**
 * Storage layer for the Hub.
 *
 * Uses SQLite when the PDO SQLite driver is available and falls back to a
 * JSON file store otherwise, so the app still runs on shared hosting where
 * the extension is often missing.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config.php';

final class Store
{
    private static ?Store $instance = null;

    private string $mode = 'json';
    private ?PDO $pdo = null;
    private string $jsonFile = '';

    private function __construct()
    {
        $this->jsonFile = DATA_PATH . '/store.json';

        if (is_dir(DATA_PATH) === false) {
            @mkdir(DATA_PATH, 0775, true);
        }

        $this->bootDatabase();
    }

    private function bootDatabase(): void
    {
        if (class_exists('PDO') === false) {
            return;
        }

        $drivers = PDO::getAvailableDrivers();
        if (in_array('mysql', $drivers, true) && $this->bootMysql()) {
            return;
        }
        if (in_array('sqlite', $drivers, true)) {
            $this->bootSqlite();
        }
    }

    private function bootMysql(): bool
    {
        // DB_* env vars are the main way. Railway's MYSQL* variables work as a fallback.
        $host = env_value('DB_HOST', env_value('MYSQLHOST', DB_HOST));
        $port = env_value('DB_PORT', env_value('MYSQLPORT', DB_PORT));
        $name = env_value('DB_NAME', env_value('MYSQLDATABASE', DB_NAME));
        $user = env_value('DB_USER', env_value('MYSQLUSER', DB_USER));
        $pass = env_value('DB_PASS', env_value('MYSQLPASSWORD', DB_PASS));

        if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            return false;
        }

        try {
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 2, // fail fast when the DB host is unreachable
            ];
            try {
                // Managed MySQL: the database already exists, connect directly.
                $pdo = new PDO('mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4', $user, $pass, $options);
            } catch (PDOException $missingDb) {
                // Local XAMPP: create the database when it does not exist yet.
                $server = new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4', $user, $pass, $options);
                $server->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

                $pdo = new PDO('mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4', $user, $pass, $options);
            }
            $this->pdo = $pdo;
            $this->mode = 'mysql';
            $this->migrateMysql();

            return true;
        } catch (Throwable $e) {
            $this->pdo = null;
            $this->mode = 'json';

            return false;
        }
    }

    private function migrateMysql(): void
    {
        // Matches the ER diagram: users, notifications, categories, locations,
        // lost_items, found_items, item_images, claims, admins.
        // password_hash is added to users and admins for the app login.
        $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    user_id        INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(120) NOT NULL,
    email          VARCHAR(190) NOT NULL UNIQUE,
    student_id     VARCHAR(60) NOT NULL DEFAULT '',
    password_hash  VARCHAR(255) NOT NULL,
    clerk_user_id  VARCHAR(64) NULL DEFAULT NULL,
    UNIQUE KEY uq_users_clerk_id (clerk_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS admins (
    admin_id      INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS notifications (
    notif_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id  INT NOT NULL,
    message  TEXT NOT NULL,
    is_read  TINYINT(1) NOT NULL DEFAULT 0,
    KEY idx_notif_user (user_id),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS categories (
    category_id   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS locations (
    location_id   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS lost_items (
    lost_id     INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    category_id INT NOT NULL,
    location_id INT NOT NULL,
    item_name   VARCHAR(150) NOT NULL,
    lost_date   DATE NOT NULL,
    status      ENUM('Open','Matched','Returned') NOT NULL DEFAULT 'Open',
    KEY idx_lost_user (user_id),
    KEY idx_lost_category (category_id),
    KEY idx_lost_location (location_id),
    CONSTRAINT fk_lost_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_lost_category FOREIGN KEY (category_id) REFERENCES categories (category_id),
    CONSTRAINT fk_lost_location FOREIGN KEY (location_id) REFERENCES locations (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS found_items (
    found_id    INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    category_id INT NOT NULL,
    location_id INT NOT NULL,
    item_name   VARCHAR(150) NOT NULL,
    found_date  DATE NOT NULL,
    status      ENUM('Open','Matched','Returned') NOT NULL DEFAULT 'Open',
    KEY idx_found_user (user_id),
    KEY idx_found_category (category_id),
    KEY idx_found_location (location_id),
    CONSTRAINT fk_found_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_found_category FOREIGN KEY (category_id) REFERENCES categories (category_id),
    CONSTRAINT fk_found_location FOREIGN KEY (location_id) REFERENCES locations (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS item_images (
    image_id   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    lost_id    INT NULL,
    found_id   INT NULL,
    image_path VARCHAR(255) NOT NULL,
    KEY idx_img_lost (lost_id),
    KEY idx_img_found (found_id),
    CONSTRAINT fk_img_lost FOREIGN KEY (lost_id) REFERENCES lost_items (lost_id) ON DELETE CASCADE,
    CONSTRAINT fk_img_found FOREIGN KEY (found_id) REFERENCES found_items (found_id) ON DELETE CASCADE,
    CONSTRAINT chk_item_images_one_parent CHECK ((lost_id IS NOT NULL AND found_id IS NULL) OR (lost_id IS NULL AND found_id IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS claims (
    claim_id     INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    found_id     INT NOT NULL,
    user_id      INT NOT NULL,
    admin_id     INT NULL,
    proof_details TEXT NOT NULL,
    claim_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    KEY idx_claims_found (found_id),
    KEY idx_claims_user (user_id),
    KEY idx_claims_admin (admin_id),
    CONSTRAINT fk_claims_found FOREIGN KEY (found_id) REFERENCES found_items (found_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_claims_admin FOREIGN KEY (admin_id) REFERENCES admins (admin_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SQL;

        $this->pdo->exec($sql);

        // Existing databases created before Clerk was added need the column.
        try {
            $exists = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'clerk_user_id'");
            if ($exists === false || $exists->fetch() === false) {
                $this->pdo->exec('ALTER TABLE users ADD COLUMN clerk_user_id VARCHAR(64) NULL DEFAULT NULL AFTER password_hash');
                $this->pdo->exec('ALTER TABLE users ADD UNIQUE KEY uq_users_clerk_id (clerk_user_id)');
            }
        } catch (Throwable $e) {
            // Column/index already exists or the DB user cannot alter the table.
        }
    }

    private function orderExpr(string $column): string
    {
        return $this->mode === 'sqlite' ? 'datetime(' . $column . ')' : $column;
    }

    public static function instance(): Store
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function mode(): string
    {
        return $this->mode;
    }

    private function bootSqlite(): void
    {
        if (class_exists('PDO') === false) {
            return;
        }

        $drivers = PDO::getAvailableDrivers();
        if (in_array('sqlite', $drivers, true) === false) {
            return;
        }

        try {
            $pdo = new PDO('sqlite:' . DATA_PATH . '/hub.sqlite');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA foreign_keys = ON');

            $this->pdo = $pdo;
            $this->mode = 'sqlite';
            $this->migrate();
        } catch (Throwable $e) {
            $this->pdo = null;
            $this->mode = 'json';
        }
    }

    private function migrate(): void
    {
        $sql = <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    student_id    TEXT    NOT NULL DEFAULT '',
    clerk_user_id TEXT    DEFAULT NULL,
    created_at    TEXT    NOT NULL
);
CREATE TABLE IF NOT EXISTS items (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    title         TEXT    NOT NULL,
    status        TEXT    NOT NULL,
    category      TEXT    NOT NULL,
    location      TEXT    NOT NULL,
    description   TEXT    NOT NULL DEFAULT '',
    happened_on   TEXT    NOT NULL DEFAULT '',
    contact_name  TEXT    NOT NULL,
    contact_email TEXT    NOT NULL,
    image_path    TEXT    NOT NULL DEFAULT '',
    owner_user_id INTEGER,
    status_state  TEXT    NOT NULL DEFAULT 'open',
    created_at    TEXT    NOT NULL,
    FOREIGN KEY (owner_user_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE IF NOT EXISTS claims (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    item_id       INTEGER NOT NULL,
    user_id       INTEGER NOT NULL,
    proof_details TEXT    NOT NULL DEFAULT '',
    state         TEXT    NOT NULL DEFAULT 'pending',
    created_at    TEXT    NOT NULL,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_items_category ON items(category);
CREATE INDEX IF NOT EXISTS idx_items_state ON items(status_state);
CREATE INDEX IF NOT EXISTS idx_claims_item ON claims(item_id);
SQL;

        $this->pdo->exec($sql);

        try {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN clerk_user_id TEXT DEFAULT NULL');
        } catch (Throwable $e) {
            // Column already exists.
        }
    }

    /* ----------------------------------------------------------------- */
    /* JSON fallback helpers                                              */
    /* ----------------------------------------------------------------- */

    private function readJson(): array
    {
        if (is_file($this->jsonFile) === false) {
            return ['users' => [], 'items' => [], 'claims' => [], 'next_id' => 1];
        }

        $raw = @file_get_contents($this->jsonFile);
        if ($raw === false || $raw === '') {
            return ['users' => [], 'items' => [], 'claims' => [], 'next_id' => 1];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded) === false) {
            return ['users' => [], 'items' => [], 'claims' => [], 'next_id' => 1];
        }

        return array_merge(
            ['users' => [], 'items' => [], 'claims' => [], 'next_id' => 1],
            $decoded
        );
    }

    private function writeJson(array $data): bool
    {
        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded === false) {
            return false;
        }

        return @file_put_contents($this->jsonFile, $encoded, LOCK_EX) !== false;
    }

    /* ----------------------------------------------------------------- */
    /* MySQL <-> app field mapping (existing lost_and_found_db schema)    */
    /* ----------------------------------------------------------------- */

    /**
     * Map database category names to the category names used by the app.
     *
     * @return array<string,string>
     */
    private static function categoryAliases(): array
    {
        return [
            'Student ID Cards'   => 'ID Cards',
            'ID Cards'           => 'ID Cards',
            'Mobile Phones'      => 'Electronics',
            'Electronics'        => 'Electronics',
            'Bags'               => 'Bags & Accessories',
            'Bags & Accessories' => 'Bags & Accessories',
            'Books & Notebooks'  => 'Books & Notes',
            'Books & Notes'      => 'Books & Notes',
            'Wallets'            => 'Wallets',
            'Keys'               => 'Keys',
            'Others'             => 'Other Items',
            'Other Belongings'   => 'Other Items',
            'Other Items'        => 'Other Items',
        ];
    }

    private function appCategory(string $dbName): string
    {
        foreach (self::categoryAliases() as $db => $app) {
            if (strcasecmp($db, $dbName) === 0) {
                return $app;
            }
        }

        return $dbName;
    }

    /**
     * @return array<int,string>
     */
    private function dbCategoryNames(string $appName): array
    {
        $names = [$appName];
        foreach (self::categoryAliases() as $db => $app) {
            if (strcasecmp($app, $appName) === 0) {
                $names[] = $db;
            }
        }

        return array_values(array_unique($names));
    }

    private function appImagePath(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '' || str_starts_with($path, 'assets/') || str_starts_with($path, '/') || preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return 'assets/' . ltrim($path, '/');
    }

    private function normalizeUser(array $row): array
    {
        return [
            'id'            => (int) $row['user_id'],
            'name'          => (string) $row['full_name'],
            'email'         => (string) $row['email'],
            'password_hash' => (string) $row['password_hash'],
            'student_id'    => (string) ($row['student_id'] ?? ''),
            'clerk_user_id' => (string) ($row['clerk_user_id'] ?? ''),
            'role'          => 'User',
            'created_at'    => '',
        ];
    }

    private function normalizeAdmin(array $row): array
    {
        return [
            'id'            => (int) $row['admin_id'],
            'name'          => (string) $row['full_name'],
            'email'         => (string) $row['email'],
            'password_hash' => (string) $row['password_hash'],
            'student_id'    => '',
            'role'          => 'Admin',
            'created_at'    => '',
        ];
    }

    /**
     * SELECT for one half of the item board (lost_items or found_items).
     */
    private function itemBranchSql(string $kind, string $category, string $search, array &$params): string
    {
        $alias = $kind === 'lost' ? 'l' : 'f';
        $idCol = $kind === 'lost' ? 'lost_id' : 'found_id';
        $dateCol = $kind === 'lost' ? 'lost_date' : 'found_date';

        $sql = 'SELECT \'' . $kind . '\' AS kind, ' . $alias . '.' . $idCol . ' AS item_id, ' . $alias . '.user_id,
                       ' . $alias . '.category_id, ' . $alias . '.location_id, ' . $alias . '.item_name,
                       ' . $alias . '.' . $dateCol . ' AS item_date, ' . $alias . '.status, c.category_name, loc.location_name,
                       u.full_name AS owner_name, u.email AS owner_email,
                       (SELECT ii.image_path FROM item_images ii WHERE ii.' . $idCol . ' = ' . $alias . '.' . $idCol . ' ORDER BY ii.image_id DESC LIMIT 1) AS image_path
                FROM ' . ($kind === 'lost' ? 'lost_items' : 'found_items') . ' ' . $alias . '
                LEFT JOIN categories c ON c.category_id = ' . $alias . '.category_id
                LEFT JOIN locations loc ON loc.location_id = ' . $alias . '.location_id
                LEFT JOIN users u ON u.user_id = ' . $alias . '.user_id
                WHERE 1 = 1';

        if ($category !== '') {
            $placeholders = [];
            foreach ($this->dbCategoryNames($category) as $index => $name) {
                $ph = ':cat' . $alias . $index;
                $placeholders[] = $ph;
                $params[$ph] = $name;
            }
            $sql .= ' AND c.category_name IN (' . implode(', ', $placeholders) . ')';
        }
        if ($search !== '') {
            $sql .= ' AND (' . $alias . '.item_name LIKE :s1' . $alias . ' OR loc.location_name LIKE :s2' . $alias . ' OR c.category_name LIKE :s3' . $alias . ')';
            $like = '%' . $search . '%';
            $params[':s1' . $alias] = $like;
            $params[':s2' . $alias] = $like;
            $params[':s3' . $alias] = $like;
        }

        return $sql;
    }

    private function itemByIdSql(string $kind): string
    {
        $alias = $kind === 'lost' ? 'l' : 'f';
        $idCol = $kind === 'lost' ? 'lost_id' : 'found_id';
        $dateCol = $kind === 'lost' ? 'lost_date' : 'found_date';

        return 'SELECT \'' . $kind . '\' AS kind, ' . $alias . '.' . $idCol . ' AS item_id, ' . $alias . '.user_id,
                       ' . $alias . '.category_id, ' . $alias . '.location_id, ' . $alias . '.item_name,
                       ' . $alias . '.' . $dateCol . ' AS item_date, ' . $alias . '.status, c.category_name, loc.location_name,
                       u.full_name AS owner_name, u.email AS owner_email,
                       (SELECT ii.image_path FROM item_images ii WHERE ii.' . $idCol . ' = ' . $alias . '.' . $idCol . ' ORDER BY ii.image_id DESC LIMIT 1) AS image_path
                FROM ' . ($kind === 'lost' ? 'lost_items' : 'found_items') . ' ' . $alias . '
                LEFT JOIN categories c ON c.category_id = ' . $alias . '.category_id
                LEFT JOIN locations loc ON loc.location_id = ' . $alias . '.location_id
                LEFT JOIN users u ON u.user_id = ' . $alias . '.user_id
                WHERE ' . $alias . '.' . $idCol . ' = ? LIMIT 1';
    }

    private function normalizeItem(array $row): array
    {
        $kind = (string) ($row['kind'] ?? 'lost');
        $statusDb = (string) ($row['status'] ?? 'Open');

        return [
            'id'            => (int) $row['item_id'],
            'type'          => $kind,
            'title'         => (string) $row['item_name'],
            'status'        => $kind === 'lost' ? 'Lost' : 'Found',
            'category'      => $this->appCategory((string) ($row['category_name'] ?? 'Other Items')),
            'location'      => (string) ($row['location_name'] ?? ''),
            'description'   => '',
            'happened_on'   => (string) ($row['item_date'] ?? ''),
            'contact_name'  => (string) ($row['owner_name'] ?? 'Campus member'),
            'contact_email' => (string) ($row['owner_email'] ?? ''),
            'image_path'    => $this->appImagePath($row['image_path'] ?? ''),
            'owner_user_id' => (int) $row['user_id'],
            'status_state'  => $statusDb === 'Returned' ? 'reunited' : 'open',
            'created_at'    => (string) ($row['item_date'] ?? ''),
        ];
    }

    private function ensureCategoryId(string $appName): int
    {
        $names = $this->dbCategoryNames($appName);
        $rows = $this->pdo->query('SELECT category_id, category_name FROM categories')->fetchAll();
        foreach ($rows as $row) {
            foreach ($names as $name) {
                if (strcasecmp((string) $row['category_name'], $name) === 0) {
                    return (int) $row['category_id'];
                }
            }
        }

        $stmt = $this->pdo->prepare('INSERT INTO categories (category_name) VALUES (?)');
        $stmt->execute([mb_substr($appName, 0, 80)]);

        return (int) $this->pdo->lastInsertId();
    }

    private function ensureLocationId(string $name): int
    {
        $stmt = $this->pdo->prepare('SELECT location_id FROM locations WHERE location_name = ? LIMIT 1');
        $stmt->execute([$name]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }

        $ins = $this->pdo->prepare('INSERT INTO locations (location_name) VALUES (?)');
        $ins->execute([$name]);

        return (int) $this->pdo->lastInsertId();
    }

    /* ----------------------------------------------------------------- */
    /* Public API                                                         */
    /* ----------------------------------------------------------------- */

    public function createUser(string $name, string $email, string $password, string $studentId): ?int
    {
        $now = date('c');

        if ($this->mode === 'mysql') {
            try {
                $studentId = trim($studentId);
                if ($studentId === '') {
                    $studentId = 'LFH-' . strtoupper(bin2hex(random_bytes(4)));
                }

                $stmt = $this->pdo->prepare(
                    'INSERT INTO users (full_name, email, student_id, password_hash) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$name, $email, mb_substr($studentId, 0, 60), password_hash($password, PASSWORD_DEFAULT)]);

                return (int) $this->pdo->lastInsertId();
            } catch (Throwable $e) {
                return null;
            }
        }

        if ($this->mode !== 'json') {
            try {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, student_id, created_at) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $studentId, $now]);

                return (int) $this->pdo->lastInsertId();
            } catch (Throwable $e) {
                return null;
            }
        }

        $data = $this->readJson();
        foreach ($data['users'] as $user) {
            if (strcasecmp((string) $user['email'], $email) === 0) {
                return null;
            }
        }

        $id = (int) $data['next_id']++;
        $data['users'][] = [
            'id'            => $id,
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'student_id'    => $studentId,
            'created_at'    => $now,
        ];
        $this->writeJson($data);

        return $id;
    }

    public function findUserByEmail(string $email): ?array
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $row = $stmt->fetch();

            return $row === false ? null : $this->normalizeUser($row);
        }

        if ($this->mode !== 'json') {
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        }

        foreach ($this->readJson()['users'] as $user) {
            if (strcasecmp((string) $user['email'], $email) === 0) {
                return $user;
            }
        }

        return null;
    }

    public function findUserById(int $id): ?array
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE user_id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            return $row === false ? null : $this->normalizeUser($row);
        }

        if ($this->mode !== 'json') {
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        }

        foreach ($this->readJson()['users'] as $user) {
            if ((int) $user['id'] === $id) {
                return $user;
            }
        }

        return null;
    }

    public function findUserByClerkId(string $clerkUserId): ?array
    {
        $clerkUserId = trim($clerkUserId);
        if ($clerkUserId === '') {
            return null;
        }

        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE clerk_user_id = ? LIMIT 1');
            $stmt->execute([$clerkUserId]);
            $row = $stmt->fetch();

            return $row === false ? null : $this->normalizeUser($row);
        }

        if ($this->mode === 'sqlite') {
            $stmt = $this->pdo->prepare('SELECT * FROM users WHERE clerk_user_id = ? LIMIT 1');
            $stmt->execute([$clerkUserId]);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        }

        foreach ($this->readJson()['users'] as $user) {
            if ((string) ($user['clerk_user_id'] ?? '') === $clerkUserId) {
                return $user;
            }
        }

        return null;
    }

    private function normalizeStudentId(string $studentId): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', trim($studentId)));
    }

    private function findUserByNormalizedStudentId(string $studentId): ?array
    {
        $normalized = $this->normalizeStudentId($studentId);
        if ($normalized === '') {
            return null;
        }

        if ($this->mode === 'mysql' || $this->mode === 'sqlite') {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE REPLACE(UPPER(student_id), ' ', '') = ? LIMIT 1");
            $stmt->execute([$normalized]);
            $row = $stmt->fetch();
            if ($row === false) {
                return null;
            }

            return $this->mode === 'mysql' ? $this->normalizeUser($row) : $row;
        }

        foreach ($this->readJson()['users'] as $user) {
            if ($this->normalizeStudentId((string) ($user['student_id'] ?? '')) === $normalized) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Keep the local user row in sync with the Clerk profile.
     * Username is the Student ID; email is used to link existing seeded accounts.
     *
     * @param array<string,mixed> $profile
     * @return array{user:array<string,mixed>,changed:bool,created:bool}
     */
    public function syncClerkUser(array $profile): array
    {
        $clerkId = trim((string) ($profile['clerk_user_id'] ?? ''));
        if ($clerkId === '') {
            throw new RuntimeException('Clerk user ID is missing.');
        }

        $username = trim((string) ($profile['username'] ?? ''));
        // Clerk lowercases usernames and allows no spaces; show Student IDs as "CS 2405006".
        $studentId = mb_strtoupper(mb_substr($username, 0, 60));
        if (preg_match('/^([A-Z]+)([0-9]+)$/', $studentId, $idParts) === 1) {
            $studentId = $idParts[1] . ' ' . $idParts[2];
        }
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $firstName = trim((string) ($profile['first_name'] ?? ''));
        $lastName = trim((string) ($profile['last_name'] ?? ''));
        $name = trim($firstName . ' ' . $lastName);

        if ($email === '') {
            $email = strtolower($clerkId) . '@users.noreply.local';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Your Clerk account email address is not valid.');
        }

        $existing = $this->findUserByClerkId($clerkId);

        if ($existing === null) {
            $byEmail = $this->findUserByEmail($email);
            if ($byEmail !== null) {
                $linked = (string) ($byEmail['clerk_user_id'] ?? '');
                if ($linked !== '' && $linked !== $clerkId) {
                    throw new RuntimeException('This email address is already linked to another Clerk account.');
                }
                $existing = $byEmail;
            }
        }

        if ($existing === null && $studentId !== '') {
            $byStudent = $this->findUserByNormalizedStudentId($studentId);
            if ($byStudent !== null) {
                $linked = (string) ($byStudent['clerk_user_id'] ?? '');
                if ($linked !== '' && $linked !== $clerkId) {
                    throw new RuntimeException('This Student ID is already linked to another account.');
                }
                $existingEmail = strtolower(trim((string) ($byStudent['email'] ?? '')));
                if ($existingEmail !== '' && !str_ends_with($existingEmail, '@users.noreply.local') && $existingEmail !== $email) {
                    throw new RuntimeException('This Student ID is already linked to a different campus email. Sign in with your campus email or contact an admin.');
                }
                $existing = $byStudent;
            }
        }

        if ($existing !== null) {
            $emailOwner = $this->findUserByEmail($email);
            if ($emailOwner !== null && (int) $emailOwner['id'] !== (int) $existing['id']) {
                throw new RuntimeException('This email address is already used by another campus account.');
            }

            $newName = $name !== '' ? $name : trim((string) $existing['name']);
            if ($newName === '') {
                $newName = $studentId !== '' ? $studentId : $email;
            }
            $newStudentId = $studentId !== '' ? $studentId : (string) ($existing['student_id'] ?? '');

            $changed = $newName !== (string) $existing['name']
                || $email !== (string) $existing['email']
                || $newStudentId !== (string) ($existing['student_id'] ?? '')
                || (string) ($existing['clerk_user_id'] ?? '') !== $clerkId;

            if ($changed) {
                $this->updateClerkUser((int) $existing['id'], $newName, $email, $newStudentId, $clerkId);
            }

            $user = $this->findUserById((int) $existing['id']);
            if ($user === null) {
                throw new RuntimeException('Your account could not be loaded. Please try again.');
            }

            return ['user' => $user, 'changed' => $changed, 'created' => false];
        }

        $newName = $name !== '' ? $name : ($studentId !== '' ? $studentId : $email);
        $newId = $this->insertClerkUser($newName, $email, $studentId, $clerkId);
        if ($newId === null) {
            throw new RuntimeException('Your account could not be created. Please try again.');
        }

        $user = $this->findUserById($newId);
        if ($user === null) {
            throw new RuntimeException('Your account could not be loaded. Please try again.');
        }

        return ['user' => $user, 'changed' => true, 'created' => true];
    }

    private function insertClerkUser(string $name, string $email, string $studentId, string $clerkId): ?int
    {
        $passwordHash = password_hash('clerk:' . bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

        if ($this->mode === 'mysql') {
            try {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO users (full_name, email, student_id, password_hash, clerk_user_id) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $email, $studentId, $passwordHash, $clerkId]);

                return (int) $this->pdo->lastInsertId();
            } catch (Throwable $e) {
                throw new RuntimeException('Your account could not be created. Please try again.');
            }
        }

        if ($this->mode === 'sqlite') {
            try {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, student_id, clerk_user_id, created_at) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $email, $passwordHash, $studentId, $clerkId, date('c')]);

                return (int) $this->pdo->lastInsertId();
            } catch (Throwable $e) {
                throw new RuntimeException('Your account could not be created. Please try again.');
            }
        }

        $data = $this->readJson();
        foreach ($data['users'] as $user) {
            if (strcasecmp((string) $user['email'], $email) === 0) {
                throw new RuntimeException('This email address is already used by another campus account.');
            }
        }

        $id = (int) $data['next_id']++;
        $data['users'][] = [
            'id'            => $id,
            'name'          => $name,
            'email'         => $email,
            'password_hash' => $passwordHash,
            'student_id'    => $studentId,
            'clerk_user_id' => $clerkId,
            'created_at'    => date('c'),
        ];
        $this->writeJson($data);

        return $id;
    }

    private function updateClerkUser(int $userId, string $name, string $email, string $studentId, string $clerkId): void
    {
        if ($this->mode === 'mysql') {
            try {
                $stmt = $this->pdo->prepare(
                    'UPDATE users SET full_name = ?, email = ?, student_id = ?, clerk_user_id = ? WHERE user_id = ?'
                );
                $stmt->execute([$name, $email, $studentId, $clerkId, $userId]);
            } catch (Throwable $e) {
                error_log('Clerk user update failed: ' . $e->getMessage());
                throw new RuntimeException('Your profile could not be synced. Please try again.');
            }

            return;
        }

        if ($this->mode === 'sqlite') {
            try {
                $stmt = $this->pdo->prepare(
                    'UPDATE users SET name = ?, email = ?, student_id = ?, clerk_user_id = ? WHERE id = ?'
                );
                $stmt->execute([$name, $email, $studentId, $clerkId, $userId]);
            } catch (Throwable $e) {
                error_log('Clerk user update failed: ' . $e->getMessage());
                throw new RuntimeException('Your profile could not be synced. Please try again.');
            }

            return;
        }

        $data = $this->readJson();
        foreach ($data['users'] as &$user) {
            if ((int) $user['id'] === $userId) {
                $user['name'] = $name;
                $user['email'] = $email;
                $user['student_id'] = $studentId;
                $user['clerk_user_id'] = $clerkId;
                break;
            }
        }
        unset($user);
        $this->writeJson($data);
    }

    public function findAdminByEmail(string $email): ?array
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare('SELECT * FROM admins WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $row = $stmt->fetch();

            return $row === false ? null : $this->normalizeAdmin($row);
        }

        return null;
    }

    public function findAdminById(int $id): ?array
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare('SELECT * FROM admins WHERE admin_id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            return $row === false ? null : $this->normalizeAdmin($row);
        }

        return null;
    }

    public function createItem(array $item): ?int
    {
        $item['created_at'] = date('c');

        if ($this->mode === 'mysql') {
            try {
                $ownerId = (int) ($item['owner_user_id'] ?? 0);
                if ($ownerId <= 0) {
                    return null;
                }

                $categoryId = $this->ensureCategoryId((string) ($item['category'] ?? 'Other Items'));
                $locationName = mb_substr(trim((string) ($item['location'] ?? 'Campus')), 0, 120);
                if ($locationName === '') {
                    $locationName = 'Campus';
                }
                $locationId = $this->ensureLocationId($locationName);

                $date = trim((string) ($item['happened_on'] ?? ''));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                    $date = date('Y-m-d');
                }

                $isFound = ((string) ($item['status'] ?? '') === 'Found');
                $table = $isFound ? 'found_items' : 'lost_items';
                $idCol = $isFound ? 'found_id' : 'lost_id';
                $dateCol = $isFound ? 'found_date' : 'lost_date';

                $state = (string) ($item['status_state'] ?? 'open');
                $dbStatus = $state === 'reunited' ? 'Returned' : ($state === 'matched' ? 'Matched' : 'Open');

                $stmt = $this->pdo->prepare(
                    'INSERT INTO ' . $table . ' (user_id, category_id, location_id, item_name, ' . $dateCol . ', status)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $ownerId,
                    $categoryId,
                    $locationId,
                    mb_substr((string) ($item['title'] ?? 'Untitled item'), 0, 150),
                    $date,
                    $dbStatus,
                ]);
                $newId = (int) $this->pdo->lastInsertId();

                $image = trim((string) ($item['image_path'] ?? ''));
                if ($image !== '') {
                    $imgStmt = $this->pdo->prepare(
                        'INSERT INTO item_images (' . $idCol . ', image_path) VALUES (?, ?)'
                    );
                    $imgStmt->execute([$newId, mb_substr($image, 0, 255)]);
                }

                return $newId;
            } catch (Throwable $e) {
                return null;
            }
        }

        if ($this->mode !== 'json') {
            try {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO items (title, status, category, location, description, happened_on,
                                        contact_name, contact_email, image_path, owner_user_id, status_state, created_at)
                     VALUES (:title, :status, :category, :location, :description, :happened_on,
                             :contact_name, :contact_email, :image_path, :owner_user_id, :status_state, :created_at)'
                );
                $stmt->execute([
                    ':title'         => $item['title'],
                    ':status'        => $item['status'],
                    ':category'      => $item['category'],
                    ':location'      => $item['location'],
                    ':description'   => $item['description'],
                    ':happened_on'   => $item['happened_on'],
                    ':contact_name'  => $item['contact_name'],
                    ':contact_email' => $item['contact_email'],
                    ':image_path'    => $item['image_path'],
                    ':owner_user_id' => $item['owner_user_id'],
                    ':status_state'  => $item['status_state'],
                    ':created_at'    => $item['created_at'],
                ]);

                return (int) $this->pdo->lastInsertId();
            } catch (Throwable $e) {
                return null;
            }
        }

        $data = $this->readJson();
        $id = (int) $data['next_id']++;
        $item['id'] = $id;
        $data['items'][] = $item;
        $this->writeJson($data);

        return $id;
    }

    /**
     * @param array<string,mixed> $filters
     * @return array<int,array<string,mixed>>
     */
    public function listItems(array $filters = []): array
    {
        $category = trim((string) ($filters['category'] ?? ''));
        $status   = trim((string) ($filters['status'] ?? ''));
        $search   = trim((string) ($filters['search'] ?? ''));

        if ($this->mode === 'mysql') {
            $params = [];
            $branches = [];
            if ($status !== 'Found') {
                $branches[] = $this->itemBranchSql('lost', $category, $search, $params);
            }
            if ($status !== 'Lost') {
                $branches[] = $this->itemBranchSql('found', $category, $search, $params);
            }
            if ($branches === []) {
                return [];
            }
            $sql = implode(' UNION ALL ', $branches) . ' ORDER BY item_date DESC, item_id DESC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return array_map([$this, 'normalizeItem'], $stmt->fetchAll());
        }

        if ($this->mode !== 'json') {
            $sql = 'SELECT * FROM items WHERE 1 = 1';
            $params = [];

            if ($category !== '') {
                $sql .= ' AND category = :category';
                $params[':category'] = $category;
            }
            if ($status !== '') {
                $sql .= ' AND status = :status';
                $params[':status'] = $status;
            }
            if ($search !== '') {
                $sql .= ' AND (title LIKE :search OR description LIKE :search OR location LIKE :search)';
                $params[':search'] = '%' . $search . '%';
            }
            $sql .= ' ORDER BY ' . $this->orderExpr('created_at') . ' DESC, id DESC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        }

        $items = $this->readJson()['items'];
        $items = array_values(array_filter($items, static function (array $item) use ($category, $status, $search): bool {
            if ($category !== '' && strcasecmp((string) $item['category'], $category) !== 0) {
                return false;
            }
            if ($status !== '' && strcasecmp((string) $item['status'], $status) !== 0) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower($item['title'] . ' ' . $item['description'] . ' ' . $item['location']);
                if (strpos($haystack, strtolower($search)) === false) {
                    return false;
                }
            }

            return true;
        }));

        usort($items, static function (array $a, array $b): int {
            return [$b['created_at'], (int) $b['id']] <=> [$a['created_at'], (int) $a['id']];
        });

        return $items;
    }

    public function findItem(int $id, string $type = ''): ?array
    {
        if ($this->mode === 'mysql') {
            $type = strtolower(trim($type));
            $kinds = in_array($type, ['lost', 'found'], true) ? [$type] : ['found', 'lost'];

            foreach ($kinds as $kind) {
                $stmt = $this->pdo->prepare($this->itemByIdSql($kind));
                $stmt->execute([$id]);
                $row = $stmt->fetch();
                if ($row !== false) {
                    return $this->normalizeItem($row);
                }
            }

            return null;
        }

        if ($this->mode !== 'json') {
            $stmt = $this->pdo->prepare('SELECT * FROM items WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        }

        foreach ($this->readJson()['items'] as $item) {
            if ((int) $item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }

    public function updateItemState(int $id, string $state, string $type = 'found'): bool
    {
        if ($this->mode === 'mysql') {
            $dbStatus = match ($state) {
                'reunited' => 'Returned',
                'matched'  => 'Matched',
                default    => 'Open',
            };
            $isLost = strtolower($type) === 'lost';
            $table = $isLost ? 'lost_items' : 'found_items';
            $idCol = $isLost ? 'lost_id' : 'found_id';
            $stmt = $this->pdo->prepare('UPDATE ' . $table . ' SET status = :state WHERE ' . $idCol . ' = :id');
            $stmt->execute([':state' => $dbStatus, ':id' => $id]);

            return $stmt->rowCount() > 0;
        }

        if ($this->mode !== 'json') {
            $stmt = $this->pdo->prepare('UPDATE items SET status_state = :state WHERE id = :id');
            $stmt->execute([':state' => $state, ':id' => $id]);

            return $stmt->rowCount() > 0;
        }

        $data = $this->readJson();
        foreach ($data['items'] as $index => $item) {
            if ((int) $item['id'] === $id) {
                $data['items'][$index]['status_state'] = $state;
                $this->writeJson($data);

                return true;
            }
        }

        return false;
    }

    public function updateItemImage(int $id, string $imagePath, string $type = 'found'): bool
    {
        if ($this->mode === 'mysql') {
            try {
                $col = strtolower($type) === 'lost' ? 'lost_id' : 'found_id';
                $path = mb_substr($imagePath, 0, 255);

                $find = $this->pdo->prepare('SELECT image_id FROM item_images WHERE ' . $col . ' = ? ORDER BY image_id DESC LIMIT 1');
                $find->execute([$id]);
                $imageId = $find->fetchColumn();

                if ($imageId !== false) {
                    $upd = $this->pdo->prepare('UPDATE item_images SET image_path = ? WHERE image_id = ?');
                    $upd->execute([$path, (int) $imageId]);
                } else {
                    $ins = $this->pdo->prepare('INSERT INTO item_images (' . $col . ', image_path) VALUES (?, ?)');
                    $ins->execute([$id, $path]);
                }

                return true;
            } catch (Throwable $e) {
                return false;
            }
        }

        if ($this->mode !== 'json') {
            $stmt = $this->pdo->prepare('UPDATE items SET image_path = :path WHERE id = :id');
            $stmt->execute([':path' => $imagePath, ':id' => $id]);

            return $stmt->rowCount() > 0;
        }

        $data = $this->readJson();
        foreach ($data['items'] as $index => $item) {
            if ((int) $item['id'] === $id) {
                $data['items'][$index]['image_path'] = $imagePath;
                $this->writeJson($data);

                return true;
            }
        }

        return false;
    }

    public function createClaim(int $itemId, int $userId, string $proof): ?int
    {
        $now = date('c');

        if ($this->mode === 'mysql') {
            try {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO claims (found_id, user_id, proof_details, claim_status) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$itemId, $userId, $proof, 'Pending']);

                return (int) $this->pdo->lastInsertId();
            } catch (Throwable $e) {
                return null;
            }
        }

        if ($this->mode !== 'json') {
            try {
                $stmt = $this->pdo->prepare(
                    'INSERT INTO claims (item_id, user_id, proof_details, state, created_at) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$itemId, $userId, $proof, 'pending', $now]);

                return (int) $this->pdo->lastInsertId();
            } catch (Throwable $e) {
                return null;
            }
        }

        $data = $this->readJson();
        $id = (int) $data['next_id']++;
        $data['claims'][] = [
            'id'            => $id,
            'item_id'       => $itemId,
            'user_id'       => $userId,
            'proof_details' => $proof,
            'state'         => 'pending',
            'created_at'    => $now,
        ];
        $this->writeJson($data);

        return $id;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listClaimsForItem(int $itemId): array
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare('SELECT * FROM claims WHERE found_id = ? ORDER BY claim_id DESC');
            $stmt->execute([$itemId]);

            return array_map(static function (array $row): array {
                return [
                    'id'            => (int) $row['claim_id'],
                    'item_id'       => (int) $row['found_id'],
                    'user_id'       => (int) $row['user_id'],
                    'admin_id'      => $row['admin_id'] !== null ? (int) $row['admin_id'] : null,
                    'proof_details' => (string) $row['proof_details'],
                    'state'         => strtolower((string) ($row['claim_status'] ?? 'Pending')),
                    'admin_remark'  => '',
                    'resolved_at'   => '',
                    'created_at'    => '',
                ];
            }, $stmt->fetchAll());
        }

        if ($this->mode !== 'json') {
            $stmt = $this->pdo->prepare('SELECT * FROM claims WHERE item_id = ? ORDER BY ' . $this->orderExpr('created_at') . ' DESC');
            $stmt->execute([$itemId]);

            return $stmt->fetchAll();
        }

        $claims = array_values(array_filter(
            $this->readJson()['claims'],
            static fn (array $claim): bool => (int) $claim['item_id'] === $itemId
        ));

        usort($claims, static fn (array $a, array $b): int => [$b['created_at']] <=> [$a['created_at']]);

        return $claims;
    }

    public function userHasClaim(int $itemId, int $userId): bool
    {
        if ($this->mode === 'mysql') {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) AS c FROM claims WHERE found_id = ? AND user_id = ?');
            $stmt->execute([$itemId, $userId]);

            return (int) $stmt->fetch()['c'] > 0;
        }

        if ($this->mode !== 'json') {
            $stmt = $this->pdo->prepare('SELECT COUNT(*) AS c FROM claims WHERE item_id = ? AND user_id = ?');
            $stmt->execute([$itemId, $userId]);

            return (int) $stmt->fetch()['c'] > 0;
        }

        foreach ($this->readJson()['claims'] as $claim) {
            if ((int) $claim['item_id'] === $itemId && (int) $claim['user_id'] === $userId) {
                return true;
            }
        }

        return false;
    }

    /* ----------------------------------------------------------------- */
    /* Admin: claims review                                               */
    /* ----------------------------------------------------------------- */

    /**
     * Every claim, newest first, with item and claimant details.
     *
     * @return array<int,array<string,mixed>>
     */
    public function listAllClaims(string $status = ''): array
    {
        $allowed = ['Pending', 'Approved', 'Rejected'];
        $status = in_array($status, $allowed, true) ? $status : '';

        if ($this->mode === 'mysql') {
            $sql = 'SELECT c.*, f.item_name, f.status AS item_status,
                           u.full_name AS claimant_name, u.email AS claimant_email,
                           a.full_name AS reviewer_name,
                           (SELECT ii.image_path FROM item_images ii WHERE ii.found_id = f.found_id ORDER BY ii.image_id DESC LIMIT 1) AS image_path
                    FROM claims c
                    LEFT JOIN found_items f ON f.found_id = c.found_id
                    LEFT JOIN users u ON u.user_id = c.user_id
                    LEFT JOIN admins a ON a.admin_id = c.admin_id';
            $params = [];
            if ($status !== '') {
                $sql .= ' WHERE c.claim_status = :status';
                $params[':status'] = $status;
            }
            $sql .= ' ORDER BY c.claim_id DESC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            return array_map(function (array $row): array {
                return [
                    'id'              => (int) $row['claim_id'],
                    'item_id'         => (int) $row['found_id'],
                    'item_title'      => (string) ($row['item_name'] ?? 'Deleted item'),
                    'item_type'       => 'Found',
                    'item_state'      => ((string) ($row['item_status'] ?? '') === 'Returned') ? 'reunited' : 'open',
                    'item_image'      => $this->appImagePath($row['image_path'] ?? ''),
                    'claimant_id'     => (int) $row['user_id'],
                    'claimant_name'   => (string) ($row['claimant_name'] ?? 'Unknown member'),
                    'claimant_email'  => (string) ($row['claimant_email'] ?? ''),
                    'proof_details'   => (string) $row['proof_details'],
                    'state'           => strtolower((string) ($row['claim_status'] ?? 'Pending')),
                    'admin_remark'    => '',
                    'reviewer_name'   => (string) ($row['reviewer_name'] ?? ''),
                    'resolved_at'     => '',
                    'created_at'      => '',
                ];
            }, $rows);
        }

        // SQLite / JSON fallback.
        $items = [];
        foreach ($this->listItems() as $item) {
            $items[(int) $item['id']] = $item;
        }

        $rawClaims = [];
        if ($this->mode === 'sqlite') {
            $rawClaims = $this->pdo->query('SELECT * FROM claims ORDER BY ' . $this->orderExpr('created_at') . ' DESC')->fetchAll();
        } else {
            $rawClaims = array_reverse($this->readJson()['claims']);
        }

        $result = [];
        foreach ($rawClaims as $row) {
            $claimStatus = ucfirst(strtolower((string) ($row['state'] ?? 'pending')));
            if ($status !== '' && $claimStatus !== $status) {
                continue;
            }
            $itemId = (int) $row['item_id'];
            $claimantId = (int) ($row['user_id'] ?? 0);
            $claimant = $claimantId > 0 ? $this->findUserById($claimantId) : null;
            $item = $items[$itemId] ?? null;

            $result[] = [
                'id'             => (int) $row['id'],
                'item_id'        => $itemId,
                'item_title'     => (string) ($item['title'] ?? 'Deleted item'),
                'item_type'      => (string) ($item['status'] ?? ''),
                'item_state'     => (string) ($item['status_state'] ?? 'open'),
                'item_image'     => (string) ($item['image_path'] ?? ''),
                'claimant_id'    => $claimantId,
                'claimant_name'  => (string) ($claimant['name'] ?? 'Unknown member'),
                'claimant_email' => (string) ($claimant['email'] ?? ''),
                'proof_details'  => (string) ($row['proof_details'] ?? ''),
                'state'          => strtolower($claimStatus),
                'admin_remark'   => (string) ($row['admin_remark'] ?? ''),
                'reviewer_name'  => '',
                'resolved_at'    => (string) ($row['resolved_at'] ?? ''),
                'created_at'     => (string) ($row['created_at'] ?? ''),
            ];
        }

        return $result;
    }

    public function findClaim(int $claimId): ?array
    {
        foreach ($this->listAllClaims() as $claim) {
            if ((int) $claim['id'] === $claimId) {
                return $claim;
            }
        }

        return null;
    }

    /**
     * Update a claim's decision. $status is Approved, Rejected or Pending.
     */
    public function updateClaimStatus(int $claimId, string $status, int $reviewerId, string $remark = ''): bool
    {
        $map = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];
        $key = strtolower(trim($status));
        if (isset($map[$key]) === false) {
            return false;
        }
        $dbStatus = $map[$key];
        $remark = trim($remark);

        if ($this->mode === 'mysql') {
            try {
                $stmt = $this->pdo->prepare(
                    'UPDATE claims SET claim_status = ?, admin_id = ? WHERE claim_id = ?'
                );
                $stmt->execute([$dbStatus, $reviewerId > 0 ? $reviewerId : null, $claimId]);

                return true;
            } catch (Throwable $e) {
                return false;
            }
        }

        if ($this->mode === 'sqlite') {
            $stmt = $this->pdo->prepare('UPDATE claims SET state = :state WHERE id = :id');
            $stmt->execute([':state' => $key, ':id' => $claimId]);

            return true;
        }

        $data = $this->readJson();
        foreach ($data['claims'] as $index => $claim) {
            if ((int) $claim['id'] === $claimId) {
                $data['claims'][$index]['state'] = $key;
                $data['claims'][$index]['admin_remark'] = $remark;
                $this->writeJson($data);

                return true;
            }
        }

        return false;
    }

    public function countItems(): int
    {
        if ($this->mode === 'mysql') {
            $lost = (int) $this->pdo->query('SELECT COUNT(*) FROM lost_items')->fetchColumn();
            $found = (int) $this->pdo->query('SELECT COUNT(*) FROM found_items')->fetchColumn();

            return $lost + $found;
        }

        if ($this->mode !== 'json') {
            return (int) $this->pdo->query('SELECT COUNT(*) AS c FROM items')->fetch()['c'];
        }

        return count($this->readJson()['items']);
    }

    public function countClaims(): int
    {
        if ($this->mode !== 'json') {
            return (int) $this->pdo->query('SELECT COUNT(*) AS c FROM claims')->fetch()['c'];
        }

        return count($this->readJson()['claims']);
    }

    public function countUsers(): int
    {
        if ($this->mode !== 'json') {
            return (int) $this->pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];
        }

        return count($this->readJson()['users']);
    }
}
