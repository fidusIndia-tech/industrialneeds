{{--
    Inbound lead summary for the dashboard. Mirrors what the sales inbox receives by email so
    nothing has to be chased across four separate screens. Counts and rows come from
    App\CPU\LeadManager; every link lands on the unified inbox or the lead's own detail page.
--}}
<div class="card mb-3">
    <div class="card-body">
        <div class="row flex-between gx-2 gx-lg-3 mb-3 align-items-center">
            <div>
                <h4 class="mb-0">
                    <i style="font-size: 30px" class="tio-email"></i>
                    {{\App\CPU\translate('Inquiries & Leads')}}
                </h4>
            </div>
            <div>
                <a href="{{route('admin.inquiries.list')}}" class="btn btn-sm btn-primary">
                    {{\App\CPU\translate('View all inquiries')}}
                </a>
            </div>
        </div>

        <div class="row gx-2 gx-lg-3">
            @foreach(\App\CPU\LeadManager::SOURCES as $key => $label)
                <div class="col-sm-6 col-lg-3 mb-2 mb-lg-3">
                    <a href="{{route('admin.inquiries.list', ['source' => $key])}}" class="text-body">
                        <div class="grid-card h-100">
                            <h6 class="text-uppercase text-muted mb-2" style="font-size: 11px;">
                                {{\App\CPU\translate($label)}}
                            </h6>
                            <div class="d-flex align-items-baseline">
                                <h2 class="mb-0 mr-2">{{$lead_counts[$key]['total'] ?? 0}}</h2>
                                @if(($lead_counts[$key]['open'] ?? 0) > 0)
                                    <span class="badge badge-soft-danger">
                                        {{$lead_counts[$key]['open']}} {{\App\CPU\translate('needs action')}}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <div class="table-responsive mt-2">
            <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                <thead class="thead-light">
                    <tr>
                        <th>{{\App\CPU\translate('Source')}}</th>
                        <th>{{\App\CPU\translate('Customer Name')}}</th>
                        <th>{{\App\CPU\translate('Phone Number')}}</th>
                        <th>{{\App\CPU\translate('Regarding')}}</th>
                        <th>{{\App\CPU\translate('Date')}}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($latest_leads as $lead)
                    <tr>
                        <td>
                            <span class="badge {{\App\CPU\LeadManager::source_badge($lead->source)}}">
                                {{\App\CPU\translate(\App\CPU\LeadManager::SOURCES[$lead->source])}}
                            </span>
                        </td>
                        <td>{{$lead->name ?: '—'}}</td>
                        <td>
                            @if($lead->phone)
                                <a href="tel:{{$lead->phone}}">{{$lead->phone}}</a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>{{\Illuminate\Support\Str::limit($lead->product_name ?: $lead->subject ?: $lead->message, 30)}}</td>
                        <td>{{\Carbon\Carbon::parse($lead->created_at)->diffForHumans()}}</td>
                        <td>
                            <a class="btn btn-primary btn-sm"
                               href="{{\App\CPU\LeadManager::detail_route($lead->source, $lead->id)}}">
                                <i class="tio-visible"></i> {{\App\CPU\translate('View')}}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            {{\App\CPU\translate('No inquiries found yet.')}}
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
