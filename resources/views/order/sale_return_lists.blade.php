@extends('Layout.master')

@section('title')
Sale
@endsection

@section('content')

<div class="page-content">
<div class="page-header" style="min-height:40px;">
    <div class="" style="float: left;">
        <h1>Sales Return</h1>
    </div>
    <div class="" style="float: right;">
        <a href="{{ route('sale.order.unkonw_sale_return_view') }}" class="btn btn-xs btn-light bigger"><i class="ace-icon fa fa-undo bigger-120"></i> Unknow Return Sale </a> 
    </div>
</div>


<div class="row ">
    <div class="col-12 col-lg-12" style="margin-top:20px;">
        <div class="card radius-10 border-top border-0 border-4 border-danger">
            <div class="card-body">
                @include('Layout.alerts')
                <div class="table-responsive">
                    <table class="table table-striped table-bordered yajratable" id="yajra-table" style="width:100%"></table>
                </div>
            </div>
        </div>
    </div>
</div>
<!--end row-->
</div>



<!--- delete confirmation modal --->
<div class="modal" tabindex="-1" role="dialog" id="deletePopup">
    <div class="modal-dialog" role="document">
        <div class="modal-content">


            <form action="#" method="post" id="delete_form">
                <input type="hidden" name="_method" value="delete" />
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">confirmation</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Do you really want to delete ?</p>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Confirm</button>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                </div>

            </form>

        </div>
    </div>
</div>
<!--- delete confirmation modal end --->
<div id="order_back_search_modal_con"></div>
@endsection




@section('script')
<script>
    var table;
    var selectID;


    function deleteConfirmation(saleKey){
        selectID = saleKey;
        $.confirm({
            title: 'Confirmation',
            content: 'Do you really want to delete ?',
            buttons: {
                yes: {
                    text: 'Yes',
                    action: function() {
                        $.ajax({
                            type: 'GET',
                            dataType: "JSON",
                            
                            url: "{{ url('sale/board/delete/board_item') }}/"+selectID,
                            success: function(res, textStatus, jqXHR) {
                               
                                if (jqXHR.status == 200) {
                                    table.ajax.reload();
                                }
                            },
                            error: function(jqXHR, textStatus, errorThrown) {
                                // console.log(textStatus,jqXHR, errorThrown);
                                if (jqXHR.status != 200) {
                                    if (typeof jqXHR.responseJSON !== 'undefined') {
                                        $.confirm({
                                            title: 'Error',
                                            content: jqXHR.responseJSON.message
                                        });
                                    }
                                }
                            }
                        });
                    }
                },
                no: {
                    text: 'No', // With spaces and symbols
                    action: function() {

                    }
                }
            }
        });
    }

    $(document).ready(function() {
        setTimeout(function(){
        table = $('#yajra-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('sale.sale_return.list') }}?group_by=issue_key",
            columns: [
                {
                    data: 'id',
                    name: 'id',
                    title: 'ID.',
                    width:'5%'
                },
                {
                    data: 'title',
                    name: 'title',
                    title: 'Order Ref'
                },
                {
                    data: 'customer_name',
                    name: 'customer_name',
                    title: 'Customer'
                },
                {
                    data: 'item_count',
                    name: 'item_count',
                    title: 'Items'
                },
                {
                    data: 'total_amount',
                    name: 'total_amount',
                    title: 'Return Amount'
                },
                {
                    data: 'description',
                    name: 'description',
                    title: 'Description'
                },
                {
                    data: 'order_time',
                    name: 'order_time',
                    title: 'Date N Time'
                },
                {
                    data: 'action',
                    name: 'action',
                    title: 'Action'
                }
            ],
            order: [[0, 'desc']]
        });

    },500);

    
    });
</script>
@endsection