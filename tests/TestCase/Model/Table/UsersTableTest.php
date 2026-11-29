<?php
namespace App\Test\TestCase\Model\Table;

use App\Application;
use App\Model\Table\UsersTable;
use App\Test\Fixture\UsersFixture;
use App\Test\Support\InsertsRecordsTrait;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\TestCase;
use Cake\TestSuite\TestEmailTransport;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * App\Model\Table\UsersTable Test Case
 */
class UsersTableTest extends TestCase
{
    use EmailTrait;
    use InsertsRecordsTrait;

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

    private UsersTable $Users;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        /** @var \App\Model\Table\UsersTable $users */
        $users = $this->fetchTable('Users');
        $this->Users = $users;
    }

    /**
     * @return void
     */
    public function testColorIsTaken(): void
    {
        $this->insertUser(['color' => 'abcdef']);

        $this->assertTrue($this->Users->colorIsTaken('abcdef'));
        $this->assertTrue($this->Users->colorIsTaken('#abcdef'), 'A leading # should be ignored');
        $this->assertFalse($this->Users->colorIsTaken('000000'));
    }

    /**
     * @return void
     */
    public function testGetProfileInfoReturnsPublicInfoAndThoughtwords(): void
    {
        $userId = $this->insertUser(['color' => 'abcdef', 'profile' => 'About me']);
        $this->insertThought(['user_id' => $userId, 'word' => 'zebra']);
        $this->insertThought(['user_id' => $userId, 'word' => 'apple']);
        $this->insertThought(['user_id' => $userId, 'word' => 'apple']);
        $this->insertThought(['user_id' => $userId, 'word' => 'secret', 'anonymous' => 1]);
        $this->insertThought(['user_id' => $userId, 'word' => 'concealed', 'hidden' => 1]);

        $user = $this->Users->getProfileInfo('abcdef');

        $this->assertSame($userId, $user->id);
        $this->assertSame('About me', $user->profile);
        $this->assertSame(['apple', 'zebra'], array_column($user->thoughts, 'word'));
        $this->assertNull($user->email, 'Email addresses should not be fetched');
        $this->assertNull($user->password, 'Passwords should not be fetched');
    }

    /**
     * @return void
     */
    public function testGetProfileInfoWithUnknownColor(): void
    {
        $this->assertNull($this->Users->getProfileInfo('000000'));
    }

    /**
     * @return void
     */
    public function testGetColorsWithThoughts(): void
    {
        $redId = $this->insertUser(['color' => 'cc0000']);
        $this->insertThought(['user_id' => $redId]);
        $this->insertThought(['user_id' => $redId]);
        $blueId = $this->insertUser(['color' => '0000cc']);
        $this->insertThought(['user_id' => $blueId]);
        $this->insertUser(['color' => '00cc00']);
        $this->fetchTable('Thoughts')->deleteAll(['user_id' => UsersFixture::HAS_THOUGHTS]);

        $colors = $this->Users->getColorsWithThoughts();

        $this->assertEquals(['cc0000' => 2], $colors['red']);
        $this->assertEquals(['0000cc' => 1], $colors['blue']);
        $this->assertSame([], $colors['green'], 'Users without thoughts should be left out');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function colorCategoryProvider(): array
    {
        return [
            'blue' => ['0000ff', 'blue'],
            'blue, with equal red and green' => ['1010ff', 'blue'],
            'cyan' => ['00ffff', 'cyan'],
            'gray' => ['808080', 'gray'],
            'green' => ['00ff00', 'green'],
            'purple' => ['ff00ff', 'purple'],
            'red' => ['ff0000', 'red'],
            'yellow' => ['ffff00', 'yellow'],
        ];
    }

    /**
     * @param string $color
     * @param string $expectedCategory
     * @return void
     */
    #[DataProvider('colorCategoryProvider')]
    public function testSortColorsCategorizesColor(string $color, string $expectedCategory): void
    {
        $sorted = $this->Users->sortColors([$color => 3]);

        $this->assertEquals([$color => 3], $sorted[$expectedCategory]);
        $this->assertCount(1, array_filter($sorted), 'Color should only appear in one category');
    }

    /**
     * Groups alternate between ascending and descending order, based on the order in which they're first encountered
     *
     * @return void
     */
    public function testSortColorsAlternatesSortDirectionBetweenGroups(): void
    {
        $sorted = $this->Users->sortColors([
            'ff0000' => 1,
            'cc0000' => 2,
            '00cc00' => 3,
            '00ff00' => 4,
        ]);

        $this->assertSame(['cc0000' => 2, 'ff0000' => 1], $sorted['red']);
        $this->assertSame(['00ff00' => 4, '00cc00' => 3], $sorted['green']);
    }

    /**
     * @return void
     */
    public function testSortColorsAlwaysReturnsEveryCategory(): void
    {
        $this->assertSame(
            ['red', 'yellow', 'green', 'cyan', 'blue', 'purple', 'gray'],
            array_keys($this->Users->sortColors([])),
        );
    }

    /**
     * @return void
     */
    public function testAcceptsMessages(): void
    {
        $accepts = $this->insertUser(['acceptMessages' => 1]);
        $declines = $this->insertUser(['acceptMessages' => 0]);

        $this->assertTrue($this->Users->acceptsMessages($accepts));
        $this->assertFalse($this->Users->acceptsMessages($declines));
    }

    /**
     * @return void
     */
    public function testGetIdFromColor(): void
    {
        $userId = $this->insertUser(['color' => 'abcdef']);

        $this->assertSame($userId, $this->Users->getIdFromColor('abcdef'));
    }

    /**
     * @return void
     */
    public function testGetIdWithEmail(): void
    {
        $userId = $this->insertUser(['email' => 'findme@example.com']);

        $this->assertSame($userId, $this->Users->getIdWithEmail('findme@example.com'));
        $this->assertNull($this->Users->getIdWithEmail('nobody@example.com'));
    }

    /**
     * @return void
     */
    public function testGetActiveThinkerCountCountsEachAuthorOnce(): void
    {
        $userId = $this->insertUser();
        $this->insertThought(['user_id' => $userId]);
        $this->insertThought(['user_id' => $userId]);

        // The new user, plus the one user with a thought in the fixtures
        $this->assertSame(2, $this->Users->getActiveThinkerCount());
    }

    /**
     * @return void
     */
    public function testGetOnlyPostedThoughtsCount(): void
    {
        $alsoCommented = $this->insertUser();
        $this->insertThought(['user_id' => $alsoCommented]);
        $this->insertComment(['user_id' => $alsoCommented]);
        $alsoSentMessage = $this->insertUser();
        $this->insertThought(['user_id' => $alsoSentMessage]);
        $this->insertMessage(['sender_id' => $alsoSentMessage]);

        $this->assertSame(1, $this->Users->getOnlyPostedThoughtsCount());
    }

    /**
     * @return void
     */
    public function testGetOnlyPostedCommentsCount(): void
    {
        $alsoThought = $this->insertUser();
        $this->insertComment(['user_id' => $alsoThought]);
        $this->insertThought(['user_id' => $alsoThought]);
        $alsoSentMessage = $this->insertUser();
        $this->insertComment(['user_id' => $alsoSentMessage]);
        $this->insertMessage(['sender_id' => $alsoSentMessage]);

        $this->assertSame(1, $this->Users->getOnlyPostedCommentsCount());
    }

    /**
     * @return void
     */
    public function testGetOnlySentMessagesCount(): void
    {
        $alsoThought = $this->insertUser();
        $this->insertMessage(['sender_id' => $alsoThought]);
        $this->insertThought(['user_id' => $alsoThought]);
        $alsoCommented = $this->insertUser();
        $this->insertMessage(['sender_id' => $alsoCommented]);
        $this->insertComment(['user_id' => $alsoCommented]);

        $this->assertSame(1, $this->Users->getOnlySentMessagesCount());
    }

    /**
     * @return void
     */
    public function testGetInactiveCount(): void
    {
        // Users who haven't posted thoughts or comments or sent messages. Receiving messages doesn't count as activity.
        $this->assertSame(4, $this->Users->getInactiveCount());
    }

    /**
     * A new site, or one with no activity of a particular type, should still be able to display statistics
     *
     * @return array<string, array{string, int}>
     */
    public static function activityCountProvider(): array
    {
        return [
            'inactive' => ['getInactiveCount', 7],
            'only posted comments' => ['getOnlyPostedCommentsCount', 0],
            'only posted thoughts' => ['getOnlyPostedThoughtsCount', 0],
            'only sent messages' => ['getOnlySentMessagesCount', 0],
        ];
    }

    /**
     * @param string $method
     * @param int $expected
     * @return void
     */
    #[DataProvider('activityCountProvider')]
    public function testActivityCountsWithNoActivity(string $method, int $expected): void
    {
        foreach (['Comments', 'Messages', 'Thoughts'] as $tableAlias) {
            $this->fetchTable($tableAlias)->deleteAll(['1 = 1']);
        }

        $this->assertSame($expected, $this->Users->$method());
    }

    /**
     * @return void
     */
    public function testSendPasswordResetEmail(): void
    {
        $this->loadRoutes();
        $userId = $this->insertUser(['email' => 'forgetful@example.com']);

        $startTime = time();
        $this->Users->sendPasswordResetEmail($userId);
        $endTime = time();

        $this->assertMailCount(1);
        $this->assertMailSentTo('forgetful@example.com');
        $this->assertMailSentFrom(Application::EMAIL_FROM);
        $this->assertMailSubjectContains('Ether Account Password Reset');

        $body = TestEmailTransport::getMessages()[0]->getBodyText();
        $this->assertSame(1, preg_match("#/reset-password/$userId/(\d+)/([a-f0-9]+)#", $body, $matches));
        [, $timestamp, $hash] = $matches;
        $this->assertGreaterThanOrEqual($startTime, (int)$timestamp);
        $this->assertLessThanOrEqual($endTime, (int)$timestamp);
        $this->assertSame($this->Users->getPasswordResetHash($userId, (int)$timestamp), $hash);
    }

    /**
     * @return void
     */
    public function testGetPasswordResetHashDependsOnUserAndTime(): void
    {
        $hash = $this->Users->getPasswordResetHash(1, 1000);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{40}$/', $hash);
        $this->assertSame($hash, $this->Users->getPasswordResetHash(1, 1000));
        $this->assertNotSame($hash, $this->Users->getPasswordResetHash(2, 1000));
        $this->assertNotSame($hash, $this->Users->getPasswordResetHash(1, 1001));
    }

    /**
     * @return void
     */
    public function testFindInactive(): void
    {
        $this->insertUser(['is_admin' => 1]);

        $userIds = $this->Users->find('inactive')->all()->extract('id')->toList();

        $this->assertEqualsCanonicalizing(
            [UsersFixture::NO_ACTIVITY_AND_OLD, UsersFixture::NO_ACTIVITY_AND_RECENT],
            $userIds,
        );
    }

    /**
     * @return void
     */
    public function testGetInactiveUsersToPrune(): void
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

    /**
     * @return void
     */
    public function testGetInactiveUsersToPruneWithCustomGracePeriod(): void
    {
        $userIds = $this->Users->getInactiveUsersToPrune('1 hour')->extract('id')->toList();

        $this->assertEqualsCanonicalizing(
            [UsersFixture::NO_ACTIVITY_AND_OLD, UsersFixture::NO_ACTIVITY_AND_RECENT],
            $userIds,
        );
    }

    /**
     * @return void
     */
    public function testGetInactiveUsersToPruneIncludesUsersWithNoCreationDate(): void
    {
        $userId = $this->insertUser(['created' => null]);

        $userIds = $this->Users->getInactiveUsersToPrune()->extract('id')->toList();

        $this->assertContains($userId, $userIds);
    }
}
