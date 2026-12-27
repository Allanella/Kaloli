<?php
declare(strict_types=1);

function admin_header(string $title): void
{
    $user = current_user();
    $flash = take_flash();
    $route = $_GET['r'] ?? 'dashboard';
    $nav = [
        'dashboard' => ['Dashboard', ['admin', 'headteacher', 'dos', 'teacher', 'bursar', 'class_teacher']],
        'settings' => ['Website settings', ['admin', 'headteacher']],
        'pages' => ['Pages', ['admin', 'headteacher']],
        'gallery' => ['Gallery', ['admin', 'headteacher']],
        'news' => ['News', ['admin', 'headteacher']],
        'leadership' => ['Leadership', ['admin', 'headteacher']],
        'inquiries' => ['Inquiries', ['admin', 'headteacher']],
        'applications' => ['Applications', ['admin', 'headteacher']],
        'students' => ['Students', ['admin', 'headteacher', 'dos', 'class_teacher', 'bursar']],
        'enrolment' => ['Enrolment', ['admin', 'headteacher', 'dos']],
        'attendance' => ['Attendance', ['admin', 'headteacher', 'dos', 'teacher', 'class_teacher']],
        'marks' => ['Marks & grading', ['admin', 'headteacher', 'dos', 'teacher']],
        'marksheets' => ['Mark sheets', ['admin', 'headteacher', 'dos', 'teacher']],
        'reports' => ['Report cards', ['admin', 'headteacher', 'dos', 'class_teacher']],
        'fees' => ['Fees & receipts', ['admin', 'headteacher', 'bursar']],
        'academics' => ['Classes & subjects', ['admin', 'dos']],
        'users' => ['Staff accounts', ['admin']],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · School Admin</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
  <div class="shell">
    <aside class="sidebar">
      <div class="brand">
        <img src="../images/school-badge.png" alt="School badge">
        <div>
          <strong>St. Kalooli Lwanga</strong>
          <span>SS Mulajje Admin</span>
        </div>
      </div>
      <nav>
        <?php foreach ($nav as $key => [$label, $roles]): ?>
          <?php if (can($roles)): ?>
            <a class="<?= $route === $key ? 'active' : '' ?>" href="index.php?r=<?= e($key) ?>"><?= e($label) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar-foot">
        <a href="../" target="_blank">View website</a>
        <a href="index.php?r=password">Change password</a>
        <a href="index.php?r=logout">Sign out</a>
      </div>
    </aside>
    <main class="content">
      <header class="topbar">
        <div>
          <p class="eyebrow">cPanel school system</p>
          <h1><?= e($title) ?></h1>
        </div>
        <div class="userchip">
          <strong><?= e($user['full_name'] ?? '') ?></strong>
          <span><?= e(str_replace('_', ' ', $user['role'] ?? '')) ?></span>
        </div>
      </header>
      <?php if ($flash): ?>
        <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    echo '</main></div></body></html>';
}

function login_layout(string $title, callable $body): void
{
    $flash = take_flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="login-body">
  <div class="login-card">
    <img src="../images/school-badge.png" alt="School badge">
    <h1><?= e($title) ?></h1>
    <p>All records stay on this cPanel account.</p>
    <?php if ($flash): ?>
      <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php $body(); ?>
  </div>
</body>
</html>
    <?php
}
