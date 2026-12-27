<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';

$route = $_GET['r'] ?? (current_user() ? 'dashboard' : 'login');
$publicRoutes = ['login', 'logout'];

if ($route === 'logout') {
    $_SESSION = [];
    session_destroy();
    redirect('index.php?r=login');
}

if ($route === 'login') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (attempt_login(trim($_POST['username'] ?? ''), (string) ($_POST['password'] ?? ''))) {
            redirect('index.php?r=dashboard');
        }
        flash('error', 'Those login details were not recognised.');
        redirect('index.php?r=login');
    }
    login_layout('Staff sign in', function () {
        ?>
        <form method="post">
          <?= csrf_field() ?>
          <label>Username</label>
          <input name="username" required>
          <label>Password</label>
          <input name="password" type="password" required>
          <button type="submit">Sign in</button>
        </form>
        <?php
    });
    exit;
}

require_login();

$pages = [
    'dashboard', 'password', 'settings', 'pages', 'gallery', 'news', 'leadership',
    'inquiries', 'applications', 'students', 'enrolment', 'attendance', 'marks',
    'marksheets', 'reports', 'fees', 'academics', 'users',
];

if (!in_array($route, $pages, true)) {
    $route = 'dashboard';
}

require __DIR__ . '/pages/' . $route . '.php';
