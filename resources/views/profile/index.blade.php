<x-layouts.app title="Profil & Buku Alamat">
    @php $tab = request('tab', $errors->address->any() ? 'addresses' : 'profile'); @endphp
    <div class="container-page py-6 sm:py-8" x-data="{ tab: @js($tab) }">
        <h1 class="mb-6 text-2xl font-extrabold">Akun & Buku Alamat</h1>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Sidebar kiri --}}
            <div class="space-y-4 lg:col-span-3">
                <div class="card p-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-primary text-lg font-extrabold uppercase text-white">{{ substr($user->displayName(), 0, 1) }}</span>
                        <div class="min-w-0">
                            <p class="truncate font-bold">{{ $user->displayName() }}</p>
                            <p class="truncate text-xs text-stone-500">{{ '@'.$user->username }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <span class="badge bg-primary-soft text-primary ring-primary/20">{{ $user->isSeller() ? 'Pembeli & Penjual' : 'Pembeli' }}</span>
                        @if ($user->google_id)
                            <span class="badge bg-stone-100 text-stone-600 ring-stone-200">Google Terhubung</span>
                        @endif
                    </div>
                </div>

                <div class="card p-2 space-y-1">
                    <button type="button" @click="tab = 'profile'" class="nav-link w-full text-left"
                            :class="tab === 'profile' ? 'bg-primary text-white' : 'text-stone-600 hover:bg-canvas'">
                        <x-icon name="user" class="h-5 w-5" /> Biodata Diri
                    </button>
                    <button type="button" @click="tab = 'addresses'" class="nav-link w-full text-left"
                            :class="tab === 'addresses' ? 'bg-primary text-white' : 'text-stone-600 hover:bg-canvas'">
                        <x-icon name="map-pin" class="h-5 w-5" /> Buku Alamat
                        <span class="ml-auto rounded-full px-2 py-0.5 text-xs font-bold" :class="tab === 'addresses' ? 'bg-white/20 text-white' : 'bg-canvas text-stone-600'">{{ $user->addresses->count() }}</span>
                    </button>
                    <button type="button" @click="tab = 'password'" class="nav-link w-full text-left"
                            :class="tab === 'password' ? 'bg-primary text-white' : 'text-stone-600 hover:bg-canvas'">
                        <x-icon name="lock" class="h-5 w-5" /> Keamanan Password
                    </button>
                </div>
            </div>

            {{-- Konten kanan --}}
            <div class="lg:col-span-9">
                {{-- Tab 1: Biodata --}}
                <div x-show="tab === 'profile'" class="card p-6">
                    <h2 class="text-lg font-bold">Biodata Diri</h2>
                    <p class="mt-0.5 text-sm text-stone-500">Perbarui nama, username, email, dan nomor HP akun Anda.</p>

                    <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-4">
                        @csrf @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label">Nama Lengkap</label>
                                <input name="name" value="{{ old('name', $user->name) }}" class="input" placeholder="Nama lengkap">
                            </div>
                            <div>
                                <label class="label">Username <span class="text-rose-500">*</span></label>
                                <input name="username" value="{{ old('username', $user->username) }}" required class="input @error('username') input-error @enderror">
                                @error('username')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="label">Email</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="input @error('email') input-error @enderror" placeholder="nama@email.com">
                                @error('email')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="label">Nomor HP</label>
                                <input name="phone" value="{{ old('phone', $user->phone) }}" class="input @error('phone') input-error @enderror" placeholder="081234567890">
                                @error('phone')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="pt-2">
                            <button class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>

                {{-- Tab 2: Buku Alamat (Leaflet.js) --}}
                <div x-show="tab === 'addresses'" x-cloak class="space-y-4">
                    <div class="card flex flex-wrap items-center justify-between gap-3 p-5">
                        <div>
                            <h2 class="text-lg font-bold">Buku Alamat</h2>
                            <p class="text-sm text-stone-500">Titik koordinat peta digunakan untuk menghitung ongkir secara akurat.</p>
                        </div>
                        <button type="button" @click="$dispatch('open-modal', 'add-address')" class="btn btn-primary btn-sm">
                            <x-icon name="plus" class="h-4 w-4" /> Tambah Alamat
                        </button>
                    </div>

                    @if ($user->addresses->isEmpty())
                        <x-empty-state icon="map-pin" title="Belum ada alamat tersimpan" description="Tambahkan alamat pengiriman beserta pin lokasi pada peta agar bisa melakukan checkout.">
                            <button type="button" @click="$dispatch('open-modal', 'add-address')" class="btn btn-primary">Tambah Alamat Pertama</button>
                        </x-empty-state>
                    @else
                        <div class="grid gap-4 md:grid-cols-2">
                            @foreach ($user->addresses as $addr)
                                <div class="card flex flex-col justify-between p-5 {{ $addr->is_default ? 'ring-2 ring-primary' : '' }}">
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="font-bold">{{ $addr->label }}</span>
                                                @if ($addr->is_default)<span class="badge-accent-soft">Alamat Utama</span>@endif
                                            </div>
                                            <span class="font-mono text-[11px] text-stone-400">{{ number_format($addr->latitude, 4) }}, {{ number_format($addr->longitude, 4) }}</span>
                                        </div>
                                        <p class="mt-2 text-sm font-semibold">{{ $addr->recipient_name }} · {{ $addr->phone }}</p>
                                        <p class="mt-1 text-sm text-stone-600">{{ $addr->full_address }}</p>
                                        @if ($addr->regionSummary())
                                            <p class="mt-1 text-xs font-medium text-stone-500">{{ $addr->regionSummary() }}</p>
                                        @endif
                                        @if ($addr->landmark)
                                            <p class="mt-1 text-xs text-accent">Patokan: {{ $addr->landmark }}</p>
                                        @endif
                                    </div>
                                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-3">
                                        @unless ($addr->is_default)
                                            <form method="POST" action="{{ route('addresses.default', $addr) }}">
                                                @csrf @method('PATCH')
                                                <button class="btn btn-outline btn-sm">Jadikan Utama</button>
                                            </form>
                                        @endunless
                                        <button type="button" @click="$dispatch('open-modal', 'edit-address-{{ $addr->id }}')" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Ubah</button>
                                        <form method="POST" action="{{ route('addresses.destroy', $addr) }}" onsubmit="return confirm('Hapus alamat ini?')" class="ml-auto">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50"><x-icon name="trash" class="h-4 w-4" /></button>
                                        </form>
                                    </div>
                                </div>

                                <x-modal :name="'edit-address-'.$addr->id" title="Ubah Alamat" max-width="max-w-2xl" :show="$errors->address->any() && (int) old('editing_address_id') === (int) $addr->id">
                                    @include('partials.address-form', ['address' => $addr])
                                </x-modal>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Tab 3: Password --}}
                <div x-show="tab === 'password'" x-cloak class="card p-6">
                    <h2 class="text-lg font-bold">{{ $user->password ? 'Ubah Password' : 'Buat Password Akun' }}</h2>
                    <p class="mt-0.5 text-sm text-stone-500">Gunakan minimal 8 karakter untuk menjaga keamanan akun Anda.</p>

                    <form method="POST" action="{{ route('profile.password') }}" class="mt-6 max-w-md space-y-4">
                        @csrf @method('PUT')
                        @if ($user->password)
                            <div>
                                <label class="label">Password Saat Ini</label>
                                <input type="password" name="current_password" required class="input @error('current_password') input-error @enderror">
                                @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        @endif
                        <div>
                            <label class="label">Password Baru</label>
                            <input type="password" name="password" required class="input @error('password') input-error @enderror" placeholder="Min. 8 karakter">
                            @error('password')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Ulangi Password Baru</label>
                            <input type="password" name="password_confirmation" required class="input">
                        </div>
                        <button class="btn btn-primary">Simpan Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <x-modal name="add-address" title="Tambah Alamat Baru" max-width="max-w-2xl" :show="$errors->address->any() && ! old('editing_address_id')">
        @include('partials.address-form', ['address' => null])
    </x-modal>
</x-layouts.app>
