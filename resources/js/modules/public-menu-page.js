export function initPublicMenuPage() {
    const revealItems = Array.from(document.querySelectorAll('[data-reveal]'));
    const shouldObserveRevealItems = revealItems.length > 0 && revealItems.length <= 120;

    if ('IntersectionObserver' in window && shouldObserveRevealItems) {
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            });
        }, {
            threshold: 0.16,
            rootMargin: '0px 0px -8% 0px',
        });

        revealItems.forEach((item) => revealObserver.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    const categoryLinks = Array.from(document.querySelectorAll('[data-category-link]'));
    const categorySections = Array.from(document.querySelectorAll('[data-category-section]'));

    if ('IntersectionObserver' in window && categoryLinks.length > 0 && categorySections.length > 0 && categorySections.length <= 40) {
        const setActiveCategory = (categoryId) => {
            categoryLinks.forEach((link) => {
                link.classList.toggle('is-active', link.dataset.categoryLink === categoryId);
            });
        };

        const categoryObserver = new IntersectionObserver((entries) => {
            const visibleSection = entries
                .filter((entry) => entry.isIntersecting)
                .sort((left, right) => right.intersectionRatio - left.intersectionRatio)[0];

            if (!visibleSection) {
                return;
            }

            setActiveCategory(visibleSection.target.dataset.categorySection || '');
        }, {
            rootMargin: '-18% 0px -52% 0px',
            threshold: [0.2, 0.35, 0.6],
        });

        categorySections.forEach((section) => categoryObserver.observe(section));

        const firstCategoryId = categorySections[0]?.dataset.categorySection;

        if (firstCategoryId) {
            setActiveCategory(firstCategoryId);
        }
    }

    document.querySelectorAll('[data-promotion-carousel]').forEach((carousel) => {
        if (carousel.dataset.bound === 'true') {
            return;
        }

        carousel.dataset.bound = 'true';

        const track = carousel.querySelector('[data-promotion-carousel-track]');
        const prevButton = carousel.querySelector('[data-promotion-carousel-prev]');
        const nextButton = carousel.querySelector('[data-promotion-carousel-next]');
        const slides = Array.from(carousel.querySelectorAll('[data-carousel-slide-shape]'));

        if (!track || !prevButton || !nextButton || slides.length === 0) {
            return;
        }

        let autoplayId = null;

        const getCurrentSlideIndex = () => {
            const trackLeft = track.getBoundingClientRect().left;
            let closestIndex = 0;
            let closestDistance = Number.POSITIVE_INFINITY;

            slides.forEach((slide, index) => {
                const slideLeft = slide.getBoundingClientRect().left;
                const distance = Math.abs(slideLeft - trackLeft);

                if (distance < closestDistance) {
                    closestDistance = distance;
                    closestIndex = index;
                }
            });

            return closestIndex;
        };

        const scrollToSlide = (index) => {
            const totalSlides = slides.length;

            if (totalSlides === 0) {
                return;
            }

            const normalizedIndex = ((index % totalSlides) + totalSlides) % totalSlides;
            const targetSlide = slides[normalizedIndex];

            if (!targetSlide) {
                return;
            }

            track.scrollTo({
                left: targetSlide.offsetLeft,
                behavior: 'smooth',
            });
        };

        const updateControls = () => {
            const totalSlides = slides.length;

            if (totalSlides <= 1) {
                prevButton.disabled = true;
                nextButton.disabled = true;
                return;
            }

            prevButton.disabled = false;
            nextButton.disabled = false;
        };

        const goToAdjacentSlide = (direction) => {
            const currentIndex = getCurrentSlideIndex();
            scrollToSlide(currentIndex + direction);
        };

        const stopAutoplay = () => {
            if (autoplayId !== null) {
                window.clearInterval(autoplayId);
                autoplayId = null;
            }
        };

        const startAutoplay = () => {
            stopAutoplay();

            if (slides.length <= 1) {
                return;
            }

            autoplayId = window.setInterval(() => {
                goToAdjacentSlide(1);
            }, 4500);
        };

        prevButton.addEventListener('click', () => {
            stopAutoplay();
            goToAdjacentSlide(-1);
            startAutoplay();
        });
        nextButton.addEventListener('click', () => {
            stopAutoplay();
            goToAdjacentSlide(1);
            startAutoplay();
        });
        track.addEventListener('scroll', updateControls, { passive: true });
        track.addEventListener('mouseenter', stopAutoplay);
        track.addEventListener('mouseleave', startAutoplay);
        carousel.addEventListener('focusin', stopAutoplay);
        carousel.addEventListener('focusout', startAutoplay);
        window.addEventListener('resize', updateControls);

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stopAutoplay();
                return;
            }

            startAutoplay();
        });

        updateControls();
        startAutoplay();
    });

    const root = document.querySelector('[data-public-menu-root]');

    if (!root || root.dataset.bound === 'true') {
        return;
    }

    root.dataset.bound = 'true';

    const tableQR = root.dataset.tableQr;
    const orderUrl = root.dataset.orderUrl;

    if (!tableQR || !orderUrl) {
        return;
    }

    let cart = [];

    const cartPanel = document.getElementById('cart-panel');
    const cartOverlay = document.getElementById('cart-overlay');
    const cartToggle = document.getElementById('cart-toggle');
    const cartClose = document.getElementById('cart-close');
    const cartCount = document.getElementById('cart-count');
    const cartItems = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');
    const sendOrderBtn = document.getElementById('send-order');
    const successModal = document.getElementById('success-modal');
    const orderNumber = document.getElementById('order-number');

    function updateCart() {
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        cartCount.textContent = String(totalItems);

        if (cart.length === 0) {
            cartItems.innerHTML = '<p class="text-center text-stone-500 text-sm py-8">Tu carrito está vacío</p>';
            sendOrderBtn.disabled = true;
        } else {
            cartItems.innerHTML = cart.map((item, index) => `
                <div class="flex items-start gap-3 py-3 border-b border-stone-100 last:border-0">
                    <div class="flex-1 min-w-0">
                        <h4 class="font-medium text-stone-900 text-sm">${item.name}</h4>
                        <p class="text-sm text-stone-600">S/ ${item.price.toFixed(2)}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" data-cart-action="decrease" data-index="${index}" class="w-7 h-7 flex items-center justify-center bg-stone-100 hover:bg-stone-200 rounded-full transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                            </svg>
                        </button>
                        <span class="w-8 text-center font-medium">${item.quantity}</span>
                        <button type="button" data-cart-action="increase" data-index="${index}" class="w-7 h-7 flex items-center justify-center bg-blue-100 hover:bg-blue-200 text-blue-600 rounded-full transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                        </button>
                    </div>
                    <button type="button" data-cart-action="remove" data-index="${index}" class="text-red-500 hover:text-red-700 p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            `).join('');
            sendOrderBtn.disabled = false;
        }

        const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        cartTotal.textContent = `S/ ${total.toFixed(2)}`;
    }

    function animateAddButton(button) {
        const originalHTML = button.innerHTML;
        button.innerHTML = '<svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';
        button.classList.add('bg-green-600');
        button.classList.remove('bg-blue-600');

        setTimeout(() => {
            button.innerHTML = originalHTML;
            button.classList.remove('bg-green-600');
            button.classList.add('bg-blue-600');
        }, 600);
    }

    function addToCart(productCard, triggerButton) {
        const itemType = productCard.dataset.itemType || 'product';
        const productId = Number(productCard.dataset.productId || '0');
        const comboId = Number(productCard.dataset.comboId || '0');
        const name = productCard.dataset.itemName || '';
        const price = Number.parseFloat(productCard.dataset.itemPrice || '0');
        const existingItem = cart.find((item) => item.item_type === itemType && ((itemType === 'combo' && item.combo_id === comboId) || (itemType === 'product' && item.product_id === productId)));

        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            cart.push({
                item_type: itemType,
                product_id: productId,
                combo_id: comboId,
                name,
                price,
                quantity: 1,
                notes: '',
            });
        }

        updateCart();
        animateAddButton(triggerButton);
    }

    function closeCart() {
        cartPanel.classList.add('translate-y-full');
        cartOverlay.classList.add('opacity-0', 'pointer-events-none');
    }

    function showSuccessModal(number) {
        orderNumber.textContent = number;
        successModal.classList.remove('opacity-0', 'pointer-events-none');
        successModal.querySelector('.bg-white').classList.remove('scale-95');
        successModal.querySelector('.bg-white').classList.add('scale-100');
    }

    function closeSuccessModal() {
        successModal.classList.add('opacity-0', 'pointer-events-none');
        successModal.querySelector('.bg-white').classList.add('scale-95');
    }

    async function sendOrder() {
        if (cart.length === 0) {
            return;
        }

        sendOrderBtn.disabled = true;
        sendOrderBtn.textContent = 'Enviando...';

        try {
            const response = await fetch(orderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    table_qr: tableQR,
                    items: cart.map((item) => ({
                        item_type: item.item_type,
                        product_id: item.product_id,
                        combo_id: item.combo_id,
                        quantity: item.quantity,
                        notes: item.notes,
                    })),
                }),
            });

            const data = await response.json();

            if (data.success) {
                showSuccessModal(data.order_number);
                cart = [];
                updateCart();
                closeCart();
                return;
            }

            window.showAppToast?.({ type: 'error', message: `Error: ${data.message}` });
        } catch (error) {
            console.error(error);
            window.showAppToast?.({ type: 'error', message: 'Error al enviar el pedido. Por favor intenta de nuevo.' });
        } finally {
            sendOrderBtn.disabled = false;
            sendOrderBtn.textContent = 'Enviar Pedido';
        }
    }

    cartToggle?.addEventListener('click', () => {
        cartPanel.classList.remove('translate-y-full');
        cartOverlay.classList.remove('opacity-0', 'pointer-events-none');
    });

    cartClose?.addEventListener('click', closeCart);
    cartOverlay?.addEventListener('click', closeCart);
    sendOrderBtn?.addEventListener('click', sendOrder);

    root.addEventListener('click', (event) => {
        const addButton = event.target.closest('[data-add-to-cart]');
        if (addButton) {
            const productCard = addButton.closest('[data-item-type]');
            if (productCard) {
                addToCart(productCard, addButton);
            }
            return;
        }

        const successClose = event.target.closest('[data-close-success-modal]');
        if (successClose) {
            closeSuccessModal();
            return;
        }

        const cartActionButton = event.target.closest('[data-cart-action]');
        if (!cartActionButton) {
            return;
        }

        const index = Number(cartActionButton.dataset.index);
        if (Number.isNaN(index) || !cart[index]) {
            return;
        }

        switch (cartActionButton.dataset.cartAction) {
            case 'increase':
                cart[index].quantity += 1;
                break;
            case 'decrease':
                if (cart[index].quantity > 1) {
                    cart[index].quantity -= 1;
                }
                break;
            case 'remove':
                cart.splice(index, 1);
                break;
            default:
                return;
        }

        updateCart();
    });

    updateCart();
}
