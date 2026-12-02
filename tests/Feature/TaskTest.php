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
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => 'file:tasks-'.bin2hex(random_bytes(8)).'?mode=memory&cache=shared',
        ]);
        DB::purge('sqlite');
    }

    public function test_a_task_is_saved_and_both_tasks_are_listed_once_on_a_fresh_connection(): void
    {
        $page = $this->get('/');
        $this->assertListedTitles($page, []);

        $titles = [];
        foreach (['Varaa aika <huoltoon>', 'Osta maitoa'] as $title) {
            $response = $this->submitTaskForm($page, "  {$title}  ")->assertRedirect('/');
            $this->assertContains($response->getStatusCode(), [302, 303]);
            $this->assertDatabaseHas('tasks', ['title' => $title]);

            $titles[] = $title;
            $page = $this->browserPage($response);
            $this->assertListedTitles($page, $titles);
        }

        // Hold the writer open to keep the shared in-memory database alive.
        $writer = DB::connection()->getPdo();
        DB::purge();

        $this->assertListedTitles($this->get('/'), $titles);
        $this->assertNotSame($writer, DB::connection()->getPdo());
        $this->assertDatabaseCount('tasks', 2);
    }

    #[TestWith([''])]
    #[TestWith(['   '])]
    #[TestWith([['otsikko']])]
    public function test_an_invalid_title_shows_an_error_without_saving(string|array $title): void
    {
        Task::query()->create(['title' => 'Aiempi tehtävä']);
        DB::beforeExecuting(fn (string $sql) => $this->assertDoesNotMatchRegularExpression('/^\s*insert\b.*\btasks\b/is', $sql));

        $response = $this->submitTaskForm($this->get('/'), $title)
            ->assertRedirect('/')
            ->assertSessionHasErrors('title');

        $this->assertTitleFeedback($this->browserPage($response));
        $this->assertSame(['Aiempi tehtävä'], Task::query()->pluck('title')->all());
    }

    public function test_a_read_only_database_keeps_the_title_for_a_successful_retry(): void
    {
        $title = 'Varaa "huolto"';
        $page = $this->get('/');
        DB::statement('PRAGMA query_only = ON');

        try {
            $retry = $this->assertRetryForm($this->submitTaskForm($page, $title), $title);
        } finally {
            DB::statement('PRAGMA query_only = OFF');
        }

        $this->assertListedTitles($this->browserPage($this->submitTaskForm($retry)), [$title]);
        $this->assertSame([$title], Task::query()->pluck('title')->all());
    }

    public function test_an_unavailable_database_keeps_the_title_and_explains_the_missing_list(): void
    {
        Task::query()->create(['title' => 'Aiempi tehtävä']);
        $page = $this->get('/');
        $title = 'Kirjoita muistiinpanot';
        $writer = DB::connection()->getPdo();
        $database = config('database.connections.sqlite.database');
        $missingFile = database_path('missing-'.bin2hex(random_bytes(8)).'.sqlite');
        $this->assertFileDoesNotExist($missingFile);

        config(['database.connections.sqlite.database' => $missingFile]);
        DB::purge();

        try {
            $retry = $this->assertRetryForm($this->submitTaskForm($page, $title), $title);
            $notice = $this->document($retry)->querySelector('[role="status"]');
            $this->assertNotNull($notice);
            $this->assertNotSame('', $this->visibleText($notice));
        } finally {
            config(['database.connections.sqlite.database' => $database]);
            DB::purge();
            DB::connection()->setPdo($writer);
        }

        $this->assertListedTitles($this->browserPage($this->submitTaskForm($retry)), ['Aiempi tehtävä', $title]);
    }

    public function test_an_expired_form_keeps_the_title_without_saving_until_retried(): void
    {
        $page = $this->get('/');
        $title = 'Täydennä ohje';
        $this->app['session']->driver()->invalidate();

        $retry = $this->assertRetryForm($this->submitTaskForm($page, $title), $title);
        $retry->assertSee('Istunto vanheni.');
        $this->assertDatabaseCount('tasks', 0);

        $this->assertListedTitles($this->browserPage($this->submitTaskForm($retry)), [$title]);
    }

    private function submitTaskForm(TestResponse $page, string|array|null $title = null): TestResponse
    {
        $input = $this->titleInput($this->document($page));
        $form = $input->closest('form');
        $this->assertNotNull($form);

        $submit = $form->querySelector(':is(button:not([type]), button[type="submit" i], input[type="submit" i]):not([disabled])');
        $this->assertNotNull($submit);
        $this->assertNull($submit->closest('[hidden], fieldset[disabled]'));

        $data = ['title' => $title ?? $input->getAttribute('value') ?? ''];
        foreach ($form->querySelectorAll('input[type="hidden" i][name]:not([disabled], fieldset[disabled] *)') as $field) {
            $data[$field->getAttribute('name')] = $field->getAttribute('value') ?? '';
        }
        if ($submit->getAttribute('name')) {
            $data[$submit->getAttribute('name')] = $submit->getAttribute('value') ?? '';
        }

        $method = $submit->getAttribute('formmethod') ?? $form->getAttribute('method') ?? 'get';
        $action = $submit->getAttribute('formaction') ?? $form->getAttribute('action');

        $this->from($page->baseRequest->getUri());

        return $this->requestFromPage($page, strtoupper($method), $action ?: $page->baseRequest->getUri(), $data);
    }

    private function browserPage(TestResponse $response): TestResponse
    {
        $status = $response->getStatusCode();
        if (! in_array($status, [301, 302, 303, 307, 308], true)) {
            return $response;
        }

        $preservesMethod = in_array($status, [307, 308], true);

        return $this->requestFromPage(
            $response,
            $preservesMethod ? $response->baseRequest->getMethod() : 'GET',
            $response->headers->get('Location'),
            $preservesMethod ? $response->baseRequest->request->all() : [],
        );
    }

    private function requestFromPage(TestResponse $page, string $method, string $url, array $data): TestResponse
    {
        $session = $page->getCookie(config('session.cookie'), decrypt: false);
        $this->withUnencryptedCookie($session->getName(), $session->getValue());

        return $this->call($method, $url, $data, $this->prepareCookiesForRequest());
    }

    private function assertListedTitles(TestResponse $page, array $expected): void
    {
        $titles = [];
        foreach ($this->document($page->assertOk())->querySelectorAll('li') as $item) {
            $titles[] = $this->visibleText($item);
        }

        $this->assertSame($expected, array_values(array_filter($titles, fn (string $title) => $title !== '')));
    }

    private function assertRetryForm(TestResponse $response, string $title): TestResponse
    {
        $page = $this->browserPage($response);
        $input = $this->assertTitleFeedback($page);
        $this->assertSame($title, $input->getAttribute('value'));

        return $page;
    }

    private function assertTitleFeedback(TestResponse $page): Element
    {
        $document = $this->document($page);
        $input = $this->titleInput($document);
        $this->assertSame('true', $input->getAttribute('aria-invalid'));

        $feedback = $document->getElementById($input->getAttribute('aria-describedby') ?? '');
        $this->assertNotNull($feedback);
        $this->assertNotSame('', $this->visibleText($feedback));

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
        return HTMLDocument::createFromString($page->getContent(), LIBXML_NOERROR);
    }

    private function visibleText(Element $element): string
    {
        $hidden = '[hidden], [aria-hidden="true"]';
        if ($element->closest($hidden) !== null) {
            return '';
        }

        foreach ($element->querySelectorAll($hidden) as $child) {
            $child->remove();
        }

        return trim($element->textContent);
    }
}
