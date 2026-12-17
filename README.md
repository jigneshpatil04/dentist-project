# Lumina Dental Studio Website

A complete, responsive dental clinic website built for XAMPP (PHP 8.1+ with MySQL or automatic JSON fallback).

## Pages Included
- `index.php` — Landing page with hero, trust strip, filterable services, interactive Visit Finder, doctors, testimonials, and FAQ accordion.
- `services.php` — Full dental treatments, transparent fee guide, membership plan, and accepted PPO insurances.
- `doctors.php` — Clinical team profiles with credentials, languages, specialties, and direct booking links.
- `about.php` — Clinic philosophy, 3D/Airflow technology highlights, and patient comfort menu.
- `book.php` — Online appointment request form with time-slot picker, CSRF protection, validation, and printable reference confirmation.
- `contact.php` — Contact inquiry form, clinic hours, emergency phone, and parking details.
- `admin.php` — Staff Reception Portal (demo login: `admin` / `lumina2026`) to review and update appointment statuses, send background WhatsApp confirmations, and read contact inquiries.
- `whatsapp-service/` — Local Node.js WhatsApp background service (`http://127.0.0.1:3001`) so clicking **Confirm** sends confirmation messages automatically in the background without opening a WhatsApp browser tab.

## Automatic Background WhatsApp Setup
1. Start the background service by running `whatsapp-service\start-whatsapp.bat` (or `node whatsapp-service/server.js`).
2. Open `admin.php` in your browser, sign in, and scan the WhatsApp QR code once via **WhatsApp → Linked Devices**.
3. From then on, clicking **Confirm** (or **Send WhatsApp**) sends the confirmation message with the patient's updated date and time automatically in the background.

## Running in XAMPP
1. Start **Apache** (and optionally **MySQL**) in the XAMPP Control Panel.
2. Visit `http://localhost/dentist%20project/` in your browser.
3. **(Optional MySQL Setup)** Open `http://localhost/phpmyadmin`, import `database.sql`, and appointments/messages will automatically store in the `lumina_dental` MySQL database. Without MySQL, the app automatically stores submissions locally in `data/appointments.json` and `data/messages.json`.
