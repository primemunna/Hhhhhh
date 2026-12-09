<?php
// src/Views/user/wallet.php
?>
<div class="grid grid-2" style="margin-bottom:20px;">
  <div class="card">
    <div class="stat-label">Available Wallet Balance</div>
    <div class="stat-val" style="font-size:34px;color:#34d399;margin:8px 0 14px;"><?= formatInr($user['wallet_balance'] ?? 0) ?></div>
    <button class="btn btn-primary" onclick="document.getElementById('addMoneyForm').style.display='block'">
      <i class="fa-solid fa-plus"></i> Add Money
    </button>
  </div>

  <div class="card" id="addMoneyForm" style="display:<?= isset($_GET['add']) ? 'block' : 'block' ?>;">
    <div class="card-title">
      <span>Add Money via ZorvPay (Auto Payment)</span>
      <span class="badge badge-info">Instant Credit</span>
    </div>
    <form method="POST" action="/wallet/add">
      <div class="form-group">
        <label class="form-label">Enter Amount (INR ₹)</label>
        <input type="number" name="amount" min="1" step="0.01" class="input" required placeholder="e.g. 500">
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">
        <i class="fa-solid fa-bolt"></i> Proceed to ZorvPay Auto Payment
      </button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-title"><span>Wallet &amp; Purchase History</span></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Order / TXN ID</th>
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
          <tr><td colspan="7" style="color:var(--muted);text-align:center;padding:24px;">No wallet transactions yet.</td></tr>
        <?php else: foreach ($transactions as $t):
          $st = $t['status'] ?? 'pending';
        ?>
          <tr>
            <td><code class="mono"><?= e($t['id'] ?? '-') ?></code></td>
            <td><?= ($t['type']??'')==='api_buy' ? 'API Buy' : 'Wallet Deposit' ?></td>
            <td><?= e($t['description'] ?? '—') ?></td>
            <td style="font-weight:700;color:<?= ($t['type']??'')==='api_buy'?'#f87171':'#34d399' ?>;">
              <?= ($t['type']??'')==='api_buy' ? '-' : '+' ?><?= formatInr($t['amount'] ?? 0) ?>
            </td>
            <td>
              <span class="badge <?= $st==='paid'?'badge-success':($st==='failed'?'badge-danger':'badge-warning') ?>">
                <?= ucfirst(e($st)) ?>
              </span>
            </td>
            <td style="color:var(--muted);"><?= formatTime($t['created_at'] ?? 0) ?></td>
            <td>
              <?php if (($t['type']??'') === 'deposit' && $st === 'pending'): ?>
                <a href="/wallet/verify?order_id=<?= urlencode($t['id']) ?>" class="btn btn-outline btn-sm">Check Status</a>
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
