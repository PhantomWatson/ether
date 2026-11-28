<?php
namespace App\Test\TestCase\Model\Table;

use App\Test\Fixture\UsersFixture;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\UsersTable Test Case
 */
class UsersTableTest extends TestCase
{

    /**
     * Fixtures
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'app.Comments',
        'app.Messages',
        'app.Thoughts',
        'app.Users',
    ];

    public function testGetInactiveUsersToPrune()
    {
        $usersTable = $this->fetchTable('Users');
        $users = $usersTable->getInactiveUsersToPrune();
        $userIds = array_map(function ($user) {
            return $user->id;
        }, $users->toArray());

        $includedUsers = [UsersFixture::NO_ACTIVITY_AND_OLD];
        foreach ($includedUsers as $includedUser) {
            $this->assertContains($includedUser, $userIds, 'Expected user was not included');
        }

        $excludedUsers = [
            UsersFixture::HAS_SENT_MESSAGES,
            UsersFixture::HAS_RECEIVED_MESSAGES,
            UsersFixture::HAS_COMMENTS,
            UsersFixture::HAS_THOUGHTS,
            UsersFixture::HAS_PROFILE,
            UsersFixture::NO_ACTIVITY_AND_RECENT,
        ];
        foreach ($excludedUsers as $excludedUser) {
            $this->assertNotContains($excludedUser, $userIds, 'User was included in error');
        }
    }
}
