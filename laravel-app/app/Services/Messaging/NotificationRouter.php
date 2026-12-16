<?php

namespace App\Services\Messaging;

use App\Services\BeyondWasenderService;
use App\Services\TwilioWhatsAppService;
use App\Support\LetterReference;
use App\Support\WhatsAppMessage;
use Clickatell\ClickatellException;
use Twilio\Rest\Client;

class NotificationRouter
{
    protected $wasender;
    protected $twilioWhatsApp;

    public function __construct(BeyondWasenderService $wasender, TwilioWhatsAppService $twilioWhatsApp)
    {
        $this->wasender = $wasender;
        $this->twilioWhatsApp = $twilioWhatsApp;
    }

    public function whatsappEnabled()
    {
        return filter_var(config('services.whatsapp.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function smsEnabled()
    {
        return filter_var(config('services.sms.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function whatsappProvider()
    {
        return strtoupper((string) config('services.whatsapp.service', 'WASENDER'));
    }

    public function twilioFallbackWasender()
    {
        return filter_var(config('services.whatsapp.twilio_fallback_wasender', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array{success:bool,provider?:string,error?:string,skipped?:bool,dev?:bool,sid?:string}
     */
    public function sendWhatsAppText($phone, $body, array $statusVars = [])
    {
        if (! $this->whatsappEnabled()) {
            \Log::info('[messaging] WhatsApp disabled — skip text');

            return ['success' => true, 'skipped' => true, 'provider' => 'none'];
        }

        $result = $this->wasender->sendTextRaw($phone, $body);
        $result['provider'] = 'whatsmai';

        return $result;
    }

    /**
     * Approved beyond_status_update template. Does not use Wasender.
     *
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendTwilioStatusUpdate($phone, $name, $recordType, $reference, $status)
    {
        return $this->sendWhatsAppText($phone, trim($name)."\n".$recordType." ".$reference."\n".$status);
    }

    /**
     * Approved beyond_review_link template. The button URL is the one saved on the template.
     *
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendTwilioReviewLink($phone, $name, $recordType, $reference)
    {
        return app(TwilioTemplateSender::class)->sendReviewLink($phone, $name, $recordType, $reference);
    }

    /**
     * Approved sales_confirmation template from the official WhatsApp number.
     *
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendSaleConfirmation($phone, $name, $company, $reference, $amount)
    {
        return $this->sendWhatsAppText($phone, trim($name)."\n".trim((string) $company)."\nSale ".$reference."\n".$amount);
    }

    /**
     * @param  array{name:string,company:string,order:string,date:string,items:string,total:string,payment:string,billing:string,delivery:string,served_by:string,reference:string}  $fields
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendSaleReceipt($phone, array $fields)
    {
        $lines = [];
        foreach (['name', 'company', 'order', 'date', 'items', 'total', 'payment', 'billing', 'delivery', 'served_by', 'reference'] as $key) {
            if (! empty($fields[$key])) {
                $lines[] = (string) $fields[$key];
            }
        }

        return $this->sendWhatsAppText($phone, implode("\n", $lines));
    }

    public function saleReceiptIsApproved()
    {
        $sid = trim((string) config('services.whatsapp.content_sid_sale_receipt', ''));

        return $sid !== '' && $this->twilioWhatsApp->contentApprovalStatus($sid) === 'approved';
    }

    /**
     * Approved reminder template. Subject is the thing being reminded, not a free paragraph.
     *
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendReminder($phone, $name, $company, $subject, $reference, $when)
    {
        return $this->sendWhatsAppText($phone, trim($name)."\n".trim((string) $company)."\n".$subject."\n".$when."\n".$reference);
    }

    /**
     * Approved beyond_service_update template.
     *
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendServiceUpdate($phone, $name, $recordType, $reference, $status)
    {
        return $this->sendWhatsAppText($phone, trim($name)."\n".$recordType." ".$reference."\n".$status);
    }

    /**
     * beyond_announcement. Used for announcement texts and their reminders.
     *
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendAnnouncement($phone, $name, $kind, $message, $reference)
    {
        return $this->sendWhatsAppText($phone, trim($name)."\n".$kind."\n".$message."\n".$reference);
    }

    /**
     * @param  array{subject?:string,header?:string,name?:string,body?:string,footer?:string,reference?:string}  $fields
     * @return array{success:bool,sid?:string,error?:string,provider?:string}
     */
    public function sendSharedNotice($phone, array $fields)
    {
        $lines = [];
        foreach ($fields as $value) {
            if (is_scalar($value) && trim((string) $value) !== '') {
                $lines[] = (string) $value;
            }
        }

        return $this->sendWhatsAppText($phone, implode("\n", $lines));
    }

    public function sharedNoticeIsApproved()
    {
        $sid = trim((string) config('services.whatsapp.content_sid_shared_notice', ''));

        return $sid !== '' && $this->twilioWhatsApp->contentApprovalStatus($sid) === 'approved';
    }

    /**
     * Free-form text that must keep a URL visible. Twilio status templates drop links.
     */
    public function sendWhatsAppTextWithLink($phone, $body)
    {
        if (! $this->whatsappEnabled()) {
            return ['success' => true, 'skipped' => true, 'provider' => 'none'];
        }

        $result = $this->wasender->sendTextRaw($phone, (string) $body, false);
        $result['provider'] = 'whatsmai';

        return $result;
    }

    /**
     * OTP via Twilio beyond_notice Content Template when WHATSAPP_SERVICE=TWILIO.
     * Wasender remains available as fallback when enabled.
     *
     * @return array{success:bool,provider?:string,error?:string,skipped?:bool,dev?:bool,sid?:string}
     */
    public function sendWhatsAppOtp($phone, $otp, $purpose = 'login', $expiresMinutes = 3)
    {
        if (! $this->whatsappEnabled()) {
            \Log::info('[messaging] WhatsApp disabled — skip OTP');

            return ['success' => true, 'skipped' => true, 'provider' => 'none'];
        }

        $message = WhatsAppMessage::otpMessage($otp, $purpose, $expiresMinutes);

        $digits = preg_replace('/\D/', '', (string) $phone);
        $tail = strlen($digits) >= 9 ? substr($digits, -9) : $digits;
        $limitKey = 'wa-otp-once:'.substr(sha1($tail.'|'.$purpose), 0, 20);
        $hourKey = 'wa-otp-hour:'.substr(sha1($tail), 0, 20);
        if ($tail !== '') {
            $sentThisHour = (int) \Illuminate\Support\Facades\Cache::get($hourKey, 0);
            if ($purpose === 'reservation') {
                // A booking code is one tap. A short pause stops a double tap
                // without blocking the guest who checks the number and tries again.
                if (! \Illuminate\Support\Facades\Cache::add('wa-otp-resv:'.$tail, 1, now()->addSeconds(20))) {
                    return [
                        'success' => false,
                        'error' => 'A code was already sent. Wait a moment, then tap Next again.',
                        'provider' => 'none',
                    ];
                }
            } else {
                $held = ! \Illuminate\Support\Facades\Cache::add($limitKey, 1, now()->addMinutes(3));
                if ($sentThisHour >= 3 || $held) {
                    return [
                        'success' => false,
                        'error' => 'A code was already sent. Wait 3 minutes before requesting another.',
                        'provider' => 'none',
                    ];
                }
            }
        }

        $result = $this->wasender->sendTextRaw($phone, $message, false, 'otp');
        $result['provider'] = 'whatsmai';
        if (! empty($result['success']) && $tail !== '') {
            \Illuminate\Support\Facades\Cache::put($hourKey, ((int) \Illuminate\Support\Facades\Cache::get($hourKey, 0)) + 1, now()->addMinutes(30));
        } elseif ($tail !== '') {
            \Illuminate\Support\Facades\Cache::forget($limitKey);
            \Illuminate\Support\Facades\Cache::forget('wa-otp-resv:'.$tail);
        }

        return $result;
    }

    /**
     * Send a local file as a WhatsApp document (Wasender upload + document message).
     *
     * @return array{success:bool,provider?:string,error?:string,skipped?:bool,dev?:bool}
     */
    public function sendWhatsAppDocument($phone, $localPath, $fileName = null, $caption = null)
    {
        if (! $this->whatsappEnabled()) {
            \Log::info('[messaging] WhatsApp disabled — skip document');

            return ['success' => true, 'skipped' => true, 'provider' => 'none'];
        }

        $caption = LetterReference::applyToMessage((string) ($caption ?: $fileName ?: 'Document'), 'whatsapp');
        $result = $this->wasender->sendDocument($phone, $localPath, $fileName, $caption);
        $result['provider'] = 'whatsmai';

        return $result;
    }

    /**
     * Announcements use the same Twilio beyond_notice template when provider is TWILIO.
     *
     * @param  array{title?:string,name?:string,message?:string,reference?:string,details?:string}  $statusVars
     * @return array{success:bool,provider?:string,error?:string,skipped?:bool,dev?:bool,sid?:string}
     */
    public function sendWhatsAppAnnouncement($phone, $body, array $statusVars = [])
    {
        if (! $this->whatsappEnabled()) {
            \Log::info('[messaging] WhatsApp disabled — skip announcement');

            return ['success' => true, 'skipped' => true, 'provider' => 'none'];
        }

        $body = LetterReference::applyToMessage((string) $body, 'whatsapp');
        $extracted = LetterReference::extractFromText($body);
        if ($extracted) {
            $statusVars['reference'] = $extracted;
        }

        $result = $this->wasender->sendTextRaw($phone, $body, false);
        $result['provider'] = 'whatsmai';

        return $result;
    }

    /**
     * Admission / hired notice via beyond_notice (5 vars: headline, name, message, reference, extra).
     *
     * @return array{success:bool,provider?:string,error?:string,skipped?:bool,sid?:string}
     */
    public function sendWhatsAppAdmission($phone, $programName, $departmentName, $yearName, $mediaUrl = null)
    {
        if (! $this->whatsappEnabled()) {
            return ['success' => true, 'skipped' => true, 'provider' => 'none'];
        }

        $company = WhatsAppMessage::companyName();
        $body = "Your application to {$programName} has been received. "
            ."You have been admitted to the {$departmentName} programme for the {$yearName} academic year. "
            ."Welcome to {$company}.";
        if ($mediaUrl && is_file($mediaUrl)) {
            return $this->sendWhatsAppDocument($phone, $mediaUrl, basename($mediaUrl), $body);
        }

        return $this->sendWhatsAppText($phone, $body);
    }

    /**
     * @return array{success:bool,provider?:string,error?:string,skipped?:bool}
     */
    public function sendSms($phone, $body)
    {
        if (! $this->smsEnabled()) {
            \Log::info('[messaging] SMS disabled — skip');

            return ['success' => true, 'skipped' => true, 'provider' => 'none'];
        }

        $gateway = strtolower((string) config('services.sms.gateway', env('SMS_GATEWAY', 'twilio')));
        $phone = trim((string) $phone);
        $body = (string) $body;

        if ($phone === '' || $body === '') {
            return ['success' => false, 'error' => 'Phone or message is empty.', 'provider' => $gateway];
        }

        try {
            if ($gateway === 'twilio') {
                $sid = trim((string) (config('services.sms.account_sid') ?: env('ACCOUNT_SID') ?: env('TWILIO_SID')));
                $token = trim((string) (config('services.sms.auth_token') ?: env('AUTH_TOKEN') ?: env('TWILIO_AUTH_TOKEN')));
                $from = trim((string) (
                    config('services.sms.twilio_number')
                    ?: env('TWILIO_NUMBER')
                    ?: env('Twilio_Number')
                ));

                if ($sid === '' || $token === '' || $from === '') {
                    return ['success' => false, 'error' => 'Twilio SMS is not configured.', 'provider' => 'twilio'];
                }

                $client = new Client($sid, $token);
                $client->messages->create($phone, [
                    'from' => $from,
                    'body' => $body,
                ]);

                return ['success' => true, 'provider' => 'twilio'];
            }

            if ($gateway === 'clickatell') {
                $apiKey = trim((string) (config('services.sms.clickatell_api_key') ?: env('CLICKATELL_API_KEY')));
                if ($apiKey === '') {
                    return ['success' => false, 'error' => 'Clickatell is not configured.', 'provider' => 'clickatell'];
                }

                $clickatell = new \Clickatell\Rest($apiKey);
                $clickatell->sendMessage(['to' => [$phone], 'content' => $body]);

                return ['success' => true, 'provider' => 'clickatell'];
            }

            return ['success' => false, 'error' => 'Unknown SMS gateway.', 'provider' => $gateway];
        } catch (ClickatellException $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'provider' => 'clickatell'];
        } catch (\Throwable $e) {
            \Log::warning('[messaging] SMS send failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage(), 'provider' => $gateway];
        }
    }

    /**
     * Send via status Content SID. Returns null when caller should try Wasender.
     *
     * @param  array{title?:string,name?:string,message?:string,reference?:string,details?:string}  $statusVars
     * @return array{success:bool,provider?:string,error?:string,sid?:string}|null
     */
    protected function sendTwilioStatusTemplate($phone, $body, array $statusVars = [])
    {
        $statusSid = $this->resolveNoticeContentSid('status');
        if ($statusSid !== '') {
            $vars = $this->statusVariablesFrom($body, $statusVars);
            $result = $this->twilioWhatsApp->sendContentTemplate($phone, $statusSid, $vars);
            $result['provider'] = 'twilio';

            if (! empty($result['success']) || ! $this->twilioFallbackWasender()) {
                return $result;
            }

            \Log::warning('[messaging] Twilio status template failed — falling back to Wasender', [
                'error' => $result['error'] ?? null,
            ]);

            return null;
        }

        if ($this->twilioFallbackWasender() && $this->wasender->isConfigured()) {
            \Log::info('[messaging] TWILIO selected but no status Content SID — Wasender fallback for free-form');

            return null;
        }

        \Log::warning('[messaging] TWILIO free-form blocked (no content_sid_status and no Wasender fallback)');

        return [
            'success' => false,
            'provider' => 'twilio',
            'error' => 'Twilio Content SID for status messages is not configured.',
        ];
    }

    /**
     * beyond_notice Content SID (HX47150e…). Prefer role-specific env, else shared default.
     *
     * @param  string  $role  status|otp|admission
     */
    protected function resolveNoticeContentSid($role = 'status')
    {
        $default = 'HX47150e179fdbab79738d060fb0ac6415';
        $role = strtolower((string) $role);

        if ($role === 'otp') {
            $otp = trim((string) config('services.whatsapp.content_sid_otp', ''));
            if ($otp !== '') {
                return $otp;
            }
        }

        if ($role === 'admission') {
            $admission = trim((string) config('services.whatsapp.content_sid_admission', ''));
            if ($admission !== '') {
                return $admission;
            }
        }

        $status = trim((string) config('services.whatsapp.content_sid_status', ''));

        return $status !== '' ? $status : $default;
    }

    /**
     * Map free-form body into beyond_notice variables:
     * {{1}} headline, {{2}} name, {{3}} main message, {{4}} reference, {{5}} extra.
     *
     * @param  array{title?:string,name?:string,message?:string,reference?:string,details?:string}  $statusVars
     * @return array<string,string>
     */
    protected function statusVariablesFrom($body, array $statusVars)
    {
        $title = $statusVars['title'] ?? 'Notification';
        $name = $statusVars['name'] ?? 'Client';
        $message = $statusVars['message'] ?? $this->truncate((string) $body, 800);
        $reference = $statusVars['reference'] ?? '-';
        $details = $statusVars['details'] ?? '-';

        return [
            '1' => $title !== '' ? $title : 'Notification',
            '2' => $name !== '' ? $name : 'Client',
            '3' => $message !== '' ? $message : '-',
            '4' => $reference !== '' ? $reference : '-',
            '5' => $details !== '' ? $details : '-',
        ];
    }

    protected function truncate($text, $max)
    {
        $text = trim(preg_replace("/[ \t]+/", ' ', str_replace(["\r\n", "\r"], "\n", $text)));
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $max - 1)).'…';
    }
}
