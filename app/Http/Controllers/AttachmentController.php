<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Services\AttachmentService;
use Illuminate\Http\JsonResponse;

class AttachmentController extends Controller
{
    protected $attachmentService;

    // Inject the service layer via constructor
    public function __construct(AttachmentService $attachmentService)
    {
        $this->attachmentService = $attachmentService;
    }

    public function store(StoreAttachmentRequest $request, int $articleId): JsonResponse
    {

        $attachment = $this->attachmentService->storeAttachment(
            $request->file('file'), 
            $articleId
        );

        return response()->json([
            'success' => true,
            'message' => 'Attachment uploaded successfully.',
            'data'    => $attachment,
        ], 201);
    }
}