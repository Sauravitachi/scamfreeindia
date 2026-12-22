<footer class="footer footer-transparent d-print-none vt-footer">
    <div class="container-xl">
        <div class="row text-center align-items-center flex-row-reverse">
            <div class="col-lg-auto ms-lg-auto">
                <ul class="list-inline list-inline-dots mb-0">
                    <li class="list-inline-item">
                        <a href="{{ config('settings.brand_url') }}" target="_blank" rel="noopener" class="link-secondary">
                            {{ config('settings.brand_domain') }}
                        </a>
                    </li>
                    <li class="list-inline-item">
                        <a href="mailto:{{ config('settings.brand_email') }}" class="link-secondary">
                            {{ config('settings.brand_email') }}
                        </a>
                    </li>
                    <li class="list-inline-item text-secondary">
                        {{ config('settings.brand_location') }}
                    </li>
                </ul>
            </div>
            <div class="col-12 col-lg-auto mt-3 mt-lg-0">
                <ul class="list-inline list-inline-dots mb-0">
                    <li class="list-inline-item">
                        &copy; {{ date('Y') }}
                        <a href="{{ config('settings.brand_url') }}" target="_blank" rel="noopener" class="link-secondary fw-semibold">
                            {{ config('settings.brand_company') }}
                        </a>
                        — {{ config('settings.brand_tagline') }}.
                    </li>
                </ul>
            </div>
        </div>
    </div>
</footer>
