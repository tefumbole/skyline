@php
    $companyLink = null;
    try {
        $companyLink = app(\App\Services\Cloud\CloudLocalWhatsAppLink::class)->panel();
    } catch (\Throwable $e) {
        $companyLink = null;
    }
@endphp
@if($companyLink)
<div class="wa-card" id="company-whatsapp-link" style="margin-bottom:16px">
    <h2 class="wa-title" style="font-size:1.15rem">Link your WhatsApp</h2>
    <p class="wa-sub" style="margin-bottom:8px">If the phone says “Continue on WhatsApp Web”, close that message. WhatsApp only finishes a passkey on its own website. Use the link code below instead: on the phone open Linked devices, tap Link a device, then Link with phone number, and type the code.</p>
    <p><strong>Status:</strong> <span id="company-link-label">{{ $companyLink['label'] }}</span>
        @if($companyLink['connected'] && $companyLink['phone'])
            <span id="company-link-phone"> · {{ $companyLink['phone'] }}</span>
        @else
            <span id="company-link-phone"></span>
        @endif
    </p>
    <img id="company-link-qr" alt="WhatsApp link code" style="width:220px;height:220px;{{ $companyLink['awaiting'] ? '' : 'display:none' }}" />
    <p id="company-link-code" style="display:none;font-size:1.6rem;letter-spacing:0.12em;font-weight:700;margin:12px 0"></p>
    <p id="company-link-code-help" style="display:none">On the phone: Linked devices → Link a device → Link with phone number. Type this code. Keep WhatsApp open until the page says connected.</p>
    @if(!$companyLink['connected'])
        <form method="POST" action="{{ route('whatsapp.link.start') }}" style="margin-top:8px">
            @csrf
            <button type="submit" class="btn btn-primary">Show QR code</button>
        </form>
        <form id="company-link-code-form" method="POST" action="{{ route('whatsapp.link.code') }}" style="margin-top:12px">
            @csrf
            <label for="company-link-phone-input">WhatsApp number</label>
            <input id="company-link-phone-input" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="2376XXXXXXX" style="max-width:240px;margin:0 8px" required>
            <button type="submit" class="btn btn-primary">Show link code</button>
            <p id="company-link-code-error" style="display:none;color:#a33;margin-top:8px"></p>
        </form>
    @else
        <form method="POST" action="{{ route('whatsapp.link.disconnect') }}" style="margin-top:8px">
            @csrf
            <button type="submit" class="btn btn-default">Disconnect this WhatsApp</button>
        </form>
    @endif
</div>
<script>
(function () {
    var label = document.getElementById('company-link-label');
    var phone = document.getElementById('company-link-phone');
    var image = document.getElementById('company-link-qr');
    var codeBox = document.getElementById('company-link-code');
    var help = document.getElementById('company-link-code-help');
    var errorBox = document.getElementById('company-link-code-error');
    var form = document.getElementById('company-link-code-form');
    var polling = false;
    function showCode(value) {
        var clean = String(value || '').replace(/[^A-Za-z0-9]/g, '');
        if (clean.length === 8) clean = clean.slice(0, 4) + '-' + clean.slice(4);
        if (!codeBox) return;
        codeBox.textContent = clean;
        codeBox.style.display = clean ? '' : 'none';
        if (help) help.style.display = clean ? '' : 'none';
        if (clean && image) image.style.display = 'none';
    }
    function poll() {
        polling = true;
        fetch(@json(route('whatsapp.link.status')), {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (label && data.label) label.textContent = data.label;
                if (phone) phone.textContent = data.phone ? ' · ' + data.phone : '';
                if (data.pairing_code) showCode(data.pairing_code);
                else if (image && data.qr) {
                    image.src = data.qr;
                    image.style.display = '';
                }
                if (data.connected) {
                    window.location.reload();
                    return;
                }
                setTimeout(poll, 3000);
            })
            .catch(function () { setTimeout(poll, 5000); });
    }
    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (errorBox) errorBox.style.display = 'none';
            var body = new FormData(form);
            fetch(form.action, {method: 'POST', body: body, headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
                .then(function (response) { return response.json().then(function (data) { return {ok: response.ok, data: data}; }); })
                .then(function (result) {
                    if (!result.ok || !result.data.pairing_code) {
                        if (errorBox) {
                            errorBox.textContent = (result.data && result.data.error) || 'The link code could not be created.';
                            errorBox.style.display = '';
                        }
                        return;
                    }
                    showCode(result.data.pairing_code);
                    if (label && result.data.label) label.textContent = result.data.label;
                    if (!polling) poll();
                })
                .catch(function () {
                    if (errorBox) {
                        errorBox.textContent = 'The link code could not be created.';
                        errorBox.style.display = '';
                    }
                });
        });
    }
    @if($companyLink['awaiting'])
    poll();
    @endif
})();
</script>
@endif
