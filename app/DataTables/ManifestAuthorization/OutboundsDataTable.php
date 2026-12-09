<?php

namespace App\DataTables\ManifestAuthorization;


use App\Actions\GetThemeType;
use App\Models\EnterRequest;
use App\Models\EnterRequestStatus;
use App\Models\Outbound;
use App\Models\OutboundStatus;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class OutboundsDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->rawColumns(['status_name', 'bound_number', 'outbounds_count', 'customer_name','outbound_number'])
            ->editColumn('customer_name', content: function (Outbound $model) {
                return '<div class="d-flex align-items-center justify-content-center">
                    <div class="d-flex flex-column">
                    <span class="fw-bold">' . $model->customer_name . '</span>
                     <span class="text-muted">' . $model->company_name . '</span>
                   </div> </div>';
            })
            ->editColumn('created_at', function (Outbound $model) {
                return $model->created_at->translatedFormat('d M Y, h:i a');
            })
            ->filterColumn('enter_requests.bound_number', function ($query, $keyword) {
                $query->whereHasInbound(fn ($inbounds) => $inbounds->where('linked_inbound.bound_number', 'like', "%{$keyword}%"));
            })
            ->editColumn('bound_number', content: function (Outbound $model) {
                if ($model->EnterRequests->isEmpty()) {
                    return '<a href="' . route('operation-management.enter_requests.show', $model->inbound_id) . '">' . $model->bound_number . '</a>';
                }

                return $model->EnterRequests
                    ->map(fn ($inbound) => '<a class="d-block" href="' . route('operation-management.enter_requests.show', $inbound->id) . '">' . e($inbound->bound_number) . '</a>')
                    ->implode('');
            })
            ->editColumn('outbound_number', content: function (Outbound $model) {
                return '<a href="' . route('operation-management.outbounds.show', $model->id) . '">' . $model->outbound_number . '</a>';
            })
           /* ->editColumn('status_name', content: function (Outbound $model) {
                $class = app(GetThemeType::class)->handle('bg-light-? text-?', $model->status_name);
                return '<div class="badge ' . $class . ' fw-bold">' . $model->status_name . '</div>';
            })*/->addColumn('action', function (Outbound $model) {
                return view('pages.apps.manifest-authorizations.outbounds.columns._actions', compact('model'));
            })->addIndexColumn();
    }


    /**
     * Get the query source of dataTable.
     */
    public function query(Outbound $model): QueryBuilder
    {
        return $model->selectRaw('outbounds.*,enter_requests.bound_number,enter_requests.id as inbound_id,customers.name as customer_name')
           // ->leftJoin('outbound_statuses', 'outbound_statuses.id', '=', 'outbounds.status_id')
            ->leftJoin('enter_requests', 'enter_requests.id', '=', 'outbounds.enter_request_id')
            ->leftJoin('customers', 'customers.id', '=', 'enter_requests.customer_id')
            ->with('EnterRequests:id,bound_number')
            ->where('outbounds.status_id' , OutboundStatus::AUTHORIZATION)
            ->when(Arr::get(request('order'), '0.column') == 0, function ($q) {
                return $q->latest();
            })->when(request('customer_id'), function ($q) {
                return $q->where('enter_requests.customer_id', request('customer_id'));
            })->newQuery();
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('manifest_authorizations_outbounds_table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('rt' . "<'row'<'col-sm-12'tr>><'d-flex justify-content-between'<'col-sm-12 col-md-5'i><'d-flex justify-content-between'p>>")
            ->addTableClass('table align-middle table-row-dashed fs-6 gy-5 dataTable no-footer text-gray-600 fw-semibold')
            ->setTableHeadClass('text-start text-muted fw-bold fs-7 text-uppercase gs-0')
            ->pageLength(30);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->name('id')->title('#')->addClass('text-center'),
            Column::make('outbound_number')->title(__('Out Bound Number'))->addClass('text-center text-dark'),
            Column::make('bound_number')->title(__('Bound Number'))->name('enter_requests.bound_number')->addClass('text-center text-dark'),
            Column::make('customer_name')->name('customers.name')->title(__('Customer Name'))->addClass('text-center'),
           // Column::make('status_name')->title('Stage')->name('enter_request_statuses.name')->addClass('text-center'),
            Column::make('created_at')->title(__('Created At'))->addClass('text-nowrap'),
            Column::computed('action')
                ->title(__('Action'))
                ->addClass('text-center text-nowrap')
                ->exportable(false)
                ->printable(false)
                ->width(60)
                ->visible(Auth::user()->canany(['edit_enter_requests', 'delete_enter_requests']))
        ];
    }
}
