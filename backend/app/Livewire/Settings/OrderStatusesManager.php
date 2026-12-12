<?php

namespace App\Livewire\Settings;

use App\Models\CustomOrderStatus;
use App\Models\WebsiteSetting;
use App\Support\AdminPermission;
use App\Support\OrderStatuses;
use App\Support\OrderWorkflow;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class OrderStatusesManager extends Component
{
    public string $newLabel = '';

    public array $labels = [];

    public ?string $editingCode = null;

    public string $editingLabel = '';

    public function mount(): void
    {
        $this->authorizeSettings();
        $this->refreshLabels();
    }

    public function openAddModal(): void
    {
        $this->authorizeSettings();
        $this->newLabel = '';
        $this->resetValidation('newLabel');
        $this->dispatch('open-modal', id: 'add-order-status');
    }

    public function addStatus(): void
    {
        $this->authorizeSettings();
        $data = Validator::make(['label' => $this->newLabel], [
            'label' => ['required', 'string', 'max:80'],
        ], [
            'label.required' => 'Vui lòng nhập tên tình trạng.',
            'label.max' => 'Tên tình trạng không được dài quá 80 ký tự.',
        ])->validate();

        if (! OrderStatuses::add(trim($data['label']))) {
            $this->addError('newLabel', 'Tên tình trạng này đã tồn tại hoặc trùng với tình trạng hệ thống.');

            return;
        }

        $this->newLabel = '';
        $this->resetValidation();
        $this->refreshLabels();
        $this->dispatch('close-modal', id: 'add-order-status');
        Notification::make()->success()->title('Đã thêm tình trạng đơn hàng')->send();
    }

    public function openEditStatus(string $code): void
    {
        $this->authorizeSettings();
        abort_unless(array_key_exists($code, $this->labels), 404);

        $this->editingCode = $code;
        $this->editingLabel = $this->labels[$code];
        $this->resetValidation();
        $this->dispatch('open-modal', id: 'edit-order-status');
    }

    public function saveEditedStatus(): void
    {
        $this->authorizeSettings();
        abort_unless($this->editingCode && array_key_exists($this->editingCode, $this->labels), 404);

        $data = Validator::make(['label' => $this->editingLabel], [
            'label' => ['required', 'string', 'max:80'],
        ], [
            'label.required' => 'Vui lòng nhập tên tình trạng.',
            'label.max' => 'Tên tình trạng không được dài quá 80 ký tự.',
        ])->validate();

        if (! OrderStatuses::update($this->editingCode, trim($data['label']))) {
            $this->addError('editingLabel', 'Tên này đã được dùng cho một tình trạng khác.');

            return;
        }

        $this->refreshLabels();
        $this->dispatch('close-modal', id: 'edit-order-status');
        Notification::make()->success()->title('Đã cập nhật tình trạng đơn hàng')->send();
    }

    public function deleteEditedStatus(): void
    {
        $this->authorizeSettings();
        abort_unless($this->editingCode && array_key_exists($this->editingCode, $this->labels), 404);

        OrderStatuses::delete($this->editingCode);
        $this->refreshLabels();
        $this->editingCode = null;
        $this->editingLabel = '';
        $this->dispatch('close-modal', id: 'edit-order-status');
        Notification::make()->success()->title('Đã ẩn tình trạng đơn hàng')->body('Đơn cũ vẫn giữ nguyên tên tình trạng này.')->send();
    }

    public function toggleVisibility(string $code): void
    {
        $this->authorizeSettings();
        abort_unless(array_key_exists($code, OrderStatuses::options()), 404);

        DB::transaction(function () use ($code): void {
            WebsiteSetting::query()->insertOrIgnore(['id' => 1, 'options' => '{}', 'created_at' => now(), 'updated_at' => now()]);
            $setting = WebsiteSetting::query()->lockForUpdate()->findOrFail(1);
            $options = $setting->options ?? [];
            $visible = OrderWorkflow::deliveryOptions();

            if (isset($visible[$code]) && count($visible) === 1) {
                Notification::make()->warning()->title('Cần giữ ít nhất một tình trạng để tạo đơn')->send();

                return;
            }

            $options['order_status_visibility'][$code] = ! isset($visible[$code]);
            $setting->options = $options;
            $setting->save();
        }, 3);
    }

    public function render()
    {
        $this->authorizeSettings();
        $systemStatuses = collect(\App\Models\Order::STATUSES)
            ->map(fn (string $label, string $code): array => ['code' => $code, 'label' => $label, 'custom' => false]);
        $customStatuses = CustomOrderStatus::query()->orderBy('label')->get()
            ->map(fn (CustomOrderStatus $status): array => ['code' => $status->code, 'label' => $status->label, 'custom' => true]);

        return view('livewire.settings.order-statuses-manager', [
            'statuses' => $systemStatuses->concat($customStatuses),
            'visibleOptions' => OrderWorkflow::deliveryOptions(),
        ]);
    }

    private function authorizeSettings(): void
    {
        abort_unless(AdminPermission::allows(auth()->user(), 'website-settings'), 403);
    }

    private function refreshLabels(): void
    {
        $this->labels = CustomOrderStatus::query()->orderBy('label')->pluck('label', 'code')->all();
    }
}
