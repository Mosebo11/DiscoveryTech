<?php
declare(strict_types=1);

/*
 * LOKISA SOFTWARE — single-file PHP website
 * InfinityFree deployment:
 * 1. Import database.sql into the MySQL database created in your hosting panel.
 * 2. Update the database constants below with the exact InfinityFree credentials.
 * 3. Upload index.php to htdocs/ (or your domain's document root).
 * 4. Visit your website and open Admin to create the first administrator.
 */

// ---------------- DATABASE CONFIGURATION ----------------
// Replace these example values with the details shown in InfinityFree Control Panel > MySQL Databases.
const DB_HOST = 'sqlXXX.infinityfree.com';
const DB_NAME = 'if0_XXXXXXXX_lokisa';
const DB_USER = 'if0_XXXXXXXX';
const DB_PASS = 'REPLACE_WITH_YOUR_DATABASE_PASSWORD';

const SITE_NAME = 'Lokisa Software';
const CONTACT_EMAIL = 'mosebots11@gmail.com';
const CONTACT_PHONE = '+266 5998 1177';
const WHATSAPP_NUMBER = '26659981177';
const FACEBOOK_URL = 'https://www.facebook.com/ke.lokisa.lifono';

// ---------------- SESSION AND SECURITY ----------------
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if ($isHttps) {
    ini_set('session.cookie_secure', '1');
}
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function redirect(string $url = 'index.php'): never {
    header('Location: ' . $url);
    exit;
}
function is_admin(): bool {
    return isset($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] > 0;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Your session expired or the request could not be verified. Please go back and try again.');
    }
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash(): ?array {
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($message) ? $message : null;
}
function post_string(string $key, int $maxLength = 5000): string {
    $value = trim((string)($_POST[$key] ?? ''));
    return mb_substr($value, 0, $maxLength, 'UTF-8');
}

// ---------------- DATABASE CONNECTION ----------------
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Lokisa database connection error: ' . $exception->getMessage());
    http_response_code(503);
    exit(
        '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' .
        '<title>Temporarily unavailable</title><body style="font-family:Arial,sans-serif;padding:40px;max-width:700px;margin:auto">' .
        '<h1>Website setup required</h1><p>The website could not connect to its database.</p>' .
        '<p>Check the database hostname, database name, username and password at the top of <code>index.php</code>. ' .
        'Then make sure you have imported <code>database.sql</code> into that database using phpMyAdmin.</p>' .
        '</body></html>'
    );
}

// ---------------- REQUEST HANDLING ----------------
$page = (string)($_GET['page'] ?? 'home');
$allowedPages = ['home', 'admin'];
if (!in_array($page, $allowedPages, true)) {
    $page = 'home';
}

if (isset($_GET['action']) && $_GET['action'] === 'logout' && is_admin()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    redirect('index.php');
}

$adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$authError = '';
$contactFeedback = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $formAction = (string)($_POST['form_action'] ?? '');

    // The first administrator can be created only while the admins table is empty.
    if ($formAction === 'initial_admin' && $adminCount === 0 && !is_admin()) {
        $username = post_string('username', 50);
        $password = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
            $authError = 'Username must be 3–50 characters and may contain letters, numbers, dots, underscores and hyphens.';
        } elseif (strlen($password) < 12) {
            $authError = 'Choose a password with at least 12 characters.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$pdo->lastInsertId();
            $_SESSION['admin_name'] = $username;
            flash('success', 'Your administrator account has been created securely.');
            redirect('index.php?page=admin');
        }
    }

    // Admin login.
    if ($formAction === 'login' && !is_admin()) {
        $username = post_string('username', 50);
        $password = (string)($_POST['password'] ?? '');
        $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                $update = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                $update->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            redirect('index.php?page=admin');
        }
        $authError = 'The username or password is incorrect.';
    }

    // Public contact form.
    if ($formAction === 'contact') {
        $name = post_string('name', 100);
        $email = post_string('email', 190);
        $message = post_string('message', 5000);
        if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $contactFeedback = 'Please provide your name, a valid email address and a message.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO messages (name, email, message) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $message]);
            flash('success', 'Thank you. Your message has been received.');
            redirect('index.php#contact');
        }
    }

    // All management actions below require an authenticated administrator.
    if (is_admin()) {
        if ($formAction === 'delete_message') {
            $stmt = $pdo->prepare('DELETE FROM messages WHERE id = ?');
            $stmt->execute([(int)($_POST['id'] ?? 0)]);
            flash('success', 'Message deleted.');
            redirect('index.php?page=admin#messages');
        }
        if ($formAction === 'save_service') {
            $id = (int)($_POST['id'] ?? 0);
            $title = post_string('title', 100);
            $description = post_string('description', 3000);
            if ($title === '' || $description === '') {
                flash('error', 'Enter both a service title and description.');
            } elseif ($id > 0) {
                $stmt = $pdo->prepare('UPDATE services SET title = ?, description = ? WHERE id = ?');
                $stmt->execute([$title, $description, $id]);
                flash('success', 'Service updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO services (title, description) VALUES (?, ?)');
                $stmt->execute([$title, $description]);
                flash('success', 'Service added.');
            }
            redirect('index.php?page=admin#services');
        }
        if ($formAction === 'delete_service') {
            $stmt = $pdo->prepare('DELETE FROM services WHERE id = ?');
            $stmt->execute([(int)($_POST['id'] ?? 0)]);
            flash('success', 'Service deleted.');
            redirect('index.php?page=admin#services');
        }
        if ($formAction === 'save_project') {
            $id = (int)($_POST['id'] ?? 0);
            $title = post_string('title', 100);
            $description = post_string('description', 1000);
            $category = post_string('category', 80);
            if ($title === '' || $description === '') {
                flash('error', 'Enter a project title and description.');
            } elseif ($id > 0) {
                $stmt = $pdo->prepare('UPDATE projects SET title = ?, description = ?, category = ? WHERE id = ?');
                $stmt->execute([$title, $description, $category, $id]);
                flash('success', 'Project updated.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO projects (title, description, category) VALUES (?, ?, ?)');
                $stmt->execute([$title, $description, $category]);
                flash('success', 'Project added.');
            }
            redirect('index.php?page=admin#projects');
        }
        if ($formAction === 'delete_project') {
            $stmt = $pdo->prepare('DELETE FROM projects WHERE id = ?');
            $stmt->execute([(int)($_POST['id'] ?? 0)]);
            flash('success', 'Project deleted.');
            redirect('index.php?page=admin#projects');
        }
        if ($formAction === 'change_password') {
            $current = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
            $stmt->execute([(int)$_SESSION['admin_id']]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($current, $row['password_hash'])) {
                flash('error', 'Your current password is incorrect.');
            } elseif (strlen($new) < 12) {
                flash('error', 'Your new password must contain at least 12 characters.');
            } else {
                $stmt = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['admin_id']]);
                session_regenerate_id(true);
                flash('success', 'Password changed successfully.');
            }
            redirect('index.php?page=admin#security');
        }
    }
}

// ---------------- PAGE DATA ----------------
$services = $pdo->query('SELECT id, title, description FROM services ORDER BY id ASC')->fetchAll();
$projects = $pdo->query('SELECT id, title, description, category FROM projects ORDER BY id DESC')->fetchAll();
$flashMessage = get_flash();
$search = trim((string)($_GET['search'] ?? ''));
$messages = [];
$editService = null;
$editProject = null;

if (is_admin()) {
    if ($search !== '') {
        $like = '%' . $search . '%';
        $stmt = $pdo->prepare('SELECT id, name, email, message, created_at FROM messages WHERE name LIKE ? OR email LIKE ? OR message LIKE ? ORDER BY created_at DESC');
        $stmt->execute([$like, $like, $like]);
        $messages = $stmt->fetchAll();
    } else {
        $messages = $pdo->query('SELECT id, name, email, message, created_at FROM messages ORDER BY created_at DESC')->fetchAll();
    }
    if (isset($_GET['edit_service'])) {
        $stmt = $pdo->prepare('SELECT * FROM services WHERE id = ?');
        $stmt->execute([(int)$_GET['edit_service']]);
        $editService = $stmt->fetch() ?: null;
    }
    if (isset($_GET['edit_project'])) {
        $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
        $stmt->execute([(int)$_GET['edit_project']]);
        $editProject = $stmt->fetch() ?: null;
    }
}
$messageCount = (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
$serviceCount = count($services);
$projectCount = count($projects);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Lokisa Software builds practical digital products, websites, mobile applications and intelligent business solutions.">
<meta name="theme-color" content="#0a1a2b">
<title><?= e(SITE_NAME) ?> | Digital solutions that move you forward</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
:root{--navy:#091a2b;--navy2:#102b45;--blue:#3478f6;--blue2:#245fce;--ink:#102033;--muted:#607086;--line:#e4eaf1;--paper:#f6f9fd;--white:#fff;--green:#07875c;--red:#c93636;--radius:22px;--shadow:0 18px 50px rgba(11,35,61,.09)}
*{box-sizing:border-box;margin:0;padding:0}
html{scroll-behavior:smooth;scroll-padding-top:90px}
body{font-family:'DM Sans',Arial,sans-serif;color:var(--ink);background:var(--white);line-height:1.65}
a{color:inherit;text-decoration:none}
button,input,textarea{font:inherit}
button,a{ -webkit-tap-highlight-color:transparent}
.container{width:min(1160px,calc(100% - 40px));margin:auto}
.topbar{background:#061321;color:#d9e6f5;font-size:.85rem;padding:8px 0}
.topbar .container{display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap}
.topbar a:hover{color:#fff}
.navbar{position:sticky;top:0;z-index:100;background:rgba(9,26,43,.97);backdrop-filter:blur(12px);color:#fff;box-shadow:0 8px 28px #06132118}
.nav-inner{min-height:76px;display:flex;align-items:center;justify-content:space-between;gap:24px}
.brand{display:flex;align-items:center;gap:11px;font-weight:800;font-size:1.55rem;letter-spacing:.04em}
.brand-mark{width:40px;height:40px;border-radius:13px;background:linear-gradient(135deg,#4c91ff,#2056c5);display:grid;place-items:center;color:white;box-shadow:0 8px 20px #3478f655}
.brand span:last-child{background:linear-gradient(120deg,#fff,#a9c9ff);background-clip:text;-webkit-background-clip:text;color:transparent}
.nav-links{display:flex;align-items:center;gap:27px;font-size:.94rem;font-weight:600}
.nav-links a{color:#dce7f4;transition:.2s}
.nav-links a:hover{color:#83b2ff}
.nav-links .admin-link{border:1px solid #477fca;border-radius:30px;padding:9px 16px;color:#fff}
.menu-toggle{display:none;border:0;background:none;color:white;font-size:1.5rem;padding:8px}
.hero{background:radial-gradient(circle at 80% 25%,#dceaff 0,transparent 32%),linear-gradient(135deg,#f3f8ff,#fff 65%);padding:94px 0 88px;overflow:hidden}
.hero-grid{display:grid;grid-template-columns:1.12fr .88fr;align-items:center;gap:55px}
.eyebrow{display:inline-flex;align-items:center;gap:9px;color:var(--blue2);font-size:.82rem;font-weight:800;text-transform:uppercase;letter-spacing:.13em;margin-bottom:17px}
.eyebrow:before{content:"";width:28px;height:2px;background:var(--blue)}
.hero h1{font-size:clamp(2.6rem,5.2vw,4.6rem);line-height:1.08;letter-spacing:-.055em;color:var(--navy);max-width:720px}
.hero h1 span{color:var(--blue)}
.hero-copy{font-size:1.13rem;color:#52647a;max-width:590px;margin:24px 0 30px}
.actions{display:flex;gap:13px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;border:0;border-radius:999px;padding:13px 23px;font-weight:700;cursor:pointer;transition:.2s}
.btn-primary{background:var(--blue);color:white;box-shadow:0 10px 22px #3478f638}
.btn-primary:hover{background:var(--blue2);transform:translateY(-2px)}
.btn-dark{background:var(--navy);color:white}
.btn-light{border:1px solid #b8c9dc;color:var(--navy);background:white}
.btn-danger{background:#fff0f0;color:var(--red)}
.btn-small{padding:8px 13px;font-size:.84rem}
.hero-art{min-height:360px;border-radius:34px;background:linear-gradient(145deg,#0a1d31,#174b7b);position:relative;display:grid;place-items:center;box-shadow:0 35px 70px #153b6430;overflow:hidden}
.hero-art:before,.hero-art:after{content:"";position:absolute;border:1px solid #ffffff22;border-radius:50%}
.hero-art:before{width:340px;height:340px}
.hero-art:after{width:470px;height:470px}
.art-window{z-index:1;width:72%;padding:25px;border-radius:20px;background:#ffffff12;border:1px solid #ffffff38;backdrop-filter:blur(8px);color:white}
.art-window-top{display:flex;gap:6px;margin-bottom:25px}
.art-window-top i{font-size:8px;color:#9ec5ff}
.art-chart{height:125px;display:flex;align-items:end;gap:12px;border-bottom:1px solid #ffffff44;padding:0 8px}
.art-chart span{flex:1;border-radius:7px 7px 0 0;background:linear-gradient(#6eb0ff,#3478f6)}
.art-chart span:nth-child(1){height:35%}.art-chart span:nth-child(2){height:58%}.art-chart span:nth-child(3){height:48%}.art-chart span:nth-child(4){height:78%}.art-chart span:nth-child(5){height:65%}.art-chart span:nth-child(6){height:96%}
.art-caption{display:flex;justify-content:space-between;margin-top:18px;color:#d8eaff;font-size:.8rem}
.section{padding:84px 0}
.section-soft{background:var(--paper)}
.section-head{max-width:690px;margin-bottom:38px}
.section-head.center{text-align:center;margin-left:auto;margin-right:auto}
.kicker{color:var(--blue);font-weight:800;text-transform:uppercase;letter-spacing:.12em;font-size:.78rem}
.section-title{font-size:clamp(2rem,3.5vw,2.8rem);line-height:1.2;letter-spacing:-.04em;color:var(--navy);margin:9px 0 13px}
.section-intro{color:var(--muted);font-size:1.04rem}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:35px}
.stat{padding:22px;border:1px solid var(--line);border-radius:17px;background:white}
.stat strong{display:block;font-size:1.7rem;color:var(--navy)}
.stat span{font-size:.9rem;color:var(--muted)}
.card-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
.card{background:white;border:1px solid var(--line);border-radius:var(--radius);padding:27px;box-shadow:0 10px 28px #102b4508;transition:.25s}
.card:hover{transform:translateY(-5px);box-shadow:var(--shadow);border-color:#c9dcfa}
.card-icon{width:54px;height:54px;border-radius:16px;background:#eaf2ff;color:var(--blue);display:grid;place-items:center;font-size:1.35rem;margin-bottom:19px}
.card h3{font-size:1.2rem;color:var(--navy);margin-bottom:9px}
.card p{color:var(--muted);font-size:.96rem}
.project-tag{display:inline-block;background:#edf4ff;color:#245fce;padding:5px 10px;border-radius:30px;font-size:.75rem;font-weight:800;margin-bottom:12px}
.project-card{min-height:205px}
.contact-grid{display:grid;grid-template-columns:.85fr 1.15fr;gap:35px;align-items:start}
.contact-info{background:linear-gradient(145deg,#0a1a2b,#16416b);color:white;border-radius:26px;padding:34px}
.contact-info h3{font-size:1.55rem;margin-bottom:12px}
.contact-info>p{color:#c7d7e9;margin-bottom:24px}
.contact-line{display:flex;gap:14px;align-items:flex-start;margin:19px 0;color:#e6f0fc}
.contact-line i{color:#80b2ff;margin-top:5px;width:20px}
.contact-social{display:flex;gap:10px;margin-top:27px}
.contact-social a{width:42px;height:42px;border:1px solid #ffffff44;border-radius:50%;display:grid;place-items:center;transition:.2s}
.contact-social a:hover{background:var(--blue)}
.contact-form{background:white;border:1px solid var(--line);border-radius:26px;padding:34px;box-shadow:var(--shadow)}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:15px}
.field{margin-bottom:17px}
.field label{display:block;font-weight:700;font-size:.88rem;margin-bottom:7px;color:#24364b}
.field input,.field textarea{width:100%;border:1px solid #d6e0eb;border-radius:12px;padding:13px 14px;background:#fbfdff;outline:none;transition:.2s}
.field input:focus,.field textarea:focus{border-color:var(--blue);box-shadow:0 0 0 3px #3478f61c}
.field textarea{min-height:140px;resize:vertical}
.notice{padding:13px 16px;border-radius:12px;margin:15px 0;font-weight:600;font-size:.92rem}
.notice.success{background:#e8f8f1;color:#08734f}.notice.error{background:#fff0f0;color:#b52d2d}
.footer{background:#071726;color:#c0cede;padding:55px 0 22px}
.footer-grid{display:grid;grid-template-columns:1.4fr 1fr 1fr;gap:35px}
.footer h3,.footer h4{color:white;margin-bottom:13px}
.footer p,.footer a{color:#aebed0;font-size:.93rem}
.footer a{display:block;margin:8px 0}.footer a:hover{color:#fff}
.footer-bottom{border-top:1px solid #ffffff20;margin-top:35px;padding-top:19px;display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;font-size:.85rem}
.admin-wrap{padding:48px 0 75px;background:var(--paper);min-height:65vh}
.admin-box{background:white;border:1px solid var(--line);border-radius:24px;padding:30px;box-shadow:var(--shadow);margin-bottom:25px}
.login-box{max-width:490px;margin:45px auto}
.admin-head{display:flex;justify-content:space-between;gap:20px;align-items:center;flex-wrap:wrap;margin-bottom:25px}
.admin-head h1{font-size:1.8rem;color:var(--navy)}
.stats-admin{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin:20px 0}
.admin-stat{background:#f0f5fc;border-radius:16px;padding:19px}
.admin-stat strong{display:block;font-size:1.7rem;color:var(--navy)}
.admin-stat span{font-size:.88rem;color:var(--muted)}
.admin-section{margin-top:35px}
.admin-section h2{font-size:1.3rem;margin-bottom:15px;color:var(--navy)}
.table-wrap{overflow-x:auto;border:1px solid var(--line);border-radius:14px}
table{border-collapse:collapse;width:100%;min-width:680px}
th{background:var(--navy);color:white;text-align:left;padding:13px;font-size:.84rem}
td{padding:13px;border-bottom:1px solid var(--line);vertical-align:top;font-size:.9rem}
tr:last-child td{border-bottom:0}
.inline-form{display:inline}
.admin-form{background:#f7faff;padding:20px;border-radius:16px;margin:15px 0}
.admin-form input,.admin-form textarea{width:100%;border:1px solid #d6e0eb;border-radius:10px;padding:11px;margin:6px 0 13px}
.search-row{display:flex;gap:10px;flex-wrap:wrap;margin:20px 0}
.search-row input{flex:1;min-width:190px;border:1px solid #d6e0eb;border-radius:30px;padding:12px 16px}
.muted{color:var(--muted)}
.empty{padding:25px;text-align:center;color:var(--muted)}
.mobile-only{display:none}
@media(max-width:850px){.hero-grid{grid-template-columns:1fr;gap:38px}.hero-art{min-height:300px}.card-grid{grid-template-columns:repeat(2,1fr)}.contact-grid{grid-template-columns:1fr}.footer-grid{grid-template-columns:1fr 1fr}}
@media(max-width:650px){.container{width:min(100% - 30px,1160px)}.topbar .container{justify-content:center}.nav-inner{min-height:68px;flex-wrap:wrap}.menu-toggle{display:block}.nav-links{display:none;flex-basis:100%;flex-direction:column;align-items:stretch;gap:0;padding:0 0 15px}.nav-links.open{display:flex}.nav-links a{padding:12px 5px;border-top:1px solid #ffffff18}.nav-links .admin-link{text-align:center;margin-top:8px}.hero{padding:65px 0}.hero h1{font-size:2.65rem}.hero-art{min-height:255px}.section{padding:62px 0}.card-grid{grid-template-columns:1fr}.stats,.stats-admin{grid-template-columns:1fr}.contact-form,.contact-info,.admin-box{padding:22px}.form-row{grid-template-columns:1fr;gap:0}.footer-grid{grid-template-columns:1fr}.admin-head{align-items:flex-start}.admin-head>div{width:100%}.admin-head .btn{margin:4px 4px 4px 0}.login-box{margin:20px auto}.footer-bottom{display:block}.footer-bottom span{display:block;margin:5px 0}}
</style>
</head>
<body>
<div class="topbar"><div class="container"><span><i class="fa-regular fa-envelope"></i> <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></span><span><i class="fa-solid fa-phone"></i> <?= e(CONTACT_PHONE) ?> &nbsp; · &nbsp; Maseru, Lesotho</span></div></div>
<header class="navbar">
  <div class="container nav-inner">
    <a class="brand" href="index.php"><span class="brand-mark"><i class="fa-solid fa-code"></i></span><span>LOKISA</span></a>
    <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
    <nav class="nav-links" id="navLinks">
      <a href="index.php#home">Home</a><a href="index.php#about">About</a><a href="index.php#projects">Projects</a><a href="index.php#services">Services</a><a href="index.php#contact">Contact</a>
      <a class="admin-link" href="index.php?page=admin"><i class="fa-solid fa-lock"></i> Admin</a>
    </nav>
  </div>
</header>

<?php if ($page === 'admin'): ?>
<section class="admin-wrap">
<div class="container">
<?php if ($flashMessage): ?><div class="notice <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
<?php if (!is_admin()): ?>
  <div class="admin-box login-box">
    <div class="card-icon"><i class="fa-solid fa-user-shield"></i></div>
    <?php if ($authError !== ''): ?><div class="notice error"><?= e($authError) ?></div><?php endif; ?>
    <?php if ($adminCount === 0): ?>
      <h1>Create the first administrator</h1><p class="muted" style="margin:8px 0 20px">This one-time setup is available only while no administrator account exists. Use a strong, unique password.</p>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="initial_admin">
        <div class="field"><label>Administrator username</label><input name="username" maxlength="50" required autocomplete="username"></div>
        <div class="field"><label>Password (minimum 12 characters)</label><input type="password" name="password" minlength="12" required autocomplete="new-password"></div>
        <button class="btn btn-primary" type="submit">Create administrator <i class="fa-solid fa-arrow-right"></i></button>
      </form>
    <?php else: ?>
      <h1>Administrator login</h1><p class="muted" style="margin:8px 0 20px">Sign in to manage your Lokisa website.</p>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="login">
        <div class="field"><label>Username</label><input name="username" maxlength="50" required autocomplete="username"></div>
        <div class="field"><label>Password</label><input type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn btn-primary" type="submit">Login securely <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <p class="muted" style="font-size:.85rem;margin-top:17px">Public administrator registration is disabled after the first account is created.</p>
    <?php endif; ?>
    <p style="margin-top:20px"><a href="index.php" class="muted"><i class="fa-solid fa-arrow-left"></i> Return to website</a></p>
  </div>
<?php else: ?>
  <div class="admin-box">
    <div class="admin-head">
      <div><span class="kicker">Control centre</span><h1>Welcome, <?= e($_SESSION['admin_name'] ?? 'Administrator') ?></h1><p class="muted">Manage your website content and incoming enquiries.</p></div>
      <div><a class="btn btn-light btn-small" href="index.php"><i class="fa-solid fa-globe"></i> View website</a> <a class="btn btn-dark btn-small" href="index.php?action=logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></div>
    </div>
    <div class="stats-admin">
      <div class="admin-stat"><strong><?= $messageCount ?></strong><span>Contact messages</span></div>
      <div class="admin-stat"><strong><?= $serviceCount ?></strong><span>Active services</span></div>
      <div class="admin-stat"><strong><?= $projectCount ?></strong><span>Portfolio projects</span></div>
    </div>
  </div>

  <div class="admin-box admin-section" id="messages">
    <h2><i class="fa-solid fa-inbox"></i> Contact messages</h2>
    <form class="search-row" method="get"><input type="hidden" name="page" value="admin"><input name="search" value="<?= e($search) ?>" placeholder="Search name, email or message"><button class="btn btn-primary btn-small">Search</button><?php if ($search !== ''): ?><a class="btn btn-light btn-small" href="index.php?page=admin#messages">Clear</a><?php endif; ?></form>
    <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Message</th><th>Date</th><th>Action</th></tr></thead><tbody>
    <?php if (!$messages): ?><tr><td colspan="5" class="empty">No messages found.</td></tr><?php else: foreach ($messages as $m): ?>
      <tr><td><?= e($m['name']) ?></td><td><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></td><td><?= nl2br(e($m['message'])) ?></td><td><?= e(date('d M Y, H:i', strtotime($m['created_at']))) ?></td><td><form class="inline-form" method="post" onsubmit="return confirm('Permanently delete this message?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="delete_message"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-danger btn-small" type="submit" aria-label="Delete message"><i class="fa-solid fa-trash"></i></button></form></td></tr>
    <?php endforeach; endif; ?>
    </tbody></table></div>
  </div>

  <div class="admin-box admin-section" id="services">
    <h2><i class="fa-solid fa-gears"></i> Services management</h2>
    <form class="admin-form" method="post"><h3><?= $editService ? 'Edit service' : 'Add a service' ?></h3><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="save_service"><input type="hidden" name="id" value="<?= (int)($editService['id'] ?? 0) ?>"><label>Service title</label><input name="title" maxlength="100" required value="<?= e($editService['title'] ?? '') ?>"><label>Description</label><textarea name="description" rows="3" maxlength="3000" required><?= e($editService['description'] ?? '') ?></textarea><button class="btn btn-primary btn-small">Save service</button><?php if ($editService): ?> <a class="btn btn-light btn-small" href="index.php?page=admin#services">Cancel</a><?php endif; ?></form>
    <div class="table-wrap"><table><thead><tr><th>Title</th><th>Description</th><th>Actions</th></tr></thead><tbody><?php foreach ($services as $s): ?><tr><td><?= e($s['title']) ?></td><td><?= e($s['description']) ?></td><td><a class="btn btn-light btn-small" href="index.php?page=admin&edit_service=<?= (int)$s['id'] ?>#services">Edit</a> <form class="inline-form" method="post" onsubmit="return confirm('Delete this service?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="delete_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-danger btn-small">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div>
  </div>

  <div class="admin-box admin-section" id="projects">
    <h2><i class="fa-solid fa-layer-group"></i> Portfolio projects</h2>
    <form class="admin-form" method="post"><h3><?= $editProject ? 'Edit project' : 'Add a project' ?></h3><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="save_project"><input type="hidden" name="id" value="<?= (int)($editProject['id'] ?? 0) ?>"><label>Project name</label><input name="title" maxlength="100" required value="<?= e($editProject['title'] ?? '') ?>"><label>Category</label><input name="category" maxlength="80" placeholder="e.g. Web application" value="<?= e($editProject['category'] ?? '') ?>"><label>Description</label><textarea name="description" rows="3" maxlength="1000" required><?= e($editProject['description'] ?? '') ?></textarea><button class="btn btn-primary btn-small">Save project</button><?php if ($editProject): ?> <a class="btn btn-light btn-small" href="index.php?page=admin#projects">Cancel</a><?php endif; ?></form>
    <div class="table-wrap"><table><thead><tr><th>Project</th><th>Category</th><th>Description</th><th>Actions</th></tr></thead><tbody><?php foreach ($projects as $p): ?><tr><td><?= e($p['title']) ?></td><td><?= e($p['category']) ?></td><td><?= e($p['description']) ?></td><td><a class="btn btn-light btn-small" href="index.php?page=admin&edit_project=<?= (int)$p['id'] ?>#projects">Edit</a> <form class="inline-form" method="post" onsubmit="return confirm('Delete this project?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="delete_project"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-danger btn-small">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div>
  </div>

  <div class="admin-box admin-section" id="security">
    <h2><i class="fa-solid fa-shield-halved"></i> Account security</h2>
    <form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="change_password"><div class="field"><label>Current password</label><input type="password" name="current_password" required autocomplete="current-password"></div><div class="field"><label>New password (minimum 12 characters)</label><input type="password" name="new_password" minlength="12" required autocomplete="new-password"></div><button class="btn btn-primary btn-small">Change password</button></form>
  </div>
<?php endif; ?>
</div>
</section>
<?php else: ?>
<main>
<section class="hero" id="home"><div class="container hero-grid">
  <div><div class="eyebrow">Technology · Creativity · Results</div><h1>We build <span>digital solutions</span> that move you forward.</h1><p class="hero-copy">From professional websites and custom software to mobile applications and intelligent automation, Lokisa helps turn ambitious ideas into practical digital products.</p><div class="actions"><a class="btn btn-primary" href="#contact">Start a project <i class="fa-solid fa-arrow-right"></i></a><a class="btn btn-light" href="#services">Explore services</a></div></div>
  <div class="hero-art" aria-label="Abstract digital analytics illustration"><div class="art-window"><div class="art-window-top"><i class="fa-solid fa-circle"></i><i class="fa-solid fa-circle"></i><i class="fa-solid fa-circle"></i></div><div class="art-chart"><span></span><span></span><span></span><span></span><span></span><span></span></div><div class="art-caption"><span>Digital growth</span><span><i class="fa-solid fa-arrow-trend-up"></i> Innovation</span></div></div></div>
</div></section>

<section class="section" id="about"><div class="container">
  <div class="section-head"><div class="kicker">Who we are</div><h2 class="section-title">Technology built around your goals.</h2><p class="section-intro">Lokisa Software is focused on creating useful, reliable and thoughtfully designed digital experiences. We combine technical skill with a practical understanding of the problems businesses and organisations need to solve.</p></div>
  <div class="stats"><div class="stat"><strong>People first</strong><span>Solutions designed around real users.</span></div><div class="stat"><strong>Quality focused</strong><span>Maintainable, secure and responsive work.</span></div><div class="stat"><strong>Future ready</strong><span>Technology that can grow with your needs.</span></div></div>
</div></section>

<section class="section section-soft" id="services"><div class="container">
  <div class="section-head center"><div class="kicker">What we do</div><h2 class="section-title">Services to move your business forward.</h2><p class="section-intro">Flexible digital services for startups, businesses and organisations.</p></div>
  <div class="card-grid"><?php
  $serviceIcons = ['fa-code','fa-cloud','fa-mobile-screen-button','fa-brain','fa-database','fa-shield-halved'];
  foreach ($services as $index => $s): ?>
    <article class="card"><div class="card-icon"><i class="fa-solid <?= e($serviceIcons[$index % count($serviceIcons)]) ?>"></i></div><h3><?= e($s['title']) ?></h3><p><?= e($s['description']) ?></p></article>
  <?php endforeach; ?></div>
</div></section>

<section class="section" id="projects"><div class="container">
  <div class="section-head"><div class="kicker">Selected work</div><h2 class="section-title">Ideas transformed into digital products.</h2><p class="section-intro">A selection of project concepts and solutions. Portfolio entries can be updated through the admin dashboard.</p></div>
  <div class="card-grid"><?php foreach ($projects as $p): ?><article class="card project-card"><span class="project-tag"><?= e($p['category'] ?: 'Digital solution') ?></span><h3><?= e($p['title']) ?></h3><p><?= e($p['description']) ?></p></article><?php endforeach; ?></div>
</div></section>

<section class="section section-soft" id="contact"><div class="container">
  <div class="section-head"><div class="kicker">Let's work together</div><h2 class="section-title">Tell us what you want to build.</h2><p class="section-intro">Share a little about your idea or project. Your enquiry will be saved securely for our team to review.</p></div>
  <div class="contact-grid">
    <aside class="contact-info"><h3>Get in touch</h3><p>Have a question or a project in mind? Reach Lokisa Software through any of these channels.</p>
      <div class="contact-line"><i class="fa-regular fa-envelope"></i><div><strong>Email</strong><br><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></div></div>
      <div class="contact-line"><i class="fa-solid fa-phone"></i><div><strong>Phone / WhatsApp</strong><br><a href="https://wa.me/<?= e(WHATSAPP_NUMBER) ?>" target="_blank" rel="noopener noreferrer"><?= e(CONTACT_PHONE) ?></a></div></div>
      <div class="contact-line"><i class="fa-solid fa-location-dot"></i><div><strong>Location</strong><br>Maseru, Lesotho</div></div>
      <div class="contact-social"><a href="https://wa.me/<?= e(WHATSAPP_NUMBER) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a><a href="<?= e(FACEBOOK_URL) ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a href="mailto:<?= e(CONTACT_EMAIL) ?>" aria-label="Email"><i class="fa-regular fa-envelope"></i></a></div>
    </aside>
    <div class="contact-form">
      <?php if ($flashMessage): ?><div class="notice <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
      <?php if ($contactFeedback !== ''): ?><div class="notice error"><?= e($contactFeedback) ?></div><?php endif; ?>
      <form method="post" action="index.php#contact">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="form_action" value="contact">
        <div class="form-row"><div class="field"><label for="name">Your name</label><input id="name" name="name" maxlength="100" required autocomplete="name" placeholder="Full name"></div><div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" maxlength="190" required autocomplete="email" placeholder="you@example.com"></div></div>
        <div class="field"><label for="message">How can we help?</label><textarea id="message" name="message" maxlength="5000" required placeholder="Tell us about your project, goals or question..."></textarea></div>
        <button class="btn btn-primary" type="submit">Send enquiry <i class="fa-solid fa-paper-plane"></i></button>
      </form>
    </div>
  </div>
</div></section>
</main>
<?php endif; ?>

<footer class="footer"><div class="container">
  <div class="footer-grid"><div><a class="brand" href="index.php"><span class="brand-mark"><i class="fa-solid fa-code"></i></span><span>LOKISA</span></a><p style="margin-top:15px;max-width:340px">Thoughtful software and digital experiences for a connected world.</p></div><div><h4>Explore</h4><a href="index.php#about">About us</a><a href="index.php#services">Services</a><a href="index.php#projects">Projects</a><a href="index.php#contact">Contact</a></div><div><h4>Contact</h4><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a><a href="https://wa.me/<?= e(WHATSAPP_NUMBER) ?>" target="_blank" rel="noopener noreferrer">WhatsApp: <?= e(CONTACT_PHONE) ?></a><a href="<?= e(FACEBOOK_URL) ?>" target="_blank" rel="noopener noreferrer">Facebook</a><p>Maseru, Lesotho</p></div></div>
  <div class="footer-bottom"><span>© <?= date('Y') ?> Lokisa Software. All rights reserved.</span><span>Designed with care · Built for the web</span></div>
</div></footer>
<script>
const toggle = document.getElementById('menuToggle');
const nav = document.getElementById('navLinks');
if (toggle && nav) {
  toggle.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.innerHTML = open ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-solid fa-bars"></i>';
  });
  nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
    nav.classList.remove('open');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.innerHTML = '<i class="fa-solid fa-bars"></i>';
  }));
}
</script>
</body>
</html>
