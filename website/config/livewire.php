<?php

// Tetapan lain menggunakan nilai lalai Livewire.
return [
    'payload' => [
        'max_size' => 1024 * 1024,
        // Lalai 10. Senarai bersarang dalam editor artikel menghantar laluan data yang lebih dalam.
        'max_nesting_depth' => 40,
        'max_calls' => 50,
        'max_components' => 200,
    ],
];
