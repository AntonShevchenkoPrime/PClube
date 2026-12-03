<?php

namespace App\Http\Controllers;

use App\Models\GamesLibrary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class GameController extends Controller
{
    public function catalog(Request $request): View
    {
        $editor = $request->user()?->can('manage-club') && $request->integer('edit') > 0
            ? GamesLibrary::findOrFail($request->integer('edit'))
            : null;

        return view('games', [
            'games' => GamesLibrary::where('is_visible', true)->orderBy('id')->get(),
            'editor' => $editor,
            'details' => $request->integer('game') > 0
                ? GamesLibrary::where('is_visible', true)->findOrFail($request->integer('game'))
                : null,
        ]);
    }

    public function index(): View
    {
        return view('management.games.index', ['games' => GamesLibrary::orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('management.games.form', ['game' => new GamesLibrary(['is_visible' => true])]);
    }

    public function edit(GamesLibrary $game): View
    {
        return view('management.games.form', ['game' => $game]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new GamesLibrary);
    }

    public function update(Request $request, GamesLibrary $game): RedirectResponse
    {
        return $this->save($request, $game);
    }

    public function visibility(Request $request, GamesLibrary $game): RedirectResponse
    {
        $request->validate(['is_visible' => 'required|boolean']);
        $visible = $request->boolean('is_visible');
        $message = $visible ? 'Игра снова доступна в каталоге.' : 'Игра скрыта из каталога.';

        DB::transaction(function () use ($request, $game, $visible): void {
            $current = GamesLibrary::lockForUpdate()->findOrFail($game->id);
            if ($current->is_visible !== $visible) {
                $current->update(['is_visible' => $visible]);
                $this->record($request, $current, $visible ? 'Показана в каталоге' : 'Скрыта из каталога');
            }
        }, 3);

        return to_route('management.games.index')->with('success', $message);
    }

    public function destroy(Request $request, GamesLibrary $game): RedirectResponse
    {
        $image = DB::transaction(function () use ($request, $game): ?string {
            $current = GamesLibrary::lockForUpdate()->findOrFail($game->id);
            $this->record($request, $current, 'Удалена');
            $current->delete();

            return $current->image;
        }, 3);
        $this->deleteUpload($image);

        return to_route('management.games.index')->with('success', 'Игра удалена.');
    }

    private function save(Request $request, GamesLibrary $game): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(GamesLibrary::class, 'name')->ignore($game->id)],
            'category' => 'required|string|max:255',
            'tag' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'rating' => 'nullable|string|max:255',
            'state' => 'required|string|max:255',
            'is_visible' => 'sometimes|boolean',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
        ], [
            'name.required' => 'Введите название игры.',
            'name.unique' => 'Игра с таким названием уже есть.',
            'category.required' => 'Укажите платформы.',
            'state.required' => 'Укажите состояние игры.',
            'image.uploaded' => 'Не удалось загрузить обложку. Допустимый размер — до 2 МБ.',
            'image.max' => 'Размер обложки не должен превышать 2 МБ.',
            'image.image' => 'Выберите изображение.',
            'image.mimes' => 'Выберите JPG, PNG или WebP.',
            'max' => 'Текст должен содержать не более :max символов.',
        ]);

        unset($data['image']);
        $upload = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $upload = 'game-'.Str::uuid().'.'.$file->extension();
            $file->move(public_path('images'), $upload);
            $data['image'] = $upload;
        }

        $creating = ! $game->exists;
        try {
            $previous = DB::transaction(function () use ($request, $game, $creating, $data): ?string {
                $current = $creating ? new GamesLibrary(['tag' => '', 'description' => '']) : GamesLibrary::lockForUpdate()->findOrFail($game->id);
                foreach (['tag', 'description'] as $field) {
                    if (array_key_exists($field, $data) && $data[$field] === null) {
                        $data[$field] = '';
                    }
                }
                $previous = $current->image;
                $visibility = $current->is_visible;
                $current->fill($data)->save();
                $action = match (true) {
                    $creating => 'Добавлена',
                    $visibility !== $current->is_visible => $current->is_visible ? 'Показана в каталоге' : 'Скрыта из каталога',
                    default => 'Изменена',
                };
                $this->record($request, $current, $action);

                return $previous;
            }, 3);
        } catch (Throwable $exception) {
            $this->deleteUpload($upload);
            throw $exception;
        }

        if ($upload) {
            $this->deleteUpload($previous);
        }

        $destination = $request->input('return_to') === 'catalog' ? 'games' : 'management.games.index';

        return to_route($destination)->with('success', $creating ? 'Игра добавлена.' : 'Изменения игры сохранены.');
    }

    private function record(Request $request, GamesLibrary $game, string $action): void
    {
        DB::table('game_activity')->insert([
            'actor' => $request->user()->name,
            'game' => $game->name,
            'action' => $action,
            'created_at' => now(),
        ]);
    }

    private function deleteUpload(?string $image): void
    {
        if ($image && preg_match('/^game-[\da-f-]{36}\.(?:jpe?g|png|webp)$/i', $image)) {
            File::delete(public_path('images/'.$image));
        }
    }
}
