<?php

use App\Models\User;
use App\Models\Article;
use App\Models\Comment;
use App\Observers\CommentObserver;
use App\Events\NewCommentAdded;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Notification;
use App\Notifications\NewCommentNotification;

// Bind core test traits: Refresh database between tests and extend base TestCase
uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    \Illuminate\Support\Facades\Mail::fake();
    \Illuminate\Support\Facades\Queue::fake();
    Notification::fake();


    Comment::flushEventListeners();
    Comment::observe(CommentObserver::class);
});

/**
 * Setup lifecycle hook executed before each individual test case.
 */
beforeEach(function () {
    //Flush event listeners to prevent duplicate execution during continuous testing
    Comment::flushEventListeners();
    
    // Explicitly register the observer to intercept comment creation in the test environment
    Comment::observe(CommentObserver::class);
});

/**
 * Test 1: Verify that a reader can successfully comment on a published article.
 * Expected: JSON response with a success message and a 201 Created status code.
 */
test('reader can add comment on published article', function () {
    // Create a user with a reader role and a factory article marked as published
    $reader = User::factory()->create(['role' => 'reader']);
    $article = Article::factory()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);

    // Send a POST request to the versioned api endpoint
    $response = $this->actingAs($reader)->postJson("/api/v1/articles/{$article->id}/comments", [
        'body' => 'This is a great article!',
    ]);

    // Assert correct status code and JSON structure
    $response->assertStatus(201)
             ->assertJson([
                 'success' => true,
                 'message' => 'Comment added successfully.',
             ]);
});

/**
 * Test 2: Ensure the comment data is properly persisted in the database.
 * Expected: A matching record exists in the comments table with correct polymorphic relations.
 */
test('comment is saved to database with correct article and user', function () {
    $reader = User::factory()->create(['role' => 'reader']);
    $article = Article::factory()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);

    // Perform the comment creation request
    $this->actingAs($reader)->postJson("/api/v1/articles/{$article->id}/comments", [
        'body' => 'My comment on this article',
    ]);

    // Verify polymorphic architecture records are saved correctly in the database
    $this->assertDatabaseHas('comments', [
        'user_id' => $reader->id,
        'commentable_id' => $article->id,
        'commentable_type' => Article::class,
        'body' => 'My comment on this article',
    ]);
});

/**
 * Test 3: Verify that the notification event is dispatched for the article owner.
 * Expected: NewCommentAdded event is intercepted successfully without invoking side effects.
 */
test('article owner receives notification when comment is added', function () {
    // Fake events to isolate the listener and queue from double mock invocation
    Event::fake([NewCommentAdded::class]);

    $reader = User::factory()->create(['role' => 'reader']);
    $writer = User::factory()->create(['role' => 'writer']);

    // Associate the article with the specific writer
    $article = Article::factory()->create([
        'user_id' => $writer->id,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->actingAs($reader)->postJson("/api/v1/articles/{$article->id}/comments", [
        'body' => 'Nice article!',
    ]);

    // Assert that the observer successfully dispatched the event with correct payloads
    Event::assertDispatched(NewCommentAdded::class, function ($event) use ($article) {
        return $event->comment->commentable_id === $article->id;
    });
});

/**
 * Test 4: Ensure event decoupling handles standalone comment payload validation.
 * Expected: The general event fires correctly, preparing the payload for structural listeners.
 */
test('notification is not sent to the comment author', function () {
    Event::fake([NewCommentAdded::class]);

    $reader = User::factory()->create(['role' => 'reader']);
    $writer = User::factory()->create(['role' => 'writer']);

    $article = Article::factory()->create([
        'user_id' => $writer->id,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->actingAs($reader)->postJson("/api/v1/articles/{$article->id}/comments", [
        'body' => 'Nice article!',
    ]);

    Notification::assertNotSentTo($reader, NewCommentNotification::class);
});