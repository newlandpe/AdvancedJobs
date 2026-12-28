-- #!sqlite
-- #{ jobs
-- #  { init
CREATE TABLE IF NOT EXISTS job_progress (
    player TEXT NOT NULL,
    job TEXT NOT NULL,
    active INTEGER NOT NULL DEFAULT 0,
    level INTEGER NOT NULL DEFAULT 0,
    experience INTEGER NOT NULL DEFAULT 0,
    earned REAL NOT NULL DEFAULT 0,
    blocked_until INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (player, job)
);
-- #  }
-- #  { load_player
-- #    :player string
SELECT job, active, level, experience, earned, blocked_until
FROM job_progress
WHERE player = :player;
-- #  }
-- #  { load_all
SELECT player, job, active, level, experience, earned, blocked_until
FROM job_progress;
-- #  }
-- #  { save
-- #    :player string
-- #    :job string
-- #    :active int
-- #    :level int
-- #    :experience int
-- #    :earned float
-- #    :blocked_until int
INSERT OR REPLACE INTO job_progress (player, job, active, level, experience, earned, blocked_until)
VALUES (:player, :job, :active, :level, :experience, :earned, :blocked_until);
-- #  }
-- #  { clear
DELETE FROM job_progress;
-- #  }
-- #  { delete
-- #    :player string
-- #    :job string
DELETE FROM job_progress
WHERE player = :player AND job = :job;
-- #  }
-- #}
