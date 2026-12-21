<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    protected $fillable = ['user_id','name','month','year','currency_code'];
    public function items(): HasMany { return $this->hasMany(BudgetItem::class); }
}
