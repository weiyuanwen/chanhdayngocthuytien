<div class="order-status-manager">
    <style>
        .order-status-manager { color: #111827; }
        .order-status-manager__toolbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
        .order-status-manager__heading { margin: 0; font-size: 16px; font-weight: 600; line-height: 24px; }
        .order-status-manager__description { margin: 4px 0 0; color: #6b7280; font-size: 13px; line-height: 20px; }
        .order-status-manager__list { overflow: hidden; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; }
        .order-status-manager__columns, .order-status-manager__row { display: grid; grid-template-columns: minmax(0, 1fr) 9rem auto; align-items: center; gap: 16px; }
        .order-status-manager__columns { padding: 11px 18px; border-bottom: 1px solid #e5e7eb; background: #f9fafb; color: #6b7280; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; }
        .order-status-manager__row { min-height: 64px; padding: 12px 18px; border-bottom: 1px solid #e5e7eb; transition: background-color .16s ease; }
        .order-status-manager__row:last-child { border-bottom: 0; }
        .order-status-manager__row:hover { background: #fafafa; }
        .order-status-manager__name { margin: 0; overflow: hidden; color: #111827; font-size: 14px; font-weight: 600; line-height: 20px; text-overflow: ellipsis; white-space: nowrap; }
        .order-status-manager__meta { margin: 3px 0 0; color: #6b7280; font-size: 12px; line-height: 18px; }
        .order-status-manager__switch { appearance: none; display: inline-block; width: 40px; height: 24px; margin: 0; border-radius: 999px; background: #64748b; cursor: pointer; position: relative; vertical-align: middle; }
        .order-status-manager__switch::before { content: ""; position: absolute; inset: 3px auto auto 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; }
        .order-status-manager__switch:checked { background: #24583e; }
        .order-status-manager__switch:checked::before { transform: translateX(16px); }
        .order-status-manager__switch:focus-visible { outline: 2px solid #64748b; outline-offset: 3px; }
        .order-status-manager__fixed { display: inline-flex; align-items: center; gap: 6px; color: #6b7280; font-size: 12px; }
        .order-status-manager__fixed svg { width: 15px; height: 15px; }
        .order-status-manager__empty { padding: 28px 16px; color: #6b7280; font-size: 13px; text-align: center; }
        .order-status-manager__empty strong { display: block; margin-bottom: 4px; color: #111827; font-size: 14px; }
        .order-status-manager__footnote { margin: 10px 0 0; color: #6b7280; font-size: 12px; line-height: 18px; }
        .order-status-manager__modal-body { display: grid; gap: 18px; }
        .order-status-manager__field-label { display: block; margin-bottom: 7px; color: #374151; font-size: 13px; font-weight: 600; }
        .order-status-manager__error { margin: 5px 0 0; color: #b91c1c; font-size: 12px; }
        .order-status-manager__modal-actions { display: flex; justify-content: flex-end; gap: 8px; padding-top: 14px; border-top: 1px solid #e5e7eb; }
        .order-status-manager__modal-actions--split { justify-content: space-between; }
        .order-status-manager__modal-end { display: flex; justify-content: flex-end; gap: 8px; }
        @media (max-width: 640px) {
            .order-status-manager__toolbar { align-items: stretch; flex-direction: column; gap: 10px; }
            .order-status-manager__columns { display: none; }
            .order-status-manager__row { grid-template-columns: minmax(0, 1fr) auto; gap: 4px 12px; padding: 12px 14px; }
            .order-status-manager__row-main { min-width: 0; }
            .order-status-manager__row-type { grid-column: 1; grid-row: 2; }
            .order-status-manager__row-action { grid-column: 2; grid-row: 1 / span 2; }
            .order-status-manager__row-action .fi-btn { white-space: nowrap; }
            .order-status-manager__modal-actions--split { align-items: stretch; flex-direction: column-reverse; }
            .order-status-manager__modal-end { justify-content: flex-end; }
        }
        .dark .order-status-manager { color: #f9fafb; }
        .dark .order-status-manager__description, .dark .order-status-manager__meta, .dark .order-status-manager__fixed, .dark .order-status-manager__footnote { color: #9ca3af; }
        .dark .order-status-manager__list { border-color: #374151; background: #111827; }
        .dark .order-status-manager__columns { border-color: #374151; background: #1f2937; color: #d1d5db; }
        .dark .order-status-manager__row { border-color: #374151; }
        .dark .order-status-manager__row:hover { background: #1f2937; }
        .dark .order-status-manager__name, .dark .order-status-manager__empty strong { color: #f9fafb; }
        .dark .order-status-manager__field-label { color: #e5e7eb; }
        .dark .order-status-manager__modal-actions { border-color: #374151; }
    </style>

    <section>
        <div class="order-status-manager__toolbar">
            <div>
                <h3 class="order-status-manager__heading">Tình trạng đơn hàng</h3>
                <p class="order-status-manager__description">Quản lý các tình trạng dùng khi xử lý đơn và nhập bảng CSV hoặc Excel.</p>
            </div>
            <x-filament::button type="button" icon="heroicon-o-plus" wire:click="openAddModal">
                Thêm tình trạng
            </x-filament::button>
        </div>

        <div class="order-status-manager__list">
            <div class="order-status-manager__columns">
                <span>Tên tình trạng</span>
                <span>Hiện trong danh sách chọn</span>
                <span class="text-right">Thao tác</span>
            </div>

            <div role="list" aria-label="Danh sách tình trạng đơn hàng">
                @forelse ($statuses as $status)
                    <div role="listitem" wire:key="order-status-{{ $status['code'] }}-{{ isset($visibleOptions[$status['code']]) ? 'on' : 'off' }}" class="order-status-manager__row">
                        <div class="order-status-manager__row-main">
                            <p class="order-status-manager__name">{{ $status['label'] }}</p>
                            @if (! $status['custom'])
                                <p class="order-status-manager__meta">Theo quy trình xử lý đơn</p>
                            @endif
                        </div>

                        <div class="order-status-manager__row-type">
                            <input type="checkbox" role="switch" class="order-status-manager__switch"
                                aria-label="Hiện trong danh sách chọn: {{ $status['label'] }}"
                                @checked(isset($visibleOptions[$status['code']]))
                                wire:change="toggleVisibility('{{ $status['code'] }}')"
                                wire:loading.attr="disabled"
                                wire:target="toggleVisibility"
                            >
                        </div>

                        <div class="order-status-manager__row-action">
                            @if ($status['custom'])
                                <x-filament::button type="button" color="gray" size="sm" icon="heroicon-o-pencil-square" wire:click="openEditStatus('{{ $status['code'] }}')">
                                    Chỉnh sửa
                                </x-filament::button>
                            @else
                                <span class="order-status-manager__fixed">
                                    <x-filament::icon icon="heroicon-o-lock-closed" />
                                    Cố định
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="order-status-manager__empty">
                        <strong>Chưa có tình trạng đơn hàng</strong>
                        Nhấn “Thêm tình trạng” để tạo tình trạng riêng.
                    </div>
                @endforelse
            </div>
        </div>

        <p class="order-status-manager__footnote">Tình trạng mặc định gắn với quy trình giao hàng và thống kê nên không thể đổi tên hoặc xóa. Công tắc chỉ thay đổi danh sách chọn trên form đơn hàng. Các đơn cũ vẫn giữ tình trạng đã lưu.</p>
    </section>

    <x-filament::modal id="add-order-status" heading="Thêm tình trạng đơn hàng" description="Tình trạng mới sẽ xuất hiện trong đơn hàng và khi nhập CSV hoặc Excel." width="md">
        <div wire:keydown.enter.prevent="addStatus" class="order-status-manager__modal-body">
            <div>
                <label for="new-order-status-label" class="order-status-manager__field-label">Tên tình trạng</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="new-order-status-label" type="text" wire:model="newLabel" maxlength="80" placeholder="Ví dụ: KHÁCH HẸN GIAO SAU" autofocus />
                </x-filament::input.wrapper>
                @error('newLabel')
                    <p class="order-status-manager__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="order-status-manager__modal-actions">
                <x-filament::button type="button" color="gray" x-on:click="$dispatch('close-modal', { id: 'add-order-status' })">
                    Hủy
                </x-filament::button>
                <x-filament::button type="button" icon="heroicon-o-plus" wire:click="addStatus" wire:loading.attr="disabled" wire:target="addStatus">
                    Thêm tình trạng
                </x-filament::button>
            </div>
        </div>
    </x-filament::modal>

    <x-filament::modal id="edit-order-status" heading="Chỉnh sửa tình trạng đơn hàng" description="Đổi tên vẫn giữ nguyên mã để lịch sử các đơn cũ tiếp tục hoạt động." width="md">
        <div wire:keydown.enter.prevent="saveEditedStatus" class="order-status-manager__modal-body">
            <div>
                <label for="editing-order-status-label" class="order-status-manager__field-label">Tên tình trạng</label>
                <x-filament::input.wrapper>
                    <x-filament::input id="editing-order-status-label" type="text" wire:model="editingLabel" maxlength="80" autofocus />
                </x-filament::input.wrapper>
                @error('editingLabel')
                    <p class="order-status-manager__error">{{ $message }}</p>
                @enderror
            </div>

            <div class="order-status-manager__modal-actions order-status-manager__modal-actions--split">
                <x-filament::button type="button" color="danger" icon="heroicon-o-eye-slash" wire:confirm="Ẩn tình trạng này khỏi các danh sách chọn? Các đơn cũ vẫn giữ nguyên thông tin." wire:click="deleteEditedStatus" wire:loading.attr="disabled" wire:target="deleteEditedStatus">
                    Ẩn tình trạng
                </x-filament::button>
                <div class="order-status-manager__modal-end">
                    <x-filament::button type="button" color="gray" x-on:click="$dispatch('close-modal', { id: 'edit-order-status' })">
                        Hủy
                    </x-filament::button>
                    <x-filament::button type="button" icon="heroicon-o-check" wire:click="saveEditedStatus" wire:loading.attr="disabled" wire:target="saveEditedStatus">
                        Lưu thay đổi
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::modal>
</div>
