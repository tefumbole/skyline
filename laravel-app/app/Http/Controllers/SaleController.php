<?php

namespace App\Http\Controllers;

use App\StockDuration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use App\Customer;
use App\CustomerGroup;
use App\Warehouse;
use App\Biller;
use App\Brand;
use App\Category;
use App\Product;
use App\Unit;
use App\Tax;
use App\Sale;
use App\Delivery;
use App\PosSetting;
use App\Product_Sale;
use App\Product_Warehouse;
use App\Payment;
use App\Account;
use App\Coupon;
use App\GiftCard;
use App\PaymentWithCheque;
use App\PaymentWithGiftCard;
use App\PaymentWithCreditCard;
use App\PaymentWithPaypal;
use App\User;
use App\Variant;
use App\ProductVariant;
use App\CashRegister;
use App\Returns;
use App\Expense;
use App\ProductPurchase;
use App\ProductBatch;
use App\Purchase;
use App\RewardPointSetting;
use DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use PDF;
use App\GeneralSetting;
use Stripe\Stripe;
use NumberToWords\NumberToWords;
use Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Mail\UserNotification;
use Illuminate\Support\Facades\Mail;
use Srmklive\PayPal\Services\ExpressCheckout;
use Srmklive\PayPal\Services\AdaptivePayments;
use GeniusTS\HijriDate\Date;
use Illuminate\Support\Facades\Validator;

class SaleController extends Controller
{
    public function sendWhatsapp(Request $request)
    {
        $data = $request->all();
        return $this->genPDFInvoice($data['sale_id']);
    }

    public function genPDFInvoice($id)
    {
        $lims_sale_data = Sale::find($id);
        if (!$lims_sale_data) {
            return back()->with('not_permitted', 'Sale not found.');
        }
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);

        $content = $this->buildSaleInvoicePdfBinary($id);
        $safeRef = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $lims_sale_data->reference_no);
        if ($safeRef === '' || $safeRef === null) {
            $safeRef = 'sale-'.$id;
        }
        $dir = public_path('sale-invoices');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            $path = $dir.'/'.$safeRef.'.pdf';
            file_put_contents($path, $content);
        } else {
            Storage::put('public/sale/sale_invoice.pdf', $content);
            $path = storage_path('app/public/sale/sale_invoice.pdf');
        }

        $message = 'Sale notification sent successfully';
        try{
            $this->wpPDFMessage($path, $lims_customer_data, 'sale_invoice.pdf');
        }
        catch(\Exception $e){
            $message = 'Sale notification not sent: '.$e->getMessage().'. Please verify WhatsApp settings and customer phone number.';
        }
        return back()->with('message', $message);
    }

    public function index(Request $request)
    {
        try {
            app(\App\Services\Restaurant\ReceivedCollects::class)->settle();
            $this->settlePendingPosMomo();
        } catch (\Throwable $e) {
        }
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('sales-index')) {
            $permissions = Role::findByName($role->name)->permissions;
            foreach ($permissions as $permission)
                $all_permission[] = $permission->name;
            if(empty($all_permission))
                $all_permission[] = 'dummy text';

            if($request->input('warehouse_id'))
                $warehouse_id = $request->input('warehouse_id');
            else
                $warehouse_id = 0;

            if($request->input('starting_date')) {
                $starting_date = $request->input('starting_date');
                $ending_date = $request->input('ending_date');
            }
            else {
                $firstSale = Sale::min('created_at');
                $starting_date = $firstSale
                    ? date('Y-m-d', strtotime($firstSale))
                    : date('Y-m-d', strtotime('-1 year'));
                $ending_date = date('Y-m-d');
            }

            $lims_gift_card_list = GiftCard::where("is_active", true)->get();
            $lims_pos_setting_data = PosSetting::latest()->first();
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_account_list = Account::with('departments')->where('is_active', true)->get();

            $lims_customer_list = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone_number']);

            return view('sale.index',compact('starting_date', 'ending_date', 'warehouse_id', 'lims_gift_card_list', 'lims_pos_setting_data', 'lims_reward_point_setting_data', 'lims_account_list', 'lims_warehouse_list', 'all_permission', 'lims_customer_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function saleData(Request $request)
    {
        list($order, $dir) = \App\Support\ListSort::pair($request, array(
            1 => 'sales.created_at',
            2 => '(select name from customers where customers.id = sales.customer_id)',
            3 => 'sales.grand_total',
            4 => 'sales.paid_amount',
            5 => '(sales.grand_total - sales.paid_amount)',
            6 => 'sales.payment_status',
        ), 'sales.created_at');

        $starting_date = $request->input('starting_date');
        $ending_date = $request->input('ending_date');
        if (! is_string($starting_date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $starting_date)) {
            $starting_date = '2000-01-01';
        }
        if (! is_string($ending_date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $ending_date)) {
            $ending_date = date('Y-m-d');
        }
        $request->merge([
            'starting_date' => $starting_date,
            'ending_date' => $ending_date,
        ]);

        $warehouse_id = $request->input('warehouse_id');

        if(Auth::user()->role_id > 2 && config('staff_access') == 'own')
            $totalData = Sale::where('user_id', Auth::id())
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->count();
        elseif($warehouse_id != 0)
            $totalData = Sale::where('warehouse_id', $warehouse_id)->whereDate('created_at', '>=' ,$request->input('starting_date'))->whereDate('created_at', '<=' ,$request->input('ending_date'))->count();
        else
            $totalData = Sale::whereDate('created_at', '>=' ,$request->input('starting_date'))->whereDate('created_at', '<=' ,$request->input('ending_date'))->count();

        $totalFiltered = $totalData;
        if($request->input('length') != -1)
            $limit = $request->input('length');
        else
            $limit = $totalData;
        $start = $request->input('start');
        if(empty($request->input('search.value'))) {
            if(Auth::user()->role_id > 2 && config('staff_access') == 'own')
                $sales = Sale::with('biller', 'customer', 'warehouse', 'user')
                        ->where('user_id', Auth::id())
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->offset($start)
                        ->limit($limit)
                        ->orderByRaw($order.' '.$dir)
                        ->get();
            elseif($warehouse_id != 0)
                $sales = Sale::with('biller', 'customer', 'warehouse', 'user')
                        ->where('warehouse_id', $warehouse_id)
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->offset($start)
                        ->limit($limit)
                        ->orderByRaw($order.' '.$dir)
                        ->get();
            else
                $sales = Sale::with('biller', 'customer', 'warehouse', 'user')
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->offset($start)
                        ->limit($limit)
                        ->orderByRaw($order.' '.$dir)
                        ->get();
        }
        else
        {
            $search = $request->input('search.value');
            if(Auth::user()->role_id > 2 && config('staff_access') == 'own') {
                $sales =  Sale::select('sales.*')
                            ->with('biller', 'customer', 'warehouse', 'user')
                            ->join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere([
                                ['sales.reference_no', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.phone_number', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['billers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->offset($start)
                            ->limit($limit)
                            ->orderByRaw($order.' '.$dir)->get();

                $totalFiltered = Sale::
                            join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere([
                                ['sales.reference_no', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.phone_number', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['billers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->count();
            }
            else {
                $sales =  Sale::select('sales.*')
                            ->with('biller', 'customer', 'warehouse', 'user')
                            ->join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere('sales.reference_no', 'LIKE', "%{$search}%")
                            ->orwhere('customers.name', 'LIKE', "%{$search}%")
                            ->orwhere('customers.phone_number', 'LIKE', "%{$search}%")
                            ->orwhere('billers.name', 'LIKE', "%{$search}%")
                            ->offset($start)
                            ->limit($limit)
                            ->orderByRaw($order.' '.$dir)->get();

                $totalFiltered = Sale::
                            join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere('sales.reference_no', 'LIKE', "%{$search}%")
                            ->orwhere('customers.name', 'LIKE', "%{$search}%")
                            ->orwhere('customers.phone_number', 'LIKE', "%{$search}%")
                            ->orwhere('billers.name', 'LIKE', "%{$search}%")
                            ->count();
            }
        }
        $data = array();
        if(!empty($sales))
        {
            foreach ($sales as $key=>$sale)
            {
                $nestedData['id'] = $sale->id;
                $nestedData['key'] = $key;
                $nestedData['date'] = date(config('date_format'), strtotime($sale->created_at->toDateString()));
                $nestedData['reference_no'] = $sale->reference_no;
                $biller = $sale->biller;
                $customer = $sale->customer;
                $staff = $sale->user;
                $warehouse = $sale->warehouse;
                $nestedData['biller'] = $biller ? $biller->name : 'NAN';
                $deposit = $customer ? ((float) $customer->deposit - (float) $customer->expense) : 0;
                $points = $customer ? $customer->points : 0;
                $cothFacts = $this->cothInvoiceFacts($sale);
                $guestName = $cothFacts['guest'] !== '' ? $cothFacts['guest'] : ($customer ? $customer->name : '');
                $nestedData['customer'] = $guestName.'<input type="hidden" class="deposit" value="'.$deposit.'" />'.'<input type="hidden" class="points" value="'.$points.'" />';

                if($sale->sale_status == 1){
                    $nestedData['sale_status'] = '<div class="badge badge-success">'.trans('file.Completed').'</div>';
                    $sale_status = trans('file.Completed');
                }
                elseif($sale->sale_status == 2){
                    $nestedData['sale_status'] = '<div class="badge badge-danger">'.trans('file.Pending').'</div>';
                    $sale_status = trans('file.Pending');
                }
                else{
                    $nestedData['sale_status'] = '<div class="badge badge-warning">'.trans('file.Draft').'</div>';
                    $sale_status = trans('file.Draft');
                }

                if($sale->payment_status == 1)
                    $nestedData['payment_status'] = '<div class="badge badge-danger">'.trans('file.Pending').'</div>';
                elseif($sale->payment_status == 2)
                    $nestedData['payment_status'] = '<div class="badge badge-danger">'.trans('file.Due').'</div>';
                elseif($sale->payment_status == 3)
                    $nestedData['payment_status'] = '<div class="badge badge-warning">'.trans('file.Partial').'</div>';
                else
                    $nestedData['payment_status'] = '<div class="badge badge-success">'.trans('file.Paid').'</div>';

                $nestedData['grand_total'] = number_format($sale->grand_total, 2);
                $nestedData['paid_amount'] = number_format($sale->paid_amount, 2);
                $nestedData['due'] = number_format($sale->grand_total - $sale->paid_amount, 2);
                $nestedData['options'] = '<div class="btn-group">
                            <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">'.trans("file.action").'
                              <span class="caret"></span>
                              <span class="sr-only">Toggle Dropdown</span>
                            </button>
                            <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default" user="menu">
                                <li><a href="'.route('sale.invoice', $sale->id).'" class="btn btn-link"><i class="fa fa-copy"></i> '.trans('file.Generate Invoice').'</a></li>
                                <li><a href="'.route('sale.kitchen-print', $sale->id).'?autoprint=1" class="btn btn-link" target="_blank"><i class="fa fa-cutlery"></i> Kitchen Print</a></li>
                                <li>
                                    <button type="button" class="btn btn-link view"><i class="fa fa-eye"></i> '.trans('file.View').'</button>
                                </li>';
                if(in_array("sales-edit", $request['all_permission']) || (Auth::user() && Auth::user()->hasFullAdminAccess())){
                    if($sale->sale_status != 3)
                        $nestedData['options'] .= '<li>
                            <a href="'.route('sales.edit', $sale->id).'" class="btn btn-link"><i class="dripicons-document-edit"></i> '.trans('file.edit').'</a>
                            </li>';
                    else
                        $nestedData['options'] .= '<li>
                            <a href="'.url('sales/'.$sale->id.'/create').'" class="btn btn-link"><i class="dripicons-document-edit"></i> '.trans('file.edit').'</a>
                        </li>';
                }
                if ((int) $sale->payment_status !== 4 && ((float) $sale->grand_total - (float) $sale->paid_amount) > 0.009) {
                    $nestedData['options'] .=
                        '<li>
                            <button type="button" class="add-payment btn btn-link" data-id = "'.$sale->id.'" data-toggle="modal" data-target="#add-payment"><i class="fa fa-plus"></i> '.trans('file.Add Payment').'</button>
                        </li>';
                }
                $nestedData['options'] .=
                    '<li>
                        <button type="button" class="get-payment btn btn-link" data-id = "'.$sale->id.'"><i class="fa fa-money"></i> '.trans('file.View Payment').'</button>
                    </li>
                    <li>
                        <button type="button" class="add-delivery btn btn-link" data-id = "'.$sale->id.'"><i class="fa fa-truck"></i> '.trans('file.Add Delivery').'</button>
                    </li>';
                if ($sale->canBeDeleted() && Auth::user() && Auth::user()->canDeleteDueSale())
                    $nestedData['options'] .= \Form::open(["route" => ["sales.destroy", $sale->id], "method" => "DELETE"] ).'
                            <li>
                              <button type="submit" class="btn btn-link" onclick="return confirmDelete()"><i class="dripicons-trash"></i> '.trans("file.delete").'</button>
                            </li>'.\Form::close();
                $nestedData['options'] .= '</ul></div>';
                // data for sale details by one click
                $coupon = Coupon::find($sale->coupon_id);
                if($coupon)
                    $coupon_code = $coupon->code;
                else
                    $coupon_code = null;
                $cothFacts = $this->cothInvoiceFacts($sale);
                $invoiceName = $cothFacts['guest'] !== '' ? $cothFacts['guest'] : ($customer ? $customer->name : '');
                $invoiceAddress = $customer ? $customer->address : '';
                if ($cothFacts['table'] !== '') {
                    $invoiceAddress = 'Table: '.$cothFacts['table'];
                    if ($cothFacts['deposit'] !== '') {
                        $invoiceAddress .= '<br>Deposit: '.$cothFacts['deposit'];
                    }
                }

                $nestedData['sale'] = array( '[ "'.date(config('date_format').' H:i', strtotime($sale->created_at)).'"', ' "'.$sale->reference_no.'"', ' "'.$sale_status.'"', ' "'.($biller ? $biller->name : '').'"', ' "'.($biller ? $biller->company_name : '').'"', ' "'.($biller ? $biller->email : '').'"', ' "'.($biller ? $biller->phone_number : '').'"', ' "'.($biller ? $biller->address : '').'"', ' "'.($biller ? $biller->city : '').'"', ' "'.$invoiceName.'"', ' "'.($customer ? $customer->phone_number : '').'"', ' "'.$invoiceAddress.'"', ' "'.($customer ? $customer->city : '').'"', ' "'.$sale->id.'"', ' "'.$sale->total_tax.'"', ' "'.$sale->total_discount.'"', ' "'.$sale->total_price.'"', ' "'.$sale->order_tax.'"', ' "'.$sale->order_tax_rate.'"', ' "'.$sale->order_discount.'"', ' "'.$sale->shipping_cost.'"', ' "'.$sale->grand_total.'"', ' "'.$sale->paid_amount.'"', ' "'.preg_replace('/[\n\r]/', "<br>", $sale->sale_note).'"', ' "'.preg_replace('/[\n\r]/', "<br>", $sale->staff_note).'"', ' "'.($staff ? $staff->name : '').'"', ' "'.($staff ? $staff->email : '').'"', ' "'.($warehouse ? $warehouse->name : '').'"', ' "'.$coupon_code.'"', ' "'.$sale->coupon_discount.'"]'
                );
                $data[] = $nestedData;
            }
        }
        $json_data = array(
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data"            => $data
        );

        echo json_encode($json_data);
    }

    public function create()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role && ($role->hasPermissionTo('sales-add') || Auth::user()->hasFullAdminAccess())) {
            $lims_customer_list = Customer::where('is_active', true)->get();
            if(Auth::user()->role_id > 2) {
                $lims_warehouse_list = Warehouse::where([
                    ['is_active', true],
                    ['id', Auth::user()->warehouse_id]
                ])->get();
                $lims_biller_list = Biller::where([
                    ['is_active', true],
                    ['id', Auth::user()->biller_id]
                ])->get();
            }
            else {
                $lims_warehouse_list = Warehouse::where('is_active', true)->get();
                $lims_biller_list = Biller::where('is_active', true)->get();
            }
            $permissions = $role->permissions;
            foreach ($permissions as $permission) {
                $all_permission[] = $permission->name;
            }

            $lims_tax_list = Tax::where('is_active', true)->get();
            $lims_pos_setting_data = PosSetting::latest()->first();
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            list($lims_customer_list, $lims_warehouse_list, $lims_biller_list, $lims_pos_setting_data) = $this->companySaleLists(
                $lims_customer_list,
                $lims_warehouse_list,
                $lims_biller_list,
                $lims_pos_setting_data
            );

            return view('sale.create',compact('all_permission', 'lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_pos_setting_data', 'lims_tax_list', 'lims_reward_point_setting_data'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    /**
     * POS amounts are shown with thousands separators (e.g. 26,000). Strip commas and
     * spaces from money fields before any arithmetic so values stay well-formed numbers.
     */
    protected function stripAmountSeparators(array $data)
    {
        $scalarKeys = [
            'grand_total', 'paid_amount', 'paying_amount', 'total_price', 'total_tax',
            'total_discount', 'order_tax', 'order_discount', 'order_tax_rate',
            'shipping_cost', 'coupon_discount', 'used_points',
        ];
        foreach ($scalarKeys as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = str_replace([',', ' '], '', $data[$key]);
            }
        }
        $arrayKeys = ['net_unit_price', 'tax', 'discount', 'subtotal', 'tax_rate', 'qty'];
        foreach ($arrayKeys as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                $data[$key] = array_map(function ($value) {
                    return is_string($value) ? str_replace([',', ' '], '', $value) : $value;
                }, $data[$key]);
            }
        }

        return $data;
    }

    /**
     * A blank POS quantity is stored as null and the sale is rolled back, so the
     * invoice link points at a row that was never kept. Keep one unit and the line price.
     */
    protected function repairPosLines(array $data)
    {
        if (empty($data['pos']) || ! isset($data['product_id']) || ! is_array($data['product_id'])) {
            return $data;
        }
        $qty = isset($data['qty']) && is_array($data['qty']) ? $data['qty'] : [];
        $prices = isset($data['net_unit_price']) && is_array($data['net_unit_price']) ? $data['net_unit_price'] : [];
        $totals = isset($data['subtotal']) && is_array($data['subtotal']) ? $data['subtotal'] : [];
        $sum = 0.0;
        $qtySum = 0.0;
        $grandBefore = isset($data['grand_total']) ? (float) $data['grand_total'] : 0;
        foreach ($data['product_id'] as $i => $id) {
            if ((int) $id < 1) {
                continue;
            }
            $lineQty = isset($qty[$i]) && $qty[$i] !== '' && $qty[$i] !== null ? (float) $qty[$i] : 0;
            if ($lineQty <= 0) {
                $lineQty = 1;
            }
            $qty[$i] = $lineQty;
            $price = isset($prices[$i]) && $prices[$i] !== '' && $prices[$i] !== null ? (float) $prices[$i] : 0;
            if ($price <= 0) {
                $product = Product::find($id);
                $price = $product ? (float) $product->price : 0;
            }
            $prices[$i] = $price;
            $lineTotal = isset($totals[$i]) && $totals[$i] !== '' && $totals[$i] !== null ? (float) $totals[$i] : 0;
            if ($lineTotal <= 0 && $price > 0) {
                $lineTotal = round($price * $lineQty, 2);
            }
            $totals[$i] = $lineTotal;
            $sum += $lineTotal;
            $qtySum += $lineQty;
        }
        $data['qty'] = $qty;
        $data['net_unit_price'] = $prices;
        $data['subtotal'] = $totals;
        if ($grandBefore <= 0 && $sum > 0) {
            $data['grand_total'] = $sum;
            $data['total_price'] = $sum;
            $data['total_qty'] = $qtySum;
            $data['item'] = count(array_filter($data['product_id']));
            $paidBy = (int) (isset($data['paid_by_id']) ? $data['paid_by_id'] : 0);
            $paid = isset($data['paid_amount']) ? (float) $data['paid_amount'] : 0;
            if ($paid <= 0 && in_array($paidBy, [1, 6, 12], true)) {
                $data['paid_amount'] = $sum;
                $data['paying_amount'] = $sum;
            }
        }

        return $data;
    }

    protected function waiterNeedsTable(Request $request)
    {
        $service = (string) $request->input('service_type');
        if (! in_array($service, ['dine_in', 'take_away'], true)) {
            return false;
        }
        $tableId = (int) $request->input('restaurant_table_id');

        return $tableId < 1 || ! \App\RestaurantTable::where('id', $tableId)->where('is_active', 1)->exists();
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $data = $this->stripAmountSeparators($data);
        $data = $this->repairPosLines($data);
        if (! empty($data['pos']) && isset($data['net_unit_price']) && is_array($data['net_unit_price'])) {
            foreach ($data['net_unit_price'] as $linePrice) {
                if ((float) $linePrice <= 0) {
                    return back()->with('not_permitted', 'Every item needs a price before the order can be placed.');
                }
            }
        }
        if (! empty($data['pos']) && $this->waiterNeedsTable($request)) {
            return back()->with('not_permitted', 'Select a table before placing this order.');
        }
        if ((int) (isset($data['paid_by_id']) ? $data['paid_by_id'] : 0) === 12) {
            $visaAmount = (float) str_replace(',', '', (string) (isset($data['paid_amount']) ? $data['paid_amount'] : 0));
            $visa = \App\Support\VisaPay::settled(isset($data['stripe_payment_intent']) ? $data['stripe_payment_intent'] : '', $visaAmount);
            if ($visa !== true) {
                return back()->with('not_permitted', $visa);
            }
            $data['payment_note'] = trim((isset($data['payment_note']) ? $data['payment_note'] : '').' '.$data['stripe_payment_intent']);
        }
        if (! empty($data['pos']) && (int) (isset($data['paid_by_id']) ? $data['paid_by_id'] : 0) === 6) {
            $depositCustomer = Customer::find($data['customer_id']);
            $available = $depositCustomer ? ((float) $depositCustomer->deposit - (float) $depositCustomer->expense) : 0;
            $depositPay = (float) str_replace(',', '', (string) (isset($data['paid_amount']) ? $data['paid_amount'] : 0));
            if ($depositPay - $available > 0.01) {
                return back()->with('not_permitted', 'The deposit balance is '.number_format(max(0, $available), 0, '.', ' ').' XAF.');
            }
        }
        $momoHold = null;
        if (! empty($data['pos']) && (int) (isset($data['paid_by_id']) ? $data['paid_by_id'] : 0) === 8 && empty($data['momo_verified'])) {
            $momoHold = $this->beginPosMomo($request, $data);
            if ($momoHold instanceof \Symfony\Component\HttpFoundation\Response) {
                return $momoHold;
            }
            $data['paid_by_id'] = 9;
            $data['paid_amount'] = 0;
            $data['paying_amount'] = 0;
        }
        if(isset($request->reference_no)) {
            $this->validate($request, [
                'reference_no' => [
                    'max:191', 'required', 'unique:sales'
                ],
            ]);
        }
        //return dd($data);
        $data['user_id'] = Auth::id() ?: (isset($data['user_id']) ? $data['user_id'] : null);
        $cash_register_data = CashRegister::where([
            ['user_id', $data['user_id']],
            ['warehouse_id', $data['warehouse_id']],
            ['status', true]
        ])->first();

        if($cash_register_data)
            $data['cash_register_id'] = $cash_register_data->id;

        if($data['pos']) {
            if(!isset($data['reference_no']))
                $data['reference_no'] = 'posr-' . date("Ymd") . '-'. date("his");

            $balance = $data['grand_total'] - $data['paid_amount'];
            $data['payment_status'] = $this->paymentStatusForBalance($data['paid_amount'], $balance);

            if ((int) $data['paid_by_id'] === 9) {
                $data['payment_status'] = 2;
                $data['paid_amount'] = 0;
                $paying_method = 'Pay Later';
            } elseif ((int) $data['paid_by_id'] === 8 && empty($data['momo_verified'])) {
                $data['payment_status'] = 1;
                $data['paid_amount'] = 0;
            }
            if($data['draft']) {
                $lims_sale_data = Sale::find($data['sale_id']);
                $lims_product_sale_data = Product_Sale::where('sale_id', $data['sale_id'])->get();
                foreach ($lims_product_sale_data as $product_sale_data) {
                    $product_sale_data->delete();
                }
                $lims_sale_data->delete();
            }
        }
        else {
            if(!isset($data['reference_no']))
                $data['reference_no'] = 'sr-' . date("Ymd") . '-'. date("his");
        }

        $document = $request->document;
        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ]
            );
            if ($v->fails())
                return redirect()->back()->withErrors($v->errors());

            $documentName = $document->getClientOriginalName();
            $document->move('public/sale/documents', $documentName);
            $data['document'] = $documentName;
        }
        if($data['coupon_active']) {
            $lims_coupon_data = Coupon::find($data['coupon_id']);
            $lims_coupon_data->used += 1;
            $lims_coupon_data->save();
        }

        $lims_customer_data = Customer::find($data['customer_id']);
        if($data['paid_by_id'] == 10 && $lims_customer_data->credit_limit != null) {
            $customer_balance = $lims_customer_data->deposit - $data['paid_amount'];
            if ($lims_customer_data->credit_limit + $customer_balance < 0) {
                return back()->with('not_permitted', 'Your credit limit is exceeded.');
            }
        }

        if($data['paid_by_id'] == 11) {
            $customer_group = CustomerGroup::where('id',$lims_customer_data->customer_group_id)->first();
            if($customer_group) {
                $data['customer_group_id'] = $customer_group->id;
                if ($customer_group->credit_limit != null) {
                    $after_sale_total_credit = $customer_group->deposit - $data['paid_amount'];
                    if ($customer_group->credit_limit + $after_sale_total_credit < 0) {
                        return back()->with('not_permitted', 'Your Group Credit limit is exceeded.');
                    }
                }
            } else {
                return back()->with('not_permitted', 'You do not have customer Group.');
            }
        }

        if (empty($data['warehouse_id'])) {
            $data['warehouse_id'] = optional(PosSetting::latest()->first())->warehouse_id
                ?: optional(\App\GeneralSetting::latest()->first())->default_warehouse_id
                ?: Warehouse::where('is_active', true)->value('id');
        }
        if (empty($data['biller_id'])) {
            $data['biller_id'] = optional(PosSetting::latest()->first())->biller_id
                ?: optional(\App\GeneralSetting::latest()->first())->default_biller_id
                ?: Biller::where('is_active', true)->value('id');
        }

        $duplicateOrder = app(\App\Services\Sales\PosDuplicateGuard::class)->response($request, $data);
        if ($duplicateOrder) {
            return $duplicateOrder;
        }

        $posGuarded = false;
        $posSubmission = null;
        if (! empty($data['pos']) && empty($data['draft'])) {
            try {
                $opened = app(\App\Services\Sales\OrderSubmissionService::class)->open($request, $data);
                if (! empty($opened['response'])) {
                    return $opened['response'];
                }
                $posGuarded = true;
                $posSubmission = isset($opened['submission']) ? $opened['submission'] : null;
            } catch (\Throwable $checkoutGuardError) {
                \Log::warning('POS checkout guard skipped: '.$checkoutGuardError->getMessage());
                try {
                    app(\App\Services\Sales\OrderSubmissionService::class)->abort();
                } catch (\Throwable $ignored) {
                }
                $posGuarded = false;
                $posSubmission = null;
            }
        }
        try {
        $lims_sale_data = Sale::create($data);
        if (! empty($data['momo_token'])) {
            $held = \Cache::get('pos:momo:'.$data['momo_token']);
            if (is_array($held)) {
                $held['sale_id'] = $lims_sale_data->id;
                \Cache::put('pos:momo:'.$data['momo_token'], $held, now()->addHours(3));
            }
            $attempt = app(\App\Services\Sales\PaymentAttemptService::class)->findByExternal($data['momo_token']);
            if ($attempt) {
                $attempt->sale_id = $lims_sale_data->id;
                if (! empty($data['momo_verified'])) {
                    $attempt->status = 'paid';
                    if (! empty($data['campay_reference'])) {
                        $attempt->provider_reference = (string) $data['campay_reference'];
                    }
                }
                $attempt->save();
            }
        }

        $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
        //checking if customer gets some points or not
        if($lims_reward_point_setting_data->is_active &&  $data['grand_total'] >= $lims_reward_point_setting_data->minimum_amount) {
            $point = (int)($data['grand_total'] / $lims_reward_point_setting_data->per_point_amount);
            $lims_customer_data->points += $point;
            $lims_customer_data->save();
        }

        if ($data['paid_by_id'] == 10) {
            $lims_customer_data->deposit -= $lims_sale_data->paid_amount;
            $lims_customer_data->save();
        }

        if ($data['paid_by_id'] == 11) {
            $customer_group->deposit -= $lims_sale_data->paid_amount;
            $customer_group->save();
        }

        //collecting male data
        $mail_data['email'] = $lims_customer_data->email;
        $mail_data['reference_no'] = $lims_sale_data->reference_no;
        $mail_data['sale_status'] = $lims_sale_data->sale_status;
        $mail_data['payment_status'] = $lims_sale_data->payment_status;
        $mail_data['total_qty'] = $lims_sale_data->total_qty;
        $mail_data['total_price'] = $lims_sale_data->total_price;
        $mail_data['order_tax'] = $lims_sale_data->order_tax;
        $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
        $mail_data['order_discount'] = $lims_sale_data->order_discount;
        $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
        $mail_data['grand_total'] = $lims_sale_data->grand_total;
        $mail_data['paid_amount'] = $lims_sale_data->paid_amount;

        $product_id = $data['product_id'];
        $product_batch_id = $data['product_batch_id'];
        $product_code = $data['product_code'];
        $qty = $data['qty'];
        $sale_unit = $data['sale_unit'];
        $net_unit_price = $data['net_unit_price'];
        $discount = $data['discount'];
        $tax_rate = $data['tax_rate'];
        $tax = $data['tax'];
        $total = $data['subtotal'];
        $product_sale = [];

        foreach ($product_id as $i => $id) {
            $product_sale['multi_product_batch_id'] = null;
            $product_sale['multi_product_batch_qty'] = null;
            $productQuery = Product::where('id', $id);
            if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
                $productQuery->lockForUpdate();
            }
            $lims_product_data = $productQuery->first();
            $product_sale['variant_id'] = null;
            $product_sale['product_batch_id'] = null;
            if($lims_product_data->type == 'combo' && $data['sale_status'] == 1){
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);
                $price_list = explode(",", $lims_product_data->price_list);

                foreach ($product_list as $key=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $data['warehouse_id'] ],
                        ])->first();

                    $child_data->qty -= $qty[$i] * $qty_list[$key];
                    $child_warehouse_data->qty -= $qty[$i] * $qty_list[$key];

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }

            if($sale_unit[$i] != 'n/a') {
                $lims_sale_unit_data  = Unit::where('unit_name', $sale_unit[$i])->first();
                $sale_unit_id = $lims_sale_unit_data->id;
                if($lims_product_data->is_variant) {
                    $lims_product_variant_data = ProductVariant::select('id', 'variant_id', 'qty')->FindExactProductWithCode($id, $product_code[$i])->first();
                    $product_sale['variant_id'] = $lims_product_variant_data->variant_id;
                }

                if($data['sale_status'] == 1) {
                    if($lims_sale_unit_data->operator == '*')
                        $quantity = $qty[$i] * $lims_sale_unit_data->operation_value;
                    elseif($lims_sale_unit_data->operator == '/')
                        $quantity = $qty[$i] / $lims_sale_unit_data->operation_value;
                    //deduct quantity
                    $lims_product_data->qty = $lims_product_data->qty - $quantity;
                    $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                    $lims_product_data->save();
                    //deduct product variant quantity if exist
                    $multi_qty = 1;
                    if($lims_product_data->is_variant) {
                        $lims_product_variant_data->qty -= $quantity;
                        $lims_product_variant_data->save();
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($id, $lims_product_variant_data->variant_id, $data['warehouse_id'])->first();
                    }
                    elseif($product_batch_id[$i] && $product_batch_id[$i] != "null") {
                        $lims_product_warehouse_data = Product_Warehouse::where([
                            ['product_batch_id', $product_batch_id[$i] ],
                            ['warehouse_id', $data['warehouse_id'] ]
                        ])->first();
                        $lims_product_batch_data = ProductBatch::find($product_batch_id[$i]);

                        if ($lims_product_batch_data->qty < $quantity) {
                            $lims_product_batch_data_multi = ProductBatch::where('product_id', $lims_product_batch_data->product_id)->where('qty', '>', 0)->orderBy('expired_date')->get();
                            $multi_qty = $quantity;
                            $multi_product_batch_id = [];
                            $multi_product_batch_qty = [];

                            foreach ($lims_product_batch_data_multi as $item) {
                                $lims_product_batch_data = ProductBatch::find($item->id);
                                $lims_product_warehouse_data = Product_Warehouse::where('product_batch_id', $item->id)->first();
                                $product_sale['product_batch_id'] = $lims_product_batch_data->id;

                                if ($lims_product_batch_data->qty <= $multi_qty) {
                                    //deduct product batch quantity
                                    $multi_product_batch_id[] = $lims_product_batch_data->id;
                                    $multi_product_batch_qty[] = $lims_product_batch_data->qty;
                                    $multi_qty -= $lims_product_batch_data->qty;
                                    $lims_product_batch_data->qty = 0;
                                    $lims_product_batch_data->save();
                                    $lims_product_warehouse_data->qty = 0;
                                    $lims_product_warehouse_data->save();
                                } else {
                                    //deduct product batch quantity
                                    $lims_product_batch_data->qty -= $multi_qty;
                                    $multi_product_batch_id[] = $lims_product_batch_data->id;
                                    $multi_product_batch_qty[] = $multi_qty;
                                    $lims_product_batch_data->save();
                                    $lims_product_warehouse_data->qty -= $multi_qty;
                                    $lims_product_warehouse_data->save();
                                    break;
                                }
                                if ($multi_qty == 0) {
                                    break;
                                }
                            }
                            if ($multi_qty > 0) {
                                $remainderBatch = ProductBatch::find($product_batch_id[$i]);
                                if ($remainderBatch) {
                                    $remainderBatch->qty = (float) $remainderBatch->qty - $multi_qty;
                                    $remainderBatch->save();
                                    $remainderBin = Product_Warehouse::where('product_batch_id', $remainderBatch->id)->first();
                                    if ($remainderBin) {
                                        $remainderBin->qty = (float) $remainderBin->qty - $multi_qty;
                                        $remainderBin->save();
                                    }
                                    $multi_product_batch_id[] = $remainderBatch->id;
                                    $multi_product_batch_qty[] = $multi_qty;
                                }
                            }
                            $product_sale['multi_product_batch_id'] = json_encode($multi_product_batch_id);
                            $product_sale['multi_product_batch_qty'] = json_encode($multi_product_batch_qty);
                        } else {
                            $product_sale['product_batch_id'] = $lims_product_batch_data->id;
                            //deduct product batch quantity
                            $lims_product_batch_data->qty -= $quantity;
                            $lims_product_batch_data->save();
                        }

                    }
                    else {
                        $warehouseQuery = Product_Warehouse::FindProductWithoutVariant($id, $data['warehouse_id']);
                        if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
                            $warehouseQuery->lockForUpdate();
                        }
                        $lims_product_warehouse_data = $warehouseQuery->first();
                    }

                    if ($multi_qty == 1) {
                        //deduct quantity from warehouse
                        if($lims_product_warehouse_data) {
                            $lims_product_warehouse_data->qty -= $quantity;
                            $lims_product_warehouse_data->save();
                        } else {
                            $missingBin = new Product_Warehouse();
                            $missingBin->product_id = $id;
                            $missingBin->variant_id = $product_sale['variant_id'];
                            $missingBin->warehouse_id = $data['warehouse_id'];
                            $missingBin->qty = 0 - $quantity;
                            $missingBin->save();
                        }
                    }
                }
            }
            else
                $sale_unit_id = 0;
            if($product_sale['variant_id']){
                $variant_data = Variant::select('name')->find($product_sale['variant_id']);
                $mail_data['products'][$i] = $lims_product_data->name . ' ['. $variant_data->name .']';
            }
            else
                $mail_data['products'][$i] = $lims_product_data->name;
            if($lims_product_data->type == 'digital')
                $mail_data['file'][$i] = url('/public/product/files').'/'.$lims_product_data->file;
            else
                $mail_data['file'][$i] = '';
            if($sale_unit_id)
                $mail_data['unit'][$i] = $lims_sale_unit_data->unit_code;
            else
                $mail_data['unit'][$i] = '';

            $product_sale['sale_id'] = $lims_sale_data->id ;
            $product_sale['category_id'] = $lims_product_data->category_id;
            $product_sale['warehouse_id'] = (int)$data['warehouse_id'];
            $product_sale['product_id'] = $id;
            $product_sale['qty'] = $mail_data['qty'][$i] = $qty[$i];
            $product_sale['sale_unit_id'] = $sale_unit_id;
            $product_sale['net_unit_price'] = $net_unit_price[$i];
            $product_sale['discount'] = $discount[$i];
            $product_sale['tax_rate'] = $tax_rate[$i];
            $product_sale['tax'] = $tax[$i];
            $product_sale['total'] = $mail_data['total'][$i] = $total[$i];
            $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
            Product_Sale::create($product_sale);
        }
        try {
            $serviceType = (string) $request->input('service_type');
            $mayPlace = in_array($serviceType, ['dine_in', 'take_away'], true) || (auth()->check() && (
                \App\Services\Restaurant\RestaurantAccess::can(auth()->user(), 'sales-add')
                || \App\Services\Restaurant\RestaurantAccess::can(auth()->user(), 'waiter-orders')
            ));
            if ($mayPlace && (! isset($data['sale_status']) || (int) $data['sale_status'] !== 3)) {
                app(\App\Services\Restaurant\RestaurantOrderService::class)->attachFromRequest($lims_sale_data, $request);
            }
        } catch (\Throwable $e) {
            \Log::error('restaurant order attach failed: '.$e->getMessage());
            if (! empty($posGuarded)) {
                throw $e;
            }
        }
        if (! empty($data['pos'])) {
            \App\Support\TableBoard::releaseToCashier($lims_sale_data);
            if (is_array($momoHold) && ! empty($momoHold['pending'])) {
                $pending = \Cache::get('pos:momo:'.$momoHold['pending']);
                if (is_array($pending)) {
                    $pending['sale_id'] = $lims_sale_data->id;
                    \Cache::put('pos:momo:'.$momoHold['pending'], $pending, now()->addMinutes(30));
                }
            }
        }
        if($data['sale_status'] == 3)
            $message = 'Sale successfully added to draft';
        else
            $message = ' Sale created successfully';
        if($mail_data['email'] && $data['sale_status'] == 1 && empty($data['momo_verified']) && empty($data['pos'])) {
            try {
                Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Sale Details' );
                });
            }
            catch(\Exception $e){
                $message = ' Sale created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }

        if($data['payment_status'] == 2 || $data['payment_status'] == 3  || $data['payment_status'] == 4 || ($data['pos'] && $data['paying_amount'] > 0)) {

            $lims_payment_data = new Payment();
            $lims_payment_data->user_id = Auth::id();

            if($data['paid_by_id'] == 1)
                $paying_method = 'Cash';
            elseif ($data['paid_by_id'] == 2) {
                $paying_method = 'Gift Card';
            }
            elseif ($data['paid_by_id'] == 10) {
                $paying_method = 'Credit';
            }
            elseif ($data['paid_by_id'] == 11) {
                $paying_method = 'Group Credit';
            }
            elseif ($data['paid_by_id'] == 9) {
                $paying_method = 'Pay Later';
            }
            elseif ($data['paid_by_id'] == 8) {
                $paying_method = 'Momo';
                if (! empty($data['momo_verified']) && ! empty($data['campay_reference'])) {
                    $data['payment_note'] = 'Campay '.$data['campay_reference'];
                } else {
                    $gateway = \App\Services\Restaurant\RestaurantPayments::gatewayNote(isset($data['campay_reference']) ? $data['campay_reference'] : '');
                    $data['payment_note'] = trim((isset($data['payment_note']) ? $data['payment_note'] : '').' '.$gateway);
                }
            }
            elseif ($data['paid_by_id'] == 3) {
                $paying_method = 'JE method';
                $lims_payment_data_debit = new Payment();

                $lims_payment_data_debit->user_id = Auth::id();
                if($cash_register_data) {
                    $lims_payment_data_debit->cash_register_id = $cash_register_data->id;
                }
                if($data['credit'] == null ) {
                    $lims_account_data = Account::where('is_default_debit', true)->first();
                }else{
                    $lims_account_data = Account::where('id', $data['debit'])->first();
                }
                $lims_payment_data_debit->account_id = $lims_account_data->id;
                $lims_payment_data_debit->debit_sale_id = $lims_sale_data->id;
                $data['payment_reference'] = 'spr-'.date("Ymd").'-'.date("his");
                $lims_payment_data_debit->payment_reference = $data['payment_reference'];
                $lims_payment_data_debit->amount = $data['paid_amount'];
                $lims_payment_data_debit->change = $data['paying_amount'] - $data['paid_amount'];
                $lims_payment_data_debit->paying_method = $paying_method;
                $lims_payment_data_debit->payment_note = $data['payment_note'];
                $lims_payment_data_debit->save();
            }
            elseif ($data['paid_by_id'] == 4)
                $paying_method = 'Cheque';
            elseif ($data['paid_by_id'] == 5)
                $paying_method = 'Paypal';
            elseif($data['paid_by_id'] == 6)
                $paying_method = 'Deposit';
            elseif ((int) $data['paid_by_id'] === 12)
                $paying_method = 'Visa';
            elseif($data['paid_by_id'] == 7) {
                $paying_method = 'Points';
                $lims_payment_data->used_points = $data['used_points'];
            }

            if($cash_register_data) {
                $lims_payment_data->cash_register_id = $cash_register_data->id;
            }
            $creditId = (! array_key_exists('credit', $data) || $data['credit'] === '' || $data['credit'] === null)
                ? null
                : $data['credit'];
            $lims_account_data = $this->paymentAccount($creditId);
            $lims_payment_data->account_id = $lims_account_data->id;
            $lims_payment_data->sale_id = $lims_sale_data->id;
            $data['payment_reference'] = 'spr-'.date("Ymd").'-'.date("his");
            $lims_payment_data->payment_reference = $data['payment_reference'];
            $lims_payment_data->amount = $data['paid_amount'];
            $lims_payment_data->change = $data['paying_amount'] - $data['paid_amount'];
            $lims_payment_data->paying_method = $paying_method;
            $lims_payment_data->payment_note = $data['payment_note'];
            if (! empty($data['campay_reference']) && \Illuminate\Support\Facades\Schema::hasColumn('payments', 'provider_reference')) {
                $lims_payment_data->provider = 'campay';
                $lims_payment_data->provider_reference = (string) $data['campay_reference'];
            }
            $lims_payment_data->save();

            $lims_payment_data = Payment::latest()->first();
            $data['payment_id'] = $lims_payment_data->id;
            if (stripos((string) $paying_method, 'Visa') !== false || stripos((string) $paying_method, 'Momo') !== false) {
                \App\Support\PaymentNotice::send($lims_customer_data, $lims_sale_data, $paying_method, $lims_payment_data->amount);
            }

            if($paying_method == 'Credit Card'){
                $lims_pos_setting_data = PosSetting::latest()->first();
                Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
                $token = $data['stripeToken'];
                $grand_total = $data['grand_total'];

                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $data['customer_id'])->first();

                if(!$lims_payment_with_credit_card_data) {
                    // Create a Customer:
                    $customer = \Stripe\Customer::create([
                        'source' => $token
                    ]);

                    // Charge the Customer instead of the card:
                    $charge = \Stripe\Charge::create([
                        'amount' => $grand_total * 100,
                        'currency' => 'usd',
                        'customer' => $customer->id
                    ]);
                    $data['customer_stripe_id'] = $customer->id;
                }
                else {
                    $customer_id =
                        $lims_payment_with_credit_card_data->customer_stripe_id;

                    $charge = \Stripe\Charge::create([
                        'amount' => $grand_total * 100,
                        'currency' => 'usd',
                        'customer' => $customer_id, // Previously stored, then retrieved
                    ]);
                    $data['customer_stripe_id'] = $customer_id;
                }
                $data['charge_id'] = $charge->id;
                PaymentWithCreditCard::create($data);
            }
            elseif ($paying_method == 'Gift Card') {
                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['paid_amount'];
                $lims_gift_card_data->save();
                PaymentWithGiftCard::create($data);
            }
            elseif ($paying_method == 'Cheque') {
                PaymentWithCheque::create($data);
            }
            elseif ($paying_method == 'Paypal') {
                $provider = new ExpressCheckout;
                $paypal_data = [];
                $paypal_data['items'] = [];
                foreach ($data['product_id'] as $key => $product_id) {
                    $lims_product_data = Product::find($product_id);
                    $paypal_data['items'][] = [
                        'name' => $lims_product_data->name,
                        'price' => ($data['subtotal'][$key]/$data['qty'][$key]),
                        'qty' => $data['qty'][$key]
                    ];
                }
                $paypal_data['items'][] = [
                    'name' => 'Order Tax',
                    'price' => $data['order_tax'],
                    'qty' => 1
                ];
                $paypal_data['items'][] = [
                    'name' => 'Order Discount',
                    'price' => $data['order_discount'] * (-1),
                    'qty' => 1
                ];
                $paypal_data['items'][] = [
                    'name' => 'Shipping Cost',
                    'price' => $data['shipping_cost'],
                    'qty' => 1
                ];
                if($data['grand_total'] != $data['paid_amount']){
                    $paypal_data['items'][] = [
                        'name' => 'Due',
                        'price' => ($data['grand_total'] - $data['paid_amount']) * (-1),
                        'qty' => 1
                    ];
                }
                //return $paypal_data;
                $paypal_data['invoice_id'] = $lims_sale_data->reference_no;
                $paypal_data['invoice_description'] = "Reference # {$paypal_data['invoice_id']} Invoice";
                $paypal_data['return_url'] = url('/sale/paypalSuccess');
                $paypal_data['cancel_url'] = url('/sale/create');

                $total = 0;
                foreach($paypal_data['items'] as $item) {
                    $total += $item['price']*$item['qty'];
                }

                $paypal_data['total'] = $total;
                $response = $provider->setExpressCheckout($paypal_data);
                $this->applyCustomerDeposit($lims_sale_data);
                if (! empty($posGuarded)) {
                    $this->queuePosSaleNotice($lims_sale_data, $request);
                    app(\App\Services\Sales\OrderSubmissionService::class)->commit($posSubmission, $lims_sale_data);
                    $posGuarded = false;
                }

                return redirect($response['paypal_link']);
            }
            elseif($paying_method == 'Deposit'){
                $lims_customer_data->deposit -= $data['paid_amount'];
                $lims_customer_data->save();
            }
            elseif($paying_method == 'Points'){
                $lims_customer_data->points -= $data['used_points'];
                $lims_customer_data->save();
            }
        }

        $this->applyCustomerDeposit($lims_sale_data);
        if (! empty($posGuarded)) {
            $this->queuePosSaleNotice($lims_sale_data, $request);
            app(\App\Services\Sales\OrderSubmissionService::class)->commit($posSubmission, $lims_sale_data);
            $posGuarded = false;
        }
        } catch (\Throwable $posCheckoutError) {
            app(\App\Services\Sales\OrderSubmissionService::class)->abort();
            $posGuarded = false;
            if ($posCheckoutError instanceof \App\Services\Sales\CheckoutConflictException) {
                return app(\App\Services\Sales\OrderSubmissionService::class)->conflictResponse($request);
            }
            if (! empty($data['pos']) && ($request->expectsJson() || $request->ajax())) {
                \Log::error('POS checkout failed: '.$posCheckoutError->getMessage());

                return response()->json([
                    'status' => 'failed',
                    'message' => 'The order was not saved. Your cart is still here. Retry uses the same checkout.',
                ], 500);
            }
            throw $posCheckoutError;
        }

        $biller = Biller::find($request->biller_id);

        if($data['paid_by_id'] == 1)
            $paying_method = 'Cash';
        elseif ($data['paid_by_id'] == 2)
            $paying_method = 'Gift Card';
        elseif ($data['paid_by_id'] == 3)
            $paying_method = 'JE Method';
        elseif ($data['paid_by_id'] == 4)
            $paying_method = 'Cheque';
        elseif ($data['paid_by_id'] == 5)
            $paying_method = 'Paypal';
        elseif($data['paid_by_id'] == 6)
            $paying_method = 'Deposit';
        elseif($data['paid_by_id'] == 7)
            $paying_method = 'Points';
        elseif($data['paid_by_id'] == 8)
            $paying_method = 'Momo/Orange';
        elseif($data['paid_by_id'] == 9)
            $paying_method = 'Pay Later';
        elseif($data['paid_by_id'] == 10)
            $paying_method = 'Credit';
        elseif($data['paid_by_id'] == 11)
            $paying_method = 'Group Credit';

        if (! empty($data['momo_verified'])) {
            $this->finishVerifiedPosMomo($lims_sale_data, $request, $lims_customer_data, $mail_data, $biller, $net_unit_price, $data);
            $this->applyCustomerDeposit($lims_sale_data);
            $message = ' Sale created successfully';
        } elseif (! empty($data['pos'])) {
            $message = 'Sale created successfully';
        } else {
            $message = ' Sale created successfully';
            try {
                app(\App\Services\Messaging\OperationalNotices::class)->queue(
                    'sale-notice-'.$lims_sale_data->id,
                    'sale_whatsapp',
                    ['sale_id' => $lims_sale_data->id]
                );
            } catch (\Throwable $e) {
                \Log::warning('Sale notice was not queued: '.$e->getMessage());
            }
        }

        $role = Role::find(Auth::user()->role_id);
        $role->revokePermissionTo('search_all_products');

        if (! empty($data['pos']) && (string) (isset($data['sale_status']) ? $data['sale_status'] : '') !== '3') {
            session(['pos_cart_clear' => 1]);
        }

        if($data['paid_by_id'] == 9 && (string) $lims_sale_data->sale_status !== '1') {
            return back()->with('message', $message);
        }

        if ($data['payment_status'] == 4) {
            if ($lims_sale_data->products->count() > 0) {
                Delivery::create([
                    'sale_id' => $lims_sale_data->id,
                    'reference_no' => 'dr-' . date("Ymd") . '-'. date("his"),
                    'user_id' => Auth::id(),
                    'customer_id' => $lims_customer_data->id,
                    'address' => $lims_customer_data->address.' '.$lims_customer_data->city.' '.$lims_customer_data->country,
                    'delivered_by' => Auth::user()->name,
                    'recieved_by' => $lims_customer_data->name,
                    'status' => 0,
                ]);
            }
        }

        if($data['pos'] == 1) {
            if (is_array($momoHold)) {
                $notice = ! empty($momoHold['failed'])
                    ? $momoHold['failed'].' The order is under Sales as due and in Payments.'
                    : 'Mobile Money was requested. The order stays under Sales as due and in Payments until the phone confirms.';

                return redirect()->route('payment.index')->with(! empty($momoHold['failed']) ? 'not_permitted' : 'message', $notice);
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(app(\App\Services\Sales\OrderSubmissionService::class)->confirmation($lims_sale_data));
            }
            if ((int) $data['paid_by_id'] === 9) {
                return redirect('sales/gen_invoice/'.$lims_sale_data->id.'?print=1')->with('message', $message);
            }
            if ((int) $data['paid_by_id'] === 8 && (int) $lims_sale_data->payment_status === 3) {
                return redirect()->route('payment.index')->with('message', 'Momo received. The remaining balance is in Payments.');
            }
            if($lims_sale_data->sale_status == '1') {
                return redirect('sales/gen_invoice/' . $lims_sale_data->id)->with('message', $message);
            }
            return redirect('pos')->with('message', $message);
        }else{
            if($lims_sale_data->sale_status == '1') {
                return redirect('sales/gen_invoice/' . $lims_sale_data->id)->with('message', $message);
            }
            return redirect('sales')->with('message', $message);
        }
    }


    public function addPaymentMTN(Request $request)
    {
        $verified = $this->verifyCampayTransaction($request->query('reference'));
        if (! $verified) {
            return back()->with('not_permitted', 'Mobile money was not verified. Nothing was marked paid.');
        }
        $data = $request->all();
        $data['sale_id'] = $verified['external'];
        $data['amount'] = $verified['amount'];
        $data['reference'] = $verified['reference'];
        if (! ctype_digit((string) $data['sale_id'])) {
            return back()->with('not_permitted', 'This payment is not tied to a sale.');
        }

        if (!$data['amount'])
            $data['amount'] = 0.00;

        $lims_sale_data = Sale::find($data['sale_id']);
        if (! $lims_sale_data) {
            return back()->with('not_permitted', 'This payment is not tied to a sale. Nothing was marked paid.');
        }
        $remaining = (float) $lims_sale_data->grand_total - (float) $lims_sale_data->paid_amount;
        if ((float) $data['amount'] > $remaining + 1) {
            return back()->with('not_permitted', 'The verified amount is larger than the balance. Nothing was marked paid.');
        }
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        $gatewayRef = isset($data['reference']) ? $data['reference'] : '';
        if (\App\Services\Restaurant\RestaurantPayments::alreadyRecorded($lims_sale_data->id, $gatewayRef) || (int) $lims_sale_data->payment_status === 4) {
            if ($to = $this->restaurantSaleRedirect($lims_sale_data)) {
                return $to->with('message', 'Payment already recorded');
            }
            return redirect('sales/gen_invoice/' . $lims_sale_data->id)->with('message', 'Payment already recorded');
        }

        $lims_sale_data->paid_amount += $data['amount'];
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        if ($balance > 0 || $balance < 0) {

            $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);
        } elseif ($balance == 0) {
            $lims_sale_data->payment_status = 4;
            if ($lims_sale_data->products->count() > 0) {
                Delivery::create([
                    'sale_id' => $lims_sale_data->id,
                    'reference_no' => 'dr-' . date("Ymd") . '-' . date("his"),
                    'user_id' => Auth::id(),
                    'customer_id' => $lims_customer_data->id,
                    'address' => $lims_customer_data->address . ' ' . $lims_customer_data->city . ' ' . $lims_customer_data->country,
                    'delivered_by' => Auth::user()->name,
                    'recieved_by' => $lims_customer_data->name,
                    'status' => 0,
                ]);
            }
        }
        $paying_method = 'Momo/Orange';

        $cash_register_data = CashRegister::where([
            ['user_id', Auth::id()],
            ['warehouse_id', $lims_sale_data->warehouse_id],
            ['status', true]
        ])->first();

        $lims_payment_data = new Payment();
        $lims_payment_data->user_id = Auth::id();
        $lims_payment_data->sale_id = $lims_sale_data->id;
        if($cash_register_data)
            $lims_payment_data->cash_register_id = $cash_register_data->id;
        $lims_payment_data->account_id = 1;
        $data['payment_reference'] = 'spr-' . date("Ymd") . '-'. date("his");
        $lims_payment_data->payment_reference = $data['payment_reference'];
        $lims_payment_data->amount = $data['amount'];
        $lims_payment_data->change = $balance - $data['amount'];
        $lims_payment_data->paying_method = $paying_method;
        $lims_payment_data->payment_note = trim((isset($data['payment_note']) ? $data['payment_note'] : '').' '.\App\Services\Restaurant\RestaurantPayments::gatewayNote(isset($data['reference']) ? $data['reference'] : ''));
        $lims_payment_data->save();
        $lims_sale_data->save();

        $lims_payment_data = Payment::latest()->first();

        $message = 'Payment created successfully';
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            try{
                Mail::send( 'mail.payment_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Payment Details' );
                });
            }
            catch(\Exception $e){
                $message = 'Payment created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }

        }
        if ($to = $this->restaurantSaleRedirect($lims_sale_data)) {
            return $to->with('message', $message);
        }
        return back()->with('message', $message);
    }

    public function momoHolder(Request $request)
    {
        $digits = preg_replace('/\D+/', '', (string) $request->input('phone'));
        $hit = app(\App\Services\Coth\CothHolderLookup::class)->holder($digits);

        return response()->json([
            'name' => isset($hit['name']) ? $hit['name'] : '',
            'blocked' => ! empty($hit['blocked']),
        ]);
    }

    /**
     * Ask Campay to prompt the phone. The sale is still created only after the debit is confirmed.
     * The attempt row is saved before Campay is contacted.
     */
    protected function beginPosMomo(Request $request, array $data)
    {
        $campay = app(\App\Services\CampayCollectService::class);
        $grand = (float) (isset($data['grand_total']) ? $data['grand_total'] : 0);
        $charge = (float) (isset($data['paid_amount']) ? $data['paid_amount'] : 0);
        if ($charge <= 0 || $charge > $grand + 0.01) {
            $charge = $grand;
        }
        $amount = (int) round($charge);
        if ($amount < 100 || $amount > (int) round($grand) + 1) {
            return $this->momoWaitResponse($request, null, 'Mobile Money needs a whole amount of at least 100 XAF.', 'failed');
        }
        $phone = $campay->momoNumber(! empty($data['momo_phone']) ? $data['momo_phone'] : '');
        if (! $phone) {
            return $this->momoWaitResponse($request, null, 'Enter an MTN or Orange Cameroon number for Mobile Money.', 'failed');
        }
        $orders = app(\App\Services\Sales\OrderSubmissionService::class);
        $checkoutKey = $orders->keyFrom($request);
        $payload = $data;
        unset($payload['_token'], $payload['momo_verified']);
        $payload['momo_phone'] = $phone;
        $payload['paid_amount'] = $amount;
        $payload['paying_amount'] = $amount;
        $payload['paid_by_id'] = 8;
        $payload['pos'] = 1;
        $payload['checkout_key'] = $checkoutKey;
        $payload['user_id'] = Auth::id();
        try {
            $claimed = app(\App\Services\Sales\PaymentAttemptService::class)->claim(
                $checkoutKey,
                $orders->hashPos($payload),
                $amount,
                $payload
            );
        } catch (\App\Services\Sales\CheckoutConflictException $e) {
            return $orders->conflictResponse($request);
        }
        $attempt = $claimed['attempt'];
        if ($attempt && ! empty($claimed['reuse'])) {
            if ($attempt->status === 'paid' && $attempt->sale_id) {
                $paidSale = Sale::find($attempt->sale_id);
                if ($paidSale) {
                    return $orders->confirmedResponse($request, $paidSale, true);
                }
            }
            $pendingToken = (string) $attempt->external_reference;
            $message = $attempt->status === 'unknown'
                ? 'The Mobile Money result is not confirmed yet. This checkout will not send another prompt until that attempt is reconciled.'
                : 'A Mobile Money prompt is already in progress. The order is placed when the client approves it on their phone.';

            return $this->momoWaitResponse($request, $pendingToken, $message, 'pending');
        }
        $pendingToken = $attempt ? (string) $attempt->external_reference : bin2hex(random_bytes(10));
        $payload['momo_token'] = $pendingToken;
        if ($attempt) {
            $stored = is_array($attempt->request_payload) ? $attempt->request_payload : [];
            $stored['momo_token'] = $pendingToken;
            $stored['checkout_key'] = $checkoutKey;
            $attempt->request_payload = $stored;
            $attempt->save();
        }
        try {
            $body = $campay->collect($phone, $amount, $pendingToken, 'POS sale');
        } catch (\Throwable $e) {
            if ($attempt) {
                app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'unknown', null, 'timeout');
            }

            return $this->momoWaitResponse($request, $pendingToken, 'Mobile Money did not answer. The cart is unchanged and this checkout will not send another prompt until the attempt is reconciled.', 'pending');
        }
        $campayStatus = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
        if (! is_array($body) || empty($body['reference'])) {
            if ($attempt && $campayStatus !== 'FAILED') {
                app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'unknown', null, 'no reference');

                return $this->momoWaitResponse($request, $pendingToken, 'Mobile Money did not confirm the prompt. Keep this checkout and retry the status check before sending another.', 'pending');
            }
            if ($attempt) {
                app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'failed', null, 'declined');
            }

            return $this->momoWaitResponse($request, null, $campay->collectError($body), 'failed');
        }
        if ($campayStatus === 'FAILED') {
            if ($attempt) {
                app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'failed', (string) $body['reference'], 'declined');
            }

            return $this->momoWaitResponse($request, null, $campay->collectError($body), 'failed');
        }
        if ($attempt) {
            app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'pending', (string) $body['reference']);
        }
        \Cache::put('pos:momo:'.$pendingToken, [
            'payload' => $payload,
            'reference' => (string) $body['reference'],
            'phone' => $phone,
            'amount' => $amount,
            'external' => $pendingToken,
            'user_id' => Auth::id(),
        ], now()->addMinutes(30));

        return $this->momoWaitResponse($request, $pendingToken, 'A Mobile Money prompt was sent. The order is placed when the client approves it on their phone.', 'pending');
    }

    protected function momoWaitResponse(Request $request, $token, $message, $status)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => $status,
                'watch' => $token,
                'payment_attempt' => $token,
                'message' => $message,
            ], $status === 'failed' ? 422 : 202);
        }
        if ($status === 'failed' || ! $token) {
            return back()->with('not_permitted', $message);
        }

        return redirect()->route('sale.pos')->with('message', $message)->with('momo_watch', $token);
    }

    public function posMomoWait($token)
    {
        $pending = $this->posMomoPending($token);
        if (! $pending) {
            return redirect('pos')->with('not_permitted', 'This Mobile Money request has expired. Start the sale again.');
        }
        $customerName = 'the customer';
        $customerId = isset($pending['payload']['customer_id']) ? $pending['payload']['customer_id'] : null;
        if ($customerId) {
            $customer = Customer::find($customerId);
            if ($customer && trim((string) $customer->name) !== '') {
                $customerName = $customer->name;
            }
        }

        return view('sale.momo_wait', [
            'customerName' => $customerName,
            'phone' => $pending['phone'],
            'amount' => $pending['amount'],
            'statusUrl' => route('pos.momo.status', ['token' => $token]),
        ]);
    }

    public function posMomoStatus($token)
    {
        $pending = $this->posMomoPending($token);
        if (! $pending) {
            return response()->json([
                'status' => 'failed',
                'message' => 'This Mobile Money request has expired. Start the sale again.',
            ]);
        }
        $note = 'Campay '.$pending['reference'];
        if (! empty($pending['sale_id'])) {
            $sale = Sale::find($pending['sale_id']);
            if ($sale && \App\Services\Restaurant\RestaurantPayments::hasReference($sale->id, $pending['reference'])) {
                return response()->json([
                    'status' => 'paid',
                    'url' => $this->posMomoDoneUrl($sale),
                ]);
            }
            $sale = $this->completePosMomo($token);
            if ($sale) {
                return response()->json([
                    'status' => 'paid',
                    'url' => $this->posMomoDoneUrl($sale),
                ]);
            }

            return response()->json(['status' => 'pending']);
        }
        $existing = Payment::where('payment_note', $note)->first();
        if (! $existing && ! empty($pending['reference']) && \Illuminate\Support\Facades\Schema::hasColumn('payments', 'provider_reference')) {
            $existing = Payment::where('provider', 'campay')->where('provider_reference', $pending['reference'])->first();
        }
        if ($existing && $existing->sale_id) {
            $sale = Sale::find($existing->sale_id);

            return response()->json([
                'status' => 'paid',
                'url' => $sale ? $this->posMomoDoneUrl($sale) : url('sales/gen_invoice/'.$existing->sale_id),
            ]);
        }
        if (empty($pending['reference'])) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Waiting to confirm the Mobile Money prompt.',
            ]);
        }
        $campay = app(\App\Services\CampayCollectService::class);
        $pattern = '/^'.preg_quote($pending['external'], '/').'$/';
        $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
        if ($outcome['state'] === 'paid' && ! empty($outcome['confirmed'])) {
            $sale = $this->completePosMomo($token);
            if (! $sale) {
                return response()->json(['status' => 'pending']);
            }

            return response()->json([
                'status' => 'paid',
                'url' => route('sale.pos'),
            ]);
        }
        if ($outcome['state'] === 'failed') {
            \Cache::forget('pos:momo:'.$token);

            return response()->json([
                'status' => 'failed',
                'message' => $campay->payerFailure(isset($outcome['reason']) ? $outcome['reason'] : '', $pending['amount']),
            ]);
        }

        return response()->json(['status' => 'pending']);
    }

    public function settlePendingPosMomo()
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('payment_attempts')) {
            return;
        }
        $attempts = \App\PaymentAttempt::whereIn('status', ['pending', 'unknown'])
            ->whereNotNull('provider_reference')
            ->where('updated_at', '>=', now()->subHours(12))
            ->orderByDesc('id')
            ->limit(20)
            ->get();
        foreach ($attempts as $attempt) {
            $token = (string) $attempt->external_reference;
            if ($token === '') {
                continue;
            }
            try {
                $this->completePosMomo($token);
            } catch (\Throwable $e) {
                \Log::warning('POS Mobile Money settlement failed', ['token' => $token, 'error' => $e->getMessage()]);
            }
        }
        $this->settleOpenSaleMomo();
    }

    protected function settleOpenSaleMomo()
    {
        $sales = Sale::where('payment_status', '!=', 4)
            ->where('updated_at', '>=', now()->subHours(12))
            ->orderByDesc('id')
            ->limit(30)
            ->get();
        $campay = app(\App\Services\CampayCollectService::class);
        foreach ($sales as $sale) {
            $pending = \Illuminate\Support\Facades\Cache::get('invoice-momo:'.$sale->id.':'.\App\Support\SalePayQr::token($sale));
            if (! is_array($pending) || empty($pending['reference'])) {
                continue;
            }
            if (\App\Services\Restaurant\RestaurantPayments::hasReference($sale->id, $pending['reference'])) {
                continue;
            }
            $pattern = ! empty($pending['external']) ? '/^'.preg_quote($pending['external'], '/').'$/' : null;
            $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
            if ($outcome['state'] !== 'paid' || empty($outcome['confirmed'])) {
                continue;
            }
            \App\Services\Restaurant\RestaurantPayments::recordGateway(
                $sale,
                $pending['amount'],
                $pending['reference'],
                $sale->user_id
            );
        }
    }

    public function completePosMomo($token)
    {
        $pending = $this->posMomoPending($token);
        if (! $pending) {
            return null;
        }
        $note = 'Campay '.$pending['reference'];
        if (! empty($pending['sale_id'])) {
            $sale = Sale::find($pending['sale_id']);
            if ($sale && \App\Services\Restaurant\RestaurantPayments::hasReference($sale->id, $pending['reference'])) {
                return $sale;
            }
            if ($sale) {
                $campay = app(\App\Services\CampayCollectService::class);
                $pattern = '/^'.preg_quote($pending['external'], '/').'$/';
                $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
                if ($outcome['state'] !== 'paid' || empty($outcome['confirmed'])) {
                    return null;
                }
                $result = \App\Services\Restaurant\RestaurantPayments::recordGateway(
                    $sale,
                    $pending['amount'],
                    $pending['reference'],
                    isset($pending['user_id']) ? $pending['user_id'] : $sale->user_id
                );
                if (in_array($result, ['recorded', 'duplicate', 'paid'], true)) {
                    $attempt = app(\App\Services\Sales\PaymentAttemptService::class)->findByExternal($token);
                    if ($attempt && $attempt->status !== 'paid') {
                        app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'paid', (string) $pending['reference']);
                    }

                    return $sale->fresh() ?: $sale;
                }

                return null;
            }
        }
        $existing = Payment::where('payment_note', $note)->first();
        if ($existing && $existing->sale_id) {
            return Sale::find($existing->sale_id);
        }
        $campay = app(\App\Services\CampayCollectService::class);
        $pattern = '/^'.preg_quote($pending['external'], '/').'$/';
        $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
        if ($outcome['state'] !== 'paid' || empty($outcome['confirmed'])) {
            return null;
        }
        if (! \Cache::add('pos_momo_lock:'.$token, 1, now()->addSeconds(60))) {
            return null;
        }
        $userId = isset($pending['user_id']) ? $pending['user_id'] : (isset($pending['payload']['user_id']) ? $pending['payload']['user_id'] : null);
        $user = $userId ? User::find($userId) : Auth::user();
        if ($user) {
            Auth::setUser($user);
        }
        $payload = $pending['payload'];
        $payload['paid_amount'] = (int) $pending['amount'];
        $payload['paying_amount'] = (int) $pending['amount'];
        $payload['paid_by_id'] = 8;
        $payload['momo_verified'] = 1;
        $payload['campay_reference'] = $pending['reference'];
        $payload['momo_token'] = $token;
        $payload['pos'] = 1;
        if ($user) {
            $payload['user_id'] = $user->id;
        }
        $request = Request::create('/', 'POST', $payload);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });
        $this->store($request);
        $done = $this->posMomoPending($token);
        $sale = ($done && ! empty($done['sale_id'])) ? Sale::find($done['sale_id']) : null;
        $paid = $sale && \App\Services\Restaurant\RestaurantPayments::hasReference($sale->id, $pending['reference']);
        if (! $paid) {
            \Cache::forget('pos_momo_lock:'.$token);

            return null;
        }

        return $sale;
    }

    /**
     * A hosted Campay page is not a payment. Only a confirmed phone debit can place the order.
     */
    public function addPaymentMTNPOS(Request $request)
    {
        $token = (string) $request->query('external_reference');
        $pending = $this->posMomoPending($token);
        if (! $pending) {
            return redirect('pos')->with('not_permitted', 'Mobile money was not approved on the phone. The order was not placed and nothing was marked paid.');
        }
        $campay = app(\App\Services\CampayCollectService::class);
        $pattern = '/^'.preg_quote($pending['external'], '/').'$/';
        $reference = (string) $request->query('reference', $pending['reference']);
        $outcome = $campay->collectionOutcome($reference, $pending['amount'], $pending['phone'], $pattern);
        if ($outcome['state'] !== 'paid' || empty($outcome['confirmed'])) {
            return redirect('pos')->with('not_permitted', 'Mobile money was not approved on the phone. The order was not placed and nothing was marked paid.');
        }

        return redirect()->route('pos.momo.wait', ['token' => $token]);
    }

    protected function posMomoPending($token)
    {
        $token = (string) $token;
        if (! preg_match('/^[a-f0-9]{20}$/', $token)) {
            return null;
        }
        $pending = \Cache::get('pos:momo:'.$token);
        if (is_array($pending)) {
            return $pending;
        }
        $attempt = app(\App\Services\Sales\PaymentAttemptService::class)->findByExternal($token);
        if (! $attempt || ! is_array($attempt->request_payload)) {
            return null;
        }
        $payload = $attempt->request_payload;

        return [
            'payload' => $payload,
            'reference' => (string) $attempt->provider_reference,
            'phone' => isset($payload['momo_phone']) ? $payload['momo_phone'] : '',
            'amount' => (int) $attempt->amount,
            'external' => (string) $attempt->external_reference,
            'user_id' => isset($payload['user_id']) ? $payload['user_id'] : null,
            'sale_id' => $attempt->sale_id,
        ];
    }

    public function posCheckoutStatus(Request $request, $key)
    {
        $orders = app(\App\Services\Sales\OrderSubmissionService::class);
        $row = $orders->find($key);
        if (! $row) {
            return response()->json([
                'status' => 'unknown',
                'message' => 'This checkout is not saved yet. You can retry it.',
            ]);
        }
        if ($row->status !== 'committed' || ! $row->sale_id) {
            return response()->json([
                'status' => 'pending',
                'message' => 'This checkout is still being saved.',
            ]);
        }
        $sale = Sale::find($row->sale_id);
        if (! $sale) {
            return response()->json(['status' => 'pending']);
        }

        return response()->json($orders->confirmation($sale, true));
    }

    protected function posMomoDoneUrl(Sale $sale)
    {
        if ((int) $sale->payment_status === 3) {
            return route('payment.index');
        }

        return url('sales/gen_invoice/'.$sale->id);
    }

    protected function queuePosSaleNotice($sale, Request $request)
    {
        $service = (string) $request->input('service_type');
        if (in_array($service, ['dine_in', 'take_away'], true)) {
            return;
        }
        if (\App\RestaurantOrder::where('sale_id', $sale->id)->exists()) {
            return;
        }
        try {
            app(\App\Services\Messaging\OperationalNotices::class)->queue(
                'sale-notice-'.$sale->id,
                'sale_whatsapp',
                ['sale_id' => $sale->id]
            );
        } catch (\Throwable $e) {
            \Log::warning('Sale notice was not queued: '.$e->getMessage());
        }
    }

    protected function finishVerifiedPosMomo(Sale $sale, Request $request, $customer, array $mail, $biller, $prices, array $data)
    {
        $reference = isset($data['campay_reference']) ? (string) $data['campay_reference'] : '';
        $note = 'Campay '.$reference;
        if ($reference === '' || ! \App\Services\Restaurant\RestaurantPayments::hasReference($sale->id, $reference)) {
            return;
        }
        try {
            $mayPlace = auth()->check() && (
                \App\Services\Restaurant\RestaurantAccess::can(auth()->user(), 'sales-add')
                || \App\Services\Restaurant\RestaurantAccess::can(auth()->user(), 'waiter-orders')
            );
            if ($mayPlace && (! isset($data['sale_status']) || (int) $data['sale_status'] !== 3)) {
                app(\App\Services\Restaurant\RestaurantOrderService::class)->attachFromRequest($sale, $request);
            }
        } catch (\Throwable $e) {
            \Log::error('restaurant order attach failed: '.$e->getMessage());
        }
        if (! \Cache::add('pos_momo_notified:'.$reference, 1, now()->addDays(14))) {
            return;
        }
        $this->queuePosSaleNotice($sale, $request);
        if ($customer && $customer->email) {
            try {
                Mail::send('mail.sale_details', $mail, function ($message) use ($mail) {
                    $message->to($mail['email'])->subject('Sale Details');
                });
            } catch (\Throwable $e) {
                \Log::warning('Paid Momo sale email failed: '.$e->getMessage());
            }
        }
        \App\Support\MoneyAlerts::staff(
            'Momo payment of XAF '.number_format((float) $sale->paid_amount, 0).' for '.$sale->reference_no.'.'
        );
    }

    public function sendWhatsappMsg($lims_customer_data, $lims_sale_data, $mail_data, $biller, $paying_method, $net_unit_price, $strict = false){
        if (strcasecmp((string) $paying_method, 'Deposit') === 0) {
            \App\Support\PaymentNotice::send(
                $lims_customer_data,
                $lims_sale_data,
                'Deposit',
                isset($lims_sale_data->paid_amount) ? $lims_sale_data->paid_amount : 0
            );
        }
        $lines = [];
        foreach ($mail_data['products'] as $key => $product) {
            $lines[] = [
                'name' => $product,
                'qty' => $mail_data['qty'][$key] ?? '',
                'unit_price' => $net_unit_price[$key] ?? 0,
                'total' => $mail_data['total'][$key] ?? 0,
            ];
        }

        $currencyCode = '';
        try {
            $currency = \App\Currency::find(optional(GeneralSetting::first())->currency);
            $currencyCode = $currency->code ?? '';
        } catch (\Throwable $e) {
            $currencyCode = '';
        }

        $orderDate = $lims_sale_data->created_at;
        if ($orderDate instanceof \DateTimeInterface) {
            $orderDate = $orderDate->format('D, M d, Y H:i');
        }

        $msg = \App\Support\WhatsAppMessage::saleConfirmation(
            $lims_customer_data->name,
            $lims_sale_data->reference_no,
            (string) $orderDate,
            $lines,
            $mail_data['grand_total'] ?? $lims_sale_data->grand_total,
            $paying_method,
            @$biller->name ?: @$biller->company_name,
            @$biller->address,
            @$lims_customer_data->address,
            $currencyCode
        );

        $message = 'Sale created successfully';
        $amount = $mail_data['grand_total'] ?? $lims_sale_data->grand_total;
        $money = function ($value) use ($currencyCode) {
            $formatted = is_numeric($value) ? number_format((float) $value, 2) : (string) $value;

            return trim(($currencyCode !== '' ? $currencyCode.' ' : '').$formatted);
        };
        $amountLabel = $money($amount);
        $itemParts = [];
        foreach ($lines as $index => $line) {
            $itemParts[] = ($index + 1).') '.($line['name'] ?? 'Item')
                .' x '.($line['qty'] ?? '')
                .' @ '.$money($line['unit_price'] ?? 0)
                .' = '.$money($line['total'] ?? 0);
        }
        $company = \App\Support\WhatsAppMessage::companyName();
        $servedBy = trim((string) (@$biller->name ?: @$biller->company_name));
        try{
            $router = app(\App\Services\Messaging\NotificationRouter::class);
            $template = ['success' => false];
            if ($router->saleReceiptIsApproved()) {
                $letterRef = \App\Support\LetterReference::next('whatsapp');
                $template = $router->sendSaleReceipt($lims_customer_data->phone_number, [
                    'name' => $lims_customer_data->name,
                    'company' => $company,
                    'order' => $lims_sale_data->reference_no,
                    'date' => (string) $orderDate,
                    'items' => $itemParts ? implode(' | ', $itemParts) : '-',
                    'total' => $amountLabel,
                    'payment' => $paying_method ?: '-',
                    'billing' => trim((string) (@$biller->address ?: '')) ?: '-',
                    'delivery' => trim((string) (@$lims_customer_data->address ?: '')) ?: '-',
                    'served_by' => $servedBy !== '' ? $servedBy : $company,
                    'reference' => $letterRef,
                ]);
            }
            if (empty($template['success'])) {
                $template = $router->sendSaleConfirmation(
                    $lims_customer_data->phone_number,
                    $lims_customer_data->name,
                    $company,
                    $lims_sale_data->reference_no,
                    $amountLabel
                );
            }
            if (empty($template['success'])) {
                $this->wpMessage($lims_customer_data->phone_number, $msg);
            }
        }
        catch(\Exception $e){
            if ($strict) {
                throw $e;
            }
            $message = 'Sale created successfully. Please setup your whatsapp setting.';
        }

        // send QR code (must not break the sale if the filesystem / WhatsApp fails)
        try {
            $path = public_path('images/sales/qr');
            if (! File::exists($path)) {
                File::makeDirectory($path, 0775, true);
            }
            $filename = 'qr_code_' . $lims_sale_data->reference_no . '.png';
            $url = url("sale/scan/$lims_sale_data->reference_no");
            QrCode::format('png')->size(300)->generate($url, $path . DIRECTORY_SEPARATOR . $filename);
            $this->wpAttachMessage($path . DIRECTORY_SEPARATOR . $filename, $lims_customer_data->phone_number, $filename);
            if (file_exists($path . DIRECTORY_SEPARATOR . $filename)) {
                @unlink($path . DIRECTORY_SEPARATOR . $filename);
            }
        } catch (\Throwable $e) {
            \Log::warning('Sale QR WhatsApp attach failed: '.$e->getMessage());
        }

        return $message;
    }

    public function sendMail(Request $request)
    {
        $data = $request->all();
        $lims_sale_data = Sale::find($data['sale_id']);
        $lims_product_sale_data = Product_Sale::where('sale_id', $data['sale_id'])->get();
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        if($lims_customer_data->email) {
            //collecting male data
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;

            foreach ($lims_product_sale_data as $key => $product_sale_data) {
                $lims_product_data = Product::find($product_sale_data->product_id);
                if($product_sale_data->variant_id) {
                    $variant_data = Variant::select('name')->find($product_sale_data->variant_id);
                    $mail_data['products'][$key] = $lims_product_data->name . ' [' . $variant_data->name . ']';
                }
                else
                    $mail_data['products'][$key] = $lims_product_data->name;
                if($lims_product_data->type == 'digital')
                    $mail_data['file'][$key] = url('/public/product/files').'/'.$lims_product_data->file;
                else
                    $mail_data['file'][$key] = '';
                if($product_sale_data->sale_unit_id){
                    $lims_unit_data = Unit::find($product_sale_data->sale_unit_id);
                    $mail_data['unit'][$key] = $lims_unit_data->unit_code;
                }
                else
                    $mail_data['unit'][$key] = '';

                $mail_data['qty'][$key] = $product_sale_data->qty;
                $mail_data['total'][$key] = $product_sale_data->qty;
            }

            $pdfBinary = null;
            try {
                $pdfBinary = $this->buildSaleInvoicePdfBinary($lims_sale_data->id);
            } catch (\Exception $e) {
                \Log::warning('Sale invoice PDF attach failed: '.$e->getMessage());
            }

            try{
                Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data, $pdfBinary, $lims_sale_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Sales Invoice '.$mail_data['reference_no'] );
                    if ($pdfBinary) {
                        $message->attachData($pdfBinary, $lims_sale_data->reference_no.'.pdf', [
                            'mime' => 'application/pdf',
                        ]);
                    }
                });
                $message = 'Mail sent successfully';
            }
            catch(\Exception $e){
                $message = 'Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }
        else
            $message = 'Customer doesnt have email!';

        return redirect()->back()->with('message', $message);
    }

    /**
     * Shared A4 Beyond sales invoice PDF bytes (WhatsApp / email attachment).
     */
    public function buildSaleInvoicePdfBinary($id)
    {
        $lims_sale_data = Sale::find($id);
        if (! $lims_sale_data) {
            throw new \RuntimeException('Sale not found');
        }

        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $lims_biller_data = Biller::find($lims_sale_data->biller_id);
        $lims_warehouse_data = Warehouse::find($lims_sale_data->warehouse_id);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        $lims_payment_data = Payment::where('sale_id', $id)->get();
        $setting = GeneralSetting::first();

        $numberToWords = new NumberToWords();
        if (\App::getLocale() == 'ar' || \App::getLocale() == 'hi' || \App::getLocale() == 'vi' || \App::getLocale() == 'en-gb') {
            $numberTransformer = $numberToWords->getNumberTransformer('en');
        } else {
            $numberTransformer = $numberToWords->getNumberTransformer(\App::getLocale());
        }
        $numberInWords = $numberTransformer->toWords($lims_sale_data->grand_total);

        $viewData = [
            'header' => $setting->email_header,
            'footer' => $setting->email_footer,
            'water_mark' => $setting->email_water_mark,
            'lims_sale_data' => $lims_sale_data,
            'lims_product_sale_data' => $lims_product_sale_data,
            'lims_biller_data' => $lims_biller_data,
            'lims_warehouse_data' => $lims_warehouse_data,
            'lims_customer_data' => $lims_customer_data,
            'lims_payment_data' => $lims_payment_data,
            'numberInWords' => $numberInWords,
        ];
        if (($setting->invoice_format ?? '') === 'mini') {
            $height = 360 + (max(1, $lims_product_sale_data->count()) * 28);
            $pdf = PDF::loadView('pdf.sale_mini', $viewData)->setPaper([0, 0, 249.45, $height], 'portrait');
        } else {
            $pdf = PDF::loadView('pdf.sale_pdf', $viewData)->setPaper('A4', 'portrait');
        }

        return $pdf->output();
    }

    public function paypalSuccess(Request $request)
    {
        $lims_sale_data = Sale::latest()->first();
        $lims_payment_data = Payment::latest()->first();
        $lims_product_sale_data = Product_Sale::where('sale_id', $lims_sale_data->id)->get();
        $provider = new ExpressCheckout;
        $token = $request->token;
        $payerID = $request->PayerID;
        $paypal_data['items'] = [];
        foreach ($lims_product_sale_data as $key => $product_sale_data) {
            $lims_product_data = Product::find($product_sale_data->product_id);
            $paypal_data['items'][] = [
                'name' => $lims_product_data->name,
                'price' => ($product_sale_data->total/$product_sale_data->qty),
                'qty' => $product_sale_data->qty
            ];
        }
        $paypal_data['items'][] = [
            'name' => 'order tax',
            'price' => $lims_sale_data->order_tax,
            'qty' => 1
        ];
        $paypal_data['items'][] = [
            'name' => 'order discount',
            'price' => $lims_sale_data->order_discount * (-1),
            'qty' => 1
        ];
        $paypal_data['items'][] = [
            'name' => 'shipping cost',
            'price' => $lims_sale_data->shipping_cost,
            'qty' => 1
        ];
        if($lims_sale_data->grand_total != $lims_sale_data->paid_amount){
            $paypal_data['items'][] = [
                'name' => 'Due',
                'price' => ($lims_sale_data->grand_total - $lims_sale_data->paid_amount) * (-1),
                'qty' => 1
            ];
        }

        $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
        $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
        $paypal_data['return_url'] = url('/sale/paypalSuccess');
        $paypal_data['cancel_url'] = url('/sale/create');

        $total = 0;
        foreach($paypal_data['items'] as $item) {
            $total += $item['price']*$item['qty'];
        }

        $paypal_data['total'] = $lims_sale_data->paid_amount;
        $response = $provider->getExpressCheckoutDetails($token);
        $response = $provider->doExpressCheckoutPayment($paypal_data, $token, $payerID);
        $data['payment_id'] = $lims_payment_data->id;
        $data['transaction_id'] = $response['PAYMENTINFO_0_TRANSACTIONID'];
        PaymentWithPaypal::create($data);
        return redirect('sales')->with('message', 'Sales created successfully');
    }

    public function paypalPaymentSuccess(Request $request, $id)
    {
        $lims_payment_data = Payment::find($id);
        $provider = new ExpressCheckout;
        $token = $request->token;
        $payerID = $request->PayerID;
        $paypal_data['items'] = [];
        $paypal_data['items'][] = [
            'name' => 'Paid Amount',
            'price' => $lims_payment_data->amount,
            'qty' => 1
        ];
        $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
        $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
        $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess');
        $paypal_data['cancel_url'] = url('/sale');

        $total = 0;
        foreach($paypal_data['items'] as $item) {
            $total += $item['price']*$item['qty'];
        }

        $paypal_data['total'] = $total;
        $response = $provider->getExpressCheckoutDetails($token);
        $response = $provider->doExpressCheckoutPayment($paypal_data, $token, $payerID);
        $data['payment_id'] = $lims_payment_data->id;
        $data['transaction_id'] = $response['PAYMENTINFO_0_TRANSACTIONID'];
        PaymentWithPaypal::create($data);
        return redirect('sales')->with('message', 'Payment created successfully');
    }

    public function getProduct($id)
    {
        $role = Role::find(Auth::user()->role_id);
        $lims_product_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
        ->where([
            ['products.is_active', true],
            ['product_warehouse.warehouse_id', $id],
        ])
        ->whereNull('product_warehouse.variant_id')
        ->whereNull('product_warehouse.product_batch_id')
        ->select('product_warehouse.*')
        ->get();

        config()->set('database.connections.mysql.strict', false);
        \DB::reconnect(); //important as the existing connection if any would be in strict mode

        $lims_product_with_batch_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
        ->where([
            ['products.is_active', true],
            ['product_warehouse.warehouse_id', $id],
        ])
        ->whereNull('product_warehouse.variant_id')
        ->whereNotNull('product_warehouse.product_batch_id')
        ->select('product_warehouse.*')
        ->groupBy('product_warehouse.product_id')
        ->get();
        $role = Role::find(Auth::user()->role_id);
        $allowsMultipleBatch = false;
        try {
            $allowsMultipleBatch = $role && $role->hasPermissionTo('multiple_batch');
        } catch (\Throwable $e) {
            $allowsMultipleBatch = false;
        }
        if ($allowsMultipleBatch) {
            foreach ($lims_product_with_batch_warehouse_data as $item) {
                $product_batch = ProductBatch::where('product_id', $item->product_id)->where('qty', '>', 0)->orderBy('expired_date')->first();
                $product_batch_qty = ProductBatch::where('product_id', $item->product_id)->sum('qty');
                if(isset($product_batch)) {
                    $item['product_batch_id'] = $product_batch->id;
                    $item['qty'] = $product_batch_qty;
                    $item['expired_date'] = $product_batch->expired_date;
                    $item['created_at'] = $product_batch->created_at;
                    $item['updated_at'] = $product_batch->updated_at;
                }
            }
        }

        //now changing back the strict ON
        config()->set('database.connections.mysql.strict', true);
        \DB::reconnect();

        $lims_product_with_variant_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
        ->where([
            ['products.is_active', true],
            ['product_warehouse.warehouse_id', $id],
        ])->whereNotNull('product_warehouse.variant_id')->select('product_warehouse.*')->get();

        $product_code = [];
        $product_name = [];
        $product_qty = [];
        $product_price = [];
        $product_data = [];
        //product without variant
        foreach ($lims_product_warehouse_data as $product_warehouse)
        {
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $lims_product_data = Product::find($product_warehouse->product_id);
            $product_code[] =  $lims_product_data->code;
            $product_name[] = htmlspecialchars($lims_product_data->name);
            $product_type[] = $lims_product_data->type;
            $product_id[] = $lims_product_data->id;
            $product_list[] = $lims_product_data->product_list;
            $qty_list[] = $lims_product_data->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $product_expired_date[] = null;
        }
        //product with batches
        foreach ($lims_product_with_batch_warehouse_data as $product_warehouse)
        {
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $lims_product_data = Product::find($product_warehouse->product_id);
            $product_code[] =  $lims_product_data->code;
            $product_name[] = htmlspecialchars($lims_product_data->name);
            $product_type[] = $lims_product_data->type;
            $product_id[] = $lims_product_data->id;
            $product_list[] = $lims_product_data->product_list;
            $qty_list[] = $lims_product_data->qty_list;
            $product_batch_data = ProductBatch::select('id', 'batch_no', 'expired_date')->find($product_warehouse->product_batch_id);
            $batch_no[] = $product_batch_data->batch_no;
            $product_batch_id[] = $product_batch_data->id;
            $product_expired_date[] = $product_batch_data->expired_date;
        }
        //product with variant
        foreach ($lims_product_with_variant_warehouse_data as $product_warehouse)
        {
            $product_qty[] = $product_warehouse->qty;
            $lims_product_data = Product::find($product_warehouse->product_id);
            $lims_product_variant_data = ProductVariant::select('item_code')->FindExactProduct($product_warehouse->product_id, $product_warehouse->variant_id)->first();
            $product_code[] =  $lims_product_variant_data->item_code;
            $product_name[] = htmlspecialchars($lims_product_data->name);
            $product_type[] = $lims_product_data->type;
            $product_id[] = $lims_product_data->id;
            $product_list[] = $lims_product_data->product_list;
            $qty_list[] = $lims_product_data->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $product_expired_date[] = null;
        }
        //retrieve product with type of digital and combo
        $lims_product_data = Product::whereNotIn('type', ['standard'])->where('is_active', true)->get();
        foreach ($lims_product_data as $product)
        {
            $product_qty[] = $product->qty;
            $product_code[] =  $product->code;
            $product_name[] = $product->name;
            $product_type[] = $product->type;
            $product_id[] = $product->id;
            $product_list[] = $product->product_list;
            $qty_list[] = $product->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $product_expired_date[] = null;
        }

        if ($role->permissions()->where('name', 'search_all_products')->exists()) {
            $zero_stock = Product::whereNotIn('id', $product_id)->where('is_active', true)->get();
            foreach ($zero_stock as $zero) {
                $product_qty[] = $zero->qty;
                $product_price[] = $zero->price;
                $lims_product_data = $zero;
                $product_code[] = $zero->code;
                $product_name[] = htmlspecialchars($zero->name);
                $product_type[] = $zero->type;
                $product_id[] = $zero->id;
                $product_list[] = null;
                $qty_list[] = null;
                $batch_no[] = null;
                $product_batch_id[] = null;
                $product_expired_date[] = null;
            }
        }

        $product_data = [$product_code, $product_name, $product_qty, $product_type, $product_id, $product_list, $qty_list, $product_price, $batch_no, $product_batch_id, $product_expired_date];
        return $product_data;
    }

    public function searchAllProducts()
    {
        $role = Role::find(Auth::user()->role_id);
        $permission = Permission::firstOrCreate(['name' => 'search_all_products', 'guard_name' => 'web']);
        if (! $role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        return redirect()->route('sale.pos');
    }

    public function searchQuickProducts()
    {
        $role = Role::find(Auth::user()->role_id);
        if ($role->permissions()->where('name', 'search_all_products')->exists()) {
            $role->revokePermissionTo('search_all_products');
        }

        return redirect()->route('sale.pos');
    }

    public function posSale()
    {
        $role = Role::find(Auth::user()->role_id);
        $canPos = false;
        try {
            $canPos = $role && $role->hasPermissionTo('sales-pos');
        } catch (\Throwable $e) {
        }
        if($canPos || Auth::user()->hasFullAdminAccess()){
            $permissions = Role::findByName($role->name)->permissions;
            foreach ($permissions as $permission)
                $all_permission[] = $permission->name;
            if(empty($all_permission))
                $all_permission[] = 'dummy text';
            if (Auth::user()->isSuperAdmin()) {
                foreach (['price-change', 'search_all_products'] as $ownerPermission) {
                    if (! in_array($ownerPermission, $all_permission, true)) {
                        $all_permission[] = $ownerPermission;
                    }
                }
            }

            $lims_customer_list = Customer::select('id', 'name', 'phone_number', 'email', 'address', 'city', 'deposit', 'expense', 'points')->where('is_active', true)->get();
            $customer_owing = \App\Sale::selectRaw('customer_id, SUM(grand_total - paid_amount) as owing')
                ->where('payment_status', '!=', 4)
                ->whereColumn('paid_amount', '<', 'grand_total')
                ->groupBy('customer_id')
                ->pluck('owing', 'customer_id')
                ->toArray();
            $lims_account_list = Account::select('id', 'name', 'account_no', 'is_default', 'is_default_debit', 'is_active')->where('is_active', true)->get();
            $lims_customer_group_all = CustomerGroup::select('id', 'name')->where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::select('id', 'name')->where('is_active', true)->get();
            $lims_biller_list = Biller::select('id', 'name', 'company_name', 'email', 'phone_number', 'address', 'city')->where('is_active', true)->get();
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $lims_tax_list = Tax::select('id', 'name', 'rate')->where('is_active', true)->get();
            $lims_unit_list = Unit::select('id', 'unit_name', 'unit_code')->where('is_active', true)->get();
            $lims_category_list = Category::select('id', 'name', 'parent_id', 'image')->where('is_active', true)->get();

            $canSearchAllProducts = in_array('search_all_products', $all_permission, true);
            $baseProductsLimit = $canSearchAllProducts ? 900 : 300;
            $variantProductsLimit = $canSearchAllProducts ? 400 : 180;

            $baseProductQuery = Product::select('id', 'name', 'code', 'image', 'price')
                ->ActiveFeatured()
                ->where(function ($query) {
                    $query->whereNull('is_variant')->orWhere('is_variant', 0);
                })
                ->orderBy('id', 'desc')
                ->take($baseProductsLimit);
            $lims_product_list = $baseProductQuery->get();

            foreach ($lims_product_list as $key => $product) {
                $images = explode(",", $product->image);
                $product->base_image = $images[0];
            }

            $variantProductQuery = Product::select('id', 'name', 'code', 'image', 'price')
                ->ActiveFeatured()
                ->where('is_variant', 1)
                ->with(['variant' => function ($query) {
                    $query->select('variants.id', 'name')->orderBy('position');
                }])
                ->orderBy('id', 'desc')
                ->take($variantProductsLimit);
            $lims_product_list_with_variant = $variantProductQuery->get();

            foreach ($lims_product_list_with_variant as $product) {
                $images = explode(",", $product->image);
                $product->base_image = $images[0];
                $lims_product_variant_data = $product->variant;
                $main_name = $product->name;
                $temp_arr = [];
                foreach ($lims_product_variant_data as $key => $variant) {
                    $product->name = $main_name.' ['.$variant->name.']';
                    $product->code = $variant->pivot['item_code'];
                    $lims_product_list[] = clone($product);
                }
            }

            $lims_product_list = $this->sortByOrderFrequency($lims_product_list);
            $product_number = count($lims_product_list);
            $lims_pos_setting_data = PosSetting::latest()->first();
            $general_setting_defaults = \App\GeneralSetting::latest()->first();
            $default_warehouse_id = $general_setting_defaults->default_warehouse_id ?? null;
            $default_biller_id = $general_setting_defaults->default_biller_id ?? null;
            // Prefer configured POS warehouse; then the General Settings default;
            // if missing/empty stock, use warehouse with most SKUs.
            $richestWarehouseId = \DB::table('product_warehouse')
                ->select('warehouse_id', \DB::raw('COUNT(DISTINCT product_id) as sku_count'), \DB::raw('SUM(qty) as total_qty'))
                ->where('qty', '>', 0)
                ->groupBy('warehouse_id')
                ->orderByDesc('sku_count')
                ->orderByDesc('total_qty')
                ->value('warehouse_id');
            if (! $lims_pos_setting_data) {
                $lims_pos_setting_data = new PosSetting();
            }
            if (! $lims_pos_setting_data->warehouse_id && $default_warehouse_id) {
                $lims_pos_setting_data->warehouse_id = $default_warehouse_id;
            }
            $configuredWarehouseId = $lims_pos_setting_data->warehouse_id ?: null;
            $configuredStock = $configuredWarehouseId
                ? (int) \DB::table('product_warehouse')
                    ->where('warehouse_id', $configuredWarehouseId)
                    ->where('qty', '>', 0)
                    ->selectRaw('COUNT(DISTINCT product_id) as c')
                    ->value('c')
                : 0;
            if (! $configuredWarehouseId || $configuredStock < 1) {
                if ($richestWarehouseId) {
                    $lims_pos_setting_data->warehouse_id = $richestWarehouseId;
                } elseif ($lims_warehouse_list->count()) {
                    $lims_pos_setting_data->warehouse_id = $lims_warehouse_list->first()->id;
                }
            }
            if (! $lims_pos_setting_data->biller_id && $default_biller_id) {
                $lims_pos_setting_data->biller_id = $default_biller_id;
            }
            if (! $lims_pos_setting_data->biller_id && $lims_biller_list->count()) {
                $lims_pos_setting_data->biller_id = $lims_biller_list->first()->id;
            }
            $lims_brand_list = Brand::select('id', 'title', 'image')->where('is_active', true)->get();

            if(Auth::user()->role_id > 2 && config('staff_access') == 'own') {
                $recent_sale = Sale::where([
                    ['sale_status', 1],
                    ['user_id', Auth::id()]
                ])->orderBy('id', 'desc')->take(10)->get();
                $recent_draft = Sale::where([
                    ['sale_status', 3],
                    ['user_id', Auth::id()]
                ])->orderBy('id', 'desc')->take(10)->get();
            }
            else {
                $recent_sale = Sale::where('sale_status', 1)->orderBy('id', 'desc')->take(10)->get();
                $recent_draft = Sale::where('sale_status', 3)->orderBy('id', 'desc')->take(10)->get();
            }

            $lims_account_default = Account::where('is_default', true)->first();
            $lims_account_default_debit = Account::where('is_default_debit', true)->first();
            $lims_coupon_list = Coupon::where('is_active',true)->get();
            $flag = 0;
            list($lims_customer_list, $lims_warehouse_list, $lims_biller_list, $lims_pos_setting_data) = $this->companySaleLists(
                $lims_customer_list,
                $lims_warehouse_list,
                $lims_biller_list,
                $lims_pos_setting_data
            );

            return view('sale.pos', compact('all_permission', 'lims_customer_list', 'customer_owing', 'lims_customer_group_all', 'lims_warehouse_list', 'lims_reward_point_setting_data', 'lims_product_list', 'product_number', 'lims_tax_list', 'lims_biller_list', 'lims_pos_setting_data', 'lims_brand_list', 'lims_category_list', 'recent_sale', 'recent_draft', 'lims_coupon_list', 'flag', 'lims_account_list', 'lims_account_default', 'lims_account_default_debit', 'lims_category_list', 'lims_unit_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function getProductByFilter($category_id, $brand_id)
    {
        $data = [];
        if(($category_id != 0) && ($brand_id != 0)){
            $lims_product_list = DB::table('products')
                                ->join('categories', 'products.category_id', '=', 'categories.id')
                                ->where([
                                    ['products.is_active', true],
                                    ['products.category_id', $category_id],
                                    ['brand_id', $brand_id]
                                ])->orWhere([
                                    ['categories.parent_id', $category_id],
                                    ['products.is_active', true],
                                    ['brand_id', $brand_id]
                                ])->select('products.name', 'products.code', 'products.image', 'products.price')->get();
        }
        elseif(($category_id != 0) && ($brand_id == 0)){
            $lims_product_list = DB::table('products')
                                ->join('categories', 'products.category_id', '=', 'categories.id')
                                ->where([
                                    ['products.is_active', true],
                                    ['products.category_id', $category_id],
                                ])->orWhere([
                                    ['categories.parent_id', $category_id],
                                    ['products.is_active', true]
                                ])->select('products.id', 'products.name', 'products.code', 'products.image', 'products.price', 'products.is_variant')->get();
        }
        elseif(($category_id == 0) && ($brand_id != 0)){
            $lims_product_list = Product::where([
                                ['brand_id', $brand_id],
                                ['is_active', true]
                            ])
                            ->select('products.id', 'products.name', 'products.code', 'products.image', 'products.price', 'products.is_variant')
                            ->get();
        }
        else
            $lims_product_list = Product::where('is_active', true)->get();

        $index = 0;
        foreach ($lims_product_list as $product) {
            if($product->is_variant) {
                $lims_product_data = Product::select('id')->find($product->id);
                $lims_product_variant_data = $lims_product_data->variant()->orderBy('position')->get();
                foreach ($lims_product_variant_data as $key => $variant) {
                    $data['name'][$index] = \App\Support\PosDisplay::name($product->name.' ['.$variant->name.']', $product->price);
                    $data['code'][$index] = $variant->pivot['item_code'];
                    $data['price'][$index] = $product->price;
                    $images = explode(",", $product->image);
                    $data['image'][$index] = $this->posTileImage($images[0]);
                    $index++;
                }
            }
            else {
                $data['name'][$index] = \App\Support\PosDisplay::name($product->name, $product->price);
                $data['code'][$index] = $product->code;
                $data['price'][$index] = $product->price;
                $images = explode(",", $product->image);
                $data['image'][$index] = $this->posTileImage($images[0]);
                $index++;
            }
        }
        return $data;
    }

    public function getFeatured()
    {
        $data = [];
        $lims_product_list = $this->sortByOrderFrequency(Product::where([
            ['is_active', true],
            ['featured', true]
        ])->select('products.id', 'products.name', 'products.code', 'products.image', 'products.price', 'products.is_variant')->get());

        $index = 0;
        foreach ($lims_product_list as $product) {
            if($product->is_variant) {
                $lims_product_data = Product::select('id')->find($product->id);
                $lims_product_variant_data = $lims_product_data->variant()->orderBy('position')->get();
                foreach ($lims_product_variant_data as $key => $variant) {
                    $data['name'][$index] = \App\Support\PosDisplay::name($product->name.' ['.$variant->name.']', $product->price);
                    $data['code'][$index] = $variant->pivot['item_code'];
                    $data['price'][$index] = $product->price;
                    $images = explode(",", $product->image);
                    $data['image'][$index] = $this->posTileImage($images[0]);
                    $index++;
                }
            }
            else {
                $data['name'][$index] = \App\Support\PosDisplay::name($product->name, $product->price);
                $data['code'][$index] = $product->code;
                $data['price'][$index] = $product->price;
                $images = explode(",", $product->image);
                $data['image'][$index] = $this->posTileImage($images[0]);
                $index++;
            }
        }
        return $data;
    }

    /**
     * Best sellers by quantity come first.
     */
    protected function sortByOrderFrequency($products)
    {
        $ranks = $this->productOrderRanks();
        $items = $products instanceof \Illuminate\Support\Collection ? $products : collect($products);

        return $items->sortByDesc(function ($product) use ($ranks) {
            $id = (int) (is_object($product) ? $product->id : 0);
            $rank = isset($ranks[$id]) ? $ranks[$id] : ['orders' => 0, 'qty' => 0];

            return sprintf('%012d%08d%08d', (int) round($rank['qty']), (int) $rank['orders'], $id);
        })->values();
    }

    protected function productOrderRanks()
    {
        if (! \Schema::hasTable('product_sales')) {
            return [];
        }
        $ranks = [];
        $rows = \DB::table('product_sales')
            ->select('product_id', \DB::raw('COUNT(*) as order_count'), \DB::raw('SUM(qty) as sold_qty'))
            ->groupBy('product_id')
            ->get();
        foreach ($rows as $row) {
            $ranks[(int) $row->product_id] = [
                'orders' => (int) $row->order_count,
                'qty' => (float) $row->sold_qty,
            ];
        }

        return $ranks;
    }

    protected function posTileImage($filename)
    {
        return \App\Support\PosProductImage::url($filename, false);
    }

    public function getCustomerGroup($id)
    {
         $lims_customer_data = Customer::find($id);
         $lims_customer_group_data = CustomerGroup::find($lims_customer_data->customer_group_id);
         return $lims_customer_group_data->percentage;
    }

    public function getBatchProduct($id) {
        $products = ProductBatch::where('product_id', $id)->select('batch_no', 'qty', 'expired_date')->where('qty', '>', 0)->get()->toArray();
        return $products;
    }



    public function storeModel(Request $request)
    {
        $category = \App\Category::where('id', $request->input('category'))->where('is_active', 1)->first();
        $categoryName = $category ? strtolower(trim((string) $category->name)) : '';
        if (! in_array($categoryName, ['bar', 'restaurant'], true)) {
            return response()->json(['error' => 'Select Bar or Restaurant.'], 422);
        }
        if (trim((string) $request->input('product_name')) === '' || (float) $request->input('product_price') <= 0) {
            return response()->json(['error' => 'Name and price are required.'], 422);
        }

        $this->validate($request, [
            'name' => [
                'max:255',
                Rule::unique('products')->where(function ($query) {
                    return $query->where('is_active', 1);
                }),
            ]
        ]);

        $data = $request->all();
        $data['type'] = 'digital';
        $data['barcode_symbology'] = 'C128';
        $data['name'] = htmlspecialchars(trim($data['product_name']));
        $data['code'] = mt_rand(10000000, 99999999);
        $data['price'] = $data['product_price'];
        $data['cost'] = $data['product_price'] - ($data['product_price']/100 * $data['profit']);
        $data['unit_id'] = $data['unit'];
        $data['category_id'] = $data['category'];
        $data['purchase_unit_id'] = $data['unit'];
        $data['sale_unit_id'] = 0;
        $data['rent_price_per_hour'] =  0;
        $data['rent_price_per_day'] = 0;
        $data['rent_price_per_month'] = 0;
        $data['qty'] = 0;
        $data['is_active'] = true;
        $data['featured'] = true;
        $data['image'] = 'zummXD2dvAtI.png';
        $lims_product_data = Product::create($data);

        $warehouse = Warehouse::where('is_active', true)->first();
        Product_Warehouse::create([
            "product_id" => $lims_product_data->id,
            "warehouse_id" => $warehouse->id,
            "qty" => $data['qty'],
        ]);

        if($lims_product_data) {

            $todayDate = date('Y-m-d');

            $product[] = $lims_product_data->name;
            $product[] = $lims_product_data->code;
            $product[] = $lims_product_data->price;
            $product[] = 0;
            $product[] = 'No Tax';
            $product[] = $lims_product_data->tax_method;
            if($lims_product_data->type == 'standard'){
                $units = Unit::where("base_unit", $lims_product_data->unit_id)
                    ->orWhere('id', $lims_product_data->unit_id)
                    ->get();
                $unit_name = array();
                $unit_operator = array();
                $unit_operation_value = array();
                foreach ($units as $unit) {
                    if($lims_product_data->sale_unit_id == $unit->id) {
                        array_unshift($unit_name, $unit->unit_name);
                        array_unshift($unit_operator, $unit->operator);
                        array_unshift($unit_operation_value, $unit->operation_value);
                    }
                    else {
                        $unit_name[]  = $unit->unit_name;
                        $unit_operator[] = $unit->operator;
                        $unit_operation_value[] = $unit->operation_value;
                    }
                }
                $product[] = implode(",",$unit_name) . ',';
                $product[] = implode(",",$unit_operator) . ',';
                $product[] = implode(",",$unit_operation_value) . ',';
            }
            else{
                $product[] = 'n/a'. ',';
                $product[] = 'n/a'. ',';
                $product[] = 'n/a'. ',';
            }
            $product[] = $lims_product_data->id;
            $product[] = null;
            $product[] = 0;
            $product[] = 0;
            $product[] = 'digital';
            $product[] = 0;
            return $product;

        } else {
            return back()->with('message', 'Product created successfully');
        }
    }



    public function limsProductSearch(Request $request)
    {
        $todayDate = date('Y-m-d');
        $product_code = explode("(", $request['data']);
        $product_code[0] = rtrim($product_code[0], " ");
        $product_variant_id = null;
        $lims_product_data = Product::where([
            ['code', $product_code[0]],
            ['is_active', true]
        ])->first();
        if(!$lims_product_data) {
            $lims_product_data = Product::join('product_variants', 'products.id', 'product_variants.product_id')
                ->select('products.*', 'product_variants.id as product_variant_id', 'product_variants.item_code', 'product_variants.additional_price')
                ->where([
                    ['product_variants.item_code', $product_code[0]],
                    ['products.is_active', true]
                ])->first();
            if ($lims_product_data) {
                $product_variant_id = $lims_product_data->product_variant_id;
            }
        }
        if (! $lims_product_data) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $product[] = $lims_product_data->name;
        if($lims_product_data->is_variant){
            $product[] = $lims_product_data->item_code;
            $lims_product_data->price += $lims_product_data->additional_price;
        }
        else
            $product[] = $lims_product_data->code;

        if($lims_product_data->promotion && $todayDate <= $lims_product_data->last_date){
            $product[] = $lims_product_data->promotion_price;
        }
        else
            $product[] = $lims_product_data->price;

        if($lims_product_data->tax_id) {
            $lims_tax_data = Tax::find($lims_product_data->tax_id);
            $product[] = $lims_tax_data->rate;
            $product[] = $lims_tax_data->name;
        }
        else{
            $product[] = 0;
            $product[] = 'No Tax';
        }
        $product[] = $lims_product_data->tax_method;
        if($lims_product_data->type == 'standard'){
            $units = Unit::where("base_unit", $lims_product_data->unit_id)
                    ->orWhere('id', $lims_product_data->unit_id)
                    ->get();
            $unit_name = array();
            $unit_operator = array();
            $unit_operation_value = array();
            foreach ($units as $unit) {
                if($lims_product_data->sale_unit_id == $unit->id) {
                    array_unshift($unit_name, $unit->unit_name);
                    array_unshift($unit_operator, $unit->operator);
                    array_unshift($unit_operation_value, $unit->operation_value);
                }
                else {
                    $unit_name[]  = $unit->unit_name;
                    $unit_operator[] = $unit->operator;
                    $unit_operation_value[] = $unit->operation_value;
                }
            }
            $product[] = implode(",",$unit_name) . ',';
            $product[] = implode(",",$unit_operator) . ',';
            $product[] = implode(",",$unit_operation_value) . ',';
        }
        else{
            $product[] = 'n/a'. ',';
            $product[] = 'n/a'. ',';
            $product[] = 'n/a'. ',';
        }
        $product[] = $lims_product_data->id;
        $product[] = $product_variant_id;
        $product[] = $lims_product_data->promotion;
        $product[] = $lims_product_data->is_batch;
        $product[] = $lims_product_data->type;
        $warehouseId = (int) $request->get('warehouse_id', 0);
        $stockQty = null;
        if ($warehouseId > 0) {
            $pwQuery = Product_Warehouse::where('product_id', $lims_product_data->id)
                ->where('warehouse_id', $warehouseId);
            if ($product_variant_id) {
                $pwQuery->where('variant_id', $product_variant_id);
            }
            $stockQty = (float) $pwQuery->sum('qty');
        }
        if ($stockQty === null || ($stockQty <= 0 && $lims_product_data->type !== 'standard')) {
            $stockQty = (float) ($lims_product_data->qty ?? 0);
        }
        $product[] = $stockQty;

        return $product;
    }

    /**
     * POS autocomplete suggestions (code/name) so search works even when warehouse cache is incomplete.
     */
    public function posProductSuggest(Request $request)
    {
        $term = trim((string) $request->get('q', ''));
        if ($term === '') {
            return response()->json([]);
        }
        $like = '%' . $term . '%';
        $rows = Product::query()
            ->where('is_active', true)
            ->where(function ($q) use ($like) {
                $q->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like);
            })
            ->orderBy('name')
            ->limit(25)
            ->get(['code', 'name']);

        $out = [];
        foreach ($rows as $row) {
            $out[] = $row->code . ' (' . $row->name . ')';
        }

        $variants = Product::join('product_variants', 'products.id', '=', 'product_variants.product_id')
            ->where('products.is_active', true)
            ->where(function ($q) use ($like) {
                $q->where('product_variants.item_code', 'like', $like)
                    ->orWhere('products.name', 'like', $like);
            })
            ->orderBy('products.name')
            ->limit(15)
            ->get(['product_variants.item_code as code', 'products.name']);
        foreach ($variants as $row) {
            $label = $row->code . ' (' . $row->name . ')';
            if (! in_array($label, $out, true)) {
                $out[] = $label;
            }
        }

        return response()->json(array_values($out));
    }

    public function getGiftCard()
    {
        $gift_card = GiftCard::where("is_active", true)->whereDate('expired_date', '>=', date("Y-m-d"))->get(['id', 'card_no', 'amount', 'expense']);
        return json_encode($gift_card);
    }

    public function productSaleData($id)
    {
        $chargedSale = Sale::find($id);
        if ($chargedSale) {
            app(\App\Services\Restaurant\RestaurantOrderService::class)->releaseRejectedCharges($chargedSale);
        }
        if ($chargedSale && strpos((string) $chargedSale->reference_no, 'coth-') === 0) {
            $booked = \App\CothReservation::where('sale_id', $chargedSale->id)->first();
            if ($booked) {
                app(\App\Services\Coth\CothReservationService::class)->ensureSaleProduct($booked);
            }
        }
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get()->filter(function ($row) {
            return (float) $row->total > 0.009;
        })->values();
        foreach ($lims_product_sale_data as $key => $product_sale_data) {
            $product = Product::find($product_sale_data->product_id);
            if($product_sale_data->variant_id) {
                $lims_product_variant_data = ProductVariant::select('item_code')->FindExactProduct($product_sale_data->product_id, $product_sale_data->variant_id)->first();
                $product->code = $lims_product_variant_data->item_code;
            }
            $unit_data = Unit::find($product_sale_data->sale_unit_id);
            if($unit_data){
                $unit = $unit_data->unit_code;
            }
            else
                $unit = '';
            if($product_sale_data->product_batch_id) {
                $product_batch_data = ProductBatch::select('batch_no')->find($product_sale_data->product_batch_id);
                $product_sale[7][$key] = $product_batch_data->batch_no;
            }
            else
                $product_sale[7][$key] = 'N/A';
            if (! $product) {
                $product_sale[0][$key] = 'Product';
            } elseif (strpos((string) $product->code, 'coth-table-') === 0) {
                $product_sale[0][$key] = $product->name;
            } else {
                $product_sale[0][$key] = $product->name . ' [' . $product->code . ']';
            }
            $product_sale[1][$key] = $product_sale_data->qty;
            $product_sale[2][$key] = $unit;
            $product_sale[3][$key] = $product_sale_data->tax;
            $product_sale[4][$key] = $product_sale_data->tax_rate;
            $product_sale[5][$key] = $product_sale_data->discount;
            $product_sale[6][$key] = $product_sale_data->total;
        }
        if (! isset($product_sale)) {
            $product_sale = [[], [], [], [], [], [], [], []];
        }
        $saleRow = Sale::find($id);
        $payments = [];
        $paymentStatus = '';
        $words = '';
        $currencyCode = '';
        if ($saleRow) {
            foreach (Payment::where('sale_id', $id)->get() as $payment) {
                $payments[] = [
                    'method' => (string) $payment->paying_method,
                    'amount' => (float) $payment->amount,
                ];
            }
            if ((int) $saleRow->payment_status === 1) {
                $paymentStatus = trans('file.Pending');
            } elseif ((int) $saleRow->payment_status === 2) {
                $paymentStatus = trans('file.Due');
            } elseif ((int) $saleRow->payment_status === 3) {
                $paymentStatus = trans('file.Partial');
            } else {
                $paymentStatus = trans('file.Paid');
            }
            try {
                $numberToWords = new NumberToWords();
                $locale = \App::getLocale();
                if (in_array($locale, ['ar', 'hi', 'vi', 'en-gb'], true)) {
                    $locale = 'en';
                }
                $words = str_replace('-', ' ', $numberToWords->getNumberTransformer($locale)->toWords($saleRow->grand_total));
            } catch (\Throwable $e) {
                $words = '';
            }
            try {
                $currencyCode = optional(\App\Currency::find(optional(GeneralSetting::first())->currency))->code ?: '';
            } catch (\Throwable $e) {
                $currencyCode = '';
            }
        }
        $signature = '';
        $seller = $saleRow ? $saleRow->user : null;
        if ($seller && ! empty($seller->sign)) {
            $sign = \App\Support\LetterSignature::invoiceSignatureForUser($seller, $saleRow->created_at);
            if (($sign['via'] ?? '') === 'user' && ! empty($sign['src'])) {
                $signature = $sign['src'];
            }
        }
        $coth = $this->cothInvoiceFacts($saleRow);
        $product_sale['meta'] = [
            'payments' => $payments,
            'payment_status' => $paymentStatus,
            'words' => $words,
            'currency' => $currencyCode,
            'when' => $saleRow && $saleRow->created_at ? $saleRow->created_at->format('d-m-Y H:i') : '',
            'signature' => $signature,
            'guest' => $coth['guest'],
            'table' => $coth['table'],
            'deposit' => $coth['deposit'],
        ];

        return $product_sale;
    }

    protected function cothInvoiceFacts($sale)
    {
        $empty = array('guest' => '', 'table' => '', 'deposit' => '');
        if (! $sale || strpos((string) $sale->reference_no, 'coth-') !== 0) {
            return $empty;
        }
        $reservation = \App\CothReservation::with('table.section')->where('sale_id', $sale->id)->first();
        if (! $reservation) {
            return $empty;
        }
        $table = $reservation->table;
        $label = $table ? (string) $table->code : '';
        $section = $table && $table->section ? (string) $table->section->name : '';
        if ($section !== '') {
            $label = trim($label.' · '.$section);
        }

        return array(
            'guest' => (string) $reservation->customer_name,
            'table' => $label,
            'deposit' => number_format((int) $reservation->amount_paid).' FCFA',
        );
    }

    public function saleByCsv()
    {
        $role = Role::find(Auth::user()->role_id);
        $canImport = false;
        try {
            $canImport = $role && $role->hasPermissionTo('sales-import');
        } catch (\Throwable $e) {
        }
        if($canImport || Auth::user()->hasFullAdminAccess()){
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();

            return view('sale.import',compact('lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_tax_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function importSale(Request $request)
    {
        //get the file
        $upload=$request->file('file');
        $ext = pathinfo($upload->getClientOriginalName(), PATHINFO_EXTENSION);
        //checking if this is a CSV file
        if($ext != 'csv')
            return redirect()->back()->with('message', 'Please upload a CSV file');

        $filePath=$upload->getRealPath();
        $file_handle = fopen($filePath, 'r');
        $i = 0;
        //validate the file
        while (!feof($file_handle) ) {
            $current_line = fgetcsv($file_handle);
            if($current_line && $i > 0){
                $product_data[] = Product::where('code', $current_line[0])->first();
                if(!$product_data[$i-1])
                    return redirect()->back()->with('message', 'Product does not exist!');
                $unit[] = Unit::where('unit_code', $current_line[2])->first();
                if(!$unit[$i-1] && $current_line[2] == 'n/a')
                    $unit[$i-1] = 'n/a';
                elseif(!$unit[$i-1]){
                    return redirect()->back()->with('message', 'Sale unit does not exist!');
                }
                if(strtolower($current_line[5]) != "no tax"){
                    $tax[] = Tax::where('name', $current_line[5])->first();
                    if(!$tax[$i-1])
                        return redirect()->back()->with('message', 'Tax name does not exist!');
                }
                else
                    $tax[$i-1]['rate'] = 0;

                $qty[] = $current_line[1];
                $price[] = $current_line[3];
                $discount[] = $current_line[4];
            }
            $i++;
        }
        //return $unit;
        $data = $request->except('document');
        $data['reference_no'] = 'sr-' . date("Ymd") . '-'. date("his");
        $data['user_id'] = Auth::user()->id;
        $document = $request->document;
        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ]
            );
            if ($v->fails())
                return redirect()->back()->withErrors($v->errors());

            $ext = pathinfo($document->getClientOriginalName(), PATHINFO_EXTENSION);
            $documentName = $data['reference_no'] . '.' . $ext;
            $document->move('public/documents/sale', $documentName);
            $data['document'] = $documentName;
        }
        $item = 0;
        $grand_total = $data['shipping_cost'];
        Sale::create($data);
        $lims_sale_data = Sale::latest()->first();
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);

        foreach ($product_data as $key => $product) {
            if($product['tax_method'] == 1){
                $net_unit_price = $price[$key] - $discount[$key];
                $product_tax = $net_unit_price * ($tax[$key]['rate'] / 100) * $qty[$key];
                $total = ($net_unit_price * $qty[$key]) + $product_tax;
            }
            elseif($product['tax_method'] == 2){
                $net_unit_price = (100 / (100 + $tax[$key]['rate'])) * ($price[$key] - $discount[$key]);
                $product_tax = ($price[$key] - $discount[$key] - $net_unit_price) * $qty[$key];
                $total = ($price[$key] - $discount[$key]) * $qty[$key];
            }
            if($data['sale_status'] == 1 && $unit[$key]!='n/a'){
                $sale_unit_id = $unit[$key]['id'];
                if($unit[$key]['operator'] == '*')
                    $quantity = $qty[$key] * $unit[$key]['operation_value'];
                elseif($unit[$key]['operator'] == '/')
                    $quantity = $qty[$key] / $unit[$key]['operation_value'];
                $product['qty'] -= $quantity;
                $product_warehouse = Product_Warehouse::where([
                    ['product_id', $product['id']],
                    ['warehouse_id', $data['warehouse_id']]
                ])->first();
                $product_warehouse->qty -= $quantity;
                $product->save();
                $product_warehouse->save();
            }
            else
                $sale_unit_id = 0;
            //collecting mail data
            $mail_data['products'][$key] = $product['name'];
            if($product['type'] == 'digital')
                $mail_data['file'][$key] = url('/public/product/files').'/'.$product['file'];
            else
                $mail_data['file'][$key] = '';
            if($sale_unit_id)
                $mail_data['unit'][$key] = $unit[$key]['unit_code'];
            else
                $mail_data['unit'][$key] = '';

            $product_sale = new Product_Sale();
            $product_sale->sale_id = $lims_sale_data->id;
            $product_sale->product_id = $product['id'];
            $product_sale->qty = $mail_data['qty'][$key] = $qty[$key];
            $product_sale->sale_unit_id = $sale_unit_id;
            $product_sale->net_unit_price = number_format((float)$net_unit_price, 2, '.', '');
            $product_sale->discount = $discount[$key] * $qty[$key];
            $product_sale->tax_rate = $tax[$key]['rate'];
            $product_sale->tax = number_format((float)$product_tax, 2, '.', '');
            $product_sale->total = $mail_data['total'][$key] = number_format((float)$total, 2, '.', '');
            $product_sale->save();
            $lims_sale_data->total_qty += $qty[$key];
            $lims_sale_data->total_discount += $discount[$key] * $qty[$key];
            $lims_sale_data->total_tax += number_format((float)$product_tax, 2, '.', '');
            $lims_sale_data->total_price += number_format((float)$total, 2, '.', '');
        }
        $lims_sale_data->item = $key + 1;
        $lims_sale_data->order_tax = ($lims_sale_data->total_price - $lims_sale_data->order_discount) * ($data['order_tax_rate'] / 100);
        $lims_sale_data->grand_total = ($lims_sale_data->total_price + $lims_sale_data->order_tax + $lims_sale_data->shipping_cost) - $lims_sale_data->order_discount;
        $lims_sale_data->save();
        $message = 'Sale imported successfully';
        if($lims_customer_data->email){
            //collecting male data
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;
            if($mail_data['email']){
                try{
                    Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data)
                    {
                        $message->to( $mail_data['email'] )->subject( 'Sale Details' );
                    });
                }

                catch(\Exception $e){
                    $message = 'Sale imported successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
                }
            }
        }
        return redirect('sales')->with('message', $message);
    }

    public function createSale($id)
    {
        $role = Role::find(Auth::user()->role_id);
        $canEditSale = Auth::user()->hasFullAdminAccess();
        if (! $canEditSale && $role) {
            try {
                $canEditSale = $role->hasPermissionTo('sales-edit');
            } catch (\Throwable $e) {
                $canEditSale = false;
            }
        }
        if ($canEditSale) {
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_customer_group_all = CustomerGroup::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();
            $lims_sale_data = Sale::find($id);
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
            $lims_product_list = Product::where([
                                    ['featured', 1],
                                    ['is_active', true]
                                ])->get();
            foreach ($lims_product_list as $key => $product) {
                $images = explode(",", $product->image);
                $product->base_image = $images[0];
            }
            $product_number = count($lims_product_list);
            $lims_pos_setting_data = PosSetting::latest()->first();
            $lims_brand_list = Brand::where('is_active',true)->get();
            $lims_category_list = Category::where('is_active',true)->get();
            $lims_coupon_list = Coupon::where('is_active',true)->get();

            return view('sale.create_sale',compact('lims_biller_list', 'lims_customer_list', 'lims_warehouse_list', 'lims_tax_list', 'lims_sale_data','lims_product_sale_data', 'lims_pos_setting_data', 'lims_brand_list', 'lims_category_list', 'lims_coupon_list', 'lims_product_list', 'product_number', 'lims_customer_group_all'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function edit($id)
    {
        $role = Role::find(Auth::user()->role_id);
        $canEditSale = Auth::user()->hasFullAdminAccess();
        if (! $canEditSale && $role) {
            try {
                $canEditSale = $role->hasPermissionTo('sales-edit');
            } catch (\Throwable $e) {
                $canEditSale = false;
            }
        }
        if ($canEditSale) {
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();
            $lims_sale_data = Sale::find($id);
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
            return view('sale.edit',compact('lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_tax_list', 'lims_sale_data','lims_product_sale_data'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function update(Request $request, $id)
    {
        $data = $request->except('document');
        //return dd($data);
        $document = $request->document;
        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ]
            );
            if ($v->fails())
                return redirect()->back()->withErrors($v->errors());

            $documentName = $document->getClientOriginalName();
            $document->move('public/sale/documents', $documentName);
            $data['document'] = $documentName;
        }
        if (! is_numeric(isset($data['grand_total']) ? $data['grand_total'] : null) || ! is_numeric(isset($data['paid_amount']) ? $data['paid_amount'] : null)) {
            return redirect()->back()->with('not_permitted', 'Enter a valid total and amount paid.');
        }
        $balance = $data['grand_total'] - $data['paid_amount'];
        $data['payment_status'] = $this->paymentStatusForBalance($data['paid_amount'], $balance);
        $lims_sale_data = Sale::find($id);
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $product_id = $data['product_id'];
        $product_batch_id = $data['product_batch_id'];
        $product_code = $data['product_code'];
        $product_variant_id = $data['product_variant_id'];
        $qty = $data['qty'];
        $sale_unit = $data['sale_unit'];
        $net_unit_price = $data['net_unit_price'];
        $discount = $data['discount'];
        $tax_rate = $data['tax_rate'];
        $tax = $data['tax'];
        $total = $data['subtotal'];
        $old_product_id = [];
        $product_sale = [];
        foreach ($lims_product_sale_data as  $key => $product_sale_data) {
            $old_product_id[] = $product_sale_data->product_id;
            $old_product_variant_id[] = null;
            $lims_product_data = Product::find($product_sale_data->product_id);

            if( ($lims_sale_data->sale_status == 1) && ($lims_product_data->type == 'combo') ) {
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);

                foreach ($product_list as $index=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id ],
                        ])->first();

                    $child_data->qty += $product_sale_data->qty * $qty_list[$index];
                    $child_warehouse_data->qty += $product_sale_data->qty * $qty_list[$index];

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }
            elseif( ($lims_sale_data->sale_status == 1) && ($product_sale_data->sale_unit_id != 0)) {
                $old_product_qty = $product_sale_data->qty;
                $lims_sale_unit_data = Unit::find($product_sale_data->sale_unit_id);
                if ($lims_sale_unit_data->operator == '*')
                    $old_product_qty = $old_product_qty * $lims_sale_unit_data->operation_value;
                else
                    $old_product_qty = $old_product_qty / $lims_sale_unit_data->operation_value;
                if($product_sale_data->variant_id) {
                    $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($product_sale_data->product_id, $product_sale_data->variant_id)->first();
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($product_sale_data->product_id, $product_sale_data->variant_id, $lims_sale_data->warehouse_id)
                    ->first();
                    $old_product_variant_id[$key] = $lims_product_variant_data->id;
                    $lims_product_variant_data->qty += $old_product_qty;
                    $lims_product_variant_data->save();
                }
                elseif($product_sale_data->product_batch_id) {
                    $lims_product_warehouse_data = Product_Warehouse::where([
                        ['product_id', $product_sale_data->product_id],
                        ['product_batch_id', $product_sale_data->product_batch_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id]
                    ])->first();

                    $product_batch_data = ProductBatch::find($product_sale_data->product_batch_id);
                    $product_batch_data->qty += $old_product_qty;
                    $product_batch_data->save();
                }
                else
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($product_sale_data->product_id, $lims_sale_data->warehouse_id)
                    ->first();
                $lims_product_data->qty += $old_product_qty;
                if($lims_product_warehouse_data) {
                    $lims_product_warehouse_data->qty += $old_product_qty;
                    $lims_product_warehouse_data->save();
                }
                $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                $lims_product_data->save();
            }
            if($product_sale_data->variant_id && !(in_array($old_product_variant_id[$key], $product_variant_id)) ){
                $product_sale_data->delete();
            }
            elseif( !(in_array($old_product_id[$key], $product_id)) )
                $product_sale_data->delete();
        }
        foreach ($product_id as $key => $pro_id) {
            $lims_product_data = Product::find($pro_id);
            $product_sale['variant_id'] = null;
            if($lims_product_data->type == 'combo' && $data['sale_status'] == 1){
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);

                foreach ($product_list as $index=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $data['warehouse_id'] ],
                        ])->first();

                    $child_data->qty -= $qty[$key] * $qty_list[$index];
                    $child_warehouse_data->qty -= $qty[$key] * $qty_list[$index];

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }
            if($sale_unit[$key] != 'n/a') {
                $lims_sale_unit_data = Unit::where('unit_name', $sale_unit[$key])->first();
                $sale_unit_id = $lims_sale_unit_data->id;
                if($data['sale_status'] == 1) {
                    $new_product_qty = $qty[$key];
                    if ($lims_sale_unit_data->operator == '*') {
                        $new_product_qty = $new_product_qty * $lims_sale_unit_data->operation_value;
                    } else {
                        $new_product_qty = $new_product_qty / $lims_sale_unit_data->operation_value;
                    }
                    if($lims_product_data->is_variant) {
                        $lims_product_variant_data = ProductVariant::select('id', 'variant_id', 'qty')->FindExactProductWithCode($pro_id, $product_code[$key])->first();
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($pro_id, $lims_product_variant_data->variant_id, $data['warehouse_id'])
                        ->first();

                        $product_sale['variant_id'] = $lims_product_variant_data->variant_id;
                        $lims_product_variant_data->qty -= $new_product_qty;
                        $lims_product_variant_data->save();
                    }
                    elseif($product_batch_id[$key]) {
                        $lims_product_warehouse_data = Product_Warehouse::where([
                            ['product_id', $pro_id],
                            ['product_batch_id', $product_batch_id[$key] ],
                            ['warehouse_id', $data['warehouse_id'] ]
                        ])->first();

                        $product_batch_data = ProductBatch::find($product_batch_id[$key]);
                        $product_batch_data->qty -= $new_product_qty;
                        $product_batch_data->save();
                    }
                    else {
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($pro_id, $data['warehouse_id'])
                        ->first();
                    }
                    $lims_product_data->qty -= $new_product_qty;
                    if($lims_product_warehouse_data) {
                        $lims_product_warehouse_data->qty -= $new_product_qty;
                        $lims_product_warehouse_data->save();
                    }

                    $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                    $lims_product_data->save();
                }
            }
            else
                $sale_unit_id = 0;

            //collecting mail data
            if($product_sale['variant_id']) {
                $variant_data = Variant::select('name')->find($product_sale['variant_id']);
                $mail_data['products'][$key] = $lims_product_data->name . ' [' . $variant_data->name . ']';
            }
            else
                $mail_data['products'][$key] = $lims_product_data->name;

            if($lims_product_data->type == 'digital')
                $mail_data['file'][$key] = url('/public/product/files').'/'.$lims_product_data->file;
            else
                $mail_data['file'][$key] = '';
            if($sale_unit_id)
                $mail_data['unit'][$key] = $lims_sale_unit_data->unit_code;
            else
                $mail_data['unit'][$key] = '';

            $product_sale['sale_id'] = $id ;
            $product_sale['product_id'] = $pro_id;
            $product_sale['product_batch_id'] = $product_batch_id[$key];
            $product_sale['qty'] = $mail_data['qty'][$key] = $qty[$key];
            $product_sale['sale_unit_id'] = $sale_unit_id;
            $product_sale['net_unit_price'] = $net_unit_price[$key];
            $product_sale['discount'] = $discount[$key];
            $product_sale['tax_rate'] = $tax_rate[$key];
            $product_sale['tax'] = $tax[$key];
            $product_sale['total'] = $mail_data['total'][$key] = $total[$key];

            if($product_sale['variant_id'] && in_array($product_variant_id[$key], $old_product_variant_id)) {
                Product_Sale::where([
                    ['product_id', $pro_id],
                    ['variant_id', $product_sale['variant_id']],
                    ['sale_id', $id]
                ])->update($product_sale);
            }
            elseif( $product_sale['variant_id'] === null && (in_array($pro_id, $old_product_id)) ) {
                Product_Sale::where([
                    ['sale_id', $id],
                    ['product_id', $pro_id]
                ])->update($product_sale);
            }
            else
                Product_Sale::create($product_sale);
        }
        $lims_sale_data->update($data);
        $lims_customer_data = Customer::find($data['customer_id']);
        $message = 'Sale updated successfully';
        //collecting mail data
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;
            if($mail_data['email']){
                try{
                    Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data)
                    {
                        $message->to( $mail_data['email'] )->subject( 'Sale Details' );
                    });
                }
                catch(\Exception $e){
                    $message = 'Sale updated successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
                }
            }
        }

        try {
            app(\App\Services\Restaurant\RestaurantOrderService::class)->syncItemsToSale($lims_sale_data->fresh());
        } catch (\Throwable $e) {
        }

        return redirect('sales')->with('message', $message);
    }

    public function printLastReciept()
    {
        $sale = Sale::where('sale_status', 1)->latest()->first();
        if (!$sale) {
            return redirect()->route('sales.index')->with('not_permitted', 'No completed sale found to print.');
        }
        return redirect()->route('sale.invoice', $sale->id);
    }

    /**
     * The sales list uses a modal for viewing; a direct GET /sales/{id} hit
     * (resource show) should land on the printable invoice instead of 500ing
     * on a missing controller method.
     */
    public function show($id)
    {
        return redirect()->route('sale.invoice', $id);
    }

    /**
     * Resolve a sale payment_status from the paid amount and remaining balance.
     * 4 = Paid (fully paid or overpaid), 3 = Partial (some paid, balance remains),
     * 2 = Due (nothing paid yet).
     */
    private function restaurantSaleRedirect($sale)
    {
        try {
            if ($sale && \Illuminate\Support\Facades\Schema::hasTable('restaurant_orders')
                && \App\RestaurantOrder::where('sale_id', $sale->id)->exists()) {
                return redirect()->route('restaurant.confirmation', $sale->id);
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    private function paymentAccount($creditId = null)
    {
        $account = null;
        if ($creditId !== null && $creditId !== '') {
            $account = Account::find($creditId);
        }
        if (! $account) {
            $account = Account::where('is_default', true)->first();
        }
        if (! $account) {
            $account = Account::where('is_active', true)->first();
        }
        if (! $account) {
            $account = Account::query()->orderBy('id')->first();
        }
        if (! $account) {
            $account = Account::create([
                'account_no' => 'CASH-001',
                'name' => 'Cash',
                'initial_balance' => 0,
                'total_balance' => 0,
                'is_default' => 1,
                'is_active' => 1,
                'is_default_debit' => 0,
            ]);
        }

        return $account;
    }

    private function paymentStatusForBalance($paidAmount, $balance)
    {
        if ($balance <= 0) {
            return 4;
        }
        return $paidAmount > 0 ? 3 : 2;
    }

    private function applyCustomerDeposit($sale)
    {
        if (! $sale) {
            return;
        }
        try {
            app(\App\Support\CustomerDepositApply::class)->applyToSale($sale);
            $fresh = $sale->fresh();
            if ($fresh) {
                $sale->paid_amount = $fresh->paid_amount;
                $sale->payment_status = $fresh->payment_status;
            }
        } catch (\Throwable $e) {
            \Log::warning('Deposit was not applied to sale '.$sale->id.': '.$e->getMessage());
        }
    }

    public function barcodePng($ref)
    {
        $ref = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $ref);
        if ($ref === '') {
            abort(404);
        }
        $png = base64_decode(\DNS1D::getBarcodePNG($ref, 'C128'));

        return response($png, 200)->header('Content-Type', 'image/png')->header('Cache-Control', 'public, max-age=86400');
    }

    public function qrcodePng($id)
    {
        $sale = Sale::find($id);
        if (! $sale) {
            abort(404);
        }
        $png = \App\Support\SaleInvoiceQr::png($sale, true, \App\Support\SalePayQr::payUrl($sale));

        return response($png, 200)->header('Content-Type', 'image/png')->header('Cache-Control', 'public, max-age=3600');
    }

    public function genInvoice($id)
    {
        $role = Role::find(Auth::user()->role_id);
        $permissions = Role::findByName($role->name)->permissions;

        foreach ($permissions as $permission) {
            $all_permission[] = $permission->name;
        }
        $lims_sale_data = Sale::find($id);
        if (!$lims_sale_data) {
            return redirect()->route('sales.index')->with('not_permitted', 'Sale not found.');
        }
        app(\App\Services\Restaurant\RestaurantOrderService::class)->releaseRejectedCharges($lims_sale_data);
        $lims_sale_data = $lims_sale_data->fresh() ?: $lims_sale_data;
        $this->applyCustomerDeposit($lims_sale_data);
        $lims_sale_data = $lims_sale_data->fresh() ?: $lims_sale_data;
        $cothReservation = null;
        if (strpos((string) $lims_sale_data->reference_no, 'coth-') === 0) {
            $cothReservation = \App\CothReservation::with('table.section')->where('sale_id', $lims_sale_data->id)->first();
            if ($cothReservation) {
                app(\App\Services\Coth\CothReservationService::class)->ensureSaleProduct($cothReservation);
            }
        }
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $lims_biller_data = Biller::find($lims_sale_data->biller_id);
        $lims_warehouse_data = Warehouse::find($lims_sale_data->warehouse_id);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        $lims_payment_data = Payment::where('sale_id', $id)->get();
        $lims_payment_debit_data = Payment::where('debit_sale_id', $id)->get();
        $lims_account_data = null;
        $lims_account_data_debit = null;
        $lims_account_data_cradit = null;

        if(isset($lims_payment_data[0])) {
            $lims_account_data_cradit = Account::with('departments')->where('id', $lims_payment_data[0]->account_id)->first();
        }
        if(isset($lims_payment_debit_data[0])) {
            $lims_account_data_debit = Account::with('departments')->where('id', $lims_payment_debit_data[0]->account_id)->first();
        }

        $setting = GeneralSetting::first();
        $header = $setting->email_header;
        $footer = $setting->email_footer;
        $water_mark = $setting->email_water_mark;

        $numberToWords = new NumberToWords();
        if(\App::getLocale() == 'ar' || \App::getLocale() == 'hi' || \App::getLocale() == 'vi' || \App::getLocale() == 'en-gb')
            $numberTransformer = $numberToWords->getNumberTransformer('en');
        else
            $numberTransformer = $numberToWords->getNumberTransformer(\App::getLocale());
        $numberInWords = $numberTransformer->toWords($lims_sale_data->grand_total);
        $posSetting = \App\PosSetting::query()->orderBy('id', 'desc')->first();
        $sunmiPrint = $posSetting && (int) $posSetting->sunmi_print_enabled === 1;
        $sunmiPaperMm = $posSetting && (int) $posSetting->sunmi_paper_mm === 58 ? 58 : 80;

        return view('sale.invoice', compact('header', 'footer', 'water_mark', 'all_permission', 'lims_account_data_cradit', 'lims_account_data_debit', 'lims_sale_data', 'lims_product_sale_data', 'lims_biller_data', 'lims_warehouse_data', 'lims_customer_data', 'lims_payment_data', 'numberInWords', 'sunmiPrint', 'sunmiPaperMm', 'cothReservation'));
    }

    public function confirmCash($sale, $token)
    {
        $sale = Sale::findOrFail($sale);
        $pending = \Illuminate\Support\Facades\Cache::get('sale-cash-'.$sale->id);
        if (! is_array($pending) || ! hash_equals($this->cashConfirmToken($sale, $pending['amount']), (string) $token)) {
            abort(404);
        }

        return view('payment.cash-confirm', [
            'sale' => $sale,
            'amount' => $pending['amount'],
            'token' => $token,
        ]);
    }

    public function storeCashConfirm(Request $request, $sale, $token)
    {
        $sale = Sale::findOrFail($sale);
        $pending = \Illuminate\Support\Facades\Cache::get('sale-cash-'.$sale->id);
        if (! is_array($pending) || ! hash_equals($this->cashConfirmToken($sale, $pending['amount']), (string) $token)) {
            abort(404);
        }
        $amount = (float) $pending['amount'];
        $due = max(0, (float) $sale->grand_total - (float) $sale->paid_amount);
        if ($amount <= 0 || $amount > $due + 0.009) {
            return redirect()->route('sale.cash.confirm', [$sale->id, $token])->with('not_permitted', 'This amount is no longer due.');
        }
        $sale->paid_amount = (float) $sale->paid_amount + $amount;
        $balance = (float) $sale->grand_total - (float) $sale->paid_amount;
        $sale->payment_status = $balance <= 0.009 ? 4 : 3;
        $sale->save();
        $payment = new Payment();
        $payment->user_id = isset($pending['user_id']) ? $pending['user_id'] : null;
        $payment->sale_id = $sale->id;
        $payment->account_id = isset($pending['account_id']) ? $pending['account_id'] : null;
        $payment->payment_reference = 'spr-'.date('Ymd').'-'.date('His');
        $payment->amount = $amount;
        $payment->change = 0;
        $payment->paying_method = 'Cash';
        $payment->payment_note = 'Confirmed by the client';
        $payment->save();
        \Illuminate\Support\Facades\Cache::forget('sale-cash-'.$sale->id);

        return redirect()->route('sale.cash.confirm', [$sale->id, $token])->with('message', 'Cash payment confirmed. Thank you.');
    }

    protected function tablePaymentNote($path)
    {
        if (! preg_match('#^/tables/([0-9]+)$#', (string) $path, $match)) {
            return '';
        }
        $who = Auth::user() ? Auth::user()->name : 'Staff';
        $table = \App\RestaurantTable::find((int) $match[1]);
        $note = 'Received by '.$who;
        if ($table) {
            $note .= ' · '.$table->name;
        }

        return $note;
    }

    public function stampTablePayment($saleId, $reference, $note, $amount)
    {
        $note = trim((string) $note);
        if ($note === '') {
            return;
        }
        $payment = Payment::where('sale_id', $saleId)
            ->where('payment_note', 'like', '%'.\App\Services\Restaurant\RestaurantPayments::gatewayNote($reference).'%')
            ->orderByDesc('id')
            ->first();
        if ($payment && strpos((string) $payment->payment_note, 'Received by ') === false) {
            $payment->payment_note = trim($payment->payment_note.' '.$note);
            $payment->save();
        }
        $sale = Sale::find($saleId);
        if ($sale) {
            $this->logTablePayment(request(), $sale, $note, $amount, 'Momo/Orange');
        }
    }

    protected function logTablePayment(Request $request, Sale $sale, $note, $amount, $method)
    {
        \App\Services\ActivityLogService::log([
            'action' => 'table-payment',
            'entity' => 'sales',
            'entity_id' => $sale->id,
            'summary' => $note.' · '.number_format((float) $amount, 0).' XAF '.$method.' · '.$sale->reference_no,
        ], $request);
    }

    protected function cashConfirmToken(Sale $sale, $amount)
    {
        return hash_hmac('sha256', $sale->id.'|'.number_format((float) $amount, 2, '.', ''), (string) config('app.key'));
    }

    protected function askClientToConfirmPayment(Sale $sale, $customer, array $data, $paidBy, $backPath = '')
    {
        \App\Support\TableBoard::releaseToCashier($sale);
        $amount = (float) $data['amount'];
        $due = max(0, (float) $sale->grand_total - (float) $sale->paid_amount);
        if ($amount <= 0 || $amount > $due + 0.009) {
            return redirect()->back()->with('not_permitted', 'Enter an amount that is still due. The bill was not marked paid.');
        }
        $phone = trim((string) (isset($data['momo_phone']) ? $data['momo_phone'] : ''));
        if ($phone === '' && $customer) {
            $phone = (string) ($customer->phone_number ?: '');
        }
        if ($phone === '') {
            return redirect()->back()->with('not_permitted', 'This client has no phone number, so they cannot confirm. The bill was not marked paid.');
        }
        if ($paidBy === 8) {
            $collect = app(\App\Services\CampayCollectService::class);
            $momo = $collect->momoNumber($phone);
            if (! $momo) {
                return redirect()->back()->with('not_permitted', 'The client number is not an MTN or Orange number. The bill was not marked paid.');
            }
            $external = 'sale-momo-'.$sale->id.'-'.date('His');
            $body = $collect->collect($momo, (int) $amount, $external, 'Skyline '.$sale->reference_no);
            $reference = is_array($body) && ! empty($body['reference']) ? (string) $body['reference'] : '';
            $campayStatus = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
            if ($reference === '' || $campayStatus === 'FAILED') {
                return redirect()->back()->with('not_permitted', 'Mobile Money did not send a prompt. The bill was not marked paid.');
            }
            $token = bin2hex(random_bytes(16));
            $back = route('payment.index');
            $tableNote = '';
            if (preg_match('#^/tables(?:/[0-9]+)?$#', (string) $backPath)) {
                $back = url($backPath);
                $tableNote = $this->tablePaymentNote($backPath);
            }
            $pending = [
                'sale_id' => $sale->id,
                'amount' => (int) $amount,
                'user_id' => Auth::id(),
                'reference' => $reference,
                'phone' => $momo,
                'external' => $external,
                'back' => $back,
                'table_note' => $tableNote,
            ];
            \Illuminate\Support\Facades\Cache::put($external, $pending, now()->addMinutes(30));
            \Illuminate\Support\Facades\Cache::put('sale-add-momo:'.$token, $pending, now()->addMinutes(30));

            return redirect()->route('sale.momo.wait', ['token' => $token]);
        }
        $token = $this->cashConfirmToken($sale, $amount);
        \Illuminate\Support\Facades\Cache::put('sale-cash-'.$sale->id, [
            'amount' => $amount,
            'user_id' => Auth::id(),
            'account_id' => isset($data['account_id']) ? $data['account_id'] : null,
        ], now()->addHours(6));
        $url = route('sale.cash.confirm', [$sale->id, $token]);
        $sent = app(\App\Services\Messaging\NotificationRouter::class)->sendWhatsAppText(
            $phone,
            'Please confirm the cash payment of '.number_format($amount, 0).' XAF for '.$sale->reference_no.".\n".$url
        );
        if (empty($sent['success']) || ! empty($sent['skipped'])) {
            return redirect()->back()->with('not_permitted', 'The confirmation message could not be sent. The bill was not marked paid.');
        }

        return redirect()->back()->with('message', 'The client was asked to confirm the cash payment. The bill stays unpaid until they confirm.');
    }

    public function saleMomoWait($token)
    {
        $pending = \Illuminate\Support\Facades\Cache::get('sale-add-momo:'.$token);
        $sale = is_array($pending) ? Sale::find($pending['sale_id']) : null;
        if (! $pending || ! $sale) {
            return redirect()->route('payment.index')->with('not_permitted', 'This Mobile Money request has expired. The bill was not marked paid.');
        }

        return view('payment.momo_wait', [
            'sale' => $sale,
            'amount' => $pending['amount'],
            'phone' => $pending['phone'],
            'statusUrl' => route('sale.momo.status', ['token' => $token]),
            'backUrl' => isset($pending['back']) ? $pending['back'] : route('payment.index'),
        ]);
    }

    public function saleMomoStatus($token)
    {
        $pending = \Illuminate\Support\Facades\Cache::get('sale-add-momo:'.$token);
        $sale = is_array($pending) ? Sale::find($pending['sale_id']) : null;
        if (! $pending || ! $sale) {
            return response()->json([
                'status' => 'failed',
                'message' => 'This Mobile Money request has expired. The bill was not marked paid.',
            ]);
        }
        $back = isset($pending['back']) ? $pending['back'] : route('payment.index');
        if (\App\Services\Restaurant\RestaurantPayments::hasReference($sale->id, $pending['reference'])) {
            $print = route('sale.invoice', $sale->id).'?print=1';

            return response()->json(['status' => 'paid', 'url' => $print, 'print' => $print]);
        }
        $campay = app(\App\Services\CampayCollectService::class);
        $pattern = '/^'.preg_quote($pending['external'], '/').'$/';
        $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
        if ($outcome['state'] === 'paid' && ! empty($outcome['confirmed'])) {
            $result = \App\Services\Restaurant\RestaurantPayments::recordGateway(
                $sale,
                $pending['amount'],
                $pending['reference'],
                isset($pending['user_id']) ? $pending['user_id'] : null
            );
            if (in_array($result, ['recorded', 'duplicate', 'paid'], true)) {
                if ($result === 'recorded' && ! empty($pending['table_note'])) {
                    $this->stampTablePayment($sale->id, $pending['reference'], $pending['table_note'], $pending['amount']);
                }
                \Illuminate\Support\Facades\Cache::forget('sale-add-momo:'.$token);
                \Illuminate\Support\Facades\Cache::forget($pending['external']);
                $print = route('sale.invoice', $sale->id).'?print=1';

                return response()->json(['status' => 'paid', 'url' => $print, 'print' => $print]);
            }

            return response()->json(['status' => 'pending']);
        }
        if ($outcome['state'] === 'failed') {
            \App\Support\TableBoard::releaseToCashier($sale);
            \Illuminate\Support\Facades\Cache::forget('sale-add-momo:'.$token);

            return response()->json([
                'status' => 'failed',
                'message' => $campay->payerFailure(isset($outcome['reason']) ? $outcome['reason'] : '', $pending['amount']),
            ]);
        }

        return response()->json(['status' => 'pending']);
    }

    public function addPayment(Request $request)
    {
        $data = $request->all();
        $tableReturn = (string) $request->input('redirect_to');
        if ($tableReturn !== '') {
            $payer = auth()->user();
            if (! preg_match('#^/tables(?:/[0-9]+)?$#', $tableReturn) || ! \App\Support\TableBoard::canPay($payer)) {
                return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to add this payment.');
            }
        }
        if (!$data['amount'])
            $data['amount'] = 0.00;

        $lims_sale_data = Sale::find($data['sale_id']);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        \App\Support\TableBoard::releaseToCashier($lims_sale_data);
        $paidBy = (int) ($data['paid_by_id'] ?? 0);
        if ($paidBy === 8) {
            return $this->askClientToConfirmPayment($lims_sale_data, $lims_customer_data, $data, $paidBy, $tableReturn);
        }
        if ($paidBy === 6) {
            $available = $lims_customer_data ? ((float) $lims_customer_data->deposit - (float) $lims_customer_data->expense) : 0;
            if ((float) $data['amount'] - $available > 0.01) {
                return redirect()->back()->with('not_permitted', 'The deposit balance is '.number_format(max(0, $available), 0, '.', ' ').' XAF.');
            }
        }
        if ($paidBy === 12) {
            $visa = \App\Support\VisaPay::settled(isset($data['stripe_payment_intent']) ? $data['stripe_payment_intent'] : '', $data['amount']);
            if ($visa !== true) {
                return redirect()->back()->with('not_permitted', $visa);
            }
            $data['payment_note'] = trim((isset($data['payment_note']) ? $data['payment_note'] : '').' '.$data['stripe_payment_intent']);
        }
        if (! isset($data['payment_note'])) {
            $data['payment_note'] = '';
        }
        $tableNote = $this->tablePaymentNote($tableReturn);
        if ($tableNote !== '') {
            $data['payment_note'] = trim($data['payment_note'].' '.$tableNote);
        }
        if (! isset($data['paying_amount']) || $data['paying_amount'] === '') {
            $data['paying_amount'] = $data['amount'];
        }
        $lims_sale_data->paid_amount += $data['amount'];
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);

        if ($data['paid_by_id'] == 1)
            $paying_method = 'Cash';
        elseif ($data['paid_by_id'] == 2)
            $paying_method = 'Gift Card';
//        elseif ($data['paid_by_id'] == 3)
//            $paying_method = 'Credit Card';
        elseif ($data['paid_by_id'] == 3) {
            $paying_method = 'JE Method';
            $lims_payment_data = new Payment();
            $lims_payment_data->user_id = Auth::id();
            $lims_payment_data->debit_sale_id = $lims_sale_data->id;
            $lims_payment_data->account_id = $data['account_id_debit'];
            $data['payment_reference'] = 'spr-' . date("Ymd") . '-' . date("his");
            $lims_payment_data->payment_reference = $data['payment_reference'];
            $lims_payment_data->amount = $data['amount'];
            $lims_payment_data->change = $data['paying_amount'] - $data['amount'];
            $lims_payment_data->paying_method = $paying_method;
            $lims_payment_data->payment_note = $data['payment_note'];
            $lims_payment_data->save();
        }
        elseif($data['paid_by_id'] == 4)
            $paying_method = 'Cheque';
        elseif($data['paid_by_id'] == 5)
            $paying_method = 'Paypal';
        elseif($data['paid_by_id'] == 6)
            $paying_method = 'Deposit';
        elseif($data['paid_by_id'] == 7)
            $paying_method = 'Points';
        elseif($data['paid_by_id'] == 8)
            $paying_method = 'Momo/Orange';
        elseif($data['paid_by_id'] == 12)
            $paying_method = 'Visa';
        else
            $paying_method = 'Cash';


        $cash_register_data = CashRegister::where([
            ['user_id', Auth::id()],
            ['warehouse_id', $lims_sale_data->warehouse_id],
            ['status', true]
        ])->first();

        $lims_payment_data = new Payment();
        $lims_payment_data->user_id = Auth::id();
        $lims_payment_data->sale_id = $lims_sale_data->id;
        if($cash_register_data)
            $lims_payment_data->cash_register_id = $cash_register_data->id;
        $lims_payment_data->account_id = $data['account_id'];
        $data['payment_reference'] = 'spr-' . date("Ymd") . '-'. date("his");
        $lims_payment_data->payment_reference = $data['payment_reference'];
        $lims_payment_data->amount = $data['amount'];
        $lims_payment_data->change = $data['paying_amount'] - $data['amount'];
        $lims_payment_data->paying_method = $paying_method;
        $lims_payment_data->payment_note = $data['payment_note'];
        $lims_payment_data->save();
        $lims_sale_data->save();
        if ($tableNote !== '') {
            $this->logTablePayment($request, $lims_sale_data, $tableNote, $data['amount'], $paying_method);
        }

        $lims_payment_data = Payment::latest()->first();
        $data['payment_id'] = $lims_payment_data->id;

        if($paying_method == 'Gift Card'){
            $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
            $lims_gift_card_data->expense += $data['amount'];
            $lims_gift_card_data->save();
            PaymentWithGiftCard::create($data);
        }
        elseif($paying_method == 'Credit Cards'){
            $lims_pos_setting_data = PosSetting::latest()->first();
            Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
            $token = $data['stripeToken'];
            $amount = $data['amount'];

            $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $lims_sale_data->customer_id)->first();

            if(!$lims_payment_with_credit_card_data) {
                // Create a Customer:
                $customer = \Stripe\Customer::create([
                    'source' => $token
                ]);

                // Charge the Customer instead of the card:
                $charge = \Stripe\Charge::create([
                    'amount' => $amount * 100,
                    'currency' => 'usd',
                    'customer' => $customer->id,
                ]);
                $data['customer_stripe_id'] = $customer->id;
            }
            else {
                $customer_id =
                $lims_payment_with_credit_card_data->customer_stripe_id;

                $charge = \Stripe\Charge::create([
                    'amount' => $amount * 100,
                    'currency' => 'usd',
                    'customer' => $customer_id, // Previously stored, then retrieved
                ]);
                $data['customer_stripe_id'] = $customer_id;
            }
            $data['customer_id'] = $lims_sale_data->customer_id;
            $data['charge_id'] = $charge->id;
            PaymentWithCreditCard::create($data);
        }
        elseif ($paying_method == 'Cheque') {
            PaymentWithCheque::create($data);
        }
        elseif ($paying_method == 'Paypal') {
            $provider = new ExpressCheckout;
            $paypal_data['items'] = [];
            $paypal_data['items'][] = [
                'name' => 'Paid Amount',
                'price' => $data['amount'],
                'qty' => 1
            ];
            $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
            $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
            $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess/'.$lims_payment_data->id);
            $paypal_data['cancel_url'] = url('/sale');

            $total = 0;
            foreach($paypal_data['items'] as $item) {
                $total += $item['price']*$item['qty'];
            }

            $paypal_data['total'] = $total;
            $response = $provider->setExpressCheckout($paypal_data);
            return redirect($response['paypal_link']);
        }
        elseif ($paying_method == 'Deposit') {
            $lims_customer_data->expense += $data['amount'];
            $lims_customer_data->save();
        }
        elseif ($paying_method == 'Points') {
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $used_points = ceil($data['amount'] / $lims_reward_point_setting_data->per_point_amount);

            $lims_payment_data->used_points = $used_points;
            $lims_payment_data->save();

            $lims_customer_data->points -= $used_points;
            $lims_customer_data->save();
        }
        $message = 'Payment created successfully';
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            try{
                Mail::send( 'mail.payment_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Payment Details' );
                });
            }
            catch(\Exception $e){
                $message = 'Payment created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }

        }
        if ($paying_method === 'Deposit' || stripos((string) $paying_method, 'Visa') !== false || stripos((string) $paying_method, 'Momo') !== false || (int) $lims_sale_data->payment_status === 4) {
            \App\Support\PaymentNotice::send($lims_customer_data, $lims_sale_data, $paying_method, $lims_payment_data->amount);
        }
        if ($tableReturn !== '' && preg_match('#^/tables(?:/[0-9]+)?$#', $tableReturn)) {
            return redirect($tableReturn)->with('message', $message)->with('payment_receipt_sale', $lims_sale_data->id);
        }
        return redirect('sales')->with('message', $message)->with('payment_receipt_sale', $lims_sale_data->id);
    }

    public function getPayment($id)
    {
        $lims_payment_list = Payment::where('sale_id', $id)->get();
        $date = [];
        $payment_reference = [];
        $paid_amount = [];
        $paying_method = [];
        $payment_id = [];
        $payment_note = [];
        $gift_card_id = [];
        $cheque_no = [];
        $change = [];
        $paying_amount = [];
        $account_name = [];
        $account_id = [];

        foreach ($lims_payment_list as $payment) {
            $date[] = date(config('date_format'), strtotime($payment->created_at->toDateString())) . ' '. $payment->created_at->toTimeString();
            $payment_reference[] = $payment->payment_reference;
            $paid_amount[] = $payment->amount;
            $change[] = $payment->change;
            $paying_method[] = $payment->paying_method;
            $paying_amount[] = $payment->amount + $payment->change;
            if($payment->paying_method == 'Gift Card'){
                $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id',$payment->id)->first();
                $gift_card_id[] = $lims_payment_gift_card_data->gift_card_id;
            }
            elseif($payment->paying_method == 'Cheque'){
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id',$payment->id)->first();
                $cheque_no[] = $lims_payment_cheque_data->cheque_no;
            }
            else{
                $cheque_no[] = $gift_card_id[] = null;
            }
            $payment_id[] = $payment->id;
            $payment_note[] = $payment->payment_note;
            $lims_account_data = Account::find($payment->account_id);
            $account_name[] = $lims_account_data->name;
            $account_id[] = $lims_account_data->id;
        }
        $payments[] = $date;
        $payments[] = $payment_reference;
        $payments[] = $paid_amount;
        $payments[] = $paying_method;
        $payments[] = $payment_id;
        $payments[] = $payment_note;
        $payments[] = $cheque_no;
        $payments[] = $gift_card_id;
        $payments[] = $change;
        $payments[] = $paying_amount;
        $payments[] = $account_name;
        $payments[] = $account_id;

        return $payments;
    }

    public function updatePayment(Request $request)
    {
        $data = $request->all();
        //return $data;
        $lims_payment_data = Payment::find($data['payment_id']);
        $lims_sale_data = Sale::find($lims_payment_data->sale_id);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        //updating sale table
        $amount_dif = $lims_payment_data->amount - $data['edit_amount'];
        $lims_sale_data->paid_amount = $lims_sale_data->paid_amount - $amount_dif;
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);
        $lims_sale_data->save();

        if($lims_payment_data->paying_method == 'Deposit') {
            $lims_customer_data->expense -= $lims_payment_data->amount;
            $lims_customer_data->save();
        }
        elseif($lims_payment_data->paying_method == 'Points') {
            $lims_customer_data->points += $lims_payment_data->used_points;
            $lims_customer_data->save();
            $lims_payment_data->used_points = 0;
        }
        if($data['edit_paid_by_id'] == 1)
            $lims_payment_data->paying_method = 'Cash';
        elseif ($data['edit_paid_by_id'] == 2){
            if($lims_payment_data->paying_method == 'Gift Card'){
                $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id', $data['payment_id'])->first();

                $lims_gift_card_data = GiftCard::find($lims_payment_gift_card_data->gift_card_id);
                $lims_gift_card_data->expense -= $lims_payment_data->amount;
                $lims_gift_card_data->save();

                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['edit_amount'];
                $lims_gift_card_data->save();

                $lims_payment_gift_card_data->gift_card_id = $data['gift_card_id'];
                $lims_payment_gift_card_data->save();
            }
            else{
                $lims_payment_data->paying_method = 'Gift Card';
                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['edit_amount'];
                $lims_gift_card_data->save();
                PaymentWithGiftCard::create($data);
            }
        }
        elseif ($data['edit_paid_by_id'] == 3){
            $lims_pos_setting_data = PosSetting::latest()->first();
            Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
            if($lims_payment_data->paying_method == 'Credit Card'){
                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $lims_payment_data->id)->first();

                \Stripe\Refund::create(array(
                  "charge" => $lims_payment_with_credit_card_data->charge_id,
                ));

                $customer_id =
                $lims_payment_with_credit_card_data->customer_stripe_id;

                $charge = \Stripe\Charge::create([
                    'amount' => $data['edit_amount'] * 100,
                    'currency' => 'usd',
                    'customer' => $customer_id
                ]);
                $lims_payment_with_credit_card_data->charge_id = $charge->id;
                $lims_payment_with_credit_card_data->save();
            }
            else{
                $token = $data['stripeToken'];
                $amount = $data['edit_amount'];
                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $lims_sale_data->customer_id)->first();

                if(!$lims_payment_with_credit_card_data) {
                    $customer = \Stripe\Customer::create([
                        'source' => $token
                    ]);

                    $charge = \Stripe\Charge::create([
                        'amount' => $amount * 100,
                        'currency' => 'usd',
                        'customer' => $customer->id,
                    ]);
                    $data['customer_stripe_id'] = $customer->id;
                }
                else {
                    $customer_id =
                    $lims_payment_with_credit_card_data->customer_stripe_id;

                    $charge = \Stripe\Charge::create([
                        'amount' => $amount * 100,
                        'currency' => 'usd',
                        'customer' => $customer_id
                    ]);
                    $data['customer_stripe_id'] = $customer_id;
                }
                $data['customer_id'] = $lims_sale_data->customer_id;
                $data['charge_id'] = $charge->id;
                PaymentWithCreditCard::create($data);
            }
            $lims_payment_data->paying_method = 'Credit Card';
        }
        elseif($data['edit_paid_by_id'] == 4){
            if($lims_payment_data->paying_method == 'Cheque'){
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $data['payment_id'])->first();
                $lims_payment_cheque_data->cheque_no = $data['edit_cheque_no'];
                $lims_payment_cheque_data->save();
            }
            else{
                $lims_payment_data->paying_method = 'Cheque';
                $data['cheque_no'] = $data['edit_cheque_no'];
                PaymentWithCheque::create($data);
            }
        }
        elseif($data['edit_paid_by_id'] == 5){
            //updating payment data
            $lims_payment_data->amount = $data['edit_amount'];
            $lims_payment_data->paying_method = 'Paypal';
            $lims_payment_data->payment_note = $data['edit_payment_note'];
            $lims_payment_data->save();

            $provider = new ExpressCheckout;
            $paypal_data['items'] = [];
            $paypal_data['items'][] = [
                'name' => 'Paid Amount',
                'price' => $data['edit_amount'],
                'qty' => 1
            ];
            $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
            $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
            $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess/'.$lims_payment_data->id);
            $paypal_data['cancel_url'] = url('/sale');

            $total = 0;
            foreach($paypal_data['items'] as $item) {
                $total += $item['price']*$item['qty'];
            }

            $paypal_data['total'] = $total;
            $response = $provider->setExpressCheckout($paypal_data);
            return redirect($response['paypal_link']);
        }
        elseif($data['edit_paid_by_id'] == 6){
            $lims_payment_data->paying_method = 'Deposit';
            $lims_customer_data->expense += $data['edit_amount'];
            $lims_customer_data->save();
        }
        elseif($data['edit_paid_by_id'] == 7) {
            $lims_payment_data->paying_method = 'Points';
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $used_points = ceil($data['edit_amount'] / $lims_reward_point_setting_data->per_point_amount);
            $lims_payment_data->used_points = $used_points;
            $lims_customer_data->points -= $used_points;
            $lims_customer_data->save();
        }
        //updating payment data
        $lims_payment_data->account_id = $data['account_id'];
        $lims_payment_data->amount = $data['edit_amount'];
        $lims_payment_data->change = $data['edit_paying_amount'] - $data['edit_amount'];
        $lims_payment_data->payment_note = $data['edit_payment_note'];
        $lims_payment_data->save();
        $message = 'Payment updated successfully';
        //collecting male data
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            try{
                Mail::send( 'mail.payment_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Payment Details' );
                });
            }
            catch(\Exception $e){
                $message = 'Payment updated successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }
        return redirect('sales')->with('message', $message);
    }

    public function deletePayment(Request $request)
    {
        $actor = Auth::user();
        if (! $actor || ! $actor->canDeleteDueSale()) {
            return redirect('sales')->with('not_permitted', 'You cannot delete this payment.');
        }
        $lims_payment_data = Payment::find($request['id']);
        if (! $lims_payment_data) {
            return redirect('sales')->with('not_permitted', 'That payment is already gone.');
        }
        $lims_sale_data = Sale::where('id', $lims_payment_data->sale_id)->first();
        if (! $lims_sale_data) {
            $lims_payment_data->delete();

            return redirect('sales')->with('message', 'Payment deleted successfully');
        }
        if ((int) $lims_sale_data->payment_status === 4) {
            return redirect('sales')->with('not_permitted', 'A paid sale cannot be deleted.');
        }
        $lims_sale_data->paid_amount -= $lims_payment_data->amount;
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);
        $lims_sale_data->save();

        if ($lims_payment_data->paying_method == 'Gift Card') {
            $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id', $request['id'])->first();
            if ($lims_payment_gift_card_data) {
                $lims_gift_card_data = GiftCard::find($lims_payment_gift_card_data->gift_card_id);
                if ($lims_gift_card_data) {
                    $lims_gift_card_data->expense -= $lims_payment_data->amount;
                    $lims_gift_card_data->save();
                }
                $lims_payment_gift_card_data->delete();
            }
        }
        elseif($lims_payment_data->paying_method == 'Credit Card'){
            $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $request['id'])->first();
            if ($lims_payment_with_credit_card_data && $lims_payment_with_credit_card_data->charge_id) {
                $lims_pos_setting_data = PosSetting::latest()->first();
                Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
                \Stripe\Refund::create(array(
                  "charge" => $lims_payment_with_credit_card_data->charge_id,
                ));
            }
            if ($lims_payment_with_credit_card_data) {
                $lims_payment_with_credit_card_data->delete();
            }
        }
        elseif ($lims_payment_data->paying_method == 'Cheque') {
            $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $request['id'])->first();
            if ($lims_payment_cheque_data) {
                $lims_payment_cheque_data->delete();
            }
        }
        elseif ($lims_payment_data->paying_method == 'Paypal') {
            $lims_payment_paypal_data = PaymentWithPaypal::where('payment_id', $request['id'])->first();
            if($lims_payment_paypal_data){
                $provider = new ExpressCheckout;
                $response = $provider->refundTransaction($lims_payment_paypal_data->transaction_id);
                $lims_payment_paypal_data->delete();
            }
        }
        elseif ($lims_payment_data->paying_method == 'Deposit'){
            $lims_customer_data = Customer::find($lims_sale_data->customer_id);
            $lims_customer_data->expense -= $lims_payment_data->amount;
            $lims_customer_data->save();
        }
        elseif ($lims_payment_data->paying_method == 'Points'){
            $lims_customer_data = Customer::find($lims_sale_data->customer_id);
            $lims_customer_data->points += $lims_payment_data->used_points;
            $lims_customer_data->save();
        }
        $lims_payment_data->delete();
        return redirect('sales')->with('message', 'Payment deleted successfully');
    }

    public function todaySale()
    {
        $data['total_sale_amount'] = Sale::whereDate('created_at', date("Y-m-d"))->sum('grand_total');
        $data['total_payment'] = Payment::whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['cash_payment'] = Payment::where([
                                    ['paying_method', 'Cash']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['credit_card_payment'] = Payment::where([
                                    ['paying_method', 'Credit Card']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['gift_card_payment'] = Payment::where([
                                    ['paying_method', 'Gift Card']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['deposit_payment'] = Payment::where([
                                    ['paying_method', 'Deposit']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['cheque_payment'] = Payment::where([
                                    ['paying_method', 'Cheque']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['paypal_payment'] = Payment::where([
                                    ['paying_method', 'Paypal']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['total_sale_return'] = Returns::whereDate('created_at', date("Y-m-d"))->sum('grand_total');
        $data['total_expense'] = Expense::whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['total_cash'] = $data['total_payment'] - ($data['total_sale_return'] + $data['total_expense']);
        return $data;
    }

    public function todayProfit($warehouse_id)
    {
        if($warehouse_id == 0)
            $product_sale_data = Product_Sale::select(DB::raw('product_id, product_batch_id, sum(qty) as sold_qty, sum(total) as sold_amount'))->whereDate('created_at', date("Y-m-d"))->groupBy('product_id', 'product_batch_id')->get();
        else
            $product_sale_data = Sale::join('product_sales', 'sales.id', '=', 'product_sales.sale_id')
            ->select(DB::raw('product_sales.product_id, product_sales.product_batch_id, sum(product_sales.qty) as sold_qty, sum(product_sales.total) as sold_amount'))
            ->where('sales.warehouse_id', $warehouse_id)->whereDate('sales.created_at', date("Y-m-d"))
            ->groupBy('product_sales.product_id', 'product_sales.product_batch_id')->get();

        $product_revenue = 0;
        $product_cost = 0;
        $profit = 0;
        foreach ($product_sale_data as $key => $product_sale) {
            if($warehouse_id == 0) {
                if($product_sale->product_batch_id)
                    $product_purchase_data = ProductPurchase::where([
                        ['product_id', $product_sale->product_id],
                        ['product_batch_id', $product_sale->product_batch_id]
                    ])->get();
                else
                    $product_purchase_data = ProductPurchase::where('product_id', $product_sale->product_id)->get();
            }
            else {
                if($product_sale->product_batch_id) {
                    $product_purchase_data = Purchase::join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')
                    ->where([
                        ['product_purchases.product_id', $product_sale->product_id],
                        ['product_purchases.product_batch_id', $product_sale->product_batch_id],
                        ['purchases.warehouse_id', $warehouse_id]
                    ])->select('product_purchases.*')->get();
                }
                else
                    $product_purchase_data = Purchase::join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')
                    ->where([
                        ['product_purchases.product_id', $product_sale->product_id],
                        ['purchases.warehouse_id', $warehouse_id]
                    ])->select('product_purchases.*')->get();
            }

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;
            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->qty;
                $purchased_amount += $product_purchase->total;
                if($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->qty;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;
                }
            }

            $product_cost += $purchased_amount;
            $profit += $product_sale->sold_amount - $purchased_amount;
        }

        $data['product_revenue'] = $product_revenue;
        $data['product_cost'] = $product_cost;
        if($warehouse_id == 0)
            $data['expense_amount'] = Expense::whereDate('created_at', date("Y-m-d"))->sum('amount');
        else
            $data['expense_amount'] = Expense::where('warehouse_id', $warehouse_id)->whereDate('created_at', date("Y-m-d"))->sum('amount');

        $data['profit'] = $profit - $data['expense_amount'];
        return $data;
    }

    public function deleteBySelection(Request $request)
    {
        $actor = Auth::user();
        if (! $actor || ! $actor->canDeleteDueSale()) {
            return 'You cannot delete this sale.';
        }
        $sale_id = $request['saleIdArray'];
        if (! is_array($sale_id) || ! count($sale_id)) {
            return 'No payment is selected!';
        }
        $skippedPaid = 0;
        $deleted = 0;
        foreach ($sale_id as $id) {
            $lims_sale_data = Sale::find($id);
            if (! $lims_sale_data) {
                continue;
            }
            if (! $lims_sale_data->canBeDeleted()) {
                $skippedPaid++;
                continue;
            }
            $deleted++;
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
            $lims_delivery_data = Delivery::where('sale_id',$id)->first();
            if($lims_sale_data->sale_status == 3)
                $message = 'Draft deleted successfully';
            else
                $message = 'Sale deleted successfully';
            foreach ($lims_product_sale_data as $product_sale) {
                $lims_product_data = Product::find($product_sale->product_id);
                //adjust product quantity
                if( ($lims_sale_data->sale_status == 1) && ($lims_product_data->type == 'combo') ){
                    $product_list = explode(",", $lims_product_data->product_list);
                    $qty_list = explode(",", $lims_product_data->qty_list);

                    foreach ($product_list as $index=>$child_id) {
                        $child_data = Product::find($child_id);
                        $child_warehouse_data = Product_Warehouse::where([
                            ['product_id', $child_id],
                            ['warehouse_id', $lims_sale_data->warehouse_id ],
                            ])->first();

                        $child_data->qty += $product_sale->qty * $qty_list[$index];
                        $child_warehouse_data->qty += $product_sale->qty * $qty_list[$index];

                        $child_data->save();
                        $child_warehouse_data->save();
                    }
                }
                elseif(($lims_sale_data->sale_status == 1) && ($product_sale->sale_unit_id != 0)){
                    $lims_sale_unit_data = Unit::find($product_sale->sale_unit_id);
                    if ($lims_sale_unit_data->operator == '*')
                        $product_sale->qty = $product_sale->qty * $lims_sale_unit_data->operation_value;
                    else
                        $product_sale->qty = $product_sale->qty / $lims_sale_unit_data->operation_value;
                    if($product_sale->variant_id) {
                        $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($lims_product_data->id, $product_sale->variant_id)->first();
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($lims_product_data->id, $product_sale->variant_id, $lims_sale_data->warehouse_id)->first();
                        $lims_product_variant_data->qty += $product_sale->qty;
                        $lims_product_variant_data->save();
                    }
                    elseif($product_sale->product_batch_id) {
                        $lims_product_batch_data = ProductBatch::find($product_sale->product_batch_id);
                        $lims_product_warehouse_data = Product_Warehouse::where([
                            ['product_batch_id', $product_sale->product_batch_id],
                            ['warehouse_id', $lims_sale_data->warehouse_id]
                        ])->first();

                        $lims_product_batch_data->qty += $product_sale->qty;
                        $lims_product_batch_data->save();
                    }
                    else {
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($lims_product_data->id, $lims_sale_data->warehouse_id)->first();
                    }

                    $lims_product_data->qty += $product_sale->qty;
                    if($lims_product_warehouse_data) {
                        $lims_product_warehouse_data->qty += $product_sale->qty;
                        $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                        $lims_product_warehouse_data->save();
                    }
                        $lims_product_data->save();
                }
                $product_sale->delete();
            }
            $lims_payment_data = Payment::where('sale_id', $id)->get();
            foreach ($lims_payment_data as $payment) {
                if($payment->paying_method == 'Gift Card'){
                    $lims_payment_with_gift_card_data = PaymentWithGiftCard::where('payment_id', $payment->id)->first();
                    if ($lims_payment_with_gift_card_data) {
                        $lims_gift_card_data = GiftCard::find($lims_payment_with_gift_card_data->gift_card_id);
                        if ($lims_gift_card_data) {
                            $lims_gift_card_data->expense -= $payment->amount;
                            $lims_gift_card_data->save();
                        }
                        $lims_payment_with_gift_card_data->delete();
                    }
                }
                elseif($payment->paying_method == 'Cheque'){
                    $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $payment->id)->first();
                    if ($lims_payment_cheque_data) {
                        $lims_payment_cheque_data->delete();
                    }
                }
                elseif($payment->paying_method == 'Credit Card'){
                    $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $payment->id)->first();
                    if ($lims_payment_with_credit_card_data) {
                        $lims_payment_with_credit_card_data->delete();
                    }
                }
                elseif($payment->paying_method == 'Paypal'){
                    $lims_payment_paypal_data = PaymentWithPaypal::where('payment_id', $payment->id)->first();
                    if($lims_payment_paypal_data)
                        $lims_payment_paypal_data->delete();
                }
                elseif($payment->paying_method == 'Deposit'){
                    $lims_customer_data = Customer::find($lims_sale_data->customer_id);
                    $lims_customer_data->expense -= $payment->amount;
                    $lims_customer_data->save();
                }
                $payment->delete();
            }
            if($lims_delivery_data)
                $lims_delivery_data->delete();
            if($lims_sale_data->coupon_id) {
                $lims_coupon_data = Coupon::find($lims_sale_data->coupon_id);
                $lims_coupon_data->used -= 1;
                $lims_coupon_data->save();
            }
            $this->deleteDueOrderForSale($lims_sale_data->id);
            $lims_sale_data->delete();
        }
        if (! $deleted) {
            return 'A paid sale cannot be deleted.';
        }
        if ($skippedPaid) {
            return 'Unpaid sales were deleted. Paid sales were left in place.';
        }

        return 'Sale deleted successfully!';
    }

    public function destroy($id)
    {
        $url = url()->previous();
        $actor = Auth::user();
        if (! $actor || ! $actor->canDeleteDueSale()) {
            return Redirect::to($url)->with('not_permitted', 'You cannot delete this sale.');
        }
        $lims_sale_data = Sale::find($id);
        if (! $lims_sale_data) {
            return Redirect::to($url)->with('not_permitted', 'That sale is already gone.');
        }
        if (! $lims_sale_data->canBeDeleted()) {
            return Redirect::to($url)->with('not_permitted', 'A paid sale cannot be deleted.');
        }
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $lims_delivery_data = Delivery::where('sale_id',$id)->first();
        if($lims_sale_data->sale_status == 3)
            $message = 'Draft deleted successfully';
        else
            $message = 'Sale deleted successfully';
        foreach ($lims_product_sale_data as $product_sale) {
            $lims_product_data = Product::find($product_sale->product_id);
            //adjust product quantity
            if( ($lims_sale_data->sale_status == 1) && ($lims_product_data->type == 'combo') ){
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);

                foreach ($product_list as $index=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id ],
                        ])->first();

                    $child_data->qty += $product_sale->qty * $qty_list[$index];
                    $child_warehouse_data->qty += $product_sale->qty * $qty_list[$index];

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }
            elseif(($lims_sale_data->sale_status == 1) && ($product_sale->sale_unit_id != 0)){
                $lims_sale_unit_data = Unit::find($product_sale->sale_unit_id);
                if ($lims_sale_unit_data->operator == '*')
                    $product_sale->qty = $product_sale->qty * $lims_sale_unit_data->operation_value;
                else
                    $product_sale->qty = $product_sale->qty / $lims_sale_unit_data->operation_value;
                if($product_sale->variant_id) {
                    $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($lims_product_data->id, $product_sale->variant_id)->first();
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($lims_product_data->id, $product_sale->variant_id, $lims_sale_data->warehouse_id)->first();
                    $lims_product_variant_data->qty += $product_sale->qty;
                    $lims_product_variant_data->save();
                }
                elseif($product_sale->product_batch_id) {
                    $lims_product_batch_data = ProductBatch::find($product_sale->product_batch_id);
                    $lims_product_warehouse_data = Product_Warehouse::where([
                        ['product_batch_id', $product_sale->product_batch_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id]
                    ])->first();

                    $lims_product_batch_data->qty += $product_sale->qty;
                    $lims_product_batch_data->save();
                }
                else {
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($lims_product_data->id, $lims_sale_data->warehouse_id)->first();
                }

                $lims_product_data->qty += $product_sale->qty;
                if($lims_product_warehouse_data) {
                    $lims_product_warehouse_data->qty += $product_sale->qty;
                    $lims_product_warehouse_data->save();
                }
                    $lims_product_data->save();
            }
            $product_sale->delete();
        }
        $lims_payment_data = Payment::where('sale_id', $id)->get();
        foreach ($lims_payment_data as $payment) {
            if($payment->paying_method == 'Gift Card'){
                $lims_payment_with_gift_card_data = PaymentWithGiftCard::where('payment_id', $payment->id)->first();
                if ($lims_payment_with_gift_card_data) {
                    $lims_gift_card_data = GiftCard::find($lims_payment_with_gift_card_data->gift_card_id);
                    if ($lims_gift_card_data) {
                        $lims_gift_card_data->expense -= $payment->amount;
                        $lims_gift_card_data->save();
                    }
                    $lims_payment_with_gift_card_data->delete();
                }
            }
            elseif($payment->paying_method == 'Cheque'){
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $payment->id)->first();
                if ($lims_payment_cheque_data) {
                    $lims_payment_cheque_data->delete();
                }
            }
            elseif($payment->paying_method == 'Credit Card'){
                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $payment->id)->first();
                if ($lims_payment_with_credit_card_data) {
                    $lims_payment_with_credit_card_data->delete();
                }
            }
            elseif($payment->paying_method == 'Paypal'){
                $lims_payment_paypal_data = PaymentWithPaypal::where('payment_id', $payment->id)->first();
                if($lims_payment_paypal_data)
                    $lims_payment_paypal_data->delete();
            }
            elseif($payment->paying_method == 'Deposit'){
                $lims_customer_data = Customer::find($lims_sale_data->customer_id);
                $lims_customer_data->expense -= $payment->amount;
                $lims_customer_data->save();
            }
            $payment->delete();
        }
        if($lims_delivery_data)
            $lims_delivery_data->delete();
        if($lims_sale_data->coupon_id) {
            $lims_coupon_data = Coupon::find($lims_sale_data->coupon_id);
            $lims_coupon_data->used -= 1;
            $lims_coupon_data->save();
        }
        $this->deleteDueOrderForSale($lims_sale_data->id);
        $lims_sale_data->delete();
        return Redirect::to($url)->with('message', $message);
    }

    /** Drop the restaurant ticket and its events when an unpaid sale is removed. */
    protected function deleteDueOrderForSale($saleId)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('restaurant_orders')) {
            return;
        }
        $order = \Illuminate\Support\Facades\DB::table('restaurant_orders')->where('sale_id', $saleId)->first();
        if (! $order) {
            return;
        }
        foreach (['meal_rejections', 'restaurant_order_events', 'restaurant_order_items'] as $table) {
            if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                \Illuminate\Support\Facades\DB::table($table)->where('restaurant_order_id', $order->id)->delete();
            }
        }
        \Illuminate\Support\Facades\DB::table('restaurant_orders')->where('id', $order->id)->delete();
        try {
            \App\Services\Restaurant\RestaurantAccess::forgetCounts();
        } catch (\Throwable $e) {
        }
    }

    public function stockDurationSave($id, $qty) {
        try {
            $stockDuration = StockDuration::where([
                'product_id' => $id,
                'restock' => null
            ])->first();
            if ($qty == 0.0) {
                if(!$stockDuration) {
                    StockDuration::create([
                        'product_id' => $id,
                        'out_of_stock' => date('Y-m-d')
                    ]);
                }
            } else {
                if ($stockDuration) {
                    $stockDuration->update(['restock' => date('Y-m-d')]);
                }
            }
        } catch (\Throwable $e) {
            \Log::error('stock duration save failed: '.$e->getMessage());
        }
    }

    /**
     * A customer company sells as itself. Walk-in is the default customer,
     * and the warehouse and biller are that company's own records.
     */
    protected function companySaleLists($customers, $warehouses, $billers, $posSetting)
    {
        $tenant = app(\App\Services\Cloud\CloudTenantContext::class)->tenant();
        if (! $tenant || $tenant->type !== \App\Cloud\CloudTenantType::CUSTOMER) {
            return [$customers, $warehouses, $billers, $posSetting];
        }
        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::where('is_active', true)->get();
        }
        $billerId = (int) Auth::user()->biller_id;
        if ($billerId) {
            $own = $billers->where('id', $billerId)->values();
            if ($own->count() < 1) {
                $own = Biller::where('is_active', true)->where('id', $billerId)->get();
            }
            if ($own->count()) {
                $billers = $own;
            }
        }
        if (! $posSetting) {
            $posSetting = new PosSetting();
        }
        $warehouseIds = $warehouses->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        if (! in_array((int) $posSetting->warehouse_id, $warehouseIds, true) && $warehouseIds) {
            $posSetting->warehouse_id = $warehouseIds[0];
        }
        if ($billerId && $billers->contains('id', $billerId)) {
            $posSetting->biller_id = $billerId;
        }
        $walkIn = null;
        foreach ($customers as $customer) {
            if (strcasecmp(trim($customer->name), 'Walk-in') === 0) {
                $walkIn = $customer->id;
                break;
            }
        }
        $customerIds = $customers->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        if ($walkIn && ! in_array((int) $posSetting->customer_id, $customerIds, true)) {
            $posSetting->customer_id = $walkIn;
        }

        return [$customers, $warehouses, $billers, $posSetting];
    }

    public function addCategoryIdInSale() {
        $sales = Product_Sale::select('product_id', 'id')->get();
        foreach ($sales as $sale) {
            $product = Product::where('id', $sale->product_id)->select('category_id')->first();
            if(isset($product->category_id)){
                $sale->update(['category_id' => $product->category_id]);
            }
        }
    }
}
