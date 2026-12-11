<?php
require_once __DIR__ . '/bootstrap.php';
$u = user();
$cnt = nav_counts();
$unread = $cnt['unread'];
csrf(); // makes sure a session token exists for the notification popup
$assetV = fn($p) => @filemtime(__DIR__ . '/../' . $p) ?: 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="base-url" content="<?= e(BASE_URL) ?>">
<?php if ($u): ?><meta name="csrf-token" content="<?= e($_SESSION['csrf']) ?>"><?php endif; ?>
<title><?= e(($title ?? 'Home') . ' | ShelfSense') ?></title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= $assetV('assets/css/style.css') ?>">
<script>
/* Entry skeleton: shown once per browser session for a random 1 to 5 seconds.
   Add ?skeleton to any address to see it again. Runs inline so nothing depends on other files loading. */
(function () {
  var d = document.documentElement, force = /[?&]skeleton\b/.test(location.search), seen = false;
  try { seen = sessionStorage.getItem('ss_seen') === '1'; } catch (e) {}
  if (seen && !force) return;
  try { sessionStorage.setItem('ss_seen', '1'); } catch (e) {}
  d.classList.add('is-loading');
  var ms = 1000 + Math.floor(Math.random() * 4001);
  setTimeout(function () {
    d.classList.add('sk-out');
    setTimeout(function () { d.classList.remove('is-loading', 'sk-out'); }, 350);
  }, ms);
})();
</script>
<script src="<?= url('assets/js/app.js') ?>?v=<?= $assetV('assets/js/app.js') ?>" defer></script>
</head>
<body>
<div id="skeleton" role="status" aria-live="polite">
  <span class="sr-only">Loading ShelfSense</span>
  <div class="sk-top sk-shimmer" aria-hidden="true"></div>
  <div class="sk-wrap" aria-hidden="true">
    <div class="sk-header">
      <div class="sk-logo sk-shimmer"></div><div class="sk-brand sk-shimmer"></div>
      <div class="sk-nav"><i class="sk-pill sk-shimmer"></i><i class="sk-pill sk-shimmer"></i><i class="sk-pill sk-shimmer"></i><i class="sk-pill sk-shimmer"></i><i class="sk-pill sk-shimmer"></i></div>
    </div>
    <div class="sk-hero">
      <div class="sk-line sk-lg sk-shimmer"></div><div class="sk-line sk-lg w70 sk-shimmer"></div>
      <div class="sk-line w60 sk-shimmer"></div>
      <div class="sk-btnrow"><i class="sk-btn sk-shimmer"></i><i class="sk-btn sk-shimmer"></i></div>
    </div>
    <div class="sk-stats"><div class="sk-card sk-shimmer"></div><div class="sk-card sk-shimmer"></div><div class="sk-card sk-shimmer"></div><div class="sk-card sk-shimmer"></div></div>
    <div class="sk-services"><div class="sk-card tall sk-shimmer"></div><div class="sk-card tall sk-shimmer"></div><div class="sk-card tall sk-shimmer"></div></div>
  </div>
</div>
<a href="#main">Skip to main content</a>

<div id="topbar">
  <span>Hours: <?= e(setting('hours')) ?></span>
  <span><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></span>
</div>

<div id="sticky-top">
<header id="site-header">
  <a href="<?= url() ?>" id="brand">
    <img src="<?= url('assets/img/logo.png') ?>" alt="ShelfSense logo" width="48" height="48">
    <span>ShelfSense</span>
  </a>

  <?php if ($u): ?>
  <nav class="primary-nav" aria-label="Main">
    <ul>
      <li><a href="<?= url() ?>">Home</a></li>
      <li><a href="<?= url('catalog.php') ?>">Catalog</a></li>
      <li><a href="<?= url('faq.php') ?>">FAQ</a></li>
      <li><a href="<?= url('contact.php') ?>">Contact</a></li>
    </ul>
  </nav>
  <div class="header-actions">
    <div class="nav-dropdown" data-nav-dropdown>
      <button type="button" class="nav-dropdown-toggle" data-nav-dropdown-toggle aria-expanded="false" aria-controls="services-menu">
        Services
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </button>
      <div class="nav-dropdown-menu" id="services-menu" hidden>
        <a href="<?= url('report-new.php') ?>">Report Damage</a>
        <a href="<?= url('request-new.php') ?>">Request a Book</a>
        <a href="<?= url('track.php') ?>">Track Ticket</a>
      </div>
    </div>
    <div class="nav-dropdown" data-nav-dropdown>
      <?php $acctN = (int)$cnt['unread'] + (int)$cnt['charges']; ?>
      <button type="button" class="account-toggle" data-nav-dropdown-toggle data-label="Account menu for <?= e($u['first_name']) ?>" aria-label="Account menu for <?= e($u['first_name']) ?><?= $acctN > 0 ? ', ' . $acctN . ' need attention' : '' ?>" title="Account" aria-expanded="false" aria-controls="account-menu">
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
        <span id="account-badge" class="badge badge-float" aria-hidden="true" data-charges="<?= (int)$cnt['charges'] ?>"<?= $acctN > 0 ? '' : ' hidden' ?>><?= $acctN > 99 ? '99+' : $acctN ?></span>
      </button>
      <div class="nav-dropdown-menu account-menu" id="account-menu" hidden>
        <p class="nav-dropdown-caption">Signed in as <strong><?= e($u['first_name']) ?></strong></p>
        <a href="<?= url('dashboard.php') ?>">Dashboard</a>
        <a href="<?= url('tickets.php?type=report') ?>">My Tickets</a>
        <a href="<?= url('charges.php') ?>">My Charges<?= badge($cnt['charges'], 'unpaid') ?></a>
        <button type="button" id="notif-toggle" class="notif-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="notif-panel">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-3-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span>Notifications</span>
          <span id="notif-badge" class="badge"<?= $unread > 0 ? '' : ' hidden' ?>><?= $unread > 99 ? '99+' : (int)$unread ?></span>
        </button>
        <a href="<?= url('profile.php') ?>">Profile</a>
        <a href="<?= url('logout.php') ?>">Log out</a>
      </div>
    </div>
  </div>
  <?php else: ?>
  <nav aria-label="Account">
    <ul>
      <li><a href="<?= url('login.php') ?>">Log in</a></li>
      <li><a href="<?= url('register.php') ?>">Register</a></li>
    </ul>
  </nav>
  <?php endif; ?>
</header>

<?php if (is_staff()): ?>
<nav id="staff-nav" aria-label="Staff">
  <strong>Staff:</strong>
  <a href="<?= url('tickets.php?type=report') ?>">Damage Reports<?= badge($cnt['rep'], 'unassigned') ?></a> |
  <a href="<?= url('tickets.php?type=request') ?>">Book Requests<?= badge($cnt['req'], 'unassigned') ?></a> |
  <a href="<?= url('staff/charges.php') ?>">Charges<?= badge($cnt['pending'], 'pending', 'badge-gold') ?></a> |
  <a href="<?= url('staff/books.php') ?>">Books</a> |
  <a href="<?= url('staff/manage.php') ?>">Content &amp; Lists</a> |
  <a href="<?= url('staff/penalties.php') ?>">Penalty Schedule</a> |
  <a href="<?= url('staff/messages.php') ?>">Messages<?= badge($cnt['msgs'], 'new') ?></a>
  <?php if ($u['role'] === 'admin'): ?>
  | <a href="<?= url('staff/users.php') ?>">Users</a>
  | <a href="<?= url('staff/settings.php') ?>">Settings</a>
  | <a href="<?= url('staff/logs.php') ?>">Audit Log</a>
  <?php endif; ?>
</nav>
<?php endif; ?>
</div>

<?php if ($u): ?>
<div id="notif-panel" class="notif-panel" role="dialog" aria-label="Notifications" tabindex="-1" hidden>
  <div class="notif-head">
    <strong>Notifications</strong>
    <button type="button" id="notif-readall" class="link-btn">Mark all as read</button>
  </div>
  <div id="notif-list" class="notif-list" aria-live="polite"><p class="notif-empty">Loading...</p></div>
  <div class="notif-foot"><a href="<?= url('notifications.php') ?>">View all notifications</a></div>
</div>
<?php endif; ?>

<main id="main">
<?php if ($f = flash()): ?><p role="status"><strong><?= e($f) ?></strong></p><?php endif; ?>
