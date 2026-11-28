<?php
declare(strict_types=1);

namespace App\Test\Fixture;

/**
 * MessagesFixture
 */
class MessagesFixture extends AppFixture
{
    /**
     * @var array<string, mixed>
     */
    protected array $defaultData = [
        'created' => '2015-01-15 07:20:13',
        'message' => 'Lorem ipsum dolor sit amet, aliquet feugiat.',
        'modified' => '2015-01-15 07:20:13',
        'received' => true,
        'recipient_id' => 1,
        'sender_id' => 1,
    ];

    /**
     * @return void
     */
    public function init(): void
    {
        $this->addRecord([
            'id' => 1,
            'sender_id' => UsersFixture::HAS_SENT_MESSAGES,
        ]);
        $this->addRecord([
            'id' => 2,
            'recipient_id' => UsersFixture::HAS_RECEIVED_MESSAGES,
        ]);

        parent::init();
    }
}
