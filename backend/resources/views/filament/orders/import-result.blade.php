<dl>
    <div style="display: flex; align-items: baseline; gap: .25rem; white-space: nowrap;">
        <dt>Tổng số dòng dữ liệu:</dt><dd style="margin: 0;"><strong>{{ $total }}</strong></dd>
    </div>
    <div style="display: flex; align-items: baseline; gap: .25rem; white-space: nowrap; color: var(--success-700);">
        <dt>Thêm thành công:</dt><dd style="margin: 0;"><strong>{{ $created }}</strong></dd>
    </div>
    <div style="display: flex; align-items: baseline; gap: .25rem; white-space: nowrap; color: var(--danger-700);">
        <dt>Thêm thất bại:</dt><dd style="margin: 0;"><strong>{{ $failed }}</strong></dd>
    </div>
    <div style="display: flex; align-items: baseline; gap: .25rem; white-space: nowrap;">
        <dt>Bỏ qua vì đã nhập:</dt><dd style="margin: 0;"><strong>{{ $skipped }}</strong></dd>
    </div>
</dl>

@if ($errors)
    <details style="margin-top: .75rem">
        <summary>Xem dòng lỗi</summary>
        <ul style="max-height: 14rem; overflow-y: auto; padding-inline-start: 1.25rem; list-style: disc">
            @foreach ($errors as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        @if ($failed > count($errors))
            <p>Chỉ hiển thị 100 lỗi đầu tiên.</p>
        @endif
    </details>
@endif
