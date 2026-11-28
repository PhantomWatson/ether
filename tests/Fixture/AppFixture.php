<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class AppFixture extends TestFixture
{
    /**
     * Values used for any fields not specified in a record
     *
     * @var array<string, mixed>
     */
    protected array $defaultData = [];

    /**
     * Throw an exception if a record includes a field that isn't in the table
     */
    protected bool $strictFields = true;

    /**
     * Adds a record, using $defaultData for any missing fields
     *
     * @param array<string, mixed> $data
     * @return void
     */
    protected function addRecord(array $data): void
    {
        $this->records[] = array_merge($this->defaultData, $data);
    }
}
