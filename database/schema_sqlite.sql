-- =============================================================================
-- FST Digital Repository - SQLite Schema & Seed Data
-- =============================================================================

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  full_name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE,
  nim_nidn TEXT DEFAULT NULL,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('admin', 'user')),
  is_active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS study_programs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT NOT NULL UNIQUE,
  name_id TEXT NOT NULL,
  name_en TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS documents (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  study_program_id INTEGER NOT NULL,
  title TEXT NOT NULL,
  author TEXT NOT NULL,
  publication_year INTEGER NOT NULL,
  category TEXT NOT NULL CHECK (category IN ('Jurnal', 'Skripsi', 'Penelitian', 'Artikel', 'Laporan')),
  keywords TEXT NOT NULL,
  abstract TEXT NOT NULL,
  file_name TEXT NOT NULL,
  original_file_name TEXT NOT NULL,
  file_size INTEGER NOT NULL DEFAULT 0,
  view_count INTEGER NOT NULL DEFAULT 0,
  download_count INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (study_program_id) REFERENCES study_programs(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS bookmarks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  document_id INTEGER NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
  UNIQUE (user_id, document_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ratings_comments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  document_id INTEGER NOT NULL,
  rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
  UNIQUE (user_id, document_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reading_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  document_id INTEGER NOT NULL,
  action_type TEXT NOT NULL DEFAULT 'view' CHECK (action_type IN ('view', 'preview', 'download')),
  access_count INTEGER NOT NULL DEFAULT 1,
  last_accessed_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
  UNIQUE (user_id, document_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
);

INSERT OR IGNORE INTO users (id, full_name, email, nim_nidn, password_hash, role, is_active, created_at) VALUES
(1, 'Administrator FST', 'admin@fst.ac.id', 'ADM-001', '$2y$10$97sIKCpqcSMbtRvoJKlLXuc4lykZuDQjiQ8qEpPb7PN1n.9Q1NVRm', 'admin', 1, '2026-10-01 08:00:00'),
(2, 'Raka Pratama', 'mahasiswa@fst.ac.id', '2023101001', '$2y$10$JrbiRDScHQrWGJejx6zrFuanVfkvvjqdC9TK1kt7B16gGinKlSH.a', 'user', 1, '2026-10-02 09:30:00'),
(3, 'Dr. Nadia Kusuma, M.Kom.', 'dosen@fst.ac.id', '198805122015042001', '$2y$10$JrbiRDScHQrWGJejx6zrFuanVfkvvjqdC9TK1kt7B16gGinKlSH.a', 'user', 1, '2026-10-03 10:15:00');

INSERT OR IGNORE INTO study_programs (id, code, name_id, name_en) VALUES
(1, 'TI', 'Teknik Informatika', 'Informatics Engineering'),
(2, 'SI', 'Sistem Informasi', 'Information Systems'),
(3, 'MAT', 'Matematika', 'Mathematics'),
(4, 'BIO', 'Biologi', 'Biology'),
(5, 'FIS', 'Fisika', 'Physics'),
(6, 'KIM', 'Kimia', 'Chemistry'),
(7, 'STAT', 'Statistika', 'Statistics'),
(8, 'SD', 'Sains Data', 'Data Science');
