<?php

namespace App\Http\Controllers\Sale;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Yajra\DataTables\DataTables;
use App\Models\Customer;
use App\Models\User;
use App\Models\SaleReturn;
use App\Models\Shop;
use App\Models\SaleReturnItem;

use Illuminate\Support\Facades\Validator;

class SaleReturnController extends Controller{

        function index(Request $request){
            if($request->ajax()){
                $items = SaleReturn::with(['customer', 'order', 'items'])->orderBy('id', 'desc')->get();
                return Datatables::of($items)
                ->addColumn('title', function ($row) {
                    $orderId = $row->order_id;
                    $key = optional($row->order)->sale_key ?: ($orderId ? "Order #{$orderId}" : "SR-{$row->id}");
                    return '<a href="'.($orderId ? route('sale.order.detail', $orderId) : 'javascript:void(0);').'" target="_blank">'.$key.'</a>';
                })->addColumn('order_time', function ($row) {
                    return $row->created_at ? $row->created_at->format('h:i a / d-m-Y') : '-';
                })->addColumn('description', function ($row) {
                    return $row->description ?: '-';
                })->addColumn('customer_name', function ($row) {
                    if($row->customer_id == 0){
                        return 'Walking Customer';
                    }else{
                        return optional($row->customer)->name ?: "Customer #{$row->customer_id}";
                    }
                })->addColumn('item_count', function ($row) {
                    return $row->item_count ?: ($row->items ? $row->items->sum('qty') : 0);
                })->addColumn('total_amount', function ($row) {
                    $amt = $row->total_amount ?: ($row->total_price ?: 0);
                    return '<span style="font-weight: bold; color: #c9302c;">Rs. ' . number_format($amt, 2) . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $action = '<div class="hidden-sm hidden-xs btn-group">';
                    $action .= '<a href="'.route('sale.sale_return.detail',$row->id).'" class="btn btn-xs btn-success" data-toggle="tooltip" title="Detail"><i class="ace-icon fa fa-eye bigger-120"></i></a>';
                    $action .= '</div>';
                    return $action;
                })->rawColumns(['title', 'total_amount', 'action'])
                ->make(true);
            }else{
                return view('order.sale_return_lists');
            }     
        }

        function detail($orderID,Request $request){

            $viewType   = $request->get('view');
            $saleReturn      = SaleReturn::findOrFail($orderID);
            $orderItem  = SaleReturnItem::with('product')->where('sale_return_id',$saleReturn->id)->get();
            $customer   = Customer::find($saleReturn->customer_id);
            $shop       = Shop::find($saleReturn->shop_id);
            $manager    = User::find($saleReturn->created_by);
            $view       = 'sale.sale_return_detail';

            $data = [
                'viewType'          => $viewType,
                'order'        => $saleReturn,
                'orderItem'    => $orderItem,
                'shop'              => $shop,
                'customer'          => $customer,
                'manager'           => $manager
            ];
            // if($viewType == 'print'){
            //     $data['hideInfo'] = false; 
            //     $view = 'sale.sale_return_detail';
            // }
            return view($view,$data);
        }



    }
