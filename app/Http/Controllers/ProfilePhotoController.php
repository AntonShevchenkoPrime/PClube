<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfilePhotoController extends Controller
{
    public function show(Request $request): StreamedResponse
    {
        return $this->photo($request->user());
    }

    public function staffPhoto(User $user): StreamedResponse
    {
        abort_unless(User::staffRoleFor($user->email) !== null, 404);

        return $this->photo($user);
    }

    private function photo(User $user): StreamedResponse
    {
        $path = $user->avatar_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => [
                'required',
                'image', 'mimes:jpg,jpeg,png', 'max:2048',
                'dimensions:max_width=4096,max_height=4096',
            ],
        ], [
            'avatar.required' => 'Выберите фотографию.',
            'avatar.uploaded' => 'Не удалось загрузить файл. Выберите JPG или PNG размером до 2 МБ.',
            'avatar.max' => 'Размер фотографии не должен превышать 2 МБ.',
            'avatar.image' => 'Выберите фотографию в формате JPG или PNG.',
            'avatar.mimes' => 'Поддерживаются только фотографии JPG и PNG.',
            'avatar.dimensions' => 'Размер фотографии не должен превышать 4096 × 4096 пикселей.',
        ]);

        $path = $request->file('avatar')->store('avatars', 'local');
        if (! $path) {
            throw ValidationException::withMessages(['avatar' => 'Не удалось сохранить фотографию. Попробуйте ещё раз.']);
        }

        $disk = Storage::disk('local');
        try {
            $previous = DB::transaction(function () use ($request, $path): ?string {
                $user = User::lockForUpdate()->findOrFail($request->user()->id);
                $previous = $user->avatar_path;
                $user->forceFill(['avatar_path' => $path])->saveOrFail();

                return $previous;
            }, 3);
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        if ($previous) {
            $disk->delete($previous);
        }

        return to_route('cabinet', ['tab' => 'settings'])->with('avatar_status', 'Фотография обновлена.');
    }
}
