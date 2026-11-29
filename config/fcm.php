<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Firebase Cloud Messaging
    |--------------------------------------------------------------------------
    |
    | project_id is the Firebase project id (not the app id). credentials_path
    | points at the service-account JSON downloaded from the Firebase console
    | (Project settings → Service accounts → Generate new private key).
    | Both are optional — FcmService degrades to a no-op (with a log warning)
    | when either is missing, so pushes simply don't go out until configured.
    |
    */

    'project_id' => env('FIREBASE_PROJECT_ID'),

    'credentials_path' => env('FIREBASE_CREDENTIALS_PATH', storage_path('app/firebase-service-account.json')),

];
