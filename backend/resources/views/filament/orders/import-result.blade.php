<dl>
    <div><dt>Tổng số dòng dữ liệu</dt><dd><strong>{{ $total }}</strong></dd></div>
    <div style="color: var(--success-700);"><dt>Thêm thành công</dt><dd><strong>{{ $created }}</strong></dd></div>
    <div style="color: var(--danger-700);"><dt>Thêm thất bại</dt><dd><strong>{{ $failed }}</strong></dd></div>
    <div><dt>Bỏ qua vì đã nhập</dt><dd><strong>{{ $skipped }}</strong></dd></div>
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
