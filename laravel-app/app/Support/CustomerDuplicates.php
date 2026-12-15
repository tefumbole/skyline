<?php

namespace App\Support;

use App\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerDuplicates
{
    public static function billKey($customer)
    {
        if (! $customer) {
            return '';
        }
        $name = trim((string) $customer->name);
        if ($name === '' || strcasecmp($name, 'Walk-in') === 0 || strcasecmp($name, 'WALKIN') === 0) {
            return '';
        }
        $digits = preg_replace('/\D/', '', (string) $customer->phone_number);
        if (strlen($digits) >= 9) {
            return 'p:'.substr($digits, -9);
        }
        $key = self::nameKey($name);

        return $key === '' ? '' : 'n:'.$key;
    }

    public static function idsForBill($customer)
    {
        if (! $customer) {
            return [];
        }
        $key = self::billKey($customer);
        if ($key === '') {
            return [(int) $customer->id];
        }
        if (strpos($key, 'p:') === 0) {
            $tail = substr($key, 2);
            $ids = [];
            foreach (Customer::query()->where('phone_number', 'like', '%'.$tail)->get(['id', 'phone_number']) as $row) {
                $digits = preg_replace('/\D/', '', (string) $row->phone_number);
                if (strlen($digits) >= 9 && substr($digits, -9) === $tail) {
                    $ids[] = (int) $row->id;
                }
            }

            return $ids ? array_values(array_unique($ids)) : [(int) $customer->id];
        }
        $wanted = substr($key, 2);
        $ids = [];
        foreach (Customer::query()->get(['id', 'name']) as $row) {
            if (self::nameKey($row->name) === $wanted) {
                $ids[] = (int) $row->id;
            }
        }

        return $ids ? array_values(array_unique($ids)) : [(int) $customer->id];
    }

    public static function openSales($customer)
    {
        $ids = self::idsForBill($customer);
        if (! $ids) {
            return collect();
        }

        return \App\Sale::with('customer')
            ->whereIn('customer_id', $ids)
            ->where('payment_status', '!=', 4)
            ->whereRaw('COALESCE(grand_total, 0) - COALESCE(paid_amount, 0) > 0.009')
            ->orderBy('id')
            ->get();
    }

    public static function nameKey($name)
    {
        $name = trim((string) $name);
        $name = preg_replace('/\s+/', ' ', $name);
        if ($name === '') {
            return '';
        }

        return function_exists('mb_strtoupper') ? mb_strtoupper($name, 'UTF-8') : strtoupper($name);
    }

    public static function findActiveByName($name, $ignoreId = null)
    {
        $key = self::nameKey($name);
        if ($key === '') {
            return null;
        }
        $query = Customer::query()->whereRaw('COALESCE(is_active, 0) = 1');
        if ($ignoreId) {
            $query->where('id', '!=', (int) $ignoreId);
        }
        foreach ($query->get(['id', 'name']) as $row) {
            if (self::nameKey($row->name) === $key) {
                return Customer::find($row->id);
            }
        }

        return null;
    }

    public static function findForOrder($name, $phone)
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        $tail = strlen($digits) >= 9 ? substr($digits, -9) : '';
        if ($tail !== '') {
            $match = DB::table('customers')
                ->whereRaw('COALESCE(is_active, 0) = 1')
                ->where(function ($query) use ($phone, $tail) {
                    $query->where('phone_number', $phone)->orWhere('phone_number', 'like', '%'.$tail);
                })
                ->orderBy('id')
                ->first();
            if ($match) {
                return Customer::find($match->id);
            }
        }

        return self::findActiveByName($name);
    }

    public static function merge()
    {
        $rows = DB::table('customers')->get(['id', 'name', 'deposit', 'expense', 'points', 'is_active']);
        $groups = [];
        foreach ($rows as $row) {
            $key = self::nameKey($row->name);
            if ($key === '') {
                continue;
            }
            if (! isset($groups[$key])) {
                $groups[$key] = [];
            }
            $groups[$key][] = $row;
        }
        $columns = self::referenceColumns();
        $groupCount = 0;
        $removed = 0;
        foreach ($groups as $members) {
            if (count($members) < 2) {
                continue;
            }
            $ids = [];
            foreach ($members as $member) {
                $ids[] = (int) $member->id;
            }
            $sales = [];
            if (Schema::hasTable('sales')) {
                $counts = DB::table('sales')->select('customer_id', DB::raw('COUNT(*) as c'))
                    ->whereIn('customer_id', $ids)
                    ->groupBy('customer_id')
                    ->get();
                foreach ($counts as $count) {
                    $sales[(int) $count->customer_id] = (int) $count->c;
                }
            }
            usort($members, function ($left, $right) use ($sales) {
                $leftActive = (int) $left->is_active === 1 ? 1 : 0;
                $rightActive = (int) $right->is_active === 1 ? 1 : 0;
                if ($leftActive !== $rightActive) {
                    return $rightActive - $leftActive;
                }
                $leftSales = isset($sales[(int) $left->id]) ? $sales[(int) $left->id] : 0;
                $rightSales = isset($sales[(int) $right->id]) ? $sales[(int) $right->id] : 0;
                if ($leftSales !== $rightSales) {
                    return $rightSales - $leftSales;
                }
                if ((float) $left->deposit !== (float) $right->deposit) {
                    return (float) $right->deposit > (float) $left->deposit ? 1 : -1;
                }

                return (int) $left->id - (int) $right->id;
            });
            $keeper = $members[0];
            $drop = array_slice($members, 1);
            try {
                $gone = self::mergeGroup($keeper, $drop, $columns);
            } catch (\Throwable $e) {
                $dropIds = [];
                foreach ($drop as $row) {
                    $dropIds[] = (int) $row->id;
                }
                DB::table('customers')->whereIn('id', $dropIds)->update(['is_active' => 0]);
                $gone = count($dropIds);
                \Log::warning('Customer duplicate merge kept the sales on the original record: '.$e->getMessage());
            }
            if ($gone > 0) {
                $groupCount++;
                $removed += $gone;
            }
        }

        return ['groups' => $groupCount, 'removed' => $removed];
    }

    protected static function mergeGroup($keeper, array $drop, array $columns)
    {
        $dropIds = [];
        $deposit = (float) $keeper->deposit;
        $expense = (float) $keeper->expense;
        $points = (float) $keeper->points;
        foreach ($drop as $row) {
            $dropIds[] = (int) $row->id;
            $deposit += (float) $row->deposit;
            $expense += (float) $row->expense;
            $points += (float) $row->points;
        }
        if (! $dropIds) {
            return 0;
        }

        return DB::transaction(function () use ($keeper, $dropIds, $columns, $deposit, $expense, $points) {
            foreach ($columns as $ref) {
                if ($ref['list']) {
                    self::rewriteList($ref['table'], $ref['column'], $dropIds, (int) $keeper->id);
                    continue;
                }
                DB::table($ref['table'])->whereIn($ref['column'], $dropIds)->update([
                    $ref['column'] => (int) $keeper->id,
                ]);
            }
            DB::table('customers')->where('id', $keeper->id)->update([
                'deposit' => $deposit,
                'expense' => $expense,
                'points' => $points,
                'is_active' => 1,
            ]);
            $deleted = DB::table('customers')->whereIn('id', $dropIds)->delete();
            if ($deleted < count($dropIds)) {
                DB::table('customers')->whereIn('id', $dropIds)->update(['is_active' => 0]);
            }

            return count($dropIds);
        });
    }

    protected static function rewriteList($table, $column, array $dropIds, $keeperId)
    {
        $lines = DB::table($table)->where(function ($query) use ($column, $dropIds) {
            foreach ($dropIds as $id) {
                $query->orWhere($column, 'like', '%'.$id.'%');
            }
        })->get();
        foreach ($lines as $line) {
            if (! isset($line->id)) {
                continue;
            }
            $parts = preg_split('/\s*,\s*/', (string) $line->{$column});
            $next = [];
            foreach ($parts as $part) {
                $part = trim((string) $part);
                if ($part === '') {
                    continue;
                }
                if (in_array((int) $part, $dropIds, true)) {
                    $part = (string) $keeperId;
                }
                if (! in_array($part, $next, true)) {
                    $next[] = $part;
                }
            }
            DB::table($table)->where('id', $line->id)->update([
                $column => implode(',', $next),
            ]);
        }
    }

    protected static function referenceColumns()
    {
        $found = [];
        $tables = DB::select('SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND (COLUMN_NAME = ? OR COLUMN_NAME LIKE ? OR COLUMN_NAME LIKE ?)', [
            'customer_id',
            '%customer_id',
            '%customer_ids',
        ]);
        foreach ($tables as $table) {
            $name = (string) $table->TABLE_NAME;
            $column = (string) $table->COLUMN_NAME;
            if ($name === 'customers' || ! Schema::hasTable($name)) {
                continue;
            }
            $found[] = [
                'table' => $name,
                'column' => $column,
                'list' => substr($column, -4) === '_ids',
            ];
        }

        return $found;
    }
}
