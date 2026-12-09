<?php
// src/Services/ZorvPayService.php
// ZorvPay Auto Payment Integration (https://zorvpay.onrender.com)

class ZorvPayService
{
    private string $baseUrl;
    private string $apiKey;
    private string $webhookSecret;

    public function __construct(array $config, array $settings = [])
    {
        $this->baseUrl = rtrim($settings['zorvpay_base_url'] ?? $config['zorvpay']['base_url'], '/');
        $this->apiKey = $settings['zorvpay_api_key'] ?? $config['zorvpay']['api_key'];
        $this->webhookSecret = $settings['zorvpay_webhook_secret'] ?? $config['zorvpay']['webhook_secret'];
    }

    /**
     * Create a payment order on ZorvPay and return checkout URL + order metadata.
     */
    public function createOrder(string $orderId, float $amount, string $customerEmail, string $customerName, string $redirectUrl, string $webhookUrl): array
    {
        $payload = [
            'order_id' => $orderId,
            'amount' => round($amount, 2),
            'currency' => 'INR',
            'customer_email' => $customerEmail,
            'customer_name' => $customerName,
            'redirect_url' => $redirectUrl,
            'callback_url' => $redirectUrl,
            'webhook_url' => $webhookUrl,
        ];

        $endpoints = [
            '/api/v1/orders',
            '/api/orders',
            '/api/create-order',
        ];

        $lastError = 'Unable to reach ZorvPay gateway.';
        $lastCode = 0;

        foreach ($endpoints as $ep) {
            $res = $this->request('POST', $this->baseUrl . $ep, $payload);
            $lastCode = $res['http_code'];

            if ($res['http_code'] >= 200 && $res['http_code'] < 300 && is_array($res['data'])) {
                $d = $res['data']['data'] ?? $res['data'];
                $payUrl = $d['payment_url'] ?? $d['checkout_url'] ?? $d['url'] ?? $d['redirect_url'] ?? null;
                if ($payUrl) {
                    return [
                        'success' => true,
                        'payment_url' => $payUrl,
                        'gateway_order_id' => $d['order_id'] ?? $d['id'] ?? $orderId,
                        'raw' => $res['data'],
                    ];
                }
            }

            if (!empty($res['data']['message'])) {
                $lastError = $res['data']['message'];
            } elseif (!empty($res['error'])) {
                $lastError = $res['error'];
            }

            // If endpoint returned 404, try next candidate endpoint; otherwise break
            if ($res['http_code'] !== 404 && $res['http_code'] !== 0) {
                break;
            }
        }

        // Fallback: direct hosted checkout URL with query params if ZorvPay uses GET checkout
        return [
            'success' => false,
            'http_code' => $lastCode,
            'message' => $lastError,
            'fallback_url' => $this->baseUrl . '/pay?order_id=' . urlencode($orderId)
                . '&amount=' . urlencode((string)round($amount, 2))
                . '&api_key=' . urlencode($this->apiKey)
                . '&redirect_url=' . urlencode($redirectUrl),
        ];
    }

    /**
     * Query order payment status from ZorvPay.
     */
    public function checkOrderStatus(string $orderId): array
    {
        $endpoints = [
            '/api/v1/orders/' . urlencode($orderId),
            '/api/orders/' . urlencode($orderId),
            '/api/order-status?order_id=' . urlencode($orderId),
        ];

        foreach ($endpoints as $ep) {
            $res = $this->request('GET', $this->baseUrl . $ep);
            if ($res['http_code'] >= 200 && $res['http_code'] < 300 && is_array($res['data'])) {
                $d = $res['data']['data'] ?? $res['data'];
                $status = strtolower((string)($d['status'] ?? $d['payment_status'] ?? 'pending'));
                return [
                    'success' => true,
                    'status' => $status,
                    'paid' => in_array($status, ['paid', 'success', 'completed', 'captured'], true),
                    'utr' => $d['utr'] ?? $d['transaction_id'] ?? $d['txn_id'] ?? '',
                    'amount' => isset($d['amount']) ? (float)$d['amount'] : null,
                    'raw' => $res['data'],
                ];
            }
        }

        return ['success' => false, 'paid' => false, 'status' => 'pending'];
    }

    /**
     * Verify HMAC-SHA256 webhook signature sent by ZorvPay.
     */
    public function verifyWebhookSignature(string $rawBody, array $headers): bool
    {
        if (empty($this->webhookSecret)) {
            return true;
        }
        $sig = '';
        foreach ($headers as $k => $v) {
            $lk = strtolower($k);
            if (in_array($lk, ['x-zorvpay-signature', 'x-webhook-signature', 'x-signature'], true)) {
                $sig = trim((string)$v);
                break;
            }
        }
        if ($sig === '') {
            return false;
        }
        $sig = preg_replace('/^sha256=/i', '', $sig);
        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret);
        return hash_equals($expected, $sig);
    }

    private function request(string $method, string $url, ?array $payload = null): array
    {
        $ch = curl_init($url);
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiKey,
            'X-API-Key: ' . $this->apiKey,
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
        ]);

        if ($payload !== null && $method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'http_code' => $code,
            'data' => $body ? json_decode($body, true) : null,
            'error' => $err,
        ];
    }
}
