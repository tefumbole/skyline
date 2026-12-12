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
    <h3 class="font-semibold text-base m-0">{{ $drinkTitle ?? ($drinkDay ? 'Drinks for this day' : 'Drink of choice') }}</h3>
    <p class="text-xs text-white/60 m-0 mb-4">Tick the bottles you want. You can choose from more than one category.</p>
    <div class="md:columns-2 md:gap-8">
        @foreach ($drinkGroups as $category => $drinks)
            <div class="coth-cat-block break-inside-avoid mb-6">
                <p class="coth-cat-title text-base font-extrabold tracking-wide text-brand-gold mt-0 mb-3">{{ $category }}</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                    @foreach ($drinks as $drink)
                        <label class="coth-drink rounded-xl border border-white/15 overflow-hidden cursor-pointer block {{ in_array($drink['code'], $picked, true) ? 'is-on' : '' }}">
                            <input type="checkbox" name="{{ $drinkName }}" value="{{ $drink['code'] }}" class="sr-only" @if(in_array($drink['code'], $picked, true)) checked @endif>
                            <span class="coth-tick" aria-hidden="true">&#10003;</span>
                            <img src="{{ $drink['image'] }}" @if(!empty($drink['fallback'])) data-fallback="{{ $drink['fallback'] }}" @endif alt="{{ $drink['name'] }}" class="coth-drink-img" onerror="if(this.getAttribute('data-fallback')){var next=this.getAttribute('data-fallback');this.removeAttribute('data-fallback');this.src=next;}">
                            <span class="coth-drink-name block px-1.5 pb-2 text-[11px] leading-tight text-center">{{ $drink['name'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
<style>
    .coth-drink {
        position: relative;
        background: linear-gradient(180deg, rgba(255,255,255,.07), rgba(255,255,255,.02));
    }
    .coth-drink-img {
        display: block;
        width: 100%;
        height: 210px;
        object-fit: contain;
        object-position: center;
        padding: 8px;
        background: #f6f3ee;
    }
    @media (max-width: 640px) {
        .coth-drink-img { height: 168px; }
    }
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
