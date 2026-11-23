<?php

return [

    /*
    | Office timezone. Decides which calendar day a check-in belongs to.
    */
    'timezone' => env('ATTENDANCE_TIMEZONE', 'Asia/Karachi'),

    /*
    | Also require the request to come from the office network's public IP.
    | Keep this off while testing on localhost (the request IP is 127.0.0.1),
    | and turn it on in production.
    */
    'check_public_ip' => (bool) env('ATTENDANCE_CHECK_PUBLIC_IP', false),

];
