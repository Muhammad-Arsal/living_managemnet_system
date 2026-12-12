<?php

return [
    'email_types' => [
        'assigned' => 'diary_event_assigned',
        'reminder' => 'diary_event_reminder',
    ],

    /**
     * Safety cap when materialising recurring occurrences.
     */
    'max_occurrences' => 366,
];
