<?php

return [

    /*
    | Office timezone. Decides which calendar day a check-in belongs to
    | and how office hours are read.
    */
    'timezone' => env('ATTENDANCE_TIMEZONE', 'Asia/Karachi'),

    /*
    | Office hours (24h, HH:MM, in the office timezone).
    | A check-in after office_start + grace_minutes is marked late.
    */
    'office_start' => env('ATTENDANCE_OFFICE_START', '10:00'),
    'office_end' => env('ATTENDANCE_OFFICE_END', '19:00'),
    /*
    | New check-ins are accepted from this many minutes before the employee's
    | start time until their end time. Sunday is always off; Saturday is per employee.
    */
    'early_minutes' => (int) env('ATTENDANCE_EARLY_MINUTES', 60),

    'grace_minutes' => (int) env('ATTENDANCE_GRACE_MINUTES', 15),

    /*
    | Also require the request to come from the office network's public IP.
    | Keep this off while testing on localhost (the request IP is 127.0.0.1),
    | and turn it on in production.
    */
    'check_public_ip' => (bool) env('ATTENDANCE_CHECK_PUBLIC_IP', false),

    /*
    | How long a one-line device enrollment code remains valid (in minutes).
    */
    'enroll_ttl_minutes' => (int) env('ATTENDANCE_ENROLL_TTL_MINUTES', 15),

    /*
    | Optional admin contact details shown on the Login and Setup Docs pages
    | so employees know who to reach for account or laptop setup help.
    | When email is omitted, the first admin user's name/email is used.
    */
    'admin_contact' => [
        'name' => env('ATTENDANCE_ADMIN_NAME'),
        'email' => env('ATTENDANCE_ADMIN_EMAIL'),
        'phone' => env('ATTENDANCE_ADMIN_PHONE'),
        'whatsapp' => env('ATTENDANCE_ADMIN_WHATSAPP'),
        'note' => env('ATTENDANCE_ADMIN_NOTE'),
    ],

];
