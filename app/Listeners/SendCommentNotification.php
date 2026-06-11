<?php

namespace App\Listeners;

use App\Events\NewCommentAdded;
use App\Services\Contracts\NotificationServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendCommentNotification implements ShouldQueue
{
    protected $notificationService;

    public function __construct(NotificationServiceInterface $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function handle(NewCommentAdded $event): void
    {
        $comment = $event->comment;
        $article = $comment->commentable;
        $writer = $article->writer;

        if ($writer && $writer->id !== $comment->user_id) {
            $this->notificationService->send(
                $writer,
                "New comment on your article \"{$article->title}\""
            );
        }
    }
}