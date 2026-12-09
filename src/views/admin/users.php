<?php
// src/Views/admin/users.php
?>
<div class="card">
  <div class="card-title">
    <span>All Registered Users</span>
    <span class="badge badge-info"><?= count($users) ?> Users</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>User ID</th>
          <th>Name</th>
          <th>Gmail / Email</th>
          <th>Wallet Balance</th>
          <th>Status</th>
          <th>Joined Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr><td colspan="6" style="color:var(--muted);text-align:center;padding:28px;">No registered users yet.</td></tr>
        <?php else: foreach ($users as $u): ?>
          <tr>
            <td><code class="mono"><?= e($u['id'] ?? '-') ?></code></td>
            <td style="font-weight:600;"><?= e($u['name'] ?? '-') ?></td>
            <td><?= e($u['email'] ?? '-') ?></td>
            <td style="font-weight:700;color:#34d399;"><?= formatInr($u['wallet_balance'] ?? 0) ?></td>
            <td><span class="badge badge-success"><?= ucfirst(e($u['status'] ?? 'active')) ?></span></td>
            <td style="color:var(--muted);"><?= formatTime($u['created_at'] ?? 0) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
