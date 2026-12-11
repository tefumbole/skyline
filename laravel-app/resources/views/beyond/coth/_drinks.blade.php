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
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            @foreach ($drinks as $drink)
                <label class="coth-drink rounded-2xl border border-white/15 bg-black/20 overflow-hidden cursor-pointer block {{ in_array($drink['code'], $picked, true) ? 'is-on' : '' }}">
                    <input type="checkbox" name="{{ $drinkName }}" value="{{ $drink['code'] }}" class="sr-only" @if(in_array($drink['code'], $picked, true)) checked @endif>
                    <span class="coth-tick" aria-hidden="true">&#10003;</span>
                    <img src="{{ $drink['image'] }}" alt="{{ $drink['name'] }}" class="w-full h-28 object-contain bg-[#07111f]">
                    <span class="block px-2 py-2 text-sm text-center">{{ $drink['name'] }}</span>
                </label>
            @endforeach
        </div>
    @endforeach
</div>
<style>
    .coth-drink { position: relative; }
    .coth-drink.is-on { border-color: #E8C878; box-shadow: inset 0 0 0 1px #E8C878; }
    .coth-tick {
        display: none;
        position: absolute;
        top: 8px;
        right: 8px;
        width: 26px;
        height: 26px;
        border-radius: 999px;
        background: #E8C878;
        color: #0c1830;
        font-weight: 800;
        align-items: center;
        justify-content: center;
    }
    .coth-drink.is-on .coth-tick { display: flex; }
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
