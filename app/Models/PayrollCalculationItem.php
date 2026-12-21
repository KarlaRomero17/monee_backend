<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PayrollCalculationItem extends Model
{
    protected $fillable = ['payroll_calculation_id','user_deduction_setting_id','concept_name','source_type','calculation_type','base_type','base_amount','input_rate','input_amount','calculated_amount','currency_code','frequency'];
    protected function casts(): array { return ['base_amount'=>'decimal:2','input_rate'=>'decimal:4','input_amount'=>'decimal:2','calculated_amount'=>'decimal:2']; }
}
