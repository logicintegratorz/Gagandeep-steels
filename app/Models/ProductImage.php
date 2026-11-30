<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ProductImage extends Model
{
    protected $fillable = ['path', 'selected'];

    protected function casts(): array
    {
        return ['selected' => 'boolean'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
