<?php

use Illuminate\Support\Facades\Broadcast;

// Public channel — no auth required to listen to employee updates
Broadcast::channel('employees', function () {
    return true;
});

// Public channel — broadcasts new activity log entries in real-time
Broadcast::channel('activities', function () {
    return true;
});
