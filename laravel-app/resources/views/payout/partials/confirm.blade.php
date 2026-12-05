@if(\App\Support\PayoutOtp::waiting(request()) && session('payout_otp_action'))
    <div class="pay-card">
        <div class="pay-card-head"><h2>Confirmation code</h2></div>
        <div class="pay-card-body">
            <p class="pay-help">Enter the code sent to your WhatsApp. The withdrawal is not sent until this matches.</p>
            <form method="POST" action="{{ session('payout_otp_action') }}">
                @csrf
                <div class="form-group" style="max-width:220px">
                    <label for="payoutOtp">Code</label>
                    <input id="payoutOtp" type="text" name="payout_otp" class="form-control" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                </div>
                <button class="pay-go" type="submit">Confirm</button>
            </form>
        </div>
    </div>
@endif
