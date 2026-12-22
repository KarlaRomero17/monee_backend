<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class MovementLink extends Model
{
    protected $fillable = ['user_id','source_transaction_id','target_transaction_id','link_type','linked_amount','notes'];
    protected function casts(): array { return ['linked_amount'=>'decimal:2']; }
}
