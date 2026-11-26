@extends('layouts.storefront')

@section('title', 'من نحن | JAMMIBUY')

@section('content')

<div class="jb-page jb-about">

    <section class="jb-hero">
        <div class="jb-container jb-hero-grid">

            <div class="jb-hero-copy">

                <span class="jb-eyebrow">
                    <span class="jb-eyebrow-dot"></span>
                    قوة الجماعة تصنع الفرق
                </span>

                <h1>
                    معاً نستطيع أن
                    <span>نشتري بشكل أفضل.</span>
                </h1>

                <p>
                    JAMMIBUY منصة للشراء الجماعي تجمع المشترين
                    والموردين في تجربة واحدة، وتمنح الأفراد فرصة
                    الاستفادة من قوة الطلب الجماعي.
                </p>

                <div class="jb-hero-actions">
                    <a href="{{ route('storefront.home') }}#groups"
                       class="jb-btn jb-btn-primary">
                        اكتشف مجموعات الشراء
                        <span aria-hidden="true">←</span>
                    </a>

                    <a href="{{ route('storefront.how-it-works') }}"
                       class="jb-btn jb-btn-ghost">
                        كيف تعمل المنصة؟
                    </a>
                </div>

            </div>

            <div class="jb-hero-visual">
                <div style="width:100%;max-width:430px;text-align:center">

                    <div style="
                        width:110px;height:110px;
                        display:flex;align-items:center;justify-content:center;
                        margin:0 auto 25px;
                        border-radius:30px;
                        background:#123d30;color:#c7e8a0;
                        font-size:48px;font-weight:900;
                        box-shadow:0 18px 40px rgba(18,61,48,.2)">
                        J
                    </div>

                    <h2 style="font-size:30px;font-weight:900;margin-bottom:12px">
                        JAMMIBUY
                    </h2>

                    <p style="font-size:16px">
                        قوة الشراء تبدأ عندما نجتمع.
                    </p>

                    <div style="
                        display:grid;grid-template-columns:repeat(3,1fr);
                        gap:10px;margin-top:28px">

                        <div style="padding:17px 8px;background:#fff;border-radius:15px">
                            <strong style="display:block;color:#123d30">المشتري</strong>
                            <small>يشارك</small>
                        </div>

                        <div style="padding:17px 8px;background:#fff;border-radius:15px">
                            <strong style="display:block;color:#123d30">المجموعة</strong>
                            <small>تتعاون</small>
                        </div>

                        <div style="padding:17px 8px;background:#fff;border-radius:15px">
                            <strong style="display:block;color:#123d30">المورد</strong>
                            <small>يوفر</small>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </section>

    <section class="jb-section">
        <div class="jb-container">

            <div class="jb-section-heading">
                <div>
                    <span class="jb-kicker">من نحن</span>
                    <h2>فكرة بسيطة،<br><span>بإمكانات كبيرة.</span></h2>
                </div>

                <p>
                    نؤمن أن التعاون يمكن أن يفتح فرصاً جديدة
                    أمام المستهلكين والموردين والمشاريع الصغيرة.
                    لذلك نبني منصة تجعل المشاركة أكثر وضوحاً وتنظيماً.
                </p>
            </div>

            <div class="jb-feature-grid">

                <article class="jb-feature-card">
                    <div class="jb-icon">◎</div>
                    <h3>رؤيتنا</h3>
                    <p>
                        بناء بيئة شراء جماعي موثوقة تسهّل التعاون
                        بين الأفراد وتدعم الوصول إلى فرص شراء أفضل.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">↗</div>
                    <h3>رسالتنا</h3>
                    <p>
                        تنظيم الطلب الجماعي وربط المشترين بالموردين
                        من خلال تجربة رقمية واضحة وسهلة الاستخدام.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">◇</div>
                    <h3>هدفنا</h3>
                    <p>
                        المساهمة في دعم المشاريع الصغيرة وفتح فرص
                        للمشاركة الاقتصادية والعمل والتعاون.
                    </p>
                </article>

            </div>
        </div>
    </section>

    <section class="jb-section" style="background:#f5f8f5">
        <div class="jb-container">

            <div class="jb-section-heading">
                <div>
                    <span class="jb-kicker">مبادئنا</span>
                    <h2>ما الذي <span>نؤمن به؟</span></h2>
                </div>
                <p>
                    نريد أن تكون تجربة الشراء الجماعي مفهومة
                    وعادلة وقائمة على معلومات واضحة.
                </p>
            </div>

            <div class="jb-feature-grid">

                <article class="jb-feature-card">
                    <div class="jb-icon">✓</div>
                    <h3>الشفافية</h3>
                    <p>
                        توضيح تفاصيل المنتجات والأسعار والكميات
                        وشروط المشاركة قبل اتخاذ القرار.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">♧</div>
                    <h3>التعاون</h3>
                    <p>
                        جمع الطلبات الفردية ضمن مجموعات منظمة
                        تحقق الاستفادة من قوة المشاركة.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">⌂</div>
                    <h3>دعم الاقتصاد المحلي</h3>
                    <p>
                        إتاحة فرص أوسع للموردين والمشاريع الصغيرة
                        للوصول إلى المشترين.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">◇</div>
                    <h3>سهولة الاستخدام</h3>
                    <p>
                        تصميم تجربة رقمية بسيطة تساعد المستخدم
                        على فهم خطوات الشراء والمشاركة.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">◎</div>
                    <h3>المسؤولية</h3>
                    <p>
                        الاهتمام بحقوق المشاركين وتوضيح الالتزامات
                        والإجراءات المرتبطة بالطلبات.
                    </p>
                </article>

                <article class="jb-feature-card">
                    <div class="jb-icon">↗</div>
                    <h3>التطوير المستمر</h3>
                    <p>
                        تحسين المنصة وخدماتها بناءً على احتياجات
                        المستخدمين وتجربتهم.
                    </p>
                </article>

            </div>
        </div>
    </section>

    <section class="jb-section">
        <div class="jb-container">

            <div class="jb-cta">
                <h2>قوة الجماعة تبدأ بمشاركتك.</h2>
                <p>
                    اكتشف مجموعات الشراء وتعرّف على المنتجات
                    المتاحة وشروط كل مجموعة.
                </p>

                <a href="{{ route('storefront.home') }}#groups"
                   class="jb-btn jb-btn-light">
                    استكشف مجموعات الشراء
                    <span aria-hidden="true">←</span>
                </a>
            </div>

        </div>
    </section>

</div>

@endsection
