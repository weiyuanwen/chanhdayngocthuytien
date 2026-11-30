<?php

return [
    'column_manager' => [
        'position' => 'Vị trí :position trên :count.',
        'position_in_group' => 'Vị trí :position trên :count trong :group.',
        'reordered' => 'Đã chuyển :column tới vị trí :position trên :count.',
        'reordered_deferred' => 'Đã chuyển :column tới vị trí :position trên :count. Chọn Áp dụng để lưu.',
        'reordered_in_group' => 'Đã chuyển :column tới vị trí :position trên :count trong :group.',
        'reordered_in_group_deferred' => 'Đã chuyển :column tới vị trí :position trên :count trong :group. Chọn Áp dụng để lưu.',
        'actions' => [
            'move_up' => [
                'label' => 'Đưa :column lên',
            ],
            'move_down' => [
                'label' => 'Đưa :column xuống',
            ],
            'reorder' => [
                'label' => 'Đổi thứ tự cột',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Đang lưu thay đổi…',
            'saved' => 'Đã lưu thay đổi.',
            'failure' => 'Không xác nhận được thao tác lưu. Vui lòng tải lại trang rồi thử lại.',
            'unavailable' => 'Mục này không còn chỉnh sửa được.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Có',
                'false' => 'Không',
            ],
        ],
        'select' => [
            'loading_message' => 'Đang tải…',
            'no_options_message' => 'Không có lựa chọn.',
            'no_search_results_message' => 'Không tìm thấy lựa chọn phù hợp.',
            'placeholder' => 'Chọn một mục',
            'searching_message' => 'Đang tìm kiếm…',
            'search_prompt' => 'Nhập để tìm kiếm',
        ],
    ],
    'actions' => [
        'reorder_record' => [
            'label' => 'Đổi thứ tự mục :key',
        ],
        'move_record_up' => [
            'label' => 'Đưa :label lên',
        ],
        'move_record_down' => [
            'label' => 'Đưa :label xuống',
        ],
        'toggle_record_content' => [
            'label' => 'Mở rộng hoặc thu gọn mục :key',
        ],
    ],
    'loading' => 'Đang tải…',
    'reordering' => [
        'position' => ':label, vị trí :position trên :count.',
        'moved' => 'Đã chuyển :label tới vị trí :position trên :count.',
    ],
    'result_count' => '{0} Không có kết quả|[1,*] :count kết quả',
];
