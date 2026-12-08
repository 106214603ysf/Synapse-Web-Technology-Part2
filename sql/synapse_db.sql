-- Combined database setup script for Synapse Digital Health
-- Combines sql/about.sql, sql/jobs.sql, and sql/eoi.sql into a single database (synapse_db).

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `synapse_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `synapse_db`;

-- --------------------------------------------------------
-- Table: about
-- --------------------------------------------------------

CREATE TABLE `about` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_name` varchar(50) NOT NULL,
  `student_id` varchar(10) NOT NULL,
  `part1_contribution` text NOT NULL,
  `part2_contribution` text NOT NULL,
  `quote_language` varchar(20) NOT NULL,
  `lang_code` varchar(5) NOT NULL,
  `quote` text NOT NULL,
  `translation` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `about` (`member_name`, `student_id`, `part1_contribution`, `part2_contribution`, `quote_language`, `lang_code`, `quote`, `translation`) VALUES
('Amani Aly', '106212283',
 'Group Leader. Developed the Apply page, proposed the overall website design concept, created and assigned Jira tasks, monitored team progress, and reviewed everyone''s work to ensure project requirements were met. Also contributed to the CSS styling.',
 'Built apply.php and process_eoi.php with server-side validation and the application confirmation. Created the eoi table and the code that inserts application records.',
 'Arabic', 'ar', 'ارفع صوتك، قف بثبات، واترك أثراً.', 'Be loud, stand tall, leave a mark.'),
('Abdullah Maithalouni', '106194323',
 'Communication Representative. Developed the About page, contributed significantly to the website''s CSS design and styling, and reviewed other pages to maintain consistency. Also supported communication between team members.',
 'Built the PHP include files, settings.php, about.php, login.php and logout.php. Created the about and users tables, loaded member contributions from the database and implemented secure login verification.',
 'Arabic', 'ar', 'تخشى الطبقة الحاكمة التعليم لأنه يجعل الطاعة مستحيلة.', 'The ruling class fears education because it makes obedience impossible.'),
('Youssof Hussein', '106214603',
 'Group Coordinator. Developed the Jobs page and inclusion statement, created the GitHub repository and Jira project, coordinated group activities, and contributed to the CSS styling.',
 'Built jobs.php, search.php and manage.php for listing, filtering and sorting. Created the jobs table and wrote the SQL search, filtering and sorting queries.',
 'Arabic', 'ar', 'ليس عليك أن ترى السلم كله، فقط خذ الخطوة الأولى.', 'You don''t have to see the whole staircase, just take the first step.'),
('Abrar Salahuddin', '106716811',
 'General Secretary. Developed the Home page and job search feature, designed the company logo, recorded meeting discussions and decisions, maintained meeting notes, and contributed to the CSS styling.',
 'Built index.php, update_eoi.php and delete_eoi.php. Loaded job information on the homepage from the database and wrote the queries to update EOI status and delete EOI records.',
 'Urdu', 'ur', 'جو لوگ کوشش کرتے رہتے ہیں وہ کبھی واقعی ہارتے نہیں۔', 'Those who keep trying are never truly defeated.');

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password hash generated with password_hash() (AI assisted)
INSERT INTO `users` (`username`, `password_hash`) VALUES
('admin', '$2y$10$thVR0dTrwTFre4fc2DUtWOVcKPGyhMrOcGeN3j8o2s8tljCQx8/q.');

-- --------------------------------------------------------
-- Table: jobs
-- --------------------------------------------------------

CREATE TABLE `jobs` (
  `job_ref` varchar(10) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `salary_min` int(11) NOT NULL,
  `salary_max` int(11) NOT NULL,
  `reports_to` varchar(100) NOT NULL,
  `location` varchar(100) NOT NULL,
  `employment` varchar(30) NOT NULL,
  `responsibilities` text NOT NULL,
  `essential` text NOT NULL,
  `preferable` text NOT NULL,
  `closing_date` date NOT NULL,
  PRIMARY KEY (`job_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `jobs` (`job_ref`, `title`, `description`, `salary_min`, `salary_max`, `reports_to`, `location`, `employment`, `responsibilities`, `essential`, `preferable`, `closing_date`) VALUES
('FE001', 'Front-End Web Developer', 'Develop responsive and accessible pages for patient booking and healthcare information platforms.', 85000, 100000, 'Head of Digital Engineering', 'Melbourne VIC (hybrid)', 'Full-time', 'Build responsive web pages.\nTest keyboard and screen-reader accessibility.\nValidate HTML and CSS.\nFollow secure coding practices.', 'Strong HTML5 and CSS3 knowledge.\nUnderstanding of web accessibility.\nExperience with Git and GitHub.', 'Healthcare technology experience.\nFamiliarity with Jira and Agile.', '2026-11-30'),
('UX002', 'UX Designer – Patient Experience', 'Design accessible experiences for patients booking appointments and accessing health information.', 90000, 105000, 'Design Lead, Patient Platforms', 'Melbourne VIC (hybrid)', 'Full-time', 'Research patient needs.\nCreate wireframes and prototypes.\nConduct usability testing.\nCheck colour contrast and readability.', 'Experience with Figma.\nUnderstanding of accessibility guidelines.\nExperience with user research.', 'Healthcare design experience.\nExperience working with Agile teams.', '2026-11-30');

-- --------------------------------------------------------
-- Table: eoi
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `eoi` (
  `EOInumber` int(11) NOT NULL AUTO_INCREMENT,
  `job_ref` varchar(5) NOT NULL,
  `first_name` varchar(20) NOT NULL,
  `last_name` varchar(20) NOT NULL,
  `dob` date NOT NULL,
  `gender` varchar(20) NOT NULL,
  `street` varchar(40) NOT NULL,
  `suburb` varchar(40) NOT NULL,
  `state` varchar(3) NOT NULL,
  `postcode` char(4) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(12) NOT NULL,
  `skills` varchar(255) NOT NULL,
  `other_skills` text,
  `status` enum('New','Current','Final') NOT NULL DEFAULT 'New',
  PRIMARY KEY (`EOInumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
