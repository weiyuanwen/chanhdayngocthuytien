<!doctype html>
<html lang="vi" prefix="og: https://ogp.me/ns#">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        $pageTitle = 'Cây giống chanh dây | Ngọc Thủy Tiên';
        $pageDescription = 'Chọn giống chanh dây phù hợp và đăng ký để vườn ươm Ngọc Thủy Tiên gọi tư vấn.';
        $shareUrl = 'https://m.chanhdayngocthuytien.vn/';
        $shareImage = $shareUrl.'images/social/og-mobile.jpg';
        $shareImageAlt = 'Vườn ươm cây giống chanh dây Ngọc Thủy Tiên';
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $shareUrl }}">
    <link rel="icon" href="{{ asset('images/favicon-ntt.ico') }}" sizes="32x32">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-n.png') }}" sizes="64x64">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:site_name" content="Chanh Dây Ngọc Thủy Tiên">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $shareUrl }}">
    <meta property="og:image" content="{{ $shareImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $shareImageAlt }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $shareImage }}">
    <meta name="twitter:image:alt" content="{{ $shareImageAlt }}">
    @include('mobile.google-tag')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 text-green-950 antialiased">
<div class="mx-auto min-h-screen max-w-xl bg-white pb-24 shadow-xl">
    <header class="relative flex items-center justify-between gap-2 px-4 py-2">
        <a href="/" class="flex items-center gap-2 text-sm leading-tight font-bold">
            <img src="{{ asset('images/logo-n.png') }}" width="40" height="40" alt="" class="size-10 shrink-0 object-contain">
            <span class="text-[#a40e19]">Chanh Dây<br>Ngọc Thủy Tiên</span>
        </a>
        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <a class="mobile-action size-11 border border-green-950/15 bg-white shadow-xs hover:bg-green-50" href="tel:{{ $phone }}" aria-label="Gọi ngay">
                <x-heroicon-s-phone class="size-5" aria-hidden="true" />
            </a>
            <a class="mobile-action size-11 border border-green-950/15 bg-white shadow-xs hover:bg-green-50" href="https://zalo.me/{{ $phone }}" aria-label="Nhắn Zalo">
                <img src="{{ asset('images/zalo-icon.png') }}" alt="" width="26" height="26" class="size-[26px] shrink-0">
            </a>
            <details>
                <summary class="mobile-action size-11 cursor-pointer list-none hover:bg-green-50 [&::-webkit-details-marker]:hidden" aria-label="Menu">
                    <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
                </summary>
                <nav aria-label="Điều hướng" class="absolute right-4 top-full z-20 rounded-xl border border-green-950/10 bg-white p-1.5 shadow-lg">
                    <a class="mobile-action gap-2 px-3 text-sm hover:bg-green-50" href="https://chanhdayngocthuytien.vn/?view=full">
                        <x-heroicon-o-home class="size-5 shrink-0" aria-hidden="true" /> Trang chủ (bản đầy đủ)
                    </a>
                </nav>
            </details>
        </div>
    </header>
    <main>
        <section id="huong-dan" class="mx-3 mt-3 rounded-2xl bg-[#f1f5e5] px-2.5 py-3 text-center sm:mx-5 sm:px-4">
            <h1 class="text-lg leading-tight font-extrabold">Mua cây giống chỉ với 3 bước</h1>
            <ol class="mt-2.5 grid grid-cols-[1fr_auto_1fr_auto_1fr] items-start gap-x-1 text-xs leading-snug sm:gap-x-2 sm:text-sm">
                <li>
                    <span class="mx-auto mb-1 grid size-9 place-items-center rounded-full bg-white text-lg" aria-hidden="true">🌱</span>
                    <strong class="mb-0.5 block">1. Chọn giống</strong>
                    Chọn giống phù hợp với nhu cầu.
                </li>
                <li aria-hidden="true" class="mt-4 text-green-800">
                    <x-heroicon-o-chevron-right class="size-3.5" />
                </li>
                <li>
                    <span class="mx-auto mb-1 grid size-9 place-items-center rounded-full bg-white text-green-800">
                        <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                    </span>
                    <strong class="mb-0.5 block">2. Điền thông tin</strong>
                    Điền số điện thoại, khu vực và số lượng.
                </li>
                <li aria-hidden="true" class="mt-4 text-green-800">
                    <x-heroicon-o-chevron-right class="size-3.5" />
                </li>
                <li>
                    <span class="mx-auto mb-1 grid size-9 place-items-center rounded-full bg-white text-green-800">
                        <x-heroicon-o-phone-arrow-up-right class="size-5" aria-hidden="true" />
                    </span>
                    <strong class="mb-0.5 block">3. Vườn ươm gọi xác nhận</strong>
                    Tư vấn và xác nhận nhu cầu.
                </li>
            </ol>
        </section>
        <section id="giong" class="px-3 py-5 sm:px-5">
            <h2 class="mb-3 text-center text-xl font-extrabold">Giống chanh dây nổi bật</h2>
            <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
                @forelse ($products as $product)
                    @php
                        $photo = $product->publicImageUrl(card: true);
                        $price = $product->price > 0 ? number_format($product->price, 0, ',', '.').' đ' : 'Liên hệ báo giá';
                    @endphp
                    <article class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-green-950/10 bg-white p-2 shadow-sm">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="{{ $product->image_alt ?: $product->name }}"
                                @if ($loop->first || $loop->iteration === 3) fetchpriority="high" @endif class="h-[clamp(6.5rem,29vw,9rem)] w-full rounded-lg bg-lime-50 object-contain p-1">
                        @endif
                        <h3 class="mt-2 text-sm leading-tight font-extrabold sm:text-base">{{ $product->name }}</h3>
                        @if (filled($product->description) || $product->plants_per_box > 0)
                            <ul class="mt-1 mb-2 space-y-0.5 text-xs leading-snug text-green-950">
                                @if (filled($product->description))
                                    <li class="flex items-start gap-1">
                                        <x-heroicon-s-check class="size-4 shrink-0 text-green-800" aria-hidden="true" />
                                        <span>{{ $product->description }}</span>
                                    </li>
                                @endif
                                @if ($product->plants_per_box > 0)
                                    <li class="flex items-start gap-1">
                                        <x-heroicon-s-check class="size-4 shrink-0 text-green-800" aria-hidden="true" />
                                        <span>{{ number_format($product->plants_per_box, 0, ',', '.') }} cây/thùng</span>
                                    </li>
                                @endif
                            </ul>
                        @endif
                        <p class="mt-auto text-base font-extrabold text-green-800 tabular-nums sm:text-lg">{{ $price }}</p>
                        <button type="button" class="mobile-action mobile-yellow mt-1 w-full gap-1 text-xs sm:text-sm" data-consult="{{ $product->id }}" data-price="{{ $price }}" data-item-price="{{ $product->price }}">
                            <x-heroicon-s-shopping-cart class="size-4 shrink-0" aria-hidden="true" /> Đăng ký tư vấn
                        </button>
                    </article>
                @empty
                    <p class="col-span-2 rounded-xl bg-lime-50 p-4">Bác gọi vườn ươm để hỏi giống cây đang có.</p>
                @endforelse
            </div>
        </section>
        <section id="lien-he" class="mx-3 grid grid-cols-[auto_minmax(0,1fr)] items-center gap-2.5 rounded-2xl bg-[#fbf5d9] p-3 sm:mx-5 sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:px-4">
            <div class="relative aspect-square w-[clamp(4.75rem,24vw,6.75rem)] overflow-hidden rounded-xl mix-blend-multiply">
                <img src="{{ asset('images/mobile-farmer-reference.webp') }}" alt="Bác nông dân đội nón và giơ ngón tay cái" loading="lazy" decoding="async" width="426" height="152" class="absolute -top-[22%] -left-[10%] h-auto w-[380%] max-w-none">
            </div>
            <div class="min-w-0">
                <h2 class="text-base leading-tight font-extrabold sm:text-lg">Chưa biết chọn giống nào?</h2>
                <p class="mt-1 text-xs leading-snug sm:text-sm">Gọi hoặc nhắn Zalo để vườn ươm tư vấn giống phù hợp với vườn của bác.</p>
            </div>
            <div class="col-span-2 grid grid-cols-2 gap-1.5 text-xs sm:col-span-1 sm:grid-cols-1 sm:text-sm">
                <a class="mobile-action gap-1.5 border border-green-700 bg-white px-2.5 text-green-800" href="tel:{{ $phone }}">
                    <x-heroicon-s-phone class="size-4" aria-hidden="true" /> Gọi ngay
                </a>
                <a class="mobile-action gap-1.5 border border-blue-600 bg-white px-2.5 text-blue-700" href="https://zalo.me/{{ $phone }}">
                    <img src="{{ asset('images/zalo-icon.png') }}" alt="" width="20" height="20" class="size-5 shrink-0"> Nhắn Zalo
                </a>
            </div>
        </section>
    </main>
    <nav aria-label="Liên hệ nhanh" class="mobile-bar fixed inset-x-0 bottom-0 z-10 mx-auto grid max-w-xl grid-cols-[1fr_.8fr_1.15fr] gap-2 border-t border-green-950/10 bg-white px-3 pt-2 text-xs sm:text-sm">
        <a class="mobile-action gap-1.5 bg-green-800 text-white" href="tel:{{ $phone }}">
            <x-heroicon-s-phone class="size-4 shrink-0" aria-hidden="true" /> Gọi ngay
        </a>
        <a class="mobile-action gap-1.5 border border-blue-600 text-blue-700" href="https://zalo.me/{{ $phone }}">
            <img src="{{ asset('images/zalo-icon.png') }}" alt="" width="20" height="20" class="size-5 shrink-0"> Zalo
        </a>
        <button type="button" class="mobile-action mobile-yellow gap-1.5" data-consult="">
            <x-heroicon-s-shopping-cart class="size-4 shrink-0" aria-hidden="true" /> Đặt tư vấn
        </button>
    </nav>
</div>
@include('mobile.consultation')
</body>
</html>
