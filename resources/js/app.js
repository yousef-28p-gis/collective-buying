
(() => {
    'use strict';

    function initializeStorefront() {

        const menuButton = document.getElementById('mobileMenuButton');
        const navigation = document.getElementById('mainNavigation');

        function closeMenu() {
            if (!menuButton || !navigation) return;

            navigation.classList.remove('open');
            menuButton.setAttribute('aria-expanded', 'false');
            menuButton.setAttribute('aria-label', 'فتح القائمة');
        }

        function openMenu() {
            if (!menuButton || !navigation) return;

            navigation.classList.add('open');
            menuButton.setAttribute('aria-expanded', 'true');
            menuButton.setAttribute('aria-label', 'إغلاق القائمة');
        }

        if (menuButton && navigation) {

            menuButton.addEventListener('click', () => {
                const isOpen =
                    menuButton.getAttribute('aria-expanded') === 'true';

                if (isOpen) {
                    closeMenu();
                } else {
                    openMenu();
                }
            });

            navigation.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', closeMenu);
            });

            document.addEventListener('click', event => {
                if (
                    navigation.classList.contains('open') &&
                    !navigation.contains(event.target) &&
                    !menuButton.contains(event.target)
                ) {
                    closeMenu();
                }
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    closeMenu();
                }
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth > 760) {
                    closeMenu();
                }
            });

        }

        // PRODUCT SEARCH

        const search = document.getElementById('productSearch');
        const grid = document.getElementById('productsGrid');
        const empty = document.getElementById('searchEmpty');

        if (search && grid) {

            const cards = Array.from(
                grid.querySelectorAll('.product-card')
            );

            const normalize = value =>
                (value || '').trim().toLocaleLowerCase('ar');

            function filterProducts(value) {

                const query = normalize(value);
                let visible = 0;

                cards.forEach(card => {

                    const name = normalize(card.dataset.name);
                    const category = normalize(card.dataset.category);

                    const match =
                        !query ||
                        name.includes(query) ||
                        category.includes(query);

                    card.hidden = !match;

                    if (match) visible++;
                });

                if (empty) {
                    empty.hidden = visible !== 0;
                }
            }

            search.addEventListener('input', () => {
                filterProducts(search.value);
            });

            // CATEGORY FILTER

            document.querySelectorAll('.category-chip').forEach(chip => {

                chip.addEventListener('click', event => {

                    event.preventDefault();

                    const category = chip.dataset.category || '';

                    search.value = category;
                    filterProducts(category);

                    document.querySelectorAll('.category-chip')
                        .forEach(item => {
                            item.classList.toggle(
                                'active',
                                item === chip
                            );
                        });

                    document.getElementById('products')
                        ?.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });

                });

            });

            search.addEventListener('search', () => {
                filterProducts(search.value);
            });

        }

    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initializeStorefront,
            { once: true }
        );
    } else {
        initializeStorefront();
    }

})();

