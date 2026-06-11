<?php

namespace App\Listeners;

use App\Events\ArticlePublished;
use App\Models\User;
use App\Services\Contracts\NotificationServiceInterface;
use App\Mail\ArticlePublishedMail;
use App\Jobs\NotifySubscribersJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendArticleNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    protected $notificationService;
    public $tries = 3;
    public $queue = 'high';

    public function __construct(NotificationServiceInterface $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function handle(ArticlePublished $event): void
    {
        $article = $event->article;

        $writer = $article->writer; 
        if ($writer) {
            Mail::to($writer->email)->send(new ArticlePublishedMail($article));
        }

        NotifySubscribersJob::dispatch($article);

        $readers = User::where('role', 'reader')->get();
        foreach ($readers as $reader) {
            $this->notificationService->send($reader, "New Article Published: {$article->title}");
        }
    }
}