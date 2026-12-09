<?php
// src/Views/user/dashboard.php
?>
<div class="grid grid-4" style="margin-bottom:20px;">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">Connected Accounts</span>
      <div class="stat-ico"><i class="fa-solid fa-link"></i></div>
    </div>
    <div class="stat-val"><?= (int)$stats['connected_accounts'] ?></div>
  </div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">OTPs Sent</span>
      <div class="stat-ico" style="background:rgba(59,130,246,0.14);color:#60a5fa;"><i class="fa-solid fa-comment-sms"></i></div>
    </div>
    <div class="stat-val"><?= (int)$stats['otps_sent'] ?></div>
  </div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">Active APIs</span>
      <div class="stat-ico" style="background:rgba(16,185,129,0.14);color:#34d399;"><i class="fa-solid fa-key"></i></div>
    </div>
    <div class="stat-val"><?= (int)$stats['total_apis'] ?></div>
  </div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">Wallet Balance</span>
      <div class="stat-ico" style="background:rgba(245,158,11,0.14);color:#fbbf24;"><i class="fa-solid fa-wallet"></i></div>
    </div>
    <div class="stat-val"><?= formatInr($user['wallet_balance'] ?? 0) ?></div>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-title">
      <span>Recent OTP Activity</span>
      <a href="/otps" class="btn btn-outline btn-sm">View All</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Phone</th><th>Provider</th><th>Status</th><th>Time</th></tr></thead>
        <tbody>
          <?php if (empty($recentOtps)): ?>
            <tr><td colspan="4" style="color:var(--muted);text-align:center;">No OTPs sent yet.</td></tr>
          <?php else: foreach ($recentOtps as $o): ?>
            <tr>
              <td><?= e($o['phone'] ?? '-') ?></td>
              <td><span class="badge badge-info"><?= strtoupper(e($o['provider'] ?? '')) ?></span></td>
              <td>
                <span class="badge <?= ($o['status']??'')==='verified'?'badge-success':(($o['status']??'')==='failed'?'badge-danger':'badge-warning') ?>">
                  <?= e($o['status'] ?? 'sent') ?>
                </span>
              </td>
              <td style="color:var(--muted);"><?= formatTime($o['created_at'] ?? 0) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-title">
      <span>Quick Actions</span>
    </div>
    <div style="display:grid;gap:12px;">
      <a href="/apis" class="btn btn-primary" style="justify-content:space-between;">
        <span><i class="fa-solid fa-cart-plus"></i> Buy / Manage Merchant APIs</span>
        <i class="fa-solid fa-arrow-right"></i>
      </a>
      <a href="/wallet" class="btn btn-outline" style="justify-content:space-between;">
        <span><i class="fa-solid fa-plus-circle"></i> Add Money to Wallet (ZorvPay)</span>
        <i class="fa-solid fa-arrow-right"></i>
      </a>
      <a href="/connected-accounts" class="btn btn-outline" style="justify-content:space-between;">
        <span><i class="fa-solid fa-link"></i> View Connected Accounts</span>
        <i class="fa-solid fa-arrow-right"></i>
      </a>
    </div>
  </div>
</div>
