-- #!mysql
-- #{ jobs
-- #  { init
CREATE TABLE IF NOT EXISTS job_progress (
    player VARCHAR(32) NOT NULL,
    job VARCHAR(64) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 0,
    level INT NOT NULL DEFAULT 0,
    experience INT NOT NULL DEFAULT 0,
    earned DOUBLE NOT NULL DEFAULT 0,
    blocked_until BIGINT NOT NULL DEFAULT 0,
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
INSERT INTO job_progress (player, job, active, level, experience, earned, blocked_until)
VALUES (:player, :job, :active, :level, :experience, :earned, :blocked_until)
ON DUPLICATE KEY UPDATE
    active = VALUES(active),
    level = VALUES(level),
    experience = VALUES(experience),
    earned = VALUES(earned),
    blocked_until = VALUES(blocked_until);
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
