ALTER TABLE actions MODIFY `log` INT NOT NULL DEFAULT 1;

UPDATE actions SET `log` = 1 WHERE `log` <> 1 OR `log` IS NULL;
