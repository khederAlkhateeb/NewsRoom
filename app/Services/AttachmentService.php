<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Attachment;
use Illuminate\Http\UploadedFile;

class AttachmentService
{
    /**
     * Store the uploaded file and create an attachment record.
     */
    public function storeAttachment(UploadedFile $file, int $articleId): Attachment
    {
        $article = Article::findOrFail($articleId);

        $path = $file->store('attachments', 'public');

        return Attachment::create([
            'attachable_id'   => $article->id,
            'attachable_type' => Article::class,
            'file_path'       => $path,
            'file_type'       => $file->getClientOriginalExtension(),
        ]);
    }
}