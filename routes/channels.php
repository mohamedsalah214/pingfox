<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Every signed-in user sees every monitor.
Broadcast::channel('pingfox', fn (User $user) => true);
