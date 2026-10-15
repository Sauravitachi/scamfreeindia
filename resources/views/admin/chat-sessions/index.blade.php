@use(Diglactic\Breadcrumbs\Breadcrumbs)

@extends('admin.layouts.app', [
    'pageTitle' => Breadcrumbs::current()->title,
    'breadcrumbs' => Breadcrumbs::render('admin.chat-sessions.index'),
    'buttons' => [
        [
            'label' => 'View Scam Leads',
            'icon' => 'ti ti-users',
            'variant' => 'outline-secondary',
            'url' => route('admin.scam-leads.index'),
        ],
    ],
])

@include('admin.layouts.components.datatable')

@push('style')
<style>
    .card-category-filter {
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .card-category-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
</style>
@endpush

@section('content')
    <!-- Category Stats Cards -->
    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-2">
            <div class="card card-sm card-category-filter" data-category="" title="Click to show all chats">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <span class="bg-primary text-white avatar me-3"><i class="ti ti-messages fs-2"></i></span>
                        <div>
                            <div class="font-weight-medium">{{ $counts['total'] }}</div>
                            <div class="text-muted small">Total Chats</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card card-sm border-primary card-category-filter" data-category="stock_broker" title="Filter by Stock Broker">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <span class="bg-blue text-white avatar me-3"><i class="ti ti-chart-candle fs-2"></i></span>
                        <div>
                            <div class="font-weight-medium text-primary">{{ $counts['stock_broker'] }}</div>
                            <div class="text-muted small">Stock Broker</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card card-sm border-purple card-category-filter" data-category="advisory" title="Filter by Advisory Fraud">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <span class="bg-purple text-white avatar me-3"><i class="ti ti-bulb fs-2"></i></span>
                        <div>
                            <div class="font-weight-medium text-purple">{{ $counts['advisory'] }}</div>
                            <div class="text-muted small">Advisory Fraud</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card card-sm border-warning card-category-filter" data-category="listed_company" title="Filter by Listed Company">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <span class="bg-warning text-dark avatar me-3"><i class="ti ti-building fs-2"></i></span>
                        <div>
                            <div class="font-weight-medium text-warning">{{ $counts['listed_company'] }}</div>
                            <div class="text-muted small">Listed Company</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card card-sm border-success card-category-filter" data-category="lawyer" title="Filter by Lawyer Inquiry">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <span class="bg-success text-white avatar me-3"><i class="ti ti-scale fs-2"></i></span>
                        <div>
                            <div class="font-weight-medium text-success">{{ $counts['lawyer'] }}</div>
                            <div class="text-muted small">Lawyer Inquiry</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <div class="card card-sm card-category-filter" data-category="other" title="Filter by Other Issues">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <span class="bg-secondary text-white avatar me-3"><i class="ti ti-help fs-2"></i></span>
                        <div>
                            <div class="font-weight-medium">{{ $counts['other'] }}</div>
                            <div class="text-muted small">Other Issues</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Table -->
    <div class="card">
        <div class="card-body border-bottom py-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Filter by Issue Category</label>
                    <select id="filter_category" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Language</label>
                    <select id="filter_language" class="form-select form-select-sm">
                        <option value="">All Languages</option>
                        <option value="en">English (EN)</option>
                        <option value="hi">Hindi (HI)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Phone Captured</label>
                    <select id="filter_has_phone" class="form-select form-select-sm">
                        <option value="">All Visitors</option>
                        <option value="1">Phone Number Provided</option>
                        <option value="0">Anonymous / In-Progress</option>
                    </select>
                </div>
                <div class="col-md-auto ms-auto mt-auto pt-2">
                    <button type="button" id="btn_reset_filters" class="btn btn-sm btn-outline-secondary">
                        <i class="ti ti-refresh mr-1"></i> Reset
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-vcenter card-table table-hover" id="chat_sessions_table">
                <thead>
                    <tr>
                        <th>Session ID</th>
                        <th>Issue Category</th>
                        <th>Phone Number</th>
                        <th>Claimed Loss</th>
                        <th>Lang</th>
                        <th>Msgs</th>
                        <th>Date & Time</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Transcript Modal -->
    <div class="modal fade" id="sessionTranscriptModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">
                        <i class="ti ti-messages text-primary mr-1"></i> Visitor Chat Transcript
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <!-- Loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
<script>
    var dtTable = null;

    $(document).ready(function() {
        dtTable = $('#chat_sessions_table').DataTable({
            responsive: true,
            searchDelay: 500,
            processing: true,
            serverSide: true,
            ajax: {
                url: @js(route('admin.chat-sessions.index')),
                data: function(d) {
                    d.filter_category = $('#filter_category').val();
                    d.filter_language = $('#filter_language').val();
                    d.filter_has_phone = $('#filter_has_phone').val();
                }
            },
            oLanguage: {
                sLengthMenu: "_MENU_ entries per page",
            },
            columns: [
                {
                    data: 'session_id',
                    name: 'session_id',
                    render: function(d) {
                        return `<code class="text-indigo">${d}</code>`;
                    }
                },
                {
                    data: 'category_badge',
                    name: 'category',
                    orderable: false
                },
                {
                    data: 'phone_display',
                    name: 'phone'
                },
                {
                    data: 'loss_display',
                    name: 'loss_amount'
                },
                {
                    data: 'preferred_language',
                    name: 'preferred_language',
                    render: function(d) {
                        const lang = (d || 'en').toUpperCase();
                        const badgeClass = lang === 'HI' ? 'bg-orange-lt text-orange' : 'bg-blue-lt text-blue';
                        return `<span class="badge ${badgeClass} font-weight-bold">${lang}</span>`;
                    }
                },
                {
                    data: 'messages_count',
                    name: 'messages_count',
                    searchable: false,
                    render: function(d) {
                        return `<span class="badge bg-secondary-lt font-weight-bold"><i class="ti ti-message-dots me-1"></i>${d}</span>`;
                    }
                },
                {
                    data: 'created_at_formatted',
                    name: 'created_at'
                },
                {
                    data: 'actions',
                    name: 'actions',
                    orderable: false,
                    searchable: false,
                    className: 'text-end'
                }
            ],
            order: [[6, 'desc']]
        });

        $('#filter_category, #filter_language, #filter_has_phone').on('change', function() {
            dtTable.draw();
        });

        $('#btn_reset_filters').on('click', function() {
            $('#filter_category').val('');
            $('#filter_language').val('');
            $('#filter_has_phone').val('');
            $('.card-category-filter').removeClass('shadow-sm border-2');
            dtTable.draw();
        });

        $('.card-category-filter').on('click', function() {
            const cat = $(this).data('category') || '';
            $('#filter_category').val(cat).trigger('change');
            $('.card-category-filter').removeClass('shadow-sm border-2');
            if (cat !== '') {
                $(this).addClass('shadow-sm border-2');
            }
        });

        $(document).on('click', '.btn-view-session-chat', function() {
            const url = $(this).data('url');
            const $btn = $(this);
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

            $.ajax({
                url: url,
                type: 'GET',
                success: function(res) {
                    if (res.success) {
                        $('#sessionTranscriptModal .modal-body').html(res.html);
                        $('#sessionTranscriptModal').modal('show');
                    } else if (typeof toastr !== 'undefined') {
                        toastr.error(res.message || 'Failed to load chat transcript.');
                    }
                },
                error: function() {
                    if (typeof toastr !== 'undefined') {
                        toastr.error('Failed to load chat transcript.');
                    } else {
                        alert('Failed to load chat transcript.');
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });
    });
</script>
@endpush
