# Going Live — PHP Web Hosting + Meta WhatsApp Cloud API Guide

A ready-to-upload production package (`dist/dentist-live-site.zip`) has been generated for shared PHP hosting (Hostinger, cPanel, Namecheap, Bluehost, etc.) with PHP 8.1+ and cURL enabled.

---

## Step 1: Upload Website Files
1. Open your hosting **File Manager** (cPanel / Hostinger hPanel) and go to `public_html/` (or a subdomain folder).
2. Upload **`dist/dentist-live-site.zip`** and click **Extract**.
3. Ensure `data/`, `data/prescriptions/`, and `data/sessions/` have write permissions (`755` or `775`).

---

## Step 2: Set Production Passcode & Optional MySQL
1. In `config/`, copy `production.example.php` to **`config/production.php`**.
2. Set a strong Staff Portal passcode:
   ```php
   <?php
   define('ADMIN_USER', 'admin');
   define('ADMIN_PASS', 'YourStrongPasscodeHere!');
   ```
3. *(Optional)* To use MySQL instead of JSON storage:
   - Create a MySQL database & user in cPanel/hPanel.
   - Import `database.sql` in **phpMyAdmin**.
   - Uncomment and fill `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` inside `config/production.php`.
   - *(Without MySQL, the website automatically stores bookings, messages, prescriptions, and feedback securely in `data/*.json`.)*

---

## Step 3: Connect Meta WhatsApp Cloud API (No PC/QR Scanner Needed)
1. Go to [Meta for Developers](https://developers.facebook.com/) → **Create App** → **Business** → add the **WhatsApp** product.
2. Under **WhatsApp → API Setup**, copy your:
   - **Phone Number ID**
   - **Permanent Access Token** (create a System User token in Business Settings with `whatsapp_business_messaging` permission so it never expires).
3. Open `https://yourdomain.com/admin.php?page=scanner`, sign in, and:
   - Set **WhatsApp Sending Mode** to **Meta WhatsApp Cloud API (Recommended for Live Web Hosting)**.
   - Paste your **Phone Number ID**, **Permanent Access Token**, and choose a **Webhook Verify Token** (default: `lumina_wa_verify_2026`).
   - Click **Save WhatsApp Settings**, then send a **Test WhatsApp** message to verify delivery.

---

## Step 4: Enable Automatic Patient Feedback Replies (Optional)
1. In Meta for Developers → **WhatsApp → Configuration → Webhook**:
   - **Callback URL**: `https://yourdomain.com/whatsapp-webhook.php`
   - **Verify Token**: the same Verify Token saved in Step 3 (`lumina_wa_verify_2026`).
2. Click **Verify and Save**, then subscribe to the **`messages`** webhook field.
3. Whenever a patient replies `1`–`5` (with an optional comment) after receiving their prescription PDF, `whatsapp-webhook.php` automatically saves their rating to `data/feedback.json`, displays it on the homepage and Staff Portal, and sends a thank-you reply.
