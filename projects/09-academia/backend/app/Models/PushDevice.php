<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One phone that may receive push notifications for the person signed in on it. */
class PushDevice extends Model
{
    protected $fillable = ['user_id', 'personal_access_token_id', 'installation_id'];

    protected $hidden = ['installation_id'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
