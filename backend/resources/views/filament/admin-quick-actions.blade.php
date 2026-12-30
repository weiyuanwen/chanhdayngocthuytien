@php
    $orders = \App\Filament\Resources\Orders\OrderResource::class;
    $products = \App\Filament\Resources\Products\ProductResource::class;
    $articles = \App\Filament\Resources\Articles\ArticleResource::class;
    $customers = \App\Filament\Resources\Customers\CustomerResource::class;
@endphp

<x-filament::section heading="Thao tác nhanh">
    <div class="ntt-admin-quick-actions">
        @if ($orders::canCreate())
            <x-filament::button tag="a" :href="$orders::getUrl('create')" icon="heroicon-o-plus">Tạo đơn hàng</x-filament::button>
            <x-filament::button color="success" wire:click="mountAction('quickOrder')" icon="heroicon-o-bolt">Tạo đơn hàng nhanh</x-filament::button>
        @endif
        @if ($customers::canViewAny())
            <x-filament::button tag="a" color="gray" :href="$customers::getUrl()" icon="heroicon-o-users">Tìm khách hàng</x-filament::button>
        @endif
        @if ($products::canViewAny())
            <x-filament::button tag="a" color="gray" :href="$products::getUrl()" icon="heroicon-o-cube">Quản lý sản phẩm</x-filament::button>
        @endif
        @if ($articles::canViewAny())
            <x-filament::button tag="a" color="gray" :href="$articles::getUrl()" icon="heroicon-o-document-text">Quản lý bài viết</x-filament::button>
        @endif
        @if (\App\Filament\Resources\Consultations\ConsultationResource::canViewAny())
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Resources\Consultations\ConsultationResource::getUrl()" icon="heroicon-o-chat-bubble-left-right">Xem yêu cầu tư vấn</x-filament::button>
        @endif
    </div>
</x-filament::section>
