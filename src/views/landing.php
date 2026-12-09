<?php
// src/Views/landing.php
$siteName = $settings['website_name'] ?? 'UPI Merchant APIs';
$tagline = $settings['tagline'] ?? 'Instant PhonePe & NPCI UPI Merchant Verification APIs';
$phonepePrice = $prices['phonepe'] ?? 499;
$npciPrice = $prices['npci'] ?? 299;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($siteName) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Inter',sans-serif;background:#090d16;color:#f1f5f9;min-height:100vh}
a{color:inherit;text-decoration:none}
.hdr{max-width:1160px;margin:0 auto;padding:20px 24px;display:flex;align-items:center;justify-content:space-between}
.logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:18px}
.logo-ico{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#6366f1,#3b82f6);display:flex;align-items:center;justify-content:center}
.hero{max-width:900px;margin:60px auto 50px;padding:0 24px;text-align:center}
.pill{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:rgba(99,102,241,0.15);border:1px solid rgba(99,102,241,0.35);color:#a5b4fc;font-size:12.5px;font-weight:600;margin-bottom:20px}
h1{font-size:clamp(30px,5vw,52px);font-weight:800;line-height:1.12;letter-spacing:-1px;margin-bottom:18px}
.sub{font-size:16px;color:#94a3b8;max-width:640px;margin:0 auto 30px;line-height:1.6}
.cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}
.btn{padding:13px 24px;border-radius:11px;font-weight:600;font-size:14.5px;display:inline-flex;align-items:center;gap:8px}
.btn-p{background:linear-gradient(135deg,#6366f1,#3b82f6);color:#fff}
.btn-o{border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.03)}
.cards{max-width:1040px;margin:40px auto 70px;padding:0 24px;display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px}
.card{background:#111827;border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:24px}
.price{font-size:30px;font-weight:800;margin:10px 0;color:#818cf8}
ul{list-style:none;margin-top:14px;display:grid;gap:8px;color:#cbd5e1;font-size:13.5px}
ul li i{color:#10b981;margin-right:8px}
</style>
</head>
<body>
<header class="hdr">
  <div class="logo">
    <div class="logo-ico"><i class="fa-solid fa-bolt"></i></div>
    <span><?= e($siteName) ?></span>
  </div>
  <div style="display:flex;gap:10px;">
    <a href="/login" class="btn btn-o" style="padding:9px 16px;font-size:13px;">Login</a>
    <a href="/register" class="btn btn-p" style="padding:9px 16px;font-size:13px;">Get Started</a>
  </div>
</header>

<section class="hero">
  <div class="pill"><i class="fa-solid fa-shield-halved"></i> PhonePe Business &amp; NPCI UPI APIs</div>
  <h1>Connect Merchant UPI Accounts via Instant REST APIs</h1>
  <p class="sub"><?= e($tagline) ?>. Buy your API key in seconds, get ready-to-use OTP Send, Verify, and Connect URLs, and monitor every connected account in real time.</p>
  <div class="cta">
    <a href="/register" class="btn btn-p"><i class="fa-solid fa-rocket"></i> Open Merchant Panel</a>
    <a href="/login" class="btn btn-o"><i class="fa-solid fa-right-to-bracket"></i> User Login</a>
  </div>
</section>

<section class="cards">
  <div class="card">
    <div style="font-size:13px;color:#a5b4fc;font-weight:700;">PHONEPE BY UPI</div>
    <div class="price"><?= formatInr($phonepePrice) ?> <span style="font-size:13px;color:#94a3b8;font-weight:500;">/ API</span></div>
    <p style="font-size:13px;color:#94a3b8;">Connect PhonePe Business merchant accounts via OTP &amp; fetch live transaction history.</p>
    <ul>
      <li><i class="fa-solid fa-check"></i> Instant API Key &amp; Endpoints</li>
      <li><i class="fa-solid fa-check"></i> OTP Send, Verify &amp; Status URLs</li>
      <li><i class="fa-solid fa-check"></i> Real-time Connected Account Logs</li>
    </ul>
  </div>
  <div class="card">
    <div style="font-size:13px;color:#34d399;font-weight:700;">NPCI BY UPI</div>
    <div class="price" style="color:#34d399;"><?= formatInr($npciPrice) ?> <span style="font-size:13px;color:#94a3b8;font-weight:500;">/ API</span></div>
    <p style="font-size:13px;color:#94a3b8;">Connect any UPI ID through NPCI OTP verification with bank last-4 validation.</p>
    <ul>
      <li><i class="fa-solid fa-check"></i> Supports All Indian UPI Handles</li>
      <li><i class="fa-solid fa-check"></i> Instant Wallet Activation via ZorvPay</li>
      <li><i class="fa-solid fa-check"></i> Full OTP &amp; Account Analytics</li>
    </ul>
  </div>
</section>
</body>
</html>
