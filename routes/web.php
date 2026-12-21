<?php

/*
|--------------------------------------------------------------------------
| SIPADUHOK Web Routes (Modular Domain Loader)
|--------------------------------------------------------------------------
| Dipecah per domain/role dari monolit 1.500+ baris untuk keterbacaan,
| perawatan, dan kompatibilitas penuh dengan `php artisan route:cache`.
*/

require __DIR__.'/web/public.php';
require __DIR__.'/web/auth.php';
require __DIR__.'/web/shared.php';
require __DIR__.'/web/admin.php';
require __DIR__.'/web/ketua_waka_sekretaris.php';
require __DIR__.'/web/bendahara.php';
require __DIR__.'/web/wali_kelas.php';
require __DIR__.'/web/guru.php';
require __DIR__.'/web/siswa.php';
require __DIR__.'/web/orang_tua.php';
