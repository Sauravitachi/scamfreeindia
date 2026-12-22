@use(Proengsoft\JsValidation\Facades\JsValidatorFacade)

@php $assetsVersion = config('settings.assets_version') @endphp

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Sign In | {{ config('settings.brand_name') }} — {{ config('settings.brand_company') }}</title>
    <link href="{{ asset('assets/theme/css/tabler.min.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/theme/velantrio.css') . '?v=' . $assetsVersion }}">
    <link rel="icon" href="{{ asset('assets/theme/img/favicon.ico') . '?v=' . $assetsVersion }}" type="image/x-icon">
    <style>
        @import url('https://rsms.me/inter/inter.css');
        :root { --tblr-font-sans-serif: 'Inter Var', -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; }
        body { font-feature-settings: "cv03", "cv04", "cv11"; background: #ffffff; }
        .vt-login-showcase {
            position: relative;
            background:
                radial-gradient(circle at 20% 18%, rgba(79, 70, 229, 0.35) 0%, transparent 45%),
                radial-gradient(circle at 82% 75%, rgba(6, 182, 212, 0.28) 0%, transparent 45%),
                linear-gradient(155deg, #060b16 0%, #0f172a 52%, #172554 100%);
            color: #e2e8f0;
            overflow: hidden;
        }
        .vt-login-showcase::before {
            content: ""; position: absolute; inset: 0;
            background-image:
                linear-gradient(rgba(148, 163, 184, 0.06) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
            background-size: 38px 38px; pointer-events: none;
        }
        .vt-cap-card {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 14px;
            padding: 1rem 1.15rem;
            backdrop-filter: blur(8px);
        }
        .vt-cap-icon {
            width: 38px; height: 38px; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(79, 70, 229, 0.28);
            border: 1px solid rgba(129, 140, 248, 0.35);
            color: #67e8f9; font-size: 1.15rem;
        }
    </style>
    <x-admin.microsoft-clarity />
</head>

<body class="d-flex flex-column">
    <script src="{{ asset('assets/theme/js/demo-theme.min.js') }}"></script>
    <div class="row g-0 flex-fill min-vh-100">
        <div class="col-12 col-lg-5 col-xl-4 d-flex flex-column justify-content-center bg-white">
            <div class="container container-tight my-5 px-lg-5 flex-grow-1 d-flex flex-column justify-content-center">
                <div class="text-center mb-4">
                    <a href="{{ url('/') }}" class="text-decoration-none">
                        <x-velantrio-logo variant="dark" size="lg" subtitle="IT &amp; AI CRM" />
                    </a>
                </div>

                @include('admin.layouts.components.app-mode-alert')

                <div class="text-center mb-4">
                    <h2 class="h2 fw-bold mb-1" style="color: #0f172a;">Welcome back</h2>
                    <p class="text-secondary small mb-0">Sign in to manage AI, IT &amp; offshore delivery pipelines</p>
                </div>

                @error('login_failed')
                    <x-admin.alert variant='danger' icon='ti ti-exclamation-circle' :message='$message' />
                @enderror

                <form action="{{ route('admin.auth.handle-login') }}" method="POST" id="login-form" autocomplete="off" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Work Email or Username</label>
                        <div class="input-icon">
                            <span class="input-icon-addon"><i class="ti ti-mail"></i></span>
                            <input type="text" name="identifier" class="form-control form-control-lg" placeholder="name@velantrio.com" autocomplete="off" />
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Password</label>
                        <div class="input-icon">
                            <span class="input-icon-addon"><i class="ti ti-lock"></i></span>
                            <input name="password" type="password" class="form-control form-control-lg" placeholder="Enter your password" autocomplete="off">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-check">
                            <input name="remember" type="checkbox" class="form-check-input" />
                            <span class="form-check-label text-secondary">Keep me signed in on this device</span>
                        </label>
                    </div>
                    <div class="form-footer mt-4">
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="ti ti-login me-2"></i> Sign in to Workspace
                        </button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <a href="{{ route('customer.login') }}" class="text-secondary small text-decoration-none">
                        <i class="ti ti-user-check me-1"></i> Client? Open Delivery Portal &rarr;
                    </a>
                </div>
            </div>

            <footer class="footer footer-transparent d-print-none py-3">
                <div class="container-xl text-center text-secondary small">
                    &copy; {{ date('Y') }}
                    <a href="{{ config('settings.brand_url') }}" class="link-secondary fw-semibold" target="_blank" rel="noopener">
                        {{ config('settings.brand_company') }}
                    </a>. All rights reserved.
                </div>
            </footer>
        </div>

        <div class="col-12 col-lg-7 col-xl-8 d-none d-lg-flex vt-login-showcase align-items-center">
            <div class="position-relative w-100 p-5 p-xl-6 mx-auto" style="max-width: 780px; z-index: 1;">
                <span class="vt-hero-eyebrow mb-3">
                    <i class="ti ti-sparkles"></i> {{ config('settings.brand_company') }} &bull; {{ config('settings.brand_domain') }}
                </span>
                <h1 class="display-5 fw-bold text-white mb-3" style="letter-spacing: -0.03em; line-height: 1.12;">
                    {{ config('settings.brand_tagline') }}
                </h1>
                <p class="fs-3 mb-5" style="color: rgba(203, 213, 225, 0.85); max-width: 600px;">
                    Unified command center for AI workflow automation, full-stack software &amp; CRM engineering, cloud consulting, and dedicated offshore pods.
                </p>

                <div class="row g-3 mb-5">
                    <div class="col-md-6"><div class="vt-cap-card h-100"><div class="d-flex align-items-start gap-3"><span class="vt-cap-icon flex-shrink-0"><i class="ti ti-robot"></i></span><div><div class="fw-semibold text-white mb-1">AI Lead Intelligence</div><div class="small" style="color: #94a3b8;">Gemini-powered chatbot capture, qualification, and instant team routing.</div></div></div></div></div>
                    <div class="col-md-6"><div class="vt-cap-card h-100"><div class="d-flex align-items-start gap-3"><span class="vt-cap-icon flex-shrink-0"><i class="ti ti-code"></i></span><div><div class="fw-semibold text-white mb-1">IT &amp; CRM Delivery</div><div class="small" style="color: #94a3b8;">End-to-end deal pipelines, milestone reviews, files, and SLA escalations.</div></div></div></div></div>
                    <div class="col-md-6"><div class="vt-cap-card h-100"><div class="d-flex align-items-start gap-3"><span class="vt-cap-icon flex-shrink-0"><i class="ti ti-users-group"></i></span><div><div class="fw-semibold text-white mb-1">Offshore Team Ops</div><div class="small" style="color: #94a3b8;">Real-time collaboration, targets, auto-assignment, and role-based access.</div></div></div></div></div>
                    <div class="col-md-6"><div class="vt-cap-card h-100"><div class="d-flex align-items-start gap-3"><span class="vt-cap-icon flex-shrink-0"><i class="ti ti-chart-line"></i></span><div><div class="fw-semibold text-white mb-1">Executive Analytics</div><div class="small" style="color: #94a3b8;">Live conversion trends, channel attribution, and global client footprint.</div></div></div></div></div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-4 small" style="color: #94a3b8;">
                    <span><i class="ti ti-map-pin me-1 text-info"></i> {{ config('settings.brand_location') }}</span>
                    <span><i class="ti ti-mail me-1 text-info"></i> {{ config('settings.brand_email') }}</span>
                    <span><i class="ti ti-shield-lock me-1 text-info"></i> RBAC &amp; IP-Protected Workspace</span>
                </div>
            </div>
        </div>
    </div>

    <script type="text/javascript" src="{{ asset('assets/common/plugins/jquery/jquery.min.js') . "?v={$assetsVersion}" }}"></script>
    <script type="text/javascript" src="{{ asset('vendor/jsvalidation/js/jsvalidation.js') . "?v={$assetsVersion}" }}"></script>
    <script type="text/javascript" src="{{ asset('assets/common/plugins/notyf/notyf.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('assets/common/js/script.js') . "?v={$assetsVersion}" }}"></script>
    <script type="text/javascript" src="{{ asset('assets/theme/script.js') . "?v={$assetsVersion}" }}"></script>
    <script src="{{ asset('assets/theme/js/tabler.min.js') . "?v={$assetsVersion}" }}"></script>

    @include('admin.layouts.components.sounds')

    {!! JsValidatorFacade::formRequest(\App\Http\Requests\Admin\Auth\LoginRequest::class, '#login-form') !!}

    <script>
        $(document).ready(function() {
            var $form = $('#login-form');
            $form.on('submit', function(e) {
                e.preventDefault();
                FFSound.click();
                const form = $(this);
                if ($form.valid()) {
                    let loggedIn = false;
                    $.ajax({
                        type: 'POST',
                        url: $(this).attr('action'),
                        data: $(this).serialize(),
                        beforeSend: function() { disable_form(form); },
                        success: function(response) {
                            if (response.success && response.data.redirect) {
                                loggedIn = true;
                                redirect(response.data.redirect);
                            }
                        },
                        error: function(xhr) { showValidationErrors(xhr); },
                        complete: function() { if (!loggedIn) enable_form(form); }
                    });
                }
            });
        });
    </script>
</body>

</html>
