<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AssistantController extends Controller
{
    public function index(): View
    {
        return view('assistant');
    }

    public function respond(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'history' => ['sometimes', 'array', 'max:12'],
            'history.*' => ['required', 'array:role,content'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:1000'],
        ]);
        $apiKey = config('services.openai.key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            return response()->json([
                'message' => 'Reloop Assistant belum dikonfigurasi. Tambahkan OPENAI_API_KEY di file .env.',
            ], 503);
        }

        $productContext = Product::query()
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->latest()
            ->take(5)
            ->get(['nama', 'kategori', 'harga', 'deskripsi'])
            ->map(fn (Product $product): string => sprintf(
                '- %s (%s), Rp%s. %s',
                $product->nama,
                $product->kategori,
                number_format((float) $product->harga, 0, ',', '.'),
                $product->deskripsi ?: 'Deskripsi belum tersedia.',
            ))
            ->implode("\n");

        $systemPrompt = 'Kamu adalah Reloop Assistant, asisten marketplace barang preloved Reloop. '
            .'Jawab dalam Bahasa Indonesia dengan ramah, singkat, dan jujur. Bantu pengguna mencari barang, '
            .'memahami cara belanja dan berjualan di Reloop, serta berikan tips menata kamar hemat. '
            .'Jangan mengarang status stok atau harga. Untuk pertanyaan produk, gunakan katalog berikut dan '
            .'sarankan pengguna membuka detail produk untuk informasi terkini. Jika katalog kosong, katakan '
            .'bahwa belum ada rekomendasi produk saat ini. Jangan meminta atau mengungkap data sensitif.'
            ."\n\nKatalog produk aktif:\n".($productContext !== '' ? $productContext : 'Belum ada produk aktif.');

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ...($validated['history'] ?? []),
            ['role' => 'user', 'content' => $validated['message']],
        ];

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(30)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('services.openai.model'),
                    'messages' => $messages,
                    'max_completion_tokens' => 300,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Reloop Assistant could not connect to the AI provider.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Reloop Assistant sedang sulit terhubung. Coba lagi sebentar.',
            ], 503);
        }

        if ($response->failed()) {
            Log::warning('Reloop Assistant provider returned an unsuccessful response.', [
                'status' => $response->status(),
            ]);

            return response()->json([
                'message' => 'Reloop Assistant belum bisa menjawab sekarang. Coba lagi sebentar.',
            ], 502);
        }

        $reply = $response->json('choices.0.message.content');

        if (! is_string($reply) || trim($reply) === '') {
            Log::warning('Reloop Assistant provider returned an empty reply.');

            return response()->json([
                'message' => 'Reloop Assistant belum menerima jawaban. Coba tanyakan dengan cara lain.',
            ], 502);
        }

        return response()->json(['reply' => trim($reply)]);
    }
}
