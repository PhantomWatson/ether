<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Application;
use App\Model\Table\MessagesTable;
use App\Test\Fixture\UsersFixture;
use App\Test\Support\InsertsRecordsTrait;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\MessagesTable Test Case
 *
 * The users referred to as Alice, Bob, and Carol have no messages in the fixtures.
 */
class MessagesTableTest extends TestCase
{
    use EmailTrait;
    use InsertsRecordsTrait;

    private const ALICE = UsersFixture::HAS_COMMENTS;
    private const BOB = UsersFixture::HAS_THOUGHTS;
    private const CAROL = UsersFixture::HAS_PROFILE;

    /**
     * @var list<string>
     */
    protected array $fixtures = [
        'app.Messages',
        'app.Users',
    ];

    private MessagesTable $Messages;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        /** @var \App\Model\Table\MessagesTable $messages */
        $messages = $this->fetchTable('Messages');
        $this->Messages = $messages;
    }

    /**
     * @return void
     */
    public function testUserHasNewMessagesWithUnreadMessage(): void
    {
        $this->insertMessage(['recipient_id' => self::ALICE, 'received' => 0]);

        $this->assertTrue($this->Messages->userHasNewMessages(self::ALICE));
    }

    /**
     * @return void
     */
    public function testUserHasNewMessagesWithOnlyReadAndSentMessages(): void
    {
        $this->insertMessage(['recipient_id' => self::ALICE, 'received' => 1]);
        $this->insertMessage(['sender_id' => self::ALICE, 'recipient_id' => self::BOB, 'received' => 0]);

        $this->assertFalse($this->Messages->userHasNewMessages(self::ALICE));
    }

    /**
     * @return void
     */
    public function testGetNewMessagesCount(): void
    {
        $this->insertMessage(['recipient_id' => self::ALICE, 'received' => 0]);
        $this->insertMessage(['recipient_id' => self::ALICE, 'received' => 0]);
        $this->insertMessage(['recipient_id' => self::ALICE, 'received' => 1]);
        $this->insertMessage(['sender_id' => self::ALICE, 'recipient_id' => self::BOB, 'received' => 0]);

        $this->assertSame(2, $this->Messages->getNewMessagesCount(self::ALICE));
    }

    /**
     * @return void
     */
    public function testGetConversationReturnsMessagesBetweenUsersOldestFirst(): void
    {
        $newer = $this->insertMessage([
            'created' => '2020-01-02 00:00:00',
            'recipient_id' => self::BOB,
            'sender_id' => self::ALICE,
        ]);
        $older = $this->insertMessage([
            'created' => '2020-01-01 00:00:00',
            'recipient_id' => self::ALICE,
            'sender_id' => self::BOB,
        ]);
        $this->insertMessage(['sender_id' => self::ALICE, 'recipient_id' => self::CAROL]);
        $this->insertMessage(['sender_id' => self::CAROL, 'recipient_id' => self::BOB]);

        $messages = $this->Messages->getConversation(self::ALICE, self::BOB)->all()->toList();

        $this->assertSame([$older, $newer], array_column($messages, 'id'));
        $this->assertSame(self::BOB, $messages[0]->sender->id);
        $this->assertSame(self::ALICE, $messages[0]->recipient->id);
        $this->assertSame('ff0000', $messages[0]->sender->color);
        $this->assertNull($messages[0]->sender->email, 'Email addresses should not be fetched');
        $this->assertNull($messages[0]->sender->password, 'Passwords should not be fetched');
    }

    /**
     * @return void
     */
    public function testGetConversationCount(): void
    {
        $this->insertMessage(['sender_id' => self::ALICE, 'recipient_id' => self::BOB]);
        $this->insertMessage(['sender_id' => self::BOB, 'recipient_id' => self::ALICE]);
        $this->insertMessage(['sender_id' => self::ALICE, 'recipient_id' => self::CAROL]);

        $this->assertSame(2, $this->Messages->getConversationCount(self::ALICE, self::BOB));
        $this->assertSame(0, $this->Messages->getConversationCount(self::BOB, self::CAROL));
    }

    /**
     * @return void
     */
    public function testGetConversationsIndexSummarizesNewestMessageOfEachConversation(): void
    {
        $this->insertMessage([
            'created' => '2020-01-01 00:00:00',
            'message' => 'Old message to Bob',
            'recipient_id' => self::BOB,
            'sender_id' => self::ALICE,
        ]);
        $this->insertMessage([
            'created' => '2020-01-02 00:00:00',
            'message' => 'Newest message from Bob',
            'received' => 0,
            'recipient_id' => self::ALICE,
            'sender_id' => self::BOB,
        ]);
        $this->insertMessage([
            'created' => '2020-01-03 00:00:00',
            'message' => 'Newest message to Carol',
            'received' => 0,
            'recipient_id' => self::CAROL,
            'sender_id' => self::ALICE,
        ]);
        $this->insertMessage(['sender_id' => self::BOB, 'recipient_id' => self::CAROL]);

        $conversations = $this->Messages->getConversationsIndex(self::ALICE);

        $this->assertSame([self::CAROL, self::BOB], array_keys($conversations), 'Expected newest conversation first');

        $this->assertSame('Newest message to Carol', $conversations[self::CAROL]['message']);
        $this->assertSame('sent', $conversations[self::CAROL]['verb']);
        $this->assertFalse($conversations[self::CAROL]['unread'], 'Sent messages are never unread by the sender');
        $this->assertSame('2020-01-03', $conversations[self::CAROL]['time']->format('Y-m-d'));

        $this->assertSame('Newest message from Bob', $conversations[self::BOB]['message']);
        $this->assertSame('received', $conversations[self::BOB]['verb']);
        $this->assertTrue($conversations[self::BOB]['unread']);
        $this->assertSame('ff0000', $conversations[self::BOB]['color']);
    }

    /**
     * @return void
     */
    public function testGetConversationsIndexTruncatesLongMessages(): void
    {
        $this->insertMessage([
            'message' => str_repeat('word ', 50),
            'recipient_id' => self::BOB,
            'sender_id' => self::ALICE,
        ]);

        $preview = $this->Messages->getConversationsIndex(self::ALICE)[self::BOB]['message'];

        $this->assertLessThanOrEqual(100, mb_strlen($preview));
        $this->assertStringEndsWith('…', $preview);
    }

    /**
     * @return void
     */
    public function testGetConversationsIndexWithNoMessages(): void
    {
        $this->assertSame([], $this->Messages->getConversationsIndex(self::ALICE));
    }

    /**
     * @return void
     */
    public function testSetConversationAsReadOnlyUpdatesMessagesReceivedFromPenpal(): void
    {
        $fromPenpal = $this->insertMessage(['sender_id' => self::BOB, 'recipient_id' => self::ALICE]);
        $toPenpal = $this->insertMessage(['sender_id' => self::ALICE, 'recipient_id' => self::BOB]);
        $fromOther = $this->insertMessage(['sender_id' => self::CAROL, 'recipient_id' => self::ALICE]);

        $this->Messages->setConversationAsRead(self::ALICE, self::BOB);

        $this->assertTrue($this->Messages->get($fromPenpal)->received);
        $this->assertFalse($this->Messages->get($toPenpal)->received);
        $this->assertFalse($this->Messages->get($fromOther)->received);
    }

    /**
     * @return void
     */
    public function testSendNotificationEmail(): void
    {
        $this->loadRoutes();
        $senderId = $this->insertUser(['color' => 'abcdef']);
        $recipientId = $this->insertUser(['email' => 'recipient@example.com']);
        $message = $this->Messages->newEntity([
            'message' => 'Hello from your penpal',
            'recipient_id' => $recipientId,
            'sender_id' => $senderId,
        ], ['validate' => false]);

        $this->Messages->sendNotificationEmail($senderId, $recipientId, $message);

        $this->assertMailCount(1);
        $this->assertMailSentTo('recipient@example.com');
        $this->assertMailSentFrom(Application::EMAIL_FROM);
        $this->assertMailSubjectContains('Ether: Message from #abcdef');
        $this->assertMailContainsText('Hello from your penpal');
        $this->assertMailContainsHtml('Hello from your penpal');
        $this->assertMailContainsText('/messages/with/abcdef');
    }
}
