@extends('Layout.master')

@section('title')
Order Detail
@endsection

@section('content')

<div class="row ">
    <div class="col-12 col-lg-12" style="margin-top:20px;">
        <div class="card radius-10 border-top border-0 border-4 border-danger">
        <div class="card-body">

		<div class="page-content">
	<div id="return_tab" class="tab-pane in ">
	<div class="invoice-box">
			<table cellpadding="0" cellspacing="0" class="table table-striped table-bordered table-hover">
				<tr class="top">
					<td colspan="5">
						<table>

							<tr>
								<td colspan="4" style="padding-bottom:2px; text-align:center; " > <h1 style="padding: 0px; margin : 0px;">{{ setting('business_name', config('app.name')) }}</h1> </td>
							</tr>

							<tr>
								<td colspan="6" style="padding-bottom:2px; text-align:center;" >
									<span>{{ setting('business_address', config('app.address')) }}</span>
									<br/>
									<b> {{ setting('business_phone', config('app.phone')) }}</b> 
								</td>
							</tr>

							<tr>
								<td style="padding-bottom:2px; font-size:12px; width:35%" >Bill No : <b>{{ $order->id }} </b> </td> 
								<td colspan="3" style="text-align: right; padding-bottom:2px; font-size:12px;  width:80%" >Date: <b>{{ $order->created_at->format('d-m-Y / h:i a') }} </b> </td>
							</tr>

							<tr>
								<td colspan="4" style="padding-bottom: 2px; font-size:12px; height:12px;" >Customer : <b> <?php if($customer){ ?>
									{{ $customer->name }} / {{ $customer->mobile }}
								<?php }else{ ?>
									Walking Customer
								<?php } ?> </b> </td>
								</tr>
								<tr>
								<td  colspan="4" style="text-align: left; padding-bottom:2px;  font-size:12px; height:12px;" >Manager : @if($manager)
									 <b>{{ $manager->name }} </b>
									@endif</td>
								
							</tr>

						</table>
					</td>
				</tr>


			

                <tr>


                <td colspan="5" >



                <table class="table table-striped table-bordered table-hover">
                    
                    <tr class="heading item">
                        <td width="35%"><strong>Item / Product</strong></td>
                        <td width="15%" style="text-align: right;"><strong>Original Buy Price</strong></td>
                        <td width="15%" style="text-align: right;"><strong>Return Unit Price</strong></td>
                        <td width="15%" style="text-align: center;"><strong>Return Qty</strong></td>
                        <td width="20%" style="text-align: right;"><strong>Total Amount</strong></td>
                    </tr>
    
                    <?php foreach($orderItem as $item): ?>
    
                    <tr class="item">
                        <td>
                            <strong>{{ optional($item->product)->name ?: "Product #{$item->product_id}" }}</strong>
                            @if(optional($item->product)->code)
                                <div style="font-size: 11px; color: #888;">Code: {{ $item->product->code }}</div>
                            @endif
                        </td>
                        <td style="text-align: right; color: #555;">
                            Rs. {{ number_format($item->offer_price > 0 ? $item->offer_price : $item->price, 2) }}
                        </td>
                        <td style="text-align: right; font-weight: bold; color: #2e8965;">
                            Rs. {{ number_format($item->price, 2) }}
                        </td>
                        <td style="text-align: center; font-weight: bold;">{{ $item->qty }}</td>
                        <td style="text-align: right; font-weight: bold; color: #c9302c;">
                            Rs. {{ number_format($item->price * $item->qty, 2) }}
                        </td>
                    </tr>
                    <?php endforeach; ?>

					<tr class="total">
                        <td colspan="4" style="text-align: right;"> <b>Total Return Credit Amount :</b> </td>
                        <td style="text-align: right; color: #c9302c; font-size: 15px;"> <b>Rs. {{ number_format($order->total_price ?: $order->total_amount, 2) }} </b> </td>
                    </tr>

					@if(!empty($order->description))
					<tr class="total">
                        <td colspan="5" style="text-align: left; background-color: #fafafa; font-size: 12px;">
							<strong>Return Reason / Remarks:</strong> {{ $order->description }}
						</td>
                    </tr>
					@endif

                    </table>

					


                    </table>
                </td>
                </tr>
                <tr> <td colspan="5" style="text-align:center; font-size: 10px;" > Develop By TechBite @ 03134222632 </td> </tr>	
			</table>
		</div>

	</div>

</div>

		</div>
		
		</div>
	</div>
</div>

	
@endsection
@section('script')

@endsection