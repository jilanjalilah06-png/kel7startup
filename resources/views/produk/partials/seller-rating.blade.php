<div class="seller-rating">
    @if ($seller->seller_ratings_count > 0)
        <span class="seller-rating-star" aria-hidden="true">★</span>
        <strong>{{ number_format((float) $seller->seller_ratings_avg_rating, 1, ',', '.') }}</strong>
        <span>({{ $seller->seller_ratings_count }} ulasan)</span>
    @else
        <span class="seller-rating-star" aria-hidden="true">☆</span>
        <span>Belum ada rating</span>
    @endif
</div>
