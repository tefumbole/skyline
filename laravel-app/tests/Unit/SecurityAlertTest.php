<?php

namespace Tests\Unit;

use App\Support\SecurityAlert;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SecurityAlertTest extends TestCase
{
    public function test_duplicate_events_are_suppressed_and_secrets_are_withheld()
    {
        Cache::flush();
        config(['services.security_alerts.live' => false]);
        $alert = new SecurityAlert();
        $first = $alert->raise(array(
            'platform' => 'skyline',
            'environment' => 'testing',
            'severity' => 'high',
            'type' => 'admin-login-failed',
            'summary' => 'password=secret otp 123456',
        ));
        $second = $alert->raise(array(
            'platform' => 'skyline',
            'environment' => 'testing',
            'severity' => 'high',
            'type' => 'admin-login-failed',
            'summary' => 'again',
        ));

        $this->assertSame('fallback-log', $first['delivery']);
        $this->assertSame('Details withheld.', $first['summary']);
        $this->assertSame('suppressed-duplicate', $second['delivery']);
        $this->assertNotSame($first['incident_id'], $second['incident_id']);
    }

    public function test_whatsapp_failure_uses_the_fallback()
    {
        Cache::flush();
        config(['services.security_alerts.live' => true, 'services.security_alerts.max_per_minute' => 5]);
        $alert = new SecurityAlert();
        $event = $alert->raise(array(
            'platform' => 'whats-mai',
            'environment' => 'testing',
            'severity' => 'critical',
            'type' => 'platform-down',
            'summary' => 'Synthetic outage.',
        ), function () {
            return array('success' => false, 'error' => 'provider down');
        });

        $this->assertSame('fallback-after-whatsapp-failure', $event['delivery']);
        $this->assertStringContainsString('incident '.$event['incident_id'], $alert->message($event));
    }

    public function test_stale_heartbeat_raises_a_pipeline_alert()
    {
        Cache::flush();
        config(['services.security_alerts.live' => false]);
        Cache::put('security-alert:heartbeat', time() - 5000, now()->addHour());
        $event = (new SecurityAlert())->checkHeartbeat(900);

        $this->assertNotNull($event);
        $this->assertSame('monitor-pipeline-stopped', $event['type']);
    }
}
