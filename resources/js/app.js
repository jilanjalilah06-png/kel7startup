const installButtons = document.querySelectorAll('[data-install-app]');
const installMessage = document.querySelector('[data-install-message]');
const installHelp = document.querySelector('[data-install-help]');
let deferredInstallPrompt = null;
let installMessageTimeout;

function showInstallMessage(message) {
    if (!installMessage) {
        return;
    }

    installMessage.textContent = message;
    installMessage.classList.add('is-visible');
    window.clearTimeout(installMessageTimeout);
    installMessageTimeout = window.setTimeout(() => {
        installMessage.classList.remove('is-visible');
    }, 5000);
}

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    installButtons.forEach((button) => {
        button.hidden = true;
    });
    showInstallMessage('Reloop berhasil ditambahkan ke perangkatmu.');
});

installButtons.forEach((button) => {
    button.addEventListener('click', async () => {
        if (!deferredInstallPrompt) {
            const message = /iphone|ipad|ipod/i.test(navigator.userAgent)
                ? 'Di Safari, ketuk Bagikan lalu pilih “Tambahkan ke Layar Utama”.'
                : 'Di Android, buka menu browser lalu pilih “Tambahkan ke layar utama” atau “Install app”.';

            if (installHelp) {
                installHelp.textContent = message;
            }

            showInstallMessage(message);

            return;
        }

        const installPrompt = deferredInstallPrompt;
        deferredInstallPrompt = null;

        await installPrompt.prompt();
        const choice = await installPrompt.userChoice;

        if (choice.outcome === 'accepted') {
            showInstallMessage('Reloop sedang dipasang. Cek layar utama perangkatmu.');
        }
    });
});

if ('serviceWorker' in navigator) {
    const workerUrl = document.querySelector('meta[name="service-worker"]')?.content;

    if (workerUrl) {
        navigator.serviceWorker.register(workerUrl).catch((error) => {
            console.error('Reloop service worker registration failed.', error);
        });
    }
}

const cartRoot = document.querySelector('[data-header-cart]');
const cartToggle = document.querySelector('[data-cart-toggle]');
const cartPanel = document.querySelector('[data-cart-panel]');
const cartItemsContainer = document.querySelector('[data-cart-items]');
const cartCountBadge = document.querySelector('[data-cart-count]');
const cartTotalLabel = document.querySelector('[data-cart-total-label]');
const cartSubtotal = document.querySelector('[data-cart-subtotal]');
const cartEmptyMessage = document.querySelector('[data-cart-empty]');
const cartFooter = document.querySelector('[data-cart-footer]');
const cartStorageKey = cartRoot ? `reloop-cart-${cartRoot.dataset.userId ?? 'guest'}` : null;
let cartItems = [];

function saveCart() {
    if (!cartStorageKey) {
        return;
    }

    try {
        localStorage.setItem(cartStorageKey, JSON.stringify(cartItems));
    } catch (error) {
        console.error('Reloop cart could not be saved.', error);
        showInstallMessage('Keranjang tidak dapat disimpan di perangkat ini.');
    }
}

function renderCart() {
    if (!cartItemsContainer || !cartCountBadge || !cartTotalLabel || !cartEmptyMessage || !cartFooter || !cartSubtotal || !cartToggle) {
        return;
    }

    cartItemsContainer.replaceChildren();
    const itemCount = cartItems.reduce((total, item) => total + item.qty, 0);
    const subtotal = cartItems.reduce((total, item) => total + item.price * item.qty, 0);

    cartItems.forEach((item) => {
        const row = document.createElement('article');
        row.className = 'cart-item';

        const image = document.createElement(item.image ? 'img' : 'span');
        image.className = 'cart-item-image';
        if (item.image) {
            image.src = item.image;
            image.alt = '';
            image.loading = 'lazy';
        } else {
            image.textContent = '♻';
            image.setAttribute('aria-hidden', 'true');
        }

        const details = document.createElement('div');
        details.className = 'cart-item-details';

        const productLink = document.createElement('a');
        productLink.href = item.url;
        productLink.textContent = item.name;

        const price = document.createElement('strong');
        price.textContent = `Rp${(item.price * item.qty).toLocaleString('id-ID')}`;

        const quantity = document.createElement('span');
        quantity.className = 'cart-item-quantity';
        quantity.textContent = `Jumlah: ${item.qty}`;

        const controls = document.createElement('div');
        controls.className = 'cart-item-controls';

        const decreaseButton = document.createElement('button');
        decreaseButton.type = 'button';
        decreaseButton.dataset.cartAction = 'decrease';
        decreaseButton.dataset.productId = item.id;
        decreaseButton.setAttribute('aria-label', `Kurangi ${item.name}`);
        decreaseButton.textContent = '−';

        const increaseButton = document.createElement('button');
        increaseButton.type = 'button';
        increaseButton.dataset.cartAction = 'increase';
        increaseButton.dataset.productId = item.id;
        increaseButton.setAttribute('aria-label', `Tambah ${item.name}`);
        increaseButton.textContent = '+';

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.dataset.cartAction = 'remove';
        removeButton.dataset.productId = item.id;
        removeButton.textContent = 'Hapus';

        controls.append(decreaseButton, quantity, increaseButton, removeButton);

        const checkoutLink = document.createElement('a');
        checkoutLink.className = 'cart-item-checkout';
        checkoutLink.href = `${item.checkoutUrl}${item.checkoutUrl.includes('?') ? '&' : '?'}qty=${item.qty}`;
        checkoutLink.textContent = 'Checkout';

        details.append(productLink, price, controls, checkoutLink);
        row.append(image, details);
        cartItemsContainer.append(row);
    });

    cartCountBadge.textContent = itemCount > 99 ? '99+' : String(itemCount);
    cartCountBadge.hidden = itemCount === 0;
    cartTotalLabel.textContent = `${itemCount.toLocaleString('id-ID')} barang`;
    cartToggle.setAttribute('aria-label', `Keranjang belanja, ${itemCount} barang`);
    cartEmptyMessage.hidden = cartItems.length > 0;
    cartFooter.hidden = cartItems.length === 0;
    cartSubtotal.textContent = `Rp${subtotal.toLocaleString('id-ID')}`;
}

if (cartStorageKey) {
    try {
        const savedCart = JSON.parse(localStorage.getItem(cartStorageKey) ?? '[]');

        if (Array.isArray(savedCart)) {
            cartItems = savedCart.filter((item) => item
                && typeof item.id === 'string'
                && typeof item.name === 'string'
                && Number.isFinite(Number(item.price))
                && Number(item.price) >= 0
                && Number.isInteger(Number(item.qty))
                && Number(item.qty) > 0
                && Number.isInteger(Number(item.stock))
                && Number(item.stock) >= Number(item.qty)
                && typeof item.url === 'string'
                && typeof item.checkoutUrl === 'string')
                .map((item) => ({
                    ...item,
                    price: Number(item.price),
                    qty: Number(item.qty),
                    stock: Number(item.stock),
                    image: typeof item.image === 'string' ? item.image : '',
                }));
        } else {
            console.error('Reloop cart data is invalid; starting with an empty cart.');
        }
    } catch (error) {
        console.error('Reloop cart could not be loaded.', error);
    }

    renderCart();
}

cartToggle?.addEventListener('click', () => {
    if (!cartPanel) {
        return;
    }

    const isExpanded = cartToggle.getAttribute('aria-expanded') === 'true';
    cartToggle.setAttribute('aria-expanded', String(!isExpanded));
    cartPanel.hidden = isExpanded;
});

document.addEventListener('click', (event) => {
    if (cartRoot && cartPanel && cartToggle && !cartRoot.contains(event.target)) {
        cartPanel.hidden = true;
        cartToggle.setAttribute('aria-expanded', 'false');
    }
});

document.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-add-to-cart]');

    if (addButton) {
        const product = addButton.closest('[data-cart-product]');
        const message = product?.querySelector('[data-cart-action-message]');
        const productId = product?.dataset.productId;

        if (!product || !productId || !cartStorageKey) {
            return;
        }

        const existingItem = cartItems.find((item) => item.id === productId);

        if (existingItem) {
            if (existingItem.qty >= Number(product.dataset.productStock ?? 0)) {
                if (message) {
                    message.textContent = 'Jumlah di keranjang sudah mencapai stok yang tersedia.';
                    message.hidden = false;
                }

                return;
            }

            existingItem.qty += 1;
        } else {
            cartItems.push({
                id: productId,
                name: product.dataset.productName ?? '',
                price: Number(product.dataset.productPrice ?? 0),
                stock: Number(product.dataset.productStock ?? 0),
                url: product.dataset.productUrl ?? window.location.href,
                checkoutUrl: product.dataset.productCheckoutUrl ?? window.location.href,
                image: product.dataset.productImage ?? '',
                qty: 1,
            });
        }

        saveCart();
        renderCart();
        if (message) {
            message.textContent = 'Produk ditambahkan ke keranjang.';
            message.hidden = false;
        }

        return;
    }

    const actionButton = event.target.closest('[data-cart-action]');

    if (!actionButton) {
        return;
    }

    const cartItem = cartItems.find((item) => item.id === actionButton.dataset.productId);

    if (!cartItem) {
        return;
    }

    if (actionButton.dataset.cartAction === 'increase') {
        if (cartItem.qty < cartItem.stock) {
            cartItem.qty += 1;
        }
    } else if (actionButton.dataset.cartAction === 'decrease' && cartItem.qty > 1) {
        cartItem.qty -= 1;
    } else {
        cartItems = cartItems.filter((item) => item.id !== cartItem.id);
    }

    saveCart();
    renderCart();
});

const searchInput = document.querySelector('[data-product-search]');
const productCards = [...document.querySelectorAll('[data-product-card]')];
const emptySearchMessage = document.querySelector('[data-empty-search]');
const categoryButtons = document.querySelectorAll('[data-category-filter]');
const searchDiscovery = document.querySelector('[data-search-discovery]');
const searchHistoryList = document.querySelector('[data-search-history]');
const searchHistoryEmpty = document.querySelector('[data-search-history-empty]');
const searchHistoryStorageKey = 'reloop-search-history';
const resultCount = document.querySelector('[data-product-result-count]');
let activeCategory = 'all';
let budgetOnly = false;
let searchHistory = [];

try {
    const storedSearchHistory = JSON.parse(localStorage.getItem(searchHistoryStorageKey) ?? '[]');

    if (Array.isArray(storedSearchHistory)) {
        searchHistory = storedSearchHistory.filter((term) => typeof term === 'string').slice(0, 5);
    } else {
        console.error('Reloop search history is invalid; starting with an empty history.');
    }
} catch (error) {
    console.error('Reloop search history could not be loaded.', error);
}

function renderSearchHistory() {
    if (!searchHistoryList) {
        return;
    }

    searchHistoryList.replaceChildren();

    searchHistory.forEach((term) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.searchSuggestion = term;
        button.className = 'search-history-chip';
        button.textContent = `${term} ×`;
        searchHistoryList.append(button);
    });

    if (searchHistoryEmpty) {
        searchHistoryEmpty.hidden = searchHistory.length > 0;
    }
}

function rememberSearch(term) {
    const normalizedTerm = term.trim();

    if (!normalizedTerm) {
        return;
    }

    searchHistory = [normalizedTerm, ...searchHistory.filter((historyTerm) => historyTerm.toLocaleLowerCase('id') !== normalizedTerm.toLocaleLowerCase('id'))]
        .slice(0, 5);

    try {
        localStorage.setItem(searchHistoryStorageKey, JSON.stringify(searchHistory));
    } catch (error) {
        console.error('Reloop search history could not be saved.', error);
    }

    renderSearchHistory();
}

function filterProducts() {
    const searchTerm = searchInput?.value.trim().toLocaleLowerCase('id') ?? '';
    const visibleProductIds = new Set();

    productCards.forEach((card) => {
        const title = card.querySelector('[data-product-search-text]')?.textContent ?? '';
        const category = card.dataset.category ?? '';
        const price = Number(card.dataset.productPrice ?? 0);
        const matchesSearch = `${title} ${category}`.toLocaleLowerCase('id').includes(searchTerm);
        const matchesCategory = activeCategory === 'all'
            || category.toLocaleLowerCase('id') === activeCategory.toLocaleLowerCase('id');
        const matchesBudget = !budgetOnly || price < 50000;
        const isVisible = matchesSearch && matchesCategory && matchesBudget;

        card.hidden = !isVisible;

        if (isVisible) {
            visibleProductIds.add(card.dataset.productId ?? '');
        }
    });

    if (emptySearchMessage) {
        emptySearchMessage.hidden = visibleProductIds.size > 0;
    }

    if (resultCount) {
        resultCount.textContent = `${visibleProductIds.size.toLocaleString('id-ID')} barang ditemukan`;
    }
}

const wishlistList = document.querySelector('[data-wishlist-list]');
const wishlistEmpty = document.querySelector('[data-wishlist-empty]');
const wishlistCount = document.querySelector('[data-wishlist-count]');
const wishlistStorageKey = 'reloop-wishlist';
const wishlistProductCards = [...document.querySelectorAll('[data-product-id]')];
let wishlistIds = [];

try {
    const storedWishlist = JSON.parse(localStorage.getItem(wishlistStorageKey) ?? '[]');

    if (Array.isArray(storedWishlist)) {
        wishlistIds = storedWishlist.filter((productId) => typeof productId === 'string' || typeof productId === 'number')
            .map(String);
    } else {
        console.error('Reloop wishlist data is invalid; starting with an empty wishlist.');
    }
} catch (error) {
    console.error('Reloop wishlist could not be loaded.', error);
}

function saveWishlist() {
    try {
        localStorage.setItem(wishlistStorageKey, JSON.stringify(wishlistIds));
    } catch (error) {
        console.error('Reloop wishlist could not be saved.', error);
    }
}

function renderWishlist() {
    if (wishlistList) {
        wishlistList.replaceChildren();

        const savedCards = wishlistIds
            .map((productId) => wishlistProductCards.find((card) => card.dataset.productId === productId))
            .filter((card) => card !== undefined);

        savedCards.forEach((card) => {
            const savedCard = card.cloneNode(true);

            savedCard.hidden = false;
            savedCard.querySelector('[data-favorite]')?.setAttribute('aria-pressed', 'true');
            savedCard.querySelector('[data-favorite]')?.setAttribute('aria-label', 'Hapus dari wishlist');
            wishlistList.append(savedCard);
        });

        if (wishlistEmpty) {
            wishlistEmpty.hidden = savedCards.length > 0;
        }

        if (wishlistCount) {
            wishlistCount.textContent = `${savedCards.length} barang`;
        }
    }

    wishlistProductCards.forEach((card) => {
        const isFavorite = wishlistIds.includes(card.dataset.productId ?? '');
        const button = card.querySelector('[data-favorite]');

        button?.setAttribute('aria-pressed', String(isFavorite));
        button?.setAttribute('aria-label', isFavorite ? 'Hapus dari wishlist' : 'Simpan ke wishlist');
        if (button) {
            button.textContent = isFavorite ? '♥' : '♡';
        }
    });
}

renderWishlist();
renderSearchHistory();
searchInput?.addEventListener('focus', () => {
    if (searchDiscovery) {
        searchDiscovery.hidden = false;
    }
});
searchInput?.addEventListener('input', () => {
    filterProducts();
    if (searchDiscovery) {
        searchDiscovery.hidden = false;
    }
});
searchInput?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        rememberSearch(searchInput.value);
    }

    if (event.key === 'Escape') {
        searchInput.blur();
        if (searchDiscovery) {
            searchDiscovery.hidden = true;
        }
    }
});
searchDiscovery?.addEventListener('click', (event) => {
    const suggestion = event.target.closest('[data-search-suggestion]');

    if (!suggestion || !searchInput) {
        return;
    }

    searchInput.value = suggestion.dataset.searchSuggestion ?? '';
    searchInput.focus();
    filterProducts();

    if (new URL(window.location.href).searchParams.has('q')) {
        rememberSearch(searchInput.value);
        searchInput.form?.requestSubmit();
    }
});
document.addEventListener('click', (event) => {
    if (searchDiscovery && searchInput && !event.target.closest('.header-search-wrap')) {
        searchDiscovery.hidden = true;
    }
});

const notificationToggle = document.querySelector('[data-notification-toggle]');
const notificationPanel = document.querySelector('[data-notification-panel]');

notificationToggle?.addEventListener('click', () => {
    if (!notificationPanel) {
        return;
    }

    const isExpanded = notificationToggle.getAttribute('aria-expanded') === 'true';
    notificationToggle.setAttribute('aria-expanded', String(!isExpanded));
    notificationPanel.hidden = isExpanded;
});

document.addEventListener('click', (event) => {
    if (!notificationPanel || event.target.closest('.header-notifications')) {
        return;
    }

    notificationPanel.hidden = true;
    notificationToggle?.setAttribute('aria-expanded', 'false');
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && notificationPanel && !notificationPanel.hidden) {
        notificationPanel.hidden = true;
        notificationToggle?.setAttribute('aria-expanded', 'false');
        notificationToggle?.focus();
    }
});
document.querySelector('[data-product-sort]')?.addEventListener('change', (event) => {
    const url = new URL(window.location.href);
    const sort = event.currentTarget.value;

    if (sort === 'termurah') {
        url.searchParams.set('sort', sort);
    } else {
        url.searchParams.delete('sort');
    }

    window.location.assign(url);
});

categoryButtons.forEach((button) => {
    button.addEventListener('click', () => {
        activeCategory = button.dataset.categoryFilter ?? 'all';
        budgetOnly = false;
        categoryButtons.forEach((categoryButton) => {
            categoryButton.classList.toggle('is-active', categoryButton === button);
        });
        document.querySelector('[data-budget-filter]')?.classList.remove('is-active');
        filterProducts();
    });
});

document.querySelector('[data-clear-filter]')?.addEventListener('click', () => {
    const currentUrl = new URL(window.location.href);

    if (currentUrl.searchParams.has('q')) {
        currentUrl.searchParams.delete('q');
        window.location.assign(currentUrl);

        return;
    }

    if (searchInput) {
        searchInput.value = '';
        searchInput.blur();
    }

    activeCategory = 'all';
    budgetOnly = false;
    categoryButtons.forEach((button) => {
        button.classList.toggle('is-active', button.dataset.categoryFilter === 'all');
    });
    document.querySelector('[data-budget-filter]')?.classList.remove('is-active');
    filterProducts();
    if (searchDiscovery) {
        searchDiscovery.hidden = true;
    }
});

document.querySelector('[data-budget-filter]')?.addEventListener('click', (event) => {
    event.preventDefault();
    budgetOnly = !budgetOnly;
    activeCategory = 'all';
    categoryButtons.forEach((button) => {
        button.classList.toggle('is-active', button.dataset.categoryFilter === 'all');
    });
    event.currentTarget.classList.toggle('is-active', budgetOnly);
    filterProducts();
    document.querySelector('#product-list, .marketplace-empty')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

document.querySelectorAll('[data-toggle-offer]').forEach((button) => {
    button.addEventListener('click', (event) => {
        const offerPanel = document.querySelector('[data-offer-panel]');
        const currentButton = event.currentTarget;

        if (!offerPanel) {
            return;
        }

        const isExpanded = currentButton.getAttribute('aria-expanded') === 'true';
        document.querySelectorAll('[data-toggle-offer]').forEach((offerButton) => {
            offerButton.setAttribute('aria-expanded', String(!isExpanded));
        });
        offerPanel.hidden = isExpanded;

        if (!isExpanded) {
            offerPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            offerPanel.querySelector('input')?.focus({ preventScroll: true });
        }
    });
});

const assistantForm = document.querySelector('[data-assistant-form]');
const assistantInput = document.querySelector('[data-assistant-input]');
const assistantMessages = document.querySelector('[data-assistant-messages]');
const assistantSubmit = document.querySelector('[data-assistant-submit]');
let assistantHistory = [];

function appendAssistantMessage(message, type) {
    if (!assistantMessages) {
        return;
    }

    const article = document.createElement('article');
    article.className = `assistant-message assistant-message-${type}`;

    const text = document.createElement('p');
    text.textContent = message;
    article.append(text);
    assistantMessages.append(article);
    article.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

assistantForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    const message = assistantInput?.value.trim() ?? '';
    const csrfToken = assistantForm.querySelector('input[name="_token"]')?.value;

    if (!message || !csrfToken || !assistantInput || !assistantSubmit) {
        return;
    }

    appendAssistantMessage(message, 'user');
    assistantInput.value = '';
    assistantInput.disabled = true;
    assistantSubmit.disabled = true;
    assistantSubmit.setAttribute('aria-label', 'Sedang mengirim');

    try {
        const response = await fetch(assistantForm.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ message, history: assistantHistory }),
        });
        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error('Reloop Assistant mengalami kendala. Coba lagi sebentar.');
        }

        if (!response.ok) {
            throw new Error(result.message ?? result.errors?.message?.[0] ?? 'Pesan belum bisa dikirim. Coba lagi sebentar.');
        }

        if (typeof result.reply !== 'string' || result.reply.trim() === '') {
            throw new Error('Reloop Assistant belum menerima jawaban. Coba tanyakan dengan cara lain.');
        }

        appendAssistantMessage(result.reply, 'bot');
        assistantHistory = [
            ...assistantHistory,
            { role: 'user', content: message },
            { role: 'assistant', content: result.reply },
        ].slice(-12);
    } catch (error) {
        appendAssistantMessage(error instanceof Error ? error.message : 'Reloop Assistant mengalami kendala. Coba lagi sebentar.', 'error');
    } finally {
        assistantInput.disabled = false;
        assistantSubmit.disabled = false;
        assistantSubmit.setAttribute('aria-label', 'Kirim pesan');
        assistantInput.focus();
    }
});

document.querySelector('[data-share-product]')?.addEventListener('click', async () => {
    const shareButton = document.querySelector('[data-share-product]');
    const shareData = {
        title: document.querySelector('#product-title')?.textContent?.trim() ?? 'Produk Reloop',
        url: window.location.href,
    };

    if (navigator.share) {
        try {
            await navigator.share(shareData);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Reloop product could not be shared.', error);
            }
        }

        return;
    }

    if (!navigator.clipboard) {
        console.error('Reloop product sharing is unavailable in this browser.');
        if (shareButton) {
            shareButton.setAttribute('aria-label', 'Bagikan tidak tersedia di browser ini');
        }

        return;
    }

    try {
        await navigator.clipboard.writeText(shareData.url);
        if (shareButton) {
            shareButton.setAttribute('aria-label', 'Tautan produk berhasil disalin');
        }
    } catch (error) {
        console.error('Reloop product link could not be copied.', error);
    }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-favorite]');

    if (!button) {
        return;
    }

    const productId = button.closest('[data-product-id]')?.dataset.productId;

    if (!productId) {
        return;
    }

    wishlistIds = wishlistIds.includes(productId)
        ? wishlistIds.filter((savedProductId) => savedProductId !== productId)
        : [...wishlistIds, productId];

    saveWishlist();
    renderWishlist();
});

const modeMessage = document.querySelector('[data-mode-message]');
const modeButtons = document.querySelectorAll('[data-mode]');
const modeDescriptions = {
    buyer: 'Kamu sedang di mode pembeli. Cari barang preloved favoritmu!',
    seller: 'Kamu sedang di mode penjual. Saatnya tayangkan barang yang ingin kamu relakan.',
};

modeButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const selectedMode = button.dataset.mode;

        modeButtons.forEach((modeButton) => {
            modeButton.classList.toggle('is-selected', modeButton === button);
        });

        if (modeMessage && selectedMode && modeDescriptions[selectedMode]) {
            modeMessage.textContent = modeDescriptions[selectedMode];
        }
    });
});
