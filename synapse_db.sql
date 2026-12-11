-- ============================================================
-- filename: synapse_db.sql
-- authors: Synapse group (Amani Aly, Abdullah Maithalouni, Youssof Hussein, Abrar Salahuddin)
-- description: Creates the whole synapse_db database for the Part 2 website, with its data.
--              Tables: languages, about, users, jobs, job_list_items and eoi.
--              Every table is in third normal form (3NF):
--              1NF: every field holds one value (no lists inside a field)
--              2NF: every table has a single-column primary key, so nothing depends on part of a key
--              3NF: no field depends on another non-key field (e.g. a language name is stored once,
--                   in the languages table, instead of next to every quote)
-- how to use: phpMyAdmin > Import > choose this file > Go.
--             It can be imported again at any time: the old synapse_db database is deleted and
--             rebuilt from scratch, so no old tables or data are left behind.
-- ============================================================

SET NAMES utf8mb4;

-- Start from a clean database every time this file is imported
DROP DATABASE IF EXISTS synapse_db;
CREATE DATABASE synapse_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE synapse_db;

-- ------------------------------------------------------------
-- languages: each language code and its name, stored once (Abdullah)
-- In the old about table the language name depended on lang_code, not on the member,
-- which broke 3NF. It now lives here and about only keeps lang_code.
-- ------------------------------------------------------------
CREATE TABLE languages (
  lang_code     VARCHAR(5)  NOT NULL PRIMARY KEY,
  language_name VARCHAR(20) NOT NULL
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO languages (lang_code, language_name) VALUES
('ar', 'Arabic'),
('ur', 'Urdu');

-- ------------------------------------------------------------
-- about: member contributions and quotes shown on about.php (Abdullah)
-- ------------------------------------------------------------
CREATE TABLE about (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  member_name        VARCHAR(50) NOT NULL,
  student_id         VARCHAR(10) NOT NULL UNIQUE,
  part1_contribution TEXT NOT NULL,
  part2_contribution TEXT NOT NULL,
  lang_code          VARCHAR(5)  NOT NULL,
  quote              TEXT NOT NULL,
  translation        TEXT NOT NULL,
  FOREIGN KEY (lang_code) REFERENCES languages (lang_code)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO about (member_name, student_id, part1_contribution, part2_contribution, lang_code, quote, translation) VALUES
('Amani Aly', '106212283',
 'Group Leader. Developed the Apply page, proposed the overall website design concept, created and assigned Jira tasks, monitored team progress, and reviewed everyone''s work to ensure project requirements were met. Also contributed to the CSS styling.',
 'Built apply.php and process_eoi.php with server-side validation and the application confirmation. Created the eoi table and the code that inserts application records. Worked with Abdullah and Youssof on the innovation features: the Tawk.to live chat and the Instagram link. Tested every page and feature of the website to make sure everything worked correctly.',
 'ar', 'ارفع صوتك، قف بثبات، واترك أثراً.', 'Be loud, stand tall, leave a mark.'),
('Abdullah Maithalouni', '106194323',
 'Communication Representative. Developed the About page, contributed significantly to the website''s CSS design and styling, and reviewed other pages to maintain consistency. Also supported communication between team members.',
 'Built the PHP include files, settings.php, about.php, login.php and logout.php. Created the about and users tables, loaded member contributions from the database and implemented secure login verification. Also built the Manage Jobs page (manage_jobs.php) and the jobs admin role, so new jobs can be added, edited, closed and deleted without changing any code. Added the innovation features, the Tawk.to live chat and the Instagram link, working on them with Amani and Youssof.',
 'ar', 'تخشى الطبقة الحاكمة التعليم لأنه يجعل الطاعة مستحيلة.', 'The ruling class fears education because it makes obedience impossible.'),
('Youssof Hussein', '106214603',
 'Group Coordinator. Developed the Jobs page and inclusion statement, created the GitHub repository and Jira project, coordinated group activities, and contributed to the CSS styling.',
 'Built jobs.php, search.php and manage.php for listing, filtering and sorting. Created the jobs table and wrote the SQL search, filtering and sorting queries. Worked with Amani and Abdullah on the innovation features: the Tawk.to live chat and the Instagram link.',
 'ar', 'ليس عليك أن ترى السلم كله، فقط خذ الخطوة الأولى.', 'You don''t have to see the whole staircase, just take the first step.'),
('Abrar Salahuddin', '106716811',
 'General Secretary. Developed the Home page and job search feature, designed the company logo, recorded meeting discussions and decisions, maintained meeting notes, and contributed to the CSS styling.',
 'Built index.php, update_eoi.php and delete_eoi.php. Loaded job information on the homepage from the database and wrote the queries to update EOI status and delete EOI records.',
 'ur', 'جو لوگ کوشش کرتے رہتے ہیں وہ کبھی واقعی ہارتے نہیں۔', 'Those who keep trying are never truly defeated.');

-- ------------------------------------------------------------
-- users: manager accounts for login.php (Abdullah)
-- Passwords are stored as a hash (made with PHP password_hash), never as plain text.
-- Marker access: username admin, password admin
-- ------------------------------------------------------------
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('hr', 'jobs') NOT NULL DEFAULT 'hr'
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO users (username, password_hash, role) VALUES
('admin', '$2y$10$thVR0dTrwTFre4fc2DUtWOVcKPGyhMrOcGeN3j8o2s8tljCQx8/q.', 'hr'),
('jobs', '$2y$10$FYEZ6TPE5exchXq4/fG64OH0mypgHovG8cFuFZH7.dQ9bH6aOnF1u', 'jobs');

-- ------------------------------------------------------------
-- jobs: every single-value detail from the Part 1 jobs page (Youssof)
-- ------------------------------------------------------------
CREATE TABLE jobs (
  job_ref      VARCHAR(5)   NOT NULL PRIMARY KEY,
  title        VARCHAR(100) NOT NULL,
  description  TEXT NOT NULL,
  salary_min   INT NOT NULL,
  salary_max   INT NOT NULL,
  reports_to   VARCHAR(100) NOT NULL,
  location     VARCHAR(100) NOT NULL,
  employment   VARCHAR(30)  NOT NULL,
  closing_date DATE NOT NULL,
  status       ENUM('Open', 'Limited spaces', 'Closed') NOT NULL DEFAULT 'Open'
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO jobs (job_ref, title, description, salary_min, salary_max, reports_to, location, employment, closing_date) VALUES
('FE001', 'Front-End Web Developer',
 'Develop responsive and accessible pages for patient booking and healthcare information platforms.',
 85000, 100000, 'Head of Digital Engineering', 'Melbourne VIC (hybrid)', 'Full-time', '2027-02-02'),
('UX002', 'UX Designer – Patient Experience',
 'Design accessible experiences for patients booking appointments and accessing health information.',
 90000, 105000, 'Design Lead, Patient Platforms', 'Melbourne VIC (hybrid)', 'Full-time', '2027-02-02'),
('DA003', 'Health Data Analyst',
 'Turn booking and website data into clear reports that help our team improve healthcare services for patients.',
 80000, 95000, 'Head of Data and Insights', 'Melbourne VIC (hybrid)', 'Part-time', '2027-02-02');

-- ------------------------------------------------------------
-- job_list_items: the list parts of each job, one item per row (Youssof)
-- Storing a whole list in one field broke 1NF, so each responsibility and requirement
-- is its own row. list_type says which list it belongs to; item_id keeps the order.
-- ------------------------------------------------------------
CREATE TABLE job_list_items (
  item_id   INT AUTO_INCREMENT PRIMARY KEY,
  job_ref   VARCHAR(5) NOT NULL,
  list_type ENUM('responsibility', 'essential', 'preferable') NOT NULL,
  item_text VARCHAR(255) NOT NULL,
  FOREIGN KEY (job_ref) REFERENCES jobs (job_ref) ON UPDATE CASCADE ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO job_list_items (job_ref, list_type, item_text) VALUES
('FE001', 'responsibility', 'Build responsive web pages.'),
('FE001', 'responsibility', 'Test keyboard and screen-reader accessibility.'),
('FE001', 'responsibility', 'Validate HTML and CSS.'),
('FE001', 'responsibility', 'Follow secure coding practices.'),
('FE001', 'essential',      'Strong HTML5 and CSS3 knowledge.'),
('FE001', 'essential',      'Understanding of web accessibility.'),
('FE001', 'essential',      'Experience with Git and GitHub.'),
('FE001', 'preferable',     'Healthcare technology experience.'),
('FE001', 'preferable',     'Familiarity with Jira and Agile.'),
('UX002', 'responsibility', 'Research patient needs.'),
('UX002', 'responsibility', 'Create wireframes and prototypes.'),
('UX002', 'responsibility', 'Conduct usability testing.'),
('UX002', 'responsibility', 'Check colour contrast and readability.'),
('UX002', 'essential',      'Experience with Figma.'),
('UX002', 'essential',      'Understanding of accessibility guidelines.'),
('UX002', 'essential',      'Experience with user research.'),
('UX002', 'preferable',     'Healthcare design experience.'),
('UX002', 'preferable',     'Experience working with Agile teams.'),
('DA003', 'responsibility', 'Build reports that track patient bookings and website use.'),
('DA003', 'responsibility', 'Clean and check data from our web platforms.'),
('DA003', 'responsibility', 'Write SQL queries to answer questions from the team.'),
('DA003', 'responsibility', 'Keep patient data private and secure.'),
('DA003', 'essential',      'Strong SQL and MySQL skills.'),
('DA003', 'essential',      'Experience with Excel or Power BI.'),
('DA003', 'essential',      'Understanding of health data privacy rules.'),
('DA003', 'essential',      'Understanding of accessible reports and dashboards.'),
('DA003', 'preferable',     'Experience with healthcare data.'),
('DA003', 'preferable',     'Basic Python skills.');

-- ------------------------------------------------------------
-- eoi: job applications saved by process_eoi.php (Amani)
-- One field for every input on apply.php, plus status (New, Current, Final), default New.
-- Each skill checkbox has its own yes/no column (1 = ticked), so no field holds a list (1NF).
-- job_ref must match a job in the jobs table (foreign key).
-- ------------------------------------------------------------
CREATE TABLE eoi (
  EOInumber    INT AUTO_INCREMENT PRIMARY KEY,
  job_ref      VARCHAR(5)   NOT NULL,
  first_name   VARCHAR(20)  NOT NULL,
  last_name    VARCHAR(20)  NOT NULL,
  dob          DATE         NOT NULL,
  gender       ENUM('Male', 'Female') NOT NULL,
  street       VARCHAR(40)  NOT NULL,
  suburb       VARCHAR(40)  NOT NULL,
  state        VARCHAR(3)   NOT NULL,
  postcode     CHAR(4)      NOT NULL,
  email        VARCHAR(100) NOT NULL,
  phone        VARCHAR(12)  NOT NULL,
  skill_html5          TINYINT(1) NOT NULL DEFAULT 0,
  skill_css3           TINYINT(1) NOT NULL DEFAULT 0,
  skill_accessibility  TINYINT(1) NOT NULL DEFAULT 0,
  skill_healthcare     TINYINT(1) NOT NULL DEFAULT 0,
  skill_uiux           TINYINT(1) NOT NULL DEFAULT 0,
  other_skills TEXT,
  status       ENUM('New', 'Current', 'Final') NOT NULL DEFAULT 'New',
  FOREIGN KEY (job_ref) REFERENCES jobs (job_ref) ON UPDATE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Sample applications so the manage page has data to list, filter, sort, update and delete
INSERT INTO eoi (job_ref, first_name, last_name, dob, gender, street, suburb, state, postcode, email, phone,
                 skill_html5, skill_css3, skill_accessibility, skill_healthcare, skill_uiux, other_skills, status) VALUES
('FE001', 'Amani',    'Aly',             '2006-05-01', 'Female', '12 Swanston St',     'Melbourne', 'VIC', '3000', 'amani.aly@example.com',          '0412345678', 1, 1, 1, 0, 0, 'JavaScript basics', 'New'),
('UX002', 'Yousef',   'Mohamed Hussein', '2005-09-15', 'Male',   '5 George St',        'Sydney',    'NSW', '2000', 'yousef.hussein@example.com',     '0498765432', 0, 0, 1, 0, 1, '', 'Current'),
('DA003', 'Abrar',    'Salahuddin',      '2006-02-20', 'Male',   '8 Queen St',         'Brisbane',  'QLD', '4000', 'abrar.salahuddin@example.com',   '0433221100', 0, 0, 0, 1, 0, 'SQL and Excel', 'Final'),
('FE001', 'Abdullah', 'Maithalouni',     '2005-11-03', 'Male',   '22 King William St', 'Adelaide',  'SA',  '5000', 'abdullah.maithalouni@example.com', '0455667788', 1, 1, 0, 1, 0, 'Figma prototyping', 'New');
