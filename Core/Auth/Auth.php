<?php
class Auth
{
    private const MAX_ATTEMPTS = 5;         // per email and IP address
    private const MAX_ATTEMPTS_PER_IP = 20; // all emails together
    private const LOCK_MINUTES = 15;
    // Checked when the email is unknown, so the response takes the same time
    private const DUMMY_HASH = '$2y$12$z4hi7y52qI6CsZuSOsbNluFxD4RbopESVDPYVpUSWBODfGH7jZ52q';

    private static ?array $user = null;
    private string $error = '';

    public function login(string $email, string $password): bool
    {
        // Attempts older than the lock are useless: no need to keep emails and IPs
        $this->query('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY', []);

        if ($this->isLocked($email)) {
            $this->error = 'Trop de tentatives, réessayez dans ' . self::LOCK_MINUTES . ' minutes.';
            return false;
        }

        $user = $this->query('SELECT * FROM users WHERE email = ?', [$email])->fetch(PDO::FETCH_ASSOC);
        $isValid = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

        if (!$user || !$isValid) {
            $this->query('INSERT INTO login_attempts (email, ip) VALUES (?, ?)', [$email, getUserIpAddr()]);
            $this->error = 'Email ou mot de passe incorrect.';
            return false;
        }
        if (!$user['active']) {
            $this->error = 'Ce compte est désactivé.';
            return false;
        }

        $this->query('DELETE FROM login_attempts WHERE email = ? AND ip = ?', [$email, getUserIpAddr()]);
        Session::login($user['id'], $user['session_version']);
        return true;
    }

    public function logout(): void
    {
        self::$user = null;
        Session::destroy();
    }

    // Read from the database on each page: a role change, a deactivation
    // or a new password applies immediately
    public function user(): ?array
    {
        if (Session::userId() === null) return null;

        self::$user ??= $this->query(
            'SELECT id, username, email, role FROM users WHERE id = ? AND active = 1 AND session_version = ?',
            [Session::userId(), Session::sessionVersion()]
        )->fetch(PDO::FETCH_ASSOC) ?: null;

        return self::$user;
    }

    // New password: the sessions open on other devices are closed
    public function changePassword(int $userId, string $password): void
    {
        $this->query(
            'UPDATE users SET password = ?, session_version = session_version + 1 WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $userId]
        );

        // A visitor who changes their own password stays logged in, with a new session id
        if (Session::userId() === $userId) {
            $version = $this->query('SELECT session_version FROM users WHERE id = ?', [$userId])->fetchColumn();
            self::$user = null;
            Session::login($userId, (int) $version);
        }
    }

    public function isLogged(): bool
    {
        return $this->user() !== null;
    }

    public function hasRole(string ...$roles): bool
    {
        return $this->isLogged() && in_array($this->user()['role'], $roles, true);
    }

    public function getError(): string
    {
        return $this->error;
    }

    private function isLocked(string $email): bool
    {
        $attempts = $this->query(
            'SELECT COUNT(*) AS total, COALESCE(SUM(email = ?), 0) AS same_email
             FROM login_attempts
             WHERE ip = ? AND created_at > NOW() - INTERVAL ' . self::LOCK_MINUTES . ' MINUTE',
            [$email, getUserIpAddr()]
        )->fetch(PDO::FETCH_ASSOC);

        return $attempts['same_email'] >= self::MAX_ATTEMPTS || $attempts['total'] >= self::MAX_ATTEMPTS_PER_IP;
    }

    private function query(string $sql, array $params): PDOStatement
    {
        $statement = (new DbManager())->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
