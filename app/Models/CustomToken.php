<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A token image uploaded by a user, printable together with the proxies (private to its owner)
 * Immagine di un token caricata da un utente, stampabile insieme alle proxy (la vede solo lui)
 */
class CustomToken extends Model
{
    /** Numero massimo di token per utente */
    public const MAX_PER_USER = 50;

    protected $fillable = [
        'user_id',
        'name',
        'image_path',
    ];

    protected static function booted(): void
    {
        static::deleted(fn (CustomToken $token) => Storage::disk('public')->delete($token->image_path));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function imageUrl(): string
    {
        return asset('storage/'.$this->image_path);
    }
}
