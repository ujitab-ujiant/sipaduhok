<?php

namespace App\Http\Controllers;

use App\Models\LandingPage;
use Illuminate\Http\Request;

class LandingPageController extends Controller
{
    private function getPageContent($slug)
    {
        $page = \Illuminate\Support\Facades\Cache::remember(
            "landing_page:{$slug}",
            300,
            fn () => LandingPage::with('sections')->where('slug', $slug)->first()
        );

        if (!$page) {
            abort(404, "Page content for '{$slug}' not found. Please contact administrator to set up the landing page.");
        }

        return $page;
    }

    public function home()
    {
        $pages = \Illuminate\Support\Facades\Cache::remember(
            'landing_page:home_bundle',
            300,
            fn () => LandingPage::with('sections')
                ->whereIn('slug', ['home', 'galeri', 'kontak'])
                ->get()
                ->keyBy('slug')
        );

        $page = $pages->get('home');

        if (! $page) {
            abort(404, "Page content for 'home' not found. Please contact administrator to set up the landing page.");
        }

        $galeriPage = $pages->get('galeri');
        $kontakPage = $pages->get('kontak');

        // Fetch latest news for carousel (cached 3 minutes, invalidated on Berita save/delete)
        $beritaList = \Illuminate\Support\Facades\Cache::remember(
            'home:berita_list',
            180,
            fn () => \App\Models\Berita::aktif()
                ->latest('tanggal_berita')
                ->take(6)
                ->get()
        );

        return view('home', compact('page', 'galeriPage', 'kontakPage', 'beritaList'));
    }

    public function tentangSekolah()
    {
        $page = $this->getPageContent('tentang-sekolah');
        return view('tentang-sekolah', compact('page'));
    }

    public function profilGuru()
    {
        $page = $this->getPageContent('profil-guru');
        return view('profil-guru', compact('page'));
    }

    public function visiMisi()
    {
        $page = $this->getPageContent('visi-misi');
        return view('visi-misi', compact('page'));
    }

    public function strukturOrganisasi()
    {
        $page = $this->getPageContent('struktur-organisasi');
        return view('struktur-organisasi', compact('page'));
    }

    public function programPaudTk()
    {
        $page = $this->getPageContent('program-paud-tk');
        return view('program-paud-tk', compact('page'));
    }

    public function programSdSma()
    {
        $page = $this->getPageContent('program-sd-sma');
        return view('program-sd-sma', compact('page'));
    }

    public function programInklusi()
    {
        $page = $this->getPageContent('program-inklusi');
        return view('program-inklusi', compact('page'));
    }

    public function programTerapi()
    {
        $page = $this->getPageContent('program-terapi');
        return view('program-terapi', compact('page'));
    }

    public function fasilitas()
    {
        $page = $this->getPageContent('fasilitas');
        return view('fasilitas', compact('page'));
    }

    public function ppdb()
    {
        $page = $this->getPageContent('ppdb');
        return view('ppdb', compact('page'));
    }

    public function galeri()
    {
        $page = $this->getPageContent('galeri');
        return view('galeri', compact('page'));
    }

    public function kontak()
    {
        $page = $this->getPageContent('kontak');
        return view('kontak', compact('page'));
    }

    public function kebijakanPrivasi()
    {
        return view('kebijakan-privasi');
    }

    public function syaratKetentuan()
    {
        return view('syarat-ketentuan');
    }
}
