<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    protected $commentService;

    /**
     * Inject the service layer via constructor.
     */
    public function __construct(CommentService $commentService)
    {
        $this->commentService = $commentService;
    }

    /**
     * Store a new comment on an article.
     */
    public function store(StoreCommentRequest $request, int $articleId): JsonResponse
    {
        try {
            $comment = $this->commentService->storeComment(
                $request->input('body'),
                $articleId,
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Comment added successfully.',
                'data'    => $comment,
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 403);
        }
    }
}