<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class TradeEntry extends Model
{
    protected $fillable = ['type', 'product_id', 'product_size_id', 'party_name', 'quantity', 'rate', 'loading_date', 'station', 'broker', 'labour_name', 'labour_rate', 'freight_rate', 'bhatti_rate', 'has_loading', 'has_freight', 'transporter', 'party_rate', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['loading_date' => 'date', 'quantity' => 'decimal:3', 'rate' => 'decimal:3', 'labour_rate' => 'decimal:3', 'freight_rate' => 'decimal:3', 'bhatti_rate' => 'decimal:3', 'party_rate' => 'decimal:3', 'has_loading' => 'boolean', 'has_freight' => 'boolean'];
    }

    public function product() { return $this->belongsTo(Product::class); }
    public function size() { return $this->belongsTo(ProductSize::class, 'product_size_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
