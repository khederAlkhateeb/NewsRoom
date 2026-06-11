<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Validation\ValidationException;

class CommentService
{
    /**
     * Create a new comment on a published article.
     * * @throws ValidationException
     */
    public function storeComment(string $body, int $articleId, int $userId): Comment
    {
        $article = Article::findOrFail($articleId);

        if ($article->status !== 'published') {
            throw ValidationException::withMessages([
                'article' => ['Cannot comment on unpublished articles.'],
            ]);
        }

        return Comment::create([
            'user_id'          => $userId,
            'body'             => $body,
            'commentable_id'   => $article->id,
            'commentable_type' => Article::class,
        ]);
    }
}