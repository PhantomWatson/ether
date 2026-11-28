<?php
declare(strict_types=1);

namespace App\Test\Fixture;

/**
 * ThoughtsFixture
 */
class ThoughtsFixture extends AppFixture
{
    /**
     * @var array<string, mixed>
     */
    protected array $defaultData = [
        'anonymous' => true,
        'comments_enabled' => true,
        'created' => '2015-01-15 07:20:25',
        'formatted_thought' => 'Lorem ipsum dolor sit amet, aliquet feugiat.',
        'hidden' => false,
        'modified' => '2015-01-15 07:20:25',
        'thought' => 'Lorem ipsum dolor sit amet, aliquet feugiat.',
        'user_id' => 1,
        'word' => 'testword',
    ];

    /**
     * @return void
     */
    public function init(): void
    {
        $this->addRecord([
            'id' => 1,
            'user_id' => UsersFixture::HAS_THOUGHTS,
        ]);

        parent::init();
    }
}
