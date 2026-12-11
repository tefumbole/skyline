<?php

namespace App\Services\Restaurant;

use App\Biller;
use App\Customer;
use App\CustomerGroup;
use App\MealRejection;
use App\OrderReview;
use App\Product;
use App\Product_Sale;
use App\Product_Warehouse;
use App\OrderSubmission;
use App\RestaurantOrder;
use App\RestaurantOrderEvent;
use App\RestaurantOrderItem;
use App\RestaurantTable;
use App\Sale;
use App\Services\Messaging\OperationalNotices;
use App\Services\Sales\CheckoutConflictException;
use App\Services\Sales\OrderSubmissionService;
use App\Support\Money;
use App\Unit;
use App\User;
use App\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RestaurantOrderService
{
    /** @var array<int, bool> */
    protected $applied = [];

    public function transitionApplied(RestaurantOrderItem $item)
    {
        return ! empty($this->applied[$item->id]);
    }

    public function attachFromRequest(Sale $sale, Request $request)
    {
        if (! Schema::hasTable('restaurant_orders')) {
            return null;
        }
        $service = (string) $request->input('service_type');
        if (! in_array($service, ['dine_in', 'take_away'], true)) {
            return null;
        }
        $existing = RestaurantOrder::where('sale_id', $sale->id)->first();
        if ($existing) {
            return $existing;
        }

        $lines = Product_Sale::where('sale_id', $sale->id)->orderBy('id')->get();
        $routed = [];
        foreach ($lines as $index => $line) {
            $categoryId = $line->category_id;
            if (! $categoryId && $line->product_id) {
                $product = Product::find($line->product_id);
                $categoryId = $product ? $product->category_id : null;
            }
            list($lane, $department) = RestaurantDepartment::laneAndDepartment($categoryId);
            if (! $lane || ! $department) {
                continue;
            }
            $routed[] = ['line' => $line, 'department' => $department, 'lane' => $lane, 'index' => $index];
        }

        if (! $routed) {
            return null;
        }
        $service = $request->input('service_type');

        $waitressId = $this->staffId($request->input('waitress_user_id'));
        if (! $waitressId && $request->input('order_source') !== 'frontend' && auth()->id()) {
            $waitressId = $this->staffId(auth()->id());
        }
        $comments = (array) $request->input('item_comment', []);

        $order = RestaurantOrder::create([
            'sale_id' => $sale->id,
            'source' => $request->input('order_source') === 'frontend' ? 'frontend' : 'pos',
            'service_type' => $service === 'dine_in' ? 'dine_in' : 'take_away',
            'restaurant_table_id' => $this->tableId($request->input('restaurant_table_id')),
            'placed_by_user_id' => $request->input('order_source') === 'frontend' ? null : (auth()->id() ?: null),
            'waitress_user_id' => $waitressId,
            'customer_comment' => $request->input('customer_comment') ?: $sale->sale_note,
            'internal_note' => $request->input('internal_note') ?: $sale->staff_note,
            'token' => $this->token(),
            'checkout_token' => $request->input('checkout_token') ?: null,
        ]);

        foreach ($routed as $row) {
            $line = $row['line'];
            $product = Product::find($line->product_id);
            $this->makeItem($order, [
                'product_sale_id' => $line->id,
                'product_id' => $line->product_id,
                'product_name' => $product ? $product->name : 'Item',
                'department' => $row['department'],
                'lane' => $row['lane'],
                'qty' => $line->qty,
                'customer_comment' => isset($comments[$row['index']]) ? $comments[$row['index']] : null,
            ]);
        }

        $this->event($order, null, 'placed', $order->placed_by_user_id, 'Order '.$sale->reference_no.' from '.$order->source);
        $this->notifyReceived($order);

        return $order;
    }

    public function placePublic(array $input)
    {
        try {
            return DB::transaction(function () use ($input) {
                return $this->writePublicOrder($input);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            $orders = app(OrderSubmissionService::class);
            if (! $orders->duplicateKey($e)) {
                throw $e;
            }
            $token = isset($input['checkout_token']) ? (string) $input['checkout_token'] : '';
            $sale = $orders->replaySale($token, $orders->hashPublic($input));
            if ($sale) {
                return $sale;
            }
            throw $e;
        }
    }

    protected function writePublicOrder(array $input)
    {
        $token = isset($input['checkout_token']) ? (string) $input['checkout_token'] : '';
        $submissions = app(OrderSubmissionService::class);
        $hash = $submissions->hashPublic($input);
        if ($token !== '' && Schema::hasTable('order_submissions')) {
            $existing = OrderSubmission::where('cloud_tenant_id', $submissions->tenantId())
                ->where('idempotency_key', $token)
                ->lockForUpdate()
                ->first();
            if ($existing && $existing->sale_id) {
                if (! hash_equals((string) $existing->payload_hash, (string) $hash)) {
                    throw new CheckoutConflictException('This checkout was already used for a different order.');
                }

                return Sale::find($existing->sale_id);
            }
        } elseif ($token !== '') {
            $existingOrder = RestaurantOrder::where('checkout_token', $token)->first();
            if ($existingOrder) {
                return Sale::find($existingOrder->sale_id);
            }
        }

        $items = isset($input['items']) ? $input['items'] : [];
        $lines = [];
        foreach ($items as $item) {
            $qty = isset($item['qty']) ? (float) $item['qty'] : 0;
            if ($qty <= 0 || empty($item['product_id'])) {
                continue;
            }
            $product = Product::where('is_active', true)->find($item['product_id']);
            if (! $product) {
                continue;
            }
            $department = RestaurantDepartment::forCategoryId($product->category_id);
            if (! $department) {
                continue;
            }
            $lines[] = ['product' => $product, 'qty' => $qty, 'comment' => isset($item['comment']) ? $item['comment'] : null, 'department' => $department];
        }
        if (! $lines) {
            throw new \InvalidArgumentException('Choose at least one food or drink.');
        }

        $phone = \App\Support\WhatsAppPhone::normalize($input['phone']);
        $customer = \App\Support\CustomerDuplicates::findForOrder(isset($input['name']) ? $input['name'] : '', $phone);
        if (! $customer) {
            $group = CustomerGroup::query()->orderBy('id')->first();
            $customer = Customer::create([
                'customer_group_id' => $group ? $group->id : 1,
                'name' => $input['name'],
                'phone_number' => $phone,
                'country' => isset($input['country']) ? $input['country'] : null,
                'address' => 'Restaurant',
                'city' => 'Bamenda',
                'is_active' => 1,
            ]);
        } elseif (! empty($input['name'])) {
            $customer->name = $input['name'];
            if (! empty($input['country'])) {
                $customer->country = $input['country'];
            }
            $customer->save();
        }

        $warehouse = Warehouse::query()->orderBy('id')->first();
        $biller = Biller::query()->orderBy('id')->first();
        if (! $warehouse || ! $biller) {
            throw new \RuntimeException('Warehouse or biller is not configured.');
        }

        $totalQty = 0;
        $totalPrice = 0;
        $totalTax = 0;
        foreach ($lines as $line) {
            $priced = $this->priceLine($line['product'], $line['qty']);
            $totalQty += $line['qty'];
            $totalPrice += $priced['net'];
            $totalTax += $priced['tax'];
        }
        $grand = $totalPrice + $totalTax;
        $reference = $this->reference();

        $sale = Sale::create([
            'reference_no' => $reference,
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'biller_id' => $biller->id,
            'user_id' => null,
            'item' => count($lines),
            'total_qty' => $totalQty,
            'total_discount' => 0,
            'total_tax' => $totalTax,
            'total_price' => $totalPrice,
            'order_tax_rate' => 0,
            'order_tax' => 0,
            'order_discount' => 0,
            'shipping_cost' => 0,
            'grand_total' => $grand,
            'sale_status' => 1,
            'payment_status' => 2,
            'paid_amount' => 0,
            'paid_by_id' => 9,
            'sale_note' => isset($input['customer_comment']) ? $input['customer_comment'] : null,
        ]);

        $comments = [];
        foreach ($lines as $line) {
            $priced = $this->priceLine($line['product'], $line['qty']);
            Product_Sale::create([
                'sale_id' => $sale->id,
                'product_id' => $line['product']->id,
                'category_id' => $line['product']->category_id,
                'warehouse_id' => $warehouse->id,
                'qty' => $line['qty'],
                'sale_unit_id' => $line['product']->sale_unit_id ?: 0,
                'net_unit_price' => $priced['unit'],
                'discount' => 0,
                'tax_rate' => $priced['rate'],
                'tax' => $priced['tax'],
                'total' => $priced['net'] + $priced['tax'],
            ]);
            $this->deductStock($line['product'], $line['qty'], $warehouse->id);
            $comments[] = $line['comment'];
        }

        $fake = Request::create('/', 'POST', [
            'service_type' => (isset($input['service_type']) && $input['service_type'] === 'dine_in') ? 'dine_in' : 'take_away',
            'restaurant_table_id' => isset($input['restaurant_table_id']) ? $input['restaurant_table_id'] : null,
            'customer_comment' => isset($input['customer_comment']) ? $input['customer_comment'] : null,
            'order_source' => 'frontend',
            'checkout_token' => $token !== '' ? $token : null,
            'item_comment' => $comments,
        ]);
        $this->attachFromRequest($sale, $fake);
        if ($token !== '' && Schema::hasTable('order_submissions')) {
            $claimed = OrderSubmission::where('cloud_tenant_id', $submissions->tenantId())
                ->where('idempotency_key', $token)
                ->first();
            if (! $claimed) {
                $claimed = new OrderSubmission();
                $claimed->cloud_tenant_id = $submissions->tenantId();
                $claimed->idempotency_key = $token;
            }
            $claimed->payload_hash = $hash;
            $claimed->sale_id = $sale->id;
            $claimed->status = 'committed';
            $claimed->save();
        }

        return $sale->fresh();
    }

    public function accept(RestaurantOrderItem $item, User $user, $minutes)
    {
        $minutes = is_numeric($minutes) ? (int) $minutes : 0;
        if ($minutes < 1 || $minutes > 240) {
            throw new \InvalidArgumentException('Enter how long the meal will take, between 1 and 240 minutes.');
        }
        $now = now();

        return DB::transaction(function () use ($item, $user, $minutes, $now) {
            $updated = RestaurantOrderItem::where('id', $item->id)->where('status', 'awaiting')->update([
                'status' => 'preparing',
                'accepted_by' => $user->id,
                'accepted_at' => $now,
                'estimate_minutes' => $minutes,
                'original_estimate_minutes' => $minutes,
                'expected_ready_at' => $now->copy()->addMinutes($minutes),
            ]);
            $fresh = RestaurantOrderItem::find($item->id);
            $this->applied[$item->id] = $updated === 1;
            if ($updated !== 1 || ! $fresh) {
                return $fresh ?: $item;
            }
            $this->event($fresh->order, $fresh, 'accepted', $user->id, $minutes.' min');

            return $fresh;
        });
    }

    public function reviseEstimate(RestaurantOrderItem $item, User $user, $minutes)
    {
        if (! in_array($item->status, ['preparing', 'awaiting'], true)) {
            throw new \InvalidArgumentException('The estimate can be changed while the item is still being prepared.');
        }
        $minutes = (int) $minutes;
        if ($minutes < 1 || $minutes > 240) {
            throw new \InvalidArgumentException('Enter a preparation time between 1 and 240 minutes.');
        }
        if (! $item->original_estimate_minutes) {
            $item->original_estimate_minutes = $item->estimate_minutes ?: $minutes;
        }
        $item->estimate_minutes = $minutes;
        $item->expected_ready_at = now()->addMinutes($minutes);
        $item->save();
        $this->event($item->order, $item, 'estimate_revised', $user->id, $minutes.' min');

        return $item;
    }

    public function markReady(RestaurantOrderItem $item, User $user)
    {
        return DB::transaction(function () use ($item, $user) {
            $updated = RestaurantOrderItem::where('id', $item->id)->where('status', 'preparing')->update([
                'status' => 'ready',
                'ready_by' => $user->id,
                'ready_at' => now(),
            ]);
            $fresh = RestaurantOrderItem::find($item->id);
            $this->applied[$item->id] = $updated === 1;
            if ($updated !== 1 || ! $fresh) {
                return $fresh ?: $item;
            }
            $this->event($fresh->order, $fresh, 'ready', $user->id, null);

            return $fresh;
        });
    }

    public function deliver(RestaurantOrderItem $item, User $user)
    {
        return DB::transaction(function () use ($item, $user) {
            $updated = RestaurantOrderItem::where('id', $item->id)->where('status', 'ready')->update([
                'status' => 'delivered',
                'delivered_by' => $user->id,
                'delivered_at' => now(),
            ]);
            $fresh = RestaurantOrderItem::find($item->id);
            $this->applied[$item->id] = $updated === 1;
            if ($updated !== 1 || ! $fresh) {
                return $fresh ?: $item;
            }
            $order = $fresh->order()->with('items', 'sale.customer')->first();
            $this->event($order, $fresh, 'delivered', $user->id, null);
            if ($order && $order->isFulfilled()) {
                $this->sendDeliveredNotice($order);
            }

            return $fresh;
        });
    }

    /**
     * Tell the guest the meal is delivered and where to pay.
     */
    public function sendDeliveredNotice(RestaurantOrder $order)
    {
        if ($order->review_sent_at) {
            return;
        }
        $order->review_sent_at = now();
        $order->save();
        $sale = $order->sale ?: Sale::find($order->sale_id);
        $message = \App\Support\WhatsAppMessage::statusBlock('🍽️', 'Enjoy Your Meal');
        $message .= 'Enjoy your meal.';
        if ($sale && (int) $sale->payment_status !== 4) {
            $message .= "\n\n*PAY*\n";
            $message .= "Mobile Money, Orange Money, a partial payment, or a split payment: click the link below.\n";
            $message .= \App\Support\SalePayQr::payUrl($sale);
        }
        $message .= \App\Support\WhatsAppMessage::footer();
        $this->notify($order, $message, false);
    }

    public function reject(RestaurantOrderItem $item, User $user, $qty, $reason, $resolution)
    {
        $allowed = ['remake', 'replacement', 'cancellation', 'price_adjustment', 'refund'];
        if (! in_array($resolution, $allowed, true)) {
            throw new \InvalidArgumentException('Choose a resolution.');
        }
        $qty = (float) $qty;
        if ($qty <= 0 || $qty > (float) $item->qty) {
            throw new \InvalidArgumentException('Quantity must be between 1 and the served amount.');
        }
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('A reason is required.');
        }

        $remake = null;
        if ($resolution === 'remake' || $resolution === 'replacement') {
            $remake = $this->makeItem($item->order, [
                'product_sale_id' => $item->product_sale_id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'department' => $item->department,
                'lane' => $item->lane,
                'qty' => $qty,
                'customer_comment' => $item->customer_comment,
                'attempt_no' => ((int) $item->attempt_no) + 1,
                'remake_of_id' => $item->id,
            ]);
        }

        $rejection = MealRejection::create([
            'restaurant_order_id' => $item->restaurant_order_id,
            'restaurant_order_item_id' => $item->id,
            'qty' => $qty,
            'reason' => $reason,
            'resolution' => $resolution,
            'user_id' => $user->id,
            'remake_item_id' => $remake ? $remake->id : null,
        ]);
        $this->event($item->order, $item, 'rejected', $user->id, $resolution.': '.$reason);
        if (in_array($resolution, ['cancellation', 'refund'], true)) {
            $this->reduceBill($item, $qty);
            if ($qty >= (float) $item->qty - 0.0001) {
                $item->status = 'rejected';
            } else {
                $item->qty = (float) $item->qty - $qty;
            }
            $item->save();
        }

        return $rejection;
    }

    public function deny(RestaurantOrderItem $item, User $user, $reason)
    {
        if (! in_array($item->status, ['awaiting', 'preparing'], true)) {
            throw new \InvalidArgumentException('Only an order that is still open can be denied.');
        }
        $reason = trim((string) $reason);
        if ($reason === '') {
            $reason = 'Rejected';
        }
        $wasAwaiting = $item->status === 'awaiting';
        $item->status = 'rejected';
        $item->internal_note = $reason;
        $item->save();
        $this->dropLineFromBill($item);
        if ($wasAwaiting) {
            $this->restoreItemStock($item);
        }
        $order = $item->order ?: RestaurantOrder::find($item->restaurant_order_id);
        $this->event($order, $item, 'denied', $user->id, $reason);

        return $item;
    }

    /**
     * Take some or all of a line off the order and lower the amount still due.
     *
     * @return float
     */
    public function removeFromBill(RestaurantOrderItem $item, User $user, $qty = null)
    {
        if (in_array($item->status, ['rejected', 'cancelled'], true)) {
            throw new \InvalidArgumentException('This item is already off the bill.');
        }
        $have = (float) $item->qty;
        $qty = ($qty === null || $qty === '') ? $have : (float) $qty;
        if ($qty <= 0 || $qty > $have + 0.0001) {
            throw new \InvalidArgumentException('Quantity must be between 1 and the amount on this item.');
        }
        $full = $qty >= $have - 0.0001;
        $open = in_array($item->status, ['awaiting', 'preparing', 'hold'], true);

        return DB::transaction(function () use ($item, $user, $qty, $full, $open) {
            $due = $this->reduceBill($item, $qty);
            if ($full) {
                $item->status = 'rejected';
                $item->internal_note = 'Removed from the bill';
            } else {
                $item->qty = round((float) $item->qty - $qty, 4);
            }
            $item->save();
            if ($open) {
                $product = Product::find($item->product_id);
                $order = $item->order ?: RestaurantOrder::find($item->restaurant_order_id);
                $sale = $order ? ($order->sale ?: Sale::find($order->sale_id)) : null;
                if ($product) {
                    $this->restoreStock($product, $qty, $sale ? $sale->warehouse_id : null);
                }
            }
            $order = $item->order ?: RestaurantOrder::find($item->restaurant_order_id);
            $this->event($order, $item, 'removed', $user->id, 'qty '.$qty);

            return $due;
        });
    }

    public function syncItemsToSale(Sale $sale)
    {
        if (! Schema::hasTable('restaurant_order_items')) {
            return;
        }
        $order = RestaurantOrder::with('items')->where('sale_id', $sale->id)->first();
        if (! $order) {
            return;
        }
        $lines = Product_Sale::where('sale_id', $sale->id)->get()->keyBy('id');
        foreach ($order->items as $item) {
            if (in_array($item->status, ['rejected', 'cancelled'], true)) {
                continue;
            }
            $line = $item->product_sale_id ? $lines->get($item->product_sale_id) : null;
            if (! $line || (float) $line->total <= 0.009 || (float) $line->qty <= 0.009) {
                $item->status = 'rejected';
                $item->internal_note = 'Removed from the bill';
                $item->save();
                continue;
            }
            if ((float) $item->qty > (float) $line->qty) {
                $item->qty = $line->qty;
                $item->save();
            }
        }
    }

    public function assignWaitress(RestaurantOrder $order, $userId, User $actor)
    {
        $staffId = $this->staffId($userId);
        $order->waitress_user_id = $staffId;
        $order->save();
        $this->event($order, null, 'waitress_assigned', $actor->id, $staffId ? 'user '.$staffId : 'cleared');

        return $order;
    }

    public function sendReviewLink(RestaurantOrder $order)
    {
        if ($order->review_sent_at) {
            return;
        }
        if (OrderReview::where('sale_id', $order->sale_id)->exists()) {
            return;
        }
        $order->review_sent_at = now();
        $order->save();
        $sale = $order->sale ?: Sale::find($order->sale_id);
        $ref = $sale ? $sale->reference_no : $order->sale_id;
        $this->notify($order, $this->orderNotice($order, 'Please review order '.$ref, 'Delivery time, food, environment and service.', 'REVIEW ORDER', $order->reviewUrl()));
    }

    public function notifyReceived(RestaurantOrder $order)
    {
        $sale = $order->sale ?: Sale::find($order->sale_id);
        if (! $sale) {
            return;
        }
        $message = \App\Support\WhatsAppMessage::statusBlock('🍽️', 'Order Placed');
        $message .= 'Your order has been placed and is now being processed.';
        $message .= \App\Support\WhatsAppMessage::footer();
        $this->notify($order, $message, false);
    }

    protected function orderNotice(RestaurantOrder $order, $title, $note = '', $actionLabel = 'TRACK ORDER', $actionUrl = null)
    {
        $order->load(['items.productSale', 'sale', 'diningTable', 'waitress']);
        $sale = $order->sale ?: Sale::find($order->sale_id);
        $actionUrl = $actionUrl ?: $order->trackUrl();
        $rows = ['*'.$title.'*'];
        if ($sale) {
            $rows[] = '• Order: '.$sale->reference_no;
        }
        $rows[] = '• Service: '.$order->serviceLabel();
        if ($order->diningTable) {
            $rows[] = '• Table: '.$order->diningTable->name;
        }
        if ($order->waitress) {
            $rows[] = '• Waiter: '.$order->waitress->name;
        }
        if ($note !== '') {
            $rows[] = '• '.$note;
        }
        $rows[] = '';
        $rows[] = '*Products*';
        foreach ($order->items as $item) {
            $amount = $this->lineAmount($item);
            $rows[] = '• '.$item->product_name.($amount !== '' ? ' — '.$amount : '');
            $detail = 'Qty '.$this->qty($item).' · '.$this->itemStatusLabel($item->status);
            if (trim((string) $item->customer_comment) !== '') {
                $detail .= ' · '.$item->customer_comment;
            }
            $rows[] = '  • '.$detail;
        }
        if ($sale) {
            $rows[] = '';
            $rows[] = '*Total*';
            $rows[] = '• '.Money::format($sale->grand_total);
            $rows[] = '';
            $rows[] = '*Payment*';
            $rows[] = '• '.$order->paymentLabel();
        }
        $rows[] = '';
        $rows[] = '*Order status*';
        $rows[] = '• '.$this->orderStatusLabel($order);
        $rows[] = '';
        $rows[] = '*'.$actionLabel.'*';
        $rows[] = $actionUrl;
        if ($actionUrl !== $order->trackUrl()) {
            $rows[] = '';
            $rows[] = '*TRACK ORDER*';
            $rows[] = $order->trackUrl();
        }

        return implode("\n", $rows);
    }

    protected function lineAmount(RestaurantOrderItem $item)
    {
        if ($item->status === 'rejected') {
            return 'Not billed';
        }
        $line = $item->productSale;
        if (! $line && $item->product_sale_id) {
            $line = Product_Sale::find($item->product_sale_id);
        }
        if ($line) {
            $qty = (float) ($item->qty ?: $line->qty);
            $total = (float) $line->total;
            $unit = $qty > 0 ? $total / $qty : (float) $line->net_unit_price;
            if ($qty > 1) {
                return Money::format($unit).' each · '.Money::format($total);
            }

            return Money::format($total > 0 ? $total : $unit);
        }
        $product = $item->product_id ? Product::find($item->product_id) : null;

        return $product ? Money::format($product->price) : '';
    }

    protected function itemStatusLabel($status)
    {
        $labels = [
            'awaiting' => 'Awaiting',
            'preparing' => 'Accepted',
            'ready' => 'Ready for Delivery',
            'hold' => 'On Hold',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            'rejected' => 'Not accepted',
        ];

        return isset($labels[$status]) ? $labels[$status] : ucfirst((string) $status);
    }

    protected function orderStatusLabel(RestaurantOrder $order)
    {
        $statuses = $order->items->pluck('status')->filter()->unique()->values();
        if ($statuses->count() === 1) {
            return $this->itemStatusLabel($statuses->first());
        }
        if ($statuses->isEmpty()) {
            return 'Received';
        }

        return 'In progress';
    }

    protected function notify(RestaurantOrder $order, $body, $appendTrack = true)
    {
        try {
            $sale = $order->relationLoaded('sale') ? $order->sale : Sale::find($order->sale_id);
            if (! $sale) {
                return;
            }
            $customer = $sale->relationLoaded('customer') ? $sale->customer : Customer::find($sale->customer_id);
            if (! $customer || ! $customer->phone_number) {
                return;
            }
            $message = (string) $body;
            if ($appendTrack && strpos($message, (string) $order->trackUrl()) === false) {
                $message .= "\n\n*TRACK ORDER*\n".$order->trackUrl();
            }
            $phone = (string) $customer->phone_number;
            app(OperationalNotices::class)->queue(
                'order-'.$order->id.'-'.substr(sha1($message), 0, 40),
                'whatsapp_text',
                ['phone' => $phone, 'message' => $message]
            );
        } catch (\Throwable $e) {
            \Log::warning('restaurant notify: '.$e->getMessage());
        }
    }

    protected function makeItem(RestaurantOrder $order, array $data)
    {
        return RestaurantOrderItem::create([
            'restaurant_order_id' => $order->id,
            'product_sale_id' => isset($data['product_sale_id']) ? $data['product_sale_id'] : null,
            'product_id' => isset($data['product_id']) ? $data['product_id'] : null,
            'product_name' => $data['product_name'],
            'department' => $data['department'],
            'lane' => isset($data['lane']) ? $data['lane'] : null,
            'qty' => $data['qty'],
            'status' => 'awaiting',
            'customer_comment' => isset($data['customer_comment']) ? $data['customer_comment'] : null,
            'attempt_no' => isset($data['attempt_no']) ? $data['attempt_no'] : 1,
            'remake_of_id' => isset($data['remake_of_id']) ? $data['remake_of_id'] : null,
        ]);
    }

    protected function event($order, $item, $action, $userId, $note)
    {
        if (! $order) {
            RestaurantAccess::forgetCounts();

            return;
        }
        RestaurantOrderEvent::create([
            'restaurant_order_id' => $order->id,
            'restaurant_order_item_id' => $item ? $item->id : null,
            'action' => $action,
            'user_id' => $userId,
            'note' => $note,
        ]);
        RestaurantAccess::forgetCounts();
    }

    /**
     * @return float Remaining amount due after the reduction.
     */
    protected function reduceBill(RestaurantOrderItem $item, $qty)
    {
        $order = $item->order ?: RestaurantOrder::find($item->restaurant_order_id);
        $line = $item->product_sale_id ? Product_Sale::find($item->product_sale_id) : null;
        if (! $line && $order && $item->product_id) {
            $line = Product_Sale::where('sale_id', $order->sale_id)
                ->where('product_id', $item->product_id)
                ->where('qty', '>', 0)
                ->orderBy('id')
                ->first();
        }
        $amount = 0;
        if ($line && (float) $line->qty > 0) {
            $portion = min(1, ((float) $qty) / (float) $line->qty);
            $amount = round((float) $line->total * $portion, 2);
            $line->qty = max(0, round((float) $line->qty - (float) $qty, 4));
            $line->total = max(0, round((float) $line->total - $amount, 2));
            if ($line->qty <= 0.0001) {
                $line->qty = 0;
                $line->total = 0;
                $line->net_unit_price = 0;
                $line->tax = 0;
            }
            $line->save();
        }
        $sale = null;
        if ($order) {
            $sale = $order->sale ?: Sale::find($order->sale_id);
        }
        if (! $sale && $line) {
            $sale = Sale::find($line->sale_id);
        }
        if (! $sale) {
            return 0;
        }
        if ($amount > 0) {
            $sale->grand_total = max(0, round((float) $sale->grand_total - $amount, 2));
            $sale->total_price = max(0, round((float) $sale->total_price - $amount, 2));
            $sale->total_qty = max(0, round((float) $sale->total_qty - (float) $qty, 4));
        }
        $due = round((float) $sale->grand_total - (float) $sale->paid_amount, 2);
        if ($due <= 0.009) {
            $sale->payment_status = 4;
            $due = 0;
        } elseif ((float) $sale->paid_amount > 0.009) {
            $sale->payment_status = 3;
        } elseif ((int) $sale->payment_status !== 1) {
            $sale->payment_status = 2;
        }
        $sale->save();

        return $due;
    }

    /**
     * A declined or cancelled dish must leave the amount the client still owes.
     */
    public function releaseRejectedCharges(Sale $sale)
    {
        if (! Schema::hasTable('restaurant_orders') || ! Schema::hasTable('restaurant_order_items')) {
            return $sale;
        }
        $order = RestaurantOrder::with('items')->where('sale_id', $sale->id)->first();
        if (! $order) {
            return $sale;
        }
        $stillServed = [];
        foreach ($order->items as $item) {
            if (! in_array($item->status, ['rejected', 'cancelled'], true) && $item->product_sale_id) {
                $stillServed[(int) $item->product_sale_id] = true;
            }
        }
        foreach ($order->items as $item) {
            if (! in_array($item->status, ['rejected', 'cancelled'], true)) {
                continue;
            }
            if ($item->product_sale_id && isset($stillServed[(int) $item->product_sale_id])) {
                continue;
            }
            $this->dropLineFromBill($item);
        }

        return $sale->fresh() ?: $sale;
    }

    protected function dropLineFromBill(RestaurantOrderItem $item)
    {
        $order = $item->order ?: RestaurantOrder::find($item->restaurant_order_id);
        $line = $item->product_sale_id ? Product_Sale::find($item->product_sale_id) : null;
        if (! $line && $order && $item->product_id) {
            $line = Product_Sale::where('sale_id', $order->sale_id)
                ->where('product_id', $item->product_id)
                ->where('total', '>', 0)
                ->orderBy('id')
                ->first();
        }
        if (! $line) {
            return;
        }
        $amount = (float) $line->total;
        $line->qty = 0;
        $line->total = 0;
        $line->net_unit_price = 0;
        $line->tax = 0;
        $line->save();
        if ($amount <= 0) {
            return;
        }
        $sale = $order ? ($order->sale ?: Sale::find($order->sale_id)) : Sale::find($line->sale_id);
        if (! $sale) {
            return;
        }
        $sale->grand_total = max(0, round((float) $sale->grand_total - $amount, 2));
        $sale->total_price = max(0, round((float) $sale->total_price - $amount, 2));
        if ((float) $sale->paid_amount <= 0.009) {
            $sale->payment_status = 2;
        } elseif ((float) $sale->grand_total <= (float) $sale->paid_amount + 0.009) {
            $sale->payment_status = 4;
        } else {
            $sale->payment_status = 3;
        }
        $sale->save();
    }

    protected function restoreItemStock(RestaurantOrderItem $item)
    {
        $product = Product::find($item->product_id);
        if (! $product) {
            return;
        }
        $order = $item->order ?: RestaurantOrder::find($item->restaurant_order_id);
        $sale = $order ? ($order->sale ?: Sale::find($order->sale_id)) : null;
        $warehouseId = $sale ? $sale->warehouse_id : null;
        $this->restoreStock($product, $item->qty, $warehouseId);
    }

    protected function restoreStock(Product $product, $qty, $warehouseId)
    {
        $quantity = $this->baseQty($product, $qty);
        if ($product->type === 'combo' && $product->product_list) {
            $ids = explode(',', $product->product_list);
            $qtyList = explode(',', (string) $product->qty_list);
            foreach ($ids as $key => $childId) {
                $child = Product::find($childId);
                if (! $child) {
                    continue;
                }
                $childQty = $quantity * (isset($qtyList[$key]) ? (float) $qtyList[$key] : 1);
                $this->returnQty($child, $childQty, $warehouseId);
            }

            return;
        }
        $this->returnQty($product, $quantity, $warehouseId);
    }

    protected function returnQty(Product $product, $quantity, $warehouseId)
    {
        $product->qty = (float) $product->qty + (float) $quantity;
        $product->save();
        if (! $warehouseId) {
            return;
        }
        $bin = Product_Warehouse::where('product_id', $product->id)->where('warehouse_id', $warehouseId)->first();
        if ($bin) {
            $bin->qty = (float) $bin->qty + (float) $quantity;
            $bin->save();
        }
    }

    protected function assertStatus(RestaurantOrderItem $item, $from, $to)
    {
        if ($item->status !== $from) {
            throw new \InvalidArgumentException('This item is already '.$item->status.' and cannot move to '.$to.'.');
        }
    }

    protected function staffId($id)
    {
        $id = (int) $id;
        if ($id < 1) {
            return null;
        }

        return User::where('id', $id)->exists() ? $id : null;
    }

    protected function tableId($id)
    {
        $id = (int) $id;
        if ($id < 1) {
            return null;
        }

        return RestaurantTable::where('id', $id)->where('is_active', 1)->exists() ? $id : null;
    }

    protected function token()
    {
        return bin2hex(random_bytes(20));
    }

    protected function reference()
    {
        do {
            $ref = 'rst-'.date('Ymd').'-'.date('His').'-'.mt_rand(10, 99);
        } while (Sale::where('reference_no', $ref)->exists());

        return $ref;
    }

    protected function priceLine(Product $product, $qty)
    {
        $unit = (float) $product->price;
        $rate = 0;
        if ($product->tax_id) {
            $tax = \App\Tax::find($product->tax_id);
            if ($tax) {
                $rate = (float) $tax->rate;
            }
        }
        $net = $unit * (float) $qty;
        $taxAmount = $net * $rate / 100;

        return ['unit' => $unit, 'net' => $net, 'rate' => $rate, 'tax' => $taxAmount];
    }

    protected function deductStock(Product $product, $qty, $warehouseId)
    {
        $quantity = $this->baseQty($product, $qty);
        if ($product->type === 'combo' && $product->product_list) {
            $ids = explode(',', $product->product_list);
            $qtyList = explode(',', (string) $product->qty_list);
            foreach ($ids as $key => $childId) {
                $child = Product::find($childId);
                if (! $child) {
                    continue;
                }
                $childQty = $quantity * (isset($qtyList[$key]) ? (float) $qtyList[$key] : 1);
                $this->applyQty($child, $childQty, $warehouseId);
            }

            return;
        }
        $this->applyQty($product, $quantity, $warehouseId);
    }

    protected function baseQty(Product $product, $qty)
    {
        $quantity = (float) $qty;
        if (! $product->sale_unit_id) {
            return $quantity;
        }
        $unit = Unit::find($product->sale_unit_id);
        if (! $unit) {
            return $quantity;
        }
        if ($unit->operator === '*') {
            return $quantity * (float) $unit->operation_value;
        }
        if ($unit->operator === '/' && (float) $unit->operation_value != 0) {
            return $quantity / (float) $unit->operation_value;
        }

        return $quantity;
    }

    protected function applyQty(Product $product, $quantity, $warehouseId)
    {
        $locked = Product::where('id', $product->id)->lockForUpdate()->first();
        if ($locked) {
            $product = $locked;
        }
        $product->qty = (float) $product->qty - (float) $quantity;
        $product->save();
        $bin = Product_Warehouse::where('product_id', $product->id)->where('warehouse_id', $warehouseId)->lockForUpdate()->first();
        if ($bin) {
            $bin->qty = (float) $bin->qty - (float) $quantity;
            if ($bin->qty < 0) {
                $bin->qty = 0;
            }
            $bin->save();
        }
    }

    public function ticketPayload(RestaurantOrderItem $item)
    {
        $item->loadMissing(['order.sale.customer', 'order.diningTable']);
        $order = $item->order;
        $sale = $order ? $order->sale : null;

        return [
            'id' => (int) $item->id,
            'status' => (string) $item->status,
            'lane' => (string) ($item->lane ?: \App\Services\Restaurant\RestaurantAccess::itemStation($item)),
            'name' => (string) $item->product_name,
            'qty' => $item->qty,
            'reference' => $sale ? (string) $sale->reference_no : '',
            'guest' => ($sale && $sale->customer) ? (string) $sale->customer->name : '',
            'payment' => $order ? (string) $order->paymentLabel() : '',
            'accepted_by' => $item->accepted_by ? (int) $item->accepted_by : null,
            'accepted_at' => $item->accepted_at ? (string) $item->accepted_at : null,
            'ready_by' => $item->ready_by ? (int) $item->ready_by : null,
            'ready_at' => $item->ready_at ? (string) $item->ready_at : null,
            'delivered_by' => $item->delivered_by ? (int) $item->delivered_by : null,
            'delivered_at' => $item->delivered_at ? (string) $item->delivered_at : null,
        ];
    }

    protected function qty(RestaurantOrderItem $item)
    {
        $qty = (float) $item->qty;

        return floor($qty) == $qty ? (string) (int) $qty : (string) $qty;
    }
}
