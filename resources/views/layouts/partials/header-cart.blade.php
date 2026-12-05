@auth
    @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true))
        <div class="header-cart" data-header-cart data-user-id="{{ auth()->id() }}">
            <a class="header-cart-toggle" href="{{ route('cart.index') }}" aria-label="Keranjang belanja, 0 barang" data-cart-link>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.5 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.3" fill="currentColor"/><circle cx="18" cy="20" r="1.3" fill="currentColor"/></svg>
                <span class="cart-count" data-cart-count hidden>0</span>
            </a>
        </div>
    @endif
@endauth
