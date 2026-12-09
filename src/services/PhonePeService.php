<?php
// src/Services/PhonePeService.php
// PHP port of PhonePe Business API integration (device fingerprint + checksum + OTP + history)

class PhonePeService
{
    private const API_BASE = 'https://business-api.phonepe.com';
    private const APP_ID = 'bd309814ea4c45078b9b25bd52a576de';
    private const MERCHANT_ID = 'PHONEPEBUSINESS';
    private const APP_VERSION = '0.4.52';
    private const SOURCE_VERSION = '1290004052';

    private Store $store;

    public function __construct(Store $store)
    {
        $this->store = $store;
    }

    private function randomHex(int $length): string
    {
        return substr(bin2hex(random_bytes((int)ceil($length / 2))), 0, $length);
    }

    private function randomDigits(int $length): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= (string)random_int(0, 9);
        }
        return $out;
    }

    private function randomIp(): string
    {
        return random_int(1, 240) . '.' . random_int(1, 240) . '.' . random_int(1, 240) . '.' . random_int(1, 240);
    }

    private function generateDeviceFingerprint(): array
    {
        $mom = $this->randomHex(16);
        $mon = $this->randomHex(64);
        $aa = substr(hash('sha256', $this->randomDigits(19)), 0, 32);
        $aa2 = substr(hash('sha256', $this->randomDigits(13)), 0, 32);

        return [
            'deviceFingerprint' => $mom . 'c2RtNjM2-cWNvbQ-',
            'fingerprint' => $aa2 . '.' . $aa . '.Xiaomi.' . $mon,
        ];
    }

    private function generateChecksum(string $payloadJson, string $endpoint): string
    {
        $timestamp = (int)(microtime(true) * 1000);
        $nonce = $this->randomHex(16);
        $dataToHash = $endpoint . $payloadJson . $timestamp . $nonce;
        return base64_encode(hash('sha256', $dataToHash, true));
    }

    public function sendOtp(string $phone, string $apiId, string $userId): array
    {
        $phone = preg_replace('/\D+/', '', $phone);
        if (strlen($phone) < 10) {
            return ['success' => false, 'message' => 'Valid 10-digit phone number is required.'];
        }
        if (strlen($phone) === 10) {
            $phone = '+91' . $phone;
        } elseif (substr($phone, 0, 2) === '91' && strlen($phone) === 12) {
            $phone = '+' . $phone;
        }

        $device = $this->generateDeviceFingerprint();
        $ip = $this->randomIp();
        $endpoint = '/apis/merchant-insights/v3/auth/sendOtp';
        $payload = [
            'type' => 'OTP',
            'phoneNumber' => $phone,
            'deviceFingerprint' => $device['deviceFingerprint'],
        ];
        $payloadJson = json_encode($payload);
        $checksum = $this->generateChecksum($payloadJson, $endpoint);

        $headers = [
            'Host: business-api.phonepe.com',
            'x-app-id: ' . self::APP_ID,
            'x-merchant-id: ' . self::MERCHANT_ID,
            'x-source-type: PB_APP',
            'x-source-platform: ANDROID',
            'x-source-locale: en',
            'x-source-version: ' . self::SOURCE_VERSION,
            'fingerprint: ' . $device['fingerprint'],
            'x-device-fingerprint: ' . $device['deviceFingerprint'],
            'x-app-version: ' . self::APP_VERSION,
            'x-request-sdk-checksum: ' . $checksum,
            'Content-Type: application/json; charset=utf-8',
            'User-Agent: okhttp/3.12.13',
            'X-Forwarded-For: ' . $ip,
        ];

        $res = $this->post(self::API_BASE . $endpoint, $payloadJson, $headers);
        $sessionId = 'PP-' . $this->randomHex(24);

        if ($res['http_code'] === 200 && !empty($res['data']['token'])) {
            $this->store->set('phonepe_pending/' . $sessionId, [
                'session_id' => $sessionId,
                'phone' => $phone,
                'token' => $res['data']['token'],
                'device' => $device,
                'ip' => $ip,
                'api_id' => $apiId,
                'user_id' => $userId,
                'created_at' => time(),
            ]);

            return [
                'success' => true,
                'session_id' => $sessionId,
                'phone' => $phone,
                'message' => 'PhonePe OTP sent successfully.',
            ];
        }

        return [
            'success' => false,
            'message' => $res['data']['message'] ?? ('PhonePe API returned HTTP ' . $res['http_code']),
        ];
    }

    public function verifyOtp(string $sessionId, string $otp): array
    {
        $pending = $this->store->get('phonepe_pending/' . $sessionId);
        if (!$pending) {
            return ['success' => false, 'message' => 'Session expired or not found. Send OTP again.'];
        }

        $device = $pending['device'];
        $fpParts = explode('.', $device['fingerprint']);
        $clientContext = json_encode([
            'device' => [
                'identifier' => [
                    'macAddress' => '00:00:00:00:00:00',
                    'fact1' => '',
                    'fact2' => substr($device['deviceFingerprint'], 0, 16),
                    'fact3' => 'NA',
                    'gd' => ['g1' => $fpParts[3] ?? ''],
                    'omid' => 'Xiaomi',
                    'osid' => $fpParts[0] ?? '',
                    'pid' => 'NA',
                    'xdhp' => $fpParts[1] ?? '',
                ],
                'location' => ['latitude' => 0, 'longitude' => 0, 'confidence' => 0, 'locs' => -1],
                'network' => ['ipv4' => $pending['ip'], 'ipv6' => 'NA'],
            ],
        ]);

        $endpoint = '/apis/merchant-insights/v3/auth/login';
        $payload = [
            'type' => 'OTP',
            'clientContext' => $clientContext,
            'otp' => $otp,
            'token' => $pending['token'],
        ];
        $payloadJson = json_encode($payload);
        $checksum = $this->generateChecksum($payloadJson, $endpoint);

        $headers = [
            'Host: business-api.phonepe.com',
            'x-app-id: ' . self::APP_ID,
            'x-merchant-id: ' . self::MERCHANT_ID,
            'x-source-type: PB_APP',
            'x-source-platform: ANDROID',
            'x-source-locale: en',
            'x-source-version: ' . self::SOURCE_VERSION,
            'fingerprint: ' . $device['fingerprint'],
            'x-device-fingerprint: ' . $device['deviceFingerprint'],
            'x-app-version: ' . self::APP_VERSION,
            'x-request-sdk-checksum: ' . $checksum,
            'Content-Type: application/json; charset=utf-8',
            'User-Agent: okhttp/3.12.13',
        ];

        $res = $this->post(self::API_BASE . $endpoint, $payloadJson, $headers);
        if ($res['http_code'] === 200 && !empty($res['data']['token'])) {
            $accId = 'ACC-' . strtoupper(bin2hex(random_bytes(4)));
            $account = [
                'id' => $accId,
                'user_id' => $pending['user_id'],
                'api_id' => $pending['api_id'],
                'provider' => 'phonepe',
                'phone' => $pending['phone'],
                'merchant_id' => $res['data']['merchantId'] ?? '',
                'upi_id' => ($res['data']['merchantId'] ?? $pending['phone']) . '@ybl',
                'auth_token' => $res['data']['token'],
                'refresh_token' => $res['data']['refreshToken'] ?? '',
                'device' => $device,
                'ip' => $pending['ip'],
                'status' => 'connected',
                'connected_at' => time(),
            ];

            $this->store->set('connected_accounts/' . $accId, $account);
            $this->store->delete('phonepe_pending/' . $sessionId);

            return [
                'success' => true,
                'account_id' => $accId,
                'phone' => $pending['phone'],
                'merchant_id' => $account['merchant_id'],
                'message' => 'PhonePe Business account connected successfully.',
            ];
        }

        return [
            'success' => false,
            'message' => $res['data']['message'] ?? 'PhonePe OTP verification failed.',
        ];
    }

    public function getHistory(array $account): array
    {
        $endpoint = '/apis/merchant-insights/v3/transactions/changes';
        $to = (int)(microtime(true) * 1000);
        $from = $to - (7 * 24 * 60 * 60 * 1000);
        $payloadJson = json_encode([
            'from' => $from,
            'merchantId' => $account['merchant_id'],
            'to' => $to,
        ]);
        $checksum = $this->generateChecksum($payloadJson, $endpoint);
        $device = $account['device'] ?? $this->generateDeviceFingerprint();

        $headers = [
            'Host: business-api.phonepe.com',
            'x-auth-token: ' . ($account['auth_token'] ?? ''),
            'x-app-id: ' . self::APP_ID,
            'x-merchant-id: ' . self::MERCHANT_ID,
            'x-source-type: PB_APP',
            'x-source-platform: ANDROID',
            'x-source-locale: en',
            'x-source-version: ' . self::SOURCE_VERSION,
            'fingerprint: ' . ($device['fingerprint'] ?? ''),
            'x-device-fingerprint: ' . ($device['deviceFingerprint'] ?? ''),
            'x-app-version: ' . self::APP_VERSION,
            'x-request-sdk-checksum: ' . $checksum,
            'Content-Type: application/json; charset=utf-8',
            'User-Agent: okhttp/3.12.13',
            'X-Forwarded-For: ' . ($account['ip'] ?? $this->randomIp()),
        ];

        $res = $this->post(self::API_BASE . $endpoint, $payloadJson, $headers);
        if ($res['http_code'] === 200) {
            return [
                'success' => true,
                'transactions' => $res['data']['transactions'] ?? [],
            ];
        }
        return ['success' => false, 'message' => 'Failed to fetch PhonePe transactions (HTTP ' . $res['http_code'] . ')'];
    }

    private function post(string $url, string $body, array $headers): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_ENCODING => 'gzip',
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'http_code' => $code,
            'data' => $raw ? json_decode($raw, true) : null,
        ];
    }
}
