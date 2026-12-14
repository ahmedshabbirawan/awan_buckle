<?php

namespace Tests\Feature;

use App\Http\Controllers\Sale\Report\DailySalesReportController;
use App\Models\Customer;
use App\Models\LedgerTransaction;
use App\Models\Product;
use App\Models\ProductAvailable;
use App\Models\SaleCart;
use App\Models\SaleOrder;
use App\Models\SaleOrderItem;
use App\Models\Shop;
use App\Models\User;
use App\Services\CustomerProductSalesReportService;
use App\Services\LedgerService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PosOrderDateAndTotalQtyTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;
    protected Shop $shop;
    protected Customer $customer;
    protected Product $productA;
    protected Product $productB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shop = Shop::first() ?? Shop::create([
            'name' => 'Test Shop',
            'code' => 'TS-' . uniqid(),
            'status' => 1,
        ]);

        $this->user = User::first() ?? User::factory()->create([
            'shop_id' => $this->shop->id,
        ]);

        if (!$this->user->shop_id) {
            $this->user->shop_id = $this->shop->id;
            $this->user->save();
        }

        $this->customer = Customer::create([
            'name' => 'Test POS Customer ' . uniqid(),
            'mobile' => '03009876543',
            'status' => 1,
        ]);

        $this->productA = Product::create([
            'name' => 'Test Product A ' . uniqid(),
            'code' => 'TPA-' . uniqid(),
            'cost_price' => 50,
            'price' => 100,
            'status' => 1,
        ]);

        $this->productB = Product::create([
            'name' => 'Test Product B ' . uniqid(),
            'code' => 'TPB-' . uniqid(),
            'cost_price' => 120,
            'price' => 200,
            'status' => 1,
        ]);

        ProductAvailable::create([
            'product_id' => $this->productA->id,
            'shop_id' => $this->user->shop_id,
            'qty' => 100,
        ]);

        ProductAvailable::create([
            'product_id' => $this->productB->id,
            'shop_id' => $this->user->shop_id,
            'qty' => 100,
        ]);
    }

    public function test_no_order_date_column_was_added_to_sale_orders()
    {
        $this->assertFalse(Schema::hasColumn('sale_orders', 'order_date'));
        $this->assertFalse(Schema::hasColumn('sale_carts', 'order_date'));
    }

    public function test_pos_screen_displays_order_date_and_total_quantity_row()
    {
        $this->actingAs($this->user);

        $saleKey = time();
        $response = $this->get(route('sale.board.create', ['sale_key' => $saleKey]));

        $response->assertStatus(200);
        $response->assertSee('id="order_date"', false);
        $response->assertSee('value="' . date('Y-m-d') . '"', false);

        $html = $response->getContent();
        $totalItemPos = strpos($html, 'id="total_item"');
        $totalQtyPos = strpos($html, 'id="total_qty"');
        $subTotalPos = strpos($html, 'id="sub_total"');

        $this->assertNotFalse($totalItemPos);
        $this->assertNotFalse($totalQtyPos);
        $this->assertNotFalse($subTotalPos);
        $this->assertGreaterThan($totalItemPos, $totalQtyPos);
        $this->assertLessThan($subTotalPos, $totalQtyPos);
    }

    public function test_cart_endpoints_return_total_quantity_sum_of_all_products()
    {
        $this->actingAs($this->user);

        $saleKey = time() + 11;

        SaleCart::create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'orignal_price' => 100,
            'offer_price' => 100,
            'discount' => 0,
            'final_price' => 100,
            'qty' => 3,
            'sale_key' => $saleKey,
            'shop_id' => $this->user->shop_id,
        ]);

        SaleCart::create([
            'product_id' => $this->productB->id,
            'product_name' => $this->productB->name,
            'orignal_price' => 200,
            'offer_price' => 200,
            'discount' => 0,
            'final_price' => 200,
            'qty' => 5,
            'sale_key' => $saleKey,
            'shop_id' => $this->user->shop_id,
        ]);

        $billRes = $this->getJson(route('sale.cart.get_bill_total_amounts', ['sale_key' => $saleKey]));
        $billRes->assertStatus(200);
        $billRes->assertJson([
            'recordsTotal' => 2,
            'totalQty' => 8,
            'subTotal' => 1300,
            'billAmount' => 1300,
        ]);

        $dtRes = $this->getJson(route('sale.cart.index', [
            'for' => 'datatable',
            'sale_key' => $saleKey,
        ]), ['X-Requested-With' => 'XMLHttpRequest']);
        $dtRes->assertStatus(200);
        $dtRes->assertJson([
            'recordsTotal' => 2,
            'totalQty' => 8,
        ]);
    }

    public function test_custom_order_date_is_saved_and_used_across_system()
    {
        $this->actingAs($this->user);

        $saleKey = time() + 22;
        $customDate = '2026-10-15';

        SaleCart::create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'orignal_price' => 100,
            'offer_price' => 100,
            'discount' => 0,
            'final_price' => 100,
            'qty' => 4,
            'sale_key' => $saleKey,
            'shop_id' => $this->user->shop_id,
            'customer_id' => $this->customer->id,
        ]);

        $response = $this->postJson(route('sale.cart.place_order'), [
            'sale_key' => $saleKey,
            'customer_id' => $this->customer->id,
            'order_date' => $customDate,
            'payment_method' => 'credit',
            'paid_amount' => 0,
            'due_amount' => 400,
            'cash_received' => 0,
            'cash_returned' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => true]);

        $orderId = $response->json('data.id');
        $order = SaleOrder::findOrFail($orderId);

        $this->assertEquals($customDate, $order->created_at->toDateString());

        $orderItem = SaleOrderItem::where('order_id', $order->id)->firstOrFail();
        $this->assertEquals($customDate, $orderItem->created_at->toDateString());

        $ledgerTx = LedgerTransaction::where('reference_type', LedgerTransaction::REF_SALE)
            ->where('reference_id', $order->id)
            ->firstOrFail();
        $this->assertEquals($customDate, Carbon::parse($ledgerTx->transaction_date)->toDateString());

        // Customer statement uses the custom order date
        $ledgerService = app(LedgerService::class);
        $statement = $ledgerService->getCustomerStatement($this->customer, $customDate, $customDate);
        $saleRow = collect($statement['rows'])->where('reference_id', $order->id)->first();
        $this->assertNotNull($saleRow);
        $this->assertEquals($customDate, $saleRow['raw_date']);
        $this->assertEquals('15-10-2026', $saleRow['date']);

        // Customer product sales report uses the custom order date
        $reportService = app(CustomerProductSalesReportService::class);
        $report = $reportService->generateReport($this->customer, $customDate, $customDate);
        $productRow = collect($report['rows'])->where('order_id', (string) $order->id)->first();
        $this->assertNotNull($productRow);
        $this->assertEquals('15/10/2026', $productRow['date']);

        // Daily sales report details uses the custom order date
        $dailyController = new DailySalesReportController();
        $dailyReq = Request::create('/report/sale/daily-summary/details', 'GET', [
            'date' => $customDate,
            'shop_ids' => (string) $this->user->shop_id,
        ]);
        $dailyRes = $dailyController->details($dailyReq)->getData(true);
        $this->assertTrue($dailyRes['status']);
        $matchedOrder = collect($dailyRes['orders'])->where('id', $order->id)->first();
        $this->assertNotNull($matchedOrder);

        // Order detail print view shows the custom order date
        $detailRes = $this->get(route('sale.order.detail', ['id' => $order->id, 'view' => 'print']));
        $detailRes->assertStatus(200);
        $detailRes->assertSee('15-10-2026');
    }

    public function test_omitted_order_date_defaults_to_current_date()
    {
        $this->actingAs($this->user);

        $saleKey = time() + 44;
        SaleCart::create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'orignal_price' => 100,
            'offer_price' => 100,
            'discount' => 0,
            'final_price' => 100,
            'qty' => 2,
            'sale_key' => $saleKey,
            'shop_id' => $this->user->shop_id,
        ]);

        $response = $this->postJson(route('sale.cart.place_order'), [
            'sale_key' => $saleKey,
            'payment_method' => 'cash',
            'paid_amount' => 200,
            'due_amount' => 0,
            'cash_received' => 200,
            'cash_returned' => 0,
        ]);

        $response->assertStatus(200);
        $orderId = $response->json('data.id');
        $order = SaleOrder::findOrFail($orderId);
        $today = Carbon::now()->toDateString();

        $this->assertEquals($today, $order->created_at->toDateString());

        $ledgerTx = LedgerTransaction::where('reference_type', LedgerTransaction::REF_SALE)
            ->where('reference_id', $order->id)
            ->firstOrFail();
        $this->assertEquals($today, Carbon::parse($ledgerTx->transaction_date)->toDateString());
    }

    public function test_invalid_order_date_is_rejected()
    {
        $this->actingAs($this->user);

        $saleKey = time() + 33;
        SaleCart::create([
            'product_id' => $this->productA->id,
            'product_name' => $this->productA->name,
            'orignal_price' => 100,
            'offer_price' => 100,
            'discount' => 0,
            'final_price' => 100,
            'qty' => 1,
            'sale_key' => $saleKey,
            'shop_id' => $this->user->shop_id,
        ]);

        $response = $this->postJson(route('sale.cart.place_order'), [
            'sale_key' => $saleKey,
            'order_date' => 'not-a-valid-date',
            'payment_method' => 'cash',
        ]);

        $response->assertStatus(406);
        $response->assertJson(['status' => false]);
    }
}
