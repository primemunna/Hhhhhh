<?php
// src/Views/admin/wallet_requests.php
?>
<div class="card">
  <div class="card-title">
    <span>Wallet Add Money &amp; API Buy History</span>
    <span class="badge badge-info"><?= count($transactions) ?> Records</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Order / TXN ID</th>
          <th>User Email / ID</th>
          <th>Type</th>
          <th>Description</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Date</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($transactions)): ?>
          <tr><td colspan="8" style="color:var(--muted);text-align:center;padding:28px;">No wallet or API buy history found.</td></tr>
        <?php else: foreach ($transactions as $t):
          $st = $t['status'] ?? 'pending';
        ?>
          <tr>
            <td><code class="mono"><?= e($t['id'] ?? '-') ?></code></td>
            <td><?= e($t['user_email'] ?? $t['user_id'] ?? '-') ?></td>
            <td>
              <span class="badge <?= ($t['type']??'')==='api_buy'?'badge-info':'badge-success' ?>">
                <?= ($t['type']??'')==='api_buy' ? 'API Buy' : 'Wallet Add' ?>
              </span>
            </td>
            <td><?= e($t['description'] ?? '—') ?></td>
            <td style="font-weight:700;"><?= formatInr($t['amount'] ?? 0) ?></td>
            <td>
              <span class="badge <?= $st==='paid'?'badge-success':($st==='failed'?'badge-danger':'badge-warning') ?>">
                <?= ucfirst(e($st)) ?>
              </span>
            </td>
            <td style="color:var(--muted);"><?= formatTime($t['created_at'] ?? 0) ?></td>
            <td>
              <?php if (($t['type']??'') === 'deposit' && $st === 'pending'): ?>
                <form method="POST" action="/admin/wallet-requests/approve" style="display:inline;">
                  <input type="hidden" name="order_id" value="<?= e($t['id']) ?>">
                  <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                </form>
              <?php else: ?>
                <span style="color:var(--muted);">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
