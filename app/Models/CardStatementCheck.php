<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CardStatementCheck extends Model
{
    protected $fillable = ['user_id','card_id','payment_method_id','year','month','total_amount','is_paid','paid_on'];
    protected function casts(): array { return ['total_amount'=>'decimal:2','is_paid'=>'boolean','paid_on'=>'date']; }
}
