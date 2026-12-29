PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS members (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    created_at INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS stations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE,
    hourly_rate_fils INTEGER NOT NULL CHECK (hourly_rate_fils > 0)
);

CREATE TABLE IF NOT EXISTS sessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id INTEGER NOT NULL REFERENCES members(id),
    station_id INTEGER NOT NULL REFERENCES stations(id),
    started_at INTEGER NOT NULL,
    ended_at INTEGER,
    hourly_rate_fils INTEGER NOT NULL CHECK (hourly_rate_fils > 0),
    total_fils INTEGER CHECK (total_fils >= 0),
    CHECK ((ended_at IS NULL AND total_fils IS NULL) OR
           (ended_at >= started_at AND total_fils IS NOT NULL))
);

-- Prevent double bookings even if two requests arrive at the same time.
CREATE UNIQUE INDEX IF NOT EXISTS active_station
    ON sessions(station_id) WHERE ended_at IS NULL;
CREATE UNIQUE INDEX IF NOT EXISTS active_member
    ON sessions(member_id) WHERE ended_at IS NULL;
CREATE INDEX IF NOT EXISTS sessions_by_end ON sessions(ended_at);

INSERT OR IGNORE INTO stations(label, hourly_rate_fils) VALUES
    ('PC-01', 1500), ('PC-02', 1500), ('PC-03', 1500), ('PC-04', 1500),
    ('VIP-01', 2400), ('VIP-02', 2400);
