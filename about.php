<?php $title = 'About'; require __DIR__ . '/includes/header.php'; ?>
<h1>About ShelfSense</h1>
<p>ShelfSense is a web-based library book damage and request tracking system for <?= e(setting('school_name')) ?>.</p>
<h2>Purpose</h2>
<p>[Write the project purpose here.]</p>
<h2>Who uses it</h2>
<ul>
  <li><strong>Students</strong> report damaged books and request books.</li>
  <li><strong>Faculty</strong> do the same, and can also request course materials for their subjects.</li>
  <li><strong>Librarians</strong> review, assign, and resolve tickets and maintain the catalog.</li>
  <li><strong>Administrators</strong> manage users, site content, settings, and audit logs.</li>
</ul>
<h2>The team</h2>
<p>[List group members here.]</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
