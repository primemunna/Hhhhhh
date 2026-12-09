<?php
// src/Services/AuthService.php
// Stateless HMAC-signed HTTP-only cookie sessions so auth works reliably on Vercel serverless PHP.

class AuthService
{
    private string $secret;
    private Store $store;
    private array $adminConfig;

    public function __construct(array $config, Store $store)
    {
        $this->secret = $config['app_secret'];
        $this->adminConfig = $config['admin'];
        $this->store = $store;
    }

    private function signPayload(array $payload): string
    {
        $json = base64_encode(json_encode($payload));
        $sig = hash_hmac('sha256', $json, $this->secret);
        return $json . '.' . $sig;
    }

    private function verifyToken(?string $token): ?array
    {
        if (empty($token) || strpos($token, '.') === false) {
            return null;
        }
        [$json, $sig] = explode('.', $token, 2);
        $expected = hash_hmac('sha256', $json, $this->secret);
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $data = json_decode(base64_decode($json), true);
        if (!is_array($data) || ($data['exp'] ?? 0) < time()) {
            return null;
        }
        return $data;
    }

    private function setCookie(string $name, string $value, int $ttl): void
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie($name, $value, [
            'expires' => time() + $ttl,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$name] = $value;
    }

    private function clearCookie(string $name): void
    {
        setcookie($name, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[$name]);
    }

    // ── User Auth ──

    public function registerUser(string $name, string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid Gmail/email address.'];
        }
        if (strlen($password) < 4) {
            return ['success' => false, 'message' => 'Password must be at least 4 characters.'];
        }

        $users = $this->store->getList('users');
        foreach ($users as $u) {
            if (strtolower($u['email'] ?? '') === $email) {
                return ['success' => false, 'message' => 'An account with this email already exists.'];
            }
        }

        $userId = 'USR-' . strtoupper(bin2hex(random_bytes(4)));
        $user = [
            'id' => $userId,
            'name' => trim($name) ?: explode('@', $email)[0],
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'wallet_balance' => 0.00,
            'status' => 'active',
            'created_at' => time(),
        ];

        $this->store->set('users/' . $userId, $user);
        $this->loginUserSession($user);
        return ['success' => true, 'user' => $user];
    }

    public function loginUser(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $users = $this->store->getList('users');
        foreach ($users as $u) {
            if (strtolower($u['email'] ?? '') === $email) {
                if (!password_verify($password, $u['password_hash'] ?? '')) {
                    return ['success' => false, 'message' => 'Invalid email or password.'];
                }
                if (($u['status'] ?? 'active') !== 'active') {
                    return ['success' => false, 'message' => 'Account suspended. Contact admin.'];
                }
                $this->loginUserSession($u);
                return ['success' => true, 'user' => $u];
            }
        }
        return ['success' => false, 'message' => 'No account found with this email.'];
    }

    private function loginUserSession(array $user): void
    {
        $token = $this->signPayload([
            'uid' => $user['id'],
            'email' => $user['email'],
            'role' => 'user',
            'exp' => time() + 86400 * 7,
        ]);
        $this->setCookie('uma_user_session', $token, 86400 * 7);
    }

    public function currentUser(): ?array
    {
        $payload = $this->verifyToken($_COOKIE['uma_user_session'] ?? null);
        if (!$payload || ($payload['role'] ?? '') !== 'user') {
            return null;
        }
        $user = $this->store->get('users/' . $payload['uid']);
        return is_array($user) ? $user : null;
    }

    public function logoutUser(): void
    {
        $this->clearCookie('uma_user_session');
    }

    // ── Admin Auth ──

    public function loginAdmin(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $expectedEmail = strtolower(trim($this->adminConfig['email']));
        $expectedPass = (string)$this->adminConfig['password'];

        if ($email === $expectedEmail && hash_equals($expectedPass, $password)) {
            $token = $this->signPayload([
                'email' => $expectedEmail,
                'role' => 'admin',
                'exp' => time() + 86400 * 3,
            ]);
            $this->setCookie('uma_admin_session', $token, 86400 * 3);
            return ['success' => true];
        }
        return ['success' => false, 'message' => 'Invalid admin email or password.'];
    }

    public function isAdmin(): bool
    {
        $payload = $this->verifyToken($_COOKIE['uma_admin_session'] ?? null);
        return $payload && ($payload['role'] ?? '') === 'admin';
    }

    public function logoutAdmin(): void
    {
        $this->clearCookie('uma_admin_session');
    }
}
