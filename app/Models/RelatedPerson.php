<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RelatedPerson extends Model
{
    protected $table = 'related_persons';
    protected $fillable = ['user_id','name','relationship_type','notes','status'];
}
