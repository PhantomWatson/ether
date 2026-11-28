<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Creates the tables that predate this app's migrations, so that the schema can be built from an empty database.
 * Tables that already exist are left untouched.
 *
 * The columns are those that later migrations expect to modify, plus those that no later migration creates.
 *
 * There is intentionally no down() method, so that rolling back can never drop tables full of data.
 */
class CreateLegacyTables extends BaseMigration
{
    private const TABLES = [
        'comments' => <<<'SQL'
            `id` int NOT NULL AUTO_INCREMENT,
            `thought_id` int NOT NULL DEFAULT 0,
            `user_id` int NOT NULL DEFAULT 0,
            `color` varchar(6) NOT NULL DEFAULT '',
            `comment` text NOT NULL,
            `time` int NOT NULL DEFAULT 0,
            `parsedTextCache` text NOT NULL,
            `cacheTimestamp` int NOT NULL DEFAULT 0,
            `created` datetime DEFAULT NULL,
            `modified` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
            SQL,
        'messages' => <<<'SQL'
            `id` int NOT NULL AUTO_INCREMENT,
            `recipient` varchar(6) NOT NULL DEFAULT '',
            `recipient_id` int DEFAULT NULL,
            `availableToRecipient` int NOT NULL DEFAULT 1,
            `sender` varchar(6) NOT NULL DEFAULT '',
            `sender_id` int DEFAULT NULL,
            `availableToSender` int NOT NULL DEFAULT 1,
            `status` int NOT NULL DEFAULT 0,
            `timeSent` int NOT NULL DEFAULT 0,
            `message` text NOT NULL,
            `parsedTextCache` text NOT NULL,
            `cacheTimestamp` int NOT NULL DEFAULT 0,
            `received` tinyint(1) NOT NULL DEFAULT 0,
            `created` datetime DEFAULT NULL,
            `modified` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
            SQL,
        'thoughts' => <<<'SQL'
            `id` int NOT NULL AUTO_INCREMENT,
            `user_id` int DEFAULT NULL,
            `word` varchar(30) NOT NULL DEFAULT '',
            `thought` text NOT NULL,
            `color` varchar(6) NOT NULL DEFAULT '',
            `time` int NOT NULL DEFAULT 0,
            `edited` int NOT NULL DEFAULT 0,
            `comments_enabled` mediumint(1) NOT NULL DEFAULT 0,
            `parsedTextCache` text NOT NULL,
            `cacheTimestamp` int NOT NULL DEFAULT 0,
            `anonymous` tinyint(1) NOT NULL DEFAULT 0,
            `hidden` tinyint(1) NOT NULL DEFAULT 0,
            `created` datetime DEFAULT NULL,
            `modified` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
            SQL,
        'users' => <<<'SQL'
            `id` int NOT NULL AUTO_INCREMENT,
            `username` varchar(30) NOT NULL DEFAULT '',
            `password` varchar(255) DEFAULT NULL,
            `password_version` tinyint NOT NULL DEFAULT 1,
            `userid` varchar(32) DEFAULT NULL,
            `userlevel` tinyint(1) NOT NULL DEFAULT 0,
            `is_admin` tinyint(1) NOT NULL DEFAULT 0,
            `email` varchar(90) NOT NULL DEFAULT '',
            `timestamp` int unsigned NOT NULL DEFAULT 0,
            `color` varchar(6) NOT NULL DEFAULT '',
            `messageNotification` int(1) NOT NULL DEFAULT 1,
            `profile` text DEFAULT NULL,
            `acceptMessages` int(1) NOT NULL DEFAULT 1,
            `emailUpdates` int(1) NOT NULL DEFAULT 1,
            `newMessages` int(1) NOT NULL DEFAULT 0,
            `created` datetime DEFAULT NULL,
            `modified` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
            SQL,
    ];

    /**
     * @return void
     */
    public function up(): void
    {
        foreach (self::TABLES as $name => $definition) {
            if (!$this->hasTable($name)) {
                $this->execute("CREATE TABLE `$name` ($definition) ENGINE=MyISAM DEFAULT CHARSET=latin1");
            }
        }
    }
}
