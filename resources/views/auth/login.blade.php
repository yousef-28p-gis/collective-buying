@extends('layouts.storefront')

@section('title', 'تسجيل الدخول | JAMMIBUY')

@section('content')
<section class="auth-page">
    <div class="auth-card">
        <a href="{{ route('storefront.home') }}" class="auth-logo">
            <span class="brand-symbol">J</span>
            <span class="brand-name">JAMMI<span>BUY</span></span>
        </a>

        <div class="auth-heading">
            <span class="auth-eyebrow">مرحباً بعودتك</span>
            <h1>تسجيل الدخول</h1>
            <p>سجّل دخولك لمتابعة مجموعات الشراء وطلباتك.</p>
        </div>

        @if(session('auth_error'))
            <div class="auth-alert">{{ session('auth_error') }}</div>
        @endif

        @if(session('auth_success'))
            <div class="auth-success">{{ session('auth_success') }}</div>
        @endif

        <div id="authMessage" class="auth-alert" hidden></div>

        <a href="{{ route('auth.google.redirect') }}" class="google-button">
            <svg viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.25 5.48-4.72 7.18l7.65 5.93c4.46-4.12 7.11-10.19 7.11-17.58z"/>
                <path fill="#FBBC05" d="M10.54 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.52 2.56 10.78l7.98-6.19z"/>
                <path fill="#34A853" d="M24 48c6.47 0 11.9-2.13 15.87-5.87l-7.65-5.93c-2.13 1.43-4.85 2.27-8.22 2.27-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 43.62 14.62 48 24 48z"/>
            </svg>
            المتابعة باستخدام Google
        </a>

        <div class="auth-divider"><span>أو باستخدام البريد الإلكتروني</span></div>

        <form id="loginForm" method="POST" action="{{ route('login.store') }}">
            @csrf
            <label for="email">البريد الإلكتروني</label>
            <input id="email" name="email" type="email"
                   autocomplete="email" required maxlength="255"
                   placeholder="name@example.com">

            <label for="password">كلمة المرور</label>
            <input id="password" name="password" type="password"
                   autocomplete="current-password" required>

            <button type="submit" class="auth-submit" id="loginButton">
                تسجيل الدخول
            </button>
        </form>

        <a class="auth-forgot" href="{{ route('password.recovery.status') }}">
            هل نسيت كلمة المرور؟
        </a>

        <p class="auth-switch">
            ليس لديك حساب؟
            <a href="{{ route('register') }}">أنشئ حساباً جديداً</a>
        </p>
    </div>
</section>



<script>
(() => {
    const form = document.getElementById('loginForm');
    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = document.getElementById('loginButton');
        const message = document.getElementById('authMessage');
        button.disabled = true;
        button.textContent = 'جارٍ تسجيل الدخول...';
        message.hidden = true;

        try {
            const response = await fetch(@json(route('login.store')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
                },
                body: JSON.stringify({
                    email: form.email.value,
                    password: form.password.value
                })
            });

            const result = await response.json();

            if (!response.ok) {
                const errors = result.errors || {};
                const first = Object.values(errors).flat()[0];
                throw new Error(first || result.message || 'تعذر تسجيل الدخول.');
            }

            window.location.href = result.redirect_url || @json(url('/dashboard/pages/member'));
        } catch (error) {
            message.textContent = error.message;
            message.hidden = false;
        } finally {
            button.disabled = false;
            button.textContent = 'تسجيل الدخول';
        }
    });
})();
</script>
@endsection
