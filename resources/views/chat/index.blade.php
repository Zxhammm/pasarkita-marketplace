<x-layouts.app title="Chat Pembeli & Penjual">
    @php
        $authId = auth()->id();
        $initialMsgs = $messages->map(fn ($m) => [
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
        ])->values();
    @endphp
    <div class="container-page py-6 sm:py-8">
        <div class="mb-5 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">Pesan / Chat</h1>
                <p class="text-sm text-stone-500">Diskusikan stok, ukuran, atau pesanan langsung antara pembeli dan penjual.</p>
            </div>
        </div>

        @if ($conversations->isEmpty())
            <x-empty-state icon="chat" title="Belum ada percakapan" description="Mulai chat dengan menekan tombol Chat Penjual pada halaman produk atau detail pesanan.">
                <a href="{{ route('home') }}" class="btn btn-primary">Jelajahi Produk</a>
            </x-empty-state>
        @else
            <div class="card grid min-h-[540px] overflow-hidden md:grid-cols-12">
                {{-- Daftar percakapan --}}
                <aside class="border-b border-line md:col-span-4 md:border-b-0 md:border-r">
                    <div class="border-b border-line px-4 py-3 text-xs font-bold uppercase tracking-wider text-stone-500">
                        Percakapan ({{ $conversations->count() }})
                    </div>
                    <div class="scroll-thin max-h-[500px] divide-y divide-line overflow-y-auto">
                        @foreach ($conversations as $conv)
                            @php
                                $isBuyerSide = $conv->buyer_id === $authId;
                                $peerName = $isBuyerSide ? $conv->store->store_name : $conv->buyer->displayName();
                                $peerRole = $isBuyerSide ? 'Toko' : 'Pembeli';
                                $unread = $conv->unreadCountFor(auth()->user());
                            @endphp
                            <a href="{{ route('chat.index', ['c' => $conv->id]) }}"
                               class="flex items-start gap-3 px-4 py-3.5 transition {{ $active?->id === $conv->id ? 'bg-primary-soft/60' : 'hover:bg-canvas' }}">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isBuyerSide ? 'bg-primary text-white' : 'bg-accent text-white' }} text-xs font-bold uppercase">
                                    {{ substr($peerName, 0, 2) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate text-sm font-bold text-ink">{{ $peerName }}</p>
                                        @if ($unread > 0)
                                            <span class="rounded-full bg-accent px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $unread }}</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] font-medium text-accent">{{ $peerRole }}</p>
                                    <p class="mt-0.5 truncate text-xs text-stone-500">{{ $conv->latestMessage?->body ?: 'Belum ada pesan' }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </aside>

                {{-- Area chat aktif --}}
                <section class="flex flex-col md:col-span-8"
                         @if ($active)
                         x-data="{
                             messages: @js($initialMsgs),
                             body: '',
                             sending: false,
                             attached: @js($attachedProduct ? ['id' => $attachedProduct->id, 'name' => $attachedProduct->name, 'price' => rupiah($attachedProduct->price), 'image' => $attachedProduct->image] : null),
                             init() {
                                 this.scrollBottom();
                                 setInterval(() => this.poll(), 4000);
                             },
                             scrollBottom() {
                                 this.$nextTick(() => { if (this.$refs.box) this.$refs.box.scrollTop = this.$refs.box.scrollHeight; });
                             },
                             async poll() {
                                 const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                                 try {
                                     const { data } = await axios.get(@js(route('chat.messages', $active)), { params: { after_id: lastId } });
                                     if (data.messages?.length) {
                                         this.messages.push(...data.messages);
                                         this.scrollBottom();
                                     }
                                 } catch (e) {}
                             },
                             async send() {
                                 if (!this.body.trim() || this.sending) return;
                                 this.sending = true;
                                 try {
                                     const { data } = await axios.post(@js(route('chat.send', $active)), {
                                         body: this.body.trim(),
                                         product_id: this.attached?.id || null,
                                     });
                                     this.messages.push(data.message);
                                     this.body = '';
                                     this.attached = null;
                                     this.scrollBottom();
                                 } catch (e) {
                                     $store.toast.push('Gagal mengirim pesan.', 'error');
                                 } finally {
                                     this.sending = false;
                                 }
                             }
                         }"
                         @endif>
                    @if ($active)
                        @php
                            $isBuyerSide = $active->buyer_id === $authId;
                            $peerName = $isBuyerSide ? $active->store->store_name : $active->buyer->displayName();
                        @endphp
                        <div class="flex items-center justify-between border-b border-line bg-card px-5 py-3.5">
                            <div>
                                <p class="font-bold">{{ $peerName }}</p>
                                <p class="text-xs text-stone-500">{{ $isBuyerSide ? $active->store->city() : 'Pembeli · @'.$active->buyer->username }}</p>
                            </div>
                            @if ($isBuyerSide)
                                <a href="{{ route('stores.show', $active->store) }}" class="btn btn-outline btn-sm">Lihat Toko</a>
                            @endif
                        </div>

                        <div x-ref="box" class="scroll-thin flex-1 space-y-3 overflow-y-auto bg-canvas/50 p-5" style="max-height: 400px;">
                            <template x-if="!messages.length">
                                <p class="py-12 text-center text-sm text-stone-400">Kirim pesan pertama Anda untuk memulai percakapan.</p>
                            </template>
                            <template x-for="m in messages" :key="m.id">
                                <div class="flex flex-col" :class="m.mine ? 'items-end' : 'items-start'">
                                    <div class="max-w-[82%] rounded-2xl px-4 py-2.5 text-sm shadow-xs"
                                         :class="m.mine ? 'bg-primary text-white rounded-br-md' : 'bg-card text-ink ring-1 ring-line rounded-bl-md'">
                                        <template x-if="m.product">
                                            <a :href="m.product.url" class="mb-2 flex items-center gap-2.5 rounded-xl p-2"
                                               :class="m.mine ? 'bg-white/15' : 'bg-canvas'">
                                                <img :src="m.product.image" class="h-10 w-10 rounded-lg object-cover" alt="">
                                                <div class="min-w-0 text-xs">
                                                    <p class="truncate font-bold" x-text="m.product.name"></p>
                                                    <p class="opacity-85" x-text="m.product.price"></p>
                                                </div>
                                            </a>
                                        </template>
                                        <p class="whitespace-pre-line leading-relaxed" x-text="m.body"></p>
                                        <p class="mt-1 text-right text-[10px]" :class="m.mine ? 'text-white/70' : 'text-stone-400'" x-text="m.date + ' · ' + m.time"></p>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Composer --}}
                        <div class="border-t border-line bg-card p-4">
                            <template x-if="attached">
                                <div class="mb-3 flex items-center gap-3 rounded-xl bg-canvas p-2.5 text-xs ring-1 ring-line">
                                    <img :src="attached.image" class="h-10 w-10 rounded-lg object-cover" alt="">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[10px] font-semibold uppercase text-accent">Menanyakan produk</p>
                                        <p class="truncate font-bold text-ink" x-text="attached.name"></p>
                                        <p class="text-stone-500" x-text="attached.price"></p>
                                    </div>
                                    <button type="button" @click="attached = null" class="p-1 text-stone-400 hover:text-ink"><x-icon name="x" class="h-4 w-4" /></button>
                                </div>
                            </template>
                            <form @submit.prevent="send()" class="flex gap-2">
                                <input type="text" x-model="body" placeholder="Tulis pesan…" maxlength="2000" required class="input flex-1">
                                <button class="btn btn-primary" :disabled="sending || !body.trim()">
                                    <x-icon name="send" class="h-4 w-4" /> Kirim
                                </button>
                            </form>
                        </div>
                    @endif
                </section>
            </div>
        @endif
    </div>
</x-layouts.app>
