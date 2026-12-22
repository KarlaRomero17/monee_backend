<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $fillable = [
        'user_id','account_id','card_id','related_person_id','performed_by_person_id','category_id','transfer_id',
        'type','amount','currency_code','occurred_on','description','notes',
        'person_money_direction','person_money_type','is_personal_income','is_shared','settlement_status','person_loan_id'
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_on' => 'date',
            'is_personal_income' => 'boolean',
            'is_shared' => 'boolean',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function account(): BelongsTo { return $this->belongsTo(Account::class); }
    public function category(): BelongsTo { return $this->belongsTo(TransactionCategory::class); }
    public function card(): BelongsTo { return $this->belongsTo(Card::class); }
    public function relatedPerson(): BelongsTo { return $this->belongsTo(RelatedPerson::class, 'related_person_id'); }
    public function performedByPerson(): BelongsTo { return $this->belongsTo(RelatedPerson::class, 'performed_by_person_id'); }
}
