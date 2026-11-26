@extends('layouts.storefront')

@section('title', 'إنشاء حساب | JAMMIBUY')

@section('content')
<section class="auth-page">
    <div class="auth-card">
        <a href="{{ route('storefront.home') }}" class="auth-logo">
            <span class="brand-symbol">J</span>
            <span class="brand-name">JAMMI<span>BUY</span></span>
        </a>

        <div class="auth-heading">
            <span class="auth-eyebrow">انضم إلى مجتمعنا</span>
            <h1>إنشاء حساب جديد</h1>
            <p>أنشئ حسابك وابدأ الاستفادة من قوة الشراء الجماعي.</p>
        </div>

        <div id="registerMessage" class="auth-alert" hidden></div>

        <a href="{{ route('auth.google.redirect') }}" class="google-button">
            <strong style="font-size:19px">G</strong>
            إنشاء حساب باستخدام Google
        </a>

        <div class="auth-divider"><span>أو أنشئ حساباً بالبريد الإلكتروني</span></div>

        <form id="registerForm" method="POST" action="{{ route('register.store') }}">
            @csrf

            <label for="name">الاسم الكامل</label>
            <input id="name" name="name" required minlength="2" maxlength="120"
                   autocomplete="name" placeholder="الاسم الكامل">

            <label for="email">البريد الإلكتروني</label>
            <input id="email" name="email" type="email" required maxlength="255"
                   autocomplete="email" placeholder="name@example.com">

            <label for="password">كلمة المرور</label>
            <input id="password" name="password" type="password"
                   required minlength="12" autocomplete="new-password"
                   placeholder="12 حرفاً على الأقل">

            <label for="password_confirmation">تأكيد كلمة المرور</label>
            <input id="password_confirmation" name="password_confirmation"
                   type="password" required minlength="12"
                   autocomplete="new-password">

            <label class="auth-terms">
                <input type="checkbox" name="terms" value="1" required>
                أوافق على شروط الاستخدام وسياسة الخصوصية.
            </label>

            <button type="submit" class="auth-submit" id="registerButton">
                إنشاء الحساب
            </button>
        </form>

        <p class="auth-switch">
            لديك حساب بالفعل؟
            <a href="{{ route('login') }}">تسجيل الدخول</a>
        </p>
    </div>
</section>



<script>
(() => {
    const form = document.getElementById('registerForm');
    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = document.getElementById('registerButton');
        const message = document.getElementById('registerMessage');

        button.disabled = true;
        button.textContent = 'جارٍ إنشاء الحساب...';
        message.hidden = true;

        try {
            const response = await fetch(@json(route('register.store')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value
                },
                body: JSON.stringify({
                    name: form.name.value,
                    email: form.email.value,
                    password: form.password.value,
                    password_confirmation: form.password_confirmation.value,
                    terms: form.terms.checked ? '1' : ''
                })
            });

            const result = await response.json();

            if (!response.ok) {
                const errors = result.errors || {};
                throw new Error(
                    Object.values(errors).flat()[0] ||
                    result.message ||
                    'تعذر إنشاء الحساب.'
                );
            }

            message.className = 'auth-success';
            message.textContent = result.message || 'تم إنشاء الحساب بنجاح.';
            message.hidden = false;
            form.reset();

            let link = document.getElementById('registerLoginLink');
            if (!link) {
                link = document.createElement('a');
                link.id = 'registerLoginLink';
                link.href = @json(route('login'));
                link.textContent = 'الانتقال إلى تسجيل الدخول';
                link.style.display = 'inline-block';
                link.style.marginTop = '16px';
                link.style.fontWeight = '700';
                message.insertAdjacentElement('afterend', link);
            }
            link.hidden = false;
        } catch (error) {
            message.className = 'auth-alert';
            message.textContent = error.message;
            message.hidden = false;
        } finally {
            button.disabled = false;
            button.textContent = 'إنشاء الحساب';
        }
    });
})();
</script>
@endsection
