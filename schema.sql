CREATE TABLE IF NOT EXISTS users (
 id INTEGER PRIMARY KEY,
 role TEXT NOT NULL UNIQUE CHECK (role IN ('founder','technical')),
 name TEXT NOT NULL,
 email TEXT NOT NULL COLLATE NOCASE UNIQUE,
 password TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS records (
 id INTEGER PRIMARY KEY,
 module TEXT NOT NULL,
 title TEXT NOT NULL,
 payload TEXT NOT NULL CHECK (json_valid(payload)),
 version INTEGER NOT NULL DEFAULT 1,
 created TEXT NOT NULL,
 updated TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS records_module ON records(module,id);
CREATE TABLE IF NOT EXISTS audit (
 id INTEGER PRIMARY KEY,
 user_id INTEGER REFERENCES users(id),
 action TEXT NOT NULL,
 module TEXT NOT NULL,
 record_id INTEGER NOT NULL,
 timestamp TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS login_attempts (
 origin TEXT PRIMARY KEY,
 failures INTEGER NOT NULL,
 since INTEGER NOT NULL
);
