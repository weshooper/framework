<?php

namespace Illuminate\Tests\Database\Fixtures\Models\IntTimestampCasts;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class UserWithUpdatedAtViaMutator extends Model
{
    protected $table = 'users_nullable_timestamps';

    protected $fillable = ['email', 'updated_at'];

    protected function updatedAt(): Attribute
    {
        return Attribute::set(fn ($value) => $this->id ? $this->fromDateTime($value) : [])->withoutObjectCaching();
    }
}
