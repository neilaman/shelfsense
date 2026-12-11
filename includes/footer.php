</main>

<footer id="site-footer">
  <section>
    <h2>ShelfSense</h2>
    <p>Library Book Damage &amp; Request System for <?= e(setting('school_name')) ?>.</p>
  </section>
<?php if (user()): ?>
  <section>
    <h2>Quick Links</h2>
    <ul>
      <li><a href="<?= url('catalog.php') ?>">Catalog</a></li>
      <li><a href="<?= url('report-new.php') ?>">Report a Damaged Book</a></li>
      <li><a href="<?= url('request-new.php') ?>">Request a Book</a></li>
      <li><a href="<?= url('track.php') ?>">Track a Ticket</a></li>
    </ul>
  </section>
  <section>
    <h2>Help</h2>
    <ul>
      <li><a href="<?= url('faq.php') ?>">FAQ</a></li>
      <li><a href="<?= url('fees.php') ?>">Fees &amp; Penalties</a></li>
      <li><a href="<?= url('about.php') ?>">About</a></li>
      <li><a href="<?= url('contact.php') ?>">Contact Us</a></li>
      <li><a href="<?= url('policy.php?p=privacy') ?>">Privacy Policy</a></li>
      <li><a href="<?= url('policy.php?p=terms') ?>">Terms of Use</a></li>
    </ul>
  </section>
<?php else: ?>
  <section>
    <h2>Policies</h2>
    <ul>
      <li><a href="<?= url('policy.php?p=privacy') ?>">Privacy Policy</a></li>
      <li><a href="<?= url('policy.php?p=terms') ?>">Terms of Use</a></li>
    </ul>
  </section>
<?php endif; ?>
  <section>
    <h2>Visit the Library</h2>
    <address>
      <?= e(setting('library_name')) ?><br>
      <?= e(setting('address')) ?><br>
      <?= e(setting('phone')) ?><br>
      <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
    </address>
    <p>Hours: <?= e(setting('hours')) ?></p>
  </section>
  <p id="copyright">&copy; <?= date('Y') ?> ShelfSense. All rights reserved.</p>
</footer>
</body>
</html>
