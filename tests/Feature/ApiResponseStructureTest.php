<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Article;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Queue::fake();
});

// =============================================
// V1 articles endpoint returns data structure
// =============================================
test('v1 articles endpoint returns data structure', function () {
    $user = User::factory()->create();
    Article::factory()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);

    $response = $this->actingAs($user)->getJson('/api/v1/articles');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'id',
                         'title',
                         'content',
                         'writer_name',
                         'published_at',
                     ]
                 ]
             ]);
});

// =============================================
// V2 articles endpoint returns data and meta structure
// =============================================
test('v2 articles endpoint returns data and meta structure', function () {
    $user = User::factory()->create();
    Article::factory()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);

    $response = $this->actingAs($user)->getJson('/api/v2/articles');

    $response->assertStatus(200)
             ->assertJsonStructure([
                 'data' => [
                     '*' => [
                         'id',
                         'title',
                         'content',
                         'writer_name',
                         'published_at',
                         'tags',
                         'comments_count',
                         'reading_time',
                     ]
                 ],
                 'meta' => [
                     'current_page',
                     'last_page',
                     'per_page',
                     'total',
                 ]
             ]);
});

// =============================================
// Article response does not expose sensitive data
// =============================================
test('article response does not expose sensitive data', function () {
    $user = User::factory()->create();
    Article::factory()->create([
        'user_id' => $user->id,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $response = $this->actingAs($user)->getJson('/api/v1/articles');

    $response->assertStatus(200);

    $responseData = $response->json();
    
    $this->assertArrayNotHasKey('password', $responseData['data'][0] ?? []);
    
    foreach ($responseData['data'] ?? [] as $articleItem) {
        $this->assertArrayNotHasKey('password', $articleItem);
        if (isset($articleItem['writer'])) {
            $this->assertArrayNotHasKey('password', $articleItem['writer']);
        }
    }
});

// =============================================
// V2 article response includes enriched data
// =============================================
test('v2 article response includes tags comments_count and reading_time', function () {
    $writer = User::factory()->create(['role' => 'writer']);
    $tag = Tag::factory()->create(['name' => 'Technology']);
    
    $article = Article::factory()->create([
        'user_id' => $writer->id,
        'status' => 'published',
        'content' => str_repeat('Word content here. ', 50),
        'published_at' => now(),
    ]);
    
    $article->tags()->attach($tag->id);

    $response = $this->actingAs($writer)->getJson('/api/v2/articles');

    $response->assertStatus(200);

    $firstArticle = $response->json('data.0');

    $this->assertArrayHasKey('tags', $firstArticle);
    $this->assertArrayHasKey('comments_count', $firstArticle);
    $this->assertArrayHasKey('reading_time', $firstArticle);
    
    $this->assertGreaterThanOrEqual(1, $firstArticle['reading_time']);
});