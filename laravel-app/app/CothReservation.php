<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CothReservation extends Model
{
    protected $fillable = [
        'reference', 'public_token', 'coth_slot_id', 'coth_table_id', 'event_date',
        'nights', 'stay_discount_percent',
        'customer_id', 'customer_name', 'phone', 'email',
        'list_price', 'discount_amount', 'final_price', 'deposit_due',
        'extra_chairs_qty', 'extra_chair_rate', 'extra_chairs_amount', 'booking_total',
        'pay_choice', 'amount_due', 'amount_paid', 'balance',
        'status', 'payment_status', 'hold_expires_at', 'phone_verified_at', 'terms_accepted_at',
        'sale_id', 'gateway_reference', 'stripe_session_id', 'pay_method', 'staff_note',
        'drink_choices',
    ];

    protected $dates = ['event_date', 'hold_expires_at', 'phone_verified_at', 'terms_accepted_at'];

    public function table()
    {
        return $this->belongsTo(CothTable::class, 'coth_table_id');
    }

    public function slot()
    {
        return $this->belongsTo(CothSlot::class, 'coth_slot_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function publicUrl()
    {
        return url('/chill-on-the-hill/reservation/'.$this->public_token);
    }

    public function invoiceUrl()
    {
        return url('/chill-on-the-hill/reservation/'.$this->public_token.'/invoice');
    }

    public function arriveUrl()
    {
        return url('/chill-on-the-hill/arrive/'.$this->public_token);
    }

    public function drinkCodes()
    {
        $decoded = json_decode((string) $this->drink_choices, true);
        if (! is_array($decoded)) {
            return array();
        }
        $flat = array();
        $nested = false;
        foreach ($decoded as $value) {
            if (! is_array($value)) {
                continue;
            }
            $nested = true;
            foreach ($value as $code) {
                $flat[] = $code;
            }
        }
        if ($nested) {
            return array_values(array_unique($flat));
        }

        return array_values($decoded);
    }

    public function drinksByDay()
    {
        $decoded = json_decode((string) $this->drink_choices, true);
        if (! is_array($decoded)) {
            return array();
        }
        $catalog = app(\App\Services\Coth\CothDrinkCatalog::class);
        $days = array();
        foreach ($decoded as $key => $value) {
            if (! is_array($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $key)) {
                continue;
            }
            $days[(string) $key] = $catalog->resolve(array_values($value));
        }

        return $days;
    }

    public function selectedDrinks()
    {
        return app(\App\Services\Coth\CothDrinkCatalog::class)->resolve($this->drinkCodes());
    }

    public function nightCount()
    {
        $nights = (int) $this->nights;

        return $nights > 0 ? $nights : 1;
    }

    public function stayEnd()
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('coth_reservation_days')) {
            $last = \Illuminate\Support\Facades\DB::table('coth_reservation_days')
                ->where('coth_reservation_id', $this->id)
                ->max('event_date');
            if ($last) {
                return \Carbon\Carbon::parse($last);
            }
        }

        return $this->event_date->copy()->addDays($this->nightCount() - 1);
    }

    public function stayLabel()
    {
        $nights = $this->nightCount();
        if ($nights < 2) {
            return $this->event_date->format('l, j F Y').' · one day';
        }
        $percent = (int) $this->stay_discount_percent;
        $dates = $this->coveredDates();
        $parts = [];
        $last = count($dates) - 1;
        foreach ($dates as $i => $day) {
            $carbon = \Carbon\Carbon::parse($day);
            $parts[] = $i === $last ? $carbon->format('j M Y') : $carbon->format('j M');
        }
        $label = implode(', ', $parts).' · '.$nights.' open days';
        if ($percent > 0) {
            $label .= ' · '.$percent.'% off';
        }

        return $label;
    }

    public function coveredDates()
    {
        $dates = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('coth_reservation_days')) {
            $rows = \Illuminate\Support\Facades\DB::table('coth_reservation_days')
                ->where('coth_reservation_id', $this->id)
                ->orderBy('event_date')
                ->pluck('event_date');
            foreach ($rows as $day) {
                $dates[] = \Carbon\Carbon::parse($day)->toDateString();
            }
        }
        if (! count($dates) && $this->event_date) {
            $dates[] = $this->event_date->toDateString();
        }

        return array_values(array_unique($dates));
    }

    public function daySummaries()
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('coth_reservation_days')) {
            return [];
        }
        $rows = \Illuminate\Support\Facades\DB::table('coth_reservation_days as d')
            ->leftJoin('coth_slots as s', 's.id', '=', 'd.coth_slot_id')
            ->leftJoin('coth_tables as t', 't.id', '=', 's.coth_table_id')
            ->where('d.coth_reservation_id', $this->id)
            ->orderBy('d.event_date')
            ->get(['d.event_date', 's.coth_table_id as coth_table_id', 't.code', 't.capacity']);
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'date' => \Carbon\Carbon::parse($row->event_date)->format('j M Y'),
                'code' => (string) $row->code,
                'seats' => (int) $row->capacity,
                'table_id' => (int) $row->coth_table_id,
            ];
        }

        return $out;
    }
}
