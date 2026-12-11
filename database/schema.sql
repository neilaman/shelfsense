-- ShelfSense: Library Book Damage & Request System
-- MySQL 8 / MariaDB 10.4+. Import with: mysql -u root -p < schema.sql
CREATE DATABASE IF NOT EXISTS shelfsense_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shelfsense_db;

CREATE TABLE SS_departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE SS_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  school_id VARCHAR(30) NOT NULL UNIQUE,
  first_name VARCHAR(60) NOT NULL,
  last_name VARCHAR(60) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','faculty','librarian','admin') NOT NULL DEFAULT 'student',
  department_id INT NULL,
  phone VARCHAR(30) NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES SS_departments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE SS_password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (token_hash),
  FOREIGN KEY (user_id) REFERENCES SS_users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE SS_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE SS_shelf_locations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  floor VARCHAR(30) NOT NULL,
  section VARCHAR(80) NOT NULL,
  shelf_code VARCHAR(30) NOT NULL,
  UNIQUE (section, shelf_code)
) ENGINE=InnoDB;

CREATE TABLE SS_books (
  id INT AUTO_INCREMENT PRIMARY KEY,
  isbn VARCHAR(20) NULL,
  title VARCHAR(255) NOT NULL,
  author VARCHAR(200) NOT NULL,
  publisher VARCHAR(150) NULL,
  edition VARCHAR(50) NULL,
  pub_year SMALLINT NULL,
  category_id INT NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (title), INDEX (author), INDEX (isbn),
  FOREIGN KEY (category_id) REFERENCES SS_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE SS_book_copies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  book_id INT NOT NULL,
  accession_no VARCHAR(30) NOT NULL UNIQUE,
  shelf_location_id INT NULL,
  status ENUM('available','borrowed','damaged','under_repair','lost','withdrawn') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (book_id) REFERENCES SS_books(id) ON DELETE CASCADE,
  FOREIGN KEY (shelf_location_id) REFERENCES SS_shelf_locations(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE SS_damage_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  base_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  charge_mode ENUM('fixed','replacement') NOT NULL DEFAULT 'fixed'
) ENGINE=InnoDB;

-- Penalty format: fee = base fee x severity multiplier x repeat-offense factor
CREATE TABLE SS_severity_levels (
  severity VARCHAR(20) PRIMARY KEY,
  label VARCHAR(40) NOT NULL,
  multiplier DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE SS_damage_reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_no VARCHAR(30) NOT NULL UNIQUE,
  reporter_id INT NOT NULL,
  responsible_id INT NULL,
  book_id INT NOT NULL,
  copy_id INT NULL,
  damage_type_id INT NOT NULL,
  severity ENUM('minor','moderate','severe') NULL DEFAULT NULL,
  date_borrowed DATE NULL,
  description TEXT NOT NULL,
  status ENUM('submitted','under_review','assigned','in_repair','repaired','for_replacement','replaced','rejected','closed') NOT NULL DEFAULT 'submitted',
  assigned_to INT NULL,
  resolution_notes TEXT NULL,
  suggested_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  charge_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  charge_status ENUM('none','draft','pending','paid','waived') NOT NULL DEFAULT 'none',
  fee_reason VARCHAR(255) NULL,
  payment_ref VARCHAR(60) NULL,
  paid_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  released_at DATETIME NULL,
  INDEX (status), INDEX (reporter_id),
  FOREIGN KEY (reporter_id) REFERENCES SS_users(id),
  FOREIGN KEY (responsible_id) REFERENCES SS_users(id) ON DELETE SET NULL,
  FOREIGN KEY (book_id) REFERENCES SS_books(id),
  FOREIGN KEY (copy_id) REFERENCES SS_book_copies(id),
  FOREIGN KEY (reviewed_by) REFERENCES SS_users(id) ON DELETE SET NULL,
  FOREIGN KEY (damage_type_id) REFERENCES SS_damage_types(id),
  FOREIGN KEY (assigned_to) REFERENCES SS_users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE SS_book_requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_no VARCHAR(30) NOT NULL UNIQUE,
  requester_id INT NOT NULL,
  request_type ENUM('new_book','replacement','additional_copy','course_material') NOT NULL DEFAULT 'new_book',
  title VARCHAR(255) NOT NULL,
  author VARCHAR(200) NOT NULL,
  isbn VARCHAR(20) NULL,
  publisher VARCHAR(150) NULL,
  edition VARCHAR(50) NULL,
  category_id INT NULL,
  estimated_price DECIMAL(10,2) NULL,
  course VARCHAR(120) NULL,
  reason TEXT NOT NULL,
  related_report_id INT NULL,
  priority ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
  status ENUM('submitted','under_review','approved','ordered','received','available','rejected','cancelled') NOT NULL DEFAULT 'submitted',
  assigned_to INT NULL,
  admin_remarks TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  INDEX (status), INDEX (requester_id),
  FOREIGN KEY (requester_id) REFERENCES SS_users(id),
  FOREIGN KEY (category_id) REFERENCES SS_categories(id) ON DELETE SET NULL,
  FOREIGN KEY (related_report_id) REFERENCES SS_damage_reports(id) ON DELETE SET NULL,
  FOREIGN KEY (assigned_to) REFERENCES SS_users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Shared by damage reports and book requests (entity_type + entity_id)
CREATE TABLE SS_attachments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity_type ENUM('report','request') NOT NULL,
  entity_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(60) NOT NULL,
  file_size INT NOT NULL,
  uploaded_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (entity_type, entity_id),
  FOREIGN KEY (uploaded_by) REFERENCES SS_users(id)
) ENGINE=InnoDB;

CREATE TABLE SS_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity_type ENUM('report','request') NOT NULL,
  entity_id INT NOT NULL,
  old_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NOT NULL,
  remarks VARCHAR(500) NULL,
  changed_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (entity_type, entity_id),
  FOREIGN KEY (changed_by) REFERENCES SS_users(id)
) ENGINE=InnoDB;

CREATE TABLE SS_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  entity_type ENUM('report','request') NOT NULL,
  entity_id INT NOT NULL,
  user_id INT NOT NULL,
  body TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (entity_type, entity_id),
  FOREIGN KEY (user_id) REFERENCES SS_users(id)
) ENGINE=InnoDB;

CREATE TABLE SS_notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  entity_type ENUM('report','request') NULL,
  entity_id INT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, is_read),
  FOREIGN KEY (user_id) REFERENCES SS_users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE SS_announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  body TEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE SS_faqs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE SS_contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL,
  subject VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE SS_audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,
  details VARCHAR(500) NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (created_at),
  FOREIGN KEY (user_id) REFERENCES SS_users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE SS_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

-- ---------- Seed data ----------
INSERT INTO SS_departments(name) VALUES ('College of Information Technology'),('College of Business'),('College of Education'),('Library Services');
INSERT INTO SS_categories(name) VALUES ('Computer Science'),('Mathematics'),('Science'),('Business and Management'),('Education'),('Literature'),('Reference');
INSERT INTO SS_shelf_locations(floor,section,shelf_code) VALUES ('1st','General Circulation','GC-01'),('1st','General Circulation','GC-02'),('2nd','Reference','REF-01'),('2nd','Computer Science','CS-01');
INSERT INTO SS_damage_types(name,description,base_fee,charge_mode) VALUES
 ('Torn pages','Pages ripped or partially detached',50.00,'fixed'),
 ('Missing pages','Pages cut out or fallen out',100.00,'fixed'),
 ('Water damage','Wet, stained, or warped pages',150.00,'fixed'),
 ('Cover damage','Torn, bent, or detached cover',100.00,'fixed'),
 ('Loose binding','Spine broken or pages coming loose',80.00,'fixed'),
 ('Writing / highlighting','Marks, doodles, or highlighter on pages',50.00,'fixed'),
 ('Mold or pests','Mold, mildew, or insect damage',200.00,'fixed'),
 ('Lost or unrecoverable','Book lost, or damaged beyond repair: charged the replacement cost plus a processing fee',100.00,'replacement'),
 ('Other','Anything not listed',50.00,'fixed');
INSERT INTO SS_severity_levels(severity,label,multiplier,description) VALUES
 ('minor','Minor',1.00,'Cosmetic. The book stays fully usable.'),
 ('moderate','Moderate',2.00,'Affects reading or handling. Needs repair.'),
 ('severe','Severe',4.00,'Book is unusable or needs replacing.');
INSERT INTO SS_settings VALUES
 ('library_name','[Library Name]'),('school_name','[School Name]'),('address','[Library address]'),
 ('email','library@example.edu'),('phone','[Phone number]'),('hours','Mon-Fri 8:00 AM - 5:00 PM'),
 ('currency',CHAR(226,130,177 USING utf8mb4)),('repeat_step','25'),('repeat_cap','100');
INSERT INTO SS_faqs(question,answer,sort_order) VALUES
 ('How do I report a damaged book?','Log in, open Report Damage, choose the book, describe the damage, and attach photos. A librarian reviews it, confirms the exact copy, and decides how severe it is.',1),
 ('How do I request a book the library does not have?','Log in, open Request a Book, and fill in the title, author, and your reason.',2),
 ('How can I check the status of my report or request?','Use Track Ticket with your ticket number, or log in and open My Tickets.',3),
 ('Will I be charged for damage I report?','Reporting damage is free. A librarian reviews every report first. Only after that review can a charge appear on your ticket, and only if the damage happened while the book was in your care.',4),
 ('How are damage fees calculated?','Fee = base fee for the type of damage x severity multiplier, plus a percentage for repeat offenses. Lost or unrecoverable books are charged the replacement cost plus a processing fee. See the Fees and Penalties page for the full schedule. The librarian does the computation after reviewing the report.',5),
 ('Can I discuss a ticket or a charge with the library?','Yes. Every ticket has a discussion thread. Open the ticket and post a message; librarians and admins reply there and you are notified.',6),
 ('Do I need an account?','Yes. ShelfSense is for students and faculty of World Citi Colleges, so every page except login, registration, and the policies needs an account.',7);
INSERT INTO SS_announcements(title,body) VALUES ('Welcome to ShelfSense','Report damaged books and request new titles online. Track every ticket from submission to resolution.');
-- Demo accounts, password for all: ShelfSense123!  (change after first login)
INSERT INTO SS_users(school_id,first_name,last_name,email,password_hash,role,department_id) VALUES
 ('ADMIN-001','System','Admin','admin@shelfsense.local','$2y$10$PUPFpAEHMUJ.MwiSEv3vBOzjRKHI6LeyDjRGNZTNu02lhZzZFR7Nu','admin',4),
 ('LIB-001','Lia','Librarian','librarian@shelfsense.local','$2y$10$PUPFpAEHMUJ.MwiSEv3vBOzjRKHI6LeyDjRGNZTNu02lhZzZFR7Nu','librarian',4),
 ('2026-0001','Sam','Student','student@shelfsense.local','$2y$10$PUPFpAEHMUJ.MwiSEv3vBOzjRKHI6LeyDjRGNZTNu02lhZzZFR7Nu','student',1),
 ('FAC-0001','Fiona','Faculty','faculty@shelfsense.local','$2y$10$PUPFpAEHMUJ.MwiSEv3vBOzjRKHI6LeyDjRGNZTNu02lhZzZFR7Nu','faculty',1);
INSERT INTO SS_books(isbn,title,author,publisher,edition,pub_year,category_id,description,price) VALUES
 ('9780262046305','Introduction to Algorithms','Cormen, Leiserson, Rivest, Stein','MIT Press','4th',2022,1,'Standard algorithms textbook.',3500.00),
 ('9780134685991','Effective Java','Joshua Bloch','Addison-Wesley','3rd',2018,1,'Java best practices.',2200.00),
 ('9780071809078','Fundamentals of Database Systems','Elmasri, Navathe','Pearson','7th',2016,1,'Database textbook.',3000.00);
INSERT INTO SS_book_copies(book_id,accession_no,shelf_location_id) VALUES (1,'ACC-000001',4),(1,'ACC-000002',4),(2,'ACC-000003',4),(3,'ACC-000004',4);
