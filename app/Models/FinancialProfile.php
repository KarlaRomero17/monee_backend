<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialProfile extends Model
{
    protected $fillable = [
        'user_id','employment_status','occupation_type','employment_sector','pay_frequency','has_salary',
        'declared_monthly_income','declared_monthly_expenses','has_savings','savings_balance','has_debts','debts_balance','goals','expense_categories'
    ];

    protected function casts(): array
    {
        return [
            'has_salary' => 'boolean',
            'has_savings' => 'boolean',
            'has_debts' => 'boolean',
            'declared_monthly_income' => 'decimal:2',
            'declared_monthly_expenses' => 'decimal:2',
            'savings_balance' => 'decimal:2',
            'debts_balance' => 'decimal:2',
            'goals' => 'array',
            'expense_categories' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
