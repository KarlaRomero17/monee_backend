<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollCalculation extends Model
{
    protected $fillable = ['user_id','country_code','currency_code','gross_amount','total_deductions','net_amount','result_type','period_type','period_reference','calculated_at'];
    protected function casts(): array { return ['gross_amount'=>'decimal:2','total_deductions'=>'decimal:2','net_amount'=>'decimal:2','calculated_at'=>'datetime']; }
    public function items(): HasMany { return $this->hasMany(PayrollCalculationItem::class); }
}
