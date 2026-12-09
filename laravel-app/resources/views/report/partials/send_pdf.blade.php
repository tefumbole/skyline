@if(empty($sending))
<form method="post" action="{{ request()->fullUrl() }}" style="display:flex;gap:8px;align-items:center;margin:0;flex-wrap:wrap;">
    @csrf
    <input type="tel" name="send_phone" required placeholder="WhatsApp number" value="{{ request('send_phone') }}" style="min-height:40px;border:1px solid #0c1830;border-radius:8px;padding:0 10px;font-size:14px;width:180px;">
    <button type="submit">Send PDF</button>
</form>
@if(!empty($sendStatus))
    <span style="align-self:center;font-size:13px;font-weight:700;color:{{ $sendStatus === 'sent' ? '#178a45' : '#9b1c1c' }};">{{ $sendStatus === 'sent' ? 'PDF sent on WhatsApp.' : $sendStatus }}</span>
@endif
@endif
