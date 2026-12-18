<?php
declare(strict_types=1);

/** Session-based authentication for customers (users) and administrators (admins). */
final class Auth
{
    private const MAX_FAILURES = 5;
    private const WINDOW_MINUTES = 15;
    // Used to keep response time similar whether or not the account exists.
    private const DUMMY_HASH = '$2y$10$usesomesillystringforsalt.0123456789abcdefghijklmnopqrs';

    private static ?array $userCache = null;
    private static ?array $adminCache = null;

    // ---- customers -------------------------------------------------------

    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        if (self::$userCache === null) {
            $st = Database::pdo()->prepare('SELECT id, username, email FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            self::$userCache = $st->fetch() ?: [];
            if (!self::$userCache) {
                unset($_SESSION['user_id']);
            }
        }
        return self::$userCache ?: null;
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            flash('info', 'Please log in to continue.');
            $next = urlencode($_SERVER['REQUEST_URI'] ?? '/');
            redirect('/login.php?next=' . $next);
        }
        return $user;
    }

    /** Create an account. Returns the new user id or throws RuntimeException with a friendly message. */
    public static function register(string $username, string $email, string $password): int
    {
        $pdo = Database::pdo();
        try {
            $st = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
            $st->execute([$username, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                throw new RuntimeException('That username or email is already registered.');
            }
            throw $ex;
        }
        return (int)$pdo->lastInsertId();
    }

    /** Returns the user row on success, null on failure. $login may be username or email. */
    public static function attemptUser(string $login, string $password): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $st->execute([$login, strtolower($login)]);
        $row = $st->fetch();
        $ok = password_verify($password, $row['password_hash'] ?? self::DUMMY_HASH);
        return ($row && $ok) ? $row : null;
    }

    public static function loginUser(int $id): void
    {
        session_regenerate_id(true);
        unset($_SESSION['admin_id']);
        $_SESSION['user_id'] = $id;
        self::$userCache = null;
    }

    public static function logoutUser(): void
    {
        self::destroySession();
    }

    // ---- administrators --------------------------------------------------

    public static function admin(): ?array
    {
        if (empty($_SESSION['admin_id'])) {
            return null;
        }
        if (self::$adminCache === null) {
            $st = Database::pdo()->prepare('SELECT id, username FROM admins WHERE id = ?');
            $st->execute([$_SESSION['admin_id']]);
            self::$adminCache = $st->fetch() ?: [];
            if (!self::$adminCache) {
                unset($_SESSION['admin_id']);
            }
        }
        return self::$adminCache ?: null;
    }

    /** Every admin page must call this first. */
    public static function requireAdmin(): array
    {
        $admin = self::admin();
        if (!$admin) {
            redirect('/admin/login.php');
        }
        return $admin;
    }

    public static function attemptAdmin(string $username, string $password): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $st->execute([$username]);
        $row = $st->fetch();
        $ok = password_verify($password, $row['password_hash'] ?? self::DUMMY_HASH);
        return ($row && $ok) ? $row : null;
    }

    public static function loginAdmin(int $id): void
    {
        session_regenerate_id(true);
        unset($_SESSION['user_id']);
        $_SESSION['admin_id'] = $id;
        self::$adminCache = null;
    }

    public static function logoutAdmin(): void
    {
        self::destroySession();
    }

    // ---- brute-force protection -----------------------------------------

    public static function tooManyAttempts(string $identifier): bool
    {
        $st = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND ip = ?
             AND attempted_at > (NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE)'
        );
        $st->execute([self::key($identifier), self::ip()]);
        return (int)$st->fetchColumn() >= self::MAX_FAILURES;
    }

    public static function recordFailure(string $identifier): void
    {
        Database::pdo()->prepare('INSERT INTO login_attempts (identifier, ip) VALUES (?, ?)')
            ->execute([self::key($identifier), self::ip()]);
    }

    public static function clearFailures(string $identifier): void
    {
        Database::pdo()->prepare('DELETE FROM login_attempts WHERE identifier = ? AND ip = ?')
            ->execute([self::key($identifier), self::ip()]);
    }

    private static function key(string $identifier): string
    {
        return substr(strtolower($identifier), 0, 100);
    }

    private static function ip(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
    }

    private static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'],
                'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        self::$userCache = self::$adminCache = null;
    }
}
