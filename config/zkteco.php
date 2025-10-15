<?php

// config/zkteco.php
return [
    /*
    |--------------------------------------------------------------------------
    | ZKTeco Device IP Address
    |--------------------------------------------------------------------------
    |
    | The IP address of your ZKTeco device on the network.
    |
    */
    'ip' => env('ZKTECO_IP', '192.168.1.201'),

    /*
    |--------------------------------------------------------------------------
    | ZKTeco Device Port
    |--------------------------------------------------------------------------
    |
    | The port number of your ZKTeco device (default: 4370).
    |
    */
    'port' => env('ZKTECO_PORT', 4370),

    /*
    |--------------------------------------------------------------------------
    | Auto Sync Interval
    |--------------------------------------------------------------------------
    |
    | Interval in minutes for automatic attendance sync (for scheduled tasks).
    |
    */
    'sync_interval' => env('ZKTECO_SYNC_INTERVAL', 15),

    /*
    |--------------------------------------------------------------------------
    | Clear Attendance After Sync
    |--------------------------------------------------------------------------
    |
    | Whether to clear device attendance logs after successful sync.
    |
    */
    'clear_after_sync' => env('ZKTECO_CLEAR_AFTER_SYNC', false),
];