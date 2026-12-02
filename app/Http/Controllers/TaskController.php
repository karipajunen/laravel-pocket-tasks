<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(): View
    {
        return view('tasks.index', [
            'tasks' => Task::query()->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string'],
        ], [
            'title.required' => 'Kirjoita tehtävän otsikko.',
            'title.string' => 'Otsikon pitää olla tekstiä.',
        ]);

        try {
            Task::query()->create($validated);
        } catch (QueryException $exception) {
            report($exception);

            return to_route('tasks.index')
                ->withInput($validated)
                ->withErrors(['title' => 'Tallennus epäonnistui. Yritä uudelleen.']);
        }

        return to_route('tasks.index');
    }
}
