<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SavingsGoal extends Model
{
    protected $fillable = ['user_id','name','description','target_amount','current_amount','target_date','status'];
    protected function casts(): array { return ['target_amount'=>'decimal:2','current_amount'=>'decimal:2','target_date'=>'date']; }
    public function contributions(): HasMany { return $this->hasMany(SavingsContribution::class); }
}
