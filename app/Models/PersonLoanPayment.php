<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PersonLoanPayment extends Model
{
    protected $fillable = ['person_loan_id','user_id','transaction_id','amount','occurred_on','notes'];
    protected function casts(): array { return ['amount'=>'decimal:2','occurred_on'=>'date']; }
}
