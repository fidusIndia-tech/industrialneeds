@extends('layouts.back-end.app')

@section('title', \App\CPU\translate('All Inquiries'))

@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title">{{\App\CPU\translate('All Inquiries')}}</h1>
                <p class="mb-0 text-muted">
                    {{\App\CPU\translate('Every lead captured by the site — product enquiries, quote requests, chatbot leads and contact messages — in one place.')}}
                </p>
            </div>
        </div>
    </div>
    <!-- End Page Header -->

    <!-- Per-source summary. Clicking a card filters the table below to that source. -->
    <div class="row gx-2 gx-lg-3 mb-3">
        @foreach(\App\CPU\LeadManager::SOURCES as $key => $label)
            <div class="col-sm-6 col-lg-3 mb-2 mb-lg-3">
                <a href="{{route('admin.inquiries.list', ['source' => $key])}}" class="text-body">
                    <div class="card h-100 {{$source === $key ? 'border-primary' : ''}}">
                        <div class="card-body">
                            <h6 class="text-uppercase text-muted mb-2" style="font-size: 11px;">
                                {{\App\CPU\translate($label)}}
                            </h6>
                            <div class="d-flex align-items-baseline">
                                <h2 class="mb-0 mr-2">{{$counts[$key]['total'] ?? 0}}</h2>
                                @if(($counts[$key]['open'] ?? 0) > 0)
                                    <span class="badge badge-soft-danger">
                                        {{$counts[$key]['open']}} {{\App\CPU\translate('needs action')}}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <h5 class="mb-0">
                        {{\App\CPU\translate('Leads')}}
                        <span class="badge badge-soft-dark ml-2">{{$leads->total()}}</span>
                        @if($source)
                            <small class="text-muted ml-2">
                                {{\App\CPU\translate(\App\CPU\LeadManager::SOURCES[$source])}}
                                &middot; <a href="{{route('admin.inquiries.list')}}">{{\App\CPU\translate('show all')}}</a>
                            </small>
                        @endif
                    </h5>
                    <form method="GET" action="{{route('admin.inquiries.list')}}" class="form-inline">
                        <input type="hidden" name="source" value="{{$source}}">
                        <input type="search" name="search" value="{{$search}}"
                               class="form-control form-control-sm mr-2"
                               placeholder="{{\App\CPU\translate('Name, phone, email or message')}}">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="tio-search"></i> {{\App\CPU\translate('Search')}}
                        </button>
                        @if($search)
                            <a href="{{route('admin.inquiries.list', ['source' => $source])}}"
                               class="btn btn-outline-secondary btn-sm ml-2">{{\App\CPU\translate('Clear')}}</a>
                        @endif
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                            <thead class="thead-light">
                                <tr>
                                    <th>{{\App\CPU\translate('Source')}}</th>
                                    <th>{{\App\CPU\translate('Customer Name')}}</th>
                                    <th>{{\App\CPU\translate('Phone Number')}}</th>
                                    <th>{{\App\CPU\translate('Email')}}</th>
                                    <th>{{\App\CPU\translate('Regarding')}}</th>
                                    <th>{{\App\CPU\translate('Message Snippet')}}</th>
                                    <th>{{\App\CPU\translate('Status')}}</th>
                                    <th>{{\App\CPU\translate('Date')}}</th>
                                    <th>{{\App\CPU\translate('Action')}}</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($leads as $lead)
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
                                    <td>
                                        @if($lead->email)
                                            <a href="mailto:{{$lead->email}}">{{$lead->email}}</a>
                                        @else
                                            <span class="text-muted">{{\App\CPU\translate('No Email')}}</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{\Illuminate\Support\Str::limit($lead->product_name ?: $lead->subject ?: '—', 30)}}
                                    </td>
                                    <td>{{\Illuminate\Support\Str::limit($lead->message, 40, '...')}}</td>
                                    <td>
                                        <span class="badge badge-soft-secondary text-capitalize">{{$lead->status}}</span>
                                    </td>
                                    <td>{{\Carbon\Carbon::parse($lead->created_at)->format('d M Y, h:i A')}}</td>
                                    <td>
                                        <a class="btn btn-primary btn-sm"
                                           href="{{\App\CPU\LeadManager::detail_route($lead->source, $lead->id)}}">
                                            <i class="tio-visible"></i> {{\App\CPU\translate('View')}}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        {{\App\CPU\translate('No inquiries found yet.')}}
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($leads->hasPages())
                    <div class="card-footer">{!! $leads->links() !!}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
