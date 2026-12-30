<style>
    .fi-topbar .fi-logo,
    .fi-sidebar-header-logo-ctn {
        display: none;
    }

    .ntt-topbar-mark {
        position: relative;
        flex: none;
        width: 28px;
        height: 34px;
        overflow: hidden;
        pointer-events: none;
    }

    .ntt-topbar-mark img {
        position: absolute;
        top: -10px;
        left: -19px;
        width: 68px;
        height: 68px;
        max-width: none;
    }
    @media (min-width: 1024px) {
        .fi-panel-admin .fi-main {
            padding-inline: 1.25rem;
        }

        .fi-panel-admin .fi-sidebar-nav {
            padding-inline: 1rem;
        }
    }

    .fi-panel-admin .fi-sidebar-nav {
        padding-block: 1rem;
        row-gap: .875rem;
    }

    .fi-panel-admin .fi-sidebar-nav-groups {
        row-gap: .875rem;
    }

    .ntt-admin-quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr));
        gap: .65rem;
    }

    .ntt-admin-quick-actions .fi-btn {
        min-height: 2.75rem;
        justify-content: flex-start;
        text-align: start;
        white-space: normal;
    }

    .fi-panel-admin .ntt-save-form {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .fi-panel-admin :is(.fi-resource-create-record-page, .fi-resource-edit-record-page) .fi-sc-form {
        row-gap: 1.5rem;
    }

    @media (width < 1024px) {
        .fi-panel-admin .fi-topbar {
            position: relative;
        }

        .fi-panel-admin .fi-topbar > .ntt-topbar-mark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
    }

    .ntt-only-mobile {
        display: none;
    }

    /* Phone layout. Everything for phones belongs in here: the desktop look must not change. */
    @media (max-width: 767px) {
        .ntt-only-mobile {
            display: inline;
        }

        .fi-panel-admin .fi-main {
            padding-inline: 0;
        }

        /* Cards and tables run edge to edge; titles, buttons and fields outside a card still need a gutter. */
        .fi-panel-admin .fi-main :is(
            .fi-header,
            .fi-sc-form > :last-child:has(.fi-sc-actions),
            .ntt-save-form > :not(.fi-sc),
            .sales-summary,
            section:has(> .sales-summary-heading),
            .fi-sc:has(> .fi-grid-col > .fi-sc-component > .fi-fo-field):not(.fi-section *, .fi-sc-tabs *, .fi-ta *, .fi-modal *, .fi-fo-field *)
        ) {
            padding-inline: 1rem;
        }

        .fi-panel-admin .fi-section:has(.ntt-admin-quick-actions) {
            margin-top: 1rem;
        }

        .ntt-admin-quick-actions {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .5rem;
        }

        .ntt-admin-quick-actions .fi-btn {
            min-height: 0;
            padding-inline: .625rem;
            font-size: .75rem;
            line-height: 1rem;
        }

        .fi-panel-admin .fi-wi-stats-overview .fi-section-content {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .5rem;
            padding-inline: .5rem;
        }

        .fi-panel-admin .fi-wi-stats-overview-stat {
            padding: .625rem .75rem;
        }

        .fi-panel-admin .fi-wi-stats-overview-stat-content {
            row-gap: .125rem;
        }

        .fi-panel-admin .fi-wi-stats-overview-stat-label {
            font-size: .75rem;
            line-height: 1rem;
        }

        .fi-panel-admin .fi-wi-stats-overview-stat-value {
            font-size: 1.25rem;
            line-height: 1.75rem;
        }

        .fi-panel-admin .fi-wi-stats-overview-stat-description {
            display: none;
        }

        .fi-panel-admin .fi-section:not(.fi-section-not-contained):not(.fi-aside) > .fi-section-header {
            padding-inline: calc(var(--spacing) * 6);
            padding-block: calc(var(--spacing) * 2);
        }

        .fi-panel-admin .fi-section:not(.fi-section-not-contained):not(.fi-divided) > .fi-section-content-ctn > .fi-section-content,
        .fi-panel-admin .fi-section:not(.fi-section-not-contained).fi-divided > .fi-section-content-ctn > .fi-section-content > * {
            padding: calc(var(--spacing) * 3);
        }

        .fi-panel-admin .ntt-overview-list {
            margin: .25rem 0;
        }

        /* Title left, buttons right; several buttons wrap below the title. */
        .fi-panel-admin .fi-header {
            flex-flow: row wrap;
            align-items: center;
            justify-content: space-between;
        }

        /* The search box and filters fill the whole row; the bulk action slot is empty until rows are ticked. */
        .fi-panel-admin .fi-ta-header-toolbar {
            column-gap: 0;
        }

        .fi-panel-admin .fi-ta-header-toolbar > :nth-child(2),
        .fi-panel-admin .fi-ta-header-toolbar > :nth-child(2) > :has(.fi-ta-search-field),
        .fi-panel-admin .fi-ta-header-toolbar .fi-ta-search-field {
            flex: 1 1 auto;
            min-width: 0;
        }

        /* Zero-size text keeps the label for screen readers. */
        .fi-panel-admin .fi-ta .ntt-edit-action {
            justify-content: center;
            gap: 0;
            min-width: 2.75rem;
            min-height: 2.75rem;
            margin-block: -.75rem; /* a full touch target without taller rows */
            font-size: 0;
        }

        /* Two fields per row need the room the default gutters take. */
        .ntt-quick-order :is(.fi-modal-header, .fi-modal-content, .fi-modal-footer) {
            padding-inline: 1rem;
        }

        .ntt-quick-order .fi-sc {
            gap: .75rem;
        }

        .ntt-quick-order .fi-modal-description {
            display: none;
        }

        .ntt-quick-order .fi-modal-footer-actions {
            flex-flow: row-reverse nowrap;
        }

        .ntt-quick-order .fi-modal-footer-actions > * {
            flex: 1 1 0;
        }

        .ntt-quick-order .fi-select-input-btn {
            padding-inline-start: .5rem;
            font-size: .8125rem;
        }

        .ntt-quick-order .fi-select-input-placeholder {
            font-size: .75rem;
        }

        .ntt-quick-order .fi-select-input-value-ctn,
        .ntt-quick-order .fi-select-input-value-ctn * {
            overflow: hidden;
            min-width: 0;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ntt-quick-order .fi-input {
            padding-inline: .5rem;
        }

        .fi-panel-admin .ntt-hide-on-mobile {
            display: none;
        }

        /* While rows are ticked the bulk action button needs its own line, or it pushes search and filters off screen. */
        .fi-panel-admin .fi-ta-ctn:not(:has(.fi-ta-record-checkbox:checked)) .fi-ta-header-toolbar {
            flex-wrap: nowrap;
        }
    }
</style>
