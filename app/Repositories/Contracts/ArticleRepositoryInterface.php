<?php

namespace App\Repositories\Contracts;

use Illuminate\Support\Collection;
use App\Models\Article;

interface ArticleRepositoryInterface
{
    /**
     * Get all published articles optimized with relations.
     * * @return Collection
     */
    public function getAllPublished(): Collection;

    /**
     * Create a new article.
     * * @param array $data
     * @return Article
     */
    public function create(array $data): Article;

    /**
     * Get dashboard statistics related to articles.
     * * This method is specifically designed for the Admin Dashboard context.
     * * @return array
     */
    public function getDashboardStats(): array;

    /**
     * Find an article by its ID.
     * * @param int $id
     * @return Article|null
     */
    public function findById(int $id): ?Article;

    /**
     * Delete an existing article.
     * * @param Article $article
     * * @return bool
     */
    public function delete(Article $article): bool;
}