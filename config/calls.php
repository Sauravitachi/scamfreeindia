<?php

return [

    // How long a call rings before it is recorded as missed
    'ring_seconds' => 45,

    // Everyone in a meeting sends video directly to everyone else, so keep groups small
    'max_meeting_participants' => 8,

    // A meeting can be joined this many minutes before it starts / after it was due to finish
    'join_early_minutes' => 10,
    'join_late_minutes' => 60,

    // Used only for times written inside notifications. Pages show the viewer's own local time
    'timezone' => env('CALLS_TIMEZONE', 'Asia/Kolkata'),

    /*
     * STUN lets two browsers find each other. TURN relays the call when a mobile network
     * or office firewall blocks a direct connection. Without TURN, some calls between
     * different networks will not connect.
     */
    'stun_url' => env('STUN_URL', 'stun:stun.l.google.com:19302'),
    'turn_url' => env('TURN_URL'), // several addresses can be separated by commas
    'turn_username' => env('TURN_USERNAME'),
    'turn_credential' => env('TURN_CREDENTIAL'),

];
