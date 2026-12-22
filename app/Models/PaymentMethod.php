<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    protected $fillable = [
        'user_id','name','kind','bank_name','linked_payment_method_id','currency_code',
        'balance','credit_limit','current_debt','cut_day','due_day','ownership_type',
        'cardholder_label','related_person_id','status','legacy_account_id','legacy_card_id'
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'current_debt' => 'decimal:2',
            'cut_day' => 'integer',
            'due_day' => 'integer',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function linkedPaymentMethod(): BelongsTo { return $this->belongsTo(self::class, 'linked_payment_method_id'); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class); }
    public function relatedPerson(): BelongsTo { return $this->belongsTo(RelatedPerson::class); }

    public function isCreditCard(): bool { return $this->kind === 'credit_card'; }
    public function affectsBalance(): bool { return in_array($this->kind, ['cash','bank','savings','debit_card','other'], true); }
}