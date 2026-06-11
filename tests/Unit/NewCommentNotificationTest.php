<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Article;
use App\Models\Comment;
use App\Notifications\NewCommentNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Mail::fake();
    Notification::fake();
});

// =============================================
// 1. via() returns ['mail'] for writer
// =============================================
test('new comment notification returns mail channel for writer', function () {
    $writer = User::factory()->make(['id' => 1, 'role' => 'writer']);
    $reader = User::factory()->make(['id' => 2, 'role' => 'reader']);
    
    $article = Article::factory()->make([
        'id' => 10,
        'user_id' => $writer->id,
    ]);
    
    $comment = Comment::factory()->make([
        'id' => 100,
        'user_id' => $reader->id,
        'commentable_id' => $article->id,
        'commentable_type' => Article::class,
    ]);
    
    $comment->setRelation('commentable', $article);

    $notification = new NewCommentNotification($comment);

    $this->assertEquals(['mail'], $notification->via($writer));
});

// =============================================
// 2. via() returns ['database'] for admin
// =============================================
test('new comment notification returns database channel for admin', function () {
    $admin = User::factory()->make(['id' => 3, 'role' => 'admin']);
    $reader = User::factory()->make(['id' => 2, 'role' => 'reader']);
    
    $article = Article::factory()->make([
        'id' => 10,
        'user_id' => $admin->id,
    ]);
    
    $comment = Comment::factory()->make([
        'id' => 100,
        'user_id' => $reader->id,
        'commentable_id' => $article->id,
        'commentable_type' => Article::class,
    ]);
    
    $comment->setRelation('commentable', $article);

    $notification = new NewCommentNotification($comment);

    $this->assertEquals(['database'], $notification->via($admin));
});