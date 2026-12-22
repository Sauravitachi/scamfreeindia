<footer class="footer footer-transparent d-print-none modern-footer">
    <div class="container-xl">
        <div class="row text-center align-items-center flex-row-reverse">
            <div class="col-12 col-lg-auto mt-3 mt-lg-0">
                <ul class="list-inline list-inline-dots mb-0">
                    <li class="list-inline-item">
                        &copy; {{ date('Y') }}
                        <a href="{{ config('settings.brand_url') }}" target="_blank" rel="noopener" class="modern-link">{{ config('settings.brand_company') }}</a>.
                        All rights reserved.
                    </li>
                    <li class="list-inline-item">
                        <a href="mailto:{{ config('settings.brand_email') }}" class="link-secondary">{{ config('settings.brand_email') }}</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</footer>
