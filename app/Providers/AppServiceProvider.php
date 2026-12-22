<?php

namespace App\Providers;

use App\Models\TugasSiswa;
use App\Models\UjianSiswa;
use App\Observers\TugasSiswaObserver;
use App\Observers\UjianSiswaObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS URL generation when behind Cloudflare Tunnel in production
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Use Indonesian wording for relative dates such as "1 jam yang lalu".
        Carbon::setLocale('id');

        // Use Tailwind pagination templates globally (Bootstrap removed).
        \Illuminate\Pagination\Paginator::useTailwind();

        // Pop-up flyer hanya untuk awal login: tandai sesi saat login (termasuk login otomatis "ingat saya"),
        // lalu <x-cleanflow.flyer-popup> memakai penanda ini di halaman pertama bila halaman itu dashboard.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function () {
            if (app()->bound('session')) {
                session()->put('flyer_awal_login', true);
            }
        });

        // Daftar "Tampilkan semua" pengganti pagination bernomor: ->tampil(15) atau ->tampil(10, 'tampil_siswa').
        foreach ([\Illuminate\Database\Eloquent\Builder::class, \Illuminate\Database\Query\Builder::class] as $builder) {
            $builder::macro('tampil', function (int $langkah = \App\Support\Tampil::LANGKAH, string $param = 'tampil') {
                // Macro terikat ke builder pemanggil, jadi $this di sini adalah query builder.
                return \App\Support\Tampil::ambil($this, $langkah, $param);
            });
        }

        // View Composer for Guru Sidebar
        \Illuminate\Support\Facades\View::composer(
            'guru.partials.sidebar',
            \App\Http\View\Composers\GuruSidebarComposer::class
        );

        // View Composer for public footer (avoids inline Eloquent queries in Blade)
        \Illuminate\Support\Facades\View::composer('components.footer', function ($view) {
            try {
                $footerPage = \Illuminate\Support\Facades\Cache::remember('landing_page:footer', 300, function () {
                    return \App\Models\LandingPage::where('slug', 'footer')->with('sections')->first();
                });
            } catch (\Throwable $e) {
                $footerPage = null;
            }

            $view->with('footerPage', $footerPage);
        });

        TugasSiswa::observe(TugasSiswaObserver::class);
        UjianSiswa::observe(UjianSiswaObserver::class);

        // Konten LMS yang dihapus: hapus juga notifikasi semua penerima yang menunjuk ke kontennya,
        // supaya tidak ada notifikasi yang berujung "tidak ditemukan".
        $segmenNotifikasi = [
            \App\Models\ForumDiskusi::class => ['forum'],
            \App\Models\Tugas::class => ['tugas'],
            \App\Models\Materi::class => ['materi'],
            \App\Models\Ujian::class => ['ujian', 'latihan'],
            \App\Models\Pengumuman::class => ['pengumuman'],
        ];
        foreach ($segmenNotifikasi as $model => $segmen) {
            $model::deleted(function ($record) use ($segmen) {
                \App\Models\Notification::where(function ($q) use ($segmen, $record) {
                    foreach ($segmen as $s) {
                        $q->orWhere('link', 'like', "%/{$s}/{$record->getKey()}")
                            ->orWhere('link', 'like', "%/{$s}/{$record->getKey()}/%")
                            ->orWhere('link', 'like', "%/{$s}/{$record->getKey()}?%");
                    }
                })->delete();
            });
        }
    }
}
