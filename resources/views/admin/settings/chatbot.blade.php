@extends('admin.layouts.app', [
    'title' => 'Chatbot AI Settings',
])

@section('content')
<div class="container-xl">
    <div class="page-header d-print-none mb-3">
        <div class="row align-items-center">
            <div class="col">
                <div class="page-pretitle">Settings</div>
                <h2 class="page-title">
                    <i class="ti ti-robot text-primary mr-2"></i> Chatbot & AI Configuration
                </h2>
            </div>
            <div class="col-auto ms-auto">
                <a href="{{ route('admin.settings.chatbot.leads') }}" class="btn btn-outline-primary me-2">
                    <i class="ti ti-user-search mr-1"></i> View Chatbot Leads
                </a>
                <a href="{{ route('admin.chat-sessions.index') }}" class="btn btn-outline-primary">
                    <i class="ti ti-messages mr-1"></i> View Chat Sessions
                </a>
            </div>
        </div>
    </div>

    <form id="chatbot-settings-form" action="{{ route('admin.settings.update-chatbot.settings') }}" method="POST">
        @csrf
        <div class="row gy-3">
            <div class="col-lg-6">
                <!-- General Switch -->
                <div class="card mb-3">
                    <div class="card-header py-3">
                        <h4 class="card-title m-0">General Status</h4>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="chatbot_enabled" value="1" id="chatbot_enabled" {{ ($settings->get('chatbot_enabled')?->value ?? '1') !== '0' ? 'checked' : '' }}>
                            <label class="form-check-label font-weight-bold" for="chatbot_enabled">Enable Automated Chatbot</label>
                        </div>
                        <p class="text-muted small mb-0">When enabled, the frontend chatbot widget guides visitors through categories (Stock Broker, Advisory, Listed Company, Lawyer, Other) and provides AI/legal consultation intake.</p>
                    </div>
                </div>

                <!-- Call to Action Defaults -->
                <div class="card mb-3">
                    <div class="card-header py-3">
                        <h4 class="card-title m-0">Action Link & Labels</h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label font-weight-bold">Default Action Link (CTA)</label>
                            <input type="text" class="form-control" name="chatbot_default_action_link" value="{{ $settings->get('chatbot_default_action_link')?->value ?? '/lawyer' }}" placeholder="/lawyer">
                            <small class="form-hint">Internal route or external link offered in bot responses.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label font-weight-bold">CTA Button Label (English)</label>
                            <input type="text" class="form-control" name="chatbot_default_action_label_en" value="{{ $settings->get('chatbot_default_action_label_en')?->value ?? 'Book Legal Consultation' }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label font-weight-bold">CTA Button Label (Hindi)</label>
                            <input type="text" class="form-control" name="chatbot_default_action_label_hi" value="{{ $settings->get('chatbot_default_action_label_hi')?->value ?? 'वकील से परामर्श लें' }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <!-- AI Engine -->
                <div class="card mb-3">
                    <div class="card-header py-3">
                        <h4 class="card-title m-0">Google Gemini AI Engine</h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label font-weight-bold">Gemini API Key</label>
                            <input type="password" class="form-control" name="chatbot_gemini_api_key" value="{{ $settings->get('chatbot_gemini_api_key')?->value }}" placeholder="AIzaSy...">
                            <small class="form-hint">Leave blank to use default fallback responses or environment key.</small>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold">Model</label>
                                <select class="form-select" name="chatbot_model">
                                    <option value="gemini-1.5-flash" {{ ($settings->get('chatbot_model')?->value ?? 'gemini-1.5-flash') === 'gemini-1.5-flash' ? 'selected' : '' }}>gemini-1.5-flash (Fast & Recommended)</option>
                                    <option value="gemini-1.5-pro" {{ ($settings->get('chatbot_model')?->value) === 'gemini-1.5-pro' ? 'selected' : '' }}>gemini-1.5-pro</option>
                                    <option value="gemini-2.0-flash" {{ ($settings->get('chatbot_model')?->value) === 'gemini-2.0-flash' ? 'selected' : '' }}>gemini-2.0-flash</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label font-weight-bold">Temperature</label>
                                <input type="number" step="0.05" min="0" max="1" class="form-control" name="chatbot_temperature" value="{{ $settings->get('chatbot_temperature')?->value ?? '0.2' }}">
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label font-weight-bold">Custom System Prompt Override</label>
                            <textarea class="form-control" rows="4" name="chatbot_system_prompt" placeholder="Leave empty to use built-in legal intake prompt...">{{ $settings->get('chatbot_system_prompt')?->value }}</textarea>
                            <small class="form-hint">Guides AI on empathetic tone, fraud triage, and consultation conversion.</small>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="ti ti-device-floppy mr-1"></i> Save Chatbot Settings
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    $('#chatbot-settings-form').on('submit', function(e) {
        e.preventDefault();
        const $form = $(this);
        const url = $form.attr('action');

        $.ajax({
            url: url,
            type: 'POST',
            data: $form.serialize(),
            success: function(res) {
                if (res.success) {
                    toastr.success('Chatbot Settings updated successfully!');
                }
            },
            error: function(xhr) {
                toastr.error('Failed to update settings. Please check fields.');
            }
        });
    });
</script>
@endpush
