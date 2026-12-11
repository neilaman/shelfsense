-- ShelfSense migration v3: login-only site, faculty role, librarian review before charges,
-- date borrowed, estimated price. Run ONCE in phpMyAdmin (SQL tab) on a database that already
-- has the SS_ tables and has already run migration-fees-threads.sql.
-- Fresh installs do not need this: schema-hosting.sql already includes everything.

-- 1) Roles: member -> student / faculty. member_type is no longer needed.
ALTER TABLE SS_users MODIFY role ENUM('member','student','faculty','librarian','admin') NOT NULL DEFAULT 'student';
UPDATE SS_users SET role='faculty' WHERE role='member' AND member_type IN ('faculty','staff');
UPDATE SS_users SET role='student' WHERE role='member';
ALTER TABLE SS_users MODIFY role ENUM('student','faculty','librarian','admin') NOT NULL DEFAULT 'student';
ALTER TABLE SS_users DROP COLUMN member_type;

-- 2) Damage reports: report is about a book (title); the librarian confirms the exact copy.
ALTER TABLE SS_damage_reports ADD COLUMN book_id INT NULL AFTER responsible_id;
UPDATE SS_damage_reports dr JOIN SS_book_copies bc ON bc.id=dr.copy_id SET dr.book_id=bc.book_id;
ALTER TABLE SS_damage_reports
  MODIFY COLUMN book_id INT NOT NULL,
  MODIFY COLUMN copy_id INT NULL,
  CHANGE COLUMN date_noticed date_borrowed DATE NULL,
  MODIFY COLUMN severity ENUM('minor','moderate','severe') NULL DEFAULT NULL,
  MODIFY COLUMN charge_status ENUM('none','draft','pending','paid','waived') NOT NULL DEFAULT 'none',
  ADD COLUMN reviewed_by INT NULL AFTER resolved_at,
  ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by,
  ADD COLUMN released_at DATETIME NULL AFTER reviewed_at,
  ADD CONSTRAINT fk_ss_dr_book FOREIGN KEY (book_id) REFERENCES SS_books(id),
  ADD CONSTRAINT fk_ss_dr_reviewer FOREIGN KEY (reviewed_by) REFERENCES SS_users(id) ON DELETE SET NULL;
-- Existing charges were already visible to students, so count them as released.
UPDATE SS_damage_reports SET released_at=updated_at WHERE charge_status IN ('pending','paid','waived');
UPDATE SS_damage_reports SET reviewed_at=updated_at WHERE severity IS NOT NULL AND status<>'submitted';

-- 3) Book requests: no more "copies needed"; estimated price and course (faculty) instead.
ALTER TABLE SS_book_requests
  DROP COLUMN quantity,
  ADD COLUMN estimated_price DECIMAL(10,2) NULL AFTER category_id,
  ADD COLUMN course VARCHAR(120) NULL AFTER estimated_price,
  MODIFY COLUMN request_type ENUM('new_book','replacement','additional_copy','course_material') NOT NULL DEFAULT 'new_book';

-- 4) FAQ text for the new flow, plus a demo faculty account (same password as the other demo accounts).
UPDATE SS_faqs SET answer='Log in, open Report Damage, choose the book, describe the damage, and attach photos. A librarian reviews it, confirms the exact copy, and decides how severe it is.' WHERE question='How do I report a damaged book?';
UPDATE SS_faqs SET answer='Reporting damage is free. A librarian reviews every report first. Only after that review can a charge appear on your ticket, and only if the damage happened while the book was in your care.' WHERE question='Will I be charged for damage I report?';
UPDATE SS_faqs SET answer='Fee = base fee for the type of damage x severity multiplier, plus a percentage for repeat offenses. Lost or unrecoverable books are charged the replacement cost plus a processing fee. See the Fees and Penalties page for the full schedule. The librarian does the computation after reviewing the report.' WHERE question='How are damage fees calculated?';
INSERT INTO SS_faqs(question,answer,sort_order) VALUES
 ('Do I need an account?','Yes. ShelfSense is for students and faculty of World Citi Colleges, so every page except login, registration, and the policies needs an account.',7);
INSERT INTO SS_users(school_id,first_name,last_name,email,password_hash,role,department_id)
  SELECT 'FAC-0001','Fiona','Faculty','faculty@shelfsense.local',password_hash,'faculty',department_id FROM SS_users WHERE email='student@shelfsense.local' LIMIT 1;
