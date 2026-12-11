import ClipboardJS from 'clipboard';

const clipboard = new ClipboardJS('[data-copy-url]', {
    text: (trigger) => trigger.value,
});

clipboard.on('success', ({ trigger, clearSelection }) => {
    const feedback = trigger.closest('[data-copy-url-wrapper]')?.querySelector('[data-copy-feedback]');

    if (feedback) {
        feedback.textContent = 'Đã sao chép đường dẫn.';
    }

    clearSelection();
});

clipboard.on('error', ({ trigger }) => {
    const feedback = trigger.closest('[data-copy-url-wrapper]')?.querySelector('[data-copy-feedback]');

    if (feedback) {
        feedback.textContent = 'Không thể sao chép tự động. Hãy chọn và sao chép đường dẫn.';
    }
});
