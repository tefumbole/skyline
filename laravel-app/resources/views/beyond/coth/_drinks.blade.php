@php
    $drinkDay = $drinkDay ?? null;
    if (! isset($picked) || ! is_array($picked)) {
        $picked = $drinkDay ? old('drinks.'.$drinkDay, []) : old('drinks', []);
    }
    if (! is_array($picked)) {
        $picked = [];
    }
    $drinkName = $drinkDay ? 'drinks['.$drinkDay.'][]' : 'drinks[]';
@endphp
<div>
    <h3 class="font-semibold text-base m-0">{{ $drinkDay ? 'Drinks for this day' : 'Drink of choice' }}</h3>
    <p class="text-xs text-white/60 m-0 mb-3">Tick the bottles you want{{ $drinkDay ? ' for this day' : '' }}. You can choose from more than one category. Prices are hidden so the hotel can prepare the stock.</p>
    @foreach ($drinkGroups as $category => $drinks)
        <p class="text-[11px] uppercase tracking-[0.18em] text-brand-gold mt-4 mb-2">{{ $category }}</p>
        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
            @foreach ($drinks as $drink)
                <label class="coth-drink rounded-xl border border-white/20 bg-black/30 overflow-hidden cursor-pointer block {{ in_array($drink['code'], $picked, true) ? 'is-on' : '' }}">
                    <input type="checkbox" name="{{ $drinkName }}" value="{{ $drink['code'] }}" class="sr-only" @if(in_array($drink['code'], $picked, true)) checked @endif>
                    <span class="coth-tick" aria-hidden="true">&#10003;</span>
                    <img src="{{ $drink['image'] }}" alt="{{ $drink['name'] }}" class="w-full h-16 object-contain bg-[#07111f]">
                    <span class="coth-drink-name block px-1.5 py-1.5 text-[11px] leading-tight text-center">{{ $drink['name'] }}</span>
                </label>
            @endforeach
        </div>
    @endforeach
</div>
<style>
    .coth-drink { position: relative; }
    .coth-drink.is-on {
        border-color: #E8C878;
        box-shadow: 0 0 0 2px #E8C878;
        background: rgba(232, 200, 120, .18);
    }
    .coth-drink.is-on .coth-drink-name { color: #E8C878; font-weight: 700; }
    .coth-tick {
        display: flex;
        position: absolute;
        top: 4px;
        right: 4px;
        width: 18px;
        height: 18px;
        border-radius: 999px;
        border: 1.5px solid rgba(232, 200, 120, .7);
        background: transparent;
        color: transparent;
        font-size: 12px;
        font-weight: 800;
        align-items: center;
        justify-content: center;
    }
    .coth-drink.is-on .coth-tick { background: #E8C878; color: #0c1830; border-color: #E8C878; }
</style>
<script>
if (!window.cothDrinkBound) {
window.cothDrinkBound = true;
document.addEventListener('change', function (event) {
    var input = event.target;
    if (!input || !input.name || input.name.indexOf('drinks') !== 0) return;
    var card = input.closest('.coth-drink');
    if (card) card.classList.toggle('is-on', input.checked);
});
document.addEventListener('click', function (event) {
    var button = event.target.closest ? event.target.closest('[data-drink-day]') : null;
    if (!button) return;
    var day = button.getAttribute('data-drink-day');
    document.querySelectorAll('[data-drink-day]').forEach(function (item) {
        item.classList.toggle('is-on', item === button);
    });
    document.querySelectorAll('[data-drink-panel]').forEach(function (panel) {
        panel.classList.toggle('coth-hidden', panel.getAttribute('data-drink-panel') !== day);
    });
});
}
</script>
