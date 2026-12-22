@use(Proengsoft\JsValidation\Facades\JsValidatorFacade)
@use(App\Http\Requests\Customer\Auth\SendOtpRequest)
@use(App\Http\Requests\Customer\Auth\ConfirmOtpRequest)

@php $assetsVersion = config('settings.assets_version') @endphp

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Client Portal Sign In | {{ config('settings.brand_company') }}</title>
    <link href="{{ asset('assets/theme/css/tabler.min.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="{{ asset('assets/theme/style.css') . '?v=' . $assetsVersion }}">
    <link rel="stylesheet" href="{{ asset('assets/theme/velantrio.css') . '?v=' . $assetsVersion }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css" />
    <link rel="icon" href="{{ asset('assets/theme/img/favicon.ico') . '?v=' . $assetsVersion }}" type="image/x-icon">
    <style>
        @import url('https://rsms.me/inter/inter.css');
        :root { --tblr-font-sans-serif: 'Inter Var', -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; }
        body { font-feature-settings: "cv03", "cv04", "cv11"; background: #fff; }
        .vt-portal-side {
            background:
                radial-gradient(circle at 25% 20%, rgba(79, 70, 229, 0.35) 0%, transparent 45%),
                radial-gradient(circle at 80% 80%, rgba(6, 182, 212, 0.25) 0%, transparent 45%),
                linear-gradient(155deg, #060b16 0%, #0f172a 55%, #172554 100%);
            color: #e2e8f0; position: relative; overflow: hidden;
        }
        .vt-portal-side::before {
            content: ""; position: absolute; inset: 0;
            background-image:
                linear-gradient(rgba(148, 163, 184, 0.06) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
            background-size: 38px 38px; pointer-events: none;
        }
    </style>
</head>
<body class="d-flex flex-column">
    <script src="{{ asset('assets/theme/js/demo-theme.min.js') }}"></script>
    <div class="row g-0 flex-fill min-vh-100">
        <div class="col-12 col-lg-5 col-xl-4 d-flex flex-column justify-content-center bg-white">
            <div class="container container-tight my-5 px-lg-5 flex-grow-1 d-flex flex-column justify-content-center">
                <div class="text-center mb-4">
                    <a href="{{ url('/') }}" class="text-decoration-none">
                        <x-velantrio-logo variant="dark" size="lg" subtitle="Client Portal" />
                    </a>
                </div>
                @include('admin.layouts.components.app-mode-alert')
                <div class="text-center mb-4">
                    <h2 class="h2 fw-bold mb-1" style="color: #0f172a;">Client Delivery Portal</h2>
                    <p class="text-secondary small mb-0">Track your IT, AI &amp; operations project milestones with OTP sign-in</p>
                </div>
                <div id="main-form-container"></div>
                <div id="phone-number-form-container" style="display: none;">
                    <form action="{{ route('customer.send-otp') }}" class="send-otp-form" method="POST" autocomplete="off" novalidate>
                        @csrf
                        <div class="mb-3"><x-admin.input-group type='number' name='phone_number' label='Registered Phone Number' iconText='+91' /></div>
                        <div class="form-footer mt-4">
                            <button type="submit" class="btn btn-primary btn-lg submit-btn w-100"><i class="ti ti-send me-2"></i> Send One-Time Password</button>
                        </div>
                    </form>
                </div>
                <div id="otp-form-container" style="display: none;">
                    <form action="{{ route('customer.confirm-otp') }}" class="confirm-otp-form" method="POST" autocomplete="off" novalidate>
                        @csrf
                        <x-admin.alert icon='ti ti-circle-check' message="OTP has been sent to __phone_number__" variant='success' important />
                        <div class="mb-3"><x-admin.input type='number' name='otp' label='Enter OTP' /></div>
                        <div class="form-footer mt-4">
                            <button type="submit" class="btn btn-primary btn-lg submit-btn w-100">Verify &amp; Enter Portal</button>
                        </div>
                    </form>
                </div>
            </div>
            <footer class="footer footer-transparent d-print-none py-3">
                <div class="container-xl text-center text-secondary small">
                    &copy; {{ date('Y') }}
                    <a href="{{ config('settings.brand_url') }}" class="link-secondary fw-semibold" target="_blank" rel="noopener">{{ config('settings.brand_company') }}</a>. All rights reserved.
                </div>
            </footer>
        </div>
        <div class="col-12 col-lg-7 col-xl-8 d-none d-lg-flex vt-portal-side align-items-center justify-content-center p-5">
            <div class="position-relative" style="max-width: 620px; z-index: 1;">
                <span class="vt-hero-eyebrow mb-3"><i class="ti ti-shield-check"></i> Secure Client Access</span>
                <h1 class="display-5 fw-bold text-white mb-3" style="letter-spacing: -0.03em;">Real-Time Visibility Into Every Sprint &amp; Deliverable</h1>
                <p class="fs-3 mb-4" style="color: rgba(203, 213, 225, 0.85);">
                    Monitor project status updates, review shared deliverables, connect with your dedicated Velantrio project manager, and raise priority support requests in one place.
                </p>
                <div class="d-flex flex-wrap gap-4 small" style="color: #94a3b8;">
                    <span><i class="ti ti-clock me-1 text-info"></i> &lt; 2-hour response SLA</span>
                    <span><i class="ti ti-mail me-1 text-info"></i> {{ config('settings.brand_email') }}</span>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/theme/js/tabler.min.js') . "?v={$assetsVersion}" }}" defer></script>
    <script type="text/javascript" src="{{ asset('assets/common/plugins/jquery/jquery.min.js') . "?v={$assetsVersion}" }}"></script>
    <script type="text/javascript" src="{{ asset('vendor/jsvalidation/js/jsvalidation.js') . "?v={$assetsVersion}" }}"></script>
    <script type="text/javascript" src="{{ asset('assets/common/plugins/notyf/notyf.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('assets/common/js/script.js') . "?v={$assetsVersion}" }}"></script>
    <script type="text/javascript" src="{{ asset('assets/theme/script.js') . "?v={$assetsVersion}" }}"></script>
    {!! js_validation_custom_event(SendOtpRequest::class, 'form.send-otp-form', '#main-form-container', 'validate-send-otp') !!}
    {!! js_validation_custom_event(ConfirmOtpRequest::class, 'form.confirm-otp-form', '#main-form-container', 'validate-confirm-otp') !!}
    <script>
        const LOGIN_MODULE = {
            register: function() {
                LOGIN_MODULE.$mainFormContainer = $('#main-form-container');
                LOGIN_MODULE.phoneNumberFormTemplate = $('#phone-number-form-container').html();
                LOGIN_MODULE.otpFormTemplate = $('#otp-form-container').html();
                LOGIN_MODULE.enablePhoneNumberForm();
            },
            enablePhoneNumberForm: function() {
                LOGIN_MODULE.$mainFormContainer.html(LOGIN_MODULE.phoneNumberFormTemplate);
                $('#main-form-container').trigger('validate-send-otp');
                ajaxForm('form.send-otp-form', {
                    handleToast: true,
                    success: function(res) { if(res.success) LOGIN_MODULE.enableOtpForm(res.data.request); }
                });
            },
            enableOtpForm: function(request) {
                const template = LOGIN_MODULE.otpFormTemplate.replace(/__phone_number__/g, request.phone_number);
                LOGIN_MODULE.$mainFormContainer.html(template);
                $('#main-form-container').trigger('validate-confirm-otp');
                ajaxForm('form.confirm-otp-form', { responseRedirect: true });
            }
        };
        $(document).ready(function() { LOGIN_MODULE.register(); });
    </script>
</body>
</html>
