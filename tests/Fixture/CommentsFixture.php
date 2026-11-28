<?php
declare(strict_types=1);

namespace App\Test\Fixture;

/**
 * CommentsFixture
 */
class CommentsFixture extends AppFixture
{
    /**
     * @var array<string, mixed>
     */
    protected array $defaultData = [
        'anonymous' => false,
        'comment' => 'Lorem ipsum dolor sit amet, aliquet feugiat.',
        'created' => '2015-01-15 07:19:52',
        'modified' => '2015-01-15 07:19:52',
        'thought_id' => 1,
        'user_id' => 1,
    ];

    /**
     * @return void
     */
    public function init(): void
    {
        $this->addRecord([
            'id' => 1,
            'user_id' => UsersFixture::HAS_COMMENTS,
        ]);

        parent::init();
    }
}
