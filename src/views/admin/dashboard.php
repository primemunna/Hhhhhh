<?php
// src/Views/admin/dashboard.php
?>
<div class="grid grid-4" style="margin-bottom:20px;">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">Total Users</span>
      <div class="stat-ico"><i class="fa-solid fa-users"></i></div>
    </div>
    <div class="stat-val"><?= (int)$stats['users'] ?></div>
  </div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">Total APIs Sold</span>
      <div class="stat-ico" style="background:rgba(16,185,129,0.14);color:#34d399;"><i class="fa-solid fa-key"></i></div>
    </div>
    <div class="stat-val"><?= (int)$stats['apis'] ?></div>
  </div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">Connected Accounts</span>
      <div class="stat-ico" style="background:rgba(59,130,246,0.14);color:#60a5fa;"><i class="fa-solid fa-link"></i></div>
    </div>
    <div class="stat-val"><?= (int)$stats['connected_accounts'] ?></div>
  </div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <span class="stat-label">Total OTPs Sent</span>
      <div class="stat-ico" style="background:rgba(245,158,11,0.14);color:#fbbf24;"><i class="fa-solid fa-comment-sms"></i></div>
    </div>
    <div class="stat-val"><?= (int)$stats['otps'] ?></div>
  </div>
</div>

<div class="grid grid-2" style="margin-bottom:20px;">
  <div class="card">
    <div class="stat-label">Total Wallet Deposits (Paid)</div>
    <div class="stat-val" style="color:#34d399;"><?= formatInr($stats['total_deposits']) ?></div>
  </div>
  <div class="card">
    <div class="stat-label">Total API Sales Revenue</div>
    <div class="stat-val" style="color:#818cf8;"><?= formatInr($stats['total_api_revenue']) ?></div>
  </div>
</div>

<div class="card">
  <div class="card-title">
    <span>Recent Wallet &amp; API Activity</span>
    <a href="/admin/wallet-requests" class="btn btn-outline btn-sm">View All</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>ID</th><th>User</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php if (empty($recentTxns)): ?>
          <tr><td colspan="6" style="color:var(--muted);text-align:center;">No transactions yet.</td></tr>
        <?php else: foreach ($recentTxns as $t): ?>
          <tr>
            <td><code class="mono"><?= e($t['id'] ?? '-') ?></code></td>
            <td><?= e($t['user_email'] ?? $t['user_id'] ?? '-') ?></td>
            <td><?= ($t['type']??'')==='api_buy' ? 'API Buy' : 'Wallet Add' ?></td>
            <td style="font-weight:700;"><?= formatInr($t['amount'] ?? 0) ?></td>
            <td><span class="badge <?= ($t['status']??'')==='paid'?'badge-success':'badge-warning' ?>"><?= e($t['status'] ?? 'pending') ?></span></td>
            <td style="color:var(--muted);"><?= formatTime($t['created_at'] ?? 0) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
