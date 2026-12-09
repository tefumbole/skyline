<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SecurityAlert
{
    public function raise(array $event, $sender = null)
    {
        $clean = $this->sanitize($event);
        $clean['incident_id'] = 'sec-'.date('YmdHis').'-'.substr(sha1(uniqid('', true)), 0, 8);
        $clean['time'] = date('c');
        $fingerprint = sha1($clean['platform'].'|'.$clean['environment'].'|'.$clean['severity'].'|'.$clean['type']);
        $duplicateKey = 'security-alert:dup:'.$fingerprint;
        if (! Cache::add($duplicateKey, 1, now()->addMinutes(15))) {
            $clean['delivery'] = 'suppressed-duplicate';
            $this->remember($clean);

            return $clean;
        }
        $rateKey = 'security-alert:rate:'.date('YmdHi');
        $sent = (int) Cache::get($rateKey, 0);
        if ($sent >= (int) config('services.security_alerts.max_per_minute', 5)) {
            $clean['delivery'] = 'suppressed-rate';
            $this->remember($clean);

            return $clean;
        }
        Cache::put($rateKey, $sent + 1, now()->addMinutes(2));
        $this->writeFallback($clean);
        $clean['delivery'] = 'fallback-log';
        if (config('services.security_alerts.live') && $sender) {
            $result = call_user_func($sender, $this->message($clean));
            if (is_array($result) && ! empty($result['success'])) {
                $clean['delivery'] = 'whatsapp';
            } else {
                $clean['delivery'] = 'fallback-after-whatsapp-failure';
                $this->writeFallback(array(
                    'incident_id' => $clean['incident_id'],
                    'platform' => 'monitor',
                    'environment' => $clean['environment'],
                    'severity' => 'high',
                    'type' => 'alert-delivery-failed',
                    'time' => $clean['time'],
                ));
            }
        }
        $this->remember($clean);
        Cache::put('security-alert:heartbeat', time(), now()->addHours(6));

        return $clean;
    }

    public function checkHeartbeat($maxAgeSeconds = 900, $sender = null)
    {
        $last = Cache::get('security-alert:heartbeat');
        if ($last === null) {
            Cache::put('security-alert:heartbeat', time(), now()->addHours(6));

            return null;
        }
        if ((time() - (int) $last) < $maxAgeSeconds) {
            return null;
        }

        return $this->raise(array(
            'platform' => 'monitor',
            'environment' => app()->environment(),
            'severity' => 'high',
            'type' => 'monitor-pipeline-stopped',
            'summary' => 'No security alert heartbeat within the expected window.',
        ), $sender);
    }

    public function message(array $event)
    {
        $link = url('/admin/security-incidents/'.$event['incident_id']);

        return $event['platform'].' '.$event['environment'].' '.$event['severity']
            .' '.$event['type'].' at '.$event['time']
            .' incident '.$event['incident_id']
            .' '.$link;
    }

    protected function sanitize(array $event)
    {
        $blocked = array('password', 'otp', 'token', 'secret', 'message', 'phone', 'authorization', 'cookie');
        $clean = array(
            'platform' => $this->short(isset($event['platform']) ? $event['platform'] : 'skyline'),
            'environment' => $this->short(isset($event['environment']) ? $event['environment'] : app()->environment()),
            'severity' => $this->short(isset($event['severity']) ? $event['severity'] : 'low'),
            'type' => $this->short(isset($event['type']) ? $event['type'] : 'unspecified'),
            'summary' => $this->short(isset($event['summary']) ? $event['summary'] : ''),
        );
        foreach ($blocked as $word) {
            if (stripos($clean['summary'], $word) !== false) {
                $clean['summary'] = 'Details withheld.';
                break;
            }
        }

        return $clean;
    }

    protected function short($value)
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        return substr($value, 0, 180);
    }

    protected function remember(array $event)
    {
        Cache::put('security-incident:'.$event['incident_id'], $event, now()->addDays(7));
    }

    protected function writeFallback(array $event)
    {
        Log::warning('security-alert', $event);
        $dir = storage_path('logs');
        if (! is_dir($dir)) {
            return;
        }
        $line = json_encode($event);
        if ($line === false) {
            return;
        }
        file_put_contents($dir.'/security-alerts.log', $line."\n", FILE_APPEND | LOCK_EX);
    }
}
