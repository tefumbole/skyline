<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SecurityIncidentController extends Controller
{
    public function show($id)
    {
        $user = Auth::user();
        if (! $user || ! $user->hasFullAdminAccess()) {
            abort(403);
        }
        if (! preg_match('/^sec-[0-9]{14}-[a-f0-9]{8}$/', (string) $id)) {
            abort(404);
        }
        $event = Cache::get('security-incident:'.$id);
        if (! is_array($event)) {
            abort(404);
        }

        return response()->json(array(
            'incident_id' => $event['incident_id'],
            'platform' => $event['platform'],
            'environment' => $event['environment'],
            'severity' => $event['severity'],
            'type' => $event['type'],
            'time' => isset($event['time']) ? $event['time'] : null,
            'delivery' => isset($event['delivery']) ? $event['delivery'] : null,
            'summary' => isset($event['summary']) ? $event['summary'] : '',
        ));
    }
}
