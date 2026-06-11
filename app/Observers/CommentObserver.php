<?php

namespace App\Observers;

use App\Models\Comment;
use App\Models\Article;
use App\Events\NewCommentAdded;

class CommentObserver
{
    public function created(Comment $comment): void
    {
        if ($comment->commentable_type !== Article::class) {
            return;
        }

        $article = Article::find($comment->commentable_id);

        if (!$article) {
            return;
        }

        event(new NewCommentAdded($comment));
    }
}