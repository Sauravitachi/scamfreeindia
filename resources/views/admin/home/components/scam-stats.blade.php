@php /** @var \App\DTO\DashboardStats $stat */ @endphp

@php $todayString = today()->toDateTimeString() @endphp

<h2 class="vt-section-title"><i class="ti ti-rocket"></i> Project &amp; Deal Pipeline Stats</h2>

<div class="row row-cards mb-4">
    <div class="col-xxl-2 col-lg-3 col-md-6">
        <a href="{{ route('admin.scams.index') }}" class="vt-stat-link">
            <x-admin.widget.simple-stat-2 :value="$stat->totalScams" icon='ti ti-stack-2' color-class="bg-primary" label="Total Projects & Deals" />
        </a>
    </div>
    <div class="col-xxl-2 col-lg-3 col-md-6">
        <a href="{{ route('admin.scams.index', ['sales_assignee_id' => -1, 'exclude_sales_assignee_id' => true]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat-2 :value="$stat->totalSalesAssignedScams" icon='ti ti-briefcase' color-class="bg-info" label="Sales Assigned Deals" />
        </a>
    </div>
    <div class="col-xxl-2 col-lg-3 col-md-6">
        <a href="{{ route('admin.scams.index', ['drafting_assignee_id' => -1, 'exclude_drafting_assignee_id' => true]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat-2 :value="$stat->totalDraftingAssignedScams" icon='ti ti-cpu' color-class="bg-warning" label="Delivery Assigned" />
        </a>
    </div>
    <div class="col-xxl-2 col-lg-3 col-md-6">
        <a href="{{ route('admin.scams.index', ['created_at' => $todayString]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat-2 :value="$stat->todaysScams" icon='ti ti-bolt' color-class="bg-secondary" label="Today's New Deals" />
        </a>
    </div>
    <div class="col-xxl-2 col-lg-3 col-md-6">
        <a href="{{ route('admin.scams.index', ['sales_assignee_id' => -1, 'exclude_sales_assignee_id' => true, 'sales_assigned_at' => $todayString]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat-2 :value="$stat->todaysSalesAssignedScams" icon='ti ti-user-plus' color-class="bg-danger" label="Today's Sales Assigned" />
        </a>
    </div>
    <div class="col-xxl-2 col-lg-3 col-md-6">
        <a href="{{ route('admin.scams.index', ['drafting_assignee_id' => -1, 'exclude_drafting_assignee_id' => true, 'drafting_assigned_at' => $todayString]) }}" class="vt-stat-link">
            <x-admin.widget.simple-stat-2 :value="$stat->todaysDraftingAssignedScams" icon='ti ti-rocket' color-class="bg-dark" label="Today's Delivery Assigned" />
        </a>
    </div>
</div>
