<?php
$title = 'Home';
require __DIR__ . '/includes/header.php';
$open = q("SELECT COUNT(*) FROM SS_damage_reports WHERE status NOT IN ('repaired','replaced','rejected','closed')")->fetchColumn();
$fixed = q("SELECT COUNT(*) FROM SS_damage_reports WHERE status IN ('repaired','replaced','closed')")->fetchColumn();
$reqs = q("SELECT COUNT(*) FROM SS_book_requests WHERE status NOT IN ('available','rejected','cancelled')")->fetchColumn();
$books = q('SELECT COUNT(*) FROM SS_books')->fetchColumn();
$news = q('SELECT * FROM SS_announcements WHERE is_published=1 ORDER BY created_at DESC LIMIT 3')->fetchAll();
$faqs = q('SELECT * FROM SS_faqs WHERE is_published=1 ORDER BY sort_order LIMIT 4')->fetchAll();
?>
<section id="hero">
  <h1>Report damaged books. Request new ones. Track every step.</h1>
  <p>ShelfSense connects library users and staff so damaged books get repaired or replaced and requested titles get acquired.</p>
  <p>
    <a href="<?= url('report-new.php') ?>">Report a Damaged Book</a>
    <a href="<?= url('request-new.php') ?>">Request a Book</a>
  </p>
  <form action="<?= url('catalog.php') ?>" method="get" role="search">
    <label for="hero-q">Search the catalog</label>
    <input id="hero-q" type="search" name="q" placeholder="Title, author, or ISBN">
    <button type="submit">Search</button>
  </form>
</section>

<?php if (is_staff()): ?>
<section id="stats" aria-label="Library at a glance">
  <ul>
    <li><strong><?= (int)$books ?></strong> titles in catalog</li>
    <li><strong><?= (int)$open ?></strong> open damage reports</li>
    <li><strong><?= (int)$fixed ?></strong> books repaired or replaced</li>
    <li><strong><?= (int)$reqs ?></strong> book requests in progress</li>
  </ul>
</section>
<?php endif; ?>

<section id="services">
  <h2>What you can do here</h2>
  <article>
    <h3>Report Book Damage</h3>
    <p>Found torn pages, water damage, or a broken spine? Send a report with photos so staff can act on it.</p>
    <a href="<?= url('report-new.php') ?>">Report damage</a>
  </article>
  <article>
    <h3>Request a Book</h3>
    <p>Need a title the library does not have, a replacement, or another copy? Submit a request.</p>
    <a href="<?= url('request-new.php') ?>">Make a request</a>
  </article>
  <article>
    <h3>Track Your Ticket</h3>
    <p>Every report and request gets a ticket number. Check its status any time.</p>
    <a href="<?= url('track.php') ?>">Track a ticket</a>
  </article>
</section>

<section id="how-it-works">
  <h2>How it works</h2>
  <ol>
    <li><strong>Log in</strong> with your school account.</li>
    <li><strong>Submit</strong> a damage report or a book request.</li>
    <li><strong>Staff review</strong> it, assign it, and update the status.</li>
    <li><strong>Get notified</strong> when it is repaired, replaced, or available.</li>
  </ol>
</section>

<section id="status-guide">
  <h2>Ticket statuses</h2>
  <p>Damage report: Submitted, Under Review, Assigned, In Repair, Repaired, For Replacement, Replaced, Rejected, Closed.</p>
  <p>Book request: Submitted, Under Review, Approved, Ordered, Received, Available, Rejected, Cancelled.</p>
</section>

<?php if ($news): ?>
<section id="announcements">
  <h2>Announcements</h2>
  <?php foreach ($news as $n): ?>
  <article>
    <h3><?= e($n['title']) ?></h3>
    <p><time datetime="<?= e($n['created_at']) ?>"><?= e(date('M j, Y', strtotime($n['created_at']))) ?></time></p>
    <div class="announcement-body" role="region" aria-label="Announcement text: <?= e($n['title']) ?>"><?= nl2br(e($n['body'])) ?></div>
  </article>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section id="track-quick">
  <h2>Already have a ticket?</h2>
  <form action="<?= url('track.php') ?>" method="get">
    <label for="tq">Ticket number</label>
    <input id="tq" name="ticket" placeholder="e.g. DMG-2026-A1B2C3" required>
    <button type="submit">Check status</button>
  </form>
</section>

<?php if ($faqs): ?>
<section id="faq-preview">
  <h2>Frequently asked questions</h2>
  <?php foreach ($faqs as $f): ?>
  <details><summary><?= e($f['question']) ?></summary><p><?= nl2br(e($f['answer'])) ?></p></details>
  <?php endforeach; ?>
  <p><a href="<?= url('faq.php') ?>">See all FAQs</a></p>
</section>
<?php endif; ?>

<?php if (!user()): ?>
<section id="join">
  <h2>Ready to get started?</h2>
  <p><a href="<?= url('register.php') ?>">Create an account</a> or <a href="<?= url('login.php') ?>">log in</a>.</p>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>