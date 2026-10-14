<?php

// Rute publik (landing & katalog fasilitas) dipisah ke routes/public.php.
// Route "/" lama (view welcome) dihapus karena kini ditangani SiforaController@home.
require __DIR__.'/public.php';
require __DIR__.'/auth.php';
require __DIR__.'/dashboard.php';