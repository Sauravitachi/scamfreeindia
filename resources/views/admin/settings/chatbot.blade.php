@extends('admin.layouts.app', [
    'pageTitle' => 'Velantrio AI Config',
    'breadcrumbs' => \Diglactic\Breadcrumbs\Breadcrumbs::render('admin.settings.chatbot'),
])

@section('content')
<div class="container-xl">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="text-secondary small">
            Configure the Gemini AI assistant powering lead capture, service qualification, and discovery call booking for <strong>{{ config('settings.brand_company') }}</strong>.
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.settings.chatbot.leads') }}" class="btn btn-outline-primary"><i class="ti ti-user-search me-1"></i> AI Lead Inbox</a>
            <a href="{{ route('admin.chat-sessions.index') }}" class="btn btn-outline-primary"><i class="ti ti-messages me-1"></i> AI Chat Sessions</a>
        </div>
    </div>

    <form id="chatbot-settings-form" action="{{ route('admin.settings.update-chatbot.settings') }}" method="POST">
        @csrf
        <div class="row gy-3">
            <div class="col-lg-6">
                <div class="card mb-3">
                    <div class="card-header py-3"><h4 class="card-title m-0"><i class="ti ti-power me-2 text-primary"></i>Assistant Status</h4></div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="chatbot_enabled" value="1" id="chatbot_enabled" {{ ($settings->get('chatbot_enabled')?->value ?? '1') !== '0' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="chatbot_enabled">Enable Velantrio AI Assistant</label>
                        </div>
                        <p class="text-muted small mb-0">Guides visitors across AI Solutions &amp; Automation, Web &amp; CRM Development, IT Consulting, Dedicated Offshore Teams, and BPO/KPO Operations and captures qualified leads.</p>
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-header py-3"><h4 class="card-title m-0"><i class="ti ti-click me-2 text-primary"></i>Action Link &amp; CTA Labels</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Default Action Link (CTA)</label>
                            <input type="text" class="form-control" name="chatbot_default_action_link" value="{{ $settings->get('chatbot_default_action_link')?->value ?? 'https://velantrio.com/contact' }}" placeholder="https://velantrio.com/contact">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">CTA Button Label (English)</label>
                            <input type="text" class="form-control" name="chatbot_default_action_label_en" value="{{ $settings->get('chatbot_default_action_label_en')?->value ?? 'Book Discovery Call' }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">CTA Button Label (Hindi)</label>
                            <input type="text" class="form-control" name="chatbot_default_action_label_hi" value="{{ $settings->get('chatbot_default_action_label_hi')?->value ?? 'डिस्कवरी कॉल बुक करें' }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card mb-3">
                    <div class="card-header py-3"><h4 class="card-title m-0"><i class="ti ti-sparkles me-2 text-primary"></i>Google Gemini AI Engine</h4></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Gemini API Key</label>
                            <input type="password" class="form-control" name="chatbot_gemini_api_key" value="{{ $settings->get('chatbot_gemini_api_key')?->value }}" placeholder="AIzaSy...">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Model</label>
                                <select class="form-select" name="chatbot_model">
                                    <option value="gemini-2.0-flash" {{ ($settings->get('chatbot_model')?->value ?? 'gemini-2.0-flash') === 'gemini-2.0-flash' ? 'selected' : '' }}>gemini-2.0-flash (Recommended)</option>
                                    <option value="gemini-1.5-flash" {{ ($settings->get('chatbot_model')?->value) === 'gemini-1.5-flash' ? 'selected' : '' }}>gemini-1.5-flash</option>
                                    <option value="gemini-1.5-pro" {{ ($settings->get('chatbot_model')?->value) === 'gemini-1.5-pro' ? 'selected' : '' }}>gemini-1.5-pro</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Temperature</label>
                                <input type="number" step="0.05" min="0" max="1" class="form-control" name="chatbot_temperature" value="{{ $settings->get('chatbot_temperature')?->value ?? '0.3' }}">
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">System Prompt Override</label>
                            <textarea class="form-control" rows="5" name="chatbot_system_prompt" placeholder="Leave empty to use built-in Velantrio IT &amp; AI Solutions prompt...">{{ $settings->get('chatbot_system_prompt')?->value }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4"><i class="ti ti-device-floppy me-1"></i> Save AI Settings</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('script')
<script>
    ajaxForm('#chatbot-settings-form', { handleToast: true });
</script>
@endpush
