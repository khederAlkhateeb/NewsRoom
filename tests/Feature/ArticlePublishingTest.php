<?php

use App\Models\User;
use App\Models\Article;
use App\Observers\ArticleObserver;
use App\Mail\ArticlePublishedMail;
use App\Jobs\NotifySubscribersJob;
use App\Events\ArticlePublished;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    Article::flushEventListeners();
    Article::observe(ArticleObserver::class);
});

// =============================================
//When article is published → Email is sent to writer
// =============================================
test('email confirmation is sent to writer when article is published', function () {
    Mail::fake();
    
    Queue::fake([NotifySubscribersJob::class]);

    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)->postJson('/api/v1/articles', [
        'title' => 'test published article title here',
        'content' => str_repeat('This is the article content. ', 10),
        'status' => 'published',
    ]);

    Mail::assertSent(ArticlePublishedMail::class, function ($mail) use ($writer) {
        return $mail->hasTo($writer->email);
    });
});

// =============================================
//When article is published → Job is queued
// =============================================
test('notify subscribers job is queued when article is published', function () {
    Mail::fake();
    Queue::fake([NotifySubscribersJob::class]);

    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)->postJson('/api/v1/articles', [
        'title' => 'test published article for job queue',
        'content' => str_repeat('This is the article content. ', 10),
        'status' => 'published',
    ]);

    Queue::assertPushed(NotifySubscribersJob::class);
});

// =============================================
//When article is draft → No email is sent
// =============================================
test('no email is sent when article is draft', function () {
    Mail::fake();
    Queue::fake([NotifySubscribersJob::class]);

    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)->postJson('/api/v1/articles', [
        'title' => 'test draft article title here',
        'content' => str_repeat('This is the article content. ', 10),
        'status' => 'draft',
    ]);

    Mail::assertNotSent(ArticlePublishedMail::class);
});

// =============================================
//When article is draft → No job is queued
// =============================================
test('no job is queued when article is draft', function () {
    Mail::fake();
    Queue::fake([NotifySubscribersJob::class]);

    $writer = User::factory()->create(['role' => 'writer']);

    $this->actingAs($writer)->postJson('/api/v1/articles', [
        'title' => 'test draft article for no job',
        'content' => str_repeat('This is the article content. ', 10),
        'status' => 'draft',
    ]);

    Queue::assertNotPushed(NotifySubscribersJob::class);
});