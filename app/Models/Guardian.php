<?php

namespace App\Models;

use App\Observers\GuardianObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(GuardianObserver::class)]
class Guardian extends Model
{
    use HasFactory;

    /**
     * Relationship options offered by the guardian forms.
     *
     * @var list<string>
     */
    public const RELATIONSHIPS = [
        'Mother',
        'Father',
        'Parent',
        'Guardian',
        'Grandmother',
        'Grandfather',
        'Aunt',
        'Uncle',
        'Sibling',
        'Other',
    ];

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'phone_number',
        'email',
        'relationship_to_student',
        'address',
        'status',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'guardian_student');
    }

    public function linkRequests(): HasMany
    {
        return $this->hasMany(GuardianLinkRequest::class);
    }

    public function smsNotifications()
    {
        return $this->hasMany(SmsNotification::class);
    }

    public function getFullNameAttribute(): string
    {
        return collect([$this->first_name, $this->middle_name, $this->last_name])
            ->filter()
            ->implode(' ');
    }
}
