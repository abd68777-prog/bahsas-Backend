<?php

/*
| Project settings that are not part of Laravel's own config files.
*/

return [

    /*
    | The owner account created by OwnerSeeder. Its Clerk user id can be set
    | here once the owner exists in Clerk; otherwise it is linked later.
    */
    'owner' => [
        'email' => env('OWNER_EMAIL'),
        'name' => env('OWNER_NAME', 'المالك'),
        'clerk_user_id' => env('OWNER_CLERK_USER_ID'),
    ],

];
