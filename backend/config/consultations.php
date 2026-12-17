<?php

return [
    // SHA-256 of the configured search unlock code. Override in production to rotate it.
    'delete_unlock_hash' => env('CONSULTATION_DELETE_UNLOCK_HASH', '0267c67bf90bba89aaac92ae014747cb6d008fbfb118362e5e7db77dba27c016'),
    'delete_unlock_minutes' => 15,
];
