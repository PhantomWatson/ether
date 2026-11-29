<?php
declare(strict_types=1);

namespace App\Test\Support;

/**
 * Adds records needed by individual tests, in addition to those provided by fixtures
 *
 * Rows are inserted directly, bypassing entity setters and table callbacks, so that tests have full control over the
 * stored values and setting up a test doesn't run any of the code being tested.
 */
trait InsertsRecordsTrait
{
    /**
     * @param array<string, mixed> $data
     * @return int ID of the new record
     */
    protected function insertComment(array $data = []): int
    {
        return $this->insertRecord('Comments', $data + [
            'anonymous' => 0,
            'comment' => 'This is a comment.',
            'created' => '2020-01-01 00:00:00',
            'thought_id' => 1,
            'user_id' => 1,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return int ID of the new record
     */
    protected function insertMessage(array $data = []): int
    {
        return $this->insertRecord('Messages', $data + [
            'created' => '2020-01-01 00:00:00',
            'message' => 'This is a message.',
            'received' => 0,
            'recipient_id' => 1,
            'sender_id' => 1,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return int ID of the new record
     */
    protected function insertThought(array $data = []): int
    {
        return $this->insertRecord('Thoughts', $data + [
            'anonymous' => 0,
            'comments_enabled' => 1,
            'created' => '2020-01-01 00:00:00',
            'hidden' => 0,
            'thought' => 'This is a thought.',
            'user_id' => 1,
            'word' => 'example',
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return int ID of the new record
     */
    protected function insertUser(array $data = []): int
    {
        return $this->insertRecord('Users', $data + [
            'color' => '123abc',
            'created' => '2020-01-01 00:00:00',
            'email' => uniqid('user', true) . '@example.com',
            'profile' => '',
        ]);
    }

    /**
     * @param string $tableAlias
     * @param array<string, mixed> $data
     * @return int ID of the new record
     */
    private function insertRecord(string $tableAlias, array $data): int
    {
        $table = $this->fetchTable($tableAlias);
        $connection = $table->getConnection();
        $connection->insert($table->getTable(), $data);

        return (int)$connection->getDriver()->lastInsertId();
    }
}
