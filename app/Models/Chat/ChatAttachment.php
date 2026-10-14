<?php

namespace App\Models\Chat;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatAttachment extends Model
{
    protected $table = 'chat_attachments';

    protected $fillable = ['message_id', 'path', 'original_name', 'mime', 'size'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id')->withTrashed();
    }

    public function isImage(): bool
    {
        return in_array($this->mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);
    }
}
