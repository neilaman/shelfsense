-- ShelfSense migration: penalty fees + discussion thread
-- Run ONCE, in phpMyAdmin (SQL tab) on a database that already has the SS_ tables.
-- Fresh installs do not need this: schema-hosting.sql already includes everything.

ALTER TABLE SS_books
  ADD COLUMN price DECIMAL(10,2) NULL AFTER description;

ALTER TABLE SS_damage_types
  ADD COLUMN base_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER description,
  ADD COLUMN charge_mode ENUM('fixed','replacement') NOT NULL DEFAULT 'fixed' AFTER base_fee;

ALTER TABLE SS_damage_reports
  ADD COLUMN responsible_id INT NULL AFTER reporter_id,
  ADD COLUMN suggested_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER resolution_notes,
  MODIFY COLUMN charge_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN fee_reason VARCHAR(255) NULL AFTER charge_status,
  ADD COLUMN payment_ref VARCHAR(60) NULL AFTER fee_reason,
  ADD COLUMN paid_at DATETIME NULL AFTER payment_ref,
  ADD CONSTRAINT fk_ss_dr_responsible FOREIGN KEY (responsible_id) REFERENCES SS_users(id) ON DELETE SET NULL;

ALTER TABLE SS_comments
  ADD COLUMN is_system TINYINT(1) NOT NULL DEFAULT 0 AFTER is_internal;

-- Penalty format: fee = base fee x severity multiplier x repeat-offense factor
CREATE TABLE SS_severity_levels (
  severity VARCHAR(20) PRIMARY KEY,
  label VARCHAR(40) NOT NULL,
  multiplier DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

INSERT INTO SS_severity_levels(severity,label,multiplier,description) VALUES
 ('minor','Minor',1.00,'Cosmetic. The book stays fully usable.'),
 ('moderate','Moderate',2.00,'Affects reading or handling. Needs repair.'),
 ('severe','Severe',4.00,'Book is unusable or needs replacing.');

UPDATE SS_damage_types SET base_fee=50.00  WHERE name='Torn pages';
UPDATE SS_damage_types SET base_fee=100.00 WHERE name='Missing pages';
UPDATE SS_damage_types SET base_fee=150.00 WHERE name='Water damage';
UPDATE SS_damage_types SET base_fee=100.00 WHERE name='Cover damage';
UPDATE SS_damage_types SET base_fee=80.00  WHERE name='Loose binding';
UPDATE SS_damage_types SET base_fee=50.00  WHERE name='Writing / highlighting';
UPDATE SS_damage_types SET base_fee=200.00 WHERE name='Mold or pests';
UPDATE SS_damage_types SET base_fee=50.00  WHERE name='Other';
INSERT INTO SS_damage_types(name,description,base_fee,charge_mode) VALUES
 ('Lost or unrecoverable','Book lost, or damaged beyond repair: charged the replacement cost plus a processing fee',100.00,'replacement');

INSERT INTO SS_settings(setting_key,setting_value) VALUES ('currency',CHAR(226,130,177 USING utf8mb4)),('repeat_step','25'),('repeat_cap','100')
  ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);

INSERT INTO SS_faqs(question,answer,sort_order) VALUES
 ('How are damage fees calculated?','Fee = base fee for the type of damage x severity multiplier, plus a percentage for repeat offenses. Lost or unrecoverable books are charged the replacement cost plus a processing fee. See the Fees and Penalties page for the full schedule.',5),
 ('Can I discuss a ticket or a charge with the library?','Yes. Every ticket has a discussion thread. Open the ticket and post a message; librarians and admins reply there and you are notified.',6);

-- Optional: replacement costs for the sample books (edit real prices later under Staff > Books)
UPDATE SS_books SET price=3500.00 WHERE isbn='9780262046305';
UPDATE SS_books SET price=2200.00 WHERE isbn='9780134685991';
UPDATE SS_books SET price=3000.00 WHERE isbn='9780071809078';
