<?php

namespace App\Http\Controllers;

use App\Models\Chat\ChatAttachment;
use App\Models\Chat\ChatParticipant;
use Illuminate\Support\Facades\Storage;

class ChatAttachmentController extends Controller
{
    /**
     * Streams a chat attachment from private storage, only to members of the
     * conversation it was posted in.
     */
    public function show(ChatAttachment $attachment)
    {
        $user = auth()->user();

        abort_unless($user && $user->can('chat.view'), 403);

        $conversationId = $attachment->message?->conversation_id;

        abort_unless(
            $conversationId && ChatParticipant::where('conversation_id', $conversationId)
                ->where('user_id', $user->id)
                ->exists(),
            403
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->response(
            $attachment->path,
            $attachment->original_name,
            [
                'Content-Type'           => $attachment->mime ?: 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control'          => 'private, max-age=3600',
            ],
            $attachment->isImage() ? 'inline' : 'attachment'
        );
    }
}
