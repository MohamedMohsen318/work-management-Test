<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Media Disk
    |--------------------------------------------------------------------------
    |
    | The disk that holds the uploaded files. It is a private disk: a file is
    | served through the ticket download route, which runs the ticket policy,
    | so a URL never stands in for permission to read a file. It is a disk of
    | its own so a deployment can move the files without moving anything else.
    |
    */

    'disk' => env('MEDIA_DISK', 'local'),

];
