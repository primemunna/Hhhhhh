<?php
// src/Views/user/apis.php
$phonepePrice = (float)($prices['phonepe'] ?? 499);
$npciPrice = (float)($prices['npci'] ?? 299);
$showForm = empty($apis) || isset($_GET['add']);
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
  <div>
    <h2 style="font-size:18px;font-weight:700;">Your Merchant APIs</h2>
    <p style="font-size:13px;color:var(--muted);">Buy PhonePe by UPI or NPCI by UPI APIs using your wallet balance.</p>
  </div>
  <?php if (!empty($apis)): ?>
    <button class="btn btn-primary" onclick="document.getElementById('buyApiBox').style.display='block'">
      <i class="fa-solid fa-plus"></i> Add New API
    </button>
  <?php endif; ?>
</div>

<div class="card" id="buyApiBox" style="margin-bottom:20px;display:<?= $showForm ? 'block' : 'none' ?>;">
  <div class="card-title">
    <span><?= empty($apis) ? 'Buy Your First Merchant API' : 'Add Another Merchant API' ?></span>
    <span class="badge badge-success">Wallet: <?= formatInr($user['wallet_balance'] ?? 0) ?></span>
  </div>
  <form method="POST" action="/apis/buy">
    <div class="grid grid-2">
      <div class="form-group">
        <label class="form-label">Select API Provider</label>
        <select name="provider" required>
          <option value="phonepe">PhonePe by UPI — <?= formatInr($phonepePrice) ?></option>
          <option value="npci">NPCI by UPI — <?= formatInr($npciPrice) ?></option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Enter Name (App / Project Name)</label>
        <input type="text" name="name" class="input" required placeholder="e.g. My Shop Checkout">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Enter Website URL</label>
      <input type="url" name="website_url" class="input" required placeholder="https://example.com">
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-cart-shopping"></i> Buy API Now</button>
      <a href="/wallet" class="btn btn-outline btn-sm"><i class="fa-solid fa-wallet"></i> Need Balance? Add Money</a>
    </div>
  </form>
</div>

<?php if (!empty($apis)): ?>
  <div class="grid" style="gap:16px;">
    <?php foreach ($apis as $api):
      $apiKey = $api['api_key'];
      $otpSendUrl = $baseUrl . '/api/v1/otp/send';
      $verifyUrl  = $baseUrl . '/api/v1/otp/verify';
      $connectUrl = $baseUrl . '/api/v1/connect/status?api_key=' . urlencode($apiKey);
    ?>
      <div class="card">
        <div class="card-title">
          <div>
            <span style="font-size:16px;"><?= e($api['name']) ?></span>
            <span class="badge badge-info" style="margin-left:8px;"><?= strtoupper(e($api['provider'])) ?> BY UPI</span>
          </div>
          <span class="badge badge-success">Active</span>
        </div>
        <p style="font-size:12.5px;color:var(--muted);margin-bottom:14px;">
          Website: <a href="<?= e($api['website_url']) ?>" target="_blank" style="color:#818cf8;"><?= e($api['website_url']) ?></a>
          &bull; Purchased: <?= formatTime($api['created_at'] ?? 0) ?>
        </p>

        <div class="grid grid-2" style="gap:12px;">
          <div style="background:var(--surface-2);padding:12px;border-radius:10px;border:1px solid var(--border);">
            <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">API KEY</div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
              <code class="mono"><?= e($apiKey) ?></code>
              <button class="btn btn-outline btn-sm" onclick="copyText('<?= e($apiKey) ?>', this)">Copy</button>
            </div>
          </div>

          <div style="background:var(--surface-2);padding:12px;border-radius:10px;border:1px solid var(--border);">
            <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">OTP SEND URL (POST)</div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
              <code class="mono"><?= e($otpSendUrl) ?></code>
              <button class="btn btn-outline btn-sm" onclick="copyText('<?= e($otpSendUrl) ?>', this)">Copy</button>
            </div>
          </div>

          <div style="background:var(--surface-2);padding:12px;border-radius:10px;border:1px solid var(--border);">
            <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">VERIFY URL (POST)</div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
              <code class="mono"><?= e($verifyUrl) ?></code>
              <button class="btn btn-outline btn-sm" onclick="copyText('<?= e($verifyUrl) ?>', this)">Copy</button>
            </div>
          </div>

          <div style="background:var(--surface-2);padding:12px;border-radius:10px;border:1px solid var(--border);">
            <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">CONNECT / STATUS URL (GET)</div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
              <code class="mono"><?= e($connectUrl) ?></code>
              <button class="btn btn-outline btn-sm" onclick="copyText('<?= e($connectUrl) ?>', this)">Copy</button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
