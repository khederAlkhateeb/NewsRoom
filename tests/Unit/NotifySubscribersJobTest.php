<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\Article;
use App\Jobs\NotifySubscribersJob;
use Illuminate\Support\Facades\Mail; 
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Mail::fake();
});

// =============================================
// Job is built with correct data - article is properly loaded
// =============================================
test('notify subscribers job contains the correct article', function () {
    $writer = User::factory()->make(['id' => 1, 'role' => 'writer']);
    
    $article = Article::factory()->make([
        'id' => 5,
        'user_id' => $writer->id,
        'title' => 'Breaking News Article',
        'content' => 'This is the article content for testing.',
    ]);

    $job = new NotifySubscribersJob($article);

    $this->assertEquals($article->id, $job->article->id);
    $this->assertEquals('Breaking News Article', $job->article->title);
    $this->assertEquals('This is the article content for testing.', $job->article->content);
});

// =============================================
// Job implements ShouldQueue interface
// =============================================
test('notify subscribers job implements should queue', function () {
    $article = new Article(); 
    
    $job = new NotifySubscribersJob($article);

    $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $job);
});