<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Transaction extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'account_id', 'direction', 'amount', 'status', 'ref', 'idempotency_key',
    ];

    protected static function booted(): void
    {
        static::creating(static function (self $m) {
            if (! $m->id) {
                $m->id = (string) Str::uuid7();
            }
        });
    }
}
