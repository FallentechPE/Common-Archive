-- #!mysql
-- #{vp

-- # { init
CREATE TABLE IF NOT EXISTS votepoints
(
    name          VARCHAR(50) PRIMARY KEY,
    vp            INT
);
-- # }

-- # { select
-- #    :name string
SELECT vp FROM votepoints
WHERE name=:name;
-- # }

-- # { insert
-- #    :name string
-- #    :vp int
REPLACE INTO votepoints(name, vp) VALUES (:name, :vp);
-- # }

-- # { top
SELECT * FROM votepoints ORDER BY vp DESC
-- # }

-- # }

-- #{vplog

-- # { init
CREATE TABLE IF NOT EXISTS rankup_log
(
    id            INT PRIMARY KEY AUTO_INCREMENT,
    name          VARCHAR(50),
    oldrank       VARCHAR (50),
    newrank       VARCHAR (50),
    server        VARCHAR (50),
    vpused        INT,
    stamp         BIGINT
);
-- # }

-- # { insert
-- #    :name string
-- #    :oldrank string
-- #    :newrank string
-- #    :server string
-- #    :vpused int
INSERT INTO rankup_log(name, oldrank, newrank, server, vpused, stamp) VALUES (:name, :oldrank, :newrank, :server, :vpused, UNIX_TIMESTAMP());
-- # }

-- # { select
-- #    :name string
SELECT * FROM rankup_log
WHERE name=:name;
-- # }

-- # }


-- #{prestige

-- # { init
CREATE TABLE IF NOT EXISTS prestige
(
    name          VARCHAR(50) PRIMARY KEY,
    current       INT,
    total         INT
);
-- # }

-- # { select
-- #    :name string
SELECT current, total FROM prestige
WHERE name=:name;
-- # }

-- # { insert
-- #    :name string
-- #    :current int
-- #    :total int
REPLACE INTO prestige(name, current, total) VALUES (:name, :current, :total);
-- # }

-- # { top
SELECT * FROM prestige ORDER BY current DESC
-- # }

-- # }