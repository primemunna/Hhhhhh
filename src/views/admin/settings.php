<?php
// src/Views/admin/settings.php
?>
<div class="card" style="max-width:680px;">
  <div class="card-title">
    <span>Website &amp; Gateway Settings</span>
  </div>
  <form method="POST" action="/admin/settings">
    <div class="grid grid-2">
      <div class="form-group">
        <label class="form-label">Website Name</label>
        <input type="text" name="website_name" class="input" required value="<?= e($settings['website_name'] ?? 'UPI Merchant APIs') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Logo URL (PNG/SVG/JPG)</label>
        <input type="url" name="logo_url" class="input" placeholder="https://example.com/logo.png" value="<?= e($settings['logo_url'] ?? '') ?>">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Website Tagline</label>
      <input type="text" name="tagline" class="input" value="<?= e($settings['tagline'] ?? '') ?>">
    </div>

    <div class="form-group">
      <label class="form-label">Support Email</label>
      <input type="email" name="support_email" class="input" value="<?= e($settings['support_email'] ?? '') ?>">
    </div>

    <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">

    <div class="form-group">
      <label class="form-label">ZorvPay Base URL</label>
      <input type="url" name="zorvpay_base_url" class="input" value="<?= e($settings['zorvpay_base_url'] ?? 'https://zorvpay.onrender.com') ?>">
    </div>
    <div class="grid grid-2">
      <div class="form-group">
        <label class="form-label">ZorvPay API Key</label>
        <input type="text" name="zorvpay_api_key" class="input" value="<?= e($settings['zorvpay_api_key'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">ZorvPay Webhook Secret</label>
        <input type="text" name="zorvpay_webhook_secret" class="input" value="<?= e($settings['zorvpay_webhook_secret'] ?? '') ?>">
      </div>
    </div>

    <div class="form-group" style="display:flex;align-items:center;gap:10px;">
      <input type="checkbox" id="maint" name="maintenance_mode" value="1" <?= !empty($settings['maintenance_mode']) ? 'checked' : '' ?> style="width:auto;">
      <label for="maint" style="font-size:13px;color:var(--text);">Enable Maintenance Mode</label>
    </div>

    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Save Settings</button>
  </form>
</div>
