<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

// ============================================
// Test that a writer can successfully upload an attachment to an article and receive the correct response
// =============================================
test('writer can upload attachment on article', function () {
    Storage::fake('public');

    $writer = User::factory()->create(['role' => 'writer']);
    $article = Article::factory()->create([
        'user_id' => $writer->id,
        'status' => 'draft',
    ]);

    $file = UploadedFile::fake()->create('document.pdf', 1024);

    // FIX: Updated endpoint path to include /api/v1 prefix to match the application routes
    $response = $this->actingAs($writer)->postJson("/api/v1/articles/{$article->id}/attachments", [
        'file' => $file,
    ]);

    $response->assertStatus(201)
             ->assertJson([
                 'success' => true,
                 'message' => 'Attachment uploaded successfully.',
             ]);
});

// =============================================
// Verify the uploaded file is correctly physically stored on the designated disk
//=============================================
test('file is saved on the correct disk', function () {
    Storage::fake('public');

    $writer = User::factory()->create(['role' => 'writer']);
    $article = Article::factory()->create([
        'user_id' => $writer->id,
        'status' => 'draft',
    ]);

    $file = UploadedFile::fake()->create('document.pdf', 1024);

    // FIX: Updated endpoint path with /api/v1 prefix
    $this->actingAs($writer)->postJson("/api/v1/articles/{$article->id}/attachments", [
        'file' => $file,
    ]);

    // Assert file tracking inside the virtualized public disk configuration
    Storage::disk('public')->assertExists('attachments/' . $file->hashName());
});

// =============================================
//Attachment record is saved in database linked to article
// =============================================
test('attachment record is saved in database linked to article', function () {
    Storage::fake('public');

    $writer = User::factory()->create(['role' => 'writer']);
    $article = Article::factory()->create([
        'user_id' => $writer->id,
        'status' => 'draft',
    ]);

    $file = UploadedFile::fake()->create('document.pdf', 1024);

    $this->actingAs($writer)->postJson("/api/v1/articles/{$article->id}/attachments", [
        'file' => $file,
    ]);

    $this->assertDatabaseHas('attachments', [
        'attachable_id' => $article->id,
        'attachable_type' => Article::class,
    ]);
});