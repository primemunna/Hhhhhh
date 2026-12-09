<?php
// src/Views/user/connected_accounts.php
?>
<div class="card">
  <div class="card-title">
    <span>Connected Accounts (via Your APIs)</span>
    <span class="badge badge-success"><?= count($accounts) ?> Connected</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Account ID</th>
          <th>Phone Number</th>
          <th>UPI ID / Merchant ID</th>
          <th>Provider</th>
          <th>API Name</th>
          <th>Status</th>
          <th>Connected At</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($accounts)): ?>
          <tr><td colspan="7" style="color:var(--muted);text-align:center;padding:28px;">No accounts connected via your APIs yet.</td></tr>
        <?php else: foreach ($accounts as $acc): ?>
          <tr>
            <td><code class="mono"><?= e($acc['id'] ?? '-') ?></code></td>
            <td style="font-weight:600;"><?= e($acc['phone'] ?? '-') ?></td>
            <td><?= e($acc['upi_id'] ?: ($acc['merchant_id'] ?? '—')) ?></td>
            <td><span class="badge badge-info"><?= strtoupper(e($acc['provider'] ?? '')) ?></span></td>
            <td><?= e($acc['api_name'] ?? '—') ?></td>
            <td><span class="badge badge-success"><?= ucfirst(e($acc['status'] ?? 'connected')) ?></span></td>
            <td style="color:var(--muted);"><?= formatTime($acc['connected_at'] ?? 0) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
