<x-layouts.admin title="Manajemen Pengguna" heading="Manajemen Pengguna" subheading="Pantau seluruh pengguna dan nonaktifkan akun yang melanggar aturan.">
    <div class="card mb-5 p-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input name="search" value="{{ $search }}" class="input max-w-sm" placeholder="Cari nama, username, email, no. HP…">
            <select name="role" onchange="this.form.submit()" class="input w-auto">
                <option value="">Semua Role</option>
                <option value="buyer" @selected($role === 'buyer')>Buyer</option>
                <option value="seller" @selected($role === 'seller')>Seller</option>
                <option value="admin" @selected($role === 'admin')>Super Admin</option>
            </select>
            <button class="btn btn-primary btn-sm">Cari</button>
            @if ($search || $role)<a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">Reset</a>@endif
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Kontak</th>
                        <th>Role & Toko</th>
                        <th>Verifikasi</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <p class="font-bold">{{ $u->displayName() }}</p>
                                <p class="text-xs text-stone-500">{{ '@'.$u->username }} · Daftar {{ $u->created_at->format('d/m/Y') }}</p>
                            </td>
                            <td class="text-xs text-stone-600">
                                <p>{{ $u->email ?: '-' }}</p>
                                <p>{{ $u->phone ?: '-' }}</p>
                            </td>
                            <td>
                                <span class="badge bg-stone-100 text-ink ring-stone-200 uppercase">{{ $u->role }}</span>
                                @if ($u->store)
                                    <p class="mt-1 text-xs text-stone-500">Toko: <b>{{ $u->store->store_name }}</b> ({{ $u->store->status }})</p>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$u->is_verified ? 'active' : 'pending'" :label="$u->is_verified ? 'Terverifikasi' : 'Belum OTP'" />
                            </td>
                            <td>
                                <x-status-badge :status="$u->is_active ? 'active' : 'inactive'" :label="$u->is_active ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="text-right">
                                @unless ($u->isAdmin())
                                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}" onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan akun '.$u->username.'?' : 'Aktifkan kembali akun '.$u->username.'?' }}')">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm {{ $u->is_active ? 'btn-danger-outline' : 'btn-outline' }}">
                                            {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-stone-400">Internal</span>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $users->links() }}</div>
</x-layouts.admin>
