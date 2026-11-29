<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Film;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class FavoriteController extends Controller
{
    /** Batas favorit per pengguna (aturan bisnis di PRD.md). */
    public const MAX_FAVORITES = 5;

    /** POST /api/films/{film}/favorite */
    public function store(Request $request, Film $film): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $film) {
            // Kunci baris user: dua request bersamaan dari user yang sama diproses
            // bergantian, sehingga cek batas dan insert tidak bisa saling menyalip.
            User::whereKey($user->id)->lockForUpdate()->first();

            if ($user->favoriteFilms()->whereKey($film->id)->exists()) {
                return response()->json(['message' => 'Film sudah ada di daftar favorit.'], 409);
            }

            if ($user->favoriteFilms()->count() >= self::MAX_FAVORITES) {
                Log::warning('Favorite limit reached', [
                    'event' => 'favorite.limit_reached',
                    'actor_id' => $user->id,
                    'action' => 'favorite film',
                    'film_id' => $film->id,
                    'reason' => 'user already has '.self::MAX_FAVORITES.' favorites',
                ]);

                throw ValidationException::withMessages([
                    'favorite' => 'Maksimal '.self::MAX_FAVORITES.' film favorit.',
                ]);
            }

            $user->favoriteFilms()->attach($film->id);

            Log::info('Film favorited', [
                'event' => 'favorite.added',
                'actor_id' => $user->id,
                'action' => 'favorite film',
                'film_id' => $film->id,
                'reason' => 'user added film to favorites',
            ]);

            return response()->json([
                'message' => 'Film ditambahkan ke favorit.',
                'film_id' => $film->id,
                'favorites_count' => $user->favoriteFilms()->count(),
            ], 201);
        });
    }

    /** DELETE /api/films/{film}/favorite */
    public function destroy(Request $request, Film $film): JsonResponse
    {
        $user = $request->user();

        if ($user->favoriteFilms()->detach($film->id) === 0) {
            return response()->json(['message' => 'Film tidak ada di daftar favorit.'], 404);
        }

        Log::info('Film unfavorited', [
            'event' => 'favorite.removed',
            'actor_id' => $user->id,
            'action' => 'unfavorite film',
            'film_id' => $film->id,
            'reason' => 'user removed film from favorites',
        ]);

        return response()->json([
            'message' => 'Film dihapus dari favorit.',
            'film_id' => $film->id,
            'favorites_count' => $user->favoriteFilms()->count(),
        ]);
    }
}