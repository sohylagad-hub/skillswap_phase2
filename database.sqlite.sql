-- =====================================================================
-- SkillSwap - SQLite database (same tables and same demo data)
-- ---------------------------------------------------------------------
-- This file is only used when DB_DRIVER = 'sqlite' in includes/config.php.
-- The PHP code creates database/skillswap.sqlite from this script on the
-- first visit, so there is nothing to import by hand.
-- ---------------------------------------------------------------------
-- Differences from database.sql (MySQL) are only the column types that
-- SQLite does not have: AUTOINCREMENT instead of AUTO_INCREMENT, and
-- CHECK (...) instead of ENUM (...).
-- =====================================================================

DROP TABLE IF EXISTS requests;
DROP TABLE IF EXISTS resources;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  name          VARCHAR(60)  NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  major         VARCHAR(60)  NOT NULL DEFAULT '',
  year          VARCHAR(20)  NOT NULL DEFAULT '',
  bio           VARCHAR(300) NOT NULL DEFAULT '',
  experience    VARCHAR(600) NOT NULL DEFAULT '',
  teaching_pref TEXT NOT NULL DEFAULT 'both'
                CHECK (teaching_pref IN ('one-on-one', 'resources', 'both')),
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE skills (
  id      INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  name    VARCHAR(40) NOT NULL,
  kind    TEXT NOT NULL CHECK (kind IN ('teach', 'learn')),
  UNIQUE (user_id, name, kind)
);

CREATE INDEX idx_skills_kind ON skills (kind);

CREATE TABLE resources (
  id      INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  type    TEXT NOT NULL CHECK (type IN ('course', 'website', 'video', 'book', 'notes')),
  title   VARCHAR(80)  NOT NULL,
  url     VARCHAR(300) NOT NULL DEFAULT ''
);

CREATE INDEX idx_resources_user ON resources (user_id);

CREATE TABLE requests (
  id              INTEGER PRIMARY KEY AUTOINCREMENT,
  from_id         INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  to_id           INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  offered_skill   VARCHAR(40)  NOT NULL,
  requested_skill VARCHAR(40)  NOT NULL,
  message         VARCHAR(300) NOT NULL DEFAULT '',
  status          TEXT NOT NULL DEFAULT 'pending'
                  CHECK (status IN ('pending', 'accepted', 'rejected')),
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at      DATETIME NULL DEFAULT NULL
);

CREATE INDEX idx_requests_to ON requests (to_id, status);
CREATE INDEX idx_requests_from ON requests (from_id);

INSERT INTO users (id, name, email, password_hash, major, year, bio, experience, teaching_pref, created_at) VALUES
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

INSERT INTO skills (user_id, name, kind) VALUES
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

INSERT INTO resources (user_id, type, title, url) VALUES
(1, 'video', 'Photoshop for Beginners (playlist)', 'https://www.youtube.com/'),
(1, 'notes', 'My layer-masking cheat sheet', ''),
(2, 'website', 'cppreference', 'https://en.cppreference.com/'),
(2, 'book', 'Programming: Principles and Practice Using C++', ''),
(3, 'course', 'Public Speaking course notes', 'https://www.coursera.org/'),
(4, 'website', 'Python official tutorial', 'https://docs.python.org/3/tutorial/'),
(5, 'video', 'Premiere Pro basics', 'https://www.youtube.com/'),
(6, 'website', 'MDN Web Docs', 'https://developer.mozilla.org/');

INSERT INTO requests (from_id, to_id, offered_skill, requested_skill, message, status, created_at) VALUES
(2, 1, 'C++', 'Photoshop', 'Hi Sara! I can help you with C++ if you teach me Photoshop basics.', 'pending', '2026-12-20 18:30:00');
