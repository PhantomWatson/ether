<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Entity\Comment;
use App\Model\Entity\Thought;
use App\Model\Table\CommentsTable;
use App\Model\Table\ThoughtsTable;
use App\Test\Support\InsertsRecordsTrait;
use Cake\Event\Event;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\CommentsTable Test Case
 */
class CommentsTableTest extends TestCase
{
    use InsertsRecordsTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = [
        'app.Comments',
        'app.Thoughts',
        'app.Users',
    ];

    private CommentsTable $Comments;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        /** @var \App\Model\Table\CommentsTable $comments */
        $comments = $this->fetchTable('Comments');
        $this->Comments = $comments;

        // Needed for generating the thought URLs included in alerts
        $this->loadRoutes();
    }

    /**
     * @return void
     */
    public function testAfterSavePreparesAlertForNewComment(): void
    {
        $thought = new Thought(['id' => 1, 'word' => 'testword'], ['useSetters' => false]);
        $thoughtsTable = $this->createMock(ThoughtsTable::class);
        $thoughtsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($thought);
        $this->getTableLocator()->set('Thoughts', $thoughtsTable);

        $this->Comments->afterSave(new Event('Model.afterSave'), $this->makeComment(true), []);
    }

    /**
     * @return void
     */
    public function testAfterSaveDoesNotPrepareAlertForExistingComment(): void
    {
        $thoughtsTable = $this->createMock(ThoughtsTable::class);
        $thoughtsTable->expects($this->never())
            ->method('get');
        $this->getTableLocator()->set('Thoughts', $thoughtsTable);

        $this->Comments->afterSave(new Event('Model.afterSave'), $this->makeComment(false), []);
    }

    /**
     * @return void
     */
    public function testCountContainingWordCountsMatchingComments(): void
    {
        $this->insertComment(['comment' => 'I like pineapple.']);
        $this->insertComment(['comment' => 'PINEAPPLE is great.']);
        $this->insertComment(['comment' => 'I like mango.']);

        $this->assertSame(2, $this->Comments->countContainingWord('pineapple'));
    }

    /**
     * @return void
     */
    public function testCountContainingWordCleansSearchTerm(): void
    {
        $this->insertComment(['comment' => 'I like pineapple.']);

        $this->assertSame(1, $this->Comments->countContainingWord('  Pine-Apple! '));
    }

    /**
     * @return void
     */
    public function testCountContainingWordIgnoresCommentsOnHiddenThoughts(): void
    {
        $hiddenThoughtId = $this->insertThought(['hidden' => 1]);
        $this->insertComment(['comment' => 'pineapple', 'thought_id' => $hiddenThoughtId]);

        $this->assertSame(0, $this->Comments->countContainingWord('pineapple'));
    }

    /**
     * @return void
     */
    public function testCountContainingWordCanExcludeThought(): void
    {
        $otherThoughtId = $this->insertThought();
        $this->insertComment(['comment' => 'pineapple', 'thought_id' => 1]);
        $this->insertComment(['comment' => 'pineapple', 'thought_id' => $otherThoughtId]);

        $this->assertSame(1, $this->Comments->countContainingWord('pineapple', 1));
    }

    /**
     * @param bool $isNew
     * @return \App\Model\Entity\Comment
     */
    private function makeComment(bool $isNew): Comment
    {
        return new Comment(
            ['comment' => 'A comment', 'thought_id' => 1],
            ['markNew' => $isNew, 'useSetters' => false],
        );
    }
}
