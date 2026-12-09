<?php

namespace App\Http\Controllers;

use App\Booking;
use App\BookingProduct;
use App\Category;
use App\Support\BookingCategoryHelper;
use Illuminate\Http\Request;
use App\Product;
use App\ProductPurchase;
use App\Product_Sale;
use App\ProductQuotation;
use App\Sale;
use App\Purchase;
use App\Quotation;
use App\Transfer;
use App\Returns;
use App\ProductReturn;
use App\ReturnPurchase;
use App\ProductTransfer;
use App\PurchaseProductReturn;
use App\Payment;
use App\Warehouse;
use App\Product_Warehouse;
use App\Expense;
use App\Payroll;
use App\User;
use App\Customer;
use App\Supplier;
use App\Variant;
use App\ProductVariant;
use DB;
use Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class ReportController extends Controller
{
    public function productQuantityAlert()
    {
        if($this->allowsReport(['product-qty-alert', 'qty_alert'])){
            $lims_product_data = Product::select('name','code', 'image', 'qty', 'alert_quantity')->where('is_active', true)->whereColumn('alert_quantity', '>', 'qty')->get();
            return view('report.qty_alert_report', compact('lims_product_data'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function warehouseStock()
    {
        if($this->allowsReport(['warehouse-stock-report', 'warehouse_stock'])){
            $total_item = DB::table('product_warehouse')
                ->join('products', 'product_warehouse.product_id', '=', 'products.id')
                ->where([
                    ['products.is_active', true],
                    ['product_warehouse.qty', '>' , 0]
                ])->count();

            $total_qty = Product::where('is_active', true)->sum('qty');
            $total_price = DB::table('products')->where('is_active', true)->sum(DB::raw('price * qty'));
            $total_cost = DB::table('products')->where('is_active', true)->sum(DB::raw('cost * qty'));
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $warehouse_id = 0;
            return view('report.warehouse_stock', compact('total_item', 'total_qty', 'total_price', 'total_cost', 'lims_warehouse_list', 'warehouse_id'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function warehouseStockById(Request $request)
    {
        $data = $request->all();
        if($data['warehouse_id'] == 0)
            return redirect()->back();

        $total_item = DB::table('product_warehouse')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->where([
                ['products.is_active', true],
                ['product_warehouse.qty', '>' , 0],
                ['product_warehouse.warehouse_id', $data['warehouse_id']]
            ])->count();
        $total_qty = DB::table('product_warehouse')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->where([
                ['products.is_active', true],
                ['product_warehouse.warehouse_id', $data['warehouse_id']]
            ])->sum('product_warehouse.qty');
        $total_price = DB::table('product_warehouse')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->where([
                ['products.is_active', true],
                ['product_warehouse.warehouse_id', $data['warehouse_id']]
            ])->sum(DB::raw('products.price * product_warehouse.qty'));
        $total_cost = DB::table('product_warehouse')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->where([
                ['products.is_active', true],
                ['product_warehouse.warehouse_id', $data['warehouse_id']]
            ])->sum(DB::raw('products.cost * product_warehouse.qty'));
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $warehouse_id = $data['warehouse_id'];
        return view('report.warehouse_stock', compact('total_item', 'total_qty', 'total_price', 'total_cost', 'lims_warehouse_list', 'warehouse_id'));
    }

    public function dailySale($year, $month)
    {
        if($this->allowsReport(['daily-sale', 'daily_sale'])){
            $start = 1;
            $number_of_day = date('t', mktime(0, 0, 0, $month, 1, $year));
            while($start <= $number_of_day)
            {
                if($start < 10)
                    $date = $year.'-'.$month.'-0'.$start;
                else
                    $date = $year.'-'.$month.'-'.$start;
                $query1 = array(
                    'SUM(total_discount) AS total_discount',
                    'SUM(order_discount) AS order_discount',
                    'SUM(total_tax) AS total_tax',
                    'SUM(order_tax) AS order_tax',
                    'SUM(shipping_cost) AS shipping_cost',
                    'SUM(grand_total) AS grand_total'
                );
                $sale_data = Sale::whereDate('created_at', $date)->selectRaw(implode(',', $query1))->get();
                $total_discount[$start] = $sale_data[0]->total_discount;
                $order_discount[$start] = $sale_data[0]->order_discount;
                $total_tax[$start] = $sale_data[0]->total_tax;
                $order_tax[$start] = $sale_data[0]->order_tax;
                $shipping_cost[$start] = $sale_data[0]->shipping_cost;
                $grand_total[$start] = $sale_data[0]->grand_total;
                $start++;
            }
            $start_day = date('w', strtotime($year.'-'.$month.'-01')) + 1;
            $prev_year = date('Y', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
            $prev_month = date('m', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
            $next_year = date('Y', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
            $next_month = date('m', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $warehouse_id = 0;
            return view('report.daily_sale', compact('total_discount','order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'grand_total', 'start_day', 'year', 'month', 'number_of_day', 'prev_year', 'prev_month', 'next_year', 'next_month', 'lims_warehouse_list', 'warehouse_id'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function dailySaleByWarehouse(Request $request,$year,$month)
    {
        $data = $request->all();
        if($data['warehouse_id'] == 0)
            return redirect()->back();
        $start = 1;
        $number_of_day = date('t', mktime(0, 0, 0, $month, 1, $year));
        while($start <= $number_of_day)
        {
            if($start < 10)
                $date = $year.'-'.$month.'-0'.$start;
            else
                $date = $year.'-'.$month.'-'.$start;
            $query1 = array(
                'SUM(total_discount) AS total_discount',
                'SUM(order_discount) AS order_discount',
                'SUM(total_tax) AS total_tax',
                'SUM(order_tax) AS order_tax',
                'SUM(shipping_cost) AS shipping_cost',
                'SUM(grand_total) AS grand_total'
            );
            $sale_data = Sale::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', $date)->selectRaw(implode(',', $query1))->get();
            $total_discount[$start] = $sale_data[0]->total_discount;
            $order_discount[$start] = $sale_data[0]->order_discount;
            $total_tax[$start] = $sale_data[0]->total_tax;
            $order_tax[$start] = $sale_data[0]->order_tax;
            $shipping_cost[$start] = $sale_data[0]->shipping_cost;
            $grand_total[$start] = $sale_data[0]->grand_total;
            $start++;
        }
        $start_day = date('w', strtotime($year.'-'.$month.'-01')) + 1;
        $prev_year = date('Y', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
        $prev_month = date('m', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
        $next_year = date('Y', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
        $next_month = date('m', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $warehouse_id = $data['warehouse_id'];
        return view('report.daily_sale', compact('total_discount','order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'grand_total', 'start_day', 'year', 'month', 'number_of_day', 'prev_year', 'prev_month', 'next_year', 'next_month', 'lims_warehouse_list', 'warehouse_id'));

    }


    public function dailyBooking(Request $request, $year, $month)
    {
        $role = Role::find(Auth::user()->role_id);
        if ($role->hasPermissionTo('booking_report')) {
            return $this->renderBookingCalendar(
                $year,
                $month,
                (int) $request->input('warehouse_id', 0),
                $this->normalizeBookingCalendarProductIds($request->input('product_ids', []))
            );
        }

        return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function dailyBookingByWarehouse(Request $request, $year, $month)
    {
        return $this->renderBookingCalendar(
            $year,
            $month,
            (int) $request->input('warehouse_id', 0),
            $this->normalizeBookingCalendarProductIds($request->input('product_ids', []))
        );
    }

    protected function normalizeBookingCalendarProductIds($productIds)
    {
        if (!is_array($productIds)) {
            $productIds = $productIds === null || $productIds === '' ? [] : [$productIds];
        }

        return array_values(array_unique(array_filter(array_map('intval', $productIds))));
    }

    protected function renderBookingCalendar($year, $month, $warehouse_id = 0, array $product_ids = [])
    {
        $calendar = $this->buildBookingCalendarData($year, $month, $warehouse_id, $product_ids);
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $excludedCategoryIds = BookingCategoryHelper::calendarExcludedCategoryIds();
        // List every product that has ever been booked, plus all active products, so the
        // filter always includes items the user actually booked (regardless of product type).
        $bookedProductIds = BookingProduct::query()
            ->distinct()
            ->pluck('product_id')
            ->filter()
            ->all();
        $lims_product_list = Product::where(function ($query) use ($bookedProductIds, $excludedCategoryIds) {
                $query->where('is_active', true)
                    ->when(!empty($excludedCategoryIds), function ($q) use ($excludedCategoryIds) {
                        $q->whereNotIn('category_id', $excludedCategoryIds);
                    });
                if (!empty($bookedProductIds)) {
                    $query->orWhereIn('id', $bookedProductIds);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $filter_query = http_build_query(array_filter([
            'warehouse_id' => $warehouse_id > 0 ? $warehouse_id : null,
            'product_ids' => !empty($product_ids) ? $product_ids : null,
        ]));

        return view('booking.daily_booking', array_merge($calendar, [
            'lims_warehouse_list' => $lims_warehouse_list,
            'lims_product_list' => $lims_product_list,
            'warehouse_id' => $warehouse_id,
            'product_ids' => $product_ids,
            'filter_query' => $filter_query,
        ]));
    }

    protected function buildBookingCalendarData($year, $month, $warehouse_id = 0, array $product_ids = [])
    {
        $number_of_day = (int) date('t', mktime(0, 0, 0, (int) $month, 1, (int) $year));
        $calendar_days = [];
        $booking_details = [];

        for ($day = 1; $day <= $number_of_day; $day++) {
            $date = sprintf('%04d-%02d-%02d', $year, $month, $day);

            $query = BookingProduct::with(['booking.customer', 'product'])
                ->whereDate('start', '<=', $date)
                ->whereDate('end', '>=', $date);

            $excludedCategoryIds = BookingCategoryHelper::calendarExcludedCategoryIds();
            if (!empty($excludedCategoryIds)) {
                $query->whereHas('product', function ($productQuery) use ($excludedCategoryIds) {
                    $productQuery->whereNotIn('category_id', $excludedCategoryIds);
                });
            }

            if ($warehouse_id > 0) {
                $query->where('warehouse_id', $warehouse_id);
            }

            if (!empty($product_ids)) {
                $query->whereIn('product_id', $product_ids);
            }

            $items = $query->orderBy('start')->get();
            $booked = $items->count() > 0;

            $summaries = $items->map(function ($line) {
                $customer = optional(optional($line->booking)->customer)->name ?: 'Client';
                $product = optional($line->product)->name ?: 'Product';

                return [
                    'customer' => $customer,
                    'product' => $product,
                    'label' => $product.' — '.$customer,
                ];
            })->unique('label')->values();

            $calendar_days[$day] = [
                'date' => $date,
                'booked' => $booked,
                'count' => $items->count(),
                'is_today' => $date === date('Y-m-d'),
                'summaries' => $summaries->take(4)->all(),
                'more_count' => max(0, $summaries->count() - 4),
            ];

            if ($booked) {
                $booking_details[$date] = $items->map(function ($line) {
                    return [
                        'reference' => optional($line->booking)->reference_no,
                        'customer' => optional(optional($line->booking)->customer)->name,
                        'product' => optional($line->product)->name,
                        'product_id' => $line->product_id,
                        'qty' => $line->qty,
                        'start' => $line->start,
                        'end' => $line->end,
                        'payment_status' => optional($line->booking)->payment_status,
                    ];
                })->values()->all();
            }
        }

        $start_day = date('w', strtotime($year.'-'.$month.'-01')) + 1;
        $prev_year = date('Y', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
        $prev_month = date('m', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
        $next_year = date('Y', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
        $next_month = date('m', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));

        return compact(
            'calendar_days',
            'booking_details',
            'start_day',
            'year',
            'month',
            'number_of_day',
            'prev_year',
            'prev_month',
            'next_year',
            'next_month'
        );
    }

    public function dailyPurchase($year, $month)
    {
        if($this->allowsReport(['daily-purchase', 'daily_purchase'])){
            $start = 1;
            $number_of_day = date('t', mktime(0, 0, 0, $month, 1, $year));
            while($start <= $number_of_day)
            {
                if($start < 10)
                    $date = $year.'-'.$month.'-0'.$start;
                else
                    $date = $year.'-'.$month.'-'.$start;
                $query1 = array(
                    'SUM(total_discount) AS total_discount',
                    'SUM(order_discount) AS order_discount',
                    'SUM(total_tax) AS total_tax',
                    'SUM(order_tax) AS order_tax',
                    'SUM(shipping_cost) AS shipping_cost',
                    'SUM(grand_total) AS grand_total'
                );
                $purchase_data = Purchase::whereDate('created_at', $date)->selectRaw(implode(',', $query1))->get();
                $total_discount[$start] = $purchase_data[0]->total_discount;
                $order_discount[$start] = $purchase_data[0]->order_discount;
                $total_tax[$start] = $purchase_data[0]->total_tax;
                $order_tax[$start] = $purchase_data[0]->order_tax;
                $shipping_cost[$start] = $purchase_data[0]->shipping_cost;
                $grand_total[$start] = $purchase_data[0]->grand_total;
                $start++;
            }
            $start_day = date('w', strtotime($year.'-'.$month.'-01')) + 1;
            $prev_year = date('Y', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
            $prev_month = date('m', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
            $next_year = date('Y', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
            $next_month = date('m', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $warehouse_id = 0;
            return view('report.daily_purchase', compact('total_discount','order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'grand_total', 'start_day', 'year', 'month', 'number_of_day', 'prev_year', 'prev_month', 'next_year', 'next_month', 'lims_warehouse_list', 'warehouse_id'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function dailyPurchaseByWarehouse(Request $request, $year, $month)
    {
        $data = $request->all();
        if($data['warehouse_id'] == 0)
            return redirect()->back();
        $start = 1;
        $number_of_day = date('t', mktime(0, 0, 0, $month, 1, $year));
        while($start <= $number_of_day)
        {
            if($start < 10)
                $date = $year.'-'.$month.'-0'.$start;
            else
                $date = $year.'-'.$month.'-'.$start;
            $query1 = array(
                'SUM(total_discount) AS total_discount',
                'SUM(order_discount) AS order_discount',
                'SUM(total_tax) AS total_tax',
                'SUM(order_tax) AS order_tax',
                'SUM(shipping_cost) AS shipping_cost',
                'SUM(grand_total) AS grand_total'
            );
            $purchase_data = Purchase::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', $date)->selectRaw(implode(',', $query1))->get();
            $total_discount[$start] = $purchase_data[0]->total_discount;
            $order_discount[$start] = $purchase_data[0]->order_discount;
            $total_tax[$start] = $purchase_data[0]->total_tax;
            $order_tax[$start] = $purchase_data[0]->order_tax;
            $shipping_cost[$start] = $purchase_data[0]->shipping_cost;
            $grand_total[$start] = $purchase_data[0]->grand_total;
            $start++;
        }
        $start_day = date('w', strtotime($year.'-'.$month.'-01')) + 1;
        $prev_year = date('Y', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
        $prev_month = date('m', strtotime('-1 month', strtotime($year.'-'.$month.'-01')));
        $next_year = date('Y', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
        $next_month = date('m', strtotime('+1 month', strtotime($year.'-'.$month.'-01')));
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $warehouse_id = $data['warehouse_id'];

        return view('report.daily_purchase', compact('total_discount','order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'grand_total', 'start_day', 'year', 'month', 'number_of_day', 'prev_year', 'prev_month', 'next_year', 'next_month', 'lims_warehouse_list', 'warehouse_id'));
    }

    public function monthlySale($year)
    {
        if($this->allowsReport(['monthly-sale', 'monthly_sale'])){
            $start = strtotime($year .'-01-01');
            $end = strtotime($year .'-12-31');
            while($start <= $end)
            {
                $start_date = $year . '-'. date('m', $start).'-'.'01';
                $end_date = $year . '-'. date('m', $start).'-'.'31';

                $temp_total_discount = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total_discount');
                $total_discount[] = number_format((float)$temp_total_discount, 2, '.', '');

                $temp_order_discount = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('order_discount');
                $order_discount[] = number_format((float)$temp_order_discount, 2, '.', '');

                $temp_total_tax = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total_tax');
                $total_tax[] = number_format((float)$temp_total_tax, 2, '.', '');

                $temp_order_tax = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('order_tax');
                $order_tax[] = number_format((float)$temp_order_tax, 2, '.', '');

                $temp_shipping_cost = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('shipping_cost');
                $shipping_cost[] = number_format((float)$temp_shipping_cost, 2, '.', '');

                $temp_total = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('grand_total');
                $total[] = number_format((float)$temp_total, 2, '.', '');
                $start = strtotime("+1 month", $start);
            }
            $lims_warehouse_list = Warehouse::where('is_active',true)->get();
            $warehouse_id = 0;
            return view('report.monthly_sale', compact('year', 'total_discount', 'order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'total', 'lims_warehouse_list', 'warehouse_id'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function monthlySaleByWarehouse(Request $request, $year)
    {
        $data = $request->all();
        if($data['warehouse_id'] == 0)
            return redirect()->back();

        $start = strtotime($year .'-01-01');
        $end = strtotime($year .'-12-31');
        while($start <= $end)
        {
            $start_date = $year . '-'. date('m', $start).'-'.'01';
            $end_date = $year . '-'. date('m', $start).'-'.'31';

            $temp_total_discount = Sale::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total_discount');
            $total_discount[] = number_format((float)$temp_total_discount, 2, '.', '');

            $temp_order_discount = Sale::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('order_discount');
            $order_discount[] = number_format((float)$temp_order_discount, 2, '.', '');

            $temp_total_tax = Sale::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total_tax');
            $total_tax[] = number_format((float)$temp_total_tax, 2, '.', '');

            $temp_order_tax = Sale::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('order_tax');
            $order_tax[] = number_format((float)$temp_order_tax, 2, '.', '');

            $temp_shipping_cost = Sale::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('shipping_cost');
            $shipping_cost[] = number_format((float)$temp_shipping_cost, 2, '.', '');

            $temp_total = Sale::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('grand_total');
            $total[] = number_format((float)$temp_total, 2, '.', '');
            $start = strtotime("+1 month", $start);
        }
        $lims_warehouse_list = Warehouse::where('is_active',true)->get();
        $warehouse_id = $data['warehouse_id'];
        return view('report.monthly_sale', compact('year', 'total_discount', 'order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'total', 'lims_warehouse_list', 'warehouse_id'));
    }

    public function monthlyPurchase($year)
    {
        if($this->allowsReport(['monthly-purchase', 'monthly_purchase'])){
            $start = strtotime($year .'-01-01');
            $end = strtotime($year .'-12-31');
            while($start <= $end)
            {
                $start_date = $year . '-'. date('m', $start).'-'.'01';
                $end_date = $year . '-'. date('m', $start).'-'.'31';

                $query1 = array(
                    'SUM(total_discount) AS total_discount',
                    'SUM(order_discount) AS order_discount',
                    'SUM(total_tax) AS total_tax',
                    'SUM(order_tax) AS order_tax',
                    'SUM(shipping_cost) AS shipping_cost',
                    'SUM(grand_total) AS grand_total'
                );
                $purchase_data = Purchase::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query1))->get();

                $total_discount[] = number_format((float)$purchase_data[0]->total_discount, 2, '.', '');
                $order_discount[] = number_format((float)$purchase_data[0]->order_discount, 2, '.', '');
                $total_tax[] = number_format((float)$purchase_data[0]->total_tax, 2, '.', '');
                $order_tax[] = number_format((float)$purchase_data[0]->order_tax, 2, '.', '');
                $shipping_cost[] = number_format((float)$purchase_data[0]->shipping_cost, 2, '.', '');
                $grand_total[] = number_format((float)$purchase_data[0]->grand_total, 2, '.', '');
                $start = strtotime("+1 month", $start);
            }
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $warehouse_id = 0;
            return view('report.monthly_purchase', compact('year', 'total_discount', 'order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'grand_total', 'lims_warehouse_list', 'warehouse_id'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function monthlyPurchaseByWarehouse(Request $request, $year)
    {
        $data = $request->all();
        if($data['warehouse_id'] == 0)
            return redirect()->back();

        $start = strtotime($year .'-01-01');
        $end = strtotime($year .'-12-31');
        while($start <= $end)
        {
            $start_date = $year . '-'. date('m', $start).'-'.'01';
            $end_date = $year . '-'. date('m', $start).'-'.'31';

            $query1 = array(
                'SUM(total_discount) AS total_discount',
                'SUM(order_discount) AS order_discount',
                'SUM(total_tax) AS total_tax',
                'SUM(order_tax) AS order_tax',
                'SUM(shipping_cost) AS shipping_cost',
                'SUM(grand_total) AS grand_total'
            );
            $purchase_data = Purchase::where('warehouse_id', $data['warehouse_id'])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query1))->get();

            $total_discount[] = number_format((float)$purchase_data[0]->total_discount, 2, '.', '');
            $order_discount[] = number_format((float)$purchase_data[0]->order_discount, 2, '.', '');
            $total_tax[] = number_format((float)$purchase_data[0]->total_tax, 2, '.', '');
            $order_tax[] = number_format((float)$purchase_data[0]->order_tax, 2, '.', '');
            $shipping_cost[] = number_format((float)$purchase_data[0]->shipping_cost, 2, '.', '');
            $grand_total[] = number_format((float)$purchase_data[0]->grand_total, 2, '.', '');
            $start = strtotime("+1 month", $start);
        }
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $warehouse_id = $data['warehouse_id'];
        return view('report.monthly_purchase', compact('year', 'total_discount', 'order_discount', 'total_tax', 'order_tax', 'shipping_cost', 'grand_total', 'lims_warehouse_list', 'warehouse_id'));
    }

    public function bestSeller()
    {
        if($this->allowsReport(['best-seller', 'best_seller'])){
            $start = strtotime(date("Y-m", strtotime("-2 months")).'-01');
            $end = strtotime(date("Y").'-'.date("m").'-31');

            while($start <= $end)
            {
                $start_date = date("Y-m", $start).'-'.'01';
                $end_date = date("Y-m", $start).'-'.'31';

                $best_selling_qty = Product_Sale::select(DB::raw('product_id, sum(qty) as sold_qty'))->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->groupBy('product_id')->orderBy('sold_qty', 'desc')->take(1)->get();
                if(!count($best_selling_qty)){
                    $product[] = '';
                    $sold_qty[] = 0;
                }
                foreach ($best_selling_qty as $best_seller) {
                    $product_data = Product::find($best_seller->product_id);
                    $product[] = $product_data->name.': '.$product_data->code;
                    $sold_qty[] = $best_seller->sold_qty;
                }
                $start = strtotime("+1 month", $start);
            }
            $start_month = date("F Y", strtotime('-2 month'));
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $warehouse_id = 0;
            //return $product;
            return view('report.best_seller', compact('product', 'sold_qty', 'start_month', 'lims_warehouse_list', 'warehouse_id'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function bestSellerByWarehouse(Request $request)
    {
        $data = $request->all();
        if($data['warehouse_id'] == 0)
            return redirect()->back();

        $start = strtotime(date("Y-m", strtotime("-2 months")).'-01');
        $end = strtotime(date("Y").'-'.date("m").'-31');

        while($start <= $end)
        {
            $start_date = date("Y-m", $start).'-'.'01';
            $end_date = date("Y-m", $start).'-'.'31';

            $best_selling_qty = DB::table('sales')
                ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')->select(DB::raw('product_sales.product_id, sum(product_sales.qty) as sold_qty'))->where('sales.warehouse_id', $data['warehouse_id'])->whereDate('sales.created_at', '>=' , $start_date)->whereDate('sales.created_at', '<=' , $end_date)->groupBy('product_id')->orderBy('sold_qty', 'desc')->take(1)->get();

            if(!count($best_selling_qty)) {
                $product[] = '';
                $sold_qty[] = 0;
            }
            foreach ($best_selling_qty as $best_seller) {
                $product_data = Product::find($best_seller->product_id);
                $product[] = $product_data->name.': '.$product_data->code;
                $sold_qty[] = $best_seller->sold_qty;
            }
            $start = strtotime("+1 month", $start);
        }
        $start_month = date("F Y", strtotime('-2 month'));
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $warehouse_id = $data['warehouse_id'];
        return view('report.best_seller', compact('product', 'sold_qty', 'start_month', 'lims_warehouse_list', 'warehouse_id'));
    }

    public function profitLoss(Request $request)
    {
        $start_date = $request['start_date'];
        $end_date = $request['end_date'];
        $query1 = array(
            'SUM(grand_total) AS grand_total',
            'SUM(paid_amount) AS paid_amount',
            'SUM(total_tax + order_tax) AS tax',
            'SUM(total_discount + order_discount) AS discount'
        );
        $query2 = array(
            'SUM(grand_total) AS grand_total',
            'SUM(total_tax + order_tax) AS tax'
        );
        $product_sale_data = Product_Sale::select(DB::raw('product_id, product_batch_id, sum(qty) as sold_qty, sum(total) as sold_amount'))->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->groupBy('product_id', 'product_batch_id')->get();

        $product_revenue = 0;
        $product_cost = 0;
        $product_tax = 0;
        $profit = 0;
        foreach ($product_sale_data as $key => $product_sale) {
            if($product_sale->product_batch_id)
                $product_purchase_data = ProductPurchase::where([
                    ['product_id', $product_sale->product_id],
                    ['product_batch_id', $product_sale->product_batch_id]
                ])->get();
            else
                $product_purchase_data = ProductPurchase::where('product_id', $product_sale->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $purchased_tax = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;
            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->qty;
                $purchased_amount += $product_purchase->total;
                $purchased_tax += $product_purchase->tax;
                if($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->qty;
                    $unit_tax = $product_purchase->tax / $product_purchase->qty;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    $purchased_tax -= ($qty_diff * $unit_tax);
                    break;
                }
            }
            $product_cost += $purchased_amount;
            $product_tax += $purchased_tax;
        }

        $purchase = Purchase::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query1))->get();
        $total_purchase = Purchase::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->count();
        $sale = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query1))->get();
        $total_sale = Sale::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->count();
        $return = Returns::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query2))->get();
        $total_return = Returns::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->count();
        $purchase_return = ReturnPurchase::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query2))->get();
        $total_purchase_return = ReturnPurchase::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->count();
        $expense = Expense::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('amount');
        $total_expense = Expense::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->count();
        $payroll = Payroll::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('amount');
        $total_payroll = Payroll::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->count();
        $total_item = DB::table('product_warehouse')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->where([
                ['products.is_active', true],
                ['product_warehouse.qty', '>' , 0]
            ])->count();
        $payment_recieved_number = DB::table('payments')->whereNotNull('sale_id')->whereDate('created_at', '>=' , $start_date)
            ->whereDate('created_at', '<=' , $end_date)->count();
        $payment_recieved = DB::table('payments')->whereNotNull('sale_id')->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('payments.amount');
        $credit_card_payment_sale = DB::table('payments')
            ->where('paying_method', 'Credit Card')
            ->whereNotNull('payments.sale_id')
            ->whereDate('payments.created_at', '>=' , $start_date)
            ->whereDate('payments.created_at', '<=' , $end_date)->sum('payments.amount');
        $cheque_payment_sale = DB::table('payments')
            ->where('paying_method', 'Cheque')
            ->whereNotNull('payments.sale_id')
            ->whereDate('payments.created_at', '>=' , $start_date)
            ->whereDate('payments.created_at', '<=' , $end_date)->sum('payments.amount');
        $gift_card_payment_sale = DB::table('payments')
            ->where('paying_method', 'Gift Card')
            ->whereNotNull('sale_id')
            ->whereDate('created_at', '>=' , $start_date)
            ->whereDate('created_at', '<=' , $end_date)
            ->sum('amount');
        $paypal_payment_sale = DB::table('payments')
            ->where('paying_method', 'Paypal')
            ->whereNotNull('sale_id')
            ->whereDate('created_at', '>=' , $start_date)
            ->whereDate('created_at', '<=' , $end_date)
            ->sum('amount');
        $deposit_payment_sale = DB::table('payments')
            ->where('paying_method', 'Deposit')
            ->whereNotNull('sale_id')
            ->whereDate('created_at', '>=' , $start_date)
            ->whereDate('created_at', '<=' , $end_date)
            ->sum('amount');
        $cash_payment_sale =  $payment_recieved - $credit_card_payment_sale - $cheque_payment_sale - $gift_card_payment_sale - $paypal_payment_sale - $deposit_payment_sale;
        $payment_sent_number = DB::table('payments')->whereNotNull('purchase_id')->whereDate('created_at', '>=' , $start_date)
            ->whereDate('created_at', '<=' , $end_date)->count();
        $payment_sent = DB::table('payments')->whereNotNull('purchase_id')->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('payments.amount');
        $credit_card_payment_purchase = DB::table('payments')
            ->where('paying_method', 'Gift Card')
            ->whereNotNull('payments.purchase_id')
            ->whereDate('payments.created_at', '>=' , $start_date)
            ->whereDate('payments.created_at', '<=' , $end_date)->sum('payments.amount');
        $cheque_payment_purchase = DB::table('payments')
            ->where('paying_method', 'Cheque')
            ->whereNotNull('payments.purchase_id')
            ->whereDate('payments.created_at', '>=' , $start_date)
            ->whereDate('payments.created_at', '<=' , $end_date)->sum('payments.amount');
        $cash_payment_purchase =  $payment_sent - $credit_card_payment_purchase - $cheque_payment_purchase;
        $lims_warehouse_all = Warehouse::where('is_active',true)->get();
        $warehouse_name = [];
        foreach ($lims_warehouse_all as $warehouse) {
            $warehouse_name[] = $warehouse->name;
            $warehouse_sale[] = Sale::where('warehouse_id', $warehouse->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query2))->get();
            $warehouse_purchase[] = Purchase::where('warehouse_id', $warehouse->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query2))->get();
            $warehouse_return[] = Returns::where('warehouse_id', $warehouse->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query2))->get();
            $warehouse_purchase_return[] = ReturnPurchase::where('warehouse_id', $warehouse->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->selectRaw(implode(',', $query2))->get();
            $warehouse_expense[] = Expense::where('warehouse_id', $warehouse->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('amount');
        }

        return view('report.profit_loss', compact('purchase', 'product_cost', 'product_tax', 'total_purchase', 'sale', 'total_sale', 'return', 'purchase_return', 'total_return', 'total_purchase_return', 'expense', 'payroll', 'total_expense', 'total_payroll', 'payment_recieved', 'payment_recieved_number', 'cash_payment_sale', 'cheque_payment_sale', 'credit_card_payment_sale', 'gift_card_payment_sale', 'paypal_payment_sale', 'deposit_payment_sale', 'payment_sent', 'payment_sent_number', 'cash_payment_purchase', 'cheque_payment_purchase', 'credit_card_payment_purchase', 'warehouse_name', 'warehouse_sale', 'warehouse_purchase', 'warehouse_return', 'warehouse_purchase_return', 'warehouse_expense', 'start_date', 'end_date'));
    }

    public function productReport(Request $request)
    {
        $data = $request->all();
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $warehouse_id = $data['warehouse_id'];
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        return view('report.product_report',compact('start_date', 'end_date', 'warehouse_id', 'lims_warehouse_list'));
    }

    public function categoryReport()
    {
        $start_date = date('y-m-01');
        $end_date = date('y-m-d');
        $warehouse_id = 0;
        $all_categories = Category::where('is_active', true)->get();
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        return view('report.category_report',compact('start_date', 'end_date', 'warehouse_id', 'lims_warehouse_list', 'all_categories'));
    }

    public function averageSale()
    {
        $start_date = date('y-m-01');
        $end_date = date('y-m-d');
        $warehouse_id = 0;
        $lims_products_list = Product::where('is_active', true)->get();
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        return view('report.average_report',compact('start_date', 'end_date', 'warehouse_id', 'lims_warehouse_list', 'lims_products_list'));
    }
    public function JE()
    {
        $start_date = date('y-m-01');
        $end_date = date('y-m-d');
        $warehouse_id = 0;
        $lims_products_list = Product::where('is_active', true)->get();
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        return view('report.JE_report',compact('start_date', 'end_date', 'warehouse_id', 'lims_warehouse_list', 'lims_products_list'));
    }

    public function JEData(Request $request)
    {
        $request_data = $request->all();
        $start_date = $request_data['start_date'];
        $end_date = $request_data['end_date'];
        $prepared = $request_data['prepared'] ?? Auth::user()->name;
        $code = $request_data['code'] ?? 'xxxx';
        $page = $request_data['page'] ?? 0;
        $payment = $request_data['payment'];

        $payment_method = null;
        if ($payment == 1) {
            $payment_method = 'Cash';
        } else if ($payment == 2) {
            $payment_method = 'JE method';
        };

        if ($end_date && $start_date) {
            $interval = strtotime($end_date) - strtotime($start_date);
            $diff_date = ($interval / 3600 / 24) + 1;
            $yesterday = date('Y-m-d', strtotime($start_date));
            $tomorrow = date('Y-m-d', strtotime($end_date . "+1 days"));

            $data = Payment::with('accounts')->whereBetween('created_at', [$yesterday, $tomorrow]);

            if ($payment != 0) {
                $data = $data->where('paying_method', $payment_method);
            }
            $data = $data->get();

            return view('report.JE_report',compact('start_date', 'end_date', 'prepared', 'code', 'page', 'data', 'payment'));
        }

        return redirect()->back();
    }

    public function averageSaleData(Request $request)
    {
        $lims_products_list = Product::where('is_active', true)->get();
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $request_data = $request->all();
        $start_date = $request_data['start_date'];
        $end_date = $request_data['end_date'];
        $warehouse_id = $request_data['warehouse_id'];
        $products_id = $request_data['products_id'] ?? null;

        if ($end_date && $start_date) {
            $interval = strtotime($end_date) - strtotime($start_date);
            $diff_date = ($interval/3600/24) + 1;
            $yesterday = date('Y-m-d',strtotime($start_date));
            $tomorrow = date('Y-m-d',strtotime($end_date . "+1 days"));

        $data = Product_Sale::groupBy('product_id')
                ->whereBetween('created_at', [$yesterday, $tomorrow])
                ->selectRaw('product_id, sum(qty) as qty');

        if($warehouse_id != 0) {
            $data = $data->where('warehouse_id', $warehouse_id);
        }

        if ($products_id && $products_id[0] != 0){
            $data = $data->whereIn('product_id', $products_id);
        }

        $data = $data->get();

        return view('report.average_report',compact('start_date', 'end_date', 'data', 'diff_date', 'lims_warehouse_list', 'lims_products_list', 'warehouse_id'));
        }

        return redirect()->back();
    }

    public function productReportData(Request $request)
    {
        $data = $request->all();
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $warehouse_id = $data['warehouse_id'];

        $product_id = [];
        $variant_id = [];
        $product_name = [];
        $product_qty = [];

        $columns = array(
            1 => 'name'
        );

        if($request->input('length') != -1)
            $limit = $request->input('length');
        else
            $limit = $totalData;
        //return $request;
        $start = $request->input('start');
        $sortIndex = (int) $request->input('order.0.column');
        $order = isset($columns[$sortIndex]) ? $columns[$sortIndex] : 'name';
        $dir = strtolower((string) $request->input('order.0.dir')) === 'asc' ? 'asc' : 'desc';
        if($request->input('search.value')) {
            $search = $request->input('search.value');
            $totalData = Product::where([
                ['name', 'LIKE', "%{$search}%"],
                ['is_active', true]
            ])->count();
            $lims_product_all = Product::select('id', 'name', 'qty', 'is_variant')
                ->where([
                    ['name', 'LIKE', "%{$search}%"],
                    ['is_active', true]
                ])->offset($start)
                ->limit($limit)
                ->orderBy($order, $dir)
                ->get();
        }
        else {
            $totalData = Product::where('is_active', true)->count();
            $lims_product_all = Product::select('id', 'name', 'qty', 'is_variant')
                ->where('is_active', true)
                ->offset($start)
                ->limit($limit)
                ->orderBy($order, $dir)
                ->get();
        }

        $totalFiltered = $totalData;
        $data = [];
        foreach ($lims_product_all as $product) {
            $variant_id_all = [];
            if($warehouse_id == 0) {
                if($product->is_variant) {
                    $variant_id_all = ProductVariant::where('product_id', $product->id)->pluck('variant_id');

                    foreach ($variant_id_all as $key => $variant_id) {
                        $variant_data = Variant::select('name')->find($variant_id);
                        $nestedData['key'] = count($data);
                        $nestedData['name'] = $product->name . ' [' . $variant_data->name . ']';
                        //purchase data
                        $nestedData['purchased_amount'] = ProductPurchase::where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                        $lims_product_purchase_data = ProductPurchase::select('purchase_unit_id', 'qty')->where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                        $purchased_qty = 0;
                        if(count($lims_product_purchase_data)) {
                            foreach ($lims_product_purchase_data as $product_purchase) {
                                $unit = DB::table('units')->find($product_purchase->purchase_unit_id);
                                if($unit->operator == '*'){
                                    $purchased_qty += $product_purchase->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $purchased_qty += $product_purchase->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['purchased_qty'] = $purchased_qty;
                        //transfer data
                        /*$nestedData['transfered_amount'] = ProductTransfer::where([
                                                ['product_id', $product->id],
                                                ['variant_id', $variant_id]
                                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                        $lims_product_transfer_data = ProductTransfer::select('purchase_unit_id', 'qty')->where([
                                                ['product_id', $product->id],
                                                ['variant_id', $variant_id]
                                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                        $transfered_qty = 0;
                        if(count($lims_product_transfer_data)) {
                            foreach ($lims_product_transfer_data as $product_transfer) {
                                $unit = DB::table('units')->find($product_transfer->purchase_unit_id);
                                if($unit->operator == '*'){
                                    $transfered_qty += $product_transfer->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $transfered_qty += $product_transfer->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['transfered_qty'] = $transfered_qty;*/
                        //sale data
                        $nestedData['sold_amount'] = Product_Sale::where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                        $lims_product_sale_data = Product_Sale::select('sale_unit_id', 'qty')->where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                        $sold_qty = 0;
                        if(count($lims_product_sale_data)) {
                            foreach ($lims_product_sale_data as $product_sale) {
                                $unit = DB::table('units')->find($product_sale->sale_unit_id);
                                if($unit->operator == '*'){
                                    $sold_qty += $product_sale->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $sold_qty += $product_sale->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['sold_qty'] = $sold_qty;
                        //return data
                        $nestedData['returned_amount'] = ProductReturn::where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                        $lims_product_return_data = ProductReturn::select('sale_unit_id', 'qty')->where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                        $returned_qty = 0;
                        if(count($lims_product_return_data)) {
                            foreach ($lims_product_return_data as $product_return) {
                                $unit = DB::table('units')->find($product_return->sale_unit_id);
                                if($unit->operator == '*'){
                                    $returned_qty += $product_return->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $returned_qty += $product_return->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['returned_qty'] = $returned_qty;
                        //purchase return data
                        $nestedData['purchase_returned_amount'] = PurchaseProductReturn::where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                        $lims_product_purchase_return_data = PurchaseProductReturn::select('purchase_unit_id', 'qty')->where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id]
                        ])->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                        $purchase_returned_qty = 0;
                        if(count($lims_product_purchase_return_data)) {
                            foreach ($lims_product_purchase_return_data as $product_purchase_return) {
                                $unit = DB::table('units')->find($product_purchase_return->purchase_unit_id);
                                if($unit->operator == '*'){
                                    $purchase_returned_qty += $product_purchase_return->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $purchase_returned_qty += $product_purchase_return->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['purchase_returned_qty'] = $purchase_returned_qty;

                        if($nestedData['purchased_qty'] > 0)
                            $nestedData['profit'] = $nestedData['sold_amount'] - (($nestedData['purchased_amount'] / $nestedData['purchased_qty']) * $nestedData['sold_qty']);
                        else
                            $nestedData['profit'] =  $nestedData['sold_amount'];

                        $nestedData['in_stock'] = $product->qty;

                        $nestedData['profit'] = number_format((float)$nestedData['profit'], 2, '.', '');

                        /*if($nestedData['purchased_qty'] > 0 || $nestedData['transfered_qty'] > 0 || $nestedData['sold_qty'] > 0 || $nestedData['returned_qty'] > 0 || $nestedData['purchase_returned_qty']) {*/
                        $data[] = $nestedData;
                        //}
                    }
                }
                else {
                    $nestedData['key'] = count($data);
                    $nestedData['name'] = $product->name;
                    //purchase data
                    $nestedData['purchased_amount'] = ProductPurchase::where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                    $lims_product_purchase_data = ProductPurchase::select('purchase_unit_id', 'qty')->where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                    $purchased_qty = 0;
                    if(count($lims_product_purchase_data)) {
                        foreach ($lims_product_purchase_data as $product_purchase) {
                            $unit = DB::table('units')->find($product_purchase->purchase_unit_id);
                            if($unit->operator == '*'){
                                $purchased_qty += $product_purchase->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $purchased_qty += $product_purchase->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['purchased_qty'] = $purchased_qty;
                    //transfer data
                    /*$nestedData['transfered_amount'] = ProductTransfer::where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                    $lims_product_transfer_data = ProductTransfer::select('purchase_unit_id', 'qty')->where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                    $transfered_qty = 0;
                    if(count($lims_product_transfer_data)) {
                        foreach ($lims_product_transfer_data as $product_transfer) {
                            $unit = DB::table('units')->find($product_transfer->purchase_unit_id);
                            if($unit->operator == '*'){
                                $transfered_qty += $product_transfer->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $transfered_qty += $product_transfer->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['transfered_qty'] = $transfered_qty;*/
                    //sale data
                    $nestedData['sold_amount'] = Product_Sale::where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                    $lims_product_sale_data = Product_Sale::select('sale_unit_id', 'qty')->where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                    $sold_qty = 0;
                    if(count($lims_product_sale_data)) {
                        foreach ($lims_product_sale_data as $product_sale) {
                            $unit = DB::table('units')->find($product_sale->sale_unit_id);
                            if($unit != null) {
                                if($unit->operator == '*'){
                                    $sold_qty += $product_sale->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $sold_qty += $product_sale->qty / $unit->operation_value;
                                }
                            } else {
                                $sold_qty += $product_sale->qty;
                            }

                        }
                    }
                    $nestedData['sold_qty'] = $sold_qty;
                    //return data
                    $nestedData['returned_amount'] = ProductReturn::where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                    $lims_product_return_data = ProductReturn::select('sale_unit_id', 'qty')->where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                    $returned_qty = 0;
                    if(count($lims_product_return_data)) {
                        foreach ($lims_product_return_data as $product_return) {
                            $unit = DB::table('units')->find($product_return->sale_unit_id);
                            if($unit->operator == '*'){
                                $returned_qty += $product_return->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $returned_qty += $product_return->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['returned_qty'] = $returned_qty;
                    //purchase return data
                    $nestedData['purchase_returned_amount'] = PurchaseProductReturn::where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->sum('total');

                    $lims_product_purchase_return_data = PurchaseProductReturn::select('purchase_unit_id', 'qty')->where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

                    $purchase_returned_qty = 0;
                    if(count($lims_product_purchase_return_data)) {
                        foreach ($lims_product_purchase_return_data as $product_purchase_return) {
                            $unit = DB::table('units')->find($product_purchase_return->purchase_unit_id);
                            if($unit->operator == '*'){
                                $purchase_returned_qty += $product_purchase_return->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $purchase_returned_qty += $product_purchase_return->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['purchase_returned_qty'] = $purchase_returned_qty;

                    if($nestedData['purchased_qty'] > 0)
                        $nestedData['profit'] = $nestedData['sold_amount'] - (($nestedData['purchased_amount'] / $nestedData['purchased_qty']) * $nestedData['sold_qty']);
                    else
                        $nestedData['profit'] =  $nestedData['sold_amount'];
                    $nestedData['in_stock'] = $product->qty;

                    $nestedData['profit'] = number_format((float)$nestedData['profit'], 2, '.', '');
                    /*if($nestedData['purchased_qty'] > 0 || $nestedData['transfered_qty'] > 0 || $nestedData['sold_qty'] > 0 || $nestedData['returned_qty'] > 0 || $nestedData['purchase_returned_qty']) {*/
                    $data[] = $nestedData;
                    //}
                }
            }
            else {
                if($product->is_variant) {
                    $variant_id_all = ProductVariant::where('product_id', $product->id)->pluck('variant_id');

                    foreach ($variant_id_all as $key => $variant_id) {
                        $variant_data = Variant::select('name')->find($variant_id);
                        $nestedData['key'] = count($data);
                        $nestedData['name'] = $product->name . ' [' . $variant_data->name . ']';
                        //purchase data
                        $nestedData['purchased_amount'] = DB::table('purchases')
                            ->join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')->where([
                                ['product_purchases.product_id', $product->id],
                                ['product_purchases.variant_id', $variant_id],
                                ['purchases.warehouse_id', $warehouse_id]
                            ])->whereDate('purchases.created_at','>=', $start_date)->whereDate('purchases.created_at','<=', $end_date)->sum('total');
                        $lims_product_purchase_data = DB::table('purchases')
                            ->join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')->where([
                                ['product_purchases.product_id', $product->id],
                                ['product_purchases.variant_id', $variant_id],
                                ['purchases.warehouse_id', $warehouse_id]
                            ])->whereDate('purchases.created_at','>=', $start_date)->whereDate('purchases.created_at','<=', $end_date)
                            ->select('product_purchases.purchase_unit_id', 'product_purchases.qty')
                            ->get();

                        $purchased_qty = 0;
                        if(count($lims_product_purchase_data)) {
                            foreach ($lims_product_purchase_data as $product_purchase) {
                                $unit = DB::table('units')->find($product_purchase->purchase_unit_id);
                                if($unit->operator == '*'){
                                    $purchased_qty += $product_purchase->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $purchased_qty += $product_purchase->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['purchased_qty'] = $purchased_qty;
                        //transfer data
                        /*$nestedData['transfered_amount'] = DB::table('transfers')
                                ->join('product_transfer', 'transfers.id', '=', 'product_transfer.transfer_id')
                                ->where([
                                    ['product_transfer.product_id', $product->id],
                                    ['product_transfer.variant_id', $variant_id],
                                    ['transfers.to_warehouse_id', $warehouse_id]
                                ])->whereDate('transfers.created_at', '>=', $start_date)
                                  ->whereDate('transfers.created_at', '<=' , $end_date)
                                  ->sum('total');
                        $lims_product_transfer_data = DB::table('transfers')
                                ->join('product_transfer', 'transfers.id', '=', 'product_transfer.transfer_id')
                                ->where([
                                    ['product_transfer.product_id', $product->id],
                                    ['product_transfer.variant_id', $variant_id],
                                    ['transfers.to_warehouse_id', $warehouse_id]
                                ])->whereDate('transfers.created_at', '>=', $start_date)
                                  ->whereDate('transfers.created_at', '<=' , $end_date)
                                  ->select('product_transfer.purchase_unit_id', 'product_transfer.qty')
                                  ->get();

                        $transfered_qty = 0;
                        if(count($lims_product_transfer_data)) {
                            foreach ($lims_product_transfer_data as $product_transfer) {
                                $unit = DB::table('units')->find($product_transfer->purchase_unit_id);
                                if($unit->operator == '*'){
                                    $transfered_qty += $product_transfer->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $transfered_qty += $product_transfer->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['transfered_qty'] = $transfered_qty;*/
                        //sale data
                        $nestedData['sold_amount'] = DB::table('sales')
                            ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')->where([
                                ['product_sales.product_id', $product->id],
                                ['variant_id', $variant_id],
                                ['sales.warehouse_id', $warehouse_id]
                            ])->whereDate('sales.created_at','>=', $start_date)->whereDate('sales.created_at','<=', $end_date)->sum('total');
                        $lims_product_sale_data = DB::table('sales')
                            ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')->where([
                                ['product_sales.product_id', $product->id],
                                ['variant_id', $variant_id],
                                ['sales.warehouse_id', $warehouse_id]
                            ])->whereDate('sales.created_at','>=', $start_date)
                            ->whereDate('sales.created_at','<=', $end_date)
                            ->select('product_sales.sale_unit_id', 'product_sales.qty')
                            ->get();

                        $sold_qty = 0;
                        if(count($lims_product_sale_data)) {
                            foreach ($lims_product_sale_data as $product_sale) {
                                $unit = DB::table('units')->find($product_sale->sale_unit_id);
                                if($unit->operator == '*'){
                                    $sold_qty += $product_sale->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $sold_qty += $product_sale->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['sold_qty'] = $sold_qty;
                        //return data
                        $nestedData['returned_amount'] = DB::table('returns')
                            ->join('product_returns', 'returns.id', '=', 'product_returns.return_id')
                            ->where([
                                ['product_returns.product_id', $product->id],
                                ['product_returns.variant_id', $variant_id],
                                ['returns.warehouse_id', $warehouse_id]
                            ])->whereDate('returns.created_at', '>=', $start_date)
                            ->whereDate('returns.created_at', '<=' , $end_date)
                            ->sum('total');

                        $lims_product_return_data = DB::table('returns')
                            ->join('product_returns', 'returns.id', '=', 'product_returns.return_id')
                            ->where([
                                ['product_returns.product_id', $product->id],
                                ['product_returns.variant_id', $variant_id],
                                ['returns.warehouse_id', $warehouse_id]
                            ])->whereDate('returns.created_at', '>=', $start_date)
                            ->whereDate('returns.created_at', '<=' , $end_date)
                            ->select('product_returns.sale_unit_id', 'product_returns.qty')
                            ->get();

                        $returned_qty = 0;
                        if(count($lims_product_return_data)) {
                            foreach ($lims_product_return_data as $product_return) {
                                $unit = DB::table('units')->find($product_return->sale_unit_id);
                                if($unit->operator == '*'){
                                    $returned_qty += $product_return->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $returned_qty += $product_return->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['returned_qty'] = $returned_qty;
                        //purchase return data
                        $nestedData['purchase_returned_amount'] = DB::table('return_purchases')
                            ->join('purchase_product_return', 'return_purchases.id', '=', 'purchase_product_return.return_id')
                            ->where([
                                ['purchase_product_return.product_id', $product->id],
                                ['purchase_product_return.variant_id', $variant_id],
                                ['return_purchases.warehouse_id', $warehouse_id]
                            ])->whereDate('return_purchases.created_at', '>=', $start_date)
                            ->whereDate('return_purchases.created_at', '<=' , $end_date)
                            ->sum('total');
                        $lims_product_purchase_return_data = DB::table('return_purchases')
                            ->join('purchase_product_return', 'return_purchases.id', '=', 'purchase_product_return.return_id')
                            ->where([
                                ['purchase_product_return.product_id', $product->id],
                                ['purchase_product_return.variant_id', $variant_id],
                                ['return_purchases.warehouse_id', $warehouse_id]
                            ])->whereDate('return_purchases.created_at', '>=', $start_date)
                            ->whereDate('return_purchases.created_at', '<=' , $end_date)
                            ->select('purchase_product_return.purchase_unit_id', 'purchase_product_return.qty')
                            ->get();

                        $purchase_returned_qty = 0;
                        if(count($lims_product_purchase_return_data)) {
                            foreach ($lims_product_purchase_return_data as $product_purchase_return) {
                                $unit = DB::table('units')->find($product_purchase_return->purchase_unit_id);
                                if($unit->operator == '*'){
                                    $purchase_returned_qty += $product_purchase_return->qty * $unit->operation_value;
                                }
                                elseif($unit->operator == '/'){
                                    $purchase_returned_qty += $product_purchase_return->qty / $unit->operation_value;
                                }
                            }
                        }
                        $nestedData['purchase_returned_qty'] = $purchase_returned_qty;

                        if($nestedData['purchased_qty'] > 0)
                            $nestedData['profit'] = $nestedData['sold_amount'] - (($nestedData['purchased_amount'] / $nestedData['purchased_qty']) * $nestedData['sold_qty']);
                        else
                            $nestedData['profit'] =  $nestedData['sold_amount'];
                        $product_warehouse = Product_Warehouse::where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_id],
                            ['warehouse_id', $warehouse_id]
                        ])->select('qty')->first();
                        if($product_warehouse)
                            $nestedData['in_stock'] = $product_warehouse->qty;
                        else
                            $nestedData['in_stock'] = 0;

                        $nestedData['profit'] = number_format((float)$nestedData['profit'], 2, '.', '');

                        $data[] = $nestedData;
                    }
                }
                else {
                    $nestedData['key'] = count($data);
                    $nestedData['name'] = $product->name;
                    //purchase data
                    $nestedData['purchased_amount'] = DB::table('purchases')
                        ->join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')->where([
                            ['product_purchases.product_id', $product->id],
                            ['purchases.warehouse_id', $warehouse_id]
                        ])->whereDate('purchases.created_at','>=', $start_date)->whereDate('purchases.created_at','<=', $end_date)->sum('total');
                    $lims_product_purchase_data = DB::table('purchases')
                        ->join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')->where([
                            ['product_purchases.product_id', $product->id],
                            ['purchases.warehouse_id', $warehouse_id]
                        ])->whereDate('purchases.created_at','>=', $start_date)->whereDate('purchases.created_at','<=', $end_date)
                        ->select('product_purchases.purchase_unit_id', 'product_purchases.qty')
                        ->get();

                    $purchased_qty = 0;
                    if(count($lims_product_purchase_data)) {
                        foreach ($lims_product_purchase_data as $product_purchase) {
                            $unit = DB::table('units')->find($product_purchase->purchase_unit_id);
                            if($unit->operator == '*'){
                                $purchased_qty += $product_purchase->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $purchased_qty += $product_purchase->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['purchased_qty'] = $purchased_qty;
                    //transfer data
                    /*$nestedData['transfered_amount'] = DB::table('transfers')
                            ->join('product_transfer', 'transfers.id', '=', 'product_transfer.transfer_id')
                            ->where([
                                ['product_transfer.product_id', $product->id],
                                ['transfers.to_warehouse_id', $warehouse_id]
                            ])->whereDate('transfers.created_at', '>=', $start_date)
                              ->whereDate('transfers.created_at', '<=' , $end_date)
                              ->sum('total');
                    $lims_product_transfer_data = DB::table('transfers')
                            ->join('product_transfer', 'transfers.id', '=', 'product_transfer.transfer_id')
                            ->where([
                                ['product_transfer.product_id', $product->id],
                                ['transfers.to_warehouse_id', $warehouse_id]
                            ])->whereDate('transfers.created_at', '>=', $start_date)
                              ->whereDate('transfers.created_at', '<=' , $end_date)
                              ->select('product_transfer.purchase_unit_id', 'product_transfer.qty')
                              ->get();

                    $transfered_qty = 0;
                    if(count($lims_product_transfer_data)) {
                        foreach ($lims_product_transfer_data as $product_transfer) {
                            $unit = DB::table('units')->find($product_transfer->purchase_unit_id);
                            if($unit->operator == '*'){
                                $transfered_qty += $product_transfer->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $transfered_qty += $product_transfer->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['transfered_qty'] = $transfered_qty;*/
                    //sale data
                    $nestedData['sold_amount'] = DB::table('sales')
                        ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')->where([
                            ['product_sales.product_id', $product->id],
                            ['sales.warehouse_id', $warehouse_id]
                        ])->whereDate('sales.created_at','>=', $start_date)->whereDate('sales.created_at','<=', $end_date)->sum('total');
                    $lims_product_sale_data = DB::table('sales')
                        ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')->where([
                            ['product_sales.product_id', $product->id],
                            ['sales.warehouse_id', $warehouse_id]
                        ])->whereDate('sales.created_at','>=', $start_date)
                        ->whereDate('sales.created_at','<=', $end_date)
                        ->select('product_sales.sale_unit_id', 'product_sales.qty')
                        ->get();

                    $sold_qty = 0;
                    if(count($lims_product_sale_data)) {
                        foreach ($lims_product_sale_data as $product_sale) {
                            $unit = DB::table('units')->find($product_sale->sale_unit_id);
                            if($unit->operator == '*'){
                                $sold_qty += $product_sale->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $sold_qty += $product_sale->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['sold_qty'] = $sold_qty;
                    //return data
                    $nestedData['returned_amount'] = DB::table('returns')
                        ->join('product_returns', 'returns.id', '=', 'product_returns.return_id')
                        ->where([
                            ['product_returns.product_id', $product->id],
                            ['returns.warehouse_id', $warehouse_id]
                        ])->whereDate('returns.created_at', '>=', $start_date)
                        ->whereDate('returns.created_at', '<=' , $end_date)
                        ->sum('total');

                    $lims_product_return_data = DB::table('returns')
                        ->join('product_returns', 'returns.id', '=', 'product_returns.return_id')
                        ->where([
                            ['product_returns.product_id', $product->id],
                            ['returns.warehouse_id', $warehouse_id]
                        ])->whereDate('returns.created_at', '>=', $start_date)
                        ->whereDate('returns.created_at', '<=' , $end_date)
                        ->select('product_returns.sale_unit_id', 'product_returns.qty')
                        ->get();

                    $returned_qty = 0;
                    if(count($lims_product_return_data)) {
                        foreach ($lims_product_return_data as $product_return) {
                            $unit = DB::table('units')->find($product_return->sale_unit_id);
                            if($unit->operator == '*'){
                                $returned_qty += $product_return->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $returned_qty += $product_return->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['returned_qty'] = $returned_qty;
                    //purchase return data
                    $nestedData['purchase_returned_amount'] = DB::table('return_purchases')
                        ->join('purchase_product_return', 'return_purchases.id', '=', 'purchase_product_return.return_id')
                        ->where([
                            ['purchase_product_return.product_id', $product->id],
                            ['return_purchases.warehouse_id', $warehouse_id]
                        ])->whereDate('return_purchases.created_at', '>=', $start_date)
                        ->whereDate('return_purchases.created_at', '<=' , $end_date)
                        ->sum('total');
                    $lims_product_purchase_return_data = DB::table('return_purchases')
                        ->join('purchase_product_return', 'return_purchases.id', '=', 'purchase_product_return.return_id')
                        ->where([
                            ['purchase_product_return.product_id', $product->id],
                            ['return_purchases.warehouse_id', $warehouse_id]
                        ])->whereDate('return_purchases.created_at', '>=', $start_date)
                        ->whereDate('return_purchases.created_at', '<=' , $end_date)
                        ->select('purchase_product_return.purchase_unit_id', 'purchase_product_return.qty')
                        ->get();

                    $purchase_returned_qty = 0;
                    if(count($lims_product_purchase_return_data)) {
                        foreach ($lims_product_purchase_return_data as $product_purchase_return) {
                            $unit = DB::table('units')->find($product_purchase_return->purchase_unit_id);
                            if($unit->operator == '*'){
                                $purchase_returned_qty += $product_purchase_return->qty * $unit->operation_value;
                            }
                            elseif($unit->operator == '/'){
                                $purchase_returned_qty += $product_purchase_return->qty / $unit->operation_value;
                            }
                        }
                    }
                    $nestedData['purchase_returned_qty'] = $purchase_returned_qty;

                    if($nestedData['purchased_qty'] > 0)
                        $nestedData['profit'] = $nestedData['sold_amount'] - (($nestedData['purchased_amount'] / $nestedData['purchased_qty']) * $nestedData['sold_qty']);
                    else
                        $nestedData['profit'] =  $nestedData['sold_amount'];

                    $product_warehouse = Product_Warehouse::where([
                        ['product_id', $product->id],
                        ['warehouse_id', $warehouse_id]
                    ])->select('qty')->first();
                    if($product_warehouse)
                        $nestedData['in_stock'] = $product_warehouse->qty;
                    else
                        $nestedData['in_stock'] = 0;

                    $nestedData['profit'] = number_format((float)$nestedData['profit'], 2, '.', '');

                    $data[] = $nestedData;
                }
            }
        }
        /*$totalData = count($data);
        $totalFiltered = $totalData;*/
        $json_data = array(
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data"            => $data
        );

        echo json_encode($json_data);
    }

    public function categoryReportData(Request $request)
    {
        $data = $request->all();
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $category_id = $data['category_id'];
        $all_categories = Category::where('is_active', true)->get();
        $lims_category_list = $category_id == 0 ? Category::where('is_active', true)->get() : Category::where('id', $category_id)->get();
        $warehouse_id = $data['warehouse_id'];
        $yesterday = date('Y-m-d', strtotime($start_date));
        $tomorrow = date('Y-m-d', strtotime($end_date . "+1 days"));
        $warehouse = null;

        return view('report.category_report',compact('all_categories', 'warehouse', 'yesterday', 'tomorrow', 'start_date', 'end_date', 'category_id', 'lims_warehouse_list', 'data', 'lims_category_list', 'category_id', 'warehouse_id'));

    }



    public function purchaseReport(Request $request)
    {
        $data = $request->all();
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $warehouse_id = $data['warehouse_id'];
        $product_id = [];
        $variant_id = [];
        $product_name = [];
        $product_qty = [];
        $lims_product_all = Product::select('id', 'name', 'qty', 'is_variant')->where('is_active', true)->get();
        foreach ($lims_product_all as $product) {
            $lims_product_purchase_data = null;
            $variant_id_all = [];
            if($warehouse_id == 0) {
                if($product->is_variant)
                    $variant_id_all = ProductPurchase::distinct('variant_id')->where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->pluck('variant_id');
                else
                    $lims_product_purchase_data = ProductPurchase::where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->first();
            }
            else {
                if($product->is_variant)
                    $variant_id_all = DB::table('purchases')
                        ->join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')
                        ->distinct('variant_id')
                        ->where([
                            ['product_purchases.product_id', $product->id],
                            ['purchases.warehouse_id', $warehouse_id]
                        ])->whereDate('purchases.created_at','>=', $start_date)
                        ->whereDate('purchases.created_at','<=', $end_date)
                        ->pluck('variant_id');
                else
                    $lims_product_purchase_data = DB::table('purchases')
                        ->join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')->where([
                            ['product_purchases.product_id', $product->id],
                            ['purchases.warehouse_id', $warehouse_id]
                        ])->whereDate('purchases.created_at','>=', $start_date)
                        ->whereDate('purchases.created_at','<=', $end_date)
                        ->first();
            }

            if($lims_product_purchase_data) {
                $product_name[] = $product->name;
                $product_id[] = $product->id;
                $variant_id[] = null;
                if($warehouse_id == 0)
                    $product_qty[] = $product->qty;
                else
                    $product_qty[] = Product_Warehouse::where([
                        ['product_id', $product->id],
                        ['warehouse_id', $warehouse_id]
                    ])->sum('qty');
            }
            elseif(count($variant_id_all)) {
                foreach ($variant_id_all as $key => $variantId) {
                    $variant_data = Variant::find($variantId);
                    $product_name[] = $product->name.' ['.$variant_data->name.']';
                    $product_id[] = $product->id;
                    $variant_id[] = $variant_data->id;
                    if($warehouse_id == 0)
                        $product_qty[] = ProductVariant::FindExactProduct($product->id, $variant_data->id)->first()->qty;
                    else
                        $product_qty[] = Product_Warehouse::where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_data->id],
                            ['warehouse_id', $warehouse_id]
                        ])->first()->qty;

                }
            }
        }
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        return view('report.purchase_report',compact('product_id', 'variant_id', 'product_name', 'product_qty', 'start_date', 'end_date', 'lims_warehouse_list', 'warehouse_id'));
    }

    protected function showPrintPage($view, array $data, $fileName)
    {
        $data['sendStatus'] = null;
        $phone = trim((string) request()->input('send_phone'));
        if ($phone !== '') {
            $paper = (isset($data['print']) && $data['print'] === 'thermal') ? 'thermal' : 'a4';
            $data['sendStatus'] = app(\App\Support\SendReportPdf::class)->send($view, $data, $phone, $fileName, $paper);
        }

        return view($view, $data);
    }

    public function salesByDate(Request $request)
    {
        if (! $this->allowsReport(['sale-report', 'sale_report', 'daily-sale', 'daily_sale'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }

        $range = (string) $request->input('range', 'today');
        if (! in_array($range, ['today', 'week', 'month', 'year', 'custom'], true)) {
            $range = 'today';
        }
        $now = \Carbon\Carbon::now('Africa/Douala');
        $picked = true;
        if ($range === 'week') {
            $startAt = $now->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
            $endAt = $now->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
        } elseif ($range === 'month') {
            $startAt = $now->copy()->startOfMonth()->startOfDay();
            $endAt = $now->copy()->endOfMonth()->endOfDay();
        } elseif ($range === 'year') {
            $startAt = $now->copy()->startOfYear()->startOfDay();
            $endAt = $now->copy()->endOfYear()->endOfDay();
        } elseif ($range === 'custom') {
            $start_date = $this->reportDate($request->input('start_date'), '');
            $end_date = $this->reportDate($request->input('end_date'), '');
            if ($start_date === '' || $end_date === '') {
                $picked = false;
                $startAt = $now->copy()->startOfDay();
                $endAt = $now->copy()->endOfDay();
            } else {
                if ($end_date < $start_date) {
                    $swap = $start_date;
                    $start_date = $end_date;
                    $end_date = $swap;
                }
                $startAt = \Carbon\Carbon::parse($start_date, 'Africa/Douala')->startOfDay();
                $endAt = \Carbon\Carbon::parse($end_date, 'Africa/Douala')->endOfDay();
            }
        } else {
            $range = 'today';
            $startAt = $now->copy()->startOfDay();
            $endAt = $now->copy()->endOfDay();
        }
        $start_date = $startAt->toDateString();
        $end_date = $endAt->toDateString();
        $warehouseId = (int) $request->input('warehouse_id', 0);
        $snapshot = $picked
            ? $this->salesPeriodSnapshot($startAt, $endAt, null, $warehouseId)
            : ['sales' => collect(), 'products' => [], 'total' => 0, 'qty_total' => 0, 'cash' => 0, 'momo' => 0, 'due' => 0];
        $products = $snapshot['products'];
        $total = $snapshot['total'];
        $qty_total = $snapshot['qty_total'];
        $cash = $snapshot['cash'];
        $momo = $snapshot['momo'];
        $due = $snapshot['due'];
        $headings = [
            'today' => "Today's Sales",
            'week' => 'This Week',
            'month' => 'This Month',
            'year' => 'This Year',
            'custom' => 'Custom',
        ];
        $heading = $headings[$range];
        if ($range === 'custom' && $start_date === $end_date) {
            $heading = 'Sales for '.date('j M Y', strtotime($start_date));
        }
        $period = date('j M Y', strtotime($start_date));
        if ($start_date !== $end_date) {
            $period .= ' – '.date('j M Y', strtotime($end_date));
        }
        $print = (string) $request->input('print');
        if ($picked && in_array($print, ['letter', 'thermal'], true)) {
            return $this->showPrintPage('report.sales_print', compact(
                'products', 'total', 'qty_total', 'cash', 'momo', 'due', 'start_date', 'end_date', 'range', 'heading', 'period', 'print'
            ), 'sales-report.pdf');
        }

        return view('report.sales_by_date', compact(
            'products', 'total', 'qty_total', 'cash', 'momo', 'due', 'start_date', 'end_date', 'range', 'picked', 'heading', 'period', 'warehouseId'
        ));
    }

    /**
     * Product totals and cash / Mobile Money split for sales created in the period.
     */
    public function salesPeriodSnapshot($startAt, $endAt, $userId = null, $warehouseId = 0)
    {
        $zone = config('app.timezone') ?: 'UTC';
        $from = $startAt->copy()->timezone($zone)->format('Y-m-d H:i:s');
        $to = $endAt->copy()->timezone($zone)->format('Y-m-d H:i:s');
        $query = Sale::with(['products.product', 'customer'])
            ->where('created_at', '>=', $from)
            ->where('created_at', '<=', $to);
        if ($userId) {
            $query->where('user_id', $userId);
        }
        if ((int) $warehouseId > 0) {
            $query->where('warehouse_id', (int) $warehouseId);
        }
        $sales = $query->orderBy('created_at')->get();
        $products = [];
        $total = 0;
        foreach ($this->saleReportLines($sales, $this->saleVariantNames($sales)) as $line) {
            $name = trim((string) $line['product']);
            if ($name === '') {
                $name = 'Sale';
            }
            if (! isset($products[$name])) {
                $products[$name] = ['name' => $name, 'qty' => 0.0, 'total' => 0.0];
            }
            $products[$name]['qty'] += (float) $line['qty'];
            $products[$name]['total'] += (float) $line['total'];
            $total += (float) $line['total'];
        }
        uasort($products, function ($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });
        $qty_total = 0;
        foreach ($products as $row) {
            $qty_total += (float) $row['qty'];
        }
        $cash = 0;
        $momo = 0;
        $due = 0;
        foreach ($sales as $sale) {
            $gap = (float) $sale->grand_total - (float) $sale->paid_amount;
            if ($gap > 0.009) {
                $due += $gap;
            }
        }
        $saleIds = $sales->pluck('id');
        if ($saleIds->isNotEmpty()) {
            $methods = DB::table('payments')
                ->whereIn('sale_id', $saleIds->all())
                ->where('amount', '>', 0)
                ->select('paying_method', DB::raw('SUM(amount) as amount'))
                ->groupBy('paying_method')
                ->get();
            foreach ($methods as $method) {
                $name = strtolower((string) $method->paying_method);
                if (strpos($name, 'momo') !== false || strpos($name, 'orange') !== false) {
                    $momo += (float) $method->amount;
                } elseif (strpos($name, 'cash') !== false) {
                    $cash += (float) $method->amount;
                }
            }
        }

        return [
            'sales' => $sales,
            'products' => $products,
            'total' => $total,
            'qty_total' => $qty_total,
            'cash' => $cash,
            'momo' => $momo,
            'due' => $due,
        ];
    }

    public function dailySummary($year = null, $month = null)
    {
        if (! $this->allowsReport(['daily-sale', 'monthly-sale', 'sale-report'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $year = (int) $year;
        $month = (int) $month;
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }
        if ($month < 1 || $month > 12) {
            $month = (int) date('n');
        }
        $start = \Carbon\Carbon::create($year, $month, 1, 0, 0, 0, 'Africa/Douala')->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();
        $snap = $this->salesPeriodSnapshot($start, $end);
        $days = [];
        $count = (int) $start->daysInMonth;
        for ($day = 1; $day <= $count; $day++) {
            $date = $start->copy()->day($day);
            $key = $date->toDateString();
            $days[$key] = [
                'label' => $date->format('D j M'),
                'sales' => 0,
                'cash' => 0,
                'momo' => 0,
                'due' => 0,
                'customers' => 0,
                'orders' => 0,
                'url' => route('report.sales', [
                    'range' => 'custom',
                    'start_date' => $key,
                    'end_date' => $key,
                ]),
            ];
        }
        $saleDay = [];
        $customerSets = [];
        foreach ($snap['sales'] as $sale) {
            $key = \Carbon\Carbon::parse($sale->created_at)->timezone('Africa/Douala')->toDateString();
            if (! isset($days[$key])) {
                continue;
            }
            $saleDay[(int) $sale->id] = $key;
            if ((int) $sale->sale_status === 3) {
                continue;
            }
            $days[$key]['orders']++;
            $gap = (float) $sale->grand_total - (float) $sale->paid_amount;
            if ($gap > 0.009) {
                $days[$key]['due'] += $gap;
            }
            $customerId = (int) $sale->customer_id;
            if ($customerId > 0) {
                $customerSets[$key][$customerId] = true;
            }
        }
        foreach ($customerSets as $key => $set) {
            $days[$key]['customers'] = count($set);
        }
        foreach ($this->saleReportLines($snap['sales'], $this->saleVariantNames($snap['sales'])) as $line) {
            $stamp = isset($line['date']) ? substr((string) $line['date'], 0, 10) : '';
            if (! preg_match('/^\d{2}-\d{2}-\d{4}$/', $stamp)) {
                continue;
            }
            $key = \Carbon\Carbon::createFromFormat('d-m-Y', $stamp, 'Africa/Douala')->toDateString();
            if (isset($days[$key])) {
                $days[$key]['sales'] += (float) $line['total'];
            }
        }
        $ids = array_keys($saleDay);
        if ($ids) {
            $payments = DB::table('payments')
                ->whereIn('sale_id', $ids)
                ->where('amount', '>', 0)
                ->get(['sale_id', 'paying_method', 'amount']);
            foreach ($payments as $payment) {
                $key = isset($saleDay[(int) $payment->sale_id]) ? $saleDay[(int) $payment->sale_id] : null;
                if (! $key || ! isset($days[$key])) {
                    continue;
                }
                $method = strtolower((string) $payment->paying_method);
                if (strpos($method, 'cash') !== false) {
                    $days[$key]['cash'] += (float) $payment->amount;
                }
                if (strpos($method, 'momo') !== false || strpos($method, 'orange') !== false) {
                    $days[$key]['momo'] += (float) $payment->amount;
                }
            }
        }
        $prev = $start->copy()->subMonth();
        $next = $start->copy()->addMonth();
        $now = \Carbon\Carbon::now('Africa/Douala');

        return view('report.daily_summary', [
            'days' => array_values($days),
            'title' => $start->format('F Y'),
            'prevUrl' => route('report.dailySummary', ['year' => $prev->year, 'month' => $prev->month]),
            'nextUrl' => $next->gt($now->copy()->endOfMonth()) ? null : route('report.dailySummary', ['year' => $next->year, 'month' => $next->month]),
        ]);
    }

    public function yearlySale()
    {
        if (! $this->allowsReport(['daily-sale', 'monthly-sale', 'sale-report'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $rows = [];
        $year = (int) date('Y');
        for ($i = 0; $i < 5; $i++) {
            $y = $year - $i;
            $start = \Carbon\Carbon::create($y, 1, 1, 0, 0, 0, 'Africa/Douala')->startOfDay();
            $end = \Carbon\Carbon::create($y, 12, 31, 0, 0, 0, 'Africa/Douala')->endOfDay();
            $snap = $this->salesPeriodSnapshot($start, $end);
            $rows[] = [
                'year' => $y,
                'total' => $snap['total'],
                'cash' => $snap['cash'],
                'momo' => $snap['momo'],
                'due' => $snap['due'],
                'url' => route('report.sales', [
                    'range' => 'custom',
                    'start_date' => $y.'-01-01',
                    'end_date' => $y.'-12-31',
                ]),
            ];
        }

        return view('report.yearly_sale', compact('rows'));
    }

    public function customerSummary(Request $request)
    {
        if (! $this->allowsReport(['customer-report', 'customer_report', 'sale-report', 'sale_report'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->reportWindow($request, 'month');
        $snap = $window['picked']
            ? $this->salesPeriodSnapshot($window['startAt'], $window['endAt'])
            : ['sales' => collect()];
        $customers = [];
        foreach ($snap['sales'] as $sale) {
            $id = (int) $sale->customer_id;
            if (! isset($customers[$id])) {
                $name = $sale->customer ? $sale->customer->name : 'Walk-in';
                $customers[$id] = ['name' => $name, 'amount' => 0.0, 'orders' => 0, 'items' => []];
            }
            $customers[$id]['amount'] += (float) $sale->grand_total;
            $customers[$id]['orders']++;
            foreach ($sale->products as $line) {
                $item = $line->product ? $line->product->name : 'Item';
                if (! isset($customers[$id]['items'][$item])) {
                    $customers[$id]['items'][$item] = 0;
                }
                $customers[$id]['items'][$item] += (float) $line->qty;
            }
        }
        uasort($customers, function ($a, $b) {
            if ($a['amount'] == $b['amount']) {
                return $b['orders'] - $a['orders'];
            }

            return $a['amount'] < $b['amount'] ? 1 : -1;
        });
        $range = $window['range'];
        $heading = 'Customers · '.$window['heading'];
        $period = $window['period'];
        $start_date = $window['start_date'];
        $end_date = $window['end_date'];
        $print = (string) $request->input('print');
        if (in_array($print, ['letter', 'thermal'], true)) {
            $lines = [];
            foreach ($customers as $row) {
                $bits = [];
                foreach ($row['items'] as $item => $qty) {
                    $bits[] = $item.' × '.(abs($qty - round($qty)) < 0.001 ? (int) round($qty) : $qty);
                }
                $lines[] = [$row['name'], number_format($row['amount'], 0, '.', ','), $row['orders'], implode(', ', $bits)];
            }

            return $this->showPrintPage('report.summary_print', [
                'print' => $print,
                'heading' => $heading,
                'period' => $period,
                'columns' => ['Customer', 'Spent', 'Visits', 'Items'],
                'lines' => $lines,
                'back' => route('report.customers', ['range' => $range]),
            ], 'customer-report.pdf');
        }

        return view('report.customer_summary', compact('customers', 'range', 'heading', 'period', 'start_date', 'end_date'));
    }

    public function staffSummary(Request $request)
    {
        if (! $this->allowsReport(['user-report', 'user_report'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->reportWindow($request, 'month');
        $from = $window['startAt']->copy()->timezone(config('app.timezone') ?: 'UTC')->format('Y-m-d H:i:s');
        $to = $window['endAt']->copy()->timezone(config('app.timezone') ?: 'UTC')->format('Y-m-d H:i:s');
        $waiters = $this->staffRows('waiter');
        $barStaff = $this->staffRows('bar');
        $kitchen = $this->staffRows('restaurant');
        $sales = Sale::with('customer')->where('created_at', '>=', $from)->where('created_at', '<=', $to)->get();
        $waiterIds = [];
        foreach ($waiters as $row) {
            $waiterIds[$row['id']] = true;
        }
        $orderWaiter = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('restaurant_orders')) {
            $orders = DB::table('restaurant_orders')->whereIn('sale_id', $sales->pluck('id')->all() ?: [0])->get();
            foreach ($orders as $order) {
                $chosen = 0;
                if (! empty($order->waitress_user_id) && isset($waiterIds[(int) $order->waitress_user_id])) {
                    $chosen = (int) $order->waitress_user_id;
                } elseif (! empty($order->placed_by_user_id) && isset($waiterIds[(int) $order->placed_by_user_id])) {
                    $chosen = (int) $order->placed_by_user_id;
                }
                if ($chosen) {
                    $orderWaiter[(int) $order->sale_id] = $chosen;
                }
            }
        }
        foreach ($sales as $sale) {
            $uid = isset($orderWaiter[$sale->id]) ? $orderWaiter[$sale->id] : (int) $sale->user_id;
            if (! isset($waiterIds[$uid])) {
                continue;
            }
            foreach ($waiters as $key => $row) {
                if ($row['id'] !== $uid) {
                    continue;
                }
                $waiters[$key]['orders']++;
                $waiters[$key]['worth'] += (float) $sale->grand_total;
                if ($sale->customer_id) {
                    $waiters[$key]['customers'][$sale->customer_id] = true;
                }
            }
        }
        $this->stationWork($barStaff, $from, $to, ['bar', 'coffee']);
        $this->stationWork($kitchen, $from, $to, ['restaurant']);
        $sections = [
            ['key' => 'waiter', 'title' => 'Waiters', 'people' => $this->finishStaff($waiters), 'show_worth' => true],
            ['key' => 'bar', 'title' => 'Bar', 'people' => $this->finishStaff($barStaff), 'show_worth' => false],
            ['key' => 'restaurant', 'title' => 'Restaurant', 'people' => $this->finishStaff($kitchen), 'show_worth' => false],
        ];
        $range = $window['range'];
        $heading = 'Staff · '.$window['heading'];
        $period = $window['period'];
        $print = (string) $request->input('print');
        if (in_array($print, ['letter', 'thermal'], true)) {
            $lines = [];
            foreach ($sections as $section) {
                $lines[] = [$section['title'], '', '', ''];
                foreach ($section['people'] as $person) {
                    $lines[] = [
                        $person['name'],
                        $person['orders'],
                        $section['show_worth'] ? number_format($person['worth'], 0, '.', ',') : '—',
                        $person['served'],
                    ];
                }
            }

            return $this->showPrintPage('report.summary_print', [
                'print' => $print,
                'heading' => $heading,
                'period' => $period,
                'columns' => ['Name', 'Orders', 'Worth', 'Customers'],
                'lines' => $lines,
                'back' => route('report.staff', ['range' => $range]),
            ], 'staff-report.pdf');
        }

        return view('report.staff_summary', compact('sections', 'range', 'heading', 'period'));
    }

    public function paymentSummary(Request $request)
    {
        if (! $this->allowsReport(['payment-report', 'payment_report'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $range = (string) $request->input('range', 'day');
        if (! in_array($range, ['day', 'month', 'year', 'customer'], true)) {
            $range = 'day';
        }
        $now = \Carbon\Carbon::now('Africa/Douala');
        $rows = [];
        $cards = ['total' => 0, 'cash' => 0, 'momo' => 0];
        $heading = 'Payments';
        if ($range === 'day') {
            $heading = 'Payments by day · '.$now->format('F Y');
            $start = $now->copy()->startOfMonth();
            $days = (int) $start->daysInMonth;
            for ($d = 1; $d <= $days; $d++) {
                $day = $start->copy()->day($d);
                $bucket = $this->collectBuckets($day->copy()->startOfDay(), $day->copy()->endOfDay());
                $rows[] = [
                    'label' => $day->format('j M'),
                    'cash' => $bucket['cash'],
                    'momo' => $bucket['momo'],
                    'total' => $bucket['total'],
                    'url' => route('report.sales', [
                        'range' => 'custom',
                        'start_date' => $day->toDateString(),
                        'end_date' => $day->toDateString(),
                    ]),
                ];
                $cards['cash'] += $bucket['cash'];
                $cards['momo'] += $bucket['momo'];
                $cards['total'] += $bucket['total'];
            }
        } elseif ($range === 'month') {
            $heading = 'Payments by month · '.$now->year;
            for ($m = 1; $m <= 12; $m++) {
                $start = \Carbon\Carbon::create($now->year, $m, 1, 0, 0, 0, 'Africa/Douala')->startOfDay();
                $bucket = $this->collectBuckets($start, $start->copy()->endOfMonth());
                $rows[] = [
                    'label' => $start->format('F'),
                    'cash' => $bucket['cash'],
                    'momo' => $bucket['momo'],
                    'total' => $bucket['total'],
                    'url' => '',
                ];
                $cards['cash'] += $bucket['cash'];
                $cards['momo'] += $bucket['momo'];
                $cards['total'] += $bucket['total'];
            }
        } elseif ($range === 'year') {
            $heading = 'Payments by year';
            for ($i = 0; $i < 5; $i++) {
                $y = (int) $now->year - $i;
                $start = \Carbon\Carbon::create($y, 1, 1, 0, 0, 0, 'Africa/Douala')->startOfDay();
                $bucket = $this->collectBuckets($start, $start->copy()->endOfYear());
                $rows[] = [
                    'label' => (string) $y,
                    'cash' => $bucket['cash'],
                    'momo' => $bucket['momo'],
                    'total' => $bucket['total'],
                    'url' => '',
                ];
                $cards['cash'] += $bucket['cash'];
                $cards['momo'] += $bucket['momo'];
                $cards['total'] += $bucket['total'];
            }
        } else {
            $window = $this->reportWindow($request, 'month');
            $heading = 'Payments by customer · '.$window['heading'];
            $from = $window['startAt']->copy()->timezone(config('app.timezone') ?: 'UTC')->format('Y-m-d H:i:s');
            $to = $window['endAt']->copy()->timezone(config('app.timezone') ?: 'UTC')->format('Y-m-d H:i:s');
            $payments = DB::table('payments')
                ->join('sales', 'sales.id', '=', 'payments.sale_id')
                ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
                ->where('payments.amount', '>', 0)
                ->where('payments.created_at', '>=', $from)
                ->where('payments.created_at', '<=', $to)
                ->get(['payments.amount', 'payments.paying_method', 'customers.name as customer_name']);
            $grouped = [];
            foreach ($payments as $payment) {
                $name = trim((string) $payment->customer_name) !== '' ? $payment->customer_name : 'Walk-in';
                if (! isset($grouped[$name])) {
                    $grouped[$name] = ['label' => $name, 'cash' => 0, 'momo' => 0, 'total' => 0, 'url' => ''];
                }
                $kind = $this->payKind($payment->paying_method);
                $grouped[$name][$kind] += (float) $payment->amount;
                $grouped[$name]['total'] += (float) $payment->amount;
            }
            uasort($grouped, function ($a, $b) {
                return $a['total'] < $b['total'] ? 1 : -1;
            });
            $rows = array_values($grouped);
            foreach ($rows as $row) {
                $cards['cash'] += $row['cash'];
                $cards['momo'] += $row['momo'];
                $cards['total'] += $row['total'];
            }
        }
        $print = (string) $request->input('print');
        if (in_array($print, ['letter', 'thermal'], true)) {
            $lines = [];
            foreach ($rows as $row) {
                $lines[] = [
                    $row['label'],
                    number_format($row['total'], 0, '.', ','),
                    number_format($row['cash'], 0, '.', ','),
                    number_format($row['momo'], 0, '.', ','),
                ];
            }

            return $this->showPrintPage('report.summary_print', [
                'print' => $print,
                'heading' => $heading,
                'period' => '',
                'columns' => ['Name', 'Collected', 'Cash', 'MoMo / OM'],
                'lines' => $lines,
                'back' => route('report.payments', ['range' => $range]),
            ], 'payments-report.pdf');
        }

        return view('report.payment_summary', compact('rows', 'cards', 'range', 'heading'));
    }

    protected function reportWindow(Request $request, $default = 'today')
    {
        $range = (string) $request->input('range', $default);
        if (! in_array($range, ['today', 'week', 'month', 'year', 'custom'], true)) {
            $range = $default;
        }
        $now = \Carbon\Carbon::now('Africa/Douala');
        $picked = true;
        if ($range === 'week') {
            $startAt = $now->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
            $endAt = $now->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
        } elseif ($range === 'month') {
            $startAt = $now->copy()->startOfMonth()->startOfDay();
            $endAt = $now->copy()->endOfMonth()->endOfDay();
        } elseif ($range === 'year') {
            $startAt = $now->copy()->startOfYear()->startOfDay();
            $endAt = $now->copy()->endOfYear()->endOfDay();
        } elseif ($range === 'custom') {
            $start_date = $this->reportDate($request->input('start_date'), '');
            $end_date = $this->reportDate($request->input('end_date'), '');
            if ($start_date === '' || $end_date === '') {
                $picked = false;
                $startAt = $now->copy()->startOfDay();
                $endAt = $now->copy()->endOfDay();
            } else {
                if ($end_date < $start_date) {
                    $swap = $start_date;
                    $start_date = $end_date;
                    $end_date = $swap;
                }
                $startAt = \Carbon\Carbon::parse($start_date, 'Africa/Douala')->startOfDay();
                $endAt = \Carbon\Carbon::parse($end_date, 'Africa/Douala')->endOfDay();
            }
        } else {
            $range = 'today';
            $startAt = $now->copy()->startOfDay();
            $endAt = $now->copy()->endOfDay();
        }
        $start_date = $startAt->toDateString();
        $end_date = $endAt->toDateString();
        $labels = [
            'today' => "Today's Sales",
            'week' => 'This Week',
            'month' => 'This Month',
            'year' => 'This Year',
            'custom' => 'Custom',
        ];
        $period = date('j M Y', strtotime($start_date));
        if ($start_date !== $end_date) {
            $period .= ' – '.date('j M Y', strtotime($end_date));
        }

        return [
            'range' => $range,
            'picked' => $picked,
            'startAt' => $startAt,
            'endAt' => $endAt,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'heading' => $labels[$range],
            'period' => $period,
        ];
    }

    protected function allowsReport($names)
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if ($user->isSuperAdmin() || $user->hasFullAdminAccess()) {
            return true;
        }
        $role = Role::find($user->role_id);
        if (! $role) {
            return false;
        }
        foreach ((array) $names as $name) {
            try {
                if ($role->hasPermissionTo($name)) {
                    return true;
                }
            } catch (\Throwable $e) {
            }
        }

        return false;
    }

    protected function staffRows($roleName)
    {
        $roleIds = DB::table('roles')->whereRaw('LOWER(name) = ?', [strtolower($roleName)])->pluck('id');
        $users = User::where('is_active', true)->whereIn('role_id', $roleIds)->orderBy('name')->get();
        $rows = [];
        foreach ($users as $user) {
            $rows[] = [
                'id' => (int) $user->id,
                'name' => $user->name,
                'orders' => 0,
                'worth' => 0.0,
                'customers' => [],
            ];
        }

        return $rows;
    }

    protected function stationWork(&$people, $from, $to, array $lanes)
    {
        if (! $people || ! \Illuminate\Support\Facades\Schema::hasTable('restaurant_order_items')) {
            return;
        }
        $ids = [];
        foreach ($people as $person) {
            $ids[$person['id']] = true;
        }
        $items = DB::table('restaurant_order_items as i')
            ->join('restaurant_orders as o', 'o.id', '=', 'i.restaurant_order_id')
            ->join('sales as s', 's.id', '=', 'o.sale_id')
            ->whereIn('i.lane', $lanes)
            ->where('i.status', '<>', 'rejected')
            ->where('s.created_at', '>=', $from)
            ->where('s.created_at', '<=', $to)
            ->get(['i.ready_by', 'i.accepted_by', 'o.id as order_id', 's.customer_id']);
        $seen = [];
        foreach ($items as $item) {
            $uid = (int) ($item->ready_by ?: $item->accepted_by);
            if (! isset($ids[$uid])) {
                continue;
            }
            $key = $uid.'-'.$item->order_id;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            foreach ($people as $index => $person) {
                if ($person['id'] !== $uid) {
                    continue;
                }
                $people[$index]['orders']++;
                if ($item->customer_id) {
                    $people[$index]['customers'][$item->customer_id] = true;
                }
            }
        }
    }

    protected function finishStaff(array $people)
    {
        foreach ($people as $index => $person) {
            $people[$index]['served'] = count($person['customers']);
        }
        usort($people, function ($a, $b) {
            if ($a['orders'] === $b['orders']) {
                return $a['worth'] < $b['worth'] ? 1 : -1;
            }

            return $a['orders'] < $b['orders'] ? 1 : -1;
        });

        return $people;
    }

    protected function collectBuckets($startAt, $endAt)
    {
        $zone = config('app.timezone') ?: 'UTC';
        $from = $startAt->copy()->timezone($zone)->format('Y-m-d H:i:s');
        $to = $endAt->copy()->timezone($zone)->format('Y-m-d H:i:s');
        $payments = DB::table('payments')
            ->whereNotNull('sale_id')
            ->where('amount', '>', 0)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<=', $to)
            ->get(['amount', 'paying_method']);
        $cash = 0;
        $momo = 0;
        $total = 0;
        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $total += $amount;
            $kind = $this->payKind($payment->paying_method);
            if ($kind === 'cash' || $kind === 'momo') {
                ${$kind} += $amount;
            }
        }

        return ['cash' => $cash, 'momo' => $momo, 'total' => $total];
    }

    public function orderLifecycle(Request $request)
    {
        $user = Auth::user();
        if (\App\Services\Restaurant\RestaurantAccess::hidesOrderLog($user)) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $kitchen = \App\Services\Restaurant\RestaurantAccess::can($user, 'order-logs')
            || \App\Services\Restaurant\RestaurantAccess::can($user, 'kitchen-orders')
            || \App\Services\Restaurant\RestaurantAccess::can($user, 'bar-orders');
        if (! $kitchen && ! $this->allowsReport(['sale-report', 'daily-sale'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->reportWindow($request, 'today');
        $from = $window['startAt']->copy()->timezone(config('app.timezone') ?: 'UTC')->format('Y-m-d H:i:s');
        $to = $window['endAt']->copy()->timezone(config('app.timezone') ?: 'UTC')->format('Y-m-d H:i:s');
        $items = \App\RestaurantOrderItem::with(['order.sale'])
            ->where('status', '<>', 'rejected')
            ->whereHas('order', function ($query) use ($from, $to) {
                $query->where('created_at', '>=', $from)->where('created_at', '<=', $to);
            })
            ->orderByDesc('id')
            ->get();
        $groups = [];
        $lines = [];
        foreach ($items as $item) {
            $order = $item->order;
            $placed = $order ? $order->created_at : null;
            $accept = ($placed && $item->accepted_at) ? $placed->diffInMinutes($item->accepted_at) : null;
            $deliver = ($placed && $item->delivered_at) ? $placed->diffInMinutes($item->delivered_at) : null;
            $name = trim((string) $item->product_name) !== '' ? $item->product_name : 'Item';
            if (! isset($groups[$name])) {
                $groups[$name] = ['name' => $name, 'accept' => [], 'deliver' => []];
            }
            if ($accept !== null) {
                $groups[$name]['accept'][] = $accept;
            }
            if ($deliver !== null) {
                $groups[$name]['deliver'][] = $deliver;
            }
            if (count($lines) < 200) {
                $lines[] = [
                    'when' => $placed ? $placed->format('j M H:i') : '',
                    'reference' => $order && $order->sale ? $order->sale->reference_no : '',
                    'item' => $name,
                    'qty' => $item->qty,
                    'accept' => $accept,
                    'deliver' => $deliver,
                    'status' => $item->status,
                ];
            }
        }
        $products = [];
        foreach ($groups as $group) {
            $products[] = [
                'name' => $group['name'],
                'orders' => count($group['deliver']),
                'accept' => $this->averageMinutes($group['accept']),
                'deliver' => $this->averageMinutes($group['deliver']),
            ];
        }
        usort($products, function ($a, $b) {
            if ($a['orders'] === $b['orders']) {
                return strcasecmp($a['name'], $b['name']);
            }

            return $a['orders'] < $b['orders'] ? 1 : -1;
        });
        $range = $window['range'];
        $heading = 'Order lifecycle · '.$window['heading'];
        $period = $window['period'];
        $print = (string) $request->input('print');
        if (in_array($print, ['letter', 'thermal'], true)) {
            $printLines = [];
            foreach ($products as $product) {
                $printLines[] = [
                    $product['name'],
                    $product['orders'],
                    $product['accept'] === null ? '—' : $product['accept'].' min',
                    $product['deliver'] === null ? '—' : $product['deliver'].' min',
                ];
            }

            return $this->showPrintPage('report.summary_print', [
                'print' => $print,
                'heading' => $heading,
                'period' => $period,
                'columns' => ['Dish', 'Delivered', 'Avg to accept', 'Avg to deliver'],
                'lines' => $printLines,
                'back' => route('report.orderLifecycle', ['range' => $range]),
            ], 'order-lifecycle.pdf');
        }

        return view('report.order_lifecycle', compact('products', 'lines', 'range', 'heading', 'period'));
    }

    public function tableSummary(Request $request)
    {
        if (! $this->allowsReport(['sale-report', 'daily-sale', 'tables-index'])) {
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
        }
        $window = $this->reportWindow($request, 'today');
        $board = \App\Support\TableBoard::summary($window['startAt'], $window['endAt']);
        $range = $window['range'];
        $heading = 'Tables · '.$window['heading'];
        $period = $window['period'];
        $print = (string) $request->input('print');
        if (in_array($print, ['letter', 'thermal'], true)) {
            $lines = [];
            foreach ($board['rows'] as $row) {
                $lines[] = [
                    $row['rank'].'. '.$row['name'],
                    number_format($row['sold'], 0, '.', ','),
                    number_format($row['paid'], 0, '.', ','),
                    number_format($row['pending'], 0, '.', ','),
                    $row['bills'],
                ];
            }

            return $this->showPrintPage('report.summary_print', [
                'print' => $print,
                'heading' => $heading,
                'period' => $period,
                'columns' => ['Table', 'Sold', 'Paid', 'Pending', 'Bills'],
                'lines' => $lines,
                'back' => route('report.tables', ['range' => $range]),
            ], 'table-report.pdf');
        }

        return view('report.table_summary', [
            'rows' => $board['rows'],
            'cards' => $board,
            'range' => $range,
            'heading' => $heading,
            'period' => $period,
        ]);
    }

    protected function averageMinutes(array $values)
    {
        if (! $values) {
            return null;
        }

        return (int) round(array_sum($values) / count($values));
    }

    protected function payKind($method)
    {
        $name = strtolower((string) $method);
        if (strpos($name, 'momo') !== false || strpos($name, 'orange') !== false) {
            return 'momo';
        }
        if (strpos($name, 'cash') !== false) {
            return 'cash';
        }

        return 'other';
    }

    protected function saleReportLines($sales, array $variantNames)
    {
        $rows = [];
        foreach ($sales as $sale) {
            $warehouse = $sale->warehouse ? $sale->warehouse->name : '';
            $when = date('d-m-Y H:i', strtotime($sale->created_at));
            $products = $sale->products;
            if ($products->isEmpty()) {
                $rows[] = [
                    'date' => $when,
                    'reference' => $sale->reference_no,
                    'product' => '',
                    'qty' => (float) $sale->total_qty,
                    'price' => 0,
                    'warehouse' => $warehouse,
                    'total' => (float) $sale->grand_total,
                ];
                continue;
            }
            foreach ($products as $line) {
                $qty = (float) $line->qty;
                $amount = (float) $line->total;
                $price = (float) $line->net_unit_price;
                if ($price <= 0 && $qty > 0 && $amount > 0) {
                    $price = $amount / $qty;
                }
                if ($amount <= 0 && $price > 0) {
                    $amount = $price * $qty;
                }
                if ($amount <= 0 && $products->count() === 1) {
                    $amount = (float) $sale->grand_total;
                    $price = $qty > 0 ? $amount / $qty : $amount;
                }
                if ($qty <= 0 && $amount <= 0) {
                    continue;
                }
                $name = $line->product ? $line->product->name : 'Item';
                if ($line->variant_id && isset($variantNames[$line->variant_id])) {
                    $name .= ' ['.$variantNames[$line->variant_id].']';
                }
                $rows[] = [
                    'date' => $when,
                    'reference' => $sale->reference_no,
                    'product' => $name,
                    'qty' => $qty,
                    'price' => $price,
                    'warehouse' => $warehouse,
                    'total' => $amount,
                ];
            }
        }

        return $rows;
    }

    protected function reportDate($value, $fallback)
    {
        $raw = trim((string) $value);
        if ($raw === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $fallback;
        }
        $time = strtotime($raw);

        return $time ? date('Y-m-d', $time) : $fallback;
    }

    protected function saleVariantNames($sales)
    {
        $ids = [];
        foreach ($sales as $sale) {
            foreach ($sale->products as $line) {
                if ($line->variant_id) {
                    $ids[] = $line->variant_id;
                }
            }
        }
        if (! $ids) {
            return [];
        }

        return Variant::whereIn('id', array_unique($ids))->pluck('name', 'id')->all();
    }

    protected function downloadSalesCsv(array $lines, $start_date, $end_date)
    {
        $filename = 'sales-'.$start_date.'-to-'.$end_date.'.csv';

        return response()->streamDownload(function () use ($lines) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Reference', 'Product', 'Qty', 'Price', 'Warehouse', 'Total']);
            foreach ($lines as $line) {
                fputcsv($out, [
                    $line['date'],
                    $line['reference'],
                    $line['product'],
                    $line['qty'],
                    $line['price'],
                    $line['warehouse'],
                    $line['total'],
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function saleReport(Request $request)
    {
        $data = $request->all();
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $warehouse_id = $data['warehouse_id'];
        $product_id = [];
        $variant_id = [];
        $product_name = [];
        $product_qty = [];
        $lims_product_all = Product::select('id', 'name', 'qty', 'is_variant')->where('is_active', true)->get();

        foreach ($lims_product_all as $product) {
            $lims_product_sale_data = null;
            $variant_id_all = [];
            if($warehouse_id == 0){
                if($product->is_variant)
                    $variant_id_all = Product_Sale::distinct('variant_id')->where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->pluck('variant_id');
                else
                    $lims_product_sale_data = Product_Sale::where('product_id', $product->id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->first();
            }
            else {
                if($product->is_variant)
                    $variant_id_all = DB::table('sales')
                        ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')
                        ->distinct('variant_id')
                        ->where([
                            ['product_sales.product_id', $product->id],
                            ['sales.warehouse_id', $warehouse_id]
                        ])->whereDate('sales.created_at','>=', $start_date)
                        ->whereDate('sales.created_at','<=', $end_date)
                        ->pluck('variant_id');
                else
                    $lims_product_sale_data = DB::table('sales')
                        ->join('product_sales', 'sales.id', '=', 'product_sales.sale_id')->where([
                            ['product_sales.product_id', $product->id],
                            ['sales.warehouse_id', $warehouse_id]
                        ])->whereDate('sales.created_at','>=', $start_date)
                        ->whereDate('sales.created_at','<=', $end_date)
                        ->first();
            }
            if($lims_product_sale_data) {
                $product_name[] = $product->name;
                $product_id[] = $product->id;
                $variant_id[] = null;
                if($warehouse_id == 0)
                    $product_qty[] = $product->qty;
                else {
                    $product_qty[] = Product_Warehouse::where([
                        ['product_id', $product->id],
                        ['warehouse_id', $warehouse_id]
                    ])->sum('qty');
                }
            }
            elseif(count($variant_id_all)) {
                foreach ($variant_id_all as $key => $variantId) {
                    $variant_data = Variant::find($variantId);
                    $product_name[] = $product->name.' ['.$variant_data->name.']';
                    $product_id[] = $product->id;
                    $variant_id[] = $variant_data->id;
                    if($warehouse_id == 0)
                        $product_qty[] = ProductVariant::FindExactProduct($product->id, $variant_data->id)->first()->qty;
                    else
                        $product_qty[] = Product_Warehouse::where([
                            ['product_id', $product->id],
                            ['variant_id', $variant_data->id],
                            ['warehouse_id', $warehouse_id]
                        ])->first()->qty;

                }
            }
        }
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        return view('report.sale_report',compact('product_id', 'variant_id', 'product_name', 'product_qty', 'start_date', 'end_date', 'lims_warehouse_list','warehouse_id'));
    }

    public function paymentReportByDate(Request $request)
    {
        $data = $request->all();
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];

        $lims_payment_data = Payment::whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();
        return view('report.payment_report',compact('lims_payment_data', 'start_date', 'end_date'));
    }

    public function warehouseReport(Request $request)
    {
        $data = $request->all();
        $warehouse_id = $data['warehouse_id'];
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];

        $lims_purchase_data = Purchase::where('warehouse_id', $warehouse_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_sale_data = Sale::with('customer')->where('warehouse_id', $warehouse_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_quotation_data = Quotation::with('customer')->where('warehouse_id', $warehouse_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_return_data = Returns::with('customer', 'biller')->where('warehouse_id', $warehouse_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_expense_data = Expense::with('expenseCategory')->where('warehouse_id', $warehouse_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();

        $lims_product_purchase_data = [];
        $lims_product_sale_data = [];
        $lims_product_quotation_data = [];
        $lims_product_return_data = [];

        foreach ($lims_purchase_data as $key => $purchase) {
            $lims_product_purchase_data[$key] = ProductPurchase::where('purchase_id', $purchase->id)->get();
        }
        foreach ($lims_sale_data as $key => $sale) {
            $lims_product_sale_data[$key] = Product_Sale::where('sale_id', $sale->id)->get();
        }
        foreach ($lims_quotation_data as $key => $quotation) {
            $lims_product_quotation_data[$key] = ProductQuotation::where('quotation_id', $quotation->id)->get();
        }
        foreach ($lims_return_data as $key => $return) {
            $lims_product_return_data[$key] = ProductReturn::where('return_id', $return->id)->get();
        }
        $lims_warehouse_list = Warehouse::where('is_active', true)->get();
        return view('report.warehouse_report', compact('warehouse_id', 'start_date', 'end_date', 'lims_purchase_data', 'lims_product_purchase_data', 'lims_sale_data', 'lims_product_sale_data', 'lims_warehouse_list', 'lims_quotation_data', 'lims_product_quotation_data', 'lims_return_data', 'lims_product_return_data', 'lims_expense_data'));
    }

    public function userReport(Request $request)
    {
        $data = $request->all();
        $user_id = $data['user_id'];
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $lims_product_sale_data = [];
        $lims_product_purchase_data = [];
        $lims_product_quotation_data = [];
        $lims_product_transfer_data = [];

        $lims_sale_data = Sale::with('customer', 'warehouse')->where('user_id', $user_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_purchase_data = Purchase::with('warehouse')->where('user_id', $user_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_quotation_data = Quotation::with('customer', 'warehouse')->where('user_id', $user_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_transfer_data = Transfer::with('fromWarehouse', 'toWarehouse')->where('user_id', $user_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_payment_data = DB::table('payments')
            ->where('user_id', $user_id)
            ->whereDate('payments.created_at', '>=' , $start_date)
            ->whereDate('payments.created_at', '<=' , $end_date)
            ->orderBy('created_at', 'desc')
            ->get();
        $lims_expense_data = Expense::with('warehouse', 'expenseCategory')->where('user_id', $user_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_payroll_data = Payroll::with('employee')->where('user_id', $user_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();

        foreach ($lims_sale_data as $key => $sale) {
            $lims_product_sale_data[$key] = Product_Sale::where('sale_id', $sale->id)->get();
        }
        foreach ($lims_purchase_data as $key => $purchase) {
            $lims_product_purchase_data[$key] = ProductPurchase::where('purchase_id', $purchase->id)->get();
        }
        foreach ($lims_quotation_data as $key => $quotation) {
            $lims_product_quotation_data[$key] = ProductQuotation::where('quotation_id', $quotation->id)->get();
        }
        foreach ($lims_transfer_data as $key => $transfer) {
            $lims_product_transfer_data[$key] = ProductTransfer::where('transfer_id', $transfer->id)->get();
        }

        $lims_user_list = User::where('is_active', true)->get();
        return view('report.user_report', compact('lims_sale_data','user_id', 'start_date', 'end_date', 'lims_product_sale_data', 'lims_payment_data', 'lims_user_list', 'lims_purchase_data', 'lims_product_purchase_data', 'lims_quotation_data', 'lims_product_quotation_data', 'lims_transfer_data', 'lims_product_transfer_data', 'lims_expense_data', 'lims_payroll_data') );
    }

    public function customerReport(Request $request)
    {
        $data = $request->all();
        $customer_id = $data['customer_id'];
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $lims_sale_data = Sale::with('warehouse')->where('customer_id', $customer_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_quotation_data = Quotation::with('warehouse')->where('customer_id', $customer_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_return_data = Returns::with('warehouse', 'biller')->where('customer_id', $customer_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_payment_data = DB::table('payments')
            ->join('sales', 'payments.sale_id', '=', 'sales.id')
            ->where('customer_id', $customer_id)
            ->whereDate('payments.created_at', '>=' , $start_date)
            ->whereDate('payments.created_at', '<=' , $end_date)
            ->select('payments.*', 'sales.reference_no as sale_reference')
            ->orderBy('payments.created_at', 'desc')
            ->get();

        $lims_product_sale_data = [];
        $lims_product_quotation_data = [];
        $lims_product_return_data = [];

        foreach ($lims_sale_data as $key => $sale) {
            $lims_product_sale_data[$key] = Product_Sale::where('sale_id', $sale->id)->get();
        }
        foreach ($lims_quotation_data as $key => $quotation) {
            $lims_product_quotation_data[$key] = ProductQuotation::where('quotation_id', $quotation->id)->get();
        }
        foreach ($lims_return_data as $key => $return) {
            $lims_product_return_data[$key] = ProductReturn::where('return_id', $return->id)->get();
        }
        $lims_customer_list = Customer::where('is_active', true)->get();
        $customer_name = Customer::where('id', $customer_id)->first()->name;
        return view('report.customer_report', compact('lims_sale_data','customer_id', 'start_date', 'end_date', 'lims_product_sale_data', 'lims_payment_data', 'lims_customer_list', 'lims_quotation_data', 'lims_product_quotation_data', 'lims_return_data', 'lims_product_return_data', 'customer_name'));
    }

    public function supplierReport(Request $request)
    {
        $data = $request->all();
        $supplier_id = $data['supplier_id'];
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $lims_purchase_data = Purchase::with('warehouse')->where('supplier_id', $supplier_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_quotation_data = Quotation::with('warehouse', 'customer')->where('supplier_id', $supplier_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_return_data = ReturnPurchase::with('warehouse')->where('supplier_id', $supplier_id)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->orderBy('created_at', 'desc')->get();
        $lims_payment_data = DB::table('payments')
            ->join('purchases', 'payments.purchase_id', '=', 'purchases.id')
            ->where('supplier_id', $supplier_id)
            ->whereDate('payments.created_at', '>=' , $start_date)
            ->whereDate('payments.created_at', '<=' , $end_date)
            ->select('payments.*', 'purchases.reference_no as purchase_reference')
            ->orderBy('payments.created_at', 'desc')
            ->get();

        $lims_product_purchase_data = [];
        $lims_product_quotation_data = [];
        $lims_product_return_data = [];

        foreach ($lims_purchase_data as $key => $purchase) {
            $lims_product_purchase_data[$key] = ProductPurchase::where('purchase_id', $purchase->id)->get();
        }
        foreach ($lims_return_data as $key => $return) {
            $lims_product_return_data[$key] = PurchaseProductReturn::where('return_id', $return->id)->get();
        }
        foreach ($lims_quotation_data as $key => $quotation) {
            $lims_product_quotation_data[$key] = ProductQuotation::where('quotation_id', $quotation->id)->get();
        }
        $lims_supplier_list = Supplier::where('is_active', true)->get();
        return view('report.supplier_report', compact('lims_purchase_data', 'lims_product_purchase_data', 'lims_payment_data', 'supplier_id', 'start_date', 'end_date', 'lims_supplier_list', 'lims_quotation_data', 'lims_product_quotation_data', 'lims_return_data', 'lims_product_return_data'));
    }

    public function dueReportByDate(Request $request)
    {
        $data = $request->all();
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $lims_sale_data = Sale::where('payment_status', '!=', 4)->whereDate('created_at', '>=' , $start_date)->whereDate('created_at', '<=' , $end_date)->get();

        return view('report.due_report', compact('lims_sale_data', 'start_date', 'end_date'));
    }


    public function DueCustomerReport() {
        $lims_customer_all = Customer::whereHas('sales', function ($query) {
            $query->where('payment_status', '!=', 4);
            $query->where('paid_amount', '<', 'grand_total');
        })->orWhere('deposit', '<', 0)->get();
        $depositors = User::where('role_id', 14)->where('is_active', true)->get();

        return view('report.patient_due_report', compact('lims_customer_all', 'depositors'));
    }
}
