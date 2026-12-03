@php $isBalance = isset($sheet['actif']); @endphp
<div class="oh">
    <p class="oh-kicker">{{ $sheet['ohada'] }} · au {{ $asOf }} · XAF</p>
    @if($isBalance)
        <p class="oh-result">Résultat net {{ number_format((float) $sheet['result'], 0, '.', ' ') }} · Actif {{ number_format((float) $sheet['actif_total'], 0, '.', ' ') }} · Passif {{ number_format((float) $sheet['passif_total'], 0, '.', ' ') }}</p>
        <div class="oh-cols">
            <div>
                <h3>Actif</h3>
                @foreach($sheet['actif'] as $group)
                    @include('account.partials.ohada_group', array('group' => $group))
                @endforeach
                <p class="oh-grand">Total actif <span>{{ number_format((float) $sheet['actif_total'], 0, '.', ' ') }}</span></p>
            </div>
            <div>
                <h3>Passif</h3>
                @foreach($sheet['passif'] as $group)
                    @include('account.partials.ohada_group', array('group' => $group))
                @endforeach
                <p class="oh-grand">Total passif <span>{{ number_format((float) $sheet['passif_total'], 0, '.', ' ') }}</span></p>
            </div>
        </div>
    @else
        <p class="oh-result">Résultat net {{ number_format((float) $sheet['result'], 0, '.', ' ') }} {{ $sheet['result'] >= 0 ? 'bénéfice' : 'perte' }}</p>
        <div class="oh-cols">
            <div>
                <h3>Charges</h3>
                @foreach($sheet['charges'] as $group)
                    @include('account.partials.ohada_group', array('group' => $group))
                @endforeach
                <p class="oh-grand">Total charges <span>{{ number_format((float) $sheet['charge_total'], 0, '.', ' ') }}</span></p>
            </div>
            <div>
                <h3>Produits</h3>
                @foreach($sheet['products'] as $group)
                    @include('account.partials.ohada_group', array('group' => $group))
                @endforeach
                <p class="oh-grand">Total produits <span>{{ number_format((float) $sheet['product_total'], 0, '.', ' ') }}</span></p>
            </div>
        </div>
    @endif
    <p class="oh-note">SYSCOHADA. Classes 1 to 5 are the balance sheet. Classes 6, 7 and 8 are the income statement. A profit is added to the charges side, and a loss to the products side, so the two columns agree. The same profit or loss is included in capitaux propres.</p>
</div>
