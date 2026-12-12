<?php

namespace App\Services\Sales;

use App\OrderSubmission;
use App\RestaurantOrder;
use App\Sale;
use App\Services\Cloud\CloudTenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderSubmissionService
{
    /**
     * Shared across instances. open() and commit() are often resolved separately,
     * and a fresh instance was leaving the sale transaction uncommitted.
     *
     * @var int|null
     */
    protected static $transactionFloor;

    public function tenantId()
    {
        $id = app(CloudTenantContext::class)->id();

        return $id ? (int) $id : 1;
    }

    public function validKey($key)
    {
        return is_string($key) && preg_match('/^[A-Za-z0-9_.:-]{8,80}$/', $key) === 1;
    }

    public function keyFrom(Request $request)
    {
        $key = trim((string) $request->input('checkout_key'));
        if ($this->validKey($key)) {
            return $key;
        }
        $slot = 'pos.checkout.'.(int) Auth::id();
        $saved = session($slot);
        if (is_string($saved) && $this->validKey($saved)) {
            return $saved;
        }
        $fresh = 'pos-'.bin2hex(random_bytes(16));
        session([$slot => $fresh]);

        return $fresh;
    }

    public function hashPos(array $data)
    {
        $ids = isset($data['product_id']) ? (array) $data['product_id'] : [];
        $qtys = isset($data['qty']) ? (array) $data['qty'] : [];
        $prices = isset($data['net_unit_price']) ? (array) $data['net_unit_price'] : [];
        $lines = [];
        foreach ($ids as $i => $id) {
            $lines[] = [
                (string) $id,
                (string) (isset($qtys[$i]) ? $qtys[$i] : ''),
                (string) (isset($prices[$i]) ? $prices[$i] : ''),
            ];
        }

        return hash('sha256', json_encode([
            'customer_id' => (string) (isset($data['customer_id']) ? $data['customer_id'] : ''),
            'warehouse_id' => (string) (isset($data['warehouse_id']) ? $data['warehouse_id'] : ''),
            'paid_by_id' => (string) (isset($data['paid_by_id']) ? $data['paid_by_id'] : ''),
            'grand_total' => (string) (isset($data['grand_total']) ? $data['grand_total'] : ''),
            'paid_amount' => (string) (isset($data['paid_amount']) ? $data['paid_amount'] : ''),
            'service_type' => (string) (isset($data['service_type']) ? $data['service_type'] : ''),
            'restaurant_table_id' => (string) (isset($data['restaurant_table_id']) ? $data['restaurant_table_id'] : ''),
            'lines' => $lines,
        ]));
    }

    public function hashPublic(array $input)
    {
        $items = isset($input['items']) ? $input['items'] : [];
        $lines = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $lines[] = [
                (string) (isset($item['product_id']) ? $item['product_id'] : ''),
                (string) (isset($item['qty']) ? $item['qty'] : ''),
            ];
        }

        return hash('sha256', json_encode([
            'phone' => (string) (isset($input['phone']) ? $input['phone'] : ''),
            'service_type' => (string) (isset($input['service_type']) ? $input['service_type'] : ''),
            'lines' => $lines,
        ]));
    }

    /**
     * Opens the POS write transaction and claims the checkout key.
     * A response means the caller must return it and write nothing.
     *
     * @return array{response:mixed,submission:?OrderSubmission}
     */
    public function open(Request $request, array $data)
    {
        self::$transactionFloor = DB::transactionLevel();
        if (! Schema::hasTable('order_submissions')) {
            DB::beginTransaction();

            return ['response' => null, 'submission' => null];
        }

        $key = $this->keyFrom($request);
        $hash = $this->hashPos($data);
        $existing = $this->find($key);
        if ($existing && $existing->status === 'committed' && $existing->sale_id
            && hash_equals((string) $existing->payload_hash, (string) $hash)) {
            self::$transactionFloor = null;

            return ['response' => $this->replay($request, $existing, $hash), 'submission' => null];
        }
        if ($existing && $existing->status !== 'committed') {
            $updatedAt = $existing->updated_at ? strtotime((string) $existing->updated_at) : 0;
            if ($updatedAt && $updatedAt >= time() - 90) {
                self::$transactionFloor = null;

                return ['response' => $this->pendingResponse($request), 'submission' => null];
            }
        }
        if ($existing && $existing->status === 'committed') {
            $key = 'pos-'.bin2hex(random_bytes(16));
            session(['pos.checkout.'.(int) Auth::id() => $key]);
            $existing = null;
        }

        DB::beginTransaction();
        try {
            if ($existing) {
                $row = $existing;
                $row->payload_hash = $hash;
                $row->status = 'pending';
                $row->sale_id = null;
            } else {
                $row = new OrderSubmission();
                $row->cloud_tenant_id = $this->tenantId();
                $row->idempotency_key = $key;
                $row->payload_hash = $hash;
                $row->status = 'pending';
            }
            $row->user_id = Auth::id();
            $row->save();
        } catch (QueryException $e) {
            $this->abort();
            $existing = $this->find($key);
            if ($existing) {
                return ['response' => $this->replay($request, $existing, $hash), 'submission' => null];
            }
            throw $e;
        }

        return ['response' => null, 'submission' => $row];
    }

    public function commit($submission, Sale $sale)
    {
        try {
            if ($submission instanceof OrderSubmission) {
                $submission->sale_id = $sale->id;
                $submission->status = 'committed';
                $submission->save();
            }
        } catch (\Throwable $e) {
            \Log::warning('POS submission row was not marked committed: '.$e->getMessage());
        }
        $this->releaseCommit();
        session()->forget('pos.checkout.'.(int) Auth::id());
    }

    public function abort()
    {
        while (self::$transactionFloor !== null && DB::transactionLevel() > self::$transactionFloor) {
            DB::rollBack();
        }
        self::$transactionFloor = null;
    }

    public function find($key)
    {
        if (! $this->validKey($key) || ! Schema::hasTable('order_submissions')) {
            return null;
        }

        return OrderSubmission::where('cloud_tenant_id', $this->tenantId())
            ->where('idempotency_key', $key)
            ->first();
    }

    public function replay(Request $request, OrderSubmission $existing, $hash)
    {
        if (! hash_equals((string) $existing->payload_hash, (string) $hash)) {
            return $this->conflictResponse($request);
        }
        if ($existing->status !== 'committed' || ! $existing->sale_id) {
            return $this->pendingResponse($request);
        }
        $sale = Sale::find($existing->sale_id);
        if (! $sale) {
            return $this->pendingResponse($request);
        }

        return $this->confirmedResponse($request, $sale, true);
    }

    public function confirmation(Sale $sale, $replay = false)
    {
        $order = null;
        if (Schema::hasTable('restaurant_orders')) {
            $order = RestaurantOrder::where('sale_id', $sale->id)->first();
        }
        $payment = (int) $sale->payment_status;
        $labels = [1 => 'unpaid', 2 => 'due', 3 => 'partial', 4 => 'paid'];

        return [
            'status' => 'confirmed',
            'replay' => (bool) $replay,
            'sale_id' => (int) $sale->id,
            'reference' => (string) $sale->reference_no,
            'payment_status' => $payment,
            'payment_state' => isset($labels[$payment]) ? $labels[$payment] : 'unpaid',
            'kitchen_routed' => $order ? true : false,
            'actions' => [
                'invoice' => url('sales/gen_invoice/'.$sale->id),
                'print' => url('sales/gen_invoice/'.$sale->id),
            ],
        ];
    }

    public function confirmedResponse(Request $request, Sale $sale, $replay = false)
    {
        $body = $this->confirmation($sale, $replay);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($body);
        }

        return redirect()->route('sale.pos')
            ->with('message', $replay ? 'This order was already placed.' : 'Order sent.')
            ->with('pos_confirmed', 1);
    }

    public function pendingResponse(Request $request)
    {
        $body = [
            'status' => 'pending',
            'message' => 'This checkout is still being saved. Keep the cart and check it again.',
        ];
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($body, 202);
        }

        return back()->with('not_permitted', $body['message']);
    }

    public function conflictResponse(Request $request)
    {
        $body = [
            'status' => 'failed',
            'message' => 'This checkout was already used for a different order. Start a new checkout to change it.',
        ];
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($body, 409);
        }

        return back()->with('not_permitted', $body['message']);
    }

    public function duplicateKey(QueryException $e)
    {
        $message = $e->getMessage();

        return (string) $e->getCode() === '23000'
            || strpos($message, 'UNIQUE') !== false
            || strpos($message, 'Duplicate') !== false;
    }

    public function replaySale($key, $hash)
    {
        $existing = $this->find($key);
        if (! $existing || ! $existing->sale_id) {
            return null;
        }
        if (! hash_equals((string) $existing->payload_hash, (string) $hash)) {
            throw new CheckoutConflictException('This checkout was already used for a different order.');
        }

        return Sale::find($existing->sale_id);
    }

    protected function releaseCommit()
    {
        while (self::$transactionFloor !== null && DB::transactionLevel() > self::$transactionFloor) {
            DB::commit();
        }
        self::$transactionFloor = null;
    }
}
