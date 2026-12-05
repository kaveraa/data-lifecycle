<?php

declare(strict_types=1);

namespace Kaveraa\DataLifecycle\Tests\Laravel\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * The members table seen through an encrypted cast.
 */
class Secret extends Model
{
    protected $table = 'members';

    protected $guarded = [];

    protected $casts = ['email' => 'encrypted'];
}
