<?php
$p = ($_GET['p'] ?? '') === 'terms' ? 'terms' : 'privacy';
$title = $p === 'terms' ? 'Terms of Use' : 'Privacy Policy';
require __DIR__ . '/includes/header.php';
?>
<h1><?= e($title) ?></h1>
<article id="policy">
<?php if ($p === 'privacy'): ?>
<p><em>Last updated: October 21, 2026</em></p>

<p>ShelfSense is the Library Book Damage &amp; Request System of World Citi Colleges ("the School", "we", "us"). This policy explains what personal information ShelfSense collects, why, how it is protected, and the choices you have. We process personal data in line with the Data Privacy Act of 2012 (Republic Act No. 10173) of the Philippines.</p>

<h2>1. Information we collect</h2>
<ul>
  <li><strong>Account details:</strong> account ID (school ID number), first and last name, school email, role (student or faculty), department, and an optional phone number.</li>
  <li><strong>Login information:</strong> your password, which is stored only as a secure hash (we cannot read it), and the date and time of your last login.</li>
  <li><strong>Reports and requests you submit:</strong> the book concerned, your descriptions, dates, comments, and any photos you upload.</li>
  <li><strong>Messages:</strong> anything you send through the Contact form, including your name and email address.</li>
  <li><strong>Activity records:</strong> notifications sent to you, the history of each ticket's status changes, and audit logs of important actions (such as logins, status changes, and account changes) together with the IP address used.</li>
  <li><strong>Cookies:</strong> one session cookie that keeps you logged in and protects forms from forgery. We do not use advertising or analytics cookies.</li>
</ul>

<h2>2. Why we collect it</h2>
<ul>
  <li>To create and manage your account and confirm you belong to the School community.</li>
  <li>To receive, review, assign, and resolve damage reports and book requests.</li>
  <li>To notify you about the progress of your tickets.</li>
  <li>To keep accurate library records, including the condition and status of book copies.</li>
  <li>To answer your messages and questions.</li>
  <li>To keep the system secure and investigate misuse.</li>
</ul>

<h2>3. Who can see your information</h2>
<ul>
  <li><strong>Library staff and administrators</strong> can see your account details, your tickets, photos, and comments, because they need them to process your tickets.</li>
  <li><strong>Other users</strong> cannot see your tickets or your personal details.</li>
  <li><strong>Everything in ShelfSense requires a login.</strong> There are no public pages apart from login, registration, and these policies. You can look up only your own tickets.</li>
  <li>We do not sell your personal information or share it with advertisers. We disclose it to others only when required by law or by the School's official procedures.</li>
</ul>

<h2>4. Uploaded photos</h2>
<p>Photos you attach should show the book only. Please do not include faces, ID cards, or other personal information. Uploaded photos are stored on the ShelfSense server and are shown only to the people on that ticket and to library staff.</p>

<h2>5. How long we keep it</h2>
<p>We keep your account for as long as you are an active member of the School community. Reports, requests, and their histories are kept as part of the library's records for [number] years, after which they are deleted or anonymized. Audit logs are kept for [number] months. You may ask for earlier deletion of your account, subject to the School's record-keeping requirements.</p>

<h2>6. How we protect it</h2>
<p>We use password hashing, role-based access (members, librarians, and administrators see different things), protection against form forgery, restrictions on uploaded file types, and audit logging. Information sent to the site is encrypted in transit when the site is served over HTTPS. No online system is completely secure, so please use a strong password and do not share it.</p>

<h2>7. Your rights</h2>
<p>Under the Data Privacy Act you have the right to:</p>
<ul>
  <li>be informed about how your data is processed;</li>
  <li>access the personal data we hold about you;</li>
  <li>correct inaccurate data (you can edit most details on your Profile page);</li>
  <li>object to processing, or request that your data be blocked or erased, where the law allows;</li>
  <li>data portability, where applicable;</li>
  <li>be indemnified for damages caused by inaccurate, false, unlawfully obtained, or unauthorized use of your data;</li>
  <li>file a complaint with the National Privacy Commission (privacy.gov.ph) if you believe your rights have been violated.</li>
</ul>

<h2>8. Children</h2>
<p>ShelfSense is intended for the students and faculty of the School. If you are under 18, use it as part of your normal school activities under the School's policies.</p>

<h2>9. Changes to this policy</h2>
<p>We may update this policy. The "Last updated" date above shows the latest version. Continuing to use ShelfSense after a change means you accept the updated policy.</p>

<h2>10. Contact us</h2>
<p>Questions or requests about your personal data: [Data Protection Officer / Library Head name], [Library name], World Citi Colleges, [address], <a href="mailto:[email]">[email]</a>, [phone].</p>
<?php else: ?>
<p><em>Last updated: October 21, 2026</em></p>

<p>These Terms of Use govern your use of ShelfSense, the Library Book Damage &amp; Request System of World Citi Colleges ("the School"). By creating an account or using the site, you agree to these terms. If you do not agree, please do not use ShelfSense.</p>

<h2>1. Who may use ShelfSense</h2>
<p>ShelfSense is for currently enrolled students and current faculty of the School. Library staff and administrators are given additional access to manage tickets, books, and users. Every page except login, registration, and these policies requires an account. Students and faculty register with their account ID (school ID number).</p>

<h2>2. Your account</h2>
<ul>
  <li>Give accurate information when you register, and keep it up to date.</li>
  <li>You are responsible for keeping your password secret and for everything done through your account. Tell the library right away if you think someone else has used it.</li>
  <li>Do not use another person's account or create accounts for someone else without permission.</li>
</ul>

<h2>3. Reports and requests</h2>
<ul>
  <li><strong>Damage reports</strong> must be truthful and about real library books. Describe the damage accurately and attach clear photos of the book only.</li>
  <li><strong>Book requests</strong> must be made in good faith. Submitting a request does not guarantee that the library will purchase, acquire, or replace the book. Decisions depend on the library's budget, policies, and availability.</li>
  <li>Library staff may review, assign, change the status of, reject, or close any ticket, and may contact you for more details.</li>
  <li>Each ticket gets a ticket number. Keep it private, since anyone with it can see the ticket's status.</li>
</ul>

<h2>4. Charges for damage</h2>
<p>Reporting damage you discover is free, and reporting it honestly will not by itself count against you. If staff determine that a book was damaged or lost while in your care, the School's library policies on damaged or lost books may apply, which can include a charge to replace or repair it. The charge and its status are recorded on the ticket. Fees follow the published <a href="fees.php">Fees and Penalties</a> schedule: a base fee for the type of damage, multiplied by a severity level, with an increase for repeat offenses. Questions or disagreements about a charge should be raised with the library using the ticket's comments or the Contact page.</p>

<h2>5. Acceptable use</h2>
<p>You agree not to:</p>
<ul>
  <li>submit false, misleading, duplicate, or spam reports or requests;</li>
  <li>upload files that are not photos of books, or that contain faces, private information, or offensive, unlawful, or harmful content, or malware;</li>
  <li>harass or insult staff or other users in comments or messages;</li>
  <li>try to access accounts, tickets, or data that are not yours, or to bypass, test, or attack the site's security;</li>
  <li>damage, disrupt, or overload the system, or use automated tools to submit data.</li>
</ul>

<h2>6. Content you submit</h2>
<p>You keep ownership of what you submit (descriptions, comments, and photos). You give the School permission to store and use it for the purposes of managing library tickets and records. Do not submit anything you do not have the right to share.</p>

<h2>7. Suspension and removal</h2>
<p>The School may suspend or remove an account, and remove content, if these terms are broken, if the account is misused, or if you are no longer part of the School community. Serious misuse may also be handled under the School's student or employee conduct policies.</p>

<h2>8. Availability and accuracy</h2>
<p>We work to keep ShelfSense running and accurate, but it is provided "as is". We do not promise that it will always be available or free of errors, and information such as copy availability or ticket status may occasionally be out of date. The School is not liable for losses caused by downtime or by reasonable reliance on information shown on the site.</p>

<h2>9. Privacy</h2>
<p>Your use of ShelfSense is also covered by our <a href="policy.php?p=privacy">Privacy Policy</a>, which explains how your personal information is handled.</p>

<h2>10. Changes to these terms</h2>
<p>We may update these terms. The "Last updated" date shows the latest version. Continuing to use ShelfSense after a change means you accept the updated terms.</p>

<h2>11. Governing law and contact</h2>
<p>These terms are governed by the laws of the Republic of the Philippines. For questions about these terms, contact [Library name], World Citi Colleges, [address], <a href="mailto:[email]">[email]</a>, [phone].</p>
<?php endif; ?>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
