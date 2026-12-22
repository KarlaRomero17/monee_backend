<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonLoan extends Model
{
    protected $fillable = ['user_id','related_person_id','direction','principal_amount','outstanding_amount','currency_code','occurred_on','due_on','status','notes','source_transaction_id'];
    protected function casts(): array { return ['principal_amount'=>'decimal:2','outstanding_amount'=>'decimal:2','occurred_on'=>'date','due_on'=>'date']; }
    public function person(): BelongsTo { return $this->belongsTo(RelatedPerson::class,'related_person_id'); }
    public function payments(): HasMany { return $this->hasMany(PersonLoanPayment::class); }
}
