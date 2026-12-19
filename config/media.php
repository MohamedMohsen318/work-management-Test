<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Media Disk
    |--------------------------------------------------------------------------
    |
    | The disk that holds the uploaded files. It has to be one that can serve a
    | URL, because the ticket page links to every file it lists, and it has to
    | be a disk of its own so a deployment can move the files without moving
    | anything else.
    |
    */

    'disk' => env('MEDIA_DISK', 'public'),

];
