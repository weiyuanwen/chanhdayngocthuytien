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

    @media (max-width: 767px) {
        .fi-panel-admin :is(.fi-btn, .fi-sidebar-item-btn, .fi-tabs-item) {
            min-height: 2.75rem;
        }
    }
</style>
