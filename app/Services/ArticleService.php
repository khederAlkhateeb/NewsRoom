<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArticleService
{
    public function getPublishedArticles(int $perPage = 10): LengthAwarePaginator
    {
        return Article::where('status', 'published')
            ->with(['tags', 'writer']) 
            ->withCount('comments')  
            ->latest('published_at')
            ->paginate($perPage);
    }
}