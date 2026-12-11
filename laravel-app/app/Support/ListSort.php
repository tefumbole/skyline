<?php

namespace App\Support;

class ListSort
{
    /**
     * DataTables column index to a whitelisted SQL expression, plus asc or desc.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  array<int, string>  $map
     * @return array{0:string,1:string}
     */
    public static function pair($request, array $map, $fallback)
    {
        $index = (int) $request->input('order.0.column');
        $dir = strtolower((string) $request->input('order.0.dir')) === 'asc' ? 'asc' : 'desc';
        $expr = isset($map[$index]) ? $map[$index] : $fallback;

        return array($expr, $dir);
    }
}
