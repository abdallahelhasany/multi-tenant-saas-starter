<?php

return [

    /*
    | Roles a member can hold inside one organisation. A user holds a separate
    | role in every organisation they belong to.
    */
    'roles' => [
        'owner' => 'Owner',
        'admin' => 'Admin',
        'member' => 'Member',
        'viewer' => 'Viewer',
    ],

    /*
    | Permissions granted to each role. Policies resolve these against the
    | membership of the organisation the request is currently scoped to.
    */
    'permissions' => [
        'owner' => [
            'projects.view', 'projects.create', 'projects.update', 'projects.delete',
            'members.view', 'members.invite', 'members.update', 'members.remove',
            'audit.view', 'billing.manage', 'organisation.update', 'ownership.transfer',
        ],
        'admin' => [
            'projects.view', 'projects.create', 'projects.update', 'projects.delete',
            'members.view', 'members.invite', 'members.update', 'members.remove',
            'audit.view',
        ],
        'member' => [
            'projects.view', 'projects.create', 'projects.update',
            'members.view',
        ],
        'viewer' => [
            'projects.view',
            'members.view',
        ],
    ],

    /*
    | Roles an actor may hand out (invite, promote, demote) and therefore
    | also manage. Nobody assigns "owner" directly: ownership is transferred.
    */
    'assignable_by' => [
        'owner' => ['admin', 'member', 'viewer'],
        'admin' => ['member', 'viewer'],
    ],

    'plans' => [
        'free' => ['label' => 'Free', 'seats' => 3, 'price' => 0],
        'team' => ['label' => 'Team', 'seats' => 10, 'price' => 29],
        'business' => ['label' => 'Business', 'seats' => 50, 'price' => 99],
    ],

    'trial_days' => 14,
    'invitation_ttl_days' => 7,
];
