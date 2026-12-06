<?php
//This page was built with the support of John Claude and John Gemeni (both are AI I just want to goof at the moment)
// manage.php - HR manager page (login required).
// Features: list all EOIs, filter by job reference / first name / last name / both names,
// choose sort field, change EOI status, delete all EOIs for a job reference (with confirmation step).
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
require_login();
 
// Logout (POST + CSRF token)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'logout') {
    if (csrf_valid()) { end_session(); }
    header('Location: login.php');
    exit();
}
 
$statuses = ['New', 'Current', 'Final'];
$sortable = [                      // whitelist: form value => label (column name is the form value)
    'EOInumber'    => 'EOI number',
    'job_ref'      => 'Job reference',
    'first_name'   => 'First name',
    'last_name'    => 'Last name',
    'dob'          => 'Date of birth',
    'state'        => 'State',
    'status'       => 'Status',
    'submitted_at' => 'Date submitted'
];
 
// Read + validate the filter/sort options from GET or POST. Returns [filters, errors].
function read_filters(array $src, array $sortable) {
    $f = ['job_ref' => '', 'first_name' => '', 'last_name' => '', 'sort' => 'EOInumber', 'dir' => 'ASC'];
    $errs = [];
 
    $jr = is_string($src['job_ref'] ?? null) ? strtoupper(trim($src['job_ref'])) : '';
    if ($jr !== '') {
        if (preg_match('/^[A-Z0-9]{1,5}$/', $jr)) { $f['job_ref'] = $jr; }
        else { $errs[] = 'Job reference must be up to 5 letters or digits.'; }
    }
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $key => $label) {
        $v = is_string($src[$key] ?? null) ? trim($src[$key]) : '';
        if ($v !== '') {
            if (preg_match('/^[A-Za-z]{1,20}$/', $v)) { $f[$key] = $v; }
            else { $errs[] = "$label must be up to 20 letters only."; }
        }
    }
    $s = is_string($src['sort'] ?? null) ? $src['sort'] : '';
    if (isset($sortable[$s])) { $f['sort'] = $s; }
    $dirVal = is_string($src['dir'] ?? null) ? strtoupper($src['dir']) : '';
    $f['dir'] = ($dirVal === 'DESC') ? 'DESC' : 'ASC';
    return [$f, $errs];
}
 
// Hidden inputs that carry the current filters through a POST action.
function hidden_filters(array $f) {
    $html = '';
    foreach ($f as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $html;
}
 
$conn = db_connect();
$dbError = $conn ? '' : 'Unable to connect to the database. Please check that MySQL is running.';
 
$flash = $_SESSION['flash'] ?? null;      // one-time message shown after a redirect
unset($_SESSION['flash']);
$confirmDelete = null;                    // set when the delete confirmation panel must be shown
 
// ---------------------------------------------------------------- POST actions
if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    list($pf, ) = read_filters($_POST, $sortable);
    $back   = 'manage.php?' . http_build_query($pf);
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
 
    if (!csrf_valid()) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Security check failed. Please try again.'];
        header('Location: ' . $back);
        exit();
    }
 
    if ($action === 'update_status') {
        $id     = filter_var($_POST['eoi_number'] ?? '', FILTER_VALIDATE_INT);
        $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
        if ($id === false || $id < 1 || !in_array($status, $statuses, true)) {
            $_SESSION['flash'] = ['type' => 'error', 'text' => 'Invalid status update request.'];
        } else {
            $res = run_write($conn, "UPDATE eoi SET status = ? WHERE EOInumber = ?", 'si', [$status, $id]);
            $_SESSION['flash'] = ($res === false)
                ? ['type' => 'error', 'text' => 'Could not update the status.']
                : ['type' => 'success', 'text' => "EOI #$id status is now \"$status\"."];
        }
        header('Location: ' . $back);
        exit();
    }
 
    if ($action === 'delete_request' || $action === 'delete_confirm') {
        $ref = is_string($_POST['delete_job_ref'] ?? null) ? strtoupper(trim($_POST['delete_job_ref'])) : '';
        if (!preg_match('/^[A-Z0-9]{5}$/', $ref)) {
            $_SESSION['flash'] = ['type' => 'error', 'text' => 'Please choose a valid job reference to delete.'];
            header('Location: ' . $back);
            exit();
        }
        $rows  = run_select($conn, "SELECT COUNT(*) AS c FROM eoi WHERE job_ref = ?", 's', [$ref]);
        $count = $rows ? (int)$rows[0]['c'] : 0;
 
        if ($count === 0) {
            $_SESSION['flash'] = ['type' => 'error', 'text' => "No EOIs found for job reference $ref."];
            header('Location: ' . $back);
            exit();
        }
        if ($action === 'delete_request') {
            $confirmDelete = ['ref' => $ref, 'count' => $count, 'filters' => $pf];   // step 1: ask to confirm
        } else {
            $res = run_write($conn, "DELETE FROM eoi WHERE job_ref = ?", 's', [$ref]); // step 2: really delete
            $_SESSION['flash'] = ($res === false)
                ? ['type' => 'error', 'text' => 'Could not delete the records.']
                : ['type' => 'success', 'text' => "Deleted $res EOI record(s) for job reference $ref."];
            header('Location: ' . $back);
            exit();
        }
    }
}
 
// ---------------------------------------------------------------- Query for the list
list($filters, $filterErrors) = read_filters($_GET, $sortable);
$rows = [];
$tableError = '';
$jobRefs = [];
 
if ($conn) {
    $where = []; $types = ''; $params = [];
    if ($filters['job_ref'] !== '')   { $where[] = 'job_ref = ?';      $types .= 's'; $params[] = $filters['job_ref']; }
    if ($filters['first_name'] !== '') { $where[] = 'first_name LIKE ?'; $types .= 's'; $params[] = '%' . $filters['first_name'] . '%'; }
    if ($filters['last_name'] !== '')  { $where[] = 'last_name LIKE ?';  $types .= 's'; $params[] = '%' . $filters['last_name'] . '%'; }
 
    // sort column and direction come from whitelists only, so they are safe to place in the SQL
    $sql = "SELECT * FROM eoi" . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . " ORDER BY {$filters['sort']} {$filters['dir']}, EOInumber ASC";
    $result = run_select($conn, $sql, $types, $params);
 
    if ($result === false) {
        $tableError = 'The eoi table could not be read. Make sure the database tables have been created.';
    } else {
        $rows = $result;
    }
    $refs = run_select($conn, "SELECT job_ref, COUNT(*) AS c FROM eoi GROUP BY job_ref ORDER BY job_ref");
    $jobRefs = $refs ?: [];
}
$filtersActive = ($filters['job_ref'] !== '' || $filters['first_name'] !== '' || $filters['last_name'] !== '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pacific Alliances Smart City Consultancy LTD - HR manager EOI management.">
    <meta name="author" content="Pacific Alliances Smart City Consultancy LTD">
    <meta name="robots" content="noindex, nofollow">
    <title>Manage EOIs - Pacific Alliances Smart City Consultancy LTD</title>
    <link rel="stylesheet" href="styles/styles.css">
    <style>
        .manage-page .content-box:hover { transform: none; }
        .manage-page .manage-box { max-width: 1200px; margin: 0 auto 28px; width: 100%; }
        .manage-page .manage-topbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; max-width: 1200px; margin: 0 auto 20px; }
        .manage-page .manage-topbar form { margin: 0; }
        .manage-page .small-btn { padding: 9px 20px; font-size: 0.92rem; min-width: 0; border: none; cursor: pointer; }
        .manage-page .outline-btn { background: #FFFFFF; color: var(--color-dark-blue); border: 1.5px solid var(--color-kikyo-iroiro); }
        .manage-page .outline-btn:hover { background: var(--color-kikyo-iroiro); color: #FFFFFF; }
        .manage-page .danger-btn { background: #C62828; color: #FFFFFF; border: none; cursor: pointer; padding: 10px 22px; }
        .manage-page .msg { border-radius: var(--radius-sm); padding: 12px 16px; margin: 0 auto 20px; max-width: 1200px; font-weight: 600; }
        .manage-page .msg-success { background: #E8F5E9; color: #2E7D32; border: 1.5px solid #A5D6A7; }
        .manage-page .msg-error   { background: #FDECEA; color: #C62828; border: 1.5px solid #F5B5B0; }
        .manage-page .filter-row { display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end; }
        .manage-page .filter-row .form-col { margin-bottom: 8px; }
        .manage-page .filter-actions { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; margin-top: 14px; }
        .manage-page .table-scroll { overflow-x: auto; margin-top: 12px; }
        .manage-page .eoi-table { min-width: 1100px; font-size: 0.88rem; }
        .manage-page .eoi-table td, .manage-page .eoi-table th { vertical-align: top; }
        .manage-page .status-form { display: flex; gap: 6px; align-items: center; }
        .manage-page .status-form .form-control { padding: 6px 8px; width: auto; }
        .manage-page .badge { display: inline-block; padding: 2px 10px; border-radius: var(--radius-full); font-size: 0.78rem; font-weight: 700; color: #FFFFFF; margin-bottom: 6px; }
        .manage-page .badge-New { background: var(--color-hanada); }
        .manage-page .badge-Current { background: var(--color-iris); }
        .manage-page .badge-Final { background: #2E7D32; }
        .manage-page .confirm-box { border: 2px solid #C62828; }
    </style>
</head>
<body id="page-manage" class="manage-page">
 
    <?php include 'common/header.inc'; ?>
 
    <main id="main-content" class="content-wrapper">
        <section id="manage-intro" class="section-header">
            <h2 id="manage-heading" class="section-title">Manage Expressions of Interest</h2>
        </section>
 
        <div class="manage-topbar">
            <span>Signed in as <strong><?php echo e($_SESSION['username'] ?? ''); ?></strong></span>
            <form action="manage.php" method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="logout">
                <input type="submit" class="action-btn submit-btn small-btn" value="Log out">
            </form>
        </div>
 
        <?php if ($flash): ?>
            <p class="msg msg-<?php echo e($flash['type']); ?>" role="status"><?php echo e($flash['text']); ?></p>
        <?php endif; ?>
        <?php if ($dbError !== ''): ?>
            <p class="msg msg-error" role="alert"><?php echo e($dbError); ?></p>
        <?php endif; ?>
        <?php foreach ($filterErrors as $fe): ?>
            <p class="msg msg-error" role="alert"><?php echo e($fe); ?></p>
        <?php endforeach; ?>
 
        <?php if ($confirmDelete): ?>
        <!-- Step 2 of delete: explicit confirmation -->
        <section class="manage-box">
            <div class="content-box confirm-box">
                <h2 class="box-title">Confirm deletion</h2>
                <p class="box-text">
                    You are about to permanently delete <strong><?php echo (int)$confirmDelete['count']; ?></strong>
                    EOI record(s) for job reference <strong><?php echo e($confirmDelete['ref']); ?></strong>.
                    This cannot be undone.
                </p>
                <form action="manage.php" method="post" class="filter-actions">
                    <?php echo csrf_field(); ?>
                    <?php echo hidden_filters($confirmDelete['filters']); ?>
                    <input type="hidden" name="action" value="delete_confirm">
                    <input type="hidden" name="delete_job_ref" value="<?php echo e($confirmDelete['ref']); ?>">
                    <input type="submit" class="action-btn danger-btn" value="Yes, delete these records">
                    <a class="action-btn outline-btn" href="manage.php?<?php echo e(http_build_query($confirmDelete['filters'])); ?>">Cancel</a>
                </form>
            </div>
        </section>
        <?php endif; ?>
 
        <!-- Search / sort -->
        <section id="filter-section" class="manage-box">
            <div class="content-box form-card-box" style="max-width:none; margin:0;">
                <h2 class="box-title">Search &amp; Sort</h2>
                <form action="manage.php" method="get" novalidate="novalidate">
                    <div class="filter-row">
                        <p class="form-group form-col">
                            <label for="f-job-ref" class="form-label">Job reference</label>
                            <input type="text" id="f-job-ref" name="job_ref" class="form-control"
                                   placeholder="e.g. FS001" value="<?php echo e($filters['job_ref']); ?>">
                        </p>
                        <p class="form-group form-col">
                            <label for="f-first" class="form-label">First name</label>
                            <input type="text" id="f-first" name="first_name" class="form-control"
                                   value="<?php echo e($filters['first_name']); ?>">
                        </p>
                        <p class="form-group form-col">
                            <label for="f-last" class="form-label">Last name</label>
                            <input type="text" id="f-last" name="last_name" class="form-control"
                                   value="<?php echo e($filters['last_name']); ?>">
                        </p>
                    </div>
                    <div class="filter-row">
                        <p class="form-group form-col">
                            <label for="f-sort" class="form-label">Sort by</label>
                            <select id="f-sort" name="sort" class="form-control form-select">
                                <?php foreach ($sortable as $col => $label): ?>
                                    <option value="<?php echo e($col); ?>"<?php echo $filters['sort'] === $col ? ' selected' : ''; ?>><?php echo e($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                        <p class="form-group form-col">
                            <label for="f-dir" class="form-label">Order</label>
                            <select id="f-dir" name="dir" class="form-control form-select">
                                <option value="ASC"<?php echo $filters['dir'] === 'ASC' ? ' selected' : ''; ?>>Ascending</option>
                                <option value="DESC"<?php echo $filters['dir'] === 'DESC' ? ' selected' : ''; ?>>Descending</option>
                            </select>
                        </p>
                    </div>
                    <p class="box-text" style="font-size:0.9rem;">Leave a box empty to ignore it. Fill in both names to search by first and last name together. Leave everything empty to list all EOIs.</p>
                    <div class="filter-actions">
                        <input type="submit" class="action-btn submit-btn" value="Apply">
                        <?php if ($filtersActive): ?><a class="action-btn outline-btn" href="manage.php">Show all EOIs</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </section>
 
        <!-- Delete by job reference (step 1) -->
        <section id="delete-section" class="manage-box">
            <div class="content-box form-card-box" style="max-width:none; margin:0;">
                <h2 class="box-title">Delete EOIs by job reference</h2>
                <?php if ($jobRefs): ?>
                <form action="manage.php" method="post" novalidate="novalidate">
                    <?php echo csrf_field(); ?>
                    <?php echo hidden_filters($filters); ?>
                    <input type="hidden" name="action" value="delete_request">
                    <div class="filter-row">
                        <p class="form-group form-col">
                            <label for="d-ref" class="form-label">Job reference</label>
                            <select id="d-ref" name="delete_job_ref" class="form-control form-select">
                                <?php foreach ($jobRefs as $jr): ?>
                                    <option value="<?php echo e($jr['job_ref']); ?>"><?php echo e($jr['job_ref']); ?> (<?php echo (int)$jr['c']; ?> EOI<?php echo ((int)$jr['c'] === 1) ? '' : 's'; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                        <p class="form-group form-col">
                            <input type="submit" class="action-btn danger-btn" value="Delete all for this job...">
                        </p>
                    </div>
                </form>
                <?php else: ?>
                    <p class="box-text">There are no EOIs to delete.</p>
                <?php endif; ?>
            </div>
        </section>
 
        <!-- Results -->
        <section id="results-section" class="manage-box">
            <div class="content-box" style="margin:0;">
                <h2 class="box-title">EOI Records (<?php echo count($rows); ?>)</h2>
                <?php if ($tableError !== ''): ?>
                    <p class="msg msg-error"><?php echo e($tableError); ?></p>
                <?php elseif (!$rows): ?>
                    <p class="box-text">No EOIs found<?php echo $filtersActive ? ' for the current search.' : '.'; ?></p>
                <?php else: ?>
                <div class="table-scroll">
                    <table class="fun-facts-table eoi-table">
                        <caption>Sorted by <?php echo e($sortable[$filters['sort']]); ?> (<?php echo $filters['dir'] === 'ASC' ? 'ascending' : 'descending'; ?>)</caption>
                        <thead>
                            <tr>
                                <th scope="col">EOI #</th>
                                <th scope="col">Job ref</th>
                                <th scope="col">Applicant</th>
                                <th scope="col">DOB / Gender</th>
                                <th scope="col">Address</th>
                                <th scope="col">Contact</th>
                                <th scope="col">Skills</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><?php echo (int)$r['EOInumber']; ?></td>
                                <td><?php echo e($r['job_ref']); ?></td>
                                <td><?php echo e($r['first_name'] . ' ' . $r['last_name']); ?></td>
                                <td><?php echo e($r['dob']); ?><br><?php echo e(ucfirst($r['gender'])); ?></td>
                                <td><?php echo e($r['street_address']); ?><br><?php echo e($r['suburb'] . ' ' . $r['state'] . ' ' . $r['postcode']); ?></td>
                                <td><?php echo e($r['email']); ?><br><?php echo e($r['phone']); ?></td>
                                <td><?php echo e($r['skills']); ?><?php if ($r['other_skills'] !== null && $r['other_skills'] !== ''): ?><br><em><?php echo e($r['other_skills']); ?></em><?php endif; ?></td>
                                <td>
                                    <span class="badge badge-<?php echo e($r['status']); ?>"><?php echo e($r['status']); ?></span>
                                    <form class="status-form" action="manage.php" method="post">
                                        <?php echo csrf_field(); ?>
                                        <?php echo hidden_filters($filters); ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="eoi_number" value="<?php echo (int)$r['EOInumber']; ?>">
                                        <select name="status" class="form-control form-select" aria-label="New status for EOI <?php echo (int)$r['EOInumber']; ?>">
                                            <?php foreach ($statuses as $s): ?>
                                                <option value="<?php echo e($s); ?>"<?php echo $r['status'] === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="submit" class="action-btn submit-btn small-btn" value="Update">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
 
    <?php include 'common/footer.inc'; ?>
 
</body>
</html>
<?php
if ($conn) {
    mysqli_close($conn);
}
?>
 
