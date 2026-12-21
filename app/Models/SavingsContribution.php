<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingsContribution extends Model
{
    protected $fillable = ['savings_goal_id','user_id','amount','type','occurred_on','notes'];
    protected function casts(): array { return ['amount'=>'decimal:2','occurred_on'=>'date']; }
    public function goal(): BelongsTo { return $this->belongsTo(SavingsGoal::class,'savings_goal_id'); }
}
