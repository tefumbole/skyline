<?php

namespace App\Http\Controllers;

use App\CothReservation;
use App\CothSection;
use App\CothSlot;
use App\CothTable;
use App\Event;
use App\Services\BeyondAuthService;
use App\Services\BeyondWasenderService;
use App\Services\Coth\CothCatalog;
use App\Services\Coth\CothPaymentService;
use App\Services\Coth\CothPricing;
use App\Services\Coth\CothReservationService;
use App\Services\Coth\CothVisualLibrary;
use App\Support\SaleInvoiceQr;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CothController extends Controller
{
    public function index(CothCatalog $catalog, CothReservationService $reservations)
    {
        $reservations->releaseExpired();
        $settings = $reservations->settings();
        $event = $settings->event_id ? Event::find($settings->event_id) : Event::where('slug', 'chill-on-the-hill')->first();

        return view('beyond.coth.index', [
            'dates' => $catalog->eventDates(),
            'phase' => $this->phase($event, $settings),
            'event' => $event,
            'discountDates' => $settings->discountDateList(),
            'discountPercent' => (int) $settings->discount_percent,
            'nightTitles' => $this->nightTitles(),
        ]);
    }

    public function tables(Request $request, CothCatalog $catalog, CothReservationService $reservations, CothPricing $pricing)
    {
        $reservations->releaseExpired();
        $planDates = $this->selectedDates($request, $catalog);
        $date = $request->query('date');
        if (! in_array($date, $catalog->eventDates(), true)) {
            if (! count($planDates)) {
                return redirect()->route('coth.index');
            }
            $date = $planDates[0];
        }
        if (! count($planDates)) {
            $planDates = [$date];
        }
        if (! in_array($date, $planDates, true)) {
            $date = $planDates[0];
        }
        $stored = $request->session()->get('coth.plan', []);
        $storedDates = (isset($stored['dates']) && is_array($stored['dates'])) ? array_values($stored['dates']) : [];
        sort($storedDates);
        $planSame = $storedDates === array_values($planDates);
        $planPicks = ($planSame && isset($stored['tables'])) ? $stored['tables'] : [];
        $planPeople = ($planSame && isset($stored['people'])) ? $stored['people'] : [];
        $settings = $reservations->settings();
        $section = $request->query('section') ? CothSection::where('code', $request->query('section'))->where('is_active', 1)->first() : null;
        $sections = CothSection::where('is_active', 1)->orderBy('sort')->get();
        $visuals = app(CothVisualLibrary::class);
        $cards = [];
        foreach ($sections as $row) {
            $tableIds = CothTable::where('coth_section_id', $row->id)->where('is_active', 1)->pluck('id');
            $open = CothSlot::where('event_date', $date)->where('status', 'open')->where('is_enabled', 1)
                ->whereIn('coth_table_id', $tableIds)
                ->count();
            $cheapest = CothTable::where('coth_section_id', $row->id)->where('is_active', 1)
                ->orderBy('price')
                ->orderBy('capacity')
                ->first(['price', 'capacity']);
            $from = null;
            if ($cheapest && $cheapest->price !== null && $cheapest->price !== '') {
                $quoted = $pricing->quote($cheapest->price, $date, $settings);
                $from = (int) $quoted['final_price'];
            }
            $cards[] = [
                'section' => $row,
                'open' => $open,
                'image' => $this->sectionCover($row, $visuals),
                'from' => $from,
            ];
        }
        $tables = collect();
        $illustrative = true;
        if ($section) {
            $tables = CothTable::where('coth_section_id', $section->id)->orderBy('code')->get()->map(function (CothTable $table) use ($date, $pricing, $settings) {
                $slot = CothSlot::where('coth_table_id', $table->id)->whereDate('event_date', $date)->first();
                $quote = $pricing->quote($table->price, $date, $settings);
                $available = $table->is_active && $slot && $slot->is_enabled && $slot->status === 'open';

                return [
                    'table' => $table,
                    'slot' => $slot,
                    'quote' => $quote,
                    'available' => $available,
                    'state' => ! $slot || ! $slot->is_enabled || ! $table->is_active ? 'Closed' : ($slot->status === 'open' ? 'Available' : ($slot->status === 'held' ? 'Held' : 'Booked')),
                ];
            });
            $illustrative = $tables->contains(function ($row) {
                return $row['table']->pos_x === null || $row['table']->pos_y === null;
            });
        }

        $parties = $section ? [] : $this->partySizes($date, $settings, $pricing);

        return view('beyond.coth.tables', [
            'date' => $date,
            'section' => $section,
            'parties' => $parties,
            'cards' => $cards,
            'tables' => $tables,
            'illustrative' => $illustrative,
            'viewMode' => $request->query('view') === 'list' ? 'list' : 'layout',
            'nightTitle' => $this->nightTitles()[$date] ?? '',
            'planDates' => $planDates,
            'planPicks' => $planPicks,
            'planPeople' => $planPeople,
            'datesQuery' => implode(',', $planDates),
            'nightTitles' => $this->nightTitles(),
        ]);
    }

    public function party(Request $request, CothCatalog $catalog)
    {
        $dates = $this->selectedDates($request, $catalog);
        $stored = $request->session()->get('coth.plan', []);
        $storedDates = (isset($stored['dates']) && is_array($stored['dates'])) ? array_values($stored['dates']) : [];
        sort($storedDates);
        if (! count($dates) && count($storedDates)) {
            $open = $catalog->eventDates();
            foreach ($storedDates as $day) {
                if (in_array($day, $open, true)) {
                    $dates[] = $day;
                }
            }
        }
        $date = (string) $request->query('date');
        if ($date === '' || ! in_array($date, $dates, true)) {
            $date = count($dates) ? $dates[0] : $date;
        }
        $same = $storedDates === $dates;
        $peoplePrev = ($same && isset($stored['people']) && is_array($stored['people'])) ? $stored['people'] : [];
        $people = (int) $request->query('people');
        if (($people < 1 || $people > 15) && isset($peoplePrev[$date])) {
            $saved = (int) $peoplePrev[$date];
            if ($saved >= 1 && $saved <= 15) {
                $people = $saved;
            }
        }
        $query = implode(',', $dates);
        $back = ['date' => $date, 'dates' => $query];
        if (! in_array($date, $dates, true) || $people < 1 || $people > 15) {
            $goto = (string) $request->query('goto');
            if ($goto !== '' && $goto !== $date && in_array($goto, $dates, true)) {
                return redirect()->route('coth.tables', ['date' => $goto, 'dates' => $query]);
            }
            foreach ($dates as $day) {
                $have = isset($peoplePrev[$day]) ? (int) $peoplePrev[$day] : 0;
                if ($day !== $date && ($have < 1 || $have > 15)) {
                    return redirect()->route('coth.tables', ['date' => $day, 'dates' => $query]);
                }
            }

            return redirect()->route('coth.tables', $back);
        }
        $tables = $this->tablesForParty($date, $people);
        if (! count($tables)) {
            return redirect()->route('coth.tables', $back)
                ->with('not_permitted', 'No open table can seat '.$people.' on this day.');
        }
        $previous = ($same && isset($stored['tables'])) ? $stored['tables'] : [];
        $extraPrev = ($same && isset($stored['extra'])) ? $stored['extra'] : [];
        $picks = [];
        $extra = [];
        $head = [];
        foreach ($dates as $day) {
            if ($day === $date) {
                $picks[$day] = $tables[0]->code;
                if (isset($tables[1])) {
                    $extra[$day] = $tables[1]->code;
                }
                $head[$day] = $people;
            } else {
                if (! empty($previous[$day])) {
                    $picks[$day] = $previous[$day];
                }
                if (! empty($extraPrev[$day])) {
                    $extra[$day] = $extraPrev[$day];
                }
                if (! empty($peoplePrev[$day])) {
                    $head[$day] = (int) $peoplePrev[$day];
                }
            }
        }
        $plan = [
            'dates' => $dates,
            'tables' => $picks,
            'extra' => $extra,
            'people' => $head,
        ];
        if (isset($stored['drinks']) && is_array($stored['drinks'])) {
            $plan['drinks'] = $stored['drinks'];
        }
        $request->session()->put('coth.plan', $plan);
        $goto = (string) $request->query('goto');
        if ($goto !== '' && $goto !== $date && in_array($goto, $dates, true)) {
            return redirect()->route('coth.tables', ['date' => $goto, 'dates' => implode(',', $dates)]);
        }
        foreach ($dates as $day) {
            if (empty($picks[$day])) {
                return redirect()->route('coth.tables', ['date' => $day, 'dates' => implode(',', $dates)]);
            }
        }

        return redirect()->route('coth.book', ['plan' => 1]);
    }

    protected function seatSplit($people)
    {
        return [(int) $people];
    }

    protected function tablesForParty($date, $people)
    {
        $openIds = CothSlot::whereDate('event_date', $date)->where('status', 'open')->where('is_enabled', 1)->pluck('coth_table_id');
        $pool = CothTable::whereIn('id', $openIds)->where('is_active', 1)->orderBy('capacity')->orderBy('price')->orderBy('code')->get();
        if ($pool->isEmpty()) {
            return [];
        }
        $people = (int) $people;

        // One table hosts the whole party. Prefer the smallest table that already
        // seats everyone; if the party is larger than any single table, take the
        // table with the most seats (cheapest, then code).
        $found = null;
        foreach ($pool as $table) {
            if ((int) $table->capacity >= $people) {
                $found = $table;
                break;
            }
        }
        if (! $found) {
            $maxCap = 0;
            foreach ($pool as $table) {
                if ((int) $table->capacity > $maxCap) {
                    $maxCap = (int) $table->capacity;
                }
            }
            foreach ($pool as $table) {
                if ((int) $table->capacity === $maxCap) {
                    $found = $table;
                    break;
                }
            }
        }

        return $found ? [$found] : [];
    }

    protected function partySizes($date, $settings, CothPricing $pricing)
    {
        $openIds = CothSlot::whereDate('event_date', $date)->where('status', 'open')->where('is_enabled', 1)->pluck('coth_table_id');
        $tables = CothTable::with('section')->whereIn('id', $openIds)->where('is_active', 1)->orderBy('price')->get();
        $parties = [];
        foreach ($tables as $table) {
            if (! $table->section || ! $table->section->is_active) {
                continue;
            }
            $people = (int) $table->capacity;
            if ($people < 1) {
                continue;
            }
            $from = (int) $pricing->quote($table->price, $date, $settings)['final_price'];
            if (! isset($parties[$people])) {
                $parties[$people] = ['people' => $people, 'open' => 0, 'from' => $from];
            }
            $parties[$people]['open']++;
            if ($from < $parties[$people]['from']) {
                $parties[$people]['from'] = $from;
            }
        }
        ksort($parties);

        return array_values($parties);
    }

    protected function openTableForParty($date, $people)
    {
        $openIds = CothSlot::whereDate('event_date', $date)->where('status', 'open')->where('is_enabled', 1)->pluck('coth_table_id');

        return CothTable::whereIn('id', $openIds)
            ->where('is_active', 1)
            ->where('capacity', (int) $people)
            ->orderBy('price')
            ->orderBy('code')
            ->first();
    }

    public function assign(Request $request, CothCatalog $catalog)
    {
        $dates = $this->selectedDates($request, $catalog);
        $date = $request->query('date');
        $table = CothTable::where('code', $request->query('table'))->where('is_active', 1)->first();
        if (! $table || ! in_array($date, $dates, true)) {
            return redirect()->route('coth.index');
        }
        $slot = CothSlot::where('coth_table_id', $table->id)->whereDate('event_date', $date)->first();
        if (! $slot || ! $slot->is_enabled || $slot->status !== 'open') {
            return redirect()->route('coth.tables', ['date' => $date, 'dates' => implode(',', $dates), 'section' => optional($table->section)->code])
                ->with('not_permitted', 'That table is no longer available for this date.');
        }
        $stored = $request->session()->get('coth.plan', []);
        $same = isset($stored['dates']) && $stored['dates'] === $dates;
        $previous = ($same && isset($stored['tables'])) ? $stored['tables'] : [];
        $extraPrev = ($same && isset($stored['extra'])) ? $stored['extra'] : [];
        $peoplePrev = ($same && isset($stored['people'])) ? $stored['people'] : [];
        $picks = [];
        $extra = [];
        $head = [];
        foreach ($dates as $day) {
            if ($day === $date) {
                $picks[$day] = $table->code;
            } else {
                if (! empty($previous[$day])) {
                    $picks[$day] = $previous[$day];
                }
                if (! empty($extraPrev[$day])) {
                    $extra[$day] = $extraPrev[$day];
                }
                if (! empty($peoplePrev[$day])) {
                    $head[$day] = (int) $peoplePrev[$day];
                }
            }
        }
        $request->session()->put('coth.plan', [
            'dates' => $dates,
            'tables' => $picks,
            'extra' => $extra,
            'people' => $head,
        ]);
        foreach ($dates as $day) {
            if (empty($picks[$day])) {
                return redirect()->route('coth.tables', ['date' => $day, 'dates' => implode(',', $dates)]);
            }
        }

        return redirect()->route('coth.book', ['plan' => 1]);
    }

    public function dropDate(Request $request, CothCatalog $catalog)
    {
        $dates = $this->selectedDates($request, $catalog);
        $drop = (string) $request->query('drop');
        if (! in_array($drop, $dates, true)) {
            return redirect()->route('coth.index');
        }
        $stored = $request->session()->get('coth.plan', []);
        $storedDates = (isset($stored['dates']) && is_array($stored['dates'])) ? array_values($stored['dates']) : [];
        sort($storedDates);
        $planSame = isset($stored['tables']) && is_array($stored['tables']) && $storedDates === $dates;
        $picks = $planSame ? $stored['tables'] : [];
        $extraPrev = ($planSame && isset($stored['extra'])) ? $stored['extra'] : [];
        $peoplePrev = ($planSame && isset($stored['people'])) ? $stored['people'] : [];
        if (! empty($picks[$drop])) {
            return redirect()->route('coth.tables', [
                'date' => $request->query('date') && in_array($request->query('date'), $dates, true) ? $request->query('date') : $drop,
                'dates' => implode(',', $dates),
                'section' => $request->query('section'),
            ])->with('not_permitted', 'That day already has a table. Choose another table for it instead of removing the day.');
        }
        $remaining = [];
        foreach ($dates as $day) {
            if ($day !== $drop) {
                $remaining[] = $day;
            }
        }
        if (! count($remaining)) {
            $request->session()->forget('coth.plan');

            return redirect()->route('coth.index');
        }
        $kept = [];
        $keptExtra = [];
        $keptPeople = [];
        foreach ($remaining as $day) {
            if (! empty($picks[$day])) {
                $kept[$day] = $picks[$day];
            }
            if (! empty($extraPrev[$day])) {
                $keptExtra[$day] = $extraPrev[$day];
            }
            if (! empty($peoplePrev[$day])) {
                $keptPeople[$day] = (int) $peoplePrev[$day];
            }
        }
        $request->session()->put('coth.plan', [
            'dates' => $remaining,
            'tables' => $kept,
            'extra' => $keptExtra,
            'people' => $keptPeople,
        ]);
        $nextOpen = null;
        foreach ($remaining as $day) {
            if (empty($kept[$day])) {
                $nextOpen = $day;
                break;
            }
        }
        if ($nextOpen === null) {
            return redirect()->route('coth.book', ['plan' => 1]);
        }
        $current = (string) $request->query('date');
        if (! in_array($current, $remaining, true)) {
            $current = $nextOpen;
        }

        return redirect()->route('coth.tables', [
            'date' => $current,
            'dates' => implode(',', $remaining),
            'section' => $request->query('section'),
        ]);
    }

    public function book(Request $request, CothCatalog $catalog, CothReservationService $reservations, CothPricing $pricing)
    {
        if ($request->query('plan') === '1') {
            return $this->bookPlan($request, $catalog, $reservations, $pricing);
        }
        $date = $request->query('date');
        $table = CothTable::where('code', $request->query('table'))->where('is_active', 1)->first();
        if (! $table || ! in_array($date, $catalog->eventDates(), true)) {
            abort(404);
        }
        $slot = CothSlot::where('coth_table_id', $table->id)->whereDate('event_date', $date)->first();
        if (! $slot || ! $slot->is_enabled || $slot->status !== 'open') {
            return redirect()->route('coth.tables', ['date' => $date, 'section' => $table->section->code])
                ->with('not_permitted', 'That table is no longer available for this date.');
        }

        $settings = $reservations->settings();
        $extraRate = $pricing->extraChairRate($table);
        $maxChairs = $pricing->extraChairLimit($table);
        $allowChairs = $maxChairs > 0;
        $stays = $reservations->stayChoices($table, $date);
        if (! count($stays)) {
            return redirect()->route('coth.tables', ['date' => $date, 'section' => $table->section->code])
                ->with('not_permitted', 'That table is no longer available for this date.');
        }

        return view('beyond.coth.book', [
            'date' => $date,
            'table' => $table,
            'quote' => $pricing->quote($table->price, $date, $settings, $table, 0),
            'settings' => $settings,
            'extraRate' => $extraRate,
            'allowChairs' => $allowChairs,
            'maxChairs' => $maxChairs,
            'stays' => $stays,
            'discountIncludesAddons' => (int) ($settings->discount_includes_addons ?? 0) === 1,
            'countries' => $this->bookingCountries(),
            'planMode' => false,
            'planLines' => [],
            'phoneStep' => false,
            'checkoutStep' => 'pay',
            'pendingPhone' => '',
            'pendingName' => '',
            'pendingDial' => '237',
            'pendingLocal' => '',
            'drinkGroups' => app(\App\Services\Coth\CothDrinkCatalog::class)->groups(),
        ]);
    }

    protected function bookPlan(Request $request, CothCatalog $catalog, CothReservationService $reservations, CothPricing $pricing)
    {
        $stored = $request->session()->get('coth.plan', []);
        $dates = isset($stored['dates']) && is_array($stored['dates']) ? array_values($stored['dates']) : [];
        $picks = isset($stored['tables']) && is_array($stored['tables']) ? $stored['tables'] : [];
        $extras = isset($stored['extra']) && is_array($stored['extra']) ? $stored['extra'] : [];
        $headcount = isset($stored['people']) && is_array($stored['people']) ? $stored['people'] : [];
        $open = $catalog->eventDates();
        $clean = [];
        foreach ($dates as $date) {
            if (in_array($date, $open, true) && ! in_array($date, $clean, true)) {
                $clean[] = $date;
            }
        }
        sort($clean);
        if (! count($clean)) {
            return redirect()->route('coth.index');
        }
        $lines = [];
        $js = [];
        $titles = $this->nightTitles();
        foreach ($clean as $date) {
            $code = isset($picks[$date]) ? $picks[$date] : null;
            $table = $code ? CothTable::where('code', $code)->where('is_active', 1)->first() : null;
            if (! $table) {
                return redirect()->route('coth.tables', ['date' => $date, 'dates' => implode(',', $clean)]);
            }
            $second = null;
            if (! empty($extras[$date])) {
                $second = CothTable::where('code', $extras[$date])->where('is_active', 1)->first();
            }
            $dayTables = [$table];
            if ($second && $second->id !== $table->id) {
                $dayTables[] = $second;
            }
            foreach ($dayTables as $dayTable) {
                $slot = CothSlot::where('coth_table_id', $dayTable->id)->whereDate('event_date', $date)->first();
                if (! $slot || ! $slot->is_enabled || $slot->status !== 'open') {
                    unset($picks[$date], $extras[$date], $headcount[$date]);
                    $request->session()->put('coth.plan', [
                        'dates' => $clean,
                        'tables' => $picks,
                        'extra' => $extras,
                        'people' => $headcount,
                    ]);

                    return redirect()->route('coth.tables', ['date' => $date, 'dates' => implode(',', $clean)])
                        ->with('not_permitted', 'That seating is no longer available on this day. Choose the number of people again.');
                }
            }
            $people = isset($headcount[$date]) ? (int) $headcount[$date] : (int) $table->capacity;
            $price = 0;
            foreach ($dayTables as $dayTable) {
                $price += (int) $dayTable->price;
                $lines[] = ['table' => $dayTable, 'date' => $date, 'chairs' => 0];
            }
            $count = count($dayTables);
            $js[] = [
                'date' => $date,
                'label' => Carbon::parse($date)->format('j M').(isset($titles[$date]) ? ' · '.$titles[$date] : ''),
                'table' => $people.' '.($people === 1 ? 'person' : 'people'),
                'codes' => array_map(function ($dayTable) {
                    return $dayTable->code;
                }, $dayTables),
                'table_id' => $table->id,
                'table_count' => $count,
                'people' => $people,
                'section' => $count === 1 ? 'One table' : 'Two tables',
                'price' => $price,
                'rate' => 0,
                'max' => 0,
                'change' => route('coth.tables', ['date' => $date, 'dates' => implode(',', $clean)]),
            ];
        }
        $settings = $reservations->settings();
        $quote = $pricing->quoteLines($lines, $settings);
        $first = $lines[0]['table'];

        $step = (string) $request->query('step');
        if (! in_array($step, ['review', 'phone', 'code', 'pay'], true)) {
            $step = 'drinks';
        }
        $pendingPhone = (string) $request->session()->get('coth.pending_phone', '');
        $verifiedPhone = (string) $request->session()->get('coth.verified_phone', '');
        $verifiedUntil = (int) $request->session()->get('coth.verified_until', 0);
        if ($step === 'code' && strlen($pendingPhone) < 10) {
            return redirect()->route('coth.book', ['plan' => 1, 'step' => 'phone']);
        }
        if ($step === 'pay' && ($verifiedPhone === '' || $verifiedUntil < time())) {
            return redirect()->route('coth.book', ['plan' => 1, 'step' => $pendingPhone !== '' ? 'code' : 'phone']);
        }
        $drinkDate = (string) $request->query('day');
        if (! in_array($drinkDate, $clean, true)) {
            $drinkDate = $step === 'drinks' ? $clean[0] : $clean[count($clean) - 1];
        }
        $drinkIndex = array_search($drinkDate, $clean, true);
        $drinkIndex = $drinkIndex === false ? 0 : (int) $drinkIndex;
        $nextDrink = '';
        if ($drinkIndex + 1 < count($clean)) {
            $nextDrink = $clean[$drinkIndex + 1];
        }
        $savedDrinks = (isset($stored['drinks']) && is_array($stored['drinks'])) ? $stored['drinks'] : [];
        $nameByCode = [];
        foreach (app(\App\Services\Coth\CothDrinkCatalog::class)->all() as $drink) {
            $nameByCode[$drink['code']] = $drink['name'];
        }
        foreach ($js as $i => $line) {
            $codes = (isset($savedDrinks[$line['date']]) && is_array($savedDrinks[$line['date']])) ? $savedDrinks[$line['date']] : [];
            $names = [];
            foreach ($codes as $code) {
                if (isset($nameByCode[$code])) {
                    $names[] = $nameByCode[$code];
                }
            }
            $js[$i]['drinks'] = $names;
        }

        return view('beyond.coth.book', [
            'date' => $clean[0],
            'table' => $first,
            'quote' => $quote,
            'settings' => $settings,
            'extraRate' => $pricing->extraChairRate($first),
            'allowChairs' => false,
            'maxChairs' => 0,
            'stays' => [],
            'discountIncludesAddons' => (int) ($settings->discount_includes_addons ?? 0) === 1,
            'countries' => $this->bookingCountries(),
            'drinkGroups' => app(\App\Services\Coth\CothDrinkCatalog::class)->groups(),
            'planMode' => true,
            'planLines' => $js,
            'phoneStep' => $step === 'phone',
            'checkoutStep' => $step,
            'drinkDate' => $drinkDate,
            'drinkIndex' => $drinkIndex,
            'drinkCount' => count($clean),
            'drinkNextLabel' => $nextDrink !== '' ? 'Next: '.Carbon::parse($nextDrink)->format('j F') : 'Next',
            'savedDrinks' => $savedDrinks,
            'pendingPhone' => $pendingPhone,
            'pendingName' => (string) $request->session()->get('coth.pending_name', ''),
            'pendingDial' => (string) $request->session()->get('coth.pending_dial', '237'),
            'pendingLocal' => (string) $request->session()->get('coth.pending_local', ''),
        ]);
    }

    public function saveDrinks(Request $request)
    {
        $stored = $request->session()->get('coth.plan', []);
        $dates = (isset($stored['dates']) && is_array($stored['dates'])) ? array_values($stored['dates']) : [];
        $date = (string) $request->query('date');
        if (! count($dates) || ! in_array($date, $dates, true)) {
            return redirect()->route('coth.book', ['plan' => 1]);
        }
        $posted = $request->query('drinks', []);
        $raw = [];
        if (is_array($posted) && isset($posted[$date]) && is_array($posted[$date])) {
            $raw = $posted[$date];
        }
        $picked = app(\App\Services\Coth\CothDrinkCatalog::class)->codes($raw);
        $drinks = (isset($stored['drinks']) && is_array($stored['drinks'])) ? $stored['drinks'] : [];
        $drinks[$date] = $picked;
        $stored['drinks'] = $drinks;
        $request->session()->put('coth.plan', $stored);
        $index = array_search($date, $dates, true);
        $next = ($index !== false && $index + 1 < count($dates)) ? $dates[$index + 1] : '';
        if ($next !== '') {
            return redirect()->route('coth.book', ['plan' => 1, 'day' => $next]);
        }

        return redirect()->route('coth.book', ['plan' => 1, 'step' => 'review']);
    }

    /**
     * Resolve a WhatsApp number. Any country code is accepted. Campay's
     * holder_info endpoint only knows CEMAC numbers (237, 236, 240, 241,
     * 242, 243) so a lookup for a different country simply returns an
     * empty name and the person types it manually.
     *
     * Accepts either a prebuilt E.164 string in `phone`, or a `dial_code`
     * + `local` pair. Returns the digits-only normalized number.
     */
    public function resolvePhone(Request $request)
    {
        $data = $request->validate([
            'phone' => 'nullable|string|max:32',
            'dial_code' => 'nullable|string|max:8',
            'local' => 'nullable|string|max:32',
        ]);
        $dial = preg_replace('/\D/', '', (string) ($data['dial_code'] ?? ''));
        $local = preg_replace('/\D/', '', (string) ($data['local'] ?? ''));
        if ($dial !== '' && $local !== '') {
            try {
                $digits = preg_replace('/\D/', '', \App\Support\WhatsAppPhone::combine($dial, $local));
            } catch (\Throwable $e) {
                $digits = '';
            }
        } else {
            $raw = (string) ($data['phone'] ?? '');
            $digits = preg_replace('/\D/', '', $raw);
        }
        if (strlen($digits) < 10) {
            return response()->json(['message' => 'Enter a valid WhatsApp number with country code.'], 422);
        }
        // If no explicit dial code and the input looks like a Cameroon local
        // number (8-10 digits that don't start with 237), fall back to the
        // historical sanitizer so legacy clients keep working.
        if (empty($data['dial_code']) && strlen($digits) <= 10 && substr($digits, 0, 3) !== '237') {
            try {
                $digits = \App\Support\WhatsAppPhone::sanitizeForStorage($raw);
            } catch (\Throwable $e) {
                // keep digits as-is
            }
        }
        if ($digits === '' || strlen($digits) < 10) {
            return response()->json(['message' => 'Enter a valid WhatsApp number with country code.'], 422);
        }
        $display = '+'.$digits;
        $name = '';
        $source = '';
        try {
            $resolved = app(\App\Services\Coth\CothHolderLookup::class)->name($digits);
            if ($resolved !== '') {
                $name = $resolved;
                $source = 'campay';
            }
        } catch (\Throwable $e) {
            \Log::warning('coth resolve: '.$e->getMessage());
        }
        if ($name === '' && substr($digits, 0, 3) === '237' && \Illuminate\Support\Facades\Schema::hasTable('customers')) {
            try {
                $tail = substr($digits, -9);
                $customer = \App\Customer::whereIn('phone_number', [$digits, '237'.$tail, $tail])->first();
                if ($customer && trim((string) $customer->name) !== '') {
                    $name = trim((string) $customer->name);
                    $source = 'customer';
                }
            } catch (\Throwable $e) {
                \Log::warning('coth customer name: '.$e->getMessage());
            }
        }

        return response()->json([
            'phone' => $digits,
            'display_phone' => $display,
            'name' => $name,
            'source' => $source,
        ]);
    }

    public function sendPhoneCode(Request $request, BeyondAuthService $auth)
    {
        $digits = $this->bookingDigits($request);
        if ($digits === null) {
            return response()->json(['message' => 'Enter a valid WhatsApp number with country code.'], 422);
        }
        $request->session()->forget(['coth.verified_phone', 'coth.verified_until']);
        $request->session()->put('coth.pending_phone', $digits);
        $request->session()->put('coth.pending_dial', preg_replace('/\D/', '', (string) $request->input('dial_code')));
        $request->session()->put('coth.pending_local', preg_replace('/\D/', '', (string) $request->input('local')));
        $holder = trim((string) $request->input('holder_name', ''));
        if ($holder !== '') {
            $request->session()->put('coth.pending_name', substr($holder, 0, 191));
        }
        if ($this->whatsappSenderDown()) {
            return $this->acceptPhoneWithoutCode($request, $digits);
        }
        try {
            $otp = $auth->createOtp($digits, 'coth_reservation', 10);
            $sent = app(BeyondWasenderService::class)->sendOtp($digits, $otp['code'], 'reservation', 10);
            if (is_array($sent) && empty($sent['success']) && empty($sent['skipped'])) {
                $error = isset($sent['error']) ? (string) $sent['error'] : '';
                \Log::warning('coth phone code: '.($error !== '' ? $error : 'not sent'));
                if ($this->senderFailureIsOffline($error)) {
                    return $this->acceptPhoneWithoutCode($request, $digits);
                }
                $message = 'The code could not be sent. Check the number and try again.';
                if (stripos($error, 'already sent') !== false || stripos($error, 'wait') !== false) {
                    $message = 'A code was already sent to +'.$digits.'. Wait a moment, then tap Next again.';
                }

                return response()->json(['message' => $message], 422);
            }
        } catch (\Throwable $e) {
            \Log::warning('coth phone code: '.$e->getMessage());
            if ($this->senderFailureIsOffline($e->getMessage())) {
                return $this->acceptPhoneWithoutCode($request, $digits);
            }

            return response()->json(['message' => 'The code could not be sent. Check the number and try again.'], 422);
        }

        $request->session()->forget('coth.phone_unverified');

        return response()->json(['sent' => true, 'phone' => $digits]);
    }

    /**
     * The hotel WhatsApp line is logged out, so a code cannot be delivered.
     * Keep the number the guest typed and let the booking continue.
     */
    protected function acceptPhoneWithoutCode(Request $request, $digits)
    {
        \Log::warning('coth phone code skipped: WhatsApp session is not connected');
        $request->session()->put('coth.verified_phone', $digits);
        $request->session()->put('coth.verified_until', time() + (20 * 60));
        $request->session()->put('coth.phone_unverified', 1);
        $request->session()->flash('message', 'WhatsApp could not send a code just now. Continue with this number.');

        return response()->json(['sent' => false, 'proceed' => true, 'phone' => $digits]);
    }

    protected function whatsappSenderDown()
    {
        try {
            $status = app(\App\Services\WhatsApp\WhatsAppSessionStatusService::class)->status(true);
        } catch (\Throwable $e) {
            return false;
        }
        if (! empty($status['connected'])) {
            return false;
        }
        $state = strtolower((string) (isset($status['status']) ? $status['status'] : ''));

        return in_array($state, ['logged_out', 'disconnected', 'expired', 'not_connected'], true);
    }

    protected function senderFailureIsOffline($error)
    {
        $error = strtolower((string) $error);

        return strpos($error, 'not connected') !== false
            || strpos($error, 'logged out') !== false
            || strpos($error, 'logged_out') !== false
            || strpos($error, 'please connect your session') !== false;
    }

    public function checkPhoneCode(Request $request, BeyondAuthService $auth)
    {
        $data = $request->validate([
            'phone' => 'required|string|max:32',
            'otp' => 'required|digits:6',
        ]);
        $digits = preg_replace('/\D/', '', $data['phone']);
        $result = $auth->verifyOtp($digits, $data['otp'], 'coth_reservation');
        if (empty($result['success'])) {
            return response()->json([
                'message' => isset($result['error']) ? $result['error'] : 'That code is not valid.',
            ], 422);
        }
        $request->session()->put('coth.verified_phone', $digits);
        $request->session()->put('coth.verified_until', time() + (20 * 60));
        $request->session()->forget('coth.phone_unverified');

        return response()->json(['verified' => true, 'phone' => $digits]);
    }

    protected function bookingDigits(Request $request)
    {
        $data = $request->validate([
            'dial_code' => 'required|string|max:8',
            'local' => 'required|string|max:32',
        ]);
        try {
            $combined = \App\Support\WhatsAppPhone::combine($data['dial_code'], $data['local']);
        } catch (\Throwable $e) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $combined);
        if ($digits === '' || strlen($digits) < 10) {
            return null;
        }

        return $digits;
    }

    /**
     * Keep the country the guest picked. A Cameroon 237 stuck in front of
     * another country's number is removed; the selected code is not replaced.
     */
    protected function nationalFromDial($dial, $local)
    {
        $dial = preg_replace('/\D/', '', (string) $dial);
        $local = preg_replace('/\D/', '', (string) $local);
        if ($dial !== '' && $local !== '' && strpos($local, $dial) === 0 && strlen($local) > strlen($dial) + 6) {
            $local = substr($local, strlen($dial));
        }
        if ($dial !== '237' && strpos($local, '237') === 0 && strlen($local) >= 11) {
            $rest = substr($local, 3);
            if (strlen($rest) >= 7 && strlen($rest) <= 12) {
                $local = $rest;
            }
        }
        if ($local !== '' && isset($local[0]) && $local[0] === '0') {
            $local = substr($local, 1);
        }

        return array($dial, $local);
    }

    protected function bookingCountries()
    {
        $flags = [
            '237' => '🇨🇲', '250' => '🇷🇼', '256' => '🇺🇬', '254' => '🇰🇪', '255' => '🇹🇿',
            '243' => '🇨🇩', '242' => '🇨🇬', '235' => '🇹🇩', '236' => '🇨🇫', '241' => '🇬🇦',
            '234' => '🇳🇬', '233' => '🇬🇭', '225' => '🇨🇮', '221' => '🇸🇳', '212' => '🇲🇦',
            '213' => '🇩🇿', '216' => '🇹🇳', '20' => '🇪🇬', '27' => '🇿🇦', '251' => '🇪🇹',
            '249' => '🇸🇩', '211' => '🇸🇸', '1' => '🇺🇸', '44' => '🇬🇧', '33' => '🇫🇷',
            '49' => '🇩🇪', '32' => '🇧🇪', '31' => '🇳🇱', '41' => '🇨🇭', '39' => '🇮🇹',
            '34' => '🇪🇸', '351' => '🇵🇹', '91' => '🇮🇳', '86' => '🇨🇳', '81' => '🇯🇵',
            '82' => '🇰🇷', '61' => '🇦🇺', '64' => '🇳🇿', '55' => '🇧🇷', '52' => '🇲🇽',
            '971' => '🇦🇪', '966' => '🇸🇦', '974' => '🇶🇦', '965' => '🇰🇼', '973' => '🇧🇭',
            '968' => '🇴🇲', '90' => '🇹🇷', '7' => '🇷🇺', '380' => '🇺🇦', '48' => '🇵🇱',
            '46' => '🇸🇪', '47' => '🇳🇴', '45' => '🇩🇰', '358' => '🇫🇮', '353' => '🇮🇪',
            '43' => '🇦🇹', '36' => '🇭🇺', '420' => '🇨🇿', '40' => '🇷🇴', '30' => '🇬🇷',
            '972' => '🇮🇱', '92' => '🇵🇰', '880' => '🇧🇩', '63' => '🇵🇭', '62' => '🇮🇩',
            '60' => '🇲🇾', '65' => '🇸🇬', '66' => '🇹🇭', '84' => '🇻🇳', '852' => '🇭🇰',
            '886' => '🇹🇼', '54' => '🇦🇷', '56' => '🇨🇱', '57' => '🇨🇴', '58' => '🇻🇪',
            '51' => '🇵🇪', '593' => '🇪🇨', '240' => '🇬🇶',
        ];
        $rows = [];
        foreach (\App\Support\CountryDialCodes::all() as $code => $label) {
            $dial = ltrim((string) $code, '+');
            $name = trim((string) preg_replace('/\s*\(\+\d+\)\s*$/', '', (string) $label));
            if ($dial === '1') {
                $name = 'USA';
            }
            $rows[] = [
                'dial' => $dial,
                'name' => $name,
                'flag' => isset($flags[$dial]) ? $flags[$dial] : '',
            ];
        }
        $priority = array('237' => 0, '1' => 1, '27' => 2);
        usort($rows, function ($a, $b) use ($priority) {
            $pa = isset($priority[$a['dial']]) ? $priority[$a['dial']] : 100;
            $pb = isset($priority[$b['dial']]) ? $priority[$b['dial']] : 100;
            if ($pa !== $pb) {
                return $pa - $pb;
            }

            return strcasecmp($a['name'], $b['name']);
        });

        return $rows;
    }

    public function hold(Request $request, CothReservationService $reservations)
    {
        if ($request->input('booking_plan') === '1') {
            return $this->holdSavedPlan($request, $reservations);
        }
        $data = $request->validate([
            'table_id' => 'required|integer',
            'event_date' => 'required|date',
            'nights' => 'nullable|integer|min:1|max:8',
            'name' => 'required|string|max:191',
            'phone' => 'required|string|max:32',
            'email' => 'nullable|email|max:191',
            'pay_choice' => 'required|in:deposit,custom',
            'custom_amount' => 'nullable|integer|min:0',
            'extra_chairs' => 'nullable|integer|min:0|max:50',
            'terms' => 'accepted',
            'drinks' => 'nullable|array|max:20',
            'drinks.*' => 'string|max:40',
        ]);
        $table = CothTable::where('id', $data['table_id'])->where('is_active', 1)->first();
        if (! $table) {
            return back()->with('not_permitted', 'Choose an available table.');
        }
        $phoneDigits = preg_replace('/\D/', '', (string) $data['phone']);
        $verified = (string) $request->session()->get('coth.verified_phone');
        $verifiedUntil = (int) $request->session()->get('coth.verified_until');
        if ($verified === '' || $verified !== $phoneDigits || $verifiedUntil < time()) {
            return back()->withInput()->with('not_permitted', 'Enter the WhatsApp code for this number before the booking can continue.');
        }
        try {
            $reservation = $reservations->hold($table, $data['event_date'], $data);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('not_permitted', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->withInput()->with('not_permitted', 'Enter a valid WhatsApp number.');
        }
        $reservation->phone_verified_at = now();
        $reservation->save();
        $request->session()->forget(['coth.verified_phone', 'coth.verified_until']);
        if ($reservation->pay_choice === 'later') {
            try {
                $reservations->confirmPayLater($reservation);
            } catch (\InvalidArgumentException $e) {
                return redirect()->route('coth.payment', $reservation->public_token)->with('not_permitted', $e->getMessage());
            }

            return redirect()->route('coth.show', $reservation->public_token)
                ->with('message', 'Your table is reserved. The full amount is still due.');
        }

        return redirect()->route('coth.payment', $reservation->public_token);
    }

    protected function holdSavedPlan(Request $request, CothReservationService $reservations)
    {
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'required|string|max:32',
            'email' => 'nullable|email|max:191',
            'pay_choice' => 'required|in:deposit,custom',
            'custom_amount' => 'nullable|integer|min:0',
            'terms' => 'accepted',
            'chairs' => 'nullable|array',
            'chairs.*' => 'nullable|integer|min:0|max:50',
            'drinks' => 'nullable|array',
            'drinks.*' => 'nullable|array|max:20',
            'drinks.*.*' => 'string|max:40',
        ]);
        $phoneDigits = preg_replace('/\D/', '', (string) $data['phone']);
        $verified = (string) $request->session()->get('coth.verified_phone');
        $verifiedUntil = (int) $request->session()->get('coth.verified_until');
        if ($verified === '' || $verified !== $phoneDigits || $verifiedUntil < time()) {
            return back()->withInput()->with('not_permitted', 'Enter the WhatsApp code for this number before the booking can continue.');
        }
        $stored = $request->session()->get('coth.plan', []);
        $dates = isset($stored['dates']) && is_array($stored['dates']) ? $stored['dates'] : [];
        $picks = isset($stored['tables']) && is_array($stored['tables']) ? $stored['tables'] : [];
        $extras = isset($stored['extra']) && is_array($stored['extra']) ? $stored['extra'] : [];
        $postedChairs = isset($data['chairs']) && is_array($data['chairs']) ? $data['chairs'] : [];
        if ((! isset($data['drinks']) || ! is_array($data['drinks']) || ! count($data['drinks'])) && isset($stored['drinks']) && is_array($stored['drinks'])) {
            $data['drinks'] = $stored['drinks'];
        }
        $lines = [];
        foreach ($dates as $date) {
            $code = isset($picks[$date]) ? $picks[$date] : null;
            $table = $code ? CothTable::where('code', $code)->where('is_active', 1)->first() : null;
            if (! $table) {
                return back()->withInput()->with('not_permitted', 'Choose how many people are coming on every selected day.');
            }
            $lines[] = [
                'table' => $table,
                'date' => $date,
                'chairs' => max(0, (int) (isset($postedChairs[$date]) ? $postedChairs[$date] : 0)),
            ];
            if (! empty($extras[$date])) {
                $second = CothTable::where('code', $extras[$date])->where('is_active', 1)->first();
                if ($second && $second->id !== $table->id) {
                    $lines[] = ['table' => $second, 'date' => $date, 'chairs' => 0];
                }
            }
        }
        try {
            $reservation = $reservations->holdPlan($lines, $data);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('not_permitted', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->withInput()->with('not_permitted', 'Enter a valid WhatsApp number.');
        }
        $request->session()->forget('coth.plan');
        $reservation->phone_verified_at = now();
        $reservation->save();
        $request->session()->forget(['coth.verified_phone', 'coth.verified_until']);
        if ($reservation->pay_choice === 'later') {
            try {
                $reservations->confirmPayLater($reservation);
            } catch (\InvalidArgumentException $e) {
                return redirect()->route('coth.payment', $reservation->public_token)->with('not_permitted', $e->getMessage());
            }

            return redirect()->route('coth.show', $reservation->public_token)
                ->with('message', 'Your tables are reserved. The full amount is still due.');
        }

        return redirect()->route('coth.payment', $reservation->public_token);
    }

    /**
     * Back-compat router: send old /checkout links to the correct stage.
     */
    public function checkout($token, CothReservationService $reservations)
    {
        $reservations->releaseExpired();
        $reservation = CothReservation::where('public_token', $token)->firstOrFail();
        if ($reservation->status === 'confirmed') {
            return redirect()->route('coth.show', $token);
        }
        if ($reservation->status !== 'held') {
            return redirect()->route('coth.index')->with('not_permitted', 'This hold is '.$reservation->status.'. Choose another table.');
        }
        if (! $reservation->phone_verified_at) {
            return redirect()->route('coth.verify', $token);
        }

        return redirect()->route('coth.payment', $token);
    }

    public function verify($token, CothReservationService $reservations)
    {
        $reservations->releaseExpired();
        $reservation = CothReservation::where('public_token', $token)->firstOrFail();
        $reservation->load('table.section');
        if ($reservation->status === 'confirmed') {
            return redirect()->route('coth.show', $token);
        }
        if ($reservation->status !== 'held') {
            return redirect()->route('coth.index')->with('not_permitted', 'This hold is '.$reservation->status.'. Choose another table.');
        }
        if ($reservation->hold_expires_at && $reservation->hold_expires_at->isPast()) {
            return redirect()->route('coth.index')->with('not_permitted', 'This hold has expired. Choose the table again.');
        }
        if ($reservation->phone_verified_at) {
            return redirect()->route('coth.payment', $token);
        }

        return view('beyond.coth.verify', ['reservation' => $reservation]);
    }

    public function payment($token, CothReservationService $reservations, CothPaymentService $payments)
    {
        $reservations->releaseExpired();
        $reservation = CothReservation::where('public_token', $token)->firstOrFail();
        $reservation->load('table.section');
        if ($reservation->status === 'confirmed') {
            return redirect()->route('coth.invoice', $token);
        }
        if ($reservation->status !== 'held') {
            return redirect()->route('coth.index')->with('not_permitted', 'This hold is '.$reservation->status.'. Choose another table.');
        }
        if ($reservation->hold_expires_at && $reservation->hold_expires_at->isPast()) {
            return redirect()->route('coth.index')->with('not_permitted', 'This hold has expired. Choose the table again.');
        }
        if (! $reservation->phone_verified_at) {
            return redirect()->route('coth.verify', $token);
        }

        return view('beyond.coth.payment', [
            'reservation' => $reservation,
            'momo' => $payments->momoConfigured(),
            'card' => $payments->cardConfigured(),
        ]);
    }

    public function verifyOtp(Request $request, $token, BeyondAuthService $auth)
    {
        $reservation = CothReservation::where('public_token', $token)->where('status', 'held')->firstOrFail();
        $request->validate(['otp' => 'required|digits:6']);
        $result = $auth->verifyOtp($reservation->phone, $request->input('otp'), 'coth_reservation');
        if (empty($result['success'])) {
            return back()->with('not_permitted', isset($result['error']) ? $result['error'] : 'That code is not valid.');
        }
        $reservation->phone_verified_at = now();
        $reservation->save();

        return redirect()->route('coth.payment', $token);
    }

    public function resendOtp($token)
    {
        $reservation = CothReservation::where('public_token', $token)->where('status', 'held')->firstOrFail();
        $this->dispatchReservationOtp($reservation);

        return back()->with('message', 'A new code was sent.');
    }

    public function pay(Request $request, $token, CothPaymentService $payments)
    {
        $reservation = CothReservation::where('public_token', $token)->where('status', 'held')->firstOrFail();
        if (! $reservation->phone_verified_at) {
            return back()->with('not_permitted', 'Verify the phone number first.');
        }
        if ($reservation->hold_expires_at && $reservation->hold_expires_at->isPast()) {
            return back()->with('not_permitted', 'This hold has expired. Choose the table again.');
        }
        $method = (string) $request->input('method');
        if ($method === 'later') {
            return back()->with('not_permitted', 'A deposit is required to keep this table.');
        }
        $method = $method === 'card' ? 'card' : 'momo';
        if ($method === 'card' && ! $payments->cardConfigured()) {
            return back()->with('not_permitted', 'Visa is not available right now.');
        }
        try {
            $link = $payments->start($reservation, $method, $request->input('momo_phone'));
        } catch (\Throwable $e) {
            return back()->with('not_permitted', $e->getMessage());
        }
        $reservation->payment_status = 'pending';
        $reservation->pay_method = $method;
        $reservation->save();

        return redirect()->away($link);
    }

    public function campayReturn(Request $request, CothPaymentService $payments, CothReservationService $reservations)
    {
        $reservation = $payments->handleCampay($request, $reservations);
        if (! $reservation) {
            return redirect()->route('coth.index')->with('not_permitted', 'Payment could not be matched to a reservation.');
        }
        if ($reservation->status === 'confirmed') {
            return redirect()->route('coth.invoice', $reservation->public_token);
        }
        if ($reservation->status === 'held') {
            return redirect()->route('coth.payment', $reservation->public_token)
                ->with('not_permitted', 'Mobile Money has not confirmed this payment yet. The table is still held.');
        }

        return redirect()->route('coth.show', $reservation->public_token);
    }

    public function stripeReturn(Request $request, CothPaymentService $payments, CothReservationService $reservations)
    {
        $reservation = $payments->handleStripe($request->query('session_id'), $reservations);
        if (! $reservation) {
            return redirect()->route('coth.index')->with('not_permitted', 'Card payment could not be confirmed.');
        }
        if ($reservation->status === 'confirmed') {
            return redirect()->route('coth.invoice', $reservation->public_token);
        }

        return redirect()->route('coth.show', $reservation->public_token);
    }

    public function show($token)
    {
        $reservation = CothReservation::where('public_token', $token)->firstOrFail();
        $reservation->load('table.section', 'sale');
        $paid = $reservation->status === 'confirmed' && (int) $reservation->amount_paid > 0;
        $arrivalQr = $paid ? \App\Support\QrPng::dataUri($reservation->arriveUrl()) : null;

        return view('beyond.coth.show', [
            'reservation' => $reservation,
            'qr' => $arrivalQr,
            'verifyUrl' => $paid ? $reservation->arriveUrl() : null,
        ]);
    }

    public function invoice($token)
    {
        $reservation = CothReservation::where('public_token', $token)->firstOrFail();
        if ($reservation->status !== 'confirmed') {
            abort(404);
        }
        $reservation->load('table.section');
        $general_setting = \App\GeneralSetting::query()->orderByDesc('id')->first();

        return view('beyond.coth.invoice', [
            'reservation' => $reservation,
            'general_setting' => $general_setting,
            'lh' => \App\Support\Letterhead::viewVars(),
        ]);
    }

    public function arrive($token)
    {
        $reservation = CothReservation::where('public_token', $token)->firstOrFail();
        $reservation->load('table.section');
        if ($reservation->status !== 'confirmed' || (int) $reservation->amount_paid < 1) {
            abort(404);
        }

        return view('beyond.coth.arrive', ['reservation' => $reservation]);
    }

    protected function dispatchReservationOtp(CothReservation $reservation)
    {
        try {
            $auth = app(BeyondAuthService::class);
            $otp = $auth->createOtp($reservation->phone, 'coth_reservation');
            app(BeyondWasenderService::class)->sendOtp($reservation->phone, $otp['code'], 'reservation');
        } catch (\Throwable $e) {
            \Log::warning('coth otp: '.$e->getMessage());
        }
    }

    /**
     * One real table from this section, used as the experience-card photo.
     * Each section leads with its largest curved couch.
     */
    protected function sectionCover(CothSection $section, CothVisualLibrary $visuals)
    {
        $tables = CothTable::where('coth_section_id', $section->id)->where('is_active', 1)->get();
        $prefer = 'couch';
        $match = $tables->filter(function ($table) use ($prefer) {
            return (string) $table->seating_style === $prefer;
        });
        if ($match->isEmpty()) {
            $match = $tables;
        }
        $sample = $match->sortByDesc(function ($table) {
            return ((int) $table->capacity * 1000) - (int) $table->id;
        })->first();

        return $sample ? $visuals->assetFor($sample) : null;
    }

    protected function selectedDates(Request $request, CothCatalog $catalog)
    {
        $raw = (string) $request->query('dates', '');
        $parts = preg_split('/\s*,\s*/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        $open = $catalog->eventDates();
        $dates = [];
        foreach ($parts as $date) {
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }
            if (in_array($date, $open, true) && ! in_array($date, $dates, true)) {
                $dates[] = $date;
            }
        }
        sort($dates);
        if (count($dates) > 8) {
            $dates = array_slice($dates, 0, 8);
        }

        return $dates;
    }

    protected function nightTitles()
    {
        return [
            '2026-12-24' => 'Locked in',
            '2026-12-25' => 'Get detty',
            '2026-12-26' => 'Old school takeover',
            '2026-12-27' => 'Roots & Rythms Cultural night',
            '2026-12-30' => 'Countdown',
            '2026-12-31' => 'All white party',
            '2027-01-01' => 'Karaoke night',
            '2027-01-02' => 'Finale',
        ];
    }

    protected function phase($event, $settings)
    {
        $tz = $settings->timezone ?: 'Africa/Douala';
        $start = $event && $event->event_start_at
            ? $event->event_start_at->copy()->timezone($tz)
            : Carbon::parse('2026-12-24 13:00:00', $tz);
        $end = $event && $event->event_end_at
            ? $event->event_end_at->copy()->timezone($tz)
            : Carbon::parse('2027-01-02 23:59:00', $tz);
        $now = Carbon::now($tz);
        if ($now->gte($start) && $now->lte($end)) {
            return ['label' => 'Event in progress.', 'countdown' => null];
        }
        if ($now->gt($end)) {
            return ['label' => 'This event has ended.', 'countdown' => null];
        }

        return ['label' => 'Starts '.$start->format('j F Y').' · '.$start->format('g:i A'), 'countdown' => $start->toIso8601String()];
    }
}
