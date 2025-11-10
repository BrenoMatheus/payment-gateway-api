<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'gateway_id',
        'external_id',
        'status',
        'amount',
        'card_last_numbers',
        //'products',
    ];

    protected $casts = [
        'products' => 'array',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function gateway()
    {
        return $this->belongsTo(Gateway::class);
    }

    public function transactionProducts()
    {
        return $this->hasMany(TransactionProduct::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'transaction_products')
                    ->withPivot('quantity')   // incluir quantidade na resposta
                    ->withTimestamps();       // se quiser registrar created_at/updated_at
    }
}
