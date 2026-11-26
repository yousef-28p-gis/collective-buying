@extends('layouts.storefront')

@section('title', 'JAMMIBUY | تسوق بذكاء واشترِ معاً')

@section('content')

<section class="hero-section">
    <div class="container hero-grid">

        <div class="hero-content">

            <div class="hero-badge">
                <span class="status-dot"></span>
                مستقبل التسوق الجماعي
            </div>

            <h1>
                عندما نشتري
                <span>معاً،</span>
                نحصل على
                <span class="hero-highlight">فرص أفضل.</span>
            </h1>

            <p class="hero-description">
                اكتشف قوة الشراء الجماعي. انضم إلى مجموعات الشراء،
                وشارك الآخرين في الطلب، واستفد من قوة الكميات
                في تجربة شراء أكثر شفافية وتنظيماً.
            </p>

            <div class="hero-buttons">
                <a href="#groups" class="button button-primary button-large">
                    اكتشف مجموعات الشراء
                    <span>←</span>
                </a>

                <a href="#how-it-works" class="button button-outline button-large">
                    كيف تعمل المنصة؟
                </a>
            </div>

            <div class="hero-trust">
                <span class="trust-icon">✓</span>
                <span>مشاركة واضحة</span>

                <span class="trust-divider"></span>

                <span class="trust-icon">✓</span>
                <span>شفافية في الطلبات</span>

                <span class="trust-divider"></span>

                <span class="trust-icon">✓</span>
                <span>تنظيم مالي وتشغيلي</span>
            </div>

        </div>

        <div class="hero-visual">

            <div class="visual-glow"></div>

            <div class="visual-card visual-main-card">
                <div class="visual-card-top">
                    <span class="visual-label">فكرة JAMMIBUY</span>
                    <span class="visual-live">معاً أفضل</span>
                </div>

                <div class="visual-illustration">
                    <div class="illustration-circle circle-one"></div>
                    <div class="illustration-circle circle-two"></div>
                    <div class="illustration-circle circle-three"></div>

                    <div class="illustration-basket">
                        <span>J</span>
                    </div>

                    <div class="floating-element floating-one">+</div>
                    <div class="floating-element floating-two">✓</div>
                    <div class="floating-element floating-three">↗</div>
                </div>

                <div class="visual-card-bottom">
                    <div>
                        <strong>قوة المجموعة</strong>
                        <span>قيمة أكبر للتعاون</span>
                    </div>
                    <div class="visual-arrow">↗</div>
                </div>
            </div>

            <div class="floating-note note-top">
                <span class="note-icon">🤝</span>
                <div>
                    <strong>نتسوق معاً</strong>
                    <small>قوة في المشاركة</small>
                </div>
            </div>

            <div class="floating-note note-bottom">
                <span class="note-icon">🛍️</span>
                <div>
                    <strong>تجربة أذكى</strong>
                    <small>من الطلب إلى التسليم</small>
                </div>
            </div>

        </div>
    </div>
</section>

<section class="benefits-strip" id="benefits">
    <div class="container benefits-grid">

        <div class="benefit-item">
            <span class="benefit-icon">🛒</span>
            <div>
                <strong>شراء جماعي</strong>
                <small>نجمع الطلبات في مجموعات منظمة</small>
            </div>
        </div>

        <div class="benefit-item">
            <span class="benefit-icon">📊</span>
            <div>
                <strong>وضوح وشفافية</strong>
                <small>تابع تقدم مجموعات الشراء</small>
            </div>
        </div>

        <div class="benefit-item">
            <span class="benefit-icon">🤝</span>
            <div>
                <strong>فرص للجميع</strong>
                <small>منظومة تربط المشترين والموردين</small>
            </div>
        </div>

    </div>
</section>

<section class="section groups-section" id="groups">
    <div class="container">

        <div class="section-heading">
            <div>
                <span class="section-eyebrow">شارك الآخرين</span>
                <h2>مجموعات الشراء</h2>
                <p>اكتشف المجموعات المتاحة وتابع تقدمها.</p>
            </div>

            <span class="section-counter">
                {{ $groups->count() }} مجموعات متاحة
            </span>
        </div>

        @if($groups->isNotEmpty())

            <div class="groups-grid">

                @foreach($groups as $group)

                    @php
                        $target = max((int) $group->target_quantity, 1);
                        $reserved = max((int) $group->reserved_quantity, 0);
                        $progress = min(100, ($reserved / $target) * 100);
                    @endphp

                    <article class="group-card">

                        <div class="group-card-top">
                            <span class="group-status">
                                <span class="status-dot"></span>
                                مفتوحة للمشاركة
                            </span>

                            <span class="group-code">
                                {{ $group->group_code }}
                            </span>
                        </div>

                        <div class="group-product-visual">
                            <span>🛍️</span>
                        </div>

                        <div class="group-card-body">

                            <span class="product-category">
                                {{ $group->product?->category?->name ?? 'منتجات متنوعة' }}
                            </span>

                            <h3>{{ $group->title }}</h3>

                            <p class="group-description">
                                {{ $group->description ?: 'شارك في مجموعة الشراء واستفد من قوة الطلب الجماعي.' }}
                            </p>

                            <div class="group-price">
                                <strong>
                                    {{ number_format((float) $group->unit_price, 2) }}
                                    {{ $group->currency }}
                                </strong>
                                <span>سعر الوحدة</span>
                            </div>

                            <div class="progress-info">
                                <span>تقدم المجموعة</span>
                                <strong>{{ number_format($progress, 0) }}%</strong>
                            </div>

                            <div class="progress-track">
                                <div class="progress-fill"
                                     style="width: {{ $progress }}%"></div>
                            </div>

                            <div class="group-quantities">
                                <span>
                                    المحجوز:
                                    <strong>{{ number_format($reserved) }}</strong>
                                </span>

                                <span>
                                    المستهدف:
                                    <strong>{{ number_format($target) }}</strong>
                                </span>
                            </div>

                            <div class="group-expiry">
                                ينتهي:
                                {{ $group->ends_at?->format('Y-m-d H:i') }}
                            </div>

                        </div>

                    </article>

                @endforeach

            </div>

        @else

            <div class="empty-state">
                <div class="empty-icon">🛍️</div>
                <h3>مجموعات الشراء قيد التجهيز</h3>
                <p>
                    نعمل على تجهيز مجموعات شراء جديدة.
                    ستظهر هنا فور نشرها وإتاحتها للمشاركة.
                </p>
                <span class="empty-state-label">JAMMIBUY · قريباً</span>
            </div>

        @endif

    </div>
</section>

<section class="section products-section" id="products">
    <div class="container">

        <div class="section-heading">
            <div>
                <span class="section-eyebrow">اكتشف المنتجات</span>
                <h2>تصفح المنتجات</h2>
                <p>ابحث عن المنتجات التي تهمك.</p>
            </div>

            <span class="section-counter">
                {{ $products->count() }} منتجات
            </span>
        </div>

        <div class="search-box">
            <span class="search-icon">⌕</span>
            <input
                type="search"
                id="productSearch"
                placeholder="ابحث عن منتج..."
                aria-label="البحث عن منتج">
            <span class="search-shortcut">بحث</span>
        </div>

        @if($categories->isNotEmpty())

            <div class="categories-list">
                @foreach($categories as $category)
                    <a href="#products"
                       class="category-chip"
                       data-category="{{ $category->name }}">
                        {{ $category->name }}
                        <span>{{ $category->products_count }}</span>
                    </a>
                @endforeach
            </div>

        @endif

        @if($products->isNotEmpty())

            <div class="products-grid" id="productsGrid">

                @foreach($products as $product)

                    @php
                        $currentPrice = $product->prices->first();
                    @endphp

                    <article class="product-card"
                             data-name="{{ mb_strtolower($product->name) }}"
                             data-category="{{ mb_strtolower($product->category?->name ?? '') }}">

                        <div class="product-visual">
                            <span>📦</span>
                            <span class="product-unit">{{ $product->unit }}</span>
                        </div>

                        <div class="product-card-content">

                            <span class="product-category">
                                {{ $product->category?->name ?? 'منتجات متنوعة' }}
                            </span>

                            <h3>{{ $product->name }}</h3>

                            <p class="product-description">
                                {{ $product->description ?: 'منتج متاح ضمن كتالوج JAMMIBUY.' }}
                            </p>

                            @if($currentPrice)

                                <div class="product-price">
                                    <strong>
                                        {{ number_format((float) $currentPrice->unit_price, 2) }}
                                        {{ $currentPrice->currency }}
                                    </strong>
                                    <small>سعر الوحدة</small>
                                </div>

                            @else

                                <div class="product-price unavailable">
                                    <strong>السعر غير متاح حالياً</strong>
                                </div>

                            @endif

                            <div class="product-minimum">
                                الحد الأدنى:
                                {{ $product->minimum_order_quantity }}
                                {{ $product->unit }}
                            </div>

                        </div>

                    </article>

                @endforeach

            </div>

            <div class="search-empty" id="searchEmpty" hidden>
                لم نعثر على منتجات تطابق بحثك.
            </div>

        @else

            <div class="empty-state empty-state-light">
                <div class="empty-icon">📦</div>
                <h3>كتالوج المنتجات قيد التجهيز</h3>
                <p>
                    ستظهر المنتجات هنا بمجرد اعتمادها وإتاحتها
                    على المنصة.
                </p>
            </div>

        @endif

    </div>
</section>

<section class="how-section" id="how-it-works">
    <div class="container">

        <div class="center-heading">
            <span class="section-eyebrow">ببساطة ووضوح</span>
            <h2>كيف يعمل الشراء الجماعي؟</h2>
            <p>خطوات واضحة من اكتشاف المنتج حتى اكتمال المجموعة.</p>
        </div>

        <div class="steps-grid">

            <article class="step-card">
                <div class="step-number">01</div>
                <div class="step-icon">🔎</div>
                <h3>اكتشف المنتجات</h3>
                <p>تصفح المنتجات ومجموعات الشراء المتاحة.</p>
            </article>

            <article class="step-card">
                <div class="step-number">02</div>
                <div class="step-icon">🤝</div>
                <h3>انضم إلى مجموعة</h3>
                <p>اختر المجموعة والكمية المناسبة لك.</p>
            </article>

            <article class="step-card">
                <div class="step-number">03</div>
                <div class="step-icon">📈</div>
                <h3>تابع تقدم المجموعة</h3>
                <p>راقب الكميات المحجوزة وحالة المجموعة.</p>
            </article>

            <article class="step-card">
                <div class="step-number">04</div>
                <div class="step-icon">📦</div>
                <h3>تابع طلبك</h3>
                <p>تابع حالة الطلب ومراحل التجهيز والتسليم.</p>
            </article>

        </div>

    </div>
</section>

<section class="closing-section" id="about">
    <div class="container closing-content">
        <div>
            <span class="closing-eyebrow">JAMMIBUY</span>
            <h2>قوة الشراء تبدأ عندما نجتمع.</h2>
            <p>
                منظومة تجمع المشترين والموردين ضمن تجربة
                شراء جماعي منظمة وشفافة.
            </p>
        </div>

        <a href="#groups" class="button button-white button-large">
            اكتشف المنصة
            <span>←</span>
        </a>
    </div>
</section>

@endsection
