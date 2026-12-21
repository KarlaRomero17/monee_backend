<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionCategory extends Model
{
    protected $fillable = ['user_id','name','type','color_key','is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
