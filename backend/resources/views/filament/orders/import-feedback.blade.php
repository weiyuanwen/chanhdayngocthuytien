<div>
    <div style="margin-bottom: .75rem;">{{ $download }}</div>
    @if ($error)
        <section role="alert" style="border: 1px solid var(--danger-500); border-radius: .75rem; padding: 1rem;">
            <strong>Không nhập được đơn hàng</strong>
            <ul style="margin-top: .5rem; padding-inline-start: 1.25rem; list-style: disc; overflow-wrap: anywhere;">
                @foreach (explode(PHP_EOL, $error) as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        </section>
    @elseif ($result !== null)
        <section role="status" style="border: 1px solid {{ $result['failed'] ? 'var(--warning-500)' : 'var(--success-500)' }}; border-radius: .75rem; padding: 1rem;">
            <strong>Kết quả nhập đơn hàng</strong>
            @include('filament.orders.import-result', $result)
        </section>
    @endif
</div>
