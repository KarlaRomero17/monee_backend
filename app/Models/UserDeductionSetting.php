<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class UserDeductionSetting extends Model
{
    protected $fillable = ['user_id','deduction_concept_id','name','source_type','calculation_type','amount','percentage','base_type','manual_base_amount','currency_code','frequency','starts_on','ends_on','is_active','archived_at','notes'];
    protected function casts(): array { return ['amount'=>'decimal:2','percentage'=>'decimal:4','manual_base_amount'=>'decimal:2','is_active'=>'boolean','starts_on'=>'date','ends_on'=>'date','archived_at'=>'datetime']; }
}
