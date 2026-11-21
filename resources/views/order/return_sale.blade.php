@extends('Layout.master')

@section('title')
Order Detail
@endsection

@section('content')
<style>.heading-item td{font-weight: bold;} </style>
<div class="page-content">


						<div class="page-header">
							<h1>
								Sale Return
							</h1>
						</div><!-- /.page-header -->

						<div class="row">
							<div class="col-xs-12">
								<!-- PAGE CONTENT BEGINS -->
								

							

								<div class="widget-box">
									<div class="widget-header widget-header-blue widget-header-flat">
										<h4 class="widget-title lighter">Bill No : <b>{{ $order->id }} </b></h4>

										<div class="widget-toolbar">
											<label>
											Date: <b>{{ $order->created_at->format('d-m-Y / h:i a') }} </b>
											</label>
										</div>
									</div>

									<div class="widget-header widget-header-blue widget-header-flat" style="padding:0px;">
									<table class="table table-striped table-hover no-margin-bottom no-border-top">
	<tr>
		<td>
			Customer : <b> <?php if($customer){ ?>
			{{ $customer->name }} / {{ $customer->mobile }}
			<?php }else{ ?>
			Walking Customer
			<?php } ?> </b> 
		</td>
		<td>
			Manager : @if($manager)
			<b>{{ $manager->name }} </b>
			@endif
		</td>
	</tr>
	@if(!empty($order->vehicle_no) || !empty($order->bilty_no))
	<tr>
		<td>
			Vehicle No : <b>{{ $order->vehicle_no ?: '-' }}</b>
		</td>
		<td>
			Bilty No : <b>{{ $order->bilty_no ?: '-' }}</b>
		</td>
	</tr>
	@endif
	</table>
	</div>
		<div class="widget-header widget-header-blue widget-header-flat" style="padding:0px;">
		<table class="table table-striped table-bordered table-hover no-margin-bottom no-border-top" style="text-align:center">
		<tr>
			<td><strong>Sub Total</strong></td>
			<td><strong>Discount</strong></td>
			<td><strong>Commission</strong></td>
			<td><strong>Total Billed</strong></td>
			<td><strong>Paid Amount</strong></td>
			<td><strong>Due Balance</strong></td>
		</tr>
		<tr>
			<td>Rs. {{ number_format($order->total_offer_price ?: $order->total_price, 2) }}</td>
			<td>Rs. {{ number_format($order->total_discount ?? 0, 2) }}</td>
			<td>Rs. {{ number_format($order->total_commission ?? 0, 2) }}</td>
			<td><strong>Rs. {{ number_format($order->total_amount ?: $order->total_price, 2) }}</strong></td>
			<td style="color: #2e8965; font-weight: bold;">Rs. {{ number_format($order->paid_amount ?? 0, 2) }}</td>
			<td style="color: #c9302c; font-weight: bold;">Rs. {{ number_format($order->due_amount ?? 0, 2) }}</td>
		</tr>
	</table>
									</div>
									<div class="widget-body">
										<div class="widget-main">
	<form method="post" id="return_form" action="{{  route('sale.order.sale_return_save')  }}" novalidate class="form-horizontal return_form">
		<input type="hidden" name="order_id" value="{{ $order->id }}" >

											<div id="fuelux-wizard-container" class="no-steps-container">
												<div>
												</div>
												<hr style="margin: 10px 0;">
												<div class="step-content pos-rel">
													<div class="step-pane active" data-step="1">
													<!------------------------		PRODUCT-ITEM	------------------------------>
													<table class="table table-striped table-hover no-margin-bottom table-bordered">
                    <thead>
                    <tr class="heading-item" style="background-color: #f7f9fa;">
                        <th width="28%">Product / Item</th>
                        <th width="14%" class="text-right">Actual Buy Price</th>
                        <th width="8%" class="text-center">Purchased</th>
                        <th width="10%" class="text-center">Already Returned</th>
                        <th width="8%" class="text-center">Available</th>
                        <th width="14%" class="text-right">Return Unit Price</th>
                        <th width="8%" class="text-center">Return Qty</th>
                        <th width="10%" class="text-right">Return Amount</th>
                    </tr>
					</thead>
<tbody>
                    @foreach($orderItem as $item)
                    @php
                        $buyPrice = $item->actual_buy_price ?? ((float)($item->price > 0 ? $item->price : max(0, (float)$item->offer_price - (float)$item->discount)));
                        $alreadyReturned = $item->already_returned ?? 0;
                        $maxReturnable = $item->max_returnable ?? max(0, $item->qty - $alreadyReturned);
                    @endphp
                    <tr class="item">
                        <td>
							<input type="hidden" name="order_item_id[]" value="{{ $item->id }}" class="item_ids item_input" >
							<input type="hidden" name="product_id[]" value="{{ $item->product_id }}" class="product_ids item_input" >
							<input type="hidden" name="actual_buy_price[]" value="{{ $buyPrice }}" class="actual_buy_price item_input" >
							<input type="hidden" name="item_qty[]" value="{{ $item->qty }}" class="item_qty item_input" >
							<input type="hidden" name="max_returnable_qty[]" value="{{ $maxReturnable }}" class="max_returnable_qty item_input" >
							
							<strong>{{ optional($item->product)->name ?: "Item #{$item->product_id}" }}</strong>
							@if(optional($item->product)->code)
								<div style="font-size: 11px; color: #888;">Code: {{ $item->product->code }}</div>
							@endif
						</td>
                        <td class="text-right" style="vertical-align: middle;">
							<span style="font-weight: bold; font-size: 13px; color: #2e8965;">Rs. {{ number_format($buyPrice, 2) }}</span>
							@if($item->discount > 0)
								<div style="font-size: 10px; color: #888;">(Offer: {{ number_format($item->offer_price, 2) }} - Disc: {{ number_format($item->discount, 2) }})</div>
							@endif
						</td>
                        <td class="text-center" style="vertical-align: middle; font-weight: bold;">{{ $item->qty }}</td>
                        <td class="text-center" style="vertical-align: middle;">
							@if($alreadyReturned > 0)
								<span class="badge badge-warning">{{ $alreadyReturned }}</span>
							@else
								<span class="text-muted">0</span>
							@endif
						</td>
                        <td class="text-center" style="vertical-align: middle;">
							<span class="badge {{ $maxReturnable > 0 ? 'badge-info' : 'badge-danger' }}">{{ $maxReturnable }}</span>
						</td>
						<td class="text-right" style="vertical-align: middle;">
							<div class="input-group" style="margin: 0 auto; max-width: 140px;">
								<span class="input-group-addon" style="padding: 3px 6px; font-size: 11px;">Rs.</span>
								<input type="number" step="0.01" min="0" name="return_price[]" value="{{ $buyPrice }}" oninput="calculateReturnItem();" onblur="calculateReturnItem();" class="return_price item_input form-control input-sm text-right" style="font-weight: bold; padding: 4px;" {{ $maxReturnable <= 0 ? 'readonly' : '' }}>
							</div>
						</td>
						<td class="text-center" style="vertical-align: middle;">
							<input type="number" min="0" max="{{ $maxReturnable }}" name="return_qty[]" value="0" oninput="calculateReturnItem();" onblur="calculateReturnItem();" class="retun_qty item_input form-control input-sm text-center" style="width: 70px; margin: 0 auto; font-weight: bold;" {{ $maxReturnable <= 0 ? 'readonly' : '' }}>
						</td>
                        <td class="text-right" style="vertical-align: middle;">
							<span style="font-weight: bold; font-size: 13px; color: #c9302c;">Rs. <span id="order_item_id_total_{{ $item->id }}" class="item_line_total">0.00</span></span>
						</td>
                    </tr>
                    @endforeach

					<tr class="total" style="background-color: #f7f9fa; font-weight: bold;">
                        <td colspan="5" class="text-right" style="vertical-align: middle;">
							<strong>Total Return Summary:</strong>
						</td>
                        <td class="text-right" style="vertical-align: middle;">
							<span>Total Items:</span>
						</td>
						<td class="text-center" style="vertical-align: middle;">
							<span id="total_return_qty" class="badge badge-primary" style="font-size: 13px;">0</span>
						</td>
                        <td class="text-right" style="vertical-align: middle;">
							<span style="font-size: 15px; color: #c9302c;">Rs. <span id="total_return_amount">0.00</span></span>
						</td>
                    </tr>
					</tbody>
                    </table>							
</div>
</div>
</div>
											<div class="row" style="margin-top: 15px;">
												<div class="col-xs-12">
													<label for="description" style="font-weight: bold;"><i class="fa fa-commenting-o"></i> Return Reason / Remarks:</label>
													<textarea name="description" id="description" class="form-control" rows="2" placeholder="Enter reason for customer return (optional)"></textarea>
												</div>
											</div>
											<hr>
											<div class="wizard-actions">
												<button class="btn btn-success btn-next" onclick="placeOrderConfirm();" type="button" data-last="Finish">
													Return Item Submit
													<i class="ace-icon fa fa-arrow-right icon-on-right"></i>
												</button>
											</div>
										</form>
										</div><!-- /.widget-main -->
									</div><!-- /.widget-body -->
								</div> <!-- /.widget-box -->


							</div><!-- /.col -->
						</div><!-- /.row -->
					</div>
@endsection
@section('script')
	<script>

		function calculateReturnItem(){
			var returnPrices 	= $('.return_price');
			var maxQtys 		= $('.max_returnable_qty');
			var returnQtys 		= $('.retun_qty');
			var isValid 		= true;
			var totalReturnAmt	= 0;
			var totalReturnQty	= 0;

			$('.item_ids').each(function(index, ele){
				var itemID = $(ele).val();
				var maxQty = parseInt(maxQtys.eq(index).val()) || 0;
				var retunQty = parseInt(returnQtys.eq(index).val()) || 0;
				var returnPrice = parseFloat(returnPrices.eq(index).val()) || 0;

				if(retunQty < 0){
					isValid = false;
					alert('Return quantity cannot be less than 0');
					return false;
				}
				if(retunQty > maxQty){
					isValid = false;
					alert('Return quantity (' + retunQty + ') cannot exceed available returnable quantity (' + maxQty + ')');
					return false;
				}
				if(returnPrice < 0){
					isValid = false;
					alert('Return unit price cannot be negative');
					return false;
				}

				var lineTotal = retunQty * returnPrice;
				totalReturnAmt += lineTotal;
				totalReturnQty += retunQty;

				$('#order_item_id_total_'+itemID).html(lineTotal.toFixed(2));
			});

			$('#total_return_qty').html(totalReturnQty);
			$('#total_return_amount').html(totalReturnAmt.toFixed(2));
			return isValid;
		}


		function submitForm() {
			if(!calculateReturnItem()){
				return false;
			}

			var totalQty = parseInt($('#total_return_qty').text()) || 0;
			if(totalQty <= 0){
				$.confirm({
					title: 'Notice',
					content: 'Please enter at least 1 return quantity to proceed with the sale return.'
				});
				return false;
			}

			$(".btn-success").LoadingOverlay("show");
			let myform = document.getElementById("return_form");
			let url = $('#return_form').attr('action');
			let fdata = new FormData(myform);
			$.ajax({
				data: fdata,
				cache: false,
				processData: false,
				contentType: false,
				type: 'POST',
				dataType: "JSON",
				headers: {
					'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
				},
				url: url,
				success: function(res, textStatus, jqXHR) {
					$(".btn-success").LoadingOverlay("hide");
					if (jqXHR.status == 200) {
						window.location = res.url;
					}
				},
				error: function(jqXHR, textStatus, errorThrown) {
					$(".btn-success").LoadingOverlay("hide");
					if (typeof jqXHR.responseJSON !== 'undefined') {
						$.confirm({
							title: 'Error',
							content: jqXHR.responseJSON.message
						});
					} else {
						$.confirm({
							title: 'Error',
							content: 'An error occurred while processing the sale return.'
						});
					}
				}
			}).done(function(){
				$(".btn-info").LoadingOverlay("hide");
			});
		}


		function placeOrderConfirm(){
			if(!calculateReturnItem()){
				return false;
			}
			var totalQty = parseInt($('#total_return_qty').text()) || 0;
			if(totalQty <= 0){
				$.confirm({
					title: 'Notice',
					content: 'Please enter at least 1 return quantity to proceed.'
				});
				return false;
			}
			var totalAmt = $('#total_return_amount').text();

			$.confirm({
				title: 'Confirm Sale Return',
				content: 'Are you sure you want to process this return?<br><b>Total Items: ' + totalQty + '</b><br><b>Total Return Credit: Rs. ' + totalAmt + '</b>',
				buttons: {
					yes: {
						text: 'Confirm & Submit',
						btnClass: 'btn-success',
						action: function() {
							submitForm();
						}
					},
					no: { text: 'Cancel', action: function() {} }
				}
			});
		}


		


	</script>
@endsection