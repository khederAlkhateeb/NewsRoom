<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Article;
use App\Mail\ArticlePublishedMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Mail::fake(); 
});

// =============================================
// Email has the correct subject
// =============================================
test('article published email has correct subject', function () {
    $writer = User::factory()->make(['id' => 1, 'role' => 'writer']);
    $article = Article::factory()->make([
        'user_id' => $writer->id,
        'title' => 'Test Article Title',
    ]);

    $mail = new ArticlePublishedMail($article);

    $this->assertEquals('Your article has been published!', $mail->envelope()->subject);
});

// =============================================
// Email is addressed to the writer (recipient)
// =============================================
test('article published email is addressed to the writer', function () {
    $writer = User::factory()->make([
        'id' => 1,
        'role' => 'writer',
        'email' => 'writer@example.com',
    ]);
    
    $article = Article::factory()->make([
        'user_id' => $writer->id,
    ]);

    $mail = new ArticlePublishedMail($article);

    Mail::to($writer)->send($mail);

    Mail::assertSent(ArticlePublishedMail::class, function ($mail) use ($writer) {
        return $mail->hasTo($writer->email);
    });
});