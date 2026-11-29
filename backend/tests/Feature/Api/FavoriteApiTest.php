<?php

namespace Tests\Feature\Api;

use App\Models\Film;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FavoriteApiTest extends TestCase
{
    use RefreshDatabase;

    private function login(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function favoritkan(Film $film): TestResponse
    {
        return $this->postJson("/api/films/{$film->id}/favorite");
    }

    /** @param iterable<Film> $films */
    private function favoritkanSemua(iterable $films): void
    {
        foreach ($films as $film) {
            $this->favoritkan($film)->assertStatus(201);
        }
    }

    private function jumlahFavorit(User $user): int
    {
        return DB::table('favorite_films')->where('user_id', $user->id)->count();
    }

    /** AC-6 */
    public function test_tanpa_token_favorit_ditolak_401(): void
    {
        $film = Film::factory()->create();

        $this->postJson("/api/films/{$film->id}/favorite")->assertStatus(401);
        $this->deleteJson("/api/films/{$film->id}/favorite")->assertStatus(401);
        $this->getJson('/api/films')->assertStatus(401);

        $this->assertDatabaseCount('favorite_films', 0);
    }

    /** AC-1 */
    public function test_user_menambah_favorit_201(): void
    {
        $user = $this->login();
        $film = Film::factory()->create();

        $this->favoritkan($film)
            ->assertStatus(201)
            ->assertJson(['film_id' => $film->id, 'favorites_count' => 1]);

        $this->assertDatabaseHas('favorite_films', [
            'user_id' => $user->id,
            'film_id' => $film->id,
        ]);
    }

    /** AC-2: aturan bisnis utama, favorit ke-6 ditolak */
    public function test_favorit_keenam_ditolak_422(): void
    {
        $user = $this->login();
        $films = Film::factory()->count(6)->create();

        $this->favoritkanSemua($films->take(5));

        $this->favoritkan($films[5])
            ->assertStatus(422)
            ->assertJsonValidationErrors('favorite')
            ->assertJsonFragment(['message' => 'Maksimal 5 film favorit.']);

        $this->assertSame(5, $this->jumlahFavorit($user));
        $this->assertDatabaseMissing('favorite_films', [
            'user_id' => $user->id,
            'film_id' => $films[5]->id,
        ]);
    }

    /** AC-3 */
    public function test_film_sama_dua_kali_ditolak_409(): void
    {
        $user = $this->login();
        $film = Film::factory()->create();

        $this->favoritkan($film)->assertStatus(201);
        $this->favoritkan($film)
            ->assertStatus(409)
            ->assertJson(['message' => 'Film sudah ada di daftar favorit.']);

        $this->assertSame(1, $this->jumlahFavorit($user));
    }

    /** AC-4 */
    public function test_favorit_antar_user_independen(): void
    {
        $a = $this->login();
        $films = Film::factory()->count(6)->create();
        $this->favoritkanSemua($films->take(5));

        $b = $this->login();
        $this->favoritkan($films[0])
            ->assertStatus(201)
            ->assertJson(['favorites_count' => 1]);

        $this->assertSame(5, $this->jumlahFavorit($a));
        $this->assertSame(1, $this->jumlahFavorit($b));

        $data = collect($this->getJson('/api/films')->assertOk()->json())->keyBy('id');
        $this->assertTrue($data[$films[0]->id]['is_favorite'] ?? null);  // difavoritkan B
        $this->assertFalse($data[$films[1]->id]['is_favorite'] ?? null); // hanya difavoritkan A
    }

    /** AC-5 */
    public function test_hapus_favorit_membebaskan_slot(): void
    {
        $user = $this->login();
        $films = Film::factory()->count(6)->create();
        $this->favoritkanSemua($films->take(5));

        $this->deleteJson("/api/films/{$films[0]->id}/favorite")
            ->assertOk()
            ->assertJson(['film_id' => $films[0]->id, 'favorites_count' => 4]);

        $this->favoritkan($films[5])
            ->assertStatus(201)
            ->assertJson(['favorites_count' => 5]);

        $this->assertSame(5, $this->jumlahFavorit($user));
    }

    /** AC-7 */
    public function test_index_menandai_is_favorite_milik_sendiri(): void
    {
        $this->login();
        $films = Film::factory()->count(3)->create();
        $this->favoritkanSemua([$films[0], $films[2]]);

        $data = collect($this->getJson('/api/films')->assertOk()->assertJsonCount(3)->json())
            ->keyBy('id');

        $this->assertTrue($data[$films[0]->id]['is_favorite'] ?? null);
        $this->assertFalse($data[$films[1]->id]['is_favorite'] ?? null);
        $this->assertTrue($data[$films[2]->id]['is_favorite'] ?? null);
    }

    /** AC-8: cascade di level database */
    public function test_hapus_film_ikut_menghapus_favoritnya(): void
    {
        $user = $this->login();
        $film = Film::factory()->create();
        $this->favoritkan($film)->assertStatus(201);

        $this->deleteJson("/api/films/{$film->id}")->assertOk();

        $this->assertDatabaseMissing('favorite_films', ['film_id' => $film->id]);
        $this->assertSame(0, $this->jumlahFavorit($user));
    }

    /** AC-9 */
    public function test_film_tidak_ada_atau_bukan_favorit_404(): void
    {
        $this->login();
        $favorit = Film::factory()->create();
        $bukanFavorit = Film::factory()->create();

        // Langkah positif dulu: tanpa ini, tes 404 akan hijau sebelum fitur ada
        // karena rute yang belum dibuat pun menjawab 404.
        $this->favoritkan($favorit)->assertStatus(201);

        $this->postJson('/api/films/9999/favorite')
            ->assertStatus(404)
            ->assertJsonStructure(['message']);

        $this->deleteJson("/api/films/{$bukanFavorit->id}/favorite")
            ->assertStatus(404)
            ->assertJson(['message' => 'Film tidak ada di daftar favorit.']);
    }
}