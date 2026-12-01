<dl class="grid grid-cols-1 gap-3 md:grid-cols-2">
    @foreach ([
        'ghi chu' => 'Ghi chú', 'ten khach hang' => 'Tên khách hàng', 'tinh trang' => 'Tình trạng',
        'ngay giao' => 'Ngày giao', 'loai giong' => 'Loại giống', 'so luong' => 'Số lượng',
        'dia chi' => 'Địa chỉ', 'tinh' => 'Tỉnh', 'sdt' => 'Số điện thoại',
        'gia ban thung' => 'Giá bán/thùng', 'thanh tien' => 'Thành tiền', 'tien coc' => 'Tiền cọc',
        'nha xe' => 'Nhà xe', 'khach moi khach cu' => 'Loại khách', 'nhan vien len don' => 'Nhân viên',
        'ngay chot don' => 'Ngày chốt', 'nguon' => 'Nguồn',
    ] as $key => $label)
        <div>
            <dt class="font-medium">{{ $label }}</dt>
            <dd class="whitespace-pre-line break-words">{{ ($values[$key] ?? '') !== '' ? $values[$key] : '—' }}</dd>
        </div>
    @endforeach
</dl>
