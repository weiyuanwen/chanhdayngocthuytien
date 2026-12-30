<script>
    // Left/Right switches form tabs from anywhere on the page, except where the arrows already do something.
    document.addEventListener('keydown', (event) => {
        const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (! step || event.defaultPrevented || event.isComposing || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;

        const target = event.target instanceof Element ? event.target : document.body;
        const onTab = target.closest('[role="tab"]');
        if (! onTab && target.closest('input:not([type="checkbox"]), textarea, select, audio, video, [contenteditable]:not([contenteditable="false"]), [role]:is([role="combobox"], [role="listbox"], [role="option"], [role="menu"], [role="menuitem"], [role="radiogroup"], [role="slider"], [role="switch"], [role="textbox"], [role="grid"], [role="application"])')) return;

        // An open modal hides the page behind it, so its tabs are the only ones that count.
        const modal = [...document.querySelectorAll('.fi-modal.fi-modal-open')].at(-1);
        const scope = modal ?? document;
        // The tablist itself is display: contents and has no box, so visibility is read from its header.
        const list = onTab?.closest('[role="tablist"]')
            ?? [...scope.querySelectorAll('[role="tablist"]')].find((element) => element.closest('.fi-tabs')?.getClientRects().length);
        const tabs = [...(list?.querySelectorAll('[role="tab"]') ?? [])].filter((tab) => tab.dataset.tabAvailable !== 'false');
        const current = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true');
        if (tabs.length < 2 || current < 0) return;

        // Capture phase plus stopPropagation: Filament's own handler would only move the focus, not switch.
        event.preventDefault();
        event.stopPropagation();
        const next = tabs[(current + step + tabs.length) % tabs.length];
        next.click();
        next.focus({ preventScroll: true });
    }, true);
</script>
