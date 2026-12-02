<!DOCTYPE html>
<html lang="fi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Tehtävälista</title>
        <style>
            body {
                margin: 0;
                font: 1rem/1.5 system-ui, sans-serif;
            }

            main {
                max-width: 36rem;
                margin: 3rem auto;
                padding: 0 1rem;
            }

            label {
                display: block;
            }

            input, button {
                font: inherit;
                padding: 0.4rem 0.6rem;
            }

            input[type="text"] {
                box-sizing: border-box;
                width: 100%;
                margin: 0.25rem 0 0.75rem;
            }

            #title-error {
                color: #a32121;
                margin: 0 0 0.75rem;
            }

            section {
                margin-top: 2rem;
                overflow-wrap: anywhere;
            }
        </style>
    </head>
    <body>
        <main>
            <h1>Tehtävälista</h1>

            <form method="POST" action="{{ route('tasks.store') }}">
                @csrf
                @php($title = old('title'))
                <label for="title">Otsikko</label>
                <input id="title" name="title" type="text" value="{{ is_string($title) ? $title : '' }}"
                    @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @error('title')
                    <p id="title-error">{{ $message }}</p>
                @enderror
                <button type="submit">Tallenna</button>
            </form>

            <section>
                <h2>Tallennetut tehtävät</h2>
                @if ($tasks === null)
                    <p role="status">Tallennettuja tehtäviä ei voida juuri nyt näyttää.</p>
                @elseif ($tasks->isEmpty())
                    <p>Ei vielä tehtäviä.</p>
                @else
                    <ul>
                        @foreach ($tasks as $task)
                            <li>{{ $task->title }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </main>
    </body>
</html>
