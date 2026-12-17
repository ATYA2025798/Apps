<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Dispatch board and live map: company staff only.
Broadcast::channel('dispatch', fn (User $user) => $user->is_active && $user->isStaff());

// track.{token} is a public channel (no personal data in its payloads).
