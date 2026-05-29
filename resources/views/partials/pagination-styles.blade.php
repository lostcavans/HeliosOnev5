<style>
    nav[role="navigation"] {
        margin-top: 18px;
    }

    nav[role="navigation"] .flex.justify-between {
        gap: 12px;
        align-items: center;
    }

    nav[role="navigation"] svg {
        width: 18px !important;
        height: 18px !important;
        max-width: 18px !important;
        max-height: 18px !important;
        display: inline-block;
        vertical-align: middle;
    }

    nav[role="navigation"] a,
    nav[role="navigation"] span {
        font-size: 13px;
    }

    nav[role="navigation"] a.relative,
    nav[role="navigation"] span.relative {
        min-width: 34px;
        height: 34px;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        padding: 6px 10px !important;
        border-radius: 10px !important;
        background: rgba(255,255,255,.07) !important;
        border: 1px solid rgba(255,255,255,.10) !important;
        color: #e5e7eb !important;
    }

    nav[role="navigation"] span[aria-current="page"] span {
        background: linear-gradient(135deg, #dc2626, #f97316) !important;
        color: #fff !important;
        border-color: transparent !important;
        font-weight: 800;
    }

    nav[role="navigation"] .hidden.sm\:flex-1 {
        align-items: center;
    }

    nav[role="navigation"] p {
        color: #94a3b8 !important;
        font-size: 13px !important;
    }
</style>
