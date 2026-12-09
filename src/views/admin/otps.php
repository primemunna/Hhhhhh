<?php
// src/Views/admin/otps.php
?>
<div class="card">
  <div class="card-title">
    <span>All OTP Logs</span>
    <span class="badge badge-info"><?= count($otps) ?> Total</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>OTP ID</th>
          <th>User ID</th>
          <th>Phone Number</th>
          <th>Provider</th>
          <th>API Name</th>
          <th>Status</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($otps)): ?>
          <tr><td colspan="7" style="color:var(--muted);text-align:center;padding:28px;">No OTP logs found.</td></tr>
        <?php else: foreach ($otps as $o):
          $st = $o['status'] ?? 'sent';
        ?>
          <tr>
            <td><code class="mono"><?= e($o['id'] ?? '-') ?></code></td>
            <td><code class="mono"><?= e($o['user_id'] ?? '-') ?></code></td>
            <td style="font-weight:600;"><?= e($o['phone'] ?? '-') ?></td>
            <td><span class="badge badge-info"><?= strtoupper(e($o['provider'] ?? '')) ?></span></td>
            <td><?= e($o['api_name'] ?? '—') ?></td>
            <td>
              <span class="badge <?= $st==='verified'?'badge-success':($st==='failed'?'badge-danger':'badge-warning') ?>">
                <?= ucfirst(e($st)) ?>
              </span>
            </td>
            <td style="color:var(--muted);"><?= formatTime($o['created_at'] ?? 0) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
