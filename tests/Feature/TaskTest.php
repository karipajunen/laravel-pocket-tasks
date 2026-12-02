<?php

namespace Tests\Feature;

use App\Models\Task;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        // Enable the CSRF check Laravel skips in the testing environment.
        $this->app->instance('env', 'local');
    }

    protected function beforeRefreshingDatabase(): void
    {
        config(['database.connections.sqlite.database' => 'file:tasks-'.bin2hex(random_bytes(8)).'?mode=memory&cache=shared']);
    }

    public function test_a_task_is_saved_and_both_tasks_are_listed_once_on_a_fresh_connection(): void
    {
        $existingTitle = 'Aiempi tehtävä';
        Task::query()->create(['title' => $existingTitle]);

        $title = 'Varaa aika <huoltoon>';
        $response = $this->submitTaskForm($this->get('/'), "  {$title}  ")->assertRedirect('/');
        $this->assertContains($response->getStatusCode(), [302, 303]);
        $this->assertDatabaseHas('tasks', ['title' => $title]);
        $this->assertListedTitles($this->followRedirects($response), [$existingTitle, $title]);

        // Hold the writer open to keep the shared in-memory database alive.
        $writer = DB::connection()->getPdo();
        DB::purge();

        $this->assertListedTitles($this->get('/'), [$existingTitle, $title]);
        $this->assertNotSame($writer, DB::connection()->getPdo());
        $this->assertDatabaseCount('tasks', 2);
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    #[TestWith([['otsikko']])]
    public function test_an_invalid_title_shows_an_error_without_saving(string|array $title): void
    {
        Task::query()->create(['title' => 'Aiempi tehtävä']);

        $response = $this->submitTaskForm($this->get('/'), $title)
            ->assertRedirect('/')
            ->assertSessionHasErrors('title');

        $this->assertTitleFeedback($this->followRedirects($response));
        $this->assertSame(['Aiempi tehtävä'], Task::query()->pluck('title')->all());
    }

    public function test_a_failed_insert_displays_an_error_and_keeps_the_title(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TEMP TRIGGER reject_task_insert
            BEFORE INSERT ON tasks
            BEGIN
                SELECT RAISE(ABORT, 'Test write failure');
            END;
            SQL);

        $title = 'Varaa "huolto"';
        $response = $this->submitTaskForm($this->get('/'), $title)->assertRedirect('/');

        $input = $this->assertTitleFeedback($this->followRedirects($response));
        $this->assertSame($title, $input->getAttribute('value'));
    }

    private function submitTaskForm(TestResponse $page, string|array $title): TestResponse
    {
        $input = $this->titleInput($this->document($page));
        $form = $input->closest('form');
        $this->assertNotNull($form);
        $this->assertSame('post', strtolower($form->getAttribute('method') ?? ''));

        $submit = $form->querySelector(':is(button:not([type]), button[type="submit" i], input[type="submit" i]):not([disabled])');
        $this->assertNotNull($submit);
        $this->assertNull($submit->closest('[hidden], fieldset[disabled]'));

        $data = ['title' => $title];
        foreach ($form->querySelectorAll('input[type="hidden" i][name]:not([disabled], fieldset[disabled] *)') as $field) {
            $data[$field->getAttribute('name')] = $field->getAttribute('value') ?? '';
        }
        if ($submit->getAttribute('name')) {
            $data[$submit->getAttribute('name')] = $submit->getAttribute('value') ?? '';
        }

        $session = $page->getCookie(config('session.cookie'), decrypt: false);

        return $this->withUnencryptedCookie($session->getName(), $session->getValue())
            ->from('/')
            ->post($form->getAttribute('action') ?? '/', $data);
    }

    private function assertListedTitles(TestResponse $page, array $expected): void
    {
        $titles = [];
        foreach ($this->document($page)->querySelectorAll('li') as $item) {
            $titles[] = trim($item->textContent);
        }

        $this->assertSame($expected, $titles);
    }

    private function assertTitleFeedback(TestResponse $page): Element
    {
        $document = $this->document($page);
        $input = $this->titleInput($document);
        $this->assertSame('true', $input->getAttribute('aria-invalid'));

        $feedback = $document->getElementById($input->getAttribute('aria-describedby') ?? '');
        $this->assertNotNull($feedback);
        $this->assertNull($feedback->closest('[hidden], [aria-hidden="true"]'));
        $this->assertNotSame('', trim($feedback->textContent));

        return $input;
    }

    private function titleInput(HTMLDocument $document): Element
    {
        $input = $document->querySelector('input[name="title"]:is(:not([type]), [type="text" i]):not([disabled], [readonly])');
        $this->assertNotNull($input);
        $this->assertNull($input->closest('[hidden], fieldset[disabled]'));

        return $input;
    }

    private function document(TestResponse $page): HTMLDocument
    {
        return HTMLDocument::createFromString($page->assertOk()->getContent(), LIBXML_NOERROR);
    }
}
