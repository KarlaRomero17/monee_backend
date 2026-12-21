<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetItem extends Model
{
    protected $fillable = ['budget_id','category_id','name','limit_amount'];
    protected function casts(): array { return ['limit_amount'=>'decimal:2']; }
    public function budget(): BelongsTo { return $this->belongsTo(Budget::class); }
}
