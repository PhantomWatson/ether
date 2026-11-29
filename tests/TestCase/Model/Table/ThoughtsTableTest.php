<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Entity\Thought;
use App\Model\Table\ThoughtsTable;
use App\Test\Fixture\UsersFixture;
use App\Test\Support\InsertsRecordsTrait;
use Cake\Event\Event;
use Cake\Event\EventInterface;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\InternalErrorException;
use Cake\Routing\Router;
use Cake\TestSuite\LogTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * App\Model\Table\ThoughtsTable Test Case
 *
 * The fixtures provide one visible thought, with ID 1 and the thoughtword "testword". Tests that need full control over
 * which thoughts exist call deleteAllThoughts() first.
 */
class ThoughtsTableTest extends TestCase
{
    use InsertsRecordsTrait;
    use LogTestTrait;

    /**
     * @var list<string>
     */
    protected array $fixtures = [
        'app.Comments',
        'app.Thoughts',
        'app.Users',
    ];

    private ThoughtsTable $Thoughts;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        /** @var \App\Model\Table\ThoughtsTable $thoughts */
        $thoughts = $this->fetchTable('Thoughts');
        $this->Thoughts = $thoughts;

        // Needed for generating links to thoughtwords
        $this->loadRoutes();
    }

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        unset($_GET['direction']);

        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testGetWordsReturnsUniqueVisibleWordsAlphabetically(): void
    {
        $this->insertThought(['word' => 'zebra']);
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'concealed', 'hidden' => 1]);

        $this->assertSame(['apple', 'testword', 'zebra'], $this->Thoughts->getWords());
    }

    /**
     * @return void
     */
    public function testGetPopulatedThoughtwordHash(): void
    {
        $hash = $this->Thoughts->getPopulatedThoughtwordHash();
        $this->assertSame(md5(serialize(['testword'])), $hash);

        $this->insertThought(['word' => 'apple']);

        $this->assertSame(md5(serialize(['apple', 'testword'])), $this->Thoughts->getPopulatedThoughtwordHash());
    }

    /**
     * @return void
     */
    public function testGetCloudReturnsVisibleThoughtCountsAlphabetically(): void
    {
        $this->insertThought(['word' => 'zebra']);
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'apple', 'hidden' => 1]);

        $this->assertSame(['apple' => 2, 'testword' => 1, 'zebra' => 1], $this->Thoughts->getCloud());
    }

    /**
     * @return void
     */
    public function testGetCloudLimitKeepsMostPopulatedWords(): void
    {
        $this->deleteAllThoughts();
        foreach (['cherry' => 3, 'banana' => 1, 'apple' => 2] as $word => $count) {
            for ($i = 0; $i < $count; $i++) {
                $this->insertThought(['word' => $word]);
            }
        }

        $this->assertSame(['apple' => 2, 'cherry' => 3], $this->Thoughts->getCloud(2));
    }

    /**
     * @return void
     */
    public function testGetTopCloudIsLimitedTo300Words(): void
    {
        for ($i = 1; $i <= 300; $i++) {
            $this->insertThought(['word' => "word$i"]);
        }

        $this->assertCount(300, $this->Thoughts->getTopCloud());
    }

    /**
     * @return void
     */
    public function testGetWordCount(): void
    {
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'concealed', 'hidden' => 1]);

        $this->assertSame(2, $this->Thoughts->getWordCount());
    }

    /**
     * @return void
     */
    public function testGetCountIncludesHiddenThoughts(): void
    {
        $this->insertThought(['hidden' => 1]);

        $this->assertSame(2, $this->Thoughts->getCount());
    }

    /**
     * @return void
     */
    public function testGetPopulation(): void
    {
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'apple']);
        $this->insertThought(['word' => 'apple', 'hidden' => 1]);

        $this->assertSame(2, $this->Thoughts->getPopulation('apple'));
        $this->assertSame(0, $this->Thoughts->getPopulation('unused'));
    }

    /**
     * @return void
     */
    public function testGetRandomPopulatedThoughtWordIgnoresHiddenThoughts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->insertThought(['word' => "concealed$i", 'hidden' => 1]);
        }

        $this->assertSame('testword', $this->Thoughts->getRandomPopulatedThoughtWord());
    }

    /**
     * @return void
     */
    public function testGetRandomThoughtIgnoresHiddenThoughts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->insertThought(['hidden' => 1]);
        }

        $thought = $this->Thoughts->getRandomThought();

        $this->assertSame(1, $thought->id);
        $this->assertSame(UsersFixture::HAS_THOUGHTS, $thought->user->id);
        $this->assertNull($thought->user->email, 'Email addresses should not be fetched');
    }

    /**
     * @return void
     */
    public function testGetRandomThoughtRefreshesAndSavesStaleFormatting(): void
    {
        $this->Thoughts->updateAll(
            ['formatted_thought' => 'stale', 'formatting_key' => 'stale', 'thought' => 'A **bold** idea'],
            ['id' => 1],
        );

        $thought = $this->Thoughts->getRandomThought();

        $this->assertStringContainsString('<strong>bold</strong>', $thought->formatted_thought);
        $saved = $this->Thoughts->get(1);
        $this->assertSame($thought->formatted_thought, $saved->formatted_thought);
        $this->assertSame($this->Thoughts->getPopulatedThoughtwordHash(), $saved->formatting_key);
    }

    /**
     * @return void
     */
    public function testGetRandomThoughtKeepsCurrentFormatting(): void
    {
        $this->Thoughts->updateAll(
            [
                'formatted_thought' => 'Already formatted',
                'formatting_key' => $this->Thoughts->getPopulatedThoughtwordHash(),
            ],
            ['id' => 1],
        );

        $this->assertSame('Already formatted', $this->Thoughts->getRandomThought()->formatted_thought);
    }

    /**
     * @return void
     */
    public function testExcerptRemovesDisallowedMarkup(): void
    {
        $thought = $this->makeThought([
            'formatted_thought' => '<p>First<br />second <a href="/t/third">third</a> <em>fourth</em></p> ',
        ]);

        $result = $this->Thoughts->excerpt($thought);

        $this->assertSame('First second third <em>fourth</em>', $result->formatted_thought);
    }

    /**
     * @return void
     */
    public function testExcerptTruncatesLongThoughtsWithoutBreakingTags(): void
    {
        $thought = $this->makeThought(['formatted_thought' => '<b>' . str_repeat('word ', 100) . '</b>']);

        $result = $this->Thoughts->excerpt($thought)->formatted_thought;

        $this->assertLessThanOrEqual(300, mb_strlen(strip_tags($result)));
        $this->assertStringStartsWith('<b>word', $result);
        $this->assertStringEndsWith('</b>', $result);
        $this->assertStringContainsString('…', $result);
    }

    /**
     * @return void
     */
    public function testGetAlphabeticallyGroupedWords(): void
    {
        $this->deleteAllThoughts();
        foreach (['banana', 'apricot', '42', 'apple', '7up'] as $word) {
            $this->insertThought(['word' => $word]);
        }

        $grouped = $this->Thoughts->getAlphabeticallyGroupedWords();

        $this->assertSame(
            [
                '#' => ['42', '7up'],
                'a' => ['apple', 'apricot'],
                'b' => ['banana'],
            ],
            $grouped,
        );
    }

    /**
     * @return void
     */
    public function testGetThoughtsAndCommentsCombinesVisibleActivity(): void
    {
        $hiddenId = $this->insertThought(['hidden' => 1]);
        $this->insertComment(['thought_id' => $hiddenId]);

        $results = $this->Thoughts->getThoughtsAndComments()->orderBy(['created' => 'ASC'])->all()->toList();

        // Only the thought and comment from the fixtures are visible
        $this->assertCount(2, $results);
        usort($results, fn ($a, $b) => $a->comment_id <=> $b->comment_id);
        [$thought, $comment] = $results;
        $this->assertSame(0, $thought->comment_id);
        $this->assertSame(1, $thought->thought_id);
        $this->assertSame('testword', $thought->thought_word);
        $this->assertTrue($thought->anonymous);
        $this->assertSame(UsersFixture::HAS_THOUGHTS, $thought->user['id']);
        $this->assertSame(1, $comment->comment_id);
        $this->assertSame(1, $comment->thought_id);
        $this->assertSame('testword', $comment->thought_word);
        $this->assertFalse($comment->anonymous);
        $this->assertSame(UsersFixture::HAS_COMMENTS, $comment->user['id']);
    }

    /**
     * @return void
     */
    public function testFindRecentActivityListsNewestFirstByDefault(): void
    {
        $this->insertActivity();

        $results = $this->Thoughts->find('recentActivity')->all()->extract('thought_word')->toList();

        $this->assertSame(['newest', 'middle', 'testword', 'testword'], $results);
    }

    /**
     * @return void
     */
    public function testFindRecentActivityUsesRequestedDirection(): void
    {
        $this->insertActivity();
        $_GET['direction'] = 'ASC';

        $results = $this->Thoughts->find('recentActivity')->all()->extract('thought_word')->toList();

        $this->assertSame(['testword', 'testword', 'middle', 'newest'], $results);
    }

    /**
     * @return void
     */
    public function testFindRecentActivityRejectsInvalidDirection(): void
    {
        $_GET['direction'] = 'sideways';

        $this->expectException(BadRequestException::class);

        $this->Thoughts->find('recentActivity');
    }

    /**
     * @return void
     */
    public function testFindRecentActivityAppliesLimitAndOffsetToCombinedResults(): void
    {
        $this->insertActivity();

        // Applied before the finder runs
        $query = $this->Thoughts->selectQuery()->limit(2)->offset(1);
        $results = $this->Thoughts->findRecentActivity($query, [])->all()->extract('thought_word')->toList();
        $this->assertSame(['middle', 'testword'], $results);

        // Applied after the finder runs, as the paginator does
        $results = $this->Thoughts->find('recentActivity')->limit(1)->offset(1)->all()->extract('thought_word');
        $this->assertSame(['middle'], $results->toList());
    }

    /**
     * @return void
     */
    public function testFindRecentActivityDefaultsToTenResults(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->insertThought();
        }

        $this->assertCount(10, $this->Thoughts->find('recentActivity')->all());
    }

    /**
     * @return void
     */
    public function testFindRecentActivityCountMatchesNumberOfResults(): void
    {
        $this->assertSame(2, $this->Thoughts->find('recentActivity')->count());
    }

    /**
     * The total used for pagination shouldn't include activity that can't be displayed
     *
     * @return void
     */
    public function testFindRecentActivityCountExcludesHiddenActivity(): void
    {
        $hiddenId = $this->insertThought(['hidden' => 1]);
        $this->insertComment(['thought_id' => $hiddenId]);

        $this->assertSame(2, $this->Thoughts->find('recentActivity')->count());
    }

    /**
     * @return void
     */
    public function testGetThoughtwordWithMostRecentActivityFromThought(): void
    {
        $this->insertThought(['word' => 'newest', 'created' => '2021-01-01 00:00:00']);

        $this->assertSame('newest', $this->Thoughts->getThoughtwordWithMostRecentActivity());
    }

    /**
     * @return void
     */
    public function testGetThoughtwordWithMostRecentActivityFromComment(): void
    {
        $this->insertThought(['word' => 'newer', 'created' => '2021-01-01 00:00:00']);
        $this->insertComment(['thought_id' => 1, 'created' => '2022-01-01 00:00:00']);

        $this->assertSame('testword', $this->Thoughts->getThoughtwordWithMostRecentActivity());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function thoughtwordProvider(): array
    {
        return [
            'already valid' => ['word', 'word'],
            'uppercase' => ['WoRd', 'word'],
            'spaces and punctuation' => [' two words! ', 'twowords'],
            'numbers' => ['route66', 'route66'],
            'too long' => [str_repeat('a', 31), str_repeat('a', 30)],
            'nothing usable' => ['?!', ''],
        ];
    }

    /**
     * @param string $input
     * @param string $expected
     * @return void
     */
    #[DataProvider('thoughtwordProvider')]
    public function testFormatThoughtword(string $input, string $expected): void
    {
        $this->assertSame($expected, $this->Thoughts->formatThoughtword($input));
    }

    /**
     * @return void
     */
    public function testIsDuplicateReturnsIdOfExistingThought(): void
    {
        $id = $this->insertThought(['user_id' => 1, 'thought' => 'I have thought this before']);

        $this->assertSame($id, $this->Thoughts->isDuplicate(1, 'I have thought this before'));
    }

    /**
     * @return void
     */
    public function testIsDuplicateReturnsFalseForNewThought(): void
    {
        $this->assertFalse($this->Thoughts->isDuplicate(1, 'A completely original thought'));
    }

    /**
     * @return void
     */
    public function testGetFromWordReturnsVisibleThoughtsNewestFirst(): void
    {
        $older = $this->insertThought(['word' => 'apple', 'created' => '2020-01-01 00:00:00']);
        $newer = $this->insertThought(['word' => 'apple', 'created' => '2021-01-01 00:00:00']);
        $this->insertThought(['word' => 'apple', 'hidden' => 1]);
        $this->insertThought(['word' => 'banana']);

        $thoughts = $this->Thoughts->getFromWord('apple');

        $this->assertSame([$newer, $older], array_column($thoughts, 'id'));
    }

    /**
     * @return void
     */
    public function testGetFromWordIncludesCommentsOldestFirstAndPublicAuthorInfo(): void
    {
        $newer = $this->insertComment(['thought_id' => 1, 'created' => '2021-01-01 00:00:00']);

        $thought = $this->Thoughts->getFromWord('testword')[0];

        // The comment from the fixtures is older than the new one
        $this->assertSame([1, $newer], array_column($thought->comments, 'id'));
        $this->assertSame('ff0000', $thought->user->color);
        $this->assertNull($thought->user->email, 'Email addresses should not be fetched');
        $this->assertSame('ff0000', $thought->comments[0]->user->color);
        $this->assertNull($thought->comments[0]->user->email, 'Email addresses should not be fetched');
    }

    /**
     * @return void
     */
    public function testGetFromWordWithUnpopulatedWord(): void
    {
        $this->assertSame([], $this->Thoughts->getFromWord('unused'));
    }

    /**
     * @return void
     */
    public function testFormatThoughtConvertsMarkdown(): void
    {
        $result = $this->Thoughts->formatThought('Some **bold** and *italic* ideas');

        $this->assertSame('<p>Some <strong>bold</strong> and <em>italic</em> ideas</p>', trim($result));
    }

    /**
     * @return void
     */
    public function testFormatThoughtRemovesUnsafeMarkup(): void
    {
        $result = $this->Thoughts->formatThought(
            '<script>alert(1)</script> <img src=x onerror=alert(1)> [click](javascript:alert(1))',
        );

        $this->assertStringNotContainsString('<script', $result);
        $this->assertStringNotContainsString('<img', $result);
        $this->assertStringNotContainsString('javascript:', $result);
        $this->assertStringNotContainsString('<a ', $result);
    }

    /**
     * @return void
     */
    public function testFormatThoughtLinksThoughtwordsAndBreaksLongWords(): void
    {
        $result = $this->Thoughts->formatThought('A testword and ' . str_repeat('x', 31));

        $this->assertStringContainsString($this->link('testword', 'testword'), $result);
        $this->assertStringContainsString(str_repeat('x', 30) . '<wbr />x', $result);
    }

    /**
     * @return void
     */
    public function testParseMarkdown(): void
    {
        $this->assertSame("<p><em>Hello</em></p>\n", ThoughtsTable::parseMarkdown('*Hello*'));
    }

    /**
     * @return void
     */
    public function testParseMarkdownStripsHtmlAndUnsafeLinks(): void
    {
        $result = ThoughtsTable::parseMarkdown("<div onclick=\"x()\">raw</div>\n\n[click](javascript:alert(1))");

        $this->assertStringNotContainsString('<div', $result);
        $this->assertStringNotContainsString('javascript:', $result);
    }

    /**
     * @return void
     */
    public function testParseMarkdownHandlesInvalidInput(): void
    {
        $this->setupLog('error');

        $result = ThoughtsTable::parseMarkdown("Invalid UTF-8: \xB1");

        $this->assertSame('(error parsing markdown)', $result);
        $this->assertLogMessageContains('error', 'Error parsing markdown');
    }

    /**
     * @return void
     */
    public function testStripTagsKeepsAllowedTagsByDefault(): void
    {
        $input = '<p><b>bold</b> <a href="#">link</a><script>x</script></p>';

        $this->assertSame('<p><b>bold</b> linkx</p>', $this->Thoughts->stripTags($input));
    }

    /**
     * @return void
     */
    public function testStripTagsCanRemoveAllTags(): void
    {
        $this->assertSame('bold text', $this->Thoughts->stripTags('<p><b>bold</b> text</p>', true));
    }

    /**
     * Each case is a template for the expected output, in which "{link:text}" represents a link to "funhouse"
     *
     * @return array<string, array{string, string}>
     */
    public static function linkThoughtwordsProvider(): array
    {
        return [
            'plain word' => ['a funhouse here', 'a {link:funhouse} here'],
            'preserves capitalization' => ['FunHouse', '{link:FunHouse}'],
            'surrounding punctuation' => ['"funhouse!"', '"{link:funhouse}!"'],
            'broken up word' => ['fun-house', '{link:fun-house}'],
            'broken up word with punctuation' => ['(fun-house).', '({link:fun-house}).'],
            'inside tags' => ['<p><em>funhouse</em></p>', '<p><em>{link:funhouse}</em></p>'],
            'next to line break' => ["funhouse<br />\nfunhouse", "{link:funhouse}<br />\n{link:funhouse}"],
            'part of a longer word' => ['funhouses', 'funhouses'],
            'no thoughtwords' => ['nothing to see', 'nothing to see'],
        ];
    }

    /**
     * @param string $input
     * @param string $expectedTemplate
     * @return void
     */
    #[DataProvider('linkThoughtwordsProvider')]
    public function testLinkThoughtwords(string $input, string $expectedTemplate): void
    {
        $this->insertThought(['word' => 'funhouse']);
        $expected = preg_replace_callback(
            '/\{link:([^}]+)\}/',
            fn (array $matches) => $this->link('funhouse', $matches[1]),
            $expectedTemplate,
        );

        $this->assertSame($expected, $this->Thoughts->linkThoughtwords($input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function wordBreakProvider(): array
    {
        $thirty = str_repeat('a', 30);

        return [
            'short words' => ['some short words', 'some short words'],
            'exactly the maximum length' => [$thirty, $thirty],
            'one over the maximum length' => [$thirty . 'b', $thirty . '<wbr />b<wbr />'],
            'long tags are untouched' => [
                '<a href="https://example.com/a/very/long/url/indeed">x</a>',
                '<a href="https://example.com/a/very/long/url/indeed">x</a>',
            ],
        ];
    }

    /**
     * @param string $input
     * @param string $expected
     * @return void
     */
    #[DataProvider('wordBreakProvider')]
    public function testAddWordBreaks(string $input, string $expected): void
    {
        $this->assertSame($expected, $this->Thoughts->addWordBreaks($input));
    }

    /**
     * @return array<string, array{bool, int}>
     */
    public static function afterSaveProvider(): array
    {
        return [
            'existing thought' => [false, 0],
            'new thought' => [true, 1],
        ];
    }

    /**
     * Alerts include the thought's URL, so reading it indicates that an alert was prepared
     *
     * @param bool $isNew
     * @param int $expectedUrlReads
     * @return void
     */
    #[DataProvider('afterSaveProvider')]
    public function testAfterSavePreparesAlertOnlyForNewThoughts(bool $isNew, int $expectedUrlReads): void
    {
        $thought = new class (
            ['id' => 1, 'thought' => 'A thought', 'word' => 'testword'],
            ['markNew' => $isNew, 'useSetters' => false],
        ) extends Thought {
            public int $urlReads = 0;

            protected function _getUrl(): string
            {
                $this->urlReads++;

                return 'http://localhost/t/testword';
            }
        };

        $this->Thoughts->afterSave(new Event('Model.afterSave'), $thought, []);

        $this->assertSame($expectedUrlReads, $thought->urlReads);
    }

    /**
     * @return void
     */
    public function testAfterDeleteDispatchesThoughtDeletedEvent(): void
    {
        $thought = $this->Thoughts->get(1);
        $received = [];
        $this->Thoughts->getEventManager()->on(
            'Model.Thought.deleted',
            function (EventInterface $event, $entity) use (&$received): void {
                $received[] = [$event->getSubject(), $entity];
            },
        );

        $this->Thoughts->afterDelete(new Event('Model.afterDelete'), $thought);

        $this->assertSame([[$this->Thoughts, $thought]], $received);
    }

    /**
     * @return void
     */
    public function testCountContainingWordCountsVisibleThoughtBodies(): void
    {
        $this->insertThought(['thought' => 'I like pineapple.']);
        $this->insertThought(['thought' => 'PINEAPPLE is great.']);
        $this->insertThought(['thought' => 'pineapple', 'hidden' => 1]);
        $this->insertThought(['thought' => 'I like mango.', 'word' => 'pineapple']);

        $this->assertSame(2, $this->Thoughts->countContainingWord(' Pine-Apple! '));
    }

    /**
     * @return void
     */
    public function testCountContainingWordCanExcludeThought(): void
    {
        $excluded = $this->insertThought(['thought' => 'pineapple']);
        $this->insertThought(['thought' => 'pineapple']);

        $this->assertSame(1, $this->Thoughts->countContainingWord('pineapple', $excluded));
    }

    /**
     * @return void
     */
    public function testGetThoughtsForReformattingFindsMissingAndOutdatedFormatting(): void
    {
        $this->deleteAllThoughts();
        $missing = $this->insertThought(['created' => '2020-01-01 00:00:00']);
        $outdated = $this->insertThought(['created' => '2021-01-01 00:00:00', 'formatting_key' => 'outdated']);
        $current = $this->insertThought();
        $this->Thoughts->updateAll(
            ['formatting_key' => $this->Thoughts->getPopulatedThoughtwordHash()],
            ['id' => $current],
        );

        $ids = $this->Thoughts->getThoughtsForReformatting()->all()->extract('id')->toList();

        $this->assertSame([$outdated, $missing], $ids, 'Expected stale thoughts only, newest first');
    }

    /**
     * @return void
     */
    public function testGetThoughtsForReformattingAppliesLimit(): void
    {
        $this->insertThought();

        $this->assertCount(1, $this->Thoughts->getThoughtsForReformatting(1)->all());
    }

    /**
     * @return void
     */
    public function testReformatStaleThoughts(): void
    {
        $this->setupLog('info');
        $this->Thoughts->updateAll(['thought' => 'A **bold** idea'], ['id' => 1]);

        $this->Thoughts->reformatStaleThoughts();

        $thought = $this->Thoughts->get(1);
        $this->assertStringContainsString('<strong>bold</strong>', $thought->formatted_thought);
        $this->assertSame($this->Thoughts->getPopulatedThoughtwordHash(), $thought->formatting_key);
        $this->assertLogMessageContains('info', 'Refreshed formatting for thought 1');
    }

    /**
     * @return void
     */
    public function testReformatStaleThoughtsWithNothingToDo(): void
    {
        $this->Thoughts->reformatStaleThoughts();
        $this->setupLog('info');

        $this->Thoughts->reformatStaleThoughts();

        $this->assertLogMessageContains('info', 'No stale thoughts found.');
    }

    /**
     * @return void
     */
    public function testGetAllIdsIgnoresHiddenThoughts(): void
    {
        $visible = $this->insertThought();
        $this->insertThought(['hidden' => 1]);

        $this->assertEqualsCanonicalizing([1, $visible], array_keys($this->Thoughts->getAllIds()));
        $this->assertEqualsCanonicalizing([1, $visible], array_values($this->Thoughts->getAllIds()));
    }

    /**
     * With a block size of one and no repeated words, the output of the Markov chain is predictable
     *
     * @return void
     */
    public function testGenerate(): void
    {
        $result = $this->Thoughts->generate('one two three four five six seven eight', 1, 3);

        $this->assertSame('one two three four', trim($result));
    }

    /**
     * @return void
     */
    public function testGenerateReturnsPlainText(): void
    {
        $result = $this->Thoughts->generate('**one** two three four five six seven eight', 1, 3);

        $this->assertSame('one two three four', trim($result));
    }

    /**
     * @return void
     */
    public function testGenerateFromUserOnlyUsesTheirVisibleSignedThoughts(): void
    {
        $userId = $this->insertUser();
        $this->insertThought(['user_id' => $userId, 'thought' => 'one two three four five six seven eight']);
        $this->insertThought(['user_id' => $userId, 'thought' => 'anonymous words here', 'anonymous' => 1]);
        $this->insertThought(['user_id' => $userId, 'thought' => 'hidden words here', 'hidden' => 1]);
        $this->insertThought(['user_id' => 1, 'thought' => 'other words here']);

        $result = $this->Thoughts->generateFromUser($userId, 1, 3);

        $this->assertSame('one two three four', trim($result));
    }

    /**
     * @return void
     */
    public function testGenerateFromAllIgnoresHiddenThoughts(): void
    {
        $this->deleteAllThoughts();
        $this->insertThought(['thought' => 'one two three four five six seven eight']);
        $this->insertThought(['thought' => 'hidden words here', 'hidden' => 1]);

        $result = $this->Thoughts->generateFromAll(10, 1, 3);

        $this->assertSame('one two three four', trim($result));
    }

    /**
     * @return void
     */
    public function testGetUnpopulatedWordsReturnsMostUsedFirst(): void
    {
        $this->deleteAllThoughts();
        $this->insertThought(['word' => 'apple', 'thought' => 'Apple banana, banana! cherry']);
        $this->insertThought(['word' => 'apple', 'thought' => "banana\ncherry date -- apple"]);

        $words = array_values($this->Thoughts->getUnpopulatedWords());

        $this->assertSame(['banana', 'cherry', 'date'], $words);
    }

    /**
     * @return void
     */
    public function testGetSuggestedWordsReturnsRequestedNumberOfUnpopulatedWords(): void
    {
        $this->deleteAllThoughts();
        $this->insertThought(['word' => 'apple', 'thought' => 'apple banana cherry date']);

        $words = $this->Thoughts->getSuggestedWords(2);

        $this->assertCount(2, $words);
        $this->assertSame([], array_diff($words, ['banana', 'cherry', 'date']));
        $this->assertCount(2, array_unique($words));
    }

    /**
     * @return void
     */
    public function testGetSuggestedWordsOnlyChoosesFromTopWords(): void
    {
        $this->deleteAllThoughts();
        $this->insertThought(['word' => 'apple', 'thought' => 'banana banana banana cherry cherry date']);

        $words = $this->Thoughts->getSuggestedWords(2, 2);

        $this->assertEqualsCanonicalizing(['banana', 'cherry'], $words);
    }

    /**
     * @return void
     */
    public function testGetSuggestedWordsRejectsCountAboveSearchLimit(): void
    {
        $this->expectException(InternalErrorException::class);

        $this->Thoughts->getSuggestedWords(3, 2);
    }

    /**
     * @return void
     */
    public function testFindWithQuestions(): void
    {
        $question = $this->insertThought(['thought' => 'Is this a question? Yes.']);
        $this->insertThought(['thought' => 'This is not.']);
        $this->insertThought(['thought' => 'Is this hidden?', 'hidden' => 1]);

        $ids = $this->Thoughts->find('withQuestions')->all()->extract('id')->toList();

        $this->assertSame([$question], $ids);
    }

    /**
     * @return void
     */
    public function testGetIdsWithQuestions(): void
    {
        $first = $this->insertThought(['thought' => 'Why?']);
        $second = $this->insertThought(['thought' => 'How?']);

        $this->assertEqualsCanonicalizing([$first, $second], $this->Thoughts->getIdsWithQuestions());
    }

    /**
     * @return void
     */
    private function deleteAllThoughts(): void
    {
        $this->Thoughts->deleteAll(['1 = 1']);
    }

    /**
     * Adds two thoughts that are newer than anything in the fixtures, one of which has the most recent activity
     *
     * @return void
     */
    private function insertActivity(): void
    {
        $this->insertThought(['word' => 'middle', 'created' => '2021-01-01 00:00:00']);
        $this->insertThought(['word' => 'newest', 'created' => '2022-01-01 00:00:00']);
    }

    /**
     * @param string $word Thoughtword being linked to
     * @param string $text Link text
     * @return string
     */
    private function link(string $word, string $text): string
    {
        $url = Router::url(['controller' => 'Thoughts', 'action' => 'word', $word, 'plugin' => false]);

        return '<a href="' . $url . '" class="thoughtword">' . $text . '</a>';
    }

    /**
     * @param array<string, mixed> $data
     * @return \App\Model\Entity\Thought
     */
    private function makeThought(array $data): Thought
    {
        return new Thought($data, ['useSetters' => false]);
    }
}
