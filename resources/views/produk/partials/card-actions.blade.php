<div
    class="market-product-card-actions"
    data-cart-product
    data-product-id="{{ $product->id }}"
    data-product-name="{{ $product->nama }}"
    data-product-price="{{ $product->harga }}"
    data-product-stock="{{ $product->stok }}"
    data-product-url="{{ route('produk.show', $product) }}"
    data-product-checkout-url="{{ route('pembeli.checkout', $product) }}"
    data-product-image="{{ $product->foto ? asset('storage/'.$product->foto) : '' }}"
>
    <a class="product-card-action product-card-action-detail" href="{{ route('produk.show', $product) }}">Detail produk</a>

    @guest
        @if ($product->stok > 0)
            <a class="product-card-action product-card-action-checkout" href="{{ route('pembeli.checkout', $product) }}">Checkout</a>
        @endif
    @else
        @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true) && $product->seller_id !== auth()->id())
            @if ($product->stok > 0)
                <button class="product-card-action product-card-action-cart" type="button" data-add-to-cart>+ Keranjang</button>
                <a class="product-card-action product-card-action-checkout" href="{{ route('pembeli.checkout', $product) }}">Checkout</a>
            @endif
            <form method="POST" action="{{ route('chats.start', $product, absolute: false) }}">
                @csrf
                <button class="product-card-action product-card-action-chat" type="submit">Pesan toko</button>
            </form>
        @endif
    @endguest
</div>
<p class="cart-action-message product-card-cart-message" data-cart-action-message role="status" hidden></p>