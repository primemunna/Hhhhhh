<?php
// src/Views/admin/apis.php
?>
<div class="card">
  <div class="card-title">
    <span>All Purchased Merchant APIs</span>
    <span class="badge badge-info"><?= count($apis) ?> APIs</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>API Name</th>
          <th>Provider</th>
          <th>User Email</th>
          <th>Website URL</th>
          <th>API Key</th>
          <th>Price Paid</th>
          <th>Created At</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($apis)): ?>
          <tr><td colspan="7" style="color:var(--muted);text-align:center;padding:28px;">No APIs purchased yet.</td></tr>
        <?php else: foreach ($apis as $api): ?>
          <tr>
            <td style="font-weight:600;"><?= e($api['name'] ?? '-') ?></td>
            <td><span class="badge badge-info"><?= strtoupper(e($api['provider'] ?? '')) ?></span></td>
            <td><?= e($api['user_email'] ?? $api['user_id'] ?? '-') ?></td>
            <td><a href="<?= e($api['website_url'] ?? '#') ?>" target="_blank" style="color:#818cf8;"><?= e($api['website_url'] ?? '-') ?></a></td>
            <td><code class="mono"><?= e($api['api_key'] ?? '-') ?></code></td>
            <td style="font-weight:700;"><?= formatInr($api['price'] ?? 0) ?></td>
            <td style="color:var(--muted);"><?= formatTime($api['created_at'] ?? 0) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
