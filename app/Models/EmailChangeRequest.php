<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailChangeRequest extends Model
{
    protected $fillable = [
        'user_id',
        'current_email',
        'new_email',
        'token',
        'status',
        'requested_at',
        'verified_at',
        'cancelled_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'verified_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The emailed link is looked up by its random token instead of the id, so
     * a guessed sequential id can never open another account's change form.
     */
    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
