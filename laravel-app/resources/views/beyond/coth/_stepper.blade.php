@php
    $current = (int) ($current ?? 1);
    $total = (int) ($total ?? 7);
    if ($total < 1) {
        $total = 7;
    }
    if ($current < 1) {
        $current = 1;
    }
    if ($current > $total) {
        $current = $total;
    }
    $label = isset($label) ? (string) $label : 'Details';
    $hint = isset($hint) ? (string) $hint : '';
    $percent = (int) round(($current / $total) * 100);
    if ($percent < 8) {
        $percent = 8;
    }
@endphp
<nav class="coth-progress" aria-label="Reservation progress">
    <div class="coth-progress-track"><div class="coth-progress-bar" style="width: {{ $percent }}%"></div></div>
    <div class="coth-progress-meta">
        <span>{{ $label }}@if ($hint !== '')<span class="coth-progress-hint"> · {{ $hint }}</span>@endif</span>
        <span>Step {{ $current }} of {{ $total }}</span>
    </div>
</nav>
<style>
    .coth-progress {
        position: sticky;
        top: 0;
        z-index: 30;
        margin: 0 0 18px;
        padding: 10px 2px 8px;
        background: rgba(18, 16, 14, .92);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }
    .coth-progress-track {
        height: 6px;
        background: #2a2622;
        border-radius: 999px;
        overflow: hidden;
    }
    .coth-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #c6a15b, #f3dd9a);
        border-radius: 999px;
    }
    .coth-progress-meta {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-top: 8px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .04em;
        color: #e7d7c3;
    }
    .coth-progress-hint { font-weight: 600; color: #cbbba6; }
    @media (max-width: 640px) {
        .coth-progress-meta { font-size: 11px; }
        .coth-progress-hint { display: none; }
    }
</style>
