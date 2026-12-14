<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\Store;
use App\Notifications\MarketplaceNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $storeId = $user->store?->id;

        $conversations = Conversation::with(['buyer:id,username,name', 'store:id,user_id,store_name,logo_url,address', 'latestMessage'])
            ->where(fn ($q) => $q
                ->where('buyer_id', $user->id)
                ->when($storeId, fn ($w) => $w->orWhere('store_id', $storeId)))
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        $activeId = (int) $request->query('c');
        $active = $activeId
            ? $conversations->firstWhere('id', $activeId)
            : $conversations->first();

        $messages = collect();
        if ($active) {
            $active->messages()->where('sender_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
            $messages = $active->messages()->with(['sender:id,username,name', 'product:id,name,price,image_url'])->get();
        }

        $attachedProduct = $request->query('product')
            ? Product::visible()->whereKey($request->query('product'))->first()
            : null;

        return view('chat.index', compact('conversations', 'active', 'messages', 'attachedProduct'));
    }

    public function start(Request $request, Store $store): RedirectResponse
    {
        abort_unless($store->status === 'approved', 404);

        if ($store->user_id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat mengirim pesan ke toko Anda sendiri.');
        }

        $conv = Conversation::firstOrCreate(
            ['buyer_id' => $request->user()->id, 'store_id' => $store->id],
            ['last_message_at' => now()]
        );

        $params = ['c' => $conv->id];
        if ($request->filled('product_id')) {
            $params['product'] = (int) $request->input('product_id');
        }

        return redirect()->route('chat.index', $params);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        abort_unless($conversation->involves($request->user()), 403);

        $conversation->messages()
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $afterId = (int) $request->query('after_id', 0);

        $messages = $conversation->messages()
            ->with(['sender:id,username,name', 'product:id,name,price,image_url'])
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->get()
            ->map(fn (Message $m) => $this->formatMessage($m, $request->user()->id));

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        abort_unless($conversation->involves($request->user()), 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $msg = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'product_id' => $data['product_id'] ?? null,
            'body' => trim($data['body']),
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Notifikasi ke lawan bicara
        $conversation->load(['buyer', 'store.user']);
        $recipient = $conversation->buyer_id === $request->user()->id
            ? $conversation->store->user
            : $conversation->buyer;

        $recipient?->notify(new MarketplaceNotification(
            'Pesan Baru dari '.($conversation->buyer_id === $request->user()->id ? $request->user()->displayName() : $conversation->store->store_name),
            mb_strimwidth($msg->body, 0, 110, '…'),
            route('chat.index', ['c' => $conversation->id]),
            'chat',
            false
        ));

        if ($request->expectsJson()) {
            $msg->load(['sender:id,username,name', 'product:id,name,price,image_url']);

            return response()->json(['message' => $this->formatMessage($msg, $request->user()->id)], 201);
        }

        return redirect()->route('chat.index', ['c' => $conversation->id]);
    }

    private function formatMessage(Message $m, int $authId): array
    {
        return [
            'id' => $m->id,
            'mine' => $m->sender_id === $authId,
            'sender' => $m->sender?->displayName() ?? 'Pengguna',
            'body' => $m->body,
            'time' => $m->created_at->format('H:i'),
            'date' => $m->created_at->translatedFormat('d M'),
            'product' => $m->product ? [
                'id' => $m->product->id,
                'name' => $m->product->name,
                'price' => rupiah($m->product->price),
                'image' => $m->product->image,
                'url' => route('products.show', $m->product),
            ] : null,
        ];
    }
}
