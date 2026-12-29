<style>
    .fo-stat { --accent: #2563eb; transition: box-shadow .15s; }
    .fo-stat.fo-cities { --accent: #7c3aed; }
    .fo-stat.fo-bookings { --accent: #059669; }
    .fo-stat.fo-pending { --accent: #b45309; }
    .dark .fo-stat { --accent: #60a5fa; }
    .dark .fo-stat.fo-cities { --accent: #a78bfa; }
    .dark .fo-stat.fo-bookings { --accent: #34d399; }
    .dark .fo-stat.fo-pending { --accent: #fbbf24; }
    .fo-stat:hover { box-shadow: 0 0 0 1px var(--accent); }
    .fo-stat .fi-wi-stats-overview-stat-label-ctn > svg {
        position: absolute; right: 1rem; top: 1.1rem;
        height: 2.5rem; width: 2.5rem; padding: .6rem;
        background: color-mix(in srgb, var(--accent) 11%, transparent);
        color: var(--accent); border-radius: .75rem;
    }
    .fo-stat.fo-pending .fi-wi-stats-overview-stat-description,
    .fo-stat.fo-pending .fi-wi-stats-overview-stat-description svg { color: var(--accent); }

    .fo-payments { --paid-color: #10b981; --waiting-color: #fbbf24; }
    .fo-payments .fi-section-content { container-type: inline-size; }
    .fo-breakdown {
        display: flex; align-items: center; justify-content: space-evenly;
        gap: 1.5rem; min-height: 200px; font-variant-numeric: tabular-nums;
    }
    .fo-ring {
        flex: none; width: min(44%, 11.25rem); aspect-ratio: 1;
        display: grid; place-items: center; border-radius: 50%;
        background: conic-gradient(var(--paid-color) var(--paid), var(--waiting-color) 0);
    }
    .fo-no-payments { background: #94a3b833; }
    .fo-ring > div {
        display: grid; align-content: center; justify-items: center; gap: .1rem;
        width: 76%; aspect-ratio: 1; border-radius: 50%; background-color: white;
    }
    .dark .fo-ring > div { background-color: var(--gray-900); }
    .fo-ring strong { font-size: clamp(1.125rem, 6cqw, 1.75rem); letter-spacing: -.04em; }
    .fo-breakdown span { color: var(--gray-600); font-size: .85rem; }
    .dark .fo-breakdown span { color: var(--gray-400); }
    .fo-legend { min-width: 0; }
    .fo-legend a { display: grid; gap: .25rem; padding-block: 1rem; }
    .fo-legend a + a { border-top: 1px solid #94a3b838; }
    .fo-legend a:hover strong { text-decoration: underline; text-underline-offset: .2em; }
    .fo-legend span::before {
        display: inline-block; content: ''; height: .625rem; width: .625rem;
        background: var(--paid-color); border-radius: 50%; margin-right: .35rem;
    }
    .fo-legend .fo-unpaid span::before { background: var(--waiting-color); }
    .fo-legend strong { font-size: 1.1rem; overflow-wrap: anywhere; }

    @media (min-width: 640px) {
        .fo-code .fi-ta-text-description { display: none; }
    }
    @container (max-width: 335px) {
        .fo-breakdown { flex-direction: column; gap: .5rem; }
        .fo-ring { width: 9rem; }
        .fo-legend { width: 100%; }
        .fo-legend a { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .35rem; }
        .fo-legend strong { font-size: .95rem; }
    }
    @media (max-width: 640px), (min-width: 1280px) and (max-width: 1360px) {
        .fo-stat.fi-wi-stats-overview-stat { padding: 1rem; }
        .fo-stat .fi-wi-stats-overview-stat-label-ctn > svg {
            position: static; width: 1.25rem; height: 1.25rem; padding: 0; border-radius: 0; background: none;
        }
        .fo-stat .fi-wi-stats-overview-stat-label, .fo-stat .fi-wi-stats-overview-stat-description { font-size: .78rem; }
    }
    @media (max-width: 360px) {
        .fo-stat.fi-wi-stats-overview-stat { padding: .75rem; }
        .fo-stat .fi-wi-stats-overview-stat-label-ctn > svg,
        .fo-stat .fi-wi-stats-overview-stat-description svg { display: none; }
    }
</style>
