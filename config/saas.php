<?php

return [

    /*
    | Give every new user their own personal organization on sign-up.
    | Turn this off for internal apps where users only join company orgs.
    */
    'personal_organizations' => env('SAAS_PERSONAL_ORGANIZATIONS', true),

    /*
    | Allow anyone to register. Internal apps usually turn this off and
    | invite people instead.
    */
    'registration' => env('SAAS_REGISTRATION', true),

    /*
    | Days before an organization invitation expires.
    */
    'invitation_days' => env('SAAS_INVITATION_DAYS', 7),

];
