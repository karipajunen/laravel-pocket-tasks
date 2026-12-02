<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_task_is_saved_and_listed_once_after_reloading(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeHtml('<form method="POST" action="'.route('tasks.store').'">')
            ->assertSeeHtml('name="title"')
            ->assertSee('Tallenna')
            ->assertSee('Ei vielä tehtäviä.');

        $title = 'Varaa aika <huoltoon>';
        $response = $this->post('/tasks', ['title' => "  {$title}  "])
            ->assertRedirect('/');

        $this->assertDatabaseHas('tasks', ['title' => $title]);

        $taskItem = '<li>'.e($title).'</li>';
        $this->followRedirects($response)
            ->assertOk()
            ->assertSeeHtml($taskItem);

        $page = $this->get('/')->assertOk();

        $this->assertSame(1, substr_count($page->getContent(), $taskItem));
        $this->assertDatabaseCount('tasks', 1);
    }

    #[TestWith(['', 'Kirjoita tehtävän otsikko.'])]
    #[TestWith(['   ', 'Kirjoita tehtävän otsikko.'])]
    #[TestWith([['otsikko'], 'Otsikon pitää olla tekstiä.'])]
    public function test_an_invalid_title_shows_an_error_without_saving(string|array $title, string $message): void
    {
        Task::query()->create(['title' => 'Aiempi tehtävä']);

        $response = $this->from('/')->post('/tasks', ['title' => $title])
            ->assertRedirect('/');

        $session = $response->getCookie(config('session.cookie'));
        $this->withCookie($session->getName(), $session->getValue())->followRedirects($response)
            ->assertOk()
            ->assertSee($message)
            ->assertSeeHtml('<li>Aiempi tehtävä</li>');

        $this->assertDatabaseCount('tasks', 1);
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
        $response = $this->post('/tasks', ['title' => $title])
            ->assertRedirect('/');

        $session = $response->getCookie(config('session.cookie'));
        $this->withCookie($session->getName(), $session->getValue())->followRedirects($response)
            ->assertOk()
            ->assertSee('Tallennus epäonnistui. Yritä uudelleen.')
            ->assertSeeHtml('name="title" type="text" value="'.e($title).'"');

        $this->assertDatabaseCount('tasks', 0);
    }
}
