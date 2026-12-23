-- =====================================================================
-- SkillSwap - MySQL database (Phase 2)
-- Course: Network and Web Programming (CNC111) - E-JUST
-- ---------------------------------------------------------------------
-- How to use it:
--   1. Start Apache and MySQL in XAMPP.
--   2. Open http://localhost/phpmyadmin
--   3. Click "Import", choose this file, press "Go".
--
-- The script creates the database "skillswap", the four tables and the
-- six demo students. All demo accounts use the password: Demo@1234
-- (stored as a bcrypt hash, never as plain text).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `skillswap`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `skillswap`;

-- Children first, so the script can be imported twice without errors.
DROP TABLE IF EXISTS `requests`;
DROP TABLE IF EXISTS `resources`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `users`;

-- ---------------------------------------------------------------------
-- 1. Users: one row per student account
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(60)  NOT NULL,
  `email`         VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `major`         VARCHAR(60)  NOT NULL DEFAULT '',
  `year`          VARCHAR(20)  NOT NULL DEFAULT '',
  `bio`           VARCHAR(300) NOT NULL DEFAULT '',
  `experience`    VARCHAR(600) NOT NULL DEFAULT '',
  `teaching_pref` ENUM('one-on-one','resources','both') NOT NULL DEFAULT 'both',
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Skills: one row per skill, `kind` says can-teach or want-to-learn
-- ---------------------------------------------------------------------
CREATE TABLE `skills` (
  `id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `name`    VARCHAR(40)  NOT NULL,
  `kind`    ENUM('teach','learn') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_skills_user_name_kind` (`user_id`, `name`, `kind`),
  KEY `idx_skills_kind` (`kind`),
  CONSTRAINT `fk_skills_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Resources: learning material shared on a profile
-- ---------------------------------------------------------------------
CREATE TABLE `resources` (
  `id`      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type`    ENUM('course','website','video','book','notes') NOT NULL,
  `title`   VARCHAR(80)  NOT NULL,
  `url`     VARCHAR(300) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_resources_user` (`user_id`),
  CONSTRAINT `fk_resources_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Requests: an exchange request from one student to another
-- ---------------------------------------------------------------------
CREATE TABLE `requests` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `from_id`         INT UNSIGNED NOT NULL,
  `to_id`           INT UNSIGNED NOT NULL,
  `offered_skill`   VARCHAR(40)  NOT NULL,
  `requested_skill` VARCHAR(40)  NOT NULL,
  `message`         VARCHAR(300) NOT NULL DEFAULT '',
  `status`          ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  `created_at`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `decided_at`      DATETIME     NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_requests_to` (`to_id`, `status`),
  KEY `idx_requests_from` (`from_id`),
  CONSTRAINT `fk_requests_from` FOREIGN KEY (`from_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_requests_to`   FOREIGN KEY (`to_id`)   REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Demo data - the same six students as Phase 1
--    Password for every account: Demo@1234
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `major`, `year`, `bio`, `experience`, `teaching_pref`, `created_at`) VALUES
(1, 'Sara Ali', 'sara@ejust.edu.eg', '$2y$10$JFAghyURWJczWqU4u/jwbuf3CPSDdSfYV0Zot4RDGMbhA1mO1vrb2', 'Computer Science', '2',
 'Design lover who wants to start coding.',
 'Three years of freelance poster and social-media design. Learned Photoshop from YouTube tutorials and practice projects.',
 'both', '2026-11-19 09:00:00'),
(2, 'Ahmed Hassan', 'ahmed@ejust.edu.eg', '$2y$10$JFAghyURWJczWqU4u/jwbuf3CPSDdSfYV0Zot4RDGMbhA1mO1vrb2', 'Computer Engineering', '3',
 'Competitive programmer who needs better visuals for his projects.',
 'Solved 400+ problems on online judges and tutored first-year students in C++.',
 'one-on-one', '2026-11-19 09:05:00'),
(3, 'Mona Tarek', 'mona@ejust.edu.eg', '$2y$10$JFAghyURWJczWqU4u/jwbuf3CPSDdSfYV0Zot4RDGMbhA1mO1vrb2', 'Business', '4',
 'Presentation coach for the university debate club.',
 'IELTS 8.0 and two years of presenting at student conferences.',
 'both', '2026-11-19 09:10:00'),
(4, 'Omar Khaled', 'omar@ejust.edu.eg', '$2y$10$JFAghyURWJczWqU4u/jwbuf3CPSDdSfYV0Zot4RDGMbhA1mO1vrb2', 'Data Science', '3',
 'Loves data and automation.',
 'Built dashboards for a student NGO and completed a data-analysis internship.',
 'resources', '2026-11-19 09:15:00'),
(5, 'Laila Mahmoud', 'laila@ejust.edu.eg', '$2y$10$JFAghyURWJczWqU4u/jwbuf3CPSDdSfYV0Zot4RDGMbhA1mO1vrb2', 'Media', '2',
 'Video editor and calligraphy hobbyist.',
 'Edited the university orientation video and teaches calligraphy workshops.',
 'both', '2026-11-19 09:20:00'),
(6, 'Youssef Adel', 'youssef@ejust.edu.eg', '$2y$10$JFAghyURWJczWqU4u/jwbuf3CPSDdSfYV0Zot4RDGMbhA1mO1vrb2', 'Computer Science', '4',
 'Front-end developer.',
 'Built websites for three student clubs; mentor in the web development club.',
 'one-on-one', '2026-11-19 09:25:00');

-- Skills: kind = 'teach' for "I can teach", 'learn' for "I want to learn"
INSERT INTO `skills` (`user_id`, `name`, `kind`) VALUES
(1, 'Photoshop', 'teach'),
(1, 'Graphic Design', 'teach'),
(1, 'C++', 'learn'),
(1, 'Python', 'learn'),
(2, 'C++', 'teach'),
(2, 'Data Structures', 'teach'),
(2, 'Photoshop', 'learn'),
(2, 'English', 'learn'),
(3, 'English', 'teach'),
(3, 'Presentation Skills', 'teach'),
(3, 'Python', 'learn'),
(3, 'Excel', 'learn'),
(4, 'Python', 'teach'),
(4, 'Excel', 'teach'),
(4, 'Presentation Skills', 'learn'),
(4, 'Graphic Design', 'learn'),
(5, 'Video Editing', 'teach'),
(5, 'Arabic Calligraphy', 'teach'),
(5, 'C++', 'learn'),
(5, 'English', 'learn'),
(6, 'JavaScript', 'teach'),
(6, 'HTML & CSS', 'teach'),
(6, 'Video Editing', 'learn'),
(6, 'Photoshop', 'learn');

-- Shared learning resources
INSERT INTO `resources` (`user_id`, `type`, `title`, `url`) VALUES
(1, 'video', 'Photoshop for Beginners (playlist)', 'https://www.youtube.com/'),
(1, 'notes', 'My layer-masking cheat sheet', ''),
(2, 'website', 'cppreference', 'https://en.cppreference.com/'),
(2, 'book', 'Programming: Principles and Practice Using C++', ''),
(3, 'course', 'Public Speaking course notes', 'https://www.coursera.org/'),
(4, 'website', 'Python official tutorial', 'https://docs.python.org/3/tutorial/'),
(5, 'video', 'Premiere Pro basics', 'https://www.youtube.com/'),
(6, 'website', 'MDN Web Docs', 'https://developer.mozilla.org/');

-- One request already waiting, so the requests page is not empty on the first login
INSERT INTO `requests` (`from_id`, `to_id`, `offered_skill`, `requested_skill`, `message`, `status`, `created_at`) VALUES
(2, 1, 'C++', 'Photoshop', 'Hi Sara! I can help you with C++ if you teach me Photoshop basics.', 'pending', '2026-12-20 18:30:00');
