<?php

namespace App\Models;

use App\Database\Configs\Table;
use Illuminate\Database\Eloquent\Model;

class CreditRole extends Model
{
    protected $table = Table::CREDIT_ROLES;

    public $timestamps = false;

    protected $fillable = ['key', 'name', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];
}
