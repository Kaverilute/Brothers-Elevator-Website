# Brothers Elevator — Corporate Website & Admin Management System

A complete, production-ready PHP 8.2+ & MySQL corporate website, CMS, SEO platform, and Lead/Enquiry Management System built for **Brothers Elevator** (Nashik, Maharashtra, India).

---

## Technology Stack
- **Backend:** Core PHP 8.2+ (OOP, PDO prepared statements, native sessions, native SMTP client)
- **Database:** MySQL 8.0+ / MariaDB 10.4+ (`utf8mb4_unicode_ci`, foreign keys, indexed tables)
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (Fetch API), Bootstrap 5.3, Bootstrap Icons, Google Fonts (`Montserrat` & `Inter` with `Arial, sans-serif` fallback)
- **Zero Build Tools / External Runtime:** No Composer, Node.js, NPM, or external frameworks required. Compatible with standard shared hosting (Hostinger, cPanel, XAMPP).

---

## Folder Structure
- `/` — Public website pages (`index.php`, `about-us.php`, `products.php`, `product-details.php`, `services.php`, `service-details.php`, `industries.php`, `projects.php`, `project-details.php`, `gallery.php`, `blog.php`, `blog-details.php`, `contact-us.php`, `request-quote.php`, `privacy-policy.php`, `terms-and-conditions.php`, `page.php`, `sitemap.php`, `robots.php`, `404.php`)
- `/admin/` — Secure Role-Based Admin Dashboard & CMS modules
- `/config/` — Database & application configuration (protected via `.htaccess`)
- `/includes/` — OOP core classes (`Database`, `Auth`, `Csrf`, `Validator`, `Uploader`, `Mailer`, `Settings`, `Seo`, `Helpers`) and shared templates (protected via `.htaccess`)
- `/database/` — `database.sql` schema & initial seed data (protected via `.htaccess`)
- `/installation/` — Browser-based setup wizard (locks automatically via `config/installed.lock`)
- `/uploads/` — Uploaded media & protected enquiry documents (`uploads/documents/` blocks direct HTTP access; PHP execution disabled across `/uploads/`)
- `/storage/` — Logs and cache (protected via `.htaccess`)

---

## Installation Instructions

### Option A: Browser Installation Wizard (Recommended)
1. Upload all project files to your web root (e.g. `public_html/` on Hostinger or `htdocs/BROTHERS/` on XAMPP).
2. Create an empty MySQL database and user in your hosting control panel (or phpMyAdmin).
3. Ensure `config/`, `uploads/`, and `storage/` are writable (`755`).
4. Open `https://your-domain.com/installation/` in your browser.
5. Follow the 5 steps:
   - Step 1–2: Verify PHP 8.2+ and required extensions (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`).
   - Step 3: Enter MySQL host, port, database name, username, and password to automatically create tables and seed initial data.
   - Step 4: Create your **Super Admin** account and confirm initial company settings.
   - Step 5: Completion creates `config/installed.lock` so the installer cannot be re-run.

### Option B: Manual Database Import
1. Import `database/database.sql` into your MySQL database using phpMyAdmin or CLI.
2. Edit `config/database.php` with your MySQL credentials and a unique 64-character `app_key`.
3. Visit `/installation/index.php?step=4` to create the initial Super Admin user and lock the installer.

---

## Hostinger Deployment Checklist
1. **PHP Version:** Select **PHP 8.2** or **PHP 8.3** in Hostinger hPanel → Advanced → PHP Configuration.
2. **SSL / HTTPS:** Enable Let's Encrypt SSL in hPanel, and optionally uncomment the HTTPS redirect lines in `.htaccess`.
3. **Update Demo Data:** Log into `/admin/` and review:
   - **Website Settings:** Replace the demo phone/WhatsApp number (`+91 8600000000`) and uncheck *"Mark phone number as Demo"*.
   - **ISO Certification:** Upload verified ISO certificate details when ready.
   - **Google Maps:** Add your verified Google Maps Embed URL.
   - **Projects, Testimonials & Blog:** Demo placeholders and draft articles are unpublished (`draft`) by default. Replace with verified content before publishing.
4. **Email / SMTP Settings:** Configure Hostinger SMTP (`smtp.hostinger.com`, port `587` TLS or `465` SSL) under **Admin → Email Settings** and run **Send Test Email**.
5. **Security:** Delete or keep `/installation/` locked (`config/installed.lock` blocks all access).

---

## Admin Roles & Permissions
- **Super Admin:** Full access to all modules, settings, backups, logs, and admin users.
- **Admin:** Website content, enquiries, SEO, and settings.
- **Content Manager:** Products, categories, services, industries, projects, gallery, blog, testimonials, FAQs, pages, and media.
- **Enquiry Manager:** View, update status, assign, add notes, print, and export customer enquiries.
