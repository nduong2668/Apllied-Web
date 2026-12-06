<?php
//This page was built with the support of John Claude and John Gemeni (both are AI I just want to goof at the moment)
// login.php - manager login. Protects manage.php.
// Security: prepared statements, bcrypt password_verify, CSRF token, session ID regeneration,
// generic error messages (no username enumeration), lockout after repeated failures.
// ---- Helpers (sessions, CSRF, database) - kept inside this file on purpose ----
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // cookie dies when the browser closes
        'path'     => '/',
        'httponly' => true,       // JavaScript cannot read the session cookie
        'samesite' => 'Strict'    // cookie is not sent on cross-site requests
    ]);
    session_start();
}

const SESSION_IDLE_LIMIT = 1800;  // auto logout after 30 minutes of inactivity
 
// Escape output for HTML. double_encode=false because process_eoi.php already stores
// HTML-escaped text, so we must not escape it a second time (e.g. &#039; -> &amp;#039;).
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8', false);
}
 
// Open a database connection using settings.php. Returns false on failure (no fatal error).
function db_connect() {
    mysqli_report(MYSQLI_REPORT_OFF);
    require __DIR__ . '/settings.php';   // defines $host, $user, $pwd, $sql_db
    $conn = @mysqli_connect($host, $user, $pwd, $sql_db);
    if ($conn) {
        mysqli_set_charset($conn, 'utf8mb4');
    }
    return $conn;
}
 
// ---- CSRF protection (every state-changing POST form carries this token) ----
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
 
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
 
function csrf_valid() {
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}
 
// ---- Login state ----
function is_logged_in() {
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_IDLE_LIMIT) {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}
 
// Fully destroy the session (used by logout.php).
function end_session() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
 
// Call at the top of any protected page.
function require_login() {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    if (!is_logged_in()) {
        header('Location: login.php');
        exit();
    }
}
 
// ---- Small prepared-statement helpers ----
// SELECT: returns an array of rows, or false if the query failed (e.g. table missing).
function run_select($conn, $sql, $types = '', $params = []) {
    $stmt = @mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return false;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return false;
    }
    $res  = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}
 
// INSERT / UPDATE / DELETE: returns affected rows, or false if the query failed.
function run_write($conn, $sql, $types = '', $params = []) {
    $stmt = @mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return false;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    $ok       = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : false;
    mysqli_stmt_close($stmt);
    return $affected;
}
// ---- End helpers ----
 
if (is_logged_in()) {
    header('Location: manage.php');
    exit();
}
 
const MAX_ATTEMPTS = 5;
const LOCK_MINUTES = 5;
// Fixed bcrypt hash checked when the username does not exist, so response time looks the same.
const DUMMY_HASH = '$2b$12$dVPtLkiqqVT6l8E62Z7aBu1iZ9kQnVyJOZwTOzLP1EVea2g27/5LK';
 
$error    = '';
$username = '';
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $generic  = 'Invalid username or password.';
 
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } elseif (strlen($username) > 50 || strlen($password) > 200) {
        $error = $generic;
    } else {
        $conn = db_connect();
        if (!$conn) {
            $error = 'Login is temporarily unavailable (database connection failed).';
        } else {
            $rows = run_select(
                $conn,
                "SELECT user_id, username, password_hash, failed_attempts,
                        (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked
                 FROM users WHERE username = ?",
                's',
                [$username]
            );
 
            if ($rows === false) {
                $error = 'Login is not set up yet (users table missing). Please contact the site administrator.';
            } else {
                $user = $rows[0] ?? null;
 
                if ($user && (int)$user['is_locked'] === 1) {
                    $error = 'Too many failed attempts. Please try again in ' . LOCK_MINUTES . ' minutes.';
                } else {
                    $hash = $user ? $user['password_hash'] : DUMMY_HASH;
                    $ok   = password_verify($password, $hash) && $user;
 
                    if ($ok) {
                        session_regenerate_id(true);                 // prevent session fixation
                        $_SESSION['user_id']       = (int)$user['user_id'];
                        $_SESSION['username']      = $user['username'];
                        $_SESSION['last_activity'] = time();
                        $_SESSION['csrf_token']    = bin2hex(random_bytes(32));
 
                        run_write($conn, "UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?",
                                  'i', [(int)$user['user_id']]);
                        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                            run_write($conn, "UPDATE users SET password_hash = ? WHERE user_id = ?",
                                      'si', [password_hash($password, PASSWORD_DEFAULT), (int)$user['user_id']]);
                        }
                        mysqli_close($conn);
                        header('Location: manage.php');
                        exit();
                    }
 
                    // Wrong password: count the failure, lock the account after MAX_ATTEMPTS
                    if ($user) {
                        $attempts = (int)$user['failed_attempts'] + 1;
                        if ($attempts >= MAX_ATTEMPTS) {
                            run_write($conn,
                                "UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL " . LOCK_MINUTES . " MINUTE) WHERE user_id = ?",
                                'i', [(int)$user['user_id']]);
                        } else {
                            run_write($conn, "UPDATE users SET failed_attempts = ? WHERE user_id = ?",
                                      'ii', [$attempts, (int)$user['user_id']]);
                        }
                    }
                    $error = $generic;
                }
            }
            mysqli_close($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pacific Alliances Smart City Consultancy LTD - HR manager login.">
    <meta name="author" content="Pacific Alliances Smart City Consultancy LTD">
    <meta name="robots" content="noindex, nofollow">
    <title>Manager Login - Pacific Alliances Smart City Consultancy LTD</title>
    <link rel="stylesheet" href="styles/styles.css">
    <style>
        .login-page .login-card { max-width: 460px; border-top: 5px solid var(--color-kikyo-iroiro); }
        .login-page .content-box:hover { transform: none; }
        .login-page .login-error {
            background-color: #FDECEA; color: #C62828; border: 1.5px solid #F5B5B0;
            border-radius: var(--radius-sm); padding: 12px 14px; margin-bottom: 20px; font-weight: 600;
        }
        .login-page .login-hint { margin-top: 18px; font-size: 0.9rem; color: var(--text-secondary); text-align: center; }
    </style>
</head>
<body id="page-login" class="login-page">
 
    <?php include 'common/header.inc'; ?>
 
    <main id="main-content" class="content-wrapper">
        <section id="login-intro" class="section-header">
            <h2 id="login-heading" class="section-title">HR Manager Login</h2>
            <p id="login-subheading" class="section-subtitle">Sign in to review and manage EOIs.</p>
        </section>
 
        <section id="login-section" class="form-container-section">
            <div class="content-box form-card-box login-card">
 
                <?php if ($error !== ''): ?>
                    <p class="login-error" role="alert"><?php echo e($error); ?></p>
                <?php endif; ?>
 
                <!-- Client-side validation disabled; all checks happen on the server -->
                <form id="login-form" class="application-form" action="login.php" method="post" novalidate="novalidate">
                    <?php echo csrf_field(); ?>
 
                    <p class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control"
                               autocomplete="username"
                               value="<?php echo e($username); ?>">
                    </p>
 
                    <p class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control"
                               autocomplete="current-password">
                    </p>
 
                    <div class="form-actions-box">
                        <input type="submit" id="btn-login" class="action-btn primary-btn submit-btn" value="Log in">
                    </div>
                </form>
 
                <p class="login-hint"><a href="index.php">&larr; Back to the home page</a></p>
            </div>
        </section>
    </main>

    <?php include 'common/footer.inc'; ?>

</body>
</html>

