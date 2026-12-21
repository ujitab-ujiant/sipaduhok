@php
    $footerPage = $footerPage ?? null;
    
    $aboutSection = $footerPage?->getSection('about');
    $about = $aboutSection?->content ?? [];
    
    $quickLinksSection = $footerPage?->getSection('quick_links');
    $quickLinksContent = $quickLinksSection?->content ?? [];
    $quickLinks = $quickLinksContent['items'] ?? [];
    $quickLinksHeader = $quickLinksContent['header'] ?? [];
    
    $programLinksSection = $footerPage?->getSection('program_links');
    $programLinksContent = $programLinksSection?->content ?? [];
    $programLinks = $programLinksContent['items'] ?? [];
    $programLinksHeader = $programLinksContent['header'] ?? [];
    
    $contactSection = $footerPage?->getSection('contact_info');
    $contact = $contactSection?->content ?? [];
    
    $bottomSection = $footerPage?->getSection('bottom');
    $bottom = $bottomSection?->content ?? [];
@endphp

<footer class="bg-gradient-to-br from-gray-900 to-gray-800 text-white pt-16 pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-12">
            {{-- About Section --}}
            <div>
                <div class="mb-6">
                    <img src="{{ asset(in_array($about['logo'] ?? null, [null, '', 'img/logo.png'], true) ? 'img/logo-nav.png' : $about['logo']) }}" alt="Logo Sekolah" class="h-16 mb-4">
                    <h3 class="text-xl font-bold mb-2">{{ $about['name'] ?? 'House Of Knowledge' }}</h3>
                </div>
                <p class="text-gray-300 text-sm leading-relaxed mb-4">
                    {{ $about['description'] ?? 'Tempat mencetak penerus bangsa yang berkualitas dan berprestasi di segala bidang yang dapat bersaing di dunia internasional.' }}
                </p>
                <div class="flex flex-wrap gap-1">
                    @if(!empty($about['facebook_url']))
                    <a href="{{ $about['facebook_url'] }}" aria-label="Facebook" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-gray-300 hover:bg-white/10 hover:text-blue-400 transition-colors duration-300">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    @endif
                    @if(!empty($about['youtube_url']))
                    <a href="{{ $about['youtube_url'] }}" aria-label="YouTube" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-gray-300 hover:bg-white/10 hover:text-blue-400 transition-colors duration-300">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                    </a>
                    @endif
                    @if(!empty($about['tiktok_url']))
                    <a href="{{ $about['tiktok_url'] }}" aria-label="TikTok" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-gray-300 hover:bg-white/10 hover:text-blue-400 transition-colors duration-300">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
                    </a>
                    @endif
                    @if(!empty($about['instagram_url']))
                    <a href="{{ $about['instagram_url'] }}" aria-label="Instagram" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-gray-300 hover:bg-white/10 hover:text-blue-400 transition-colors duration-300">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                    @endif
                </div>
            </div>

            {{-- Quick Links --}}
            <div>
                <h3 class="text-lg font-bold mb-6 text-blue-400">{{ $quickLinksHeader['title'] ?? 'Link Cepat' }}</h3>
                <ul class="space-y-3">
                    @foreach($quickLinks as $link)
                        <li><a href="{{ url($link['url'] ?? '#') }}" class="text-gray-300 hover:text-blue-400 transition duration-300 flex items-center"><span class="mr-2">›</span> {{ $link['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            </div>


            {{-- Program --}}
            <div>
                <h3 class="text-lg font-bold mb-6 text-green-400">{{ $programLinksHeader['title'] ?? 'Program Pendidikan' }}</h3>
                <ul class="space-y-3">
                    @foreach($programLinks as $link)
                        <li><a href="{{ url($link['url'] ?? '#') }}" class="text-gray-300 hover:text-green-400 transition duration-300 flex items-center"><span class="mr-2">›</span> {{ $link['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            </div>

            {{-- Contact Info --}}
            <div>
                <h3 class="text-lg font-bold mb-6 text-orange-400">{{ $contact['title'] ?? 'Hubungi Kami' }}</h3>
                <ul class="space-y-4">
                    <li class="flex items-start">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-400 mr-3 flex-shrink-0 mt-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="text-gray-300 text-sm">
                            {{ $contact['address'] ?? 'Jl. Ruko Reni Jaya No.22, RW.23, Pamulang Bar., Kec. Pamulang, Kota Tangerang Selatan' }}
                        </span>
                    </li>
                    <li class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-400 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <span class="text-gray-300 text-sm">{{ $contact['phone'] ?? '+62 858-1125-8534' }}</span>
                    </li>
                    <li class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-400 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span class="text-gray-300 text-sm">{{ $contact['email'] ?? 'hokhomeschool@gmail.com' }}</span>
                    </li>
                    <li class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-400 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-gray-300 text-sm">{{ $contact['hours'] ?? 'Senin - Jumat: 08:00 - 14:00' }}</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Bottom Footer --}}
        <div class="border-t border-gray-700 pt-8 mt-8">
            <div class="flex flex-col md:flex-row justify-between items-center">
                <p class="text-gray-400 text-sm text-center md:text-left mb-4 md:mb-0">
                    &copy; {{ date('Y') }} {{ $bottom['copyright'] ?? 'PKBM House Of Knowledge. All rights reserved.' }}
                </p>
                <div class="flex space-x-6">
                    <a href="{{ (!empty($bottom['privacy_url']) && $bottom['privacy_url'] !== '#') ? $bottom['privacy_url'] : route('kebijakan-privasi') }}" class="text-gray-400 hover:text-blue-400 text-sm transition duration-300">{{ $bottom['privacy_label'] ?? 'Kebijakan Privasi' }}</a>
                    <a href="{{ (!empty($bottom['terms_url']) && $bottom['terms_url'] !== '#') ? $bottom['terms_url'] : route('syarat-ketentuan') }}" class="text-gray-400 hover:text-blue-400 text-sm transition duration-300">{{ $bottom['terms_label'] ?? 'Syarat & Ketentuan' }}</a>
                    <a href="{{ (!empty($bottom['sitemap_url']) && $bottom['sitemap_url'] !== '#') ? $bottom['sitemap_url'] : route('sitemap') }}" class="text-gray-400 hover:text-blue-400 text-sm transition duration-300">{{ $bottom['sitemap_label'] ?? 'Sitemap' }}</a>
                </div>
            </div>
        </div>
    </div>
</footer>
