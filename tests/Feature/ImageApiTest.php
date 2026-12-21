<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ImageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_png(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/images', [
            'image' => UploadedFile::fake()->create('photo.png', 100, 'image/png'),
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'created_at']]);

        $image = Image::query()->first();

        $this->assertNotNull($image);
        $this->assertSame($user->id, $image->user_id);
        $this->assertDatabaseHas('images', [
            'id' => $image->id,
            'user_id' => $user->id,
        ]);
        Storage::disk('local')->assertExists($image->path);
    }

    public function test_store_jpeg(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/images', [
            'image' => UploadedFile::fake()->create('photo.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertCreated();
        $this->assertDatabaseCount('images', 1);
    }

    public function test_store_rejects_invalid_type(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/images', [
            'image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $this->assertDatabaseCount('images', 0);
    }

    public function test_store_rejects_large_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/images', [
            'image' => UploadedFile::fake()->create('photo.jpg', 5121, 'image/jpeg'),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $this->assertDatabaseCount('images', 0);
    }

    public function test_store_requires_auth(): void
    {
        Storage::fake('local');

        $response = $this->postJson('/api/images', [
            'image' => UploadedFile::fake()->create('photo.png', 100, 'image/png'),
        ]);

        $response->assertUnauthorized();
    }

    public function test_index_returns_own_images(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Image::query()->create(['user_id' => $user->id, 'path' => 'images/own.webp', 'hash' => 'hash-own']);
        Image::query()->create(['user_id' => $otherUser->id, 'path' => 'images/other.webp', 'hash' => 'hash-other']);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/images');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', Image::query()->where('user_id', $user->id)->value('id'));
    }

    public function test_show_returns_own_image(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('images/test.webp', 'image-content');

        $user = User::factory()->create();
        $image = Image::query()->create([
            'user_id' => $user->id,
            'path' => 'images/test.webp',
            'hash' => 'hash-show',
        ]);

        Sanctum::actingAs($user);

        $response = $this->get('/api/images/'.$image->id);

        $response->assertOk();
    }

    public function test_show_forbids_other_user(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('images/other.webp', 'image-content');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $image = Image::query()->create([
            'user_id' => $otherUser->id,
            'path' => 'images/other.webp',
            'hash' => 'hash-other-show',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/images/'.$image->id);

        $response->assertNotFound();
    }

    public function test_destroy_deletes_image(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('images/delete-me.webp', 'image-content');

        $user = User::factory()->create();
        $image = Image::query()->create([
            'user_id' => $user->id,
            'path' => 'images/delete-me.webp',
            'hash' => 'hash-delete',
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/images/'.$image->id);

        $response->assertOk()
            ->assertJson(['message' => 'Image deleted']);

        $this->assertDatabaseMissing('images', ['id' => $image->id]);
        Storage::disk('local')->assertMissing('images/delete-me.webp');
    }

    public function test_destroy_keeps_shared_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('images/shared.webp', 'image-content');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $image = Image::query()->create([
            'user_id' => $user->id,
            'path' => 'images/shared.webp',
            'hash' => 'same-hash',
        ]);

        Image::query()->create([
            'user_id' => $otherUser->id,
            'path' => 'images/shared.webp',
            'hash' => 'same-hash',
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/images/'.$image->id);

        $response->assertOk();
        $this->assertDatabaseMissing('images', ['id' => $image->id]);
        Storage::disk('local')->assertExists('images/shared.webp');
    }

    public function test_destroy_forbids_other_user(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('images/other.webp', 'image-content');

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $image = Image::query()->create([
            'user_id' => $otherUser->id,
            'path' => 'images/other.webp',
            'hash' => 'hash-other-delete',
        ]);

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/images/'.$image->id);

        $response->assertNotFound();
        $this->assertDatabaseHas('images', ['id' => $image->id]);
        Storage::disk('local')->assertExists('images/other.webp');
    }

    public function test_store_deduplicates_image(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $content = str_repeat('same-image-content', 100);

        $first = $this->postJson('/api/images', [
            'image' => UploadedFile::fake()->createWithContent('photo.png', $content)->mimeType('image/png'),
        ]);
        $second = $this->postJson('/api/images', [
            'image' => UploadedFile::fake()->createWithContent('photo-copy.png', $content)->mimeType('image/png'),
        ]);

        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('images', 1);
    }
}
