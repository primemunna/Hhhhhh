<?php
// api/index.php — Main Vercel PHP Front Controller for UPI Merchant APIs

declare(strict_types=1);

require_once __DIR__ . '/../src/Helpers/view.php';
require_once __DIR__ . '/../src/Database/Store.php';
require_once __DIR__ . '/../src/Services/AuthService.php';
require_once __DIR__ . '/../src/Services/ZorvPayService.php';
require_once __DIR__ . '/../src/Services/PhonePeService.php';
require_once __DIR__ . '/../src/Services/NpciService.php';

$config   = require __DIR__ . '/../src/Config/config.php';
$store    = new Store($config);
$auth     = new AuthService($config, $store);
$settings = $store->get('settings') ?: [];
$prices   = $store->get('api_prices') ?: ['phonepe' => 499, 'npci' => 299];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri    = $uri !== '/' ? rtrim($uri, '/') : '/';

if ($method === 'OPTIONS') {
    jsonResponse(['status' => true]);
}

// Helper: sort associative list newest-first by timestamp key
function sortByDesc(array $items, string $key = 'created_at'): array {
    $list = array_values($items);
    usort($list, fn($a, $b) => ($b[$key] ?? 0) <=> ($a[$key] ?? 0));
    return $list;
}

// Helper: credit deposit once
function creditDepositOnce(Store $store, array $txn, string $utr = ''): bool {
    if (($txn['status'] ?? '') === 'paid') {
        return false;
    }
    $userId = $txn['user_id'] ?? '';
    $user = $store->get('users/' . $userId);
    if (!is_array($user)) {
        return false;
    }
    $newBalance = round((float)($user['wallet_balance'] ?? 0) + (float)($txn['amount'] ?? 0), 2);
    $store->update('users/' . $userId, ['wallet_balance' => $newBalance]);
    $store->update('transactions/' . $txn['id'], [
        'status' => 'paid',
        'utr' => $utr,
        'paid_at' => time(),
    ]);
    return true;
}

// =========================================================================
// 1. PUBLIC & USER AUTH ROUTES
// =========================================================================

if ($uri === '/') {
    if ($auth->currentUser()) {
        redirect('/dashboard');
    }
    renderPage('landing', [
        'noLayout' => true,
        'settings' => $settings,
        'prices' => $prices,
    ]);
    exit;
}

if ($uri === '/login') {
    if ($auth->currentUser()) redirect('/dashboard');
    $error = '';
    if ($method === 'POST') {
        $res = $auth->loginUser($_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($res['success']) {
            redirect('/dashboard');
        }
        $error = $res['message'];
    }
    renderPage('auth_user', ['noLayout' => true, 'mode' => 'login', 'settings' => $settings, 'error' => $error]);
    exit;
}

if ($uri === '/register') {
    if ($auth->currentUser()) redirect('/dashboard');
    $error = '';
    if ($method === 'POST') {
        $res = $auth->registerUser($_POST['name'] ?? '', $_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($res['success']) {
            redirect('/dashboard');
        }
        $error = $res['message'];
    }
    renderPage('auth_user', ['noLayout' => true, 'mode' => 'register', 'settings' => $settings, 'error' => $error]);
    exit;
}

if ($uri === '/logout') {
    $auth->logoutUser();
    redirect('/login');
}

// =========================================================================
// 2. ADMIN AUTH ROUTE: GET /admin/auth
// =========================================================================

if ($uri === '/admin/auth') {
    if ($auth->isAdmin()) redirect('/admin');
    $error = '';
    if ($method === 'POST') {
        $res = $auth->loginAdmin($_POST['email'] ?? '', $_POST['password'] ?? '');
        if ($res['success']) {
            redirect('/admin');
        }
        $error = $res['message'];
    }
    renderPage('auth_admin', ['noLayout' => true, 'settings' => $settings, 'error' => $error]);
    exit;
}

if ($uri === '/admin/logout') {
    $auth->logoutAdmin();
    redirect('/admin/auth');
}

// =========================================================================
// 3. ZORVPAY WEBHOOK (AUTO WALLET CREDIT)
// =========================================================================

if ($uri === '/api/webhook/zorvpay' && $method === 'POST') {
    $rawBody = file_get_contents('php://input') ?: '';
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $zorvpay = new ZorvPayService($config, $settings);

    if (!$zorvpay->verifyWebhookSignature($rawBody, $headers)) {
        jsonResponse(['success' => false, 'message' => 'Invalid webhook signature'], 401);
    }

    $payload = json_decode($rawBody, true) ?: [];
    $data = $payload['data'] ?? $payload;
    $orderId = $data['order_id'] ?? $data['orderId'] ?? '';
    $status  = strtolower((string)($data['status'] ?? $payload['event'] ?? ''));

    if ($orderId && in_array($status, ['paid', 'success', 'completed', 'payment.success', 'order.paid'], true)) {
        $txn = $store->get('transactions/' . $orderId);
        if (is_array($txn) && ($txn['type'] ?? '') === 'deposit') {
            creditDepositOnce($store, $txn, (string)($data['utr'] ?? $data['transaction_id'] ?? ''));
        }
    }

    jsonResponse(['success' => true]);
}

// =========================================================================
// 4. MERCHANT REST APIs v1 (OTP SEND, OTP VERIFY, CONNECT STATUS, HISTORY)
// =========================================================================

if (str_starts_with($uri, '/api/v1/')) {
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($input)) $input = [];

    $apiKey = $_SERVER['HTTP_X_API_KEY']
        ?? $_GET['api_key']
        ?? $input['api_key']
        ?? '';

    if (empty($apiKey)) {
        jsonResponse(['status' => false, 'message' => 'API key is required (X-API-Key header or api_key param).'], 401);
    }

    $allApis = $store->getList('apis');
    $matchedApi = null;
    foreach ($allApis as $a) {
        if (hash_equals((string)($a['api_key'] ?? ''), (string)$apiKey)) {
            $matchedApi = $a;
            break;
        }
    }

    if (!$matchedApi) {
        jsonResponse(['status' => false, 'message' => 'Invalid API key.'], 401);
    }

    $provider = $matchedApi['provider'] ?? 'phonepe';

    // POST /api/v1/otp/send
    if ($uri === '/api/v1/otp/send' && $method === 'POST') {
        $phone = trim((string)($input['phone'] ?? $_POST['phone'] ?? ''));
        $upiId = trim((string)($input['upi_id'] ?? $input['upiId'] ?? $_POST['upi_id'] ?? ''));
        $captcha = trim((string)($input['captcha'] ?? ''));

        if ($provider === 'phonepe') {
            $svc = new PhonePeService($store);
            $res = $svc->sendOtp($phone, $matchedApi['id'], $matchedApi['user_id']);
        } else {
            $svc = new NpciService($store);
            $res = $svc->sendOtp($phone, $upiId, $matchedApi['id'], $matchedApi['user_id'], $captcha);
        }

        $otpId = 'OTP-' . strtoupper(bin2hex(random_bytes(4)));
        $store->set('otps/' . $otpId, [
            'id' => $otpId,
            'user_id' => $matchedApi['user_id'],
            'api_id' => $matchedApi['id'],
            'api_name' => $matchedApi['name'],
            'provider' => $provider,
            'phone' => $phone,
            'upi_id' => $upiId,
            'session_id' => $res['session_id'] ?? '',
            'status' => $res['success'] ? 'sent' : 'failed',
            'created_at' => time(),
        ]);

        jsonResponse(array_merge(['otp_id' => $otpId, 'provider' => $provider], $res), $res['success'] ? 200 : 400);
    }

    // POST /api/v1/otp/verify
    if ($uri === '/api/v1/otp/verify' && $method === 'POST') {
        $sessionId = trim((string)($input['session_id'] ?? $_POST['session_id'] ?? ''));
        $otp       = trim((string)($input['otp'] ?? $_POST['otp'] ?? ''));
        $bankLast4 = trim((string)($input['bank_last4'] ?? $input['bankLast4'] ?? ''));
        $phone     = trim((string)($input['phone'] ?? ''));
        $upiId     = trim((string)($input['upi_id'] ?? $input['upiId'] ?? ''));

        if ($provider === 'phonepe') {
            $svc = new PhonePeService($store);
            $res = $svc->verifyOtp($sessionId, $otp);
        } else {
            $svc = new NpciService($store);
            $res = $svc->validateOtp($sessionId, $otp, $bankLast4, $phone, $upiId);
        }

        // Update matching OTP log status
        if ($sessionId) {
            foreach ($store->getList('otps') as $oid => $o) {
                if (($o['session_id'] ?? '') === $sessionId) {
                    $store->update('otps/' . $oid, ['status' => $res['success'] ? 'verified' : 'failed']);
                }
            }
        }

        jsonResponse(array_merge(['provider' => $provider], $res), $res['success'] ? 200 : 400);
    }

    // GET /api/v1/connect/status
    if ($uri === '/api/v1/connect/status' && $method === 'GET') {
        $accounts = [];
        foreach ($store->getList('connected_accounts') as $acc) {
            if (($acc['api_id'] ?? '') === $matchedApi['id']) {
                $accounts[] = [
                    'account_id' => $acc['id'],
                    'phone' => $acc['phone'],
                    'upi_id' => $acc['upi_id'] ?? '',
                    'merchant_id' => $acc['merchant_id'] ?? '',
                    'provider' => $acc['provider'],
                    'status' => $acc['status'],
                    'connected_at' => $acc['connected_at'],
                ];
            }
        }
        jsonResponse([
            'status' => true,
            'api_name' => $matchedApi['name'],
            'provider' => $provider,
            'connected_count' => count($accounts),
            'accounts' => $accounts,
        ]);
    }

    // GET /api/v1/transactions
    if ($uri === '/api/v1/transactions' && $method === 'GET') {
        $accountId = $_GET['account_id'] ?? '';
        $acc = $accountId ? $store->get('connected_accounts/' . $accountId) : null;
        if (!$acc || ($acc['api_id'] ?? '') !== $matchedApi['id']) {
            jsonResponse(['status' => false, 'message' => 'Connected account not found for this API key.'], 404);
        }
        if ($provider === 'phonepe') {
            $svc = new PhonePeService($store);
            jsonResponse($svc->getHistory($acc));
        }
        jsonResponse(['status' => true, 'message' => 'NPCI account active.', 'account' => ['phone' => $acc['phone'], 'upi_id' => $acc['upi_id']]]);
    }

    jsonResponse(['status' => false, 'message' => 'API endpoint not found.'], 404);
}

// =========================================================================
// 5. USER PANEL ROUTES (5 PAGES)
// =========================================================================

$userRoutes = ['/dashboard', '/otps', '/apis', '/apis/buy', '/wallet', '/wallet/add', '/wallet/verify', '/connected-accounts'];
if (in_array($uri, $userRoutes, true)) {
    $user = $auth->currentUser();
    if (!$user) {
        redirect('/login');
    }
    $uid = $user['id'];

    // Filter user's own records
    $userApis = array_filter($store->getList('apis'), fn($a) => ($a['user_id'] ?? '') === $uid);
    $userAccounts = array_filter($store->getList('connected_accounts'), fn($c) => ($c['user_id'] ?? '') === $uid);
    $userOtps = array_filter($store->getList('otps'), fn($o) => ($o['user_id'] ?? '') === $uid);
    $userTxns = array_filter($store->getList('transactions'), fn($t) => ($t['user_id'] ?? '') === $uid);

    // Map API names onto accounts
    $apiMap = [];
    foreach ($userApis as $a) $apiMap[$a['id']] = $a['name'];
    foreach ($userAccounts as &$acc) {
        $acc['api_name'] = $apiMap[$acc['api_id'] ?? ''] ?? '—';
    }
    unset($acc);

    // Page 1: Dashboard
    if ($uri === '/dashboard') {
        renderPage('user/dashboard', [
            'panelType' => 'user',
            'activeNav' => 'dashboard',
            'pageTitle' => 'Dashboard',
            'settings' => $settings,
            'user' => $user,
            'stats' => [
                'connected_accounts' => count($userAccounts),
                'otps_sent' => count($userOtps),
                'total_apis' => count($userApis),
            ],
            'recentOtps' => array_slice(sortByDesc($userOtps), 0, 5),
        ]);
        exit;
    }

    // Page 2: OTPs
    if ($uri === '/otps') {
        renderPage('user/otps', [
            'panelType' => 'user',
            'activeNav' => 'otps',
            'pageTitle' => 'OTPs',
            'settings' => $settings,
            'user' => $user,
            'otps' => sortByDesc($userOtps),
        ]);
        exit;
    }

    // Page 3: APIs & Buy Action
    if ($uri === '/apis/buy' && $method === 'POST') {
        $provider = ($_POST['provider'] ?? '') === 'npci' ? 'npci' : 'phonepe';
        $name = trim((string)($_POST['name'] ?? ''));
        $websiteUrl = trim((string)($_POST['website_url'] ?? ''));
        $price = (float)($prices[$provider] ?? ($provider === 'phonepe' ? 499 : 299));

        if ($name === '' || $websiteUrl === '') {
            setFlash('error', 'Please enter both Name and Website URL.');
            redirect('/apis?add=1');
        }

        $balance = (float)($user['wallet_balance'] ?? 0);
        if ($balance < $price) {
            setFlash('error', 'Insufficient wallet balance (' . formatInr($balance) . '). Required: ' . formatInr($price) . '. Please add money first.');
            redirect('/wallet');
        }

        // Deduct wallet balance
        $newBalance = round($balance - $price, 2);
        $store->update('users/' . $uid, ['wallet_balance' => $newBalance]);

        $apiId = 'API-' . strtoupper(bin2hex(random_bytes(4)));
        $apiKey = 'uma_live_' . bin2hex(random_bytes(16));
        $store->set('apis/' . $apiId, [
            'id' => $apiId,
            'user_id' => $uid,
            'user_email' => $user['email'],
            'provider' => $provider,
            'name' => $name,
            'website_url' => $websiteUrl,
            'api_key' => $apiKey,
            'price' => $price,
            'status' => 'active',
            'created_at' => time(),
        ]);

        $txnId = 'BUY-' . strtoupper(bin2hex(random_bytes(4)));
        $store->set('transactions/' . $txnId, [
            'id' => $txnId,
            'user_id' => $uid,
            'user_email' => $user['email'],
            'type' => 'api_buy',
            'description' => strtoupper($provider) . ' API — ' . $name,
            'amount' => $price,
            'status' => 'paid',
            'created_at' => time(),
        ]);

        setFlash('success', 'API purchased successfully! Your API Key and endpoint URLs are ready below.');
        redirect('/apis');
    }

    if ($uri === '/apis') {
        renderPage('user/apis', [
            'panelType' => 'user',
            'activeNav' => 'apis',
            'pageTitle' => 'APIs',
            'settings' => $settings,
            'user' => $user,
            'prices' => $prices,
            'apis' => sortByDesc($userApis),
            'baseUrl' => currentBaseUrl(),
        ]);
        exit;
    }

    // Page 4: Wallet & ZorvPay Auto Payment
    if ($uri === '/wallet/add' && $method === 'POST') {
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        if ($amount < 1) {
            setFlash('error', 'Minimum amount is ₹1.');
            redirect('/wallet');
        }

        $orderId = 'ZVP-' . strtoupper(bin2hex(random_bytes(5)));
        $store->set('transactions/' . $orderId, [
            'id' => $orderId,
            'user_id' => $uid,
            'user_email' => $user['email'],
            'type' => 'deposit',
            'description' => 'Wallet Top-up via ZorvPay',
            'amount' => $amount,
            'status' => 'pending',
            'created_at' => time(),
        ]);

        $baseUrl = currentBaseUrl();
        $redirectUrl = $baseUrl . '/wallet/verify?order_id=' . urlencode($orderId);
        $webhookUrl  = $baseUrl . '/api/webhook/zorvpay';

        $zorvpay = new ZorvPayService($config, $settings);
        $res = $zorvpay->createOrder($orderId, $amount, $user['email'], $user['name'], $redirectUrl, $webhookUrl);

        if ($res['success'] && !empty($res['payment_url'])) {
            redirect($res['payment_url']);
        }

        // Redirect to fallback hosted URL if API returned fallback
        if (!empty($res['fallback_url'])) {
            redirect($res['fallback_url']);
        }

        setFlash('error', 'ZorvPay Error: ' . ($res['message'] ?? 'Could not initiate payment.'));
        redirect('/wallet');
    }

    if ($uri === '/wallet/verify') {
        $orderId = trim((string)($_GET['order_id'] ?? ''));
        $txn = $orderId ? $store->get('transactions/' . $orderId) : null;
        if (!$txn || ($txn['user_id'] ?? '') !== $uid) {
            setFlash('error', 'Order not found.');
            redirect('/wallet');
        }
        if (($txn['status'] ?? '') === 'paid') {
            setFlash('success', 'Payment already verified and credited to your wallet!');
            redirect('/wallet');
        }

        $zorvpay = new ZorvPayService($config, $settings);
        $statusRes = $zorvpay->checkOrderStatus($orderId);
        if ($statusRes['paid']) {
            creditDepositOnce($store, $txn, (string)($statusRes['utr'] ?? ''));
            setFlash('success', formatInr($txn['amount']) . ' credited to your wallet automatically!');
        } else {
            setFlash('error', 'Payment status is still pending (' . ($statusRes['status'] ?? 'pending') . '). Please complete payment or wait a moment.');
        }
        redirect('/wallet');
    }

    if ($uri === '/wallet') {
        renderPage('user/wallet', [
            'panelType' => 'user',
            'activeNav' => 'wallet',
            'pageTitle' => 'Wallet',
            'settings' => $settings,
            'user' => $user,
            'transactions' => sortByDesc($userTxns),
        ]);
        exit;
    }

    // Page 5: Connected Accounts
    if ($uri === '/connected-accounts') {
        renderPage('user/connected_accounts', [
            'panelType' => 'user',
            'activeNav' => 'connected_accounts',
            'pageTitle' => 'Connected Accounts',
            'settings' => $settings,
            'user' => $user,
            'accounts' => sortByDesc($userAccounts, 'connected_at'),
        ]);
        exit;
    }
}

// =========================================================================
// 6. ADMIN PANEL ROUTES (8 PAGES)
// =========================================================================

if ($uri === '/admin' || str_starts_with($uri, '/admin/')) {
    if (!$auth->isAdmin()) {
        redirect('/admin/auth');
    }

    $allUsers    = $store->getList('users');
    $allApis     = $store->getList('apis');
    $allAccounts = $store->getList('connected_accounts');
    $allOtps     = $store->getList('otps');
    $allTxns     = $store->getList('transactions');
    $adminEmail  = $config['admin']['email'];

    // Admin Page 1: Dashboard
    if ($uri === '/admin' || $uri === '/admin/dashboard') {
        $totalDeposits = 0.0;
        $totalApiRev   = 0.0;
        foreach ($allTxns as $t) {
            if (($t['status'] ?? '') === 'paid') {
                if (($t['type'] ?? '') === 'deposit') $totalDeposits += (float)($t['amount'] ?? 0);
                if (($t['type'] ?? '') === 'api_buy') $totalApiRev   += (float)($t['amount'] ?? 0);
            }
        }
        renderPage('admin/dashboard', [
            'panelType' => 'admin',
            'activeNav' => 'dashboard',
            'pageTitle' => 'Admin Dashboard',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
            'stats' => [
                'users' => count($allUsers),
                'apis' => count($allApis),
                'connected_accounts' => count($allAccounts),
                'otps' => count($allOtps),
                'total_deposits' => $totalDeposits,
                'total_api_revenue' => $totalApiRev,
            ],
            'recentTxns' => array_slice(sortByDesc($allTxns), 0, 8),
        ]);
        exit;
    }

    // Admin Page 2: Users
    if ($uri === '/admin/users') {
        renderPage('admin/users', [
            'panelType' => 'admin',
            'activeNav' => 'users',
            'pageTitle' => 'Users',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
            'users' => sortByDesc($allUsers),
        ]);
        exit;
    }

    // Admin Page 3: Wallet Requests
    if ($uri === '/admin/wallet-requests/approve' && $method === 'POST') {
        $orderId = trim((string)($_POST['order_id'] ?? ''));
        $txn = $orderId ? $store->get('transactions/' . $orderId) : null;
        if ($txn && ($txn['type'] ?? '') === 'deposit' && creditDepositOnce($store, $txn, 'ADMIN-APPROVED')) {
            setFlash('success', 'Deposit ' . $orderId . ' approved and credited to user wallet.');
        } else {
            setFlash('error', 'Unable to approve transaction.');
        }
        redirect('/admin/wallet-requests');
    }

    if ($uri === '/admin/wallet-requests') {
        renderPage('admin/wallet_requests', [
            'panelType' => 'admin',
            'activeNav' => 'wallet_requests',
            'pageTitle' => 'Wallet Requests & History',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
            'transactions' => sortByDesc($allTxns),
        ]);
        exit;
    }

    // Admin Page 4: APIs
    if ($uri === '/admin/apis') {
        renderPage('admin/apis', [
            'panelType' => 'admin',
            'activeNav' => 'apis',
            'pageTitle' => 'All APIs',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
            'apis' => sortByDesc($allApis),
        ]);
        exit;
    }

    // Admin Page 5: Connected Accounts
    if ($uri === '/admin/connected-accounts') {
        renderPage('admin/connected_accounts', [
            'panelType' => 'admin',
            'activeNav' => 'connected_accounts',
            'pageTitle' => 'Connected Accounts',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
            'accounts' => sortByDesc($allAccounts, 'connected_at'),
        ]);
        exit;
    }

    // Admin Page 6: OTPs
    if ($uri === '/admin/otps') {
        renderPage('admin/otps', [
            'panelType' => 'admin',
            'activeNav' => 'otps',
            'pageTitle' => 'All OTPs',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
            'otps' => sortByDesc($allOtps),
        ]);
        exit;
    }

    // Admin Page 7: API Price Set
    if ($uri === '/admin/api-prices') {
        if ($method === 'POST') {
            $store->set('api_prices', [
                'phonepe' => round((float)($_POST['phonepe_price'] ?? 499), 2),
                'npci' => round((float)($_POST['npci_price'] ?? 299), 2),
                'updated_at' => time(),
            ]);
            setFlash('success', 'API prices updated successfully.');
            redirect('/admin/api-prices');
        }
        renderPage('admin/api_prices', [
            'panelType' => 'admin',
            'activeNav' => 'api_prices',
            'pageTitle' => 'API Price Set',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
            'prices' => $prices,
        ]);
        exit;
    }

    // Admin Page 8: Settings
    if ($uri === '/admin/settings') {
        if ($method === 'POST') {
            $store->set('settings', [
                'website_name' => trim((string)($_POST['website_name'] ?? 'UPI Merchant APIs')),
                'logo_url' => trim((string)($_POST['logo_url'] ?? '')),
                'tagline' => trim((string)($_POST['tagline'] ?? '')),
                'support_email' => trim((string)($_POST['support_email'] ?? '')),
                'zorvpay_base_url' => rtrim(trim((string)($_POST['zorvpay_base_url'] ?? 'https://zorvpay.onrender.com')), '/'),
                'zorvpay_api_key' => trim((string)($_POST['zorvpay_api_key'] ?? '')),
                'zorvpay_webhook_secret' => trim((string)($_POST['zorvpay_webhook_secret'] ?? '')),
                'maintenance_mode' => !empty($_POST['maintenance_mode']),
            ]);
            setFlash('success', 'Website settings saved.');
            redirect('/admin/settings');
        }
        renderPage('admin/settings', [
            'panelType' => 'admin',
            'activeNav' => 'settings',
            'pageTitle' => 'Settings',
            'settings' => $settings,
            'adminEmail' => $adminEmail,
        ]);
        exit;
    }
}

http_response_code(404);
echo '<h2 style="font-family:sans-serif;text-align:center;margin-top:60px;">404 — Page Not Found</h2>';
