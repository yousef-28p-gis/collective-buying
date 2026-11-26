@extends('layouts.storefront')

@section('title', 'كيف يعمل الشراء الجماعي؟ | JAMMIBUY')

@section('content')

<div class="jb-page jb-how">

    <section class="jb-subhero">
        <div class="jb-container jb-subhero-inner">

            <span class="jb-kicker">تجربة واضحة من البداية للنهاية</span>

            <h1>
                الشراء الجماعي،
                <br>
                <span>بخطوات أبسط.</span>
            </h1>

            <p>
                تعرّف على طريقة المشاركة في مجموعات الشراء،
                وافهم رحلة الطلب من اكتشاف المنتج وحتى التسليم.
            </p>

        </div>
    </section>

    <section class="jb-section">
        <div class="jb-container">

            <div class="jb-section-heading">
                <div>
                    <span class="jb-kicker">رحلة المشتري</span>
                    <h2>ست خطوات<br><span>لتجربة منظمة.</span></h2>
                </div>

                <p>
                    لكل مجموعة تفاصيلها وشروطها الخاصة.
                    اطلع عليها قبل المشاركة لتعرف السعر والكمية
                    والمدة المطلوبة.
                </p>
            </div>

            <div class="jb-timeline">

                <article class="jb-step-card">
                    <div class="jb-number">01</div>
                    <h3>اكتشف المنتجات</h3>
                    <p>
                        تصفح المنتجات المتاحة وتعرّف على مواصفاتها
                        وفئاتها والمعلومات التي يقدمها المورد.
                    </p>
                </article>

                <article class="jb-step-card">
                    <div class="jb-number">02</div>
                    <h3>اختر مجموعة الشراء</h3>
                    <p>
                        افتح المجموعة المناسبة لك، وراجع سعر الوحدة
                        والكمية المستهدفة والحدود الزمنية وشروط المشاركة.
                    </p>
                </article>

                <article class="jb-step-card">
                    <div class="jb-number">03</div>
                    <h3>حدد الكمية</h3>
                    <p>
                        اختر الكمية التي تحتاجها ضمن الحدود المسموح بها
                        في المجموعة، وراجع تفاصيل مشاركتك.
                    </p>
                </article>

                <article class="jb-step-card">
                    <div class="jb-number">04</div>
                    <h3>أكد مشاركتك</h3>
                    <p>
                        راجع ملخص الطلب والشروط والإجمالي،
                        ثم اتبع خطوات تأكيد المشاركة التي تعرضها المنصة.
                    </p>
                </article>

                <article class="jb-step-card">
                    <div class="jb-number">05</div>
                    <h3>تابع تقدم المجموعة</h3>
                    <p>
                        تابع حالة المجموعة والكمية المحجوزة
                        والتحديثات المتعلقة بالطلب وفق المعلومات المتاحة.
                    </p>
                </article>

                <article class="jb-step-card">
                    <div class="jb-number">06</div>
                    <h3>تابع تنفيذ الطلب والتسليم</h3>
                    <p>
                        عند اكتمال إجراءات المجموعة، تابع حالة الطلب
                        وتعليمات الاستلام أو التسليم التي تظهر لك.
                    </p>
                </article>

            </div>

        </div>
    </section>

    <section class="jb-section" style="background:#f5f8f5">
        <div class="jb-container">

            <div class="jb-section-heading">
                <div>
                    <span class="jb-kicker">ماذا يجب أن تعرف؟</span>
                    <h2>قبل أن <span>تنضم إلى مجموعة.</span></h2>
                </div>

                <p>
                    اتخاذ قرار واضح يبدأ بمعرفة تفاصيل المجموعة
                    ومراجعة شروطها.
                </p>
            </div>

            <div class="jb-feature-grid">

                <article class="jb-feature-card">
                    <div class="jb-icon">₪</div>
                    <h3>السعر</h3>
                    <p>
                        راجع سعر الوحدة والعملة والإجمالي المتوقع
                        قبل تأكيد مشاركتك.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">▦</div>
                    <h3>الكمية</h3>
                    <p>
                        تحقق من الحد الأدنى والكمية المستهدفة
                        والحد الأعلى إن وجد.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">◷</div>
                    <h3>المدة</h3>
                    <p>
                        انتبه إلى تاريخ بداية المجموعة ونهايتها
                        والحالة الحالية للمشاركة.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">✓</div>
                    <h3>الشروط</h3>
                    <p>
                        اقرأ شروط الإلغاء والاسترداد والدفع
                        المعروضة للمجموعة قبل الالتزام.
                    </p>
                </article>

            </div>
        </div>
    </section>

    <section class="jb-section">
        <div class="jb-container">

            <div class="jb-cta">
                <h2>هل أنت مستعد لاكتشاف المجموعات؟</h2>
                <p>
                    ابدأ بتصفح المنتجات المتاحة واختر المجموعة
                    التي تتناسب مع احتياجاتك.
                </p>

                <a href="{{ route('storefront.home') }}#groups"
                   class="jb-btn jb-btn-light">
                    اكتشف مجموعات الشراء
                    <span aria-hidden="true">←</span>
                </a>
            </div>

        </div>
    </section>

</div>

@endsection
