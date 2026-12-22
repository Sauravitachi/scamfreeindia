@php /** @var \App\DTO\DashboardStats $stat */ @endphp

<h2 class="vt-section-title"><i class="ti ti-users-group"></i> Team &amp; Delivery Capacity</h2>

<div class="row">
    <div class="col-xxl-2 col-xl-4 col-md-6 mb-4">
        <a href="{{ route('admin.users.index') }}" class="vt-stat-link">
            <x-admin.widget.simple-stat variant='primary' icon='ti ti-users' title='Total Team' :value="$stat->totalUsers" />
        </a>
    </div>
    <div class="col-xxl-2 col-xl-4 col-md-6 mb-4">
        <a href="{{ route('admin.users.index', ['filter_status' => true]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat variant='success' icon='ti ti-user-check' title='Active Members' :value="$stat->totalActiveUsers" />
        </a>
    </div>
    <div class="col-xxl-2 col-xl-4 col-md-6 mb-4">
        <a href="{{ route('admin.users.index', ['filter_logged_in' => true]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat variant='info' icon='ti ti-login' title='Online Now' :value="$stat->totalLoggedInUsers" />
        </a>
    </div>
    <div class="col-xxl-2 col-xl-4 col-md-6 mb-4">
        <a href="{{ route('admin.users.index', ['filter_role' => config('settings.sales_role_id'), 'filter_status' => 1]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat variant='warning' icon='ti ti-chart-line' title='Sales Team' :value="$stat->totalSalesUsers" />
        </a>
    </div>
    <div class="col-xxl-2 col-xl-4 col-md-6 mb-4">
        <a href="{{ route('admin.users.index', ['filter_role' => config('settings.drafting_role_id'), 'filter_status' => 1]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat variant='purple' icon='ti ti-code' title='Delivery' :value="$stat->totalDraftingUsers" />
        </a>
    </div>
    <div class="col-xxl-2 col-xl-4 col-md-6 mb-4">
        <a href="{{ route('admin.users.index', ['filter_role' => config('settings.service_role_id'), 'filter_status' => 1]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat variant='teal' icon='ti ti-headset' title='Client Support' :value="$stat->totalServiceUsers" />
        </a>
    </div>
</div>
