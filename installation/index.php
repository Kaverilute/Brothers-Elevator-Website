<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Helpers.php';
require_once __DIR__ . '/../includes/Validator.php';
require_once __DIR__ . '/../includes/Csrf.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Block installer if lock file exists and schema + super admin exist
$isLocked = file_exists(INSTALL_LOCK_FILE);
if ($isLocked) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Installer Locked | Brothers Elevator</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light py-5">
        <div class="container" style="max-width: 620px;">
            <div class="card shadow-sm border-0 p-4 text-center">
                <h1 class="h4 text-dark mb-2">Installation Already Completed</h1>
                <p class="text-muted mb-4">For security, the Brothers Elevator installation wizard is locked because <code>config/installed.lock</code> exists.</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="../index.php" class="btn btn-primary" style="background:#142D46;border-color:#142D46;">View Website</a>
                    <a href="../admin/login.php" class="btn btn-outline-secondary">Admin Login</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$step = max(1, min(5, (int) ($_GET['step'] ?? $_POST['step'] ?? 1)));
$errors = [];
$successMessage = '';

// Step 2 checks
$phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
$requiredExts = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'json'];
$extStatus = [];
$allExtsOk = true;
foreach ($requiredExts as $ext) {
    $loaded = extension_loaded($ext);
    $extStatus[$ext] = $loaded;
    if (!$loaded) {
        $allExtsOk = false;
    }
}
$writableDirs = [
    'config/'           => is_writable(CONFIG_PATH),
    'uploads/'          => is_writable(UPLOAD_PATH) || @mkdir(UPLOAD_PATH, 0755, true),
    'uploads/products/' => is_writable(UPLOAD_PATH . '/products') || @mkdir(UPLOAD_PATH . '/products', 0755, true),
    'uploads/documents/'=> is_writable(UPLOAD_PATH . '/documents') || @mkdir(UPLOAD_PATH . '/documents', 0755, true),
    'storage/logs/'     => is_writable(LOG_PATH) || @mkdir(LOG_PATH, 0755, true),
];
$allDirsOk = !in_array(false, $writableDirs, true);
$envReady = $phpOk && $allExtsOk && $allDirsOk;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verifyOrFail();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_db') {
        $host = trim($_POST['db_host'] ?? '127.0.0.1');
        $port = trim($_POST['db_port'] ?? '3306');
        $name = trim($_POST['db_name'] ?? 'brothers_elevator');
        $user = trim($_POST['db_user'] ?? 'root');
        $pass = (string) ($_POST['db_pass'] ?? '');

        if ($host === '' || $name === '' || $user === '') {
            $errors[] = 'Host, Database Name and Username are required.';
            $step = 3;
        } else {
            try {
                $pdo = Database::testConnection($host, $port, $name, $user, $pass);

                // Run schema SQL if website_settings table doesn't exist yet
                $hasTables = $pdo->query("SHOW TABLES LIKE 'website_settings'")->fetchColumn() !== false;
                if (!$hasTables) {
                    $sqlFile = ROOT_PATH . '/database/database.sql';
                    if (!file_exists($sqlFile)) {
                        throw new RuntimeException('database/database.sql file not found.');
                    }
                    $sqlContent = file_get_contents($sqlFile);
                    // Remove SQL line comments cleanly and split statements
                    $sqlClean = preg_replace('/^--.*$/m', '', $sqlContent) ?? '';
                    $statements = preg_split('/;\s*[\r\n]+/', $sqlClean) ?: [];
                    foreach ($statements as $stmtSql) {
                        $stmtSql = trim($stmtSql);
                        if ($stmtSql !== '') {
                            $pdo->exec($stmtSql);
                        }
                    }
                }

                // Write config/database.php securely
                $appKey = bin2hex(random_bytes(32));
                $configExport = "<?php\n"
                    . "declare(strict_types=1);\n\n"
                    . "return " . var_export([
                        'host'       => $host,
                        'port'       => $port,
                        'dbname'     => $name,
                        'username'   => $user,
                        'password'   => $pass,
                        'charset'    => 'utf8mb4',
                        'app_key'    => $appKey,
                        'app_url'    => '',
                        'clean_urls' => true,
                    ], true) . ";\n";

                if (file_put_contents(CONFIG_PATH . '/database.php', $configExport, LOCK_EX) === false) {
                    throw new RuntimeException('Unable to write config/database.php. Check file permissions.');
                }

                $_SESSION['install_db_ok'] = true;
                header('Location: index.php?step=4');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
                $step = 3;
            }
        }
    } elseif ($action === 'finish_setup') {
        $adminName     = Validator::cleanString($_POST['full_name'] ?? '', 120);
        $adminUsername = Validator::cleanString($_POST['username'] ?? '', 60);
        $adminEmail    = Validator::cleanString($_POST['admin_email'] ?? '', 150);
        $adminPass     = (string) ($_POST['password'] ?? '');
        $adminPassConf = (string) ($_POST['password_confirm'] ?? '');

        $companyName   = Validator::cleanString($_POST['company_name'] ?? 'Brothers Elevator', 160);
        $companyEmail  = Validator::cleanString($_POST['company_email'] ?? 'contact@brotherselevator.com', 150);
        $companyPhone  = Validator::cleanString($_POST['company_phone'] ?? '+91 8600000000', 30);
        $phoneIsDemo   = !empty($_POST['phone_is_demo']) ? 1 : 0;
        $websiteUrl    = Validator::cleanString($_POST['website_url'] ?? 'https://brotherselevator.com', 200);

        if ($adminName === '' || $adminUsername === '' || !Validator::isValidEmail($adminEmail)) {
            $errors[] = 'Please provide valid Super Admin full name, username and email.';
        }
        if (strlen($adminPass) < 8) {
            $errors[] = 'Super Admin password must be at least 8 characters long.';
        }
        if ($adminPass !== $adminPassConf) {
            $errors[] = 'Passwords do not match.';
        }

        if (empty($errors)) {
            try {
                $pdo = Database::getConnection();
                $hash = password_hash($adminPass, PASSWORD_DEFAULT);

                // Ensure Super Admin exists or insert
                $existing = $pdo->prepare('SELECT id FROM admin_users WHERE username = ? OR email = ? LIMIT 1');
                $existing->execute([$adminUsername, $adminEmail]);
                if ($existing->fetch()) {
                    $stmt = $pdo->prepare('UPDATE admin_users SET full_name = ?, password_hash = ?, role_id = 1, status = "active" WHERE username = ? OR email = ?');
                    $stmt->execute([$adminName, $hash, $adminUsername, $adminEmail]);
                } else {
                    $stmt = $pdo->prepare('INSERT INTO admin_users (role_id, username, email, full_name, password_hash, status) VALUES (1, ?, ?, ?, ?, "active")');
                    $stmt->execute([$adminUsername, $adminEmail, $adminName, $hash]);
                }

                // Update basic company settings
                $upd = $pdo->prepare('UPDATE website_settings SET setting_value = ?, is_demo = ? WHERE setting_key = ?');
                $upd->execute([$companyName, 0, 'company_name']);
                $upd->execute([$companyEmail, 0, 'contact_email']);
                $upd->execute([$companyEmail, 0, 'enquiry_recipient_email']);
                $upd->execute([$companyPhone, $phoneIsDemo, 'contact_phone']);
                $upd->execute([preg_replace('/[^0-9]/', '', $companyPhone) ?: '918600000000', $phoneIsDemo, 'whatsapp_number']);
                $upd->execute([rtrim($websiteUrl, '/'), 0, 'website_url']);

                // Create lock file
                file_put_contents(INSTALL_LOCK_FILE, 'Installed on ' . date('c') . PHP_EOL, LOCK_EX);
                unset($_SESSION['install_db_ok']);

                $step = 5;
            } catch (Throwable $e) {
                $errors[] = 'Setup failed: ' . $e->getMessage();
                $step = 4;
            }
        } else {
            $step = 4;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Wizard | Brothers Elevator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #F5F7FA; font-family: Inter, Arial, sans-serif; }
        .be-install-card { max-width: 780px; margin: 2.5rem auto; border-radius: 12px; overflow: hidden; }
        .be-install-head { background: #142D46; color: #FFFFFF; padding: 1.5rem 2rem; }
        .step-pill { font-size: .8rem; padding: .35rem .7rem; border-radius: 20px; background: rgba(255,255,255,.12); color: #CBD5E1; }
        .step-pill.active { background: #C49A50; color: #FFFFFF; font-weight: 600; }
    </style>
</head>
<body>
<div class="container">
    <div class="card be-install-card border-0 shadow">
        <div class="be-install-head">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h1 class="h4 mb-0 text-white">Brothers Elevator — Installation Wizard</h1>
                    <small class="text-warning">Core PHP &amp; MySQL Setup</small>
                </div>
                <span class="badge bg-light text-dark">v<?= e(APP_VERSION) ?></span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="step-pill <?= $step === 1 ? 'active' : '' ?>">1. Welcome</span>
                <span class="step-pill <?= $step === 2 ? 'active' : '' ?>">2. Environment</span>
                <span class="step-pill <?= $step === 3 ? 'active' : '' ?>">3. Database</span>
                <span class="step-pill <?= $step === 4 ? 'active' : '' ?>">4. Admin &amp; Company</span>
                <span class="step-pill <?= $step === 5 ? 'active' : '' ?>">5. Complete</span>
            </div>
        </div>

        <div class="card-body p-4 p-md-5 bg-white">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <div><?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <h2 class="h4 mb-3">Welcome to Brothers Elevator Setup</h2>
                <p class="text-muted">This wizard will verify your server environment, connect to MySQL, install the database tables and seed data, and create your Super Admin account.</p>
                <div class="alert alert-info small">
                    <strong>Manual Import Option:</strong> If your hosting environment requires manual SQL import, you may import <code>database/database.sql</code> via phpMyAdmin and then enter your database credentials in Step 3.
                </div>
                <a href="index.php?step=2" class="btn btn-primary px-4" style="background:#142D46;border-color:#142D46;">Start System Check <i class="bi bi-arrow-right ms-1"></i></a>

            <?php elseif ($step === 2): ?>
                <h2 class="h4 mb-3">PHP &amp; Server Compatibility Check</h2>
                <table class="table table-bordered small mb-4">
                    <tbody>
                        <tr>
                            <th>PHP Version (8.2+ required)</th>
                            <td><?= e(PHP_VERSION) ?></td>
                            <td><?= $phpOk ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">Upgrade Required</span>' ?></td>
                        </tr>
                        <?php foreach ($extStatus as $ext => $ok): ?>
                        <tr>
                            <th>PHP Extension: <code><?= e($ext) ?></code></th>
                            <td><?= $ok ? 'Loaded' : 'Missing' ?></td>
                            <td><?= $ok ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">Missing</span>' ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php foreach ($writableDirs as $dir => $ok): ?>
                        <tr>
                            <th>Writable Directory: <code><?= e($dir) ?></code></th>
                            <td><?= $ok ? 'Writable' : 'Not Writable' ?></td>
                            <td><?= $ok ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">Fix Permissions</span>' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="d-flex justify-content-between">
                    <a href="index.php?step=1" class="btn btn-outline-secondary">Back</a>
                    <?php if ($envReady): ?>
                        <a href="index.php?step=3" class="btn btn-primary" style="background:#142D46;border-color:#142D46;">Continue to Database</a>
                    <?php else: ?>
                        <button class="btn btn-secondary" disabled>Resolve Errors to Continue</button>
                    <?php endif; ?>
                </div>

            <?php elseif ($step === 3): ?>
                <h2 class="h4 mb-3">Database Connection &amp; Schema Installation</h2>
                <form method="post" action="index.php?step=3">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="save_db">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Database Host *</label>
                            <input type="text" name="db_host" class="form-control" value="<?= e($_POST['db_host'] ?? DB_HOST) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Port *</label>
                            <input type="text" name="db_port" class="form-control" value="<?= e($_POST['db_port'] ?? DB_PORT) ?>" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Database Name *</label>
                            <input type="text" name="db_name" class="form-control" value="<?= e($_POST['db_name'] ?? DB_NAME) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Database Username *</label>
                            <input type="text" name="db_user" class="form-control" value="<?= e($_POST['db_user'] ?? DB_USER) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Database Password</label>
                            <input type="password" name="db_pass" class="form-control" value="">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <a href="index.php?step=2" class="btn btn-outline-secondary">Back</a>
                        <button type="submit" class="btn btn-primary px-4" style="background:#142D46;border-color:#142D46;">Test Connection &amp; Install Schema</button>
                    </div>
                </form>

            <?php elseif ($step === 4): ?>
                <h2 class="h4 mb-3">Create Super Admin &amp; Company Profile</h2>
                <form method="post" action="index.php?step=4">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="finish_setup">

                    <h3 class="h6 text-uppercase text-muted mb-3">Super Admin Account</h3>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Username *</label>
                            <input type="text" name="username" class="form-control" required value="<?= e($_POST['username'] ?? 'admin') ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Admin Email *</label>
                            <input type="email" name="admin_email" class="form-control" required value="<?= e($_POST['admin_email'] ?? 'contact@brotherselevator.com') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Password (min 8 chars) *</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Confirm Password *</label>
                            <input type="password" name="password_confirm" class="form-control" required minlength="8">
                        </div>
                    </div>

                    <h3 class="h6 text-uppercase text-muted mb-3">Company Configuration</h3>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Company Name *</label>
                            <input type="text" name="company_name" class="form-control" required value="<?= e($_POST['company_name'] ?? 'Brothers Elevator') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Website URL *</label>
                            <input type="url" name="website_url" class="form-control" required value="<?= e($_POST['website_url'] ?? 'https://brotherselevator.com') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Public Contact Email *</label>
                            <input type="email" name="company_email" class="form-control" required value="<?= e($_POST['company_email'] ?? 'contact@brotherselevator.com') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact / WhatsApp Phone *</label>
                            <input type="text" name="company_phone" class="form-control" required value="<?= e($_POST['company_phone'] ?? '+91 8600000000') ?>">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="phone_is_demo" value="1" id="demoPhoneCheck" checked>
                                <label class="form-check-label small text-muted" for="demoPhoneCheck">Mark phone as Demo placeholder until verified</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-warning text-white fw-semibold px-4" style="background:#C49A50;border-color:#C49A50;">Complete Installation</button>
                    </div>
                </form>

            <?php elseif ($step === 5): ?>
                <div class="text-center py-3">
                    <i class="bi bi-check-circle-fill text-success fs-1 mb-3 d-block"></i>
                    <h2 class="h4 mb-2">Installation Complete!</h2>
                    <p class="text-muted mb-4">
                        Brothers Elevator is installed, your Super Admin account has been created, and <code>config/installed.lock</code> has been written to lock the installer.
                    </p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="../index.php" class="btn btn-primary" style="background:#142D46;border-color:#142D46;">Visit Public Website</a>
                        <a href="../admin/login.php" class="btn btn-warning text-white" style="background:#C49A50;border-color:#C49A50;">Go to Admin Login</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
