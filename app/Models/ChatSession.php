<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatSession extends Model
{
    protected $fillable = [
        'user_id',
        'ai_persona_id',
        'title',
        'model',
        'system_prompt',
        'temperature',
        'top_p',
        'num_ctx',
        'max_tokens',
    ];

    protected $casts = [
        'temperature' => 'float',
        'top_p' => 'float',
        'num_ctx' => 'integer',
        'max_tokens' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiPersona(): BelongsTo
    {
        return $this->belongsTo(AiPersona::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }
}
