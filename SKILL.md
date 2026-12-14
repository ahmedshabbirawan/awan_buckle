# Project Knowledge & Engineering Reference (`awan_buckle`)

This document preserves analyzed system architecture, POS order workflows, database structure, reporting/ledger dependencies, and implementation gotchas for future development in `awan_buckle`.

> **Related Documentation:**
> - [POS_ENGINEERING_GUIDE.md](POS_ENGINEERING_GUIDE.md) — Core retail constraints (Zero Categories/Variants in UI), invoice immutability, `InventoryService::mutateStock()` with `lockForUpdate()`, and `StockAudit` rules.
> - [agents/skills/ledger-inventory/SKILL.md](agents/skills/ledger-inventory/SKILL.md) — Double-entry accounting rules (`Debit == Credit`, `decimal(12,2)`, no guest credit sales).

---

## 1. Environment, Stack & Testing
- **Backend:** Laravel 8.x (`^7.3 | ^8.0`, PHP 8.3 compatible), MySQL/MariaDB, Eloquent ORM.
- **Packages:** Spatie `laravel-permission` (RBAC), `owen-it/laravel-auditing` (model audits), `yajra/laravel-datatables`, `barryvdh/laravel-dompdf`, `league/csv`.
- **Frontend:** Laravel Blade + Ace Admin theme (Bootstrap 3), jQuery, Yajra DataTables, Select2, Chosen, `daterangepicker`, `jQuery-Confirm`, `printThis.js`.
- **Timezone:** `config/app.php` defaults to `env('TIME_ZONE', 'Asia/Karachi')`.
- **Testing:**
  - Run tests with `php artisan test --filter=<ClassName>` or `php artisan test tests/Feature/<File>.php` (note: passing multiple file paths to `php artisan test` only executes the first file).
  - Feature tests use `Illuminate\Foundation\Testing\DatabaseTransactions` (`tests/Feature/CreditDebtTransactionTest.php`, `tests/Feature/PosOrderDateAndTotalQtyTest.php`).
  - Controller endpoints guarded by `$request->ajax()` (such as `SaleCartController::index()`) require header `X-Requested-With: XMLHttpRequest` in feature tests.

---

## 2. POS Order Creation Workflow

### Key Files & Routes (`routes/web.php` under `sale/` prefix, `sale.*`)
- **POS Board View:** `App\Http\Controllers\Sale\SaleBoardController::create($salekey = '')` (`sale.board.create`) &rarr; `resources/views/sale/create_order.blade.php`.
  - Auto-generates a numeric `$salekey = time()` if omitted.
  - Loads `$saleCartObj = SaleCart::where('sale_key', $salekey)->first()`.
- **Cart & Checkout Controller:** `App\Http\Controllers\Sale\SaleCartController`:
  - `GET sale/cart/get-cart-item` (`sale.cart.index`): DataTables endpoint (`for=datatable&sale_key=...`). Returns `totalPrice`, `billAmount`, `subTotal`, `totalDiscount`, `totalCommission`, `totalQty`, and `recordsTotal`.
  - `GET sale/cart/get-bill-total-amount` (`sale.cart.get_bill_total_amounts`): Returns `{ totalPrice, billAmount, subTotal, totalDiscount, totalCommission, totalQty, recordsTotal }`.
  - `POST sale/cart/add-to-cart` (`sale.cart.add`): Supports `action = 'add'` or `'update'`. Validates requested `qty` against `ProductAvailable` for `auth()->user()->shop_id`.
  - `POST sale/cart/delete-cart-item` (`sale.cart.delete_cart_item`)
  - `POST sale/cart/attach_customer_with_cart` (`sale.cart.attach_customer_with_cart`)
  - `POST sale/cart/attach_shipping_with_cart` (`sale.cart.attach_shipping_with_cart`)
  - `POST sale/cart/apply_dicount_on_single_product` (`sale.cart.apply_dicount_single`)
  - `POST sale/cart/apply_commission_on_single_product` (`sale.cart.apply_commission_single`)
  - `POST sale/cart/apply_all_commissions` (`sale.cart.apply_all_commissions`)
  - `POST sale/cart/update_price_on_single_product` (`sale.cart.update_product_price`)
  - `POST sale/cart/place_order` (`sale.cart.place_order` &rarr; `finalPlaceOrder`)

### POS UI Layout & Sync Behavior (`resources/views/sale/create_order.blade.php`)
- **Top Left Widget (`Sale Board / POS`, `#customer_form`):**
  - `#customer_select2` (Select2 AJAX + quick-create customer modal + live ledger balance badge).
  - `#vehicle_no` and `#bilty_no` (synced on blur via `saveShippingInfo()`).
- **Top Right Widget (`Sale Order`):**
  - `#product_select2` (Select2 AJAX search).
  - `#order_date` (`<input type="date">`, defaults to `date('Y-m-d')`).
- **Cart & Bill Section (`#order_form`):**
  - `#cart_table` (DataTable with inline `qty`, `offer_price`, `discount`, `commission_percentage` inputs).
  - Note: Inline quantity/price/discount edits call `calculateSingleProduct(productID)`, which calls `sale.cart.get_bill_total_amounts` to refresh totals without reloading the DataTable. Adding/deleting items or toggling commissions reloads `cartDataTable`.
  - Bill summary rows in `.card-footer`:
    1. **Total Item** (`#total_item`) &mdash; count of distinct cart rows (`recordsTotal`).
    2. **Total Quantity** (`#total_qty`) &mdash; sum of `qty` across all cart rows (`totalQty`).
    3. **Sub Total** (`#sub_total`), **Total Discount** (`#total_discount`), **Total Commission** (`#total_commission`), **Grand Total / BillAmount** (`#billAmount`), **Cash Received** (`#cash_received`), **Cash Return** (`#cash_returned`).
- **Checkout Modal (`#posCheckoutModal`):**
  - Payment methods: `cash`, `credit`, `split`, `bank_transfer`.
  - Guest checkouts (`!currentCustomer.id`) are blocked in UI and backend (HTTP 422) for `credit` and `split` payments.
  - `#modal_order_date`, `#modal_vehicle_no`, and `#modal_bilty_no` are two-way synced with `#order_date`, `#vehicle_no`, and `#bilty_no`.
  - `executeFinalCheckout()` constructs `FormData` from `#order_form` and explicitly appends `customer_id`, `payment_method`, `paid_amount`, `due_amount`, `cash_received`, `cash_returned`, `order_date`, `vehicle_no`/`vehicle_number`, and `bilty_no`/`bilty_number` (because `#customer_form` and `#order_date` sit outside `#order_form`).
  - On order success: closes modal, opens `sale.order.detail` (`?view=print`) in a new tab, and runs `resetPosBoard()` (rotates `sale_key`, resets `#order_date` & `#modal_order_date` to today, clears customer/transport/totals, and reloads DataTables without full page refresh).

### Pricing & Settlement Math
- `subTotal = sum(offer_price * qty)`
- `totalDiscount = sum(discount * qty)`
- `lineCommission = is_commission_applied ? round((offer_price * commission_percentage / 100) * qty, 2) : 0.00`
- `billAmount / totalPrice = round(subTotal - totalDiscount - totalCommission, 2)`
- Settlement distribution in `finalPlaceOrder()`:
  - `credit`: `paid = 0.00`, `due = totalPrice`, `payment_status = 'due'`
  - `split`: `paid = min($paidAmountReq, totalPrice)`, `due = round(totalPrice - paid, 2)`, `payment_status = ($due <= 0 ? 'paid' : ($paid <= 0 ? 'due' : 'partial'))`
  - `cash` / `bank_transfer`: `paid = totalPrice`, `due = 0.00`, `payment_status = 'paid'`

---

## 3. Existing Database Structure (Order & Ledger Tables)

> **Constraint:** Do not add redundant date columns when existing schema covers the requirement.

### `sale_carts` (`App\Models\SaleCart`)
- Staging cart table (no stock lock until checkout; also backs On-Hold carts by `sale_key`).
- Columns: `id`, `product_id`, `product_name`, `item_id`, `sale_key`, `qty`, `customer_id`, `shop_id`, `vehicle_no`, `bilty_no`, `orignal_price`, `offer_price`, `discount`, `commission_percentage`, `commission_amount`, `is_commission_applied`, `final_price`, `status`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `created_at`, `updated_at`.
- Model accessors/mutators map `vehicle_number` &harr; `vehicle_no` and `bilty_number` &harr; `bilty_no`.

### `sale_orders` (`App\Models\SaleOrder`)
- Columns: `id`, `customer_id`, `sale_key`, `shop_id`, `item_count`, `total_offer_price`, `total_discount`, `total_commission`, `total_price`, `total_amount`, `paid_amount`, `due_amount`, `payment_status`, `payment_method`, `vehicle_no`, `bilty_no`, `cash_received`, `cash_returned`, `status`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `created_at`, `updated_at`.
- **Canonical Order Date:** There is **no** `order_date` column on `sale_orders`. **`sale_orders.created_at` is treated as the actual order date/time throughout the entire system.**
- Note: `item_count` stores `count($cartItems)` (number of distinct line items), not total unit quantity. `total_price` is stored as integer cast while `total_amount` is `decimal(12, 2)`.

### `sale_order_items` (`App\Models\SaleOrderItem`)
- Columns: `id`, `order_id`, `product_id`, `item_id`, `sale_key`, `sale_id`, `customer_id`, `qty`, `offer_price`, `discount`, `commission_percentage`, `commission_amount`, `is_commission_applied`, `cost_price`, `price`, `status`, `created_by`, `updated_by`, `deleted_by`, `deleted_at`, `created_at`, `updated_at`.
- `sale_order_items.created_at` is queried directly by product stock/sales reports (`ProductStockController::product()`), so it must be saved with the same timestamp as `sale_orders.created_at`.

### `ledger_transactions`, `ledger_entries`, `accounts`, `payments`
- `accounts`: Internal accounts (`CASH`, `BANK`, `SALES_REVENUE`, `COGS`, `INVENTORY`, `MANUAL_ADJUSTMENT`) and party accounts (`AR_{customer_id}` Asset, `AP_{supplier_id}` Liability).
- `ledger_transactions`: `transaction_date`, `reference_type` (`Sale`, `SaleReturn`, `Purchase`, `Payment`, `Receipt`, `Adjustment`, `CustomerCredit`, `SupplierDebt`), `reference_id`, `description`, `metadata` (JSON), `shop_id`, `created_by`.
- `ledger_entries`: `ledger_transaction_id`, `account_id`, `debit`, `credit`.

### `product_available` & `stock_audits`
- All stock mutations go through `ProductAvailable::manageStockByShopAndProductId()` &rarr; `App\Services\InventoryService::mutateStock()` inside a DB transaction using `lockForUpdate()`, writing an immutable `StockAudit` record.

---

## 4. Order Date Persistence & System-Wide Date Dependencies

### How Order Date Is Saved (`SaleCartController::finalPlaceOrder` & `LedgerService::recordSaleLedger`)
1. `SaleCartController::finalPlaceOrder()` validates `'order_date' => 'nullable|date'`.
2. When `order_date` is provided, it combines `$parsedDate->toDateString()` with the current `H:i:s` (falling back from `00:00:00` to `00:00:01`); when omitted, it defaults to `Carbon::now()`.
3. Both `SaleOrder` and every `SaleOrderItem` are saved with `created_at` and `updated_at` explicitly assigned to `$orderTimestamp` (note: `created_at` is not in `$fillable`, so it is set on the model instance before `save()`).
4. `LedgerService::recordSaleLedger($saleOrder, $params)` sets `'transaction_date'` from `$params['transaction_date'] ?? ($sale->created_at ? Carbon::parse($sale->created_at)->toDateString() : now()->toDateString())`.

### Why `00:00:01` Time Matters (Critical Gotcha)
Several existing reports build inclusive start-of-day bounds using `' 00:00:01'` instead of `' 00:00:00'`:
- `app/Http/Controllers/Sale/Report/SaleReportController.php`: `Carbon::createFromFormat('d/m/Y H:i:s', trim($dateString[0]) . ' 00:00:01')`
- `app/Http/Controllers/Web/Dashboard/DashboardController.php`: `$lastDayDateTime = $lastDay . ' 00:00:01'`
- `app/Http/Controllers/Report/ProductStockController.php`: `Carbon::createFromFormat('d/m/Y H:i:s', trim($dateString[0]) . ' 00:00:01')`

Storing `created_at` with current time (and never `00:00:00`) guarantees custom-dated orders are never excluded by `whereBetween('created_at', [... 00:00:01, ... 23:59:59])`.

### Every Place Reading `SaleOrder` / `SaleOrderItem` / Ledger Dates
- **Order List:** `SaleOrderController::index()` &rarr; `$row->created_at->format('h:i / d-m-Y')`.
- **Order Detail & Print Invoice:** `resources/views/order/order_detail_table.blade.php` &rarr; `$order->created_at->format('d-m-Y / h:i a')`.
- **Order Edit Page:** `resources/views/order/edit.blade.php` &rarr; `$order->created_at->format('d-m-Y h:i A')` (`SaleOrderController::update()` currently updates `vehicle_no` / `bilty_no` only).
- **Daily Sales Summary & Details:** `DailySalesReportController::data()` & `details()` &rarr; `whereBetween('created_at', ...)`, `DATE(created_at)`, `whereDate('created_at', ...)`.
- **All Sales Report:** `SaleReportController::all()` &rarr; `whereBetween('created_at', ...)`, `$row->created_at->format('h:i / d-m-Y')`.
- **Dashboard Stats:** `DashboardController::getDaysWiseReportByDay()` &rarr; `SaleOrder::whereBetween('created_at', ...)`.
- **Customer Statement:** `LedgerService::getCustomerStatement()` &rarr; `SaleOrder::whereDate('created_at', ...)`, `$s->created_at`.
- **GL Account Statement:** `LedgerService::getAccountStatement()` &rarr; `LedgerTransaction::transaction_date`.
- **Customer Product Sales Report:** `CustomerProductSalesReportService::generateReport()` &rarr; `SaleOrder::whereDate('created_at', ...)`, `$order->created_at`.
- **Product Stock / Sales Report:** `ProductStockController::product()` & `saleOrder()` &rarr; `SaleOrderItem` `whereBetween('created_at', ...)`, `SaleOrder->created_at`.

---

## 5. UI & Form Gotchas
- **Date Inputs:** Prefer native `<input type="date" class="form-control">` (`YYYY-MM-DD`), as used in `resources/views/sale/create_order.blade.php` and `resources/views/Customer/detail.blade.php`. Avoid relying on the global `.input_date` initializer in `resources/views/Layout/master.blade.php` (it binds via deprecated `$(document).on("ready", ...)` and blocks keyboard entry via `onkeydown="return false"`).
- **Vehicle & Bilty Dual Naming:** Controllers (`SaleCartController::finalPlaceOrder`, `SaleCartController::attachShippingWithCart`, `SaleOrderController::update`) accept both `vehicle_no`/`vehicle_number` and `bilty_no`/`bilty_number` and persist to `vehicle_no` / `bilty_no`.
