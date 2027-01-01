<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
:root {
    --pdc-primary: #285854;
    --pdc-primary-darker: #1e4843;
    --pdc-warning: #f97316;
    /* Filament ģenerētā --primary-* palete no #285854 iznāca gaiši
       tirkīza ("neonzaļa") - wizard soļi, fokusa gredzeni u.c. Pārrakstām
       uz mūsu zīmola zaļo, lai visa sistēma lieto vienu akcenta krāsu. */
    --primary-50: #f1f6f5; --primary-100: #dfeae8; --primary-200: #bfd6d3;
    --primary-300: #98bcb8; --primary-400: #6c9d97; --primary-500: #4a7f78;
    --primary-600: #285854; --primary-700: #1e4843; --primary-800: #173a36;
    --primary-900: #112e2b; --primary-950: #0a1c1a;
    /* "success" arī uz zīmola zaļo (pazūd neonzaļie "Nosūtīts" badge). */
    --success-50: #f1f6f5; --success-100: #dfeae8; --success-200: #bfd6d3;
    --success-300: #98bcb8; --success-400: #6c9d97; --success-500: #4a7f78;
    --success-600: #285854; --success-700: #1e4843; --success-800: #173a36;
    --success-900: #112e2b; --success-950: #0a1c1a;
    /* Teal is legacy brand teal - remap to primary */
    --teal-50: var(--pdc-primary) !important; --teal-100: var(--pdc-primary) !important; --teal-200: var(--pdc-primary) !important; --teal-300: var(--pdc-primary) !important; --teal-400: var(--pdc-primary) !important; --teal-500: var(--pdc-primary) !important; --teal-600: var(--pdc-primary-darker) !important; --teal-700: var(--pdc-primary-darker) !important; --teal-800: var(--pdc-primary-darker) !important; --teal-900: var(--pdc-primary-darker) !important; --teal-950: var(--pdc-primary-darker) !important;
}

/* GDPR/notification consent checkbox - force brand primary, kill the default
   teal #008078 even when checked and disabled (view mode). */
#form\.greetings_enabled:checked,
.fi-fo-field:has(#form\.greetings_enabled) .fi-checkbox-input:checked,
.fi-fo-field:has(#form\.greetings_enabled) input[type="checkbox"]:checked {
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
    accent-color: var(--pdc-primary) !important;
}
#form\.greetings_enabled:checked:disabled,
.fi-fo-field:has(#form\.greetings_enabled) .fi-checkbox-input:checked:disabled {
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
    opacity: 1 !important;
}

/* Brand/sidebar treatment. Filament owns the page, form, table and modal colors. */
.fi-sidebar {
    background: linear-gradient(180deg, #1e4843 0%, #285854 100%) !important;
}

.fi-sidebar-nav-groups {
    background: transparent !important;
}

.fi-sidebar-item.fi-active .fi-sidebar-item-btn {
    background: rgba(255, 255, 255, 0.14) !important;
}

.fi-sidebar-item.fi-active .fi-sidebar-item-label,
.fi-sidebar-item.fi-active .fi-sidebar-item-icon,
.fi-sidebar-item:not(.fi-active) .fi-sidebar-item-btn,
.fi-sidebar-item:not(.fi-active) .fi-sidebar-item-label,
.fi-sidebar-item:not(.fi-active) .fi-sidebar-item-icon {
    color: #ffffff !important;
}

.fi-sidebar-item:not(.fi-active) .fi-sidebar-item-btn:hover {
    background: rgba(255, 255, 255, 0.08) !important;
}

.fi-sidebar-group-label,
.fi-sidebar-group-collapse-btn {
    color: rgba(255, 255, 255, 0.85) !important;
}

/* ── Standardized icon colors ─────────────────────────────────── */
/* Light mode: icons are var(--pdc-primary) on light backgrounds. */
.fi-icon,
.fi-btn .fi-icon,
.fi-section .fi-icon,
.fi-card .fi-icon,
.fi-wi-stats-overview-stat .fi-icon,
.fi-badge .fi-icon,
.fi-alert .fi-icon,
.fi-ta-table .fi-icon {
    color: var(--pdc-primary) !important;
}

/* Colored button icons stay white (solid bg). */
.fi-btn.fi-color-primary .fi-icon,
.fi-btn.fi-color-success .fi-icon,
.fi-btn.fi-color-warning .fi-icon,
.fi-btn.fi-color-danger .fi-icon,
.fi-btn.fi-color-info .fi-icon {
    color: #ffffff !important;
}

/* Dark mode: icons are white on dark backgrounds. */
.dark .fi-icon,
.dark .fi-btn .fi-icon,
.dark .fi-section .fi-icon,
.dark .fi-card .fi-icon,
.dark .fi-wi-stats-overview-stat .fi-icon,
.dark .fi-badge .fi-icon,
.dark .fi-alert .fi-icon,
.dark .fi-ta-table .fi-icon,
.dark .fi-modal .fi-icon,
.dark .fi-dropdown-panel .fi-icon,
.dark .fi-select-options .fi-icon,
.dark .fi-fo-select-options .fi-icon {
    color: #ffffff !important;
}

/* Uncompleted task checkmark: muted gray instead of the global primary icon
   color, so it reads as "not done" next to the completed check. */
.fi-ta-table .pdc-task-uncompleted .fi-icon {
    color: #9ca3af !important;
    opacity: 0.5;
}
.dark .fi-ta-table .pdc-task-uncompleted .fi-icon {
    color: #71717a !important;
    opacity: 0.5;
}

/* Featured star: gold when active, muted when not. The star cell is the toggle. */
.fi-ta-table .pdc-featured-yes .fi-icon {
    color: #eab308 !important;
}
.fi-ta-table .pdc-featured-no .fi-icon {
    color: #9ca3af !important;
    opacity: 0.45;
}
.dark .fi-ta-table .pdc-featured-yes .fi-icon {
    color: #facc15 !important;
}
.dark .fi-ta-table .pdc-featured-no .fi-icon {
    color: #71717a !important;
    opacity: 0.5;
}
.fi-ta-table .pdc-featured-toggle .fi-ta-col {
    cursor: pointer;
}
.fi-ta-table .pdc-featured-toggle .fi-ta-col:hover .fi-icon,
.fi-ta-table .pdc-featured-toggle .fi-ta-col:focus-visible .fi-icon {
    opacity: 1;
}

/* Properties table: give the photo a little breathing room from the row
   checkbox, tuck the star toggle close to the photo, and stop the 3% star
   column from squeezing the icon out of shape. */
.fi-ta.pdc-properties-table .fi-ta-cell-featured-thumb .fi-ta-image {
    margin-left: 6px;
}
.fi-ta.pdc-properties-table .fi-ta-cell-featured-thumb img {
    width: 60px !important;
    height: 40px !important;
    object-fit: cover;
}
.fi-ta.pdc-properties-table .fi-ta-cell-is-featured .fi-ta-icon {
    padding-inline: 2px 0 !important;
}
.fi-ta.pdc-properties-table .fi-ta-cell-is-featured .fi-icon {
    width: 20px !important;
    height: 20px !important;
}

/* Sidebar icons stay as-is - excluded from global icon rules. */
.fi-sidebar .fi-icon {
    color: inherit !important;
}

/* Page title and header action buttons ("Jauns īpašums" etc.) share one row:
   heading block grows, actions stay compact on the right (all viewports -
   Filament stacks them vertically by default). */
.fi-header {
    flex-direction: row !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    gap: 0.75rem !important;
}
.fi-header > div:first-child {
    flex: 1 1 auto !important;
    min-width: 0 !important;
}
.fi-header-actions-ctn {
    flex: 0 0 auto !important;
}

/* All headings - page title and section titles - share one neutral
   (gray/black) color so nothing stands out by accident. */
.fi-section-header-heading,
h1.fi-header-heading {
    color: var(--gray-950) !important;
}

.dark .fi-section-header-heading,
.dark h1.fi-header-heading {
    color: #f9fafb !important;
}

/* Keep the dark shell intentionally monochrome. */
.dark .fi-sidebar,
.dark .fi-topbar,
.dark .fi-header,
.dark .fi-header-ctn,
.dark .fi-main-ctn {
    background: #0b0f14 !important;
    border-color: #27303a !important;
}

.dark .fi-topbar *,
.dark .fi-header *,
.dark .fi-header-ctn * {
    color: #f9fafb !important;
}

.dark .fi-sidebar-item.fi-active .fi-sidebar-item-btn {
    background: #1f2937 !important;
    color: #f9fafb !important;
}

.dark .fi-sidebar-item.fi-active .fi-sidebar-item-label,
.dark .fi-sidebar-item.fi-active .fi-sidebar-item-icon {
    color: #f9fafb !important;
}

.dark .fi-sidebar-item.fi-active .fi-sidebar-item-badge-ctn .fi-badge,
.dark .fi-sidebar-item.fi-active .fi-sidebar-item-badge-ctn .fi-badge-label,
.dark .fi-sidebar-item.fi-active .fi-sidebar-item-badge-ctn .fi-badge-label-ctn {
    background: #0b0f14 !important;
    color: #ffffff !important;
}

/* Mobilās izvēlnes aizvēršanas poga sānjoslas galvenē. */
.pdc-sidebar-close-btn {
    flex: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2.25rem;
    height: 2.25rem;
    margin-inline-end: -0.5rem;
    border-radius: 0.5rem;
    color: #6b7280;
    font-size: 1rem;
    line-height: 1;
}

.pdc-sidebar-close-btn:hover {
    background: rgba(0, 0, 0, 0.06);
    color: #111827;
}

.pdc-sidebar-close-btn:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}

.dark .pdc-sidebar-close-btn {
    color: #9ca3af;
}

.dark .pdc-sidebar-close-btn:hover {
    background: rgba(255, 255, 255, 0.08);
    color: #ffffff;
}

/* Horizontālu vilkšanu pa mobilās izvēlnes virsmu uztver aizvēršanas
   žests; vertikālā ritināšana paliek pārlūkam. */
@media (max-width: 1023px) {
    .fi-sidebar {
        touch-action: pan-y;
    }
}

/* Floating menus and select popovers must clear tables, buttons and cards. */
[x-float],
.fi-dropdown-panel,
.fi-select-options,
.fi-fo-select-options,
.fi-fo-field .fi-select-options,
.fi-dropdown-panel[x-float] {
    z-index: 50000 !important;
}

/* ── Modal stacking fix (root cause) ─────────────────────────────
   .fi-main-ctn is a FLEX ITEM of .fi-layout: any z-index (even 10)
   turns it into an atomic stacking context, burying every fixed-
   position modal/lightbox/editor inside it below the sidebar
   (lg:z-20 desktop, z-30/40 mobile) and the sticky topbar (z-30).
   Keep page-level containers at z-index:auto so Filament modals
   (fixed z-40/50 layers) escape to the root stacking context and
   always paint above the sidebar and header. */
.fi-topbar,
.fi-header,
.fi-main-ctn {
    z-index: auto !important;
}
/* Mobile sidebar must always paint above its close overlay. */
@media (max-width: 1023px) {
    .fi-sidebar {
        z-index: 40 !important;
    }
    .fi-sidebar-close-overlay {
        z-index: 30 !important;
    }
}

/* View pages render disabled selects - the "x" (Clear selection) button is
   dead weight there and must only exist on editable forms. */
.fi-input-wrp.fi-disabled .fi-select-input-value-remove-btn {
    display: none !important;
}

.fi-modal,
.fi-modal-window,
.fi-modal > .fi-modal-close-overlay,
.fi-modal > .fi-modal-window-ctn,
.fi-modal .fi-modal-overlay,
.fi-file-upload .fi-modal,
.pdc-editor-modal,
.pdc-editor-panel,
.cropper-container,
.fi-file-upload-image-editor,
.fi-file-upload-image-editor .fi-modal {
    z-index: 2147483647 !important;
}
/* NOTE: .cropper-modal must NOT get a z-index here - in Cropper.js 1.x the
   drag-box element carries the cropper-modal class (the 50% black overlay that
   covers the image outside the crop box). Forcing it above the crop box
   (z-index: 1) made the whole image, including the selected crop area, appear
   darkened in the property attachments and agent photo editors. The
   .cropper-container above already forms the top stacking context. */

.fi-modal .fi-modal-overlay,
.fi-modal .fi-modal-window,
.pdc-editor-modal .fi-modal-overlay {
    z-index: 2147483647 !important;
}
/* Lightbox must be absolute top - fix gallery lightbox showing under form actions / Piesaistītie klienti / Datumi.
   NOTE: .fi-ta-header must NOT be in this list - z-index on it traps table
   header action modals ("Pievienot klientu" etc.) at z-1, painting them
   below the sidebar and topbar. */
#content.form-actions, .fi-sc-actions, .fi-form-actions, .fi-page-footer {
    z-index: 1 !important;
    position: relative;
}
/* Table header toolbar must stay BELOW the sticky topbar (z-30) so it scrolls
   under the CRM header. It still sits above normal page content; floating
   dropdown panels are fixed at z-50000 and stay above everything. */
.fi-ta-header-toolbar {
    z-index: 25 !important;
    position: relative;
}
/* On mobile the topbar is also sticky; auto keeps the toolbar under it. */
@media (max-width: 1023px) {
    .fi-ta-header-toolbar {
        z-index: auto !important;
    }
}
.fi-section, .fi-resource-relation-managers { z-index: auto !important; position: relative; }
.fi-section { transform: none !important; will-change: auto !important; }
/* Any inline lightbox - force to max */
div[style*="z-index:999999"], div[style*="z-index: 999999"], div[style*="z-index:2147483647"] {
    z-index: 2147483647 !important;
}

.fi-file-upload .fi-btn.fi-color-primary,
.fi-file-upload-image-editor .fi-btn.fi-color-primary,
.pdc-editor-panel .fi-btn.fi-color-primary {
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
    color: #ffffff !important;
}

/* Colored buttons have solid backgrounds, so their labels stay white - only for solid (not outlined/ghost) */
.fi-btn.fi-color-primary:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost),
.fi-btn.fi-color-primary:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost) *,
.fi-btn.fi-color-success:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost),
.fi-btn.fi-color-success:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost) *,
.fi-btn.fi-color-warning:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost),
.fi-btn.fi-color-warning:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost) *,
.fi-btn.fi-color-danger:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost),
.fi-btn.fi-color-danger:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost) *,
.fi-btn.fi-color-info:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost),
.fi-btn.fi-color-info:not(.fi-btn-type-outlined):not(.fi-btn-type-ghost) * {
    color: #ffffff !important;
}

/* Outlined danger (Dzēst atlasītos) must be red on transparent, not white-on-white */
.fi-btn.fi-color-danger.fi-btn-type-outlined {
    background-color: transparent !important;
    border-color: #cf2e2e !important;
    color: #cf2e2e !important;
}
.fi-btn.fi-color-danger.fi-btn-type-outlined * {
    color: #cf2e2e !important;
}
.fi-btn.fi-color-danger.fi-btn-type-outlined:hover {
    background-color: rgba(207,46,46,0.08) !important;
}

.fi-btn.fi-color-primary {
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
}

.fi-btn.fi-color-primary:hover {
    background-color: var(--pdc-primary-darker) !important;
    border-color: var(--pdc-primary-darker) !important;
}

/* Plain (non-button) links use the standard text color in both modes -
   only links explicitly colored primary keep the brand color. */
a.fi-link:not(.fi-btn):not(.fi-color-primary),
a.fi-link:not(.fi-btn):not(.fi-color-primary) .fi-link-label {
    color: inherit !important;
}

.dark a.fi-link:not(.fi-btn):not(.fi-color-primary),
.dark a.fi-link:not(.fi-btn):not(.fi-color-primary) .fi-link-label {
    color: inherit !important;
}

.dark .pdc-map-search {
    background: #0b0f14 !important;
    border-color: #4b5563 !important;
    color: #f3f4f6 !important;
}

.dark .pdc-map-container {
    border-color: #4b5563 !important;
}

.dark .pdc-map-search::placeholder {
    color: #9ca3af !important;
}

.dark .pdc-map-help {
    color: #9ca3af !important;
}

/* Places API (New) adrešu ieteikumu saraksts (skat. google-maps-picker). */
.pdc-pa-panel {
    position: fixed;
    z-index: 2147483000;
    display: none;
    max-height: 18rem;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18);
}

.pdc-pa-item {
    display: flex;
    flex-direction: column;
    gap: 0.1rem;
    width: 100%;
    text-align: left;
    padding: 0.5rem 0.7rem;
    background: transparent;
    border: 0;
    cursor: pointer;
    font: inherit;
}

.pdc-pa-item.is-active {
    background: #f3f4f6;
}

.pdc-pa-main {
    font-size: 0.85rem;
    font-weight: 600;
    color: #111827;
}

.pdc-pa-secondary {
    font-size: 0.75rem;
    color: #6b7280;
}

.dark .pdc-pa-panel {
    background: #111827;
    border-color: #27303a;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
}

.dark .pdc-pa-item.is-active {
    background: #1f2937;
}

.dark .pdc-pa-main {
    color: #f3f4f6;
}

.dark .pdc-pa-secondary {
    color: #9ca3af;
}

/* Keep data cells readable without wrapping column headings or clipping cards. */
.fi-ta-ctn,
.fi-ta-content-ctn,
.fi-ta-content {
    max-width: 100% !important;
    min-width: 0 !important;
}

/* Login page dark mode - match admin dark shell */
.dark .fi-login,
.dark .fi-login-page,
.dark body.fi-login {
    background: #0b0f14 !important;
}

.dark .fi-login .fi-card,
.dark .fi-login-page .fi-card {
    background: #0b0f14 !important;
    border-color: #27303a !important;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3) !important;
}

.dark .fi-login .fi-card *,
.dark .fi-login-page .fi-card * {
    color: #f9fafb !important;
}

.dark .fi-login .fi-btn.fi-color-primary,
.dark .fi-login-page .fi-btn.fi-color-primary {
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
}

.dark .fi-login .fi-btn.fi-color-primary:hover,
.dark .fi-login-page .fi-btn.fi-color-primary:hover {
    background-color: var(--pdc-primary-darker) !important;
    border-color: var(--pdc-primary-darker) !important;
}

.dark .fi-login .fi-input,
.dark .fi-login-page .fi-input {
    border-color: #4b5563 !important;
    color: #f3f4f6 !important;
}

.dark .fi-login .fi-input::placeholder,
.dark .fi-login-page .fi-input::placeholder {
    color: #9ca3af !important;
}

/* Form inputs dark mode - avoid white-on-white */
.dark .fi-input,
.dark .fi-textarea,
.dark .fi-select,
.dark .fi-select select,
.dark .fi-multi-select,
.dark .fi-multi-select select,
.dark .fi-date-time-picker input,
.dark .fi-date-picker input,
.dark .fi-time-picker input,
.dark .fi-color-picker input,
.dark .fi-file-upload input,
.dark .fi-rich-editor .tiptap {
    border-color: #4b5563 !important;
    color: #f3f4f6 !important;
}

.dark .fi-input::placeholder,
.dark .fi-textarea::placeholder {
    color: #9ca3af !important;
}

/* ── Dark mode: our own components (email pop-ups, notices, today list,
   attachments) hardcode light surfaces/text. Swap pure white and near-white
   backgrounds to the app's dark grayscale surfaces, and their dark text to
   light text, so nothing stays white on dark mode. ── */
.dark [style*="background: #ffffff"],
.dark [style*="background:#ffffff"],
.dark [style*="background: #fff;"],
.dark [style*="background:#fff;"] {
    background-color: #111827 !important;
}
.dark [style*="background: #f9fafb"],
.dark [style*="background:#f9fafb"] {
    background-color: #0b0f14 !important;
}
.dark [style*="background: #f3f4f6"],
.dark [style*="background:#f3f4f6"] {
    background-color: #111827 !important;
}
/* Urgent red-tinted icon chips (e.g. "Šodien jāizdara" overdue items) keep
   their near-white #fef2f2 fill otherwise, which leaves the forced-white
   dark-mode icon on a near-white chip. Use a dark red surface instead. */
.dark [style*="background: #fef2f2"],
.dark [style*="background:#fef2f2"] {
    background-color: #450a0a !important;
}
.dark [style*="color: #111827"],
.dark [style*="color:#111827"] {
    color: #f3f4f6 !important;
}
.dark [style*="color: #1f2937"],
.dark [style*="color:#1f2937"] {
    color: #e5e7eb !important;
}
.dark [style*="color: #374151"],
.dark [style*="color:#374151"] {
    color: #d1d5db !important;
}
.dark [style*="color: #4b5563"],
.dark [style*="color:#4b5563"],
.dark [style*="color: #6b7280"],
.dark [style*="color:#6b7280"] {
    color: #9ca3af !important;
}

/* Let Filament handle field-label <-> input gap (fi-fo-field gap-y-2 / field.css).
   Only normalize checkbox/radio inline vertical alignment which was broken by the
   previous global block label override. No global margin-bottom override here. */
.fi-fo-field.fi-fo-field-has-inline-label .fi-fo-field-label {
    align-items: center !important;
}
.fi-fo-field.fi-fo-field-has-inline-label .fi-checkbox-input,
.fi-fo-field.fi-fo-field-has-inline-label .fi-radio-input {
    margin: 0 !important;
}

/* Checkboxes, radios and toggles sit vertically centered against their
   label instead of top-aligned. Filament nudges checkboxes down 0.5rem and
   pulls toggles out with -0.5rem block margins, which also made the control
   overflow its label row by a few pixels - zero both. */
.fi-fo-field .fi-fo-field-label-ctn,
.fi-fo-field .fi-fo-field-label,
.fi-fo-radio > .fi-fo-radio-label,
.fi-fo-checkbox-list .fi-fo-checkbox-list-option {
    align-items: center !important;
}
.fi-fo-radio > .fi-fo-radio-label {
    align-self: center !important;
}
.fi-fo-field .fi-fo-field-label-ctn > .fi-checkbox-input,
.fi-fo-field .fi-fo-field-label > .fi-checkbox-input,
.fi-fo-field .fi-fo-field-label-ctn > .fi-radio-input,
.fi-fo-field .fi-fo-field-label > .fi-radio-input,
.fi-fo-radio > .fi-fo-radio-label > .fi-radio-input,
.fi-fo-checkbox-list .fi-fo-checkbox-list-option .fi-checkbox-input {
    margin-block: 0 !important;
}
.fi-fo-field .fi-fo-field-label-ctn > .fi-toggle,
.fi-fo-field .fi-fo-field-label > .fi-toggle {
    margin-block: 0 !important;
}

/* A self-labeling checkbox/radio/toggle is only one control row tall. When it
   shares a form grid row with a regular field (label + input) it must be
   centered against that row instead of sitting at the top edge. Filament
   wraps every component in .fi-sc-component, which fills the grid cell, so
   center the field inside it. */
.fi-sc-component:has(> .fi-fo-field .fi-fo-field-label > .fi-checkbox-input),
.fi-sc-component:has(> .fi-fo-field .fi-fo-field-label > .fi-radio-input),
.fi-sc-component:has(> .fi-fo-field .fi-fo-field-label > .fi-toggle) {
    display: grid !important;
    align-content: center !important;
    height: 100% !important;
}
.opacity-60 { opacity: 0.6 !important; }
.opacity-0 { opacity: 0 !important; }
.group:hover .group-hover\:opacity-100 { opacity: 1 !important; }

/* Property gallery thumbnails (view + edit): the filename chip and the
   action buttons show only on hover - on touch screens they stay hidden and
   the same actions are offered in the lightbox instead. The GALVENĀ badge
   hides on hover so the chip is not obscured by it. */
.pdc-view-thumb .pdc-thumb-action,
[data-attach-card] .pdc-thumb-action {
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.15s ease;
}
@media (hover: hover) {
    .pdc-view-thumb:hover .pdc-thumb-action,
    [data-attach-card]:hover .pdc-thumb-action {
        opacity: 1;
        pointer-events: auto;
    }
}
.pdc-view-thumb .pdc-thumb-main-badge,
[data-attach-card] .pdc-thumb-main-badge {
    transition: opacity 0.15s ease;
}
.pdc-view-thumb:hover .pdc-thumb-main-badge,
[data-attach-card]:hover .pdc-thumb-main-badge {
    opacity: 0;
}
/* Name overlay stays visible on multiselected edit-gallery cards. */
[data-attach-card] .pdc-attach-overlay-selected {
    opacity: 1 !important;
}

.dark .fi-label {
    color: #f9fafb !important;
}

.dark .fi-hint {
    color: #9ca3af !important;
}

/* Select options in dropdowns */
.dark .fi-select-options,
.dark .fi-fo-select-options {
    background: #0b0f14 !important;
    border-color: #374151 !important;
}

.dark .fi-select-options .fi-select-option,
.dark .fi-fo-select-options .fi-select-option {
    color: #f3f4f6 !important;
}

.dark .fi-select-options .fi-select-option:hover,
.dark .fi-fo-select-options .fi-select-option:hover {
    background: #374151 !important;
}

.dark .fi-select-options .fi-select-option[aria-selected="true"],
.dark .fi-fo-select-options .fi-select-option[aria-selected="true"] {
    background: #2d5a56 !important;
    color: #fff !important;
}

/* File upload dropzone */
.dark .fi-file-upload-dropzone {
    background: #0b0f14 !important;
    border-color: #4b5563 !important;
}

.dark .fi-file-upload-dropzone:hover {
    border-color: var(--pdc-primary) !important;
}

.dark .fi-file-upload-item {
    background: #0b0f14 !important;
    border-color: #374151 !important;
}

/* All checked checkboxes use global accent via var(--pdc-primary) (#285854) - not hardcoded */
input[type="checkbox"]:checked,
.fi-checkbox-input:checked,
.fi-checkbox input:checked,
.fi-fo-field input[type="checkbox"]:checked,
.fi-checkbox-input[checked],
input[type="checkbox"][checked] {
    accent-color: var(--pdc-primary) !important;
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
    --tw-ring-color: var(--pdc-primary) !important;
    --tw-ring-offset-color: var(--pdc-primary) !important;
}
.dark .fi-checkbox input:checked,
.dark .fi-checkbox-input:checked,
.dark input[type="checkbox"]:checked {
    accent-color: var(--pdc-primary) !important;
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
}
/* Checkbox/radio/toggle (unchecked dark) */
.dark .fi-checkbox input,
.dark .fi-radio input,
.dark .fi-toggle input {
    accent-color: var(--pdc-primary) !important;
}

.dark .fi-form-check-label {
    color: #f3f4f6 !important;
}

/* Tabs - light + dark always use primary, kill teal #008078 */
.fi-tabs-nav {
    border-color: #e5e7eb !important;
}
.fi-tabs-tab {
    color: #6b7280 !important;
}
.fi-tabs-tab.fi-active,
.fi-tabs-tab[aria-selected="true"],
[role="tablist"] button[aria-selected="true"],
[role="tab"].fi-active {
    color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
}
.fi-tabs-tab.fi-active::after,
.fi-tabs-tab[aria-selected="true"]::after {
    background-color: var(--pdc-primary) !important;
}
.dark .fi-tabs-nav {
    border-color: #374151 !important;
}

.dark .fi-tabs-tab {
    color: #9ca3af !important;
}

.dark .fi-tabs-tab.fi-active,
.dark .fi-tabs-tab[aria-selected="true"],
.dark [role="tablist"] button[aria-selected="true"] {
    color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
}

/* Property edit - Apraksts section: the WYSIWYG editor should sit flush
   beneath the Apraksts/Versijas tab row, not inside a nested contained
   card with its own 1.5rem padding. */
.pdc-desc-tabs.fi-contained {
    border-radius: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
}
.pdc-desc-tabs .fi-sc-tabs-tab.fi-active {
    margin-top: 0 !important;
    padding: 0 !important;
}

/* Apraksts tab bar: remove the nav's own horizontal/top inner padding so the
   tabs sit at the section content edge, keep the bottom padding as the gap to
   the editor, and drop the contained-tab bottom border. */
.pdc-desc-tabs nav.fi-tabs {
    padding: 0 0 10px !important;
    border-bottom: 0 !important;
}

/* Without any saved description versions there is nothing to switch
   between: hide the whole tab row and keep only the editor. The Versijas
   tab is only rendered when description revisions exist. */
.pdc-desc-tabs nav.fi-tabs:not(:has(button[data-tab-key="versijas::data::tab"])) {
    display: none !important;
}

/* Teal palette → brand (legacy) */
.fi-color-teal, .dark .fi-color-teal { --color-50: var(--pdc-primary) !important; --color-100: var(--pdc-primary) !important; --color-200: var(--pdc-primary) !important; --color-300: var(--pdc-primary) !important; --color-400: var(--pdc-primary) !important; --color-500: var(--pdc-primary) !important; --color-600: var(--pdc-primary-darker) !important; --color-700: var(--pdc-primary-darker) !important; --color-800: var(--pdc-primary-darker) !important; --color-900: var(--pdc-primary-darker) !important; --color-950: var(--pdc-primary-darker) !important; }
/* Buttons: ALL semantic colors render as brand (only 2 button styles: primary solid / gray). Badges/count bubbles keep their real semantic colors */
.fi-btn.fi-color-teal, .fi-btn.fi-color-primary, .fi-btn.fi-color-success, .fi-btn.fi-color-danger, .fi-btn.fi-color-warning, .fi-btn.fi-color-info,
.dark .fi-btn.fi-color-teal, .dark .fi-btn.fi-color-primary, .dark .fi-btn.fi-color-success, .dark .fi-btn.fi-color-danger, .dark .fi-btn.fi-color-warning, .dark .fi-btn.fi-color-info {
    --color-50: var(--pdc-primary) !important; --color-100: var(--pdc-primary) !important; --color-200: var(--pdc-primary) !important; --color-300: var(--pdc-primary) !important; --color-400: var(--pdc-primary) !important; --color-500: var(--pdc-primary) !important; --color-600: var(--pdc-primary-darker) !important; --color-700: var(--pdc-primary-darker) !important; --color-800: var(--pdc-primary-darker) !important; --color-900: var(--pdc-primary-darker) !important; --color-950: var(--pdc-primary-darker) !important;
    background-color: var(--pdc-primary) !important; border-color: var(--pdc-primary) !important; color: #ffffff !important;
}
.fi-btn.fi-color-teal:hover, .fi-btn.fi-color-primary:hover, .fi-btn.fi-color-success:hover, .fi-btn.fi-color-danger:hover, .fi-btn.fi-color-warning:hover, .fi-btn.fi-color-info:hover {
    background-color: var(--pdc-primary-darker) !important; border-color: var(--pdc-primary-darker) !important;
}
.fi-btn.fi-color-teal.fi-btn-type-outlined, .fi-btn.fi-color-primary.fi-btn-type-outlined, .fi-btn.fi-color-success.fi-btn-type-outlined, .fi-btn.fi-color-danger.fi-btn-type-outlined, .fi-btn.fi-color-warning.fi-btn-type-outlined, .fi-btn.fi-color-info.fi-btn-type-outlined {
    background-color: transparent !important; border-color: var(--pdc-primary) !important; color: var(--pdc-primary) !important;
}
.fi-btn.fi-color-teal.fi-btn-type-outlined *, .fi-btn.fi-color-primary.fi-btn-type-outlined *, .fi-btn.fi-color-success.fi-btn-type-outlined *, .fi-btn.fi-color-danger.fi-btn-type-outlined *, .fi-btn.fi-color-warning.fi-btn-type-outlined *, .fi-btn.fi-color-info.fi-btn-type-outlined * {
    color: var(--pdc-primary) !important;
}

/* Cards in dark mode */
.dark .fi-card {
    background: #0b0f14 !important;
    border-color: #27303a !important;
}

/* Tables in dark mode */
.dark .fi-ta-table {
    border-color: #374151 !important;
}

.dark .fi-ta-table th {
    background: #0b0f14 !important;
    color: #f9fafb !important;
    border-color: #374151 !important;
}

.dark .fi-ta-table td {
    border-color: #374151 !important;
    color: #f3f4f6 !important;
}

/* Clickable table rows (record URL / row action): visible hover, click and
   tap feedback. Paint the <tr> itself, not the cells - on the stacked mobile
   layout the row is a grid with gaps between cells, and cell backgrounds
   leave that whitespace uncolored. */
.fi-ta-table .fi-ta-row.fi-clickable {
    cursor: pointer;
}
.fi-ta-table .fi-ta-row.fi-clickable:hover {
    background: #f3f4f6 !important;
}
.fi-ta-table .fi-ta-row.fi-clickable:active {
    background: #e5e7eb !important;
}
.dark .fi-ta-table .fi-ta-row.fi-clickable:hover {
    background: #161d26 !important;
}
.dark .fi-ta-table .fi-ta-row.fi-clickable:active {
    background: #1f2733 !important;
}

/* Table action dropdown/menu */
.dark .fi-ta-table [x-float],
.dark .fi-ta-table .fi-dropdown-panel,
.dark .fi-table .fi-dropdown-panel {
    background: #0b0f14 !important;
    border-color: #374151 !important;
}

.dark .fi-ta-table .fi-dropdown-panel .fi-dropdown-item,
.dark .fi-table .fi-dropdown-panel .fi-dropdown-item {
    color: #f3f4f6 !important;
}

.dark .fi-ta-table .fi-dropdown-panel .fi-dropdown-item:hover,
.dark .fi-table .fi-dropdown-panel .fi-dropdown-item:hover {
    background: #374151 !important;
}

/* Section headers in dark mode */
.dark .fi-section-header-heading {
    color: #f9fafb !important;
}

/* Badges in dark mode */
.dark .fi-badge {
    background: #0b0f14 !important;
    color: #f3f4f6 !important;
    border-color: #374151 !important;
}

/* Alerts in dark mode */
.dark .fi-alert {
    background: #0b0f14 !important;
    border-color: #374151 !important;
    color: #f3f4f6 !important;
}

/* Modals in dark mode */
.dark .fi-modal-content {
    background: #0b0f14 !important;
    border-color: #27303a !important;
}

.dark .fi-modal-header {
    border-color: #27303a !important;
}

/* Filament only gives the modal header a bottom padding in modals WITHOUT
   content (`.fi-modal-window:not(.fi-modal-window-has-content)`). Every
   content-bearing modal - "Nosūtīt juristam" and the rest - therefore collapses
   the header to its text height, so the heading sits flush against the first
   content row. The close button is absolutely positioned against the window
   (`top: 1rem`) and so never lines up with a header that has unequal padding.
   Restore a matching bottom padding and anchor the close button to the header
   box, so heading and button share one vertical centre line at every width. */
.fi-modal:not(.fi-modal-has-sticky-header) > .fi-modal-window-ctn > .fi-modal-window > .fi-modal-header {
    padding-bottom: 1.5rem !important;
    position: relative;
}

.fi-modal:not(.fi-modal-has-sticky-header) > .fi-modal-window-ctn > .fi-modal-window > .fi-modal-header > .fi-modal-close-btn {
    top: 1.5rem;
    inset-inline-end: 1.5rem;
}

/* Keep the heading clear of the absolutely positioned close button. */
.fi-modal-window-has-close-btn > .fi-modal-header > div {
    padding-inline-end: 3rem;
}

.dark .fi-modal-footer {
    border-color: #27303a !important;
}

/* Faint light-mode-only separators on modal header and start-aligned footer. */
html:not(.dark) .fi-modal-header {
    border-bottom: 1px solid #e5e7eb !important;
}

html:not(.dark) .fi-modal-footer.fi-align-start {
    border-top: 1px solid #e5e7eb !important;
}

/* Filament gives the non-sticky modal footer bottom padding only. On phones
   the buttons then start exactly at the footer's top edge and look pasted to
   the content above, especially in dark mode. Add a real top inset. */
@media (max-width: 767px) {
    .fi-modal:not(.fi-modal-has-sticky-footer) > .fi-modal-window-ctn > .fi-modal-window > .fi-modal-footer {
        padding-top: 1rem !important;
    }
}

/* The start-aligned footer keeps its buttons at the left edge at every width;
   without a top inset they sit flush against the footer's background change,
   which is most visible in dark mode. */
.fi-modal:not(.fi-modal-has-sticky-footer) > .fi-modal-window-ctn > .fi-modal-window > .fi-modal-footer.fi-align-start {
    padding-top: 1rem !important;
}

/* NOTE: no manual modal positioning overrides - Filament centers and sizes
   modal windows natively; forcing top/left/transform on inner containers
   pushes content off-screen (heading/select rendered above the viewport). */

/* Global dark mode overrides for view page data cards */
html.dark .fi-section,
html.dark .fi-section .fi-section-content,
html.dark .rounded-xl,
html.dark [class*="rounded-xl"] {
    background-color: #0b0f14 !important;
    border-color: #27303a !important;
}
html.dark .rounded-xl dt,
html.dark .rounded-xl .text-gray-500,
html.dark .rounded-xl .text-emerald-700 {
    color: #9ca3af !important;
}
html.dark .rounded-xl dd,
html.dark .rounded-xl .text-gray-900,
html.dark .rounded-xl .font-semibold,
html.dark .fi-section-content dd {
    color: #f3f4f6 !important;
}
html.dark .rounded-xl .text-emerald-900 {
    color: #ffffff !important;
}

/* Table search/filter inputs - comprehensive override */
.dark .fi-ta-search-input,
.dark .fi-ta-filter-form .fi-input,
.dark .fi-table-search-input,
.dark .fi-table-filter-form .fi-input,
.dark .fi-toolbar .fi-input,
.dark [data-filament-table-search] input,
.dark [data-filament-table-filter] input,
.dark .fi-table-filters-form .fi-input {
    background: #0b0f14 !important;
    border-color: #4b5563 !important;
    color: #f3f4f6 !important;
}

.dark .fi-ta-search-input::placeholder,
.dark .fi-table-search-input::placeholder,
.dark .fi-toolbar .fi-input::placeholder {
    color: #9ca3af !important;
}

.dark .fi-ta-search-input:focus,
.dark .fi-table-search-input:focus,
.dark .fi-toolbar .fi-input:focus {
    --tw-ring-color: var(--pdc-primary) !important;
    --tw-ring-offset-color: #0b0f14 !important;
    border-color: var(--pdc-primary) !important;
}

/* Table action buttons - force white icons on transparent in dark mode */
.dark .fi-ta-actions .fi-btn,
.dark .fi-ta-header-actions .fi-btn,
.dark .fi-page-header .fi-btn,
.dark .fi-ta-table .fi-btn {
    background: transparent !important;
    color: #ffffff !important;
    border-color: transparent !important;
}

.dark .fi-ta-actions .fi-btn:hover,
.dark .fi-ta-header-actions .fi-btn:hover,
.dark .fi-page-header .fi-btn:hover,
.dark .fi-ta-table .fi-btn:hover {
    background: rgba(255, 255, 255, 0.1) !important;
}

.dark .fi-ta-actions .fi-btn svg,
.dark .fi-ta-header-actions .fi-btn svg,
.dark .fi-page-header .fi-btn svg,
.dark .fi-ta-table .fi-btn svg {
    color: #ffffff !important;
}

/* Dropdown action buttons inside table */
.dark .fi-ta-table .fi-dropdown-panel .fi-btn,
.dark .fi-table .fi-dropdown-panel .fi-btn {
    background: transparent !important;
    color: #ffffff !important;
}

.dark .fi-ta-table .fi-dropdown-panel .fi-btn:hover,
.dark .fi-table .fi-dropdown-panel .fi-btn:hover {
    background: #374151 !important;
}

/* ── Table action buttons ────────────────────────────────────────
   Every action in a table shares one neutral text+icon color: the row
   action and bulk action triggers, their dropdown menu items and the
   header toolbar action buttons. This overrides Filament's per-action
   colors (success/primary/etc.) so no single action stands out. Delete
   actions (soft + permanent) keep the red accent instead. */
.fi-ta-actions .fi-btn,
.fi-ta-actions .fi-icon-btn,
.fi-ta-actions .fi-icon,
.fi-ta-header-toolbar .fi-ac-btn-action,
.fi-ta-header-toolbar .fi-ac-icon-btn-action,
.fi-ta-header-toolbar .fi-ac-btn-group,
.fi-ta-header-toolbar .fi-ac-btn-action .fi-icon,
.fi-ta-header-toolbar .fi-ac-icon-btn-action .fi-icon,
.fi-ta-header-toolbar .fi-ac-btn-group .fi-icon,
.fi-dropdown-list-item.fi-ac-grouped-action,
.fi-dropdown-list-item.fi-ac-grouped-action .fi-icon {
    color: #374151 !important;
}
.dark .fi-ta-actions .fi-btn,
.dark .fi-ta-actions .fi-icon-btn,
.dark .fi-ta-actions .fi-icon,
.dark .fi-ta-header-toolbar .fi-ac-btn-action,
.dark .fi-ta-header-toolbar .fi-ac-icon-btn-action,
.dark .fi-ta-header-toolbar .fi-ac-btn-group,
.dark .fi-ta-header-toolbar .fi-ac-btn-action .fi-icon,
.dark .fi-ta-header-toolbar .fi-ac-icon-btn-action .fi-icon,
.dark .fi-ta-header-toolbar .fi-ac-btn-group .fi-icon,
.dark .fi-dropdown-list-item.fi-ac-grouped-action,
.dark .fi-dropdown-list-item.fi-ac-grouped-action .fi-icon {
    color: #d4d4d8 !important;
}
.fi-dropdown-list-item.fi-ac-grouped-action:hover {
    color: #111827 !important;
}
.dark .fi-dropdown-list-item.fi-ac-grouped-action:hover {
    color: #f4f4f5 !important;
}
/* Delete actions (soft + permanent) keep the red accent. */
.fi-ta-actions .fi-color-danger,
.fi-ta-actions .fi-color-danger .fi-icon,
.fi-ta-header-toolbar .fi-color-danger,
.fi-ta-header-toolbar .fi-color-danger .fi-icon,
.fi-dropdown-list-item.fi-ac-grouped-action.fi-color-danger,
.fi-dropdown-list-item.fi-ac-grouped-action.fi-color-danger .fi-icon,
.fi-dropdown-list-item.fi-ac-grouped-action.fi-color-danger:hover,
.fi-dropdown-list-item.fi-ac-grouped-action.fi-color-danger .fi-dropdown-list-item-label {
    color: #cf2e2e !important;
}
.dark .fi-ta-actions .fi-color-danger,
.dark .fi-ta-actions .fi-color-danger .fi-icon,
.dark .fi-ta-header-toolbar .fi-color-danger,
.dark .fi-ta-header-toolbar .fi-color-danger .fi-icon,
.dark .fi-dropdown-list-item.fi-ac-grouped-action.fi-color-danger,
.dark .fi-dropdown-list-item.fi-ac-grouped-action.fi-color-danger .fi-icon,
.dark .fi-dropdown-list-item.fi-ac-grouped-action.fi-color-danger:hover {
    color: #f87171 !important;
}

.fi-ta-content-ctn {
    overflow-x: auto !important;
}

/* Filament's 4xl filter dropdown is wider than the table toolbar below ~1000px,
   so it starts at the content edge and runs past the viewport. Keep it inside
   the toolbar (which is already inset from the screen edges). */
.fi-ta-filters-dropdown .fi-dropdown-panel {
    width: min(56rem, 100%) !important;
    max-width: 100% !important;
}

.fi-ta-table {
    table-layout: auto !important;
    box-sizing: border-box !important;
    width: 100% !important;
}
@media (max-width: 767px) {
    .fi-ta-content-ctn, .fi-ta-ctn { overflow-x: auto !important; }
}
/* Filament returns stacked tables to horizontal layout at its sm breakpoint
   (640px), so everything that restyles stacked rows must stop at 639px -
   otherwise 640-767px gets grid rows/fixed layout applied to a real table. */
@media (max-width: 639px) {
    .fi-ta-table { min-width: 0 !important; table-layout: fixed !important; }

    /* ── Stacked (mobile) tables ───────────────────────────────────── */
    /* Center the sort selects of stacked tables */
    .fi-ta-table-stacked-header-cell { justify-content: center !important; }
    .fi-ta-table-stacked-sorting { flex: 0 1 auto !important; justify-content: center !important; gap: 0.5rem !important; }

    /* Values stack in 2 columns where the cell grid allows it */
    .fi-ta-table-stacked-on-mobile > tbody > tr {
        display: grid !important;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        column-gap: 1rem !important;
        row-gap: 0 !important;
    }
    /* Full-width cells: bulk select + row actions + long text (activity feed detail) */
    .fi-ta-table-stacked-on-mobile > tbody > tr > td.fi-ta-selection-cell,
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(> .fi-ta-actions),
    .fi-ta-table-stacked-on-mobile > tbody > tr > td.fi-ta-cell-detail { grid-column: 1 / -1 !important; }
    /* Cells without labels (actions) keep their existing alignment */
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(> .fi-ta-actions) {
        text-align: right !important;
        padding-block: 0.25rem !important;
    }

    /* Mobile stacked tables: every labelled value reads left-to-right; only
       the row actions stay right-aligned. Filament applies align-end to both
       the <td> and the inner .fi-ta-text, so both must be overridden. */
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:not(:has(> .fi-ta-actions)) {
        text-align: left !important;
    }
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:not(:has(> .fi-ta-actions)) .fi-ta-cell-content,
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:not(:has(> .fi-ta-actions)) .fi-ta-col,
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:not(:has(> .fi-ta-actions)) .fi-ta-text,
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:not(:has(> .fi-ta-actions)) .fi-ta-text-item,
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:not(:has(> .fi-ta-actions)) .fi-ta-text-summary {
        text-align: left !important;
        justify-content: flex-start !important;
    }

    /* Tukšas attēlu šūnas (bez bildes) mobilajā nerāda vispār. */
    .fi-ta-table-stacked-on-mobile > tbody > tr > td.fi-ta-cell-featured-thumb:not(:has(img)) { display: none !important; }

    /* Standarta mobilā ieraksta rinda visās tabulās: pirmajā rindā ir
       ieraksta attēls (attēlu tabulās) vai nosaukums (pārējās), bet labajā
       malā - izcelšanas zvaigzne, atlases ķeksītis un ātro darbību poga.
       Ja ir attēls, nosaukums pāriet otrajā rindā; pārējās šūnas seko zemāk
       divās kolonnās. Dashboard widget tabulas (Top aģenti, gada komisijas,
       kategoriju līderi) paliek savā grid izkārtojumā. */
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(.fi-ta-image img) {
        grid-column: 1 / -1 !important;
        grid-row: 1 !important;
        align-self: center !important;
        display: flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(.fi-ta-image img) .fi-ta-cell-label {
        display: none !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td:is(.fi-ta-cell-title, .fi-ta-cell-name, .fi-ta-cell-subject, [class~="fi-ta-cell-property.title"]) {
        grid-column: 1 / -1 !important;
        grid-row: 1 !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr:has(> td .fi-ta-image img) > td:is(.fi-ta-cell-title, .fi-ta-cell-name, .fi-ta-cell-subject, [class~="fi-ta-cell-property.title"]) {
        grid-row: 2 !important;
    }
    /* Bez attēla nosaukumam jāatstāj vieta labās puses vadības elementiem. */
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr:not(:has(> td .fi-ta-image img)):has(> td > .fi-ta-actions) > td:is(.fi-ta-cell-title, .fi-ta-cell-name, .fi-ta-cell-subject, [class~="fi-ta-cell-property.title"]) {
        padding-inline-end: 3.75rem !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr:not(:has(> td .fi-ta-image img)):has(> td.fi-ta-selection-cell) > td:is(.fi-ta-cell-title, .fi-ta-cell-name, .fi-ta-cell-subject, [class~="fi-ta-cell-property.title"]) {
        padding-inline-end: 4.75rem !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr:not(:has(> td .fi-ta-image img)):has(> td.pdc-featured-toggle) > td:is(.fi-ta-cell-title, .fi-ta-cell-name, .fi-ta-cell-subject, [class~="fi-ta-cell-property.title"]) {
        padding-inline-end: 7rem !important;
    }
    /* Visi trīs vadības elementi ir vienā rindā ar attēlu/nosaukumu pie
       labās malas. Filament liek atlases šūnu absolūti (top:0;
       inset-inline-end) un dod tai fiksētu platumu - atgriežam to plūsmā. */
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(> .fi-ta-actions),
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td.fi-ta-selection-cell,
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td.pdc-featured-toggle {
        grid-column: 2 !important;
        grid-row: 1 !important;
        justify-self: end !important;
        align-self: center !important;
        width: auto !important;
        margin-block: 0 !important;
        padding: 0 !important;
        position: relative !important;
        z-index: 2 !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(> .fi-ta-actions) {
        margin-inline-end: 0 !important;
        padding-inline: 1rem !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td.fi-ta-selection-cell {
        inset: auto !important;
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        margin-inline-end: 3.25rem !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr:not(:has(> td > .fi-ta-actions)) > td.fi-ta-selection-cell {
        margin-inline-end: 1rem !important;
    }
    /* Zvaigznes šūna ir bloks: flex centrē ikonu pret atlases ķeksīti un
       atstāj 16px spraugu starp abiem. */
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr > td.pdc-featured-toggle {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        margin-inline-end: 5.25rem !important;
    }
    .fi-ta:not(.pdc-top-agents):not(.pdc-yearly-commission):not(.pdc-category-leaders) .fi-ta-table-stacked-on-mobile > tbody > tr:not(:has(> td.fi-ta-selection-cell)) > td.pdc-featured-toggle {
        margin-inline-end: 3.25rem !important;
    }

    /* Īpašumu rindai nedaudz lielāks vertikālais atstarps un bilde sākas
       turpat, kur pārējais saturs - bez 6px nobīdes, kas desktopā atdala
       bildi no rindas ķeksīša. */
    .fi-ta.pdc-properties-table .fi-ta-table-stacked-on-mobile > tbody > tr {
        padding-block: 1rem !important;
    }
    .fi-ta.pdc-properties-table .fi-ta-cell-featured-thumb .fi-ta-image {
        margin-left: 0 !important;
    }

    /* Status dropdown (SelectColumn, contact form submissions) gets its own full-width row */
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(.fi-ta-select) { grid-column: 1 / -1 !important; }
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(.fi-ta-select) select { width: 100% !important; }
    /* Gap between the status dropdown row and the actions row below it */
    .fi-ta-table-stacked-on-mobile > tbody > tr > td:has(.fi-ta-select) + td:has(> .fi-ta-actions) { margin-top: 0.75rem !important; }
}

.fi-ta-table td {
    white-space: normal !important;
    word-break: normal !important;
    overflow-wrap: anywhere !important;
    min-width: 0 !important;
}

.fi-ta-table td.pdc-nowrap,
.fi-ta-table td.pdc-nowrap .fi-ta-text {
    white-space: nowrap !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
}

.fi-ta-table th {
    white-space: nowrap !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
}

/* A narrow column must wrap its label instead of running into the next one,
   but the sort icon has to stay on the same line: if it is allowed to wrap it
   drops below the label and the whole header stops being vertically centered. */
.fi-ta-table .fi-ta-header-cell-sort-btn {
    flex-wrap: nowrap !important;
    min-width: 0 !important;
    overflow-wrap: anywhere !important;
}

/* Tablet and small-desktop tables: the wide resource lists have to share one
   row, so use a fixed layout and let headers wrap. This keeps the table inside
   the panel instead of scrolling sideways; the stacked cards below 640px are
   untouched. Tables without row selection (dashboard cards) keep auto layout. */
@media (min-width: 640px) and (max-width: 1400px) {
    .fi-ta-table:has(> thead > tr > th.fi-ta-selection-cell) {
        table-layout: fixed !important;
        min-width: 0 !important;
    }

    .fi-ta-table th.fi-ta-selection-cell { width: 44px !important; }
    .fi-ta-table th.fi-ta-actions-header-cell { width: 48px !important; }

    .fi-ta-table th.fi-ta-header-cell {
        white-space: normal !important;
        padding-inline: 0.375rem !important;
    }

    .fi-ta-table .fi-ta-header-cell-sort-btn {
        flex-wrap: nowrap !important;
        min-width: 0 !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
        gap: 0.25rem !important;
    }

    /* The primary text column gets the room the short columns do not need. */
    .fi-ta-table:has(> thead > tr > th.fi-ta-selection-cell) th.fi-ta-header-cell-name,
    .fi-ta-table:has(> thead > tr > th.fi-ta-selection-cell) th.fi-ta-header-cell-title,
    .fi-ta-table:has(> thead > tr > th.fi-ta-selection-cell) th.fi-ta-header-cell-subject,
    .fi-ta-table:has(> thead > tr > th.fi-ta-selection-cell) th.fi-ta-header-cell-property\.title,
    .fi-ta-table:has(> thead > tr > th.fi-ta-selection-cell) th.fi-ta-header-cell-client\.name {
        width: 18% !important;
    }

    .fi-ta-table td:has(> .fi-ta-actions) {
        width: auto !important;
        min-width: 0 !important;
        padding-inline: 0.25rem !important;
    }

    .fi-ta-table td > .fi-ta-actions { gap: 0.25rem !important; }

    .fi-ta-table .fi-ac-icon-btn-group { margin: 0 !important; }

    /* Filament gives the status select a 12rem minimum, which is wider than
       the column it lives in at tablet widths. */
    .fi-ta-table .fi-ta-select {
        width: 100% !important;
        min-width: 0 !important;
    }

    .fi-ta-table .fi-badge { white-space: normal !important; }

    /* Cells carry 0.75rem of inline padding each side, which leaves very
       little text room once the columns share a tablet-width row. */
    .fi-ta-table .fi-ta-text { padding-inline: 0.25rem !important; }

    /* Keep phone numbers, prices and dates inside their column instead of
       letting the nowrap cell run over its neighbour. */
    .fi-ta-table td.pdc-nowrap,
    .fi-ta-table td.pdc-nowrap .fi-ta-text { white-space: normal !important; }
}

/* Search run progress, shown in the Meklētāji table and on the edit page. */
.pdc-search-progress {
    display: flex;
    flex-direction: column;
    gap: 0.3rem;
    min-width: 7rem;
}
.pdc-search-progress-head {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.78rem;
    font-weight: 700;
    line-height: 1.2;
    color: #111827;
    white-space: normal;
}
.pdc-search-progress-head i { color: var(--pdc-primary); }
.pdc-search-progress-message {
    font-size: 0.72rem;
    line-height: 1.35;
    color: #6b7280;
    word-break: break-word;
}
.pdc-search-progress-track {
    position: relative;
    height: 4px;
    overflow: hidden;
    border-radius: 9999px;
    background: #e5e7eb;
}
.pdc-search-progress-bar {
    position: absolute;
    inset-block: 0;
    width: 40%;
    border-radius: 9999px;
    background: var(--pdc-primary);
    animation: pdc-search-progress-slide 1.3s ease-in-out infinite;
}
@keyframes pdc-search-progress-slide {
    0% { left: -40%; }
    100% { left: 100%; }
}
.pdc-search-progress-done,
.pdc-search-progress-failed {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
    font-size: 0.75rem;
    line-height: 1.35;
}
.pdc-search-progress-done { color: #0f7d60; }
.pdc-search-progress-failed { color: #b91c1c; }
.pdc-search-progress-done strong,
.pdc-search-progress-failed strong { font-weight: 700; }
.pdc-search-progress-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem 0.9rem;
    font-size: 0.72rem;
    color: #6b7280;
}
.pdc-search-progress-panel {
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
}
.pdc-search-progress-panel .pdc-search-progress-track { height: 6px; }
.pdc-search-progress-panel .pdc-search-progress-head { font-size: 0.875rem; }
html.dark .pdc-search-progress-head { color: #f3f4f6; }
html.dark .pdc-search-progress-message,
html.dark .pdc-search-progress-meta { color: #9ca3af; }
html.dark .pdc-search-progress-track { background: #374151; }
html.dark .pdc-search-progress-done { color: #6ee7b7; }
html.dark .pdc-search-progress-failed { color: #fca5a5; }

/* Searchers list: each value keeps its own column on a single line inside
   the 7xl content column. Auto layout (not the tablet fixed layout) so a
   value is never squeezed into two rows; long names are truncated at the
   column definition with the full text in the tooltip. */
@media (min-width: 640px) {
    .fi-ta.pdc-searches-table .fi-ta-table {
        table-layout: auto !important;
    }

    .fi-ta.pdc-searches-table .fi-ta-table td.pdc-nowrap,
    .fi-ta.pdc-searches-table .fi-ta-table td.pdc-nowrap .fi-ta-text {
        white-space: nowrap !important;
        word-break: normal !important;
        overflow-wrap: normal !important;
    }
}

/* The search table is auto-width and tight, so use the same compact inline
   inset for headers, text values and the custom Progress cell. This keeps
   every column aligned without widening the table. */
@media (min-width: 640px) {
    .fi-ta.pdc-searches-table .fi-ta-table th.fi-ta-header-cell,
    .fi-ta.pdc-searches-table .fi-ta-table .fi-ta-text,
    .fi-ta.pdc-searches-table .fi-ta-table .fi-ta-cell-progress > .fi-ta-cell-content {
        padding-inline: 0.375rem !important;
    }
}

/* Stacked phone cards keep wrapping: each value sits in a half-width cell. */
@media (max-width: 639px) {
    .fi-ta.pdc-searches-table .fi-ta-table td.pdc-nowrap,
    .fi-ta.pdc-searches-table .fi-ta-table td.pdc-nowrap .fi-ta-text {
        white-space: normal !important;
    }
}

/* Narrower desktops drop the agent column first: the list is already scoped
   to the signed-in agent for everyone except administrators. */
@media (min-width: 640px) and (max-width: 1600px) {
    .fi-ta.pdc-searches-table th.fi-ta-header-cell-user\.name,
    .fi-ta.pdc-searches-table td.fi-ta-cell-user\.name {
        display: none !important;
    }
}

/* Then the schedule details step out, so the table keeps fitting instead of
   scrolling; the frequency and area remain editable on the record page. */
@media (min-width: 640px) and (max-width: 1600px) {
    .fi-ta.pdc-searches-table th.fi-ta-header-cell-frequency,
    .fi-ta.pdc-searches-table td.fi-ta-cell-frequency {
        display: none !important;
    }
}

@media (min-width: 640px) and (max-width: 1180px) {
    .fi-ta.pdc-searches-table th.fi-ta-header-cell-area-range,
    .fi-ta.pdc-searches-table td.fi-ta-cell-area-range {
        display: none !important;
    }
}

@media (min-width: 640px) and (max-width: 1100px) {
    .fi-ta.pdc-searches-table th.fi-ta-header-cell-portals,
    .fi-ta.pdc-searches-table td.fi-ta-cell-portals {
        display: none !important;
    }
}

/* Shared desktop chrome for the CRM list tables (properties and found
   listings): tighter cell padding, compact action buttons and edge-to-edge
   thumbnails. Column sets stay per table. */
@media (min-width: 640px) {
    /* Filament insets cell text by 0.75rem per side while these headers use
       0.375rem, which left every title 6px to the left. Cells take the header
       inset instead. */
    .fi-ta.pdc-crm-table .fi-ta-table .fi-ta-text {
        padding-inline: 0.375rem !important;
    }

    /* A thumbnail needs its 60px, not another 24px of cell padding. */
    .fi-ta.pdc-crm-table .fi-ta-table .fi-ta-image {
        padding-inline: 0 !important;
    }

    .fi-ta.pdc-crm-table .fi-ta-table th.fi-ta-header-cell {
        padding-inline: 0.375rem !important;
    }

    .fi-ta.pdc-crm-table .fi-ta-table .fi-ta-header-cell-sort-btn {
        gap: 0.25rem !important;
    }

    .fi-ta.pdc-crm-table .fi-ta-table td:has(> .fi-ta-actions) {
        width: auto !important;
        min-width: 0 !important;
        padding-inline: 0.25rem !important;
    }

    .fi-ta.pdc-crm-table .fi-ta-table td > .fi-ta-actions {
        gap: 0.25rem !important;
    }

    /* Filament's icon buttons carry a -8px margin that assumes the default
       1rem action-cell padding; these tables use a tighter action column. */
    .fi-ta.pdc-crm-table .fi-ta-table .fi-ac-icon-btn-group {
        margin: 0 !important;
    }
}

/* Found listings: same column rhythm as the properties list, but the ad
   title is a full sentence rather than a property name, so it stays on one
   line and ends in an ellipsis (the full text is in the row tooltip). The
   wider thumbnail column leaves breathing room before the name. */
@media (min-width: 640px) {
    .fi-ta.pdc-found-table .fi-ta-table {
        table-layout: fixed !important;
    }

    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-selection-cell { width: 4% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-image-url { width: 6% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-title { width: 20% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-portal { width: 6.5% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-price-eur { width: 8.5% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-area-m2 { width: 7% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-location { width: 8.5% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-first-seen-at { width: 10.5% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-offer-sent-at { width: 9% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-status { width: 7% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-header-cell-user\.name { width: 8.5% !important; }
    .fi-ta.pdc-found-table .fi-ta-table th.fi-ta-actions-header-cell { width: 4.5% !important; }

    .fi-ta.pdc-found-table .fi-ta-table td.fi-ta-cell-title .fi-ta-col {
        display: block !important;
        min-width: 0 !important;
    }

    .fi-ta.pdc-found-table .fi-ta-table td.fi-ta-cell-title .fi-ta-text {
        display: block !important;
        max-width: 100% !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        padding-inline-start: 0.5rem !important;
    }
}

/* Desktop properties table: twelve columns share one row, so use a fixed
   layout and give the title a quarter of the width. Auto layout let the
   compact columns keep their max-content width and squeezed the title down to
   a few characters per line; fixed widths keep the table inside the panel
   without horizontal scrolling. */
@media (min-width: 640px) {
    .fi-ta.pdc-properties-table .fi-ta-table {
        table-layout: fixed !important;
    }

    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-selection-cell { width: 4% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-featured-thumb { width: 6% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-is-featured { width: 3% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-title { width: 18.5% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-category { width: 8.5% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-status { width: 7.5% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-city { width: 12% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-kadastra-nr { width: 9.5% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-price-eur { width: 8.5% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-owner\.name { width: 8% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-updated-at { width: 10% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-actions-header-cell { width: 4.5% !important; }

    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell {
        white-space: normal !important;
    }

    .fi-ta.pdc-properties-table .fi-ta-table .fi-ta-header-cell-sort-btn {
        white-space: normal !important;
    }

    /* 11-digit cadastre numbers must not break in the middle. */
    .fi-ta.pdc-properties-table .fi-ta-table td.fi-ta-cell-kadastra-nr {
        white-space: nowrap !important;
        word-break: normal !important;
        overflow-wrap: normal !important;
    }
}

/* Tablet properties: photo, title, type, status, city, price and agent are
   enough; the star, cadastre and updated columns return on wide desktops. */
@media (min-width: 640px) and (max-width: 1400px) {
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-is-featured,
    .fi-ta.pdc-properties-table .fi-ta-table td.fi-ta-cell-is-featured,
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-kadastra-nr,
    .fi-ta.pdc-properties-table .fi-ta-table td.fi-ta-cell-kadastra-nr,
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-updated-at,
    .fi-ta.pdc-properties-table .fi-ta-table td.fi-ta-cell-updated-at,
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-category,
    .fi-ta.pdc-properties-table .fi-ta-table td.fi-ta-cell-category {
        display: none !important;
    }

    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-selection-cell { width: 44px !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-featured-thumb { width: 68px !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-title { width: 20% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-status { width: 12% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-city { width: 15% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-price-eur { width: 12% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-owner\.name { width: 10% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-actions-header-cell { width: 48px !important; }
}

/* Tablet list tables keep only the columns that are needed to identify and
   act on a row; the rest return when the content column is wide enough. */
@media (min-width: 640px) and (max-width: 1100px) {
    .fi-ta.pdc-clients-table th.fi-ta-header-cell-person-type,
    .fi-ta.pdc-clients-table td.fi-ta-cell-person-type,
    .fi-ta.pdc-clients-table th.fi-ta-header-cell-personas-kods,
    .fi-ta.pdc-clients-table td.fi-ta-cell-personas-kods,
    .fi-ta.pdc-clients-table th.fi-ta-header-cell-crm-properties-count,
    .fi-ta.pdc-clients-table td.fi-ta-cell-crm-properties-count,
    .fi-ta.pdc-tasks-table th.fi-ta-header-cell-completed,
    .fi-ta.pdc-tasks-table td.fi-ta-cell-completed,
    .fi-ta.pdc-tasks-table th.fi-ta-header-cell-izpilditajs\.name,
    .fi-ta.pdc-tasks-table td.fi-ta-cell-izpilditajs\.name,
    .fi-ta.pdc-tasks-table th.fi-ta-header-cell-property\.selection-label,
    .fi-ta.pdc-tasks-table td.fi-ta-cell-property\.selection-label,
    .fi-ta.pdc-viewings-table th.fi-ta-header-cell-agent\.name,
    .fi-ta.pdc-viewings-table td.fi-ta-cell-agent\.name,
    .fi-ta.pdc-viewings-table th.fi-ta-header-cell-duration-min,
    .fi-ta.pdc-viewings-table td.fi-ta-cell-duration-min,
    .fi-ta.pdc-users-table th.fi-ta-header-cell-phone,
    .fi-ta.pdc-users-table td.fi-ta-cell-phone,
    .fi-ta.pdc-izpilditajs-table th.fi-ta-header-cell-id,
    .fi-ta.pdc-izpilditajs-table td.fi-ta-cell-id,
    .fi-ta.pdc-izpilditajs-table th.fi-ta-header-cell-tasks-count,
    .fi-ta.pdc-izpilditajs-table td.fi-ta-cell-tasks-count,
    .fi-ta.pdc-izpilditajs-table th.fi-ta-header-cell-updated-at,
    .fi-ta.pdc-izpilditajs-table td.fi-ta-cell-updated-at,
    .fi-ta.pdc-wpforms-table th.fi-ta-header-cell-form-name,
    .fi-ta.pdc-wpforms-table td.fi-ta-cell-form-name,
    .fi-ta.pdc-wpforms-table th.fi-ta-header-cell-phone,
    .fi-ta.pdc-wpforms-table td.fi-ta-cell-phone {
        display: none !important;
    }
}

/* The tightest tablet width still has room for the essential property
   columns only; the city moves into the title and detail view. */
@media (min-width: 640px) and (max-width: 767px) {
    .fi-ta.pdc-properties-table th.fi-ta-header-cell-city,
    .fi-ta.pdc-properties-table td.fi-ta-cell-city {
        display: none !important;
    }

    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-title { width: 23% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-status { width: 14% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-price-eur { width: 16% !important; }
    .fi-ta.pdc-properties-table .fi-ta-table th.fi-ta-header-cell-owner\.name { width: 10% !important; }
}

.fi-ta-table .fi-ta-text {
    overflow: visible !important;
    text-overflow: clip !important;
}

/* Custom ViewColumn cells (Progress) do not render .fi-ta-text, so they have
   no horizontal inset and their content sits left of the header. Match the
   inset Filament gives text columns at each breakpoint. */
.fi-ta-table .fi-ta-cell-progress > .fi-ta-cell-content {
    padding-inline: 0.75rem;
}

/* Stacked phone cards put labels and values at the cell edge; the desktop
   inset would indent the Progress value relative to its own label. */
@media (max-width: 639px) {
    .fi-ta-table .fi-ta-cell-progress > .fi-ta-cell-content {
        padding-inline: 0 !important;
    }
}

@media (min-width: 640px) and (max-width: 1400px) {
    .fi-ta-table .fi-ta-cell-progress > .fi-ta-cell-content {
        padding-inline: 0.25rem !important;
    }
}

.fi-ta-actions {
    max-width: 100% !important;
}

/* Focus rings - override Filament default primary color */
.fi-input:focus,
.fi-textarea:focus,
.fi-select:focus,
.fi-multi-select:focus,
.fi-date-time-picker input:focus,
.fi-date-picker input:focus,
.fi-time-picker input:focus,
.fi-file-upload-dropzone:focus-within {
    --tw-ring-color: var(--pdc-primary) !important;
    --tw-ring-offset-color: #fff !important;
}

.dark .fi-input:focus,
.dark .fi-textarea:focus,
.dark .fi-select:focus,
.dark .fi-multi-select:focus,
.dark .fi-date-time-picker input:focus,
.dark .fi-date-picker input:focus,
.dark .fi-time-picker input:focus,
.dark .fi-file-upload-dropzone:focus-within {
    --tw-ring-color: var(--pdc-primary) !important;
    --tw-ring-offset-color: #0b0f14 !important;
}

/* Checkbox/radio focus */
.fi-checkbox input:focus,
.fi-radio input:focus,
.fi-toggle input:focus {
    --tw-ring-color: var(--pdc-primary) !important;
}

/* Button focus */
.fi-btn:focus {
    --tw-ring-color: var(--pdc-primary) !important;
}

@media (min-width: 640px) {
    .fi-ta-table td:has(> .fi-ta-actions) {
        width: 1% !important;
        min-width: 3.5rem !important;
        padding-inline: 0.5rem !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
    }

    .fi-ta-table td > .fi-ta-actions {
        flex-wrap: nowrap !important;
        justify-content: flex-end !important;
        align-items: center !important;
        gap: 0.5rem !important;
        white-space: nowrap !important;
    }

    .fi-ta-table .fi-ac-icon-btn-group {
        margin: 0 !important;
    }

    .fi-ta-table td > .fi-ta-actions > * {
        flex: 0 0 auto !important;
        margin: 0 !important;
    }
}

/* ── Section spacing standard ─────────────────────────────────────
   Vertical rhythm belongs to the grid row-gap (24px everywhere), not to
   section margins - margin-bottom on sections stacked on top of the gaps
   created double spacing on some pages and not on others.
   Sections stay margin-free; the stats widget below is the single
   exception: a slightly larger gap below the home stats boxes. */
.fi-section {
    margin-bottom: 0 !important;
}

/* Form bottom action bars (Saglabāt / Atcelt) keep at least 40px from the
   last field: the form grid already contributes a 24px row gap, so this
   adds the remaining 16px on every edit/create form. */
.fi-sc-form .fi-sc-actions {
    margin-top: 1rem !important;
}

.fi-wi-stats-overview {
    margin-bottom: 0.5rem !important;
}

/* Property form grid - stretch sections to fill row height */
.fi-fo-field-wrp-grid > .fi-fo-field-wrp > .fi-section {
    height: 100% !important;
}

.fi-section-header {
    padding: 1.5rem 1.5rem 0 !important;
}

.fi-section-header-heading {
    font-size: 1rem !important;
    font-weight: 600 !important;
    margin: 0 !important;
}

/* Remove Filament's built-in header/content border on all sections */
.fi-section-has-header:not(.fi-collapsed) > .fi-section-content-ctn {
    border-top-style: none !important;
    border-top-width: 0 !important;
}

.fi-section-content {
    /* Vienmēr vienāds padding pa vertikāli un pa horizontāli: Filament
       noklusējums (1rem augšā, 1.5rem apakšā) izskatījās nevienmērīgi.
       Lielāks vertikālais padding padara kartītes gaisīgākas. */
    padding: 2rem 1.5rem !important;
}

/* Home stats 4-col box inner padding must be 0 (20px side / 16px top removed) */
.fi-wi-stats-overview .fi-section-content {
    padding: 0 !important;
}

/* Fix massive perceived bottom padding: remove extra dd margin on last card */
.fi-section-content .grid > div:last-child dd,
.fi-section-content .rounded-xl dd {
    margin-bottom: 0 !important;
}
.fi-section-content dd:last-child {
    margin-bottom: 0 !important;
}

/* Stats overview widget - remove outer padding */
.fi-wi-stats-overview {
    padding: 0 !important;
}

.fi-wi-stats-overview-stat {
    padding: 1rem !important;
}

/* All stat-box descriptions share one neutral color regardless of the
   box's semantic color (Filament colors them per stat). */
.fi-wi-stats-overview-stat-description {
    color: #6b7280 !important;
}
.fi-wi-stats-overview-stat-description .fi-icon {
    color: #6b7280 !important;
}
.dark .fi-wi-stats-overview-stat-description,
.dark .fi-wi-stats-overview-stat-description .fi-icon {
    color: #9ca3af !important;
}

/* Home stats: on desktop the second row (Vid. pārdošanas cena +
   Kapitalizācija) stretches to 50%/50% instead of 33%/33%+empty.
   Cards 1-3 keep 1/3 width (span 2 of 6); cards 4+ span 3 of 6.
   Mobile keeps the single column (base grid). */
@media (min-width: 1024px) {
    .fi-wi-stats-overview .fi-section-content {
        grid-template-columns: repeat(6, minmax(0, 1fr)) !important;
    }
    .fi-wi-stats-overview .fi-section-content > * {
        grid-column: span 2 !important;
    }
    .fi-wi-stats-overview .fi-section-content > *:nth-child(n + 4) {
        grid-column: span 3 !important;
    }
}

/* Form field & grid gaps are owned by Filament (fi-sc gap / fi-fo-field gap-y-2).
   Previous margin-bottom + gap overrides created double-spacing and inconsistency
   between resources. Remove them; keep Filament defaults uniform. */

/* View page dt/dd spacing */
.fi-section-content dt {
    font-size: 0.75rem !important;
    font-weight: 500 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    color: #6b7280 !important;
    margin-bottom: 0.25rem !important;
}

.dark .fi-section-content dt {
    color: #9ca3af !important;
}

.fi-section-content dd {
    font-size: 0.875rem !important;
    font-weight: 400 !important;
    margin: 0 0 1rem 0 !important;
    line-height: 1.5 !important;
}

/* Description/prose spacing */
.fi-section-content .prose {
    margin: 0 !important;
    padding-top: 0.5rem !important;
}

/* Attachment grid spacing */
.fi-section-content .grid[class*="grid-cols"] {
    gap: 0.75rem !important;
}

/* Related records list spacing */
.fi-section-content .space-y-2 > * + * {
    margin-top: 0.5rem !important;
}

.fi-section-content .space-y-3 > * + * {
    margin-top: 0.75rem !important;
}

/* Empty state spacing */
.fi-section-content > p.text-center {
    padding: 2rem 1rem !important;
    margin: 0 !important;
}

/* Shared empty state for galleries, attachments and similar list/file
   placeholders: identical box, icon size/colour and text size/colour
   everywhere - only the wording and the icon differ. */
.pdc-empty-state {
    text-align: center;
    padding: 2rem;
    border: 2px dashed #e5e7eb;
    border-radius: 0.75rem;
}
.pdc-empty-state-inner {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
}
.pdc-empty-state-inner i {
    flex: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2.5rem;
    height: 2.5rem;
    font-size: 2rem;
    line-height: 1;
    color: #9ca3af;
}
.pdc-empty-state-inner p,
.pdc-empty-state-inner span {
    margin: 0;
    font-size: 0.875rem;
    color: #6b7280;
}
.dark .pdc-empty-state {
    border-color: #27303a;
}
.dark .pdc-empty-state-inner i {
    color: #6b7280;
}
.dark .pdc-empty-state-inner p,
.dark .pdc-empty-state-inner span {
    color: #9ca3af;
}

/* Badge spacing in sections */
.fi-section-content .fi-badge {
    font-size: 0.7rem !important;
    padding: 0.125rem 0.5rem !important;
}

/* Avatar + text spacing */
.fi-section-content .flex.items-center.gap-3 {
    gap: 0.75rem !important;
}

/* File upload editor control panel footer buttons */
.fi-fo-file-upload-editor-control-panel-footer {
    display: flex;
    gap: 0.5rem;
    margin-top: 1rem;
}

.fi-fo-file-upload-editor-control-panel-footer .fi-btn {
    flex: 1;
    font-size: 0.875rem;
}

.fi-fo-file-upload-editor-control-panel-footer .fi-btn.fi-color-primary,
.fi-fo-file-upload-editor-control-panel-footer .fi-btn.fi-color-primary:hover {
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
    color: #ffffff !important;
}

.fi-fo-file-upload-editor-control-panel-footer .fi-btn.fi-color-primary.fi-btn-type-outlined,
.fi-fo-file-upload-editor-control-panel-footer .fi-btn.fi-color-primary.fi-btn-type-outlined:hover {
    background: transparent !important;
    border: 2px solid var(--pdc-primary) !important;
    color: var(--pdc-primary) !important;
}

/* Save button in editor should also use accent, not green */
.fi-fo-file-upload-editor-control-panel-footer .fi-btn.fi-color-success,
.fi-fo-file-upload-editor-control-panel-footer .fi-btn.fi-color-success:hover {
    background-color: var(--pdc-primary) !important;
    border-color: var(--pdc-primary) !important;
    color: #ffffff !important;
}

/* Sidebar/header no longer hide behind modals - proper z-index above handles it */

/* View page cards fallback - Tailwind utilities not in compiled app.css */
.fi-section-content .rounded-xl { border-radius: 0.75rem !important; }
.fi-section-content .border { border-width: 1px !important; border-style: solid !important; }
.fi-section-content .border-gray-200 { border-color: #e5e7eb !important; }
.fi-section-content .bg-gray-50 { background-color: #f9fafb !important; }
.fi-section-content .bg-white { background-color: #fff !important; }
.fi-section-content .p-4 { padding: 1rem !important; }
.fi-section-content .grid { display: grid !important; }
.fi-section-content .p-8 { padding: 2rem !important; }
.fi-section-content .gap-3 { gap: 0.75rem !important; }
.fi-section-content .text-center { text-align: center !important; }
.fi-section-content .border-dashed { border-style: dashed !important; }
.fi-section-content .border-2 { border-width: 2px !important; }
.fi-section-content .block { display: block !important; }
.fi-section-content .overflow-hidden { overflow: hidden !important; }
.fi-section-content .relative { position: relative !important; }
.fi-section-content .absolute { position: absolute !important; }
.fi-section-content .inset-0 { inset: 0 !important; }
.fi-section-content .left-2 { left: 0.5rem !important; }
.fi-section-content .top-2 { top: 0.5rem !important; }
.fi-section-content .h-32 { height: 8rem !important; }
.fi-section-content .w-full { width: 100% !important; }
.fi-section-content .object-cover { object-fit: cover !important; }
.fi-section-content .mt-4 { margin-top: 1rem !important; }
.fi-section-content .mt-6 { margin-top: 1.5rem !important; }
.fi-section-content .shadow-sm { --tw-shadow: 0 1px 3px 0 var(--tw-shadow-color, rgb(0 0 0 / 0.1)), 0 1px 2px -1px var(--tw-shadow-color, rgb(0 0 0 / 0.1)); box-shadow: var(--tw-inset-shadow), var(--tw-inset-ring-shadow), var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow); }
.fi-section-content .grid-cols-1 { grid-template-columns: repeat(1, minmax(0, 1fr)) !important; }
.fi-section-content .grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
@media (min-width: 768px) { .fi-section-content .md\:grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; } .fi-section-content .md\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; } .fi-section-content .md\:h-36 { height: 9rem !important; } }
@media (min-width: 1024px) { .fi-section-content .lg\:grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; } .fi-section-content .lg\:grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; } .fi-section-content .lg\:grid-cols-5 { grid-template-columns: repeat(5, minmax(0, 1fr)) !important; } }

/* Forms: label above input for proper width at all sizes (keep checkbox inline) */
.fi-fo-field:not(:has(.fi-checkbox-input)) { display: flex !important; flex-direction: column !important; gap: 0.35rem !important; align-items: stretch !important; }
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-fo-field-label-col,
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-fo-field-content-col { width: 100% !important; max-width: 100% !important; }
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-fo-field-label-ctn { margin-bottom: 0 !important; }
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-input-wrp,
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-fo-text-input,
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-select,
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-textarea,
.fi-fo-field:not(:has(.fi-checkbox-input)) .fi-fo-field-content-col > div { width: 100% !important; }

/* ── Property view page "Saistītie klienti" cards ────────────────
   Dedicated classes - Tailwind arbitrary utilities used previously are
   not present in the compiled app.css and rendered the cards unstyled.
   Look matches the view page info cards (rounded-xl, bg-gray-50). The
   whole card is a clickable link to the client view page. */
.pdc-client-card {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    border: 1px solid #e5e7eb;
    border-radius: 0.75rem;
    background: #f9fafb;
    padding: 1rem;
    cursor: pointer;
    transition: background 0.15s, border-color 0.15s;
}
.pdc-client-card:hover {
    border-color: var(--pdc-primary);
    background: #f3f4f6;
}
.pdc-client-main {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-width: 0;
    flex: 1 1 auto;
    color: inherit;
    text-decoration: none;
}
/* Stretched link: the whole card opens the client, while the send button
   stays clickable above the overlay. */
.pdc-client-main::after {
    content: '';
    position: absolute;
    inset: 0;
}
.pdc-client-send {
    position: relative;
    z-index: 1;
    flex: none;
    align-self: center;
    margin-left: auto;
}
.pdc-client-avatar {
    width: 2.5rem;
    height: 2.5rem;
    flex: none;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 9999px;
    background: var(--pdc-primary);
    color: #ffffff;
    font-size: 0.875rem;
    font-weight: 700;
}
.pdc-client-info {
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
    min-width: 0;
}
.pdc-client-name {
    margin: 0;
    font-size: 0.875rem;
    font-weight: 600;
    color: #111827;
    word-break: break-word;
}
.pdc-client-contact {
    margin: 0;
    font-size: 0.75rem;
    color: #6b7280;
    word-break: break-word;
}
.pdc-client-badge {
    font-size: 0.7rem !important;
    align-self: flex-start;
}
html.dark .pdc-client-card {
    background: #0b0f14 !important;
    border-color: #27303a !important;
}
html.dark .pdc-client-card:hover { background: #111827 !important; }
html.dark .pdc-client-name { color: #f3f4f6 !important; }
html.dark .pdc-client-contact { color: #9ca3af !important; }

/* Page content needs breathing room above the screen edge on desktop.
   Mobile keeps the larger 6rem rule in the media query below. */
@media (min-width: 768px) {
    .fi-main { padding-bottom: 80px !important; }
}

/* ── Mobile fixes ─────────────────────────────────────────────── */
@media (max-width: 767px) {
    .fi-input-wrp, .fi-fo-text-input, .fi-select, .fi-textarea { width: 100% !important; }
    /* Page header & actions wrap, not overflow */
    .fi-header, .fi-page-header, .fi-header-heading-ctn { flex-wrap: wrap !important; gap: 0.75rem !important; }
    .fi-header-actions, .fi-page-header-actions, .fi-ac { flex-wrap: wrap !important; gap: 0.5rem !important; }
    .fi-header-actions .fi-btn, .fi-page-header .fi-btn { flex: 0 0 auto !important; min-width: 0 !important; justify-content: center !important; }
    /* Page header wrapper keeps Filament's 32px paddings on mobile, which reads
       as a large blank band between the topbar/heading and the table below */
    .fi-page-header-main-ctn { padding-top: 1rem !important; padding-bottom: 0.75rem !important; }
    /* When header actions wrap below the title (they don't fit beside it),
       align them LEFT like the title above: no margin-left auto, and the
       container must stay shrinkable (overrides the global flex 0 0 auto),
       otherwise multiple buttons (e.g. view property) overflow the screen
       instead of wrapping into new rows. When they DO fit beside the title,
       the growing heading block (flex 1) still pushes them to the right
       edge as before. */
    .fi-header-actions-ctn { flex: 0 1 auto !important; min-width: 0 !important; max-width: 100% !important; }
    .fi-btn { white-space: normal !important; text-align: center !important; }
    /* Row action buttons (⋮ Darbības) align right at the end of each record card */
    .fi-ta-table td:has(> .fi-ta-actions) { text-align: right !important; }
    .fi-ta-table td > .fi-ta-actions { justify-content: flex-end !important; }
    /* Image-only cells (featured_thumb) with no photo would stack an empty
       block above every record - collapse them on mobile */
    .fi-ta-table td.fi-ta-cell-featured-thumb:not(:has(img)) { display: none !important; }
    /* Tabs scroll horizontally instead of wrapping off-screen */
    .fi-tabs, [role="tablist"], .fi-resource-tabs { overflow-x: auto !important; -webkit-overflow-scrolling: touch !important; scrollbar-width: none !important; flex-wrap: nowrap !important; }
    .fi-tabs::-webkit-scrollbar, [role="tablist"]::-webkit-scrollbar { display: none !important; }
    /* Cluster sub-navigation (Meklētāji) keeps its tab strip on phones like the
       table tabs elsewhere, instead of Filament's sub-navigation dropdown */
    .fi-page-sub-navigation-dropdown { display: none !important; }
    .fi-page-sub-navigation-tabs { display: flex !important; }
    /* Filters (AboveContent) - stack 3 cols to 1 */
    .fi-filters, .fi-ta-filters, .fi-table-filters, .fi-ta-filters-form, .fi-filters-form { grid-template-columns: 1fr !important; }
    .fi-filters .grid, .fi-ta-filters .grid { grid-template-columns: 1fr !important; }
    /* Table toolbar: search + sort stay on one row, search shrinks to fit */
    .fi-ta-header-ctn, .fi-ta-toolbar { flex-wrap: wrap !important; gap: 0.5rem !important; }
    .fi-ta-header-toolbar { flex-wrap: nowrap !important; gap: 0.5rem !important; }
    .fi-ta-header-toolbar > div { min-width: 0 !important; }
    .fi-ta-search-field, .fi-ta-search-input-ctn { flex: 1 1 auto !important; min-width: 0 !important; width: auto !important; }
    .fi-ta-search-input { width: 100% !important; }
    /* Filtrēšanas pogas skaitļa burbulis: tuvāk ikonai un nedaudz zemāk,
       lai tas viegli pārklātu pašu filtru. */
    .fi-ta-header-toolbar .fi-icon-btn-badge-ctn {
        top: 10px !important;
        left: 30px !important;
        right: auto !important;
    }
    /* Pagination wraps */
    .fi-pagination, .fi-ta-pagination { flex-wrap: wrap !important; gap: 0.5rem !important; }
    /* Sections: reduce padding, ensure full width */
    .fi-section, .fi-card { margin-left: 0 !important; margin-right: 0 !important; }
    .fi-section-content { padding: 1rem !important; }
    .fi-section-header { padding: 1rem 1rem 0 !important; }
    /* Content edges line up with the topbar icons: left = hamburger glyph
       (button 16px + 6px internal padding), right = avatar edge. .fi-main
       adds its own 16px inside .fi-main-ctn - zero it to avoid double padding */
    .fi-main-ctn { padding-left: 22px !important; padding-right: 1rem !important; }
    .fi-main-ctn .fi-main { padding-left: 0 !important; padding-right: 0 !important; }
    /* Forms: force single column, label above input */
    .fi-fo-component-ctn, .fi-fo-field-wrp { grid-template-columns: 1fr !important; }
    .fi-fo-field { grid-column: span 1 / span 1 !important; }
    .fi-fo-field-label-col { margin-bottom: 0.35rem !important; }
    /* View page cards: no forced 2-col on mobile - let Tailwind responsive (1 col) work; just tighten gap */
    .fi-section-content .grid { gap: 0.75rem !important; }
    .fi-section-content .rounded-xl { word-break: break-word !important; }
    /* Topbar user menu stays */
    .fi-topbar { padding-left: 1rem !important; padding-right: 1rem !important; }
    /* WYSIWYG (Apraksts) toolbar: on narrow screens the widest button group
       is wider than the editor, so it overflows/clips past the container.
       Let groups wrap to multiple rows and shrink the buttons. */
    .fi-fo-rich-editor { min-width: 0 !important; max-width: 100% !important; }
    .fi-fo-rich-editor-toolbar { flex-wrap: wrap !important; gap: 0.375rem !important; padding: 0.5rem !important; }
    .fi-fo-rich-editor-toolbar-group { flex-wrap: wrap !important; gap: 0.125rem !important; min-width: 0 !important; max-width: 100% !important; }
    .fi-fo-rich-editor-toolbar .fi-fo-rich-editor-tool,
    .fi-fo-rich-editor-toolbar .fi-fo-rich-editor-dropdown-tool-trigger { min-width: 0 !important; padding-left: 0.3rem !important; padding-right: 0.3rem !important; }
    /* Toolbar dropdown menus (e.g. H2/H3, text color) must not run off-screen */
    .fi-fo-rich-editor-dropdown-tool-menu { max-width: calc(100vw - 3rem) !important; }
    /* More bottom space on mobile so content doesn't sit on the screen edge */
    .fi-main { padding-bottom: 6rem !important; }

    /* ── Stacked (mobile) tables ───────────────────────────────────── */
    /* NOTE: stacked rules live in the ≤639px block above - Filament returns
       tables to horizontal layout at 640px (its sm breakpoint). */
}

/* Table sort caret: only show on the actively sorted column.
   Filament renders a chevron on every sortable header (aria-sort="none")
   - hide those, keep the caret for ascending/descending. */
.fi-ta-header-cell[aria-sort='none'] .fi-ta-header-cell-sort-btn .fi-icon {
    opacity: 0 !important;
}

/* ── Sidebar version label ───────────────────────────────────────
   Accent-green version tag pinned to the bottom-right of the
   main/mobile menu, with festive icons trailing the version. */
.pdc-version {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    width: 100%;
    margin-top: auto;
    margin-bottom: -1rem;
    align-self: stretch;
    padding: 0.25rem 0.125rem;
    color: #7fb3ad !important;
    font-size: 0.75rem;
    font-weight: 500;
    letter-spacing: 0.04em;
    line-height: 1;
    user-select: none;
}

.pdc-version-trigger {
    display: inline-flex;
    align-items: center;
    padding: 0;
    border: 0;
    border-radius: 0.25rem;
    background: transparent;
    color: inherit;
    font: inherit;
    letter-spacing: inherit;
    line-height: inherit;
    cursor: pointer;
}

.pdc-version-trigger:hover {
    color: #ffffff;
}

.pdc-version-trigger:focus-visible {
    outline: 2px solid #bfd6d3;
    outline-offset: 2px;
}

.pdc-version-icons {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    opacity: 1;
}

.pdc-version-tooltip {
    position: absolute;
    left: 50%;
    bottom: calc(100% + 0.45rem);
    z-index: 60;
    padding: 0.35rem 0.55rem;
    border-radius: 0.45rem;
    background: #0b0f14;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0;
    line-height: 1.2;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transform: translateX(-50%) translateY(4px);
    transition: opacity 0.15s ease, transform 0.15s ease, visibility 0.15s ease;
}

.pdc-version-trigger:hover ~ .pdc-version-tooltip,
.pdc-version-trigger:focus-visible ~ .pdc-version-tooltip {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) translateY(0);
}

/* ── Top 5 aģenti - compact leaderboard cards on mobile ──────────
   Filament's stacked layout turns this six-column table into a long
   label/value list (the label repeated on every agent). Reflow each
   record into one card instead: medal + photo + name on top, the
   monthly commission and average % below, sold badge top-right. */
@media (max-width: 639px) {
    .fi-ta.pdc-top-agents .fi-ta-table-stacked-on-mobile > tbody > tr {
        display: grid !important;
        grid-template-columns: 1.75rem 2.5rem minmax(0, 1fr) auto !important;
        grid-template-areas: 'rank avatar name sold' 'rank avatar money pct' !important;
        align-items: center !important;
        column-gap: 0.75rem !important;
        row-gap: 0.25rem !important;
        /* Keep the row content on the same 1rem inner gutter as the table
           header, so the rows line up under the section title instead of
           hugging the card edge. */
        padding: 0.75rem 1rem !important;
    }

    .fi-ta.pdc-top-agents .fi-ta-table-stacked-on-mobile > tbody > tr > td {
        display: block !important;
        min-width: 0 !important;
        padding: 0 !important;
    }

    .fi-ta.pdc-top-agents .fi-ta-cell-label {
        display: none !important;
    }

    .fi-ta.pdc-top-agents .fi-ta-cell-rank { grid-area: rank !important; text-align: center !important; }
    .fi-ta.pdc-top-agents .fi-ta-cell-avatar { grid-area: avatar !important; }
    .fi-ta.pdc-top-agents .fi-ta-cell-name { grid-area: name !important; align-self: end !important; }
    .fi-ta.pdc-top-agents .fi-ta-cell-sold-count { grid-area: sold !important; text-align: right !important; }
    .fi-ta.pdc-top-agents .fi-ta-cell-total-commission { grid-area: money !important; align-self: start !important; text-align: left !important; }
    .fi-ta.pdc-top-agents .fi-ta-cell-avg-percent { grid-area: pct !important; text-align: right !important; }

    /* Rank cell is centered; keep the medal and the plain number on one axis. */
    .fi-ta.pdc-top-agents .fi-ta-cell-rank .fi-ta-text { justify-content: center !important; }
    /* Filament puts its alignment class on the INNER text item, not the <td>,
       so the commission needs text-align overridden there too or it floats
       to the right instead of sitting under the agent name. */
    .fi-ta.pdc-top-agents .fi-ta-cell-total-commission .fi-ta-col,
    .fi-ta.pdc-top-agents .fi-ta-cell-total-commission .fi-ta-text,
    .fi-ta.pdc-top-agents .fi-ta-cell-total-commission .fi-ta-text-item {
        text-align: left !important;
        justify-content: flex-start !important;
    }
    .fi-ta.pdc-top-agents .fi-ta-cell-sold-count .fi-ta-text,
    .fi-ta.pdc-top-agents .fi-ta-cell-sold-count .fi-ta-text-item,
    .fi-ta.pdc-top-agents .fi-ta-cell-avg-percent .fi-ta-text,
    .fi-ta.pdc-top-agents .fi-ta-cell-avg-percent .fi-ta-text-item { justify-content: flex-end !important; }
}

/* ── Aģentu komisijas šogad - compact leaderboard cards on mobile ─
   Same treatment as "Top 5 aģenti": Filament's stacked layout turns
   this five-column table into a repeated label/value list, so reflow
   each record into one card instead - photo + name on top, the yearly
   commission and average % below, sold badge top-right. */
@media (max-width: 639px) {
    .fi-ta.pdc-yearly-commission .fi-ta-table-stacked-on-mobile > tbody > tr {
        display: grid !important;
        grid-template-columns: 2.5rem minmax(0, 1fr) auto !important;
        grid-template-areas: 'avatar name sold' 'avatar money pct' !important;
        align-items: center !important;
        column-gap: 0.75rem !important;
        row-gap: 0.25rem !important;
        /* Same 1rem inner gutter as the table header, so rows line up
           under the section title instead of hugging the card edge. */
        padding: 0.75rem 1rem !important;
    }

    .fi-ta.pdc-yearly-commission .fi-ta-table-stacked-on-mobile > tbody > tr > td {
        display: block !important;
        min-width: 0 !important;
        padding: 0 !important;
    }

    .fi-ta.pdc-yearly-commission .fi-ta-cell-label {
        display: none !important;
    }

    .fi-ta.pdc-yearly-commission .fi-ta-cell-avatar { grid-area: avatar !important; }
    .fi-ta.pdc-yearly-commission .fi-ta-cell-name { grid-area: name !important; align-self: end !important; }
    .fi-ta.pdc-yearly-commission .fi-ta-cell-sold-count { grid-area: sold !important; text-align: right !important; }
    .fi-ta.pdc-yearly-commission .fi-ta-cell-year-commission { grid-area: money !important; align-self: start !important; text-align: left !important; }
    .fi-ta.pdc-yearly-commission .fi-ta-cell-avg-percent { grid-area: pct !important; text-align: right !important; }

    /* Filament puts its alignment class on the INNER text item, not the
       <td>, so the commission needs text-align overridden there too or it
       floats right instead of sitting under the agent name. */
    .fi-ta.pdc-yearly-commission .fi-ta-cell-year-commission .fi-ta-col,
    .fi-ta.pdc-yearly-commission .fi-ta-cell-year-commission .fi-ta-text,
    .fi-ta.pdc-yearly-commission .fi-ta-cell-year-commission .fi-ta-text-item {
        text-align: left !important;
        justify-content: flex-start !important;
    }
    .fi-ta.pdc-yearly-commission .fi-ta-cell-sold-count .fi-ta-text,
    .fi-ta.pdc-yearly-commission .fi-ta-cell-sold-count .fi-ta-text-item,
    .fi-ta.pdc-yearly-commission .fi-ta-cell-avg-percent .fi-ta-text,
    .fi-ta.pdc-yearly-commission .fi-ta-cell-avg-percent .fi-ta-text-item { justify-content: flex-end !important; }
}

/* ── Kategoriju līderu avatari - sakrauti ar 50% pārklājumu ───── */
.pdc-avatar-stack {
    display: inline-flex;
    align-items: center;
    vertical-align: middle;
}

.pdc-avatar-stack img {
    width: 36px;
    height: 36px;
    border-radius: 9999px;
    object-fit: cover;
    box-shadow: 0 0 0 2px #ffffff;
    /* Nepieļauj flexbox saraušanu - izstiepts/saspiests attēls izskatās blurains. */
    flex-shrink: 0;
}

.pdc-avatar-stack img + img {
    margin-left: -18px;
}

.pdc-avatar-stack img:hover {
    z-index: 999 !important;
}

.dark .pdc-avatar-stack img {
    box-shadow: 0 0 0 2px #111827;
}

/* Avataru šūnai nav savas sānu atstarpes - citādi šaurā kolonna saspiež
   flexbox saturu un fotogrāfijas deformējas. */
.fi-ta.pdc-category-leaders .fi-ta-cell-leader-avatar .fi-ta-text,
.fi-ta.pdc-category-leaders .fi-ta-cell-leader-avatar .fi-ta-col {
    padding-left: 0;
    padding-right: 0;
}

/* ── Kategoriju līderi - compact rows on mobile ──────────────────
   The avatar column has no label, so Filament's stacked layout leaves
   it floating beside "Kategorija" and repeats every label. Show one
   row per category instead: avatar + category + value on top, the
   winning agent underneath. */
@media (max-width: 639px) {
    .fi-ta.pdc-category-leaders .fi-ta-table-stacked-on-mobile > tbody > tr {
        display: grid !important;
        grid-template-columns: 2.5rem minmax(0, 1fr) auto !important;
        grid-template-areas: 'avatar category value' 'avatar name name' !important;
        align-items: center !important;
        column-gap: 0.75rem !important;
        row-gap: 0.15rem !important;
        /* Same 1rem inner gutter as the table header so rows align with the
           section title rather than touching the card edge. */
        padding: 0.75rem 1rem !important;
    }

    .fi-ta.pdc-category-leaders .fi-ta-table-stacked-on-mobile > tbody > tr > td {
        display: block !important;
        min-width: 0 !important;
        padding: 0 !important;
    }

    .fi-ta.pdc-category-leaders .fi-ta-cell-label {
        display: none !important;
    }

    .fi-ta.pdc-category-leaders .fi-ta-cell-leader-avatar { grid-area: avatar !important; }
    .fi-ta.pdc-category-leaders .fi-ta-cell-category { grid-area: category !important; }
    .fi-ta.pdc-category-leaders .fi-ta-cell-leader-value { grid-area: value !important; text-align: right !important; }
    .fi-ta.pdc-category-leaders .fi-ta-cell-leader-name { grid-area: name !important; }

    .fi-ta.pdc-category-leaders .fi-ta-cell-leader-value .fi-ta-text { justify-content: flex-end !important; }
    .fi-ta.pdc-category-leaders .fi-ta-cell-leader-name .fi-ta-text { color: #6b7280 !important; }
    .dark .fi-ta.pdc-category-leaders .fi-ta-cell-leader-name .fi-ta-text { color: #9ca3af !important; }

    .pdc-avatar-stack img {
        width: 30px;
        height: 30px;
    }

    .pdc-avatar-stack img + img {
        margin-left: -15px;
    }
}
/* --- "Šodien jāizdara" quick-complete (today-priorities widget) ---
   On click the row fades/slides out while the Livewire request runs, then
   the re-render removes it. The button is disabled + shows a spinner so a
   double click cannot fire two completions. */
.pdc-today-row {
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.pdc-today-row.is-completing {
    opacity: 0;
    transform: translateX(0.75rem);
    pointer-events: none;
}
.pdc-today-spinner {
    animation: pdc-spin 0.7s linear infinite;
    transform-origin: center;
}
@keyframes pdc-spin {
    to { transform: rotate(360deg); }
}
/* --- Iestatījumi ---
   Svētku repeater ierakstiem skaidra apmale. Kolapsētām sadaļām Filament
   atstāj apakšējo atkāpi 0, tāpēc virsraksts pielīp apakšmalai; pievienojam
   to, lai virsraksts ir vertikāli centrēts. */
.pdc-holidays .fi-fo-repeater-item {
    border: 1px solid #e5e7eb;
    border-radius: 0.6rem;
}
.dark .pdc-holidays .fi-fo-repeater-item {
    border-color: #27303a;
}
.fi-section.fi-collapsed .fi-section-header {
    padding-bottom: 1.25rem !important;
}

/* E-mail signature preview: read-only, flush with the form content and
   themed with the rest of the panel. */
.pdc-signature-preview {
    background: transparent;
    color: inherit;
    border: 1px solid #e5e7eb;
    border-radius: 0.6rem;
    padding: 0.75rem 1rem;
    overflow-x: auto;
}
html.dark .pdc-signature-preview {
    border-color: #27303a;
}
.pdc-signature-preview table {
    border: 0;
    border-collapse: collapse;
}
.pdc-signature-preview table td,
.pdc-signature-preview table th {
    border: 0;
}
.pdc-signature-preview img {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    object-fit: cover;
}
.pdc-signature-preview a {
    text-decoration: none;
}
/* The dark panel theme forces paragraph/link colours in form sections.
   Restore the signature's own palette inside the white preview card. */
.pdc-signature-preview p:nth-of-type(1) {
    color: #111827 !important;
}
.pdc-signature-preview p:nth-of-type(2) {
    color: #285854 !important;
}
.pdc-signature-preview p:nth-of-type(n+3),
.pdc-signature-preview p:nth-of-type(n+3) a {
    color: #374151 !important;
}
html.dark .pdc-signature-preview p:nth-of-type(1) {
    color: #f3f4f6 !important;
}
html.dark .pdc-signature-preview p:nth-of-type(2) {
    color: #8fc4be !important;
}
html.dark .pdc-signature-preview p:nth-of-type(n+3),
html.dark .pdc-signature-preview p:nth-of-type(n+3) a {
    color: #d1d5db !important;
}
.pdc-signature-preview-empty {
    font-size: 0.875rem;
    color: #6b7280;
}
.pdc-signature-preview-note {
    margin-top: 1rem;
    font-size: 0.75rem;
    color: #6b7280;
}
html.dark .pdc-signature-preview-note {
    color: #9ca3af;
}
</style>
