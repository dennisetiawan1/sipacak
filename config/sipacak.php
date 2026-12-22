<?php

return [
    'petugas_default_password' => env('SIPACAK_PETUGAS_DEFAULT_PASSWORD'),
    // Batas akurasi GPS dokumentasi kamera dalam meter.
    'gps_max_accuracy' => (float) env('SIPACAK_GPS_MAX_ACCURACY', 50),
];
