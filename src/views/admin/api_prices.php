<?php
// src/Views/admin/api_prices.php
?>
<div class="card" style="max-width:560px;">
  <div class="card-title">
    <span>API Price Settings</span>
    <span class="badge badge-info">INR (₹)</span>
  </div>
  <form method="POST" action="/admin/api-prices">
    <div class="form-group">
      <label class="form-label">Enter PhonePe API Price (₹)</label>
      <input type="number" step="0.01" min="0" name="phonepe_price" class="input" required value="<?= e((string)($prices['phonepe'] ?? 499)) ?>">
    </div>
    <div class="form-group">
      <label class="form-label">Enter NPCI API Price (₹)</label>
      <input type="number" step="0.01" min="0" name="npci_price" class="input" required value="<?= e((string)($prices['npci'] ?? 299)) ?>">
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save API Prices</button>
  </form>
</div>
