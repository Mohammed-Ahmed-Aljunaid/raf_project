@php
    $isDark ??= false;
@endphp

<div class="raf-brand-lockup {{ $isDark ? 'raf-brand-dark' : 'raf-brand-light' }}">
    <span class="raf-brand-mark" aria-hidden="true">
        <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="36" height="36" rx="10" fill="url(#rafBrandGrad)" />
            <path
                d="M18 8.5C12.7533 8.5 8.5 12.7533 8.5 18C8.5 23.2467 12.7533 27.5 18 27.5C23.2467 27.5 27.5 23.2467 27.5 18C27.5 12.7533 23.2467 8.5 18 8.5Z"
                stroke="rgba(255,255,255,0.28)"
                stroke-width="1.5"
            />
            <path
                d="M16.25 12.5C16.25 11.9477 16.6977 11.5 17.25 11.5H18.75C19.3023 11.5 19.75 11.9477 19.75 12.5V16.25H23.5C24.0523 16.25 24.5 16.6977 24.5 17.25V18.75C24.5 19.3023 24.0523 19.75 23.5 19.75H19.75V23.5C19.75 24.0523 19.3023 24.5 18.75 24.5H17.25C16.6977 24.5 16.25 24.0523 16.25 23.5V19.75H12.5C11.9477 19.75 11.5 19.3023 11.5 18.75V17.25C11.5 16.6977 11.9477 16.25 12.5 16.25H16.25V12.5Z"
                fill="#FFFFFF"
            />
            <defs>
                <linearGradient id="rafBrandGrad" x1="2" y1="2" x2="34" y2="34" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#14B8A6" />
                    <stop offset="1" stop-color="#0F766E" />
                </linearGradient>
            </defs>
        </svg>
    </span>

    <div class="raf-brand-text">
        <span class="raf-brand-title">منصة رَف الطبية</span>
        <span class="raf-brand-subtitle">لوحة الإدارة والعمليات</span>
    </div>
</div>

