<?php

namespace App\Models;

use App\Models\Concerns\ResolvesImages;
use App\Models\Concerns\Sortable;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use ResolvesImages, Sortable;

    protected $fillable = ['key', 'name', 'number', 'copy_value', 'account_type', 'tone', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];
}
