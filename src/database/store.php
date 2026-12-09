<?php
// src/Database/Store.php
// Unified Data Store: Firebase Realtime Database (REST API) with automatic /tmp JSON fallback.

class Store
{
    private string $firebaseUrl;
    private string $firebaseSecret;
    private string $localFile;

    public function __construct(array $config)
    {
        $this->firebaseUrl = $config['firebase']['db_url'] ?? '';
        $this->firebaseSecret = $config['firebase']['db_secret'] ?? '';
        $this->localFile = sys_get_temp_dir() . '/upi_merchant_apis_db.json';
        $this->ensureDefaults();
    }

    public function isFirebaseEnabled(): bool
    {
        return !empty($this->firebaseUrl);
    }

    private function ensureDefaults(): void
    {
        $settings = $this->get('settings');
        if (empty($settings)) {
            $this->set('settings', [
                'website_name' => 'UPI Merchant APIs',
                'logo_url' => '',
                'support_email' => 'pmirajmolla786@gmail.com',
                'tagline' => 'Instant PhonePe & NPCI UPI Merchant Verification APIs',
                'maintenance_mode' => false,
                'zorvpay_base_url' => 'https://zorvpay.onrender.com',
                'zorvpay_api_key' => 'zp_live_4deac97fe91b98f464adb2a0cfaacfff3a8b653a',
                'zorvpay_webhook_secret' => 'zp_whsec_30568570392ea90313bff98dda24d6bdc1f7',
            ]);
        }

        $prices = $this->get('api_prices');
        if (empty($prices)) {
            $this->set('api_prices', [
                'phonepe' => 499.00,
                'npci' => 299.00,
                'updated_at' => time(),
            ]);
        }
    }

    public function get(string $path)
    {
        $path = trim($path, '/');
        if ($this->isFirebaseEnabled()) {
            return $this->fbRequest('GET', $path);
        }

        $db = $this->readLocal();
        $segments = $path === '' ? [] : explode('/', $path);
        $cursor = $db;
        foreach ($segments as $seg) {
            if (!is_array($cursor) || !array_key_exists($seg, $cursor)) {
                return null;
            }
            $cursor = $cursor[$seg];
        }
        return $cursor;
    }

    public function set(string $path, $data): bool
    {
        $path = trim($path, '/');
        if ($this->isFirebaseEnabled()) {
            $this->fbRequest('PUT', $path, $data);
            return true;
        }

        $db = $this->readLocal();
        $segments = explode('/', $path);
        $cursor = &$db;
        foreach ($segments as $i => $seg) {
            if ($i === count($segments) - 1) {
                $cursor[$seg] = $data;
            } else {
                if (!isset($cursor[$seg]) || !is_array($cursor[$seg])) {
                    $cursor[$seg] = [];
                }
                $cursor = &$cursor[$seg];
            }
        }
        return $this->writeLocal($db);
    }

    public function update(string $path, array $data): bool
    {
        $path = trim($path, '/');
        if ($this->isFirebaseEnabled()) {
            $this->fbRequest('PATCH', $path, $data);
            return true;
        }

        $existing = $this->get($path);
        if (!is_array($existing)) {
            $existing = [];
        }
        return $this->set($path, array_merge($existing, $data));
    }

    public function delete(string $path): bool
    {
        $path = trim($path, '/');
        if ($this->isFirebaseEnabled()) {
            $this->fbRequest('DELETE', $path);
            return true;
        }

        $db = $this->readLocal();
        $segments = explode('/', $path);
        $cursor = &$db;
        foreach ($segments as $i => $seg) {
            if ($i === count($segments) - 1) {
                unset($cursor[$seg]);
            } else {
                if (!isset($cursor[$seg]) || !is_array($cursor[$seg])) {
                    return true;
                }
                $cursor = &$cursor[$seg];
            }
        }
        return $this->writeLocal($db);
    }

    public function getList(string $path): array
    {
        $data = $this->get($path);
        if (!is_array($data)) {
            return [];
        }
        return $data;
    }

    private function fbRequest(string $method, string $path, $body = null)
    {
        $url = $this->firebaseUrl . '/' . $path . '.json';
        if (!empty($this->firebaseSecret)) {
            $url .= '?auth=' . urlencode($this->firebaseSecret);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 12,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $res = curl_exec($ch);
        curl_close($ch);

        if ($res === false) {
            return null;
        }
        return json_decode($res, true);
    }

    private function readLocal(): array
    {
        if (!file_exists($this->localFile)) {
            return [];
        }
        $raw = @file_get_contents($this->localFile);
        $decoded = $raw ? json_decode($raw, true) : [];
        return is_array($decoded) ? $decoded : [];
    }

    private function writeLocal(array $db): bool
    {
        return @file_put_contents($this->localFile, json_encode($db, JSON_PRETTY_PRINT), LOCK_EX) !== false;
    }
}
