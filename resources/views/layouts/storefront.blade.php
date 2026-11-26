<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#103b2d">
    <meta name="description"
          content="JAMMIBUY - تسوق بذكاء من خلال قوة الشراء الجماعي.">

    <title>@yield('title', 'JAMMIBUY | الشراء الجماعي الذكي')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="storefront-body">

<header class="site-header">
    <div class="container header-inner">

        <a href="/" class="brand" aria-label="JAMMIBUY الرئيسية">
            <span class="brand-symbol">J</span>
            <span class="brand-name">JAMMI<span>BUY</span></span>
        </a>

        <button type="button"
                class="mobile-menu-button"
                id="mobileMenuButton"
                aria-label="فتح القائمة"
                aria-controls="mainNavigation"
                aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNavigation">
            <a href="/" class="nav-link active">الرئيسية</a>
            <a href="#groups" class="nav-link">مجموعات الشراء</a>
            <a href="#products" class="nav-link">المنتجات</a>
            <a href="#how-it-works" class="nav-link">كيف تعمل المنصة؟</a>
        </nav>

        <div class="header-actions">
    @auth
        <a href="{{ route('account.pages.profile') }}" class="nav-account-link">
            <span class="nav-account-icon">👤</span>
            <span>حسابي</span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="nav-logout-form">
            @csrf
            <button type="submit" class="nav-login-link">تسجيل الخروج</button>
        </form>
    @else
        <a href="{{ route('login') }}" class="nav-login-link">تسجيل الدخول</a>
        <a href="{{ route('register') }}" class="nav-register-link">إنشاء حساب</a>
    @endauth
</div>

    </div>
</header>

<main>
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-main">

        <div class="footer-brand">
            <a href="/" class="brand brand-footer">
                <span class="brand-symbol">J</span>
                <span class="brand-name">JAMMI<span>BUY</span></span>
            </a>

            <p>
                قوة الشراء الجماعي تمنح الجميع فرصة أفضل.
                نجمع الطلبات لنصنع تجربة شراء أكثر ذكاءً وشفافية.
            </p>
        </div>

        <div class="footer-column">
            <h3>اكتشف المنصة</h3>
            <a href="{{ route('storefront.home') }}#groups">مجموعات الشراء</a>
            <a href="{{ route('storefront.home') }}#products">المنتجات</a>
            <a href="{{ route('storefront.how-it-works') }}">كيف يعمل الشراء الجماعي؟</a>
        </div>

        <div class="footer-column">
            <h3>JAMMIBUY</h3>
            <a href="{{ route('storefront.about') }}">من نحن</a>
            <a href="{{ route('storefront.faq') }}">الأسئلة الشائعة</a>
            <a href="{{ route('storefront.how-it-works') }}">طريقة الاستخدام</a>
        </div>

        <div class="footer-column">
            <h3>حسابك</h3>
            @guest
                <a href="{{ route('login') }}">تسجيل الدخول</a>
                <a href="{{ route('register') }}">إنشاء حساب جديد</a>
            @else
                <a href="{{ route('account.pages.profile') }}">الملف الشخصي</a>
                <a href="{{ route('account.pages.notifications') }}">الإشعارات</a>
                <a href="{{ route('account.pages.preferences') }}">تفضيلات الإشعارات</a>
            @endguest
        </div>

        <div class="footer-column">
            <h3>تواصل معنا</h3>
            <p>نسعى لبناء تجربة شراء جماعي موثوقة.</p>
        </div>

    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>© {{ date('Y') }} JAMMIBUY. جميع الحقوق محفوظة.</span>
            <span>الشراء الذكي يبدأ معاً.</span>
        </div>
    </div>
</footer>

</body>
</html>
