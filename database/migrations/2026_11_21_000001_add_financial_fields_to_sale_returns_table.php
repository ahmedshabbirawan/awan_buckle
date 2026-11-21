<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFinancialFieldsToSaleReturnsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sale_return', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_return', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->default(0.00)->after('item_count');
            }
            if (!Schema::hasColumn('sale_return', 'total_price')) {
                $table->decimal('total_price', 12, 2)->default(0.00)->after('total_amount');
            }
            if (!Schema::hasColumn('sale_return', 'total_offer_price')) {
                $table->decimal('total_offer_price', 12, 2)->default(0.00)->after('total_price');
            }
            if (!Schema::hasColumn('sale_return', 'total_discount')) {
                $table->decimal('total_discount', 12, 2)->default(0.00)->after('total_offer_price');
            }
        });

        Schema::table('sale_return_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_return_items', 'sale_order_item_id')) {
                $table->unsignedBigInteger('sale_order_item_id')->nullable()->after('product_id');
            }
            if (!Schema::hasColumn('sale_return_items', 'price')) {
                $table->decimal('price', 12, 2)->default(0.00)->after('qty');
            }
            if (!Schema::hasColumn('sale_return_items', 'offer_price')) {
                $table->decimal('offer_price', 12, 2)->default(0.00)->after('price');
            }
            if (!Schema::hasColumn('sale_return_items', 'discount')) {
                $table->decimal('discount', 12, 2)->default(0.00)->after('offer_price');
            }
            if (!Schema::hasColumn('sale_return_items', 'cost_price')) {
                $table->decimal('cost_price', 12, 2)->default(0.00)->after('discount');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('sale_return', function (Blueprint $table) {
            $table->dropColumn(['total_amount', 'total_price', 'total_offer_price', 'total_discount']);
        });

        Schema::table('sale_return_items', function (Blueprint $table) {
            $table->dropColumn(['sale_order_item_id', 'price', 'offer_price', 'discount', 'cost_price']);
        });
    }
}
