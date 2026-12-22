<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    protected $fillable = ['user_id','alias','bank_name','card_type','ownership_type','cardholder_label','last_four','currency_code','credit_limit','status'];
    protected function casts(): array { return ['credit_limit' => 'decimal:2', 'current_debt' => 'decimal:2', 'cut_day' => 'integer', 'due_day' => 'integer']; }
}
