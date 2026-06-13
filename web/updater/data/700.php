<?php

$auth = [
    'auth.maxlife' => 1440,
    'auth.maxlife.remember' => 10080,
    'auth.maxlife.steam' => 10080
];

foreach ($auth as $setting => $value) {
    $this->dbs->query("INSERT IGNORE INTO `:prefix_settings` (`setting`, `value`) VALUES (:setting, :value)");
    $this->dbs->bind(':setting', $setting);
    $this->dbs->bind(':value', $value);
    $this->dbs->execute();
}

// Native prepares cannot bind a character set identifier in CREATE TABLE.
$charset = DB_CHARSET;
if (!preg_match('/^[A-Za-z0-9_]+$/D', $charset)) {
    throw new \RuntimeException('Migration 700: invalid DB_CHARSET. Check config.php.');
}

$this->dbs->query(
    "CREATE TABLE IF NOT EXISTS `:prefix_login_tokens` (
        `jti` varchar(16) NOT NULL,
        `secret` varchar(64) NOT NULL,
        `lastAccessed` int(11) NOT NULL,
        PRIMARY KEY (`jti`),
        UNIQUE KEY `secret` (`secret`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset . ";"
);

return $this->dbs->execute();
