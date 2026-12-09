<?php
// src/Services/NpciService.php
// PHP port of NPCI UPI Complaint Portal integration (send-otp, validate-otp, status)

class NpciService
{
    private const BASE_URL = 'https://www.upihelp.npci.org.in';
    private Store $store;

    public function __construct(Store $store)
    {
        $this->store = $store;
    }

    public function sendOtp(string $phone, string $upiId, string $apiId, string $userId, string $captcha = ''): array
    {
        $phone = preg_replace('/\D+/', '', $phone);
        if (empty($phone) || empty($upiId)) {
            return ['success' => false, 'message' => 'Phone number and UPI ID are required.'];
        }

        $ch = curl_init(self::BASE_URL . '/auth/send-otp');
        $payload = [
            'phone' => $phone,
            'upi_id' => $upiId,
        ];
        if ($captcha !== '') {
            $payload['captcha'] = $captcha;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Origin: ' . self::BASE_URL,
                'Referer: ' . self::BASE_URL . '/',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 20,
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = $raw ? json_decode($raw, true) : [];
        if ($httpCode === 200 || $httpCode === 302) {
            $sessionId = 'NPCI-' . bin2hex(random_bytes(8));
            $this->store->set('npci_pending/' . $sessionId, [
                'session_id' => $sessionId,
                'phone' => $phone,
                'upi_id' => $upiId,
                'csrf_token' => $data['csrf_token'] ?? '',
                'api_id' => $apiId,
                'user_id' => $userId,
                'created_at' => time(),
            ]);

            return [
                'success' => true,
                'session_id' => $sessionId,
                'csrf_token' => $data['csrf_token'] ?? '',
                'message' => 'NPCI OTP sent successfully.',
            ];
        }

        return [
            'success' => false,
            'message' => $data['message'] ?? ('NPCI OTP failed (HTTP ' . $httpCode . ')'),
        ];
    }

    public function validateOtp(string $sessionId, string $otp, string $bankLast4 = '', string $phone = '', string $upiId = '', string $csrfToken = ''): array
    {
        $pending = $sessionId ? $this->store->get('npci_pending/' . $sessionId) : null;
        if ($pending) {
            $phone = $pending['phone'];
            $upiId = $pending['upi_id'];
            $csrfToken = $pending['csrf_token'] ?? $csrfToken;
        }

        if (empty($phone) || empty($upiId) || empty($otp)) {
            return ['success' => false, 'message' => 'Phone, UPI ID, and OTP are required.'];
        }

        $ch = curl_init(self::BASE_URL . '/auth/validate-otp');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Origin: ' . self::BASE_URL,
                'Referer: ' . self::BASE_URL . '/',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'phone' => $phone,
                'upi_id' => $upiId,
                'otp' => $otp,
                'bank_last4' => $bankLast4,
                'csrf_token' => $csrfToken,
            ]),
            CURLOPT_TIMEOUT => 20,
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = $raw ? json_decode($raw, true) : [];
        if ($httpCode === 200 && !empty($data['data']['access_token'])) {
            $accId = 'ACC-' . strtoupper(bin2hex(random_bytes(4)));
            $account = [
                'id' => $accId,
                'user_id' => $pending['user_id'] ?? '',
                'api_id' => $pending['api_id'] ?? '',
                'provider' => 'npci',
                'phone' => $phone,
                'upi_id' => $upiId,
                'bank_last4' => $bankLast4,
                'access_token' => $data['data']['access_token'],
                'refresh_token' => $data['data']['refresh_token'] ?? '',
                'session_id' => $data['data']['session_id'] ?? '',
                'status' => 'connected',
                'connected_at' => time(),
            ];

            $this->store->set('connected_accounts/' . $accId, $account);
            if ($sessionId) {
                $this->store->delete('npci_pending/' . $sessionId);
            }

            return [
                'success' => true,
                'account_id' => $accId,
                'phone' => $phone,
                'upi_id' => $upiId,
                'message' => 'NPCI UPI account connected successfully.',
            ];
        }

        return [
            'success' => false,
            'message' => $data['message'] ?? 'NPCI OTP validation failed.',
        ];
    }
}
