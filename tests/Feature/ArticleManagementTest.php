<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);


// =============================================
// 401 unauthenticated user cannot access articles list
// =============================================
test('unauthenticated user cannot access articles list', function () {
    $this->getJson('/api/v1/articles')
        ->assertStatus(401);
});

// =============================================
// 200 authenticated user can access articles list
// =============================================
test('authenticated user can access articles list', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/articles')
        ->assertStatus(200);
});

// =============================================
// 403 reader cannot create article
// =============================================
test('reader cannot create article', function () {
    $reader = User::factory()->create(['role' => 'reader']);

    $this->actingAs($reader)
        ->postJson('/api/v1/articles', [
            'title' => 'Test Article Title Here',
            'content' => str_repeat('Content for test article. ', 10),
            'status' => 'draft',
        ])
        ->assertStatus(403);
});

// =============================================
// 201 writer can create article
// =============================================
test('writer can create article', function () {
    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)
        ->postJson('/api/v1/articles', [
            'title' => 'test article title that is long enough',
            'content' => str_repeat('Content for test article. ', 10),
            'status' => 'draft',
        ])
        ->assertStatus(201);
});

// =============================================
// test validation - without title
// =============================================
test('article creation requires title', function () {
    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)
        ->postJson('/api/v1/articles', [
            'content' => str_repeat('Content for test article. ', 10),
            'status' => 'draft',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['title']);
});

// =============================================
// test validation - without content
// =============================================
test('article creation requires content', function () {
    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)
        ->postJson('/api/v1/articles', [
            'title' => 'test article title that is long enough',
            'status' => 'draft',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['content']);
});

// =============================================
// Verify article is saved to database
// =============================================
test('article is saved to database', function () {
    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)
        ->postJson('/api/v1/articles', [
            'title' => 'unique test article title for db',
            'content' => str_repeat('Content for test article. ', 10),
            'status' => 'draft',
        ]);

    $this->assertDatabaseHas('articles', [
        'title' => 'unique test article title for db',
        'user_id' => $writer->id,
    ]);
});

// =============================================
// only admin can delete article 
// =============================================
test('only admin can delete article', function () {
    $writer = User::factory()->create(['role' => 'writer']);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($writer)->postJson('/api/v1/articles', [
        'title' => 'article to be deleted',
        'content' => str_repeat('Content for test article. ', 10),
        'status' => 'draft',
    ]);

    $article = \App\Models\Article::latest()->first();

    // Writer tries to delete - 403
    $this->actingAs($writer)
        ->deleteJson("/api/v1/articles/{$article->id}")
        ->assertStatus(403);

    // Admin deletes - 200
    $this->actingAs($admin)
        ->deleteJson("/api/v1/articles/{$article->id}")
        ->assertStatus(200);

    $this->assertSoftDeleted('articles', [
        'id' => $article->id
    ]);
});
