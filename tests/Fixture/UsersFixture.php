<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\I18n\DateTime;

/**
 * UsersFixture
 */
class UsersFixture extends AppFixture
{
    public const HAS_SENT_MESSAGES = 1;
    public const HAS_RECEIVED_MESSAGES = 2;
    public const HAS_COMMENTS = 3;
    public const HAS_THOUGHTS = 4;
    public const HAS_PROFILE = 5;
    public const NO_ACTIVITY_AND_OLD = 6;
    public const NO_ACTIVITY_AND_RECENT = 7;

    /**
     * @var array<string, mixed>
     */
    protected array $defaultData = [
        'acceptMessages' => 1,
        'color' => 'ff0000',
        'created' => '2015-01-15 07:20:47',
        'emailUpdates' => 1,
        'is_admin' => false,
        'messageNotification' => 1,
        'modified' => '2015-01-15 07:20:47',
        'password' => 'Lorem ipsum dolor sit amet',
        'password_version' => 1,
        'profile' => 'Lorem ipsum dolor sit amet.',
    ];

    /**
     * @return void
     */
    public function init(): void
    {
        $this->addUser(['id' => self::HAS_SENT_MESSAGES]);
        $this->addUser(['id' => self::HAS_RECEIVED_MESSAGES]);
        $this->addUser(['id' => self::HAS_COMMENTS]);
        $this->addUser(['id' => self::HAS_THOUGHTS]);
        $this->addUser([
            'id' => self::HAS_PROFILE,
            'profile' => 'Lorem ipsum',
        ]);
        $this->addUser([
            'created' => new DateTime('-7 months'),
            'id' => self::NO_ACTIVITY_AND_OLD,
            'profile' => '',
        ]);
        $this->addUser([
            'created' => new DateTime('-1 day'),
            'id' => self::NO_ACTIVITY_AND_RECENT,
            'profile' => '',
        ]);

        parent::init();
    }

    /**
     * Adds a user record with a unique email address
     *
     * @param array<string, mixed> $data
     * @return void
     */
    private function addUser(array $data): void
    {
        $this->addRecord($data + ['email' => "user{$data['id']}@example.com"]);
    }
}
