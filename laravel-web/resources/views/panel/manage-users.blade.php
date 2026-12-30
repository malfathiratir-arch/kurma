@extends('layouts.panel')
@section('title', 'Kelola Pengguna — Kurma')
@section('page_title', 'Manajemen Pengguna')

@section('content')
<div class="space-y-6" x-data="manageUsers(@js($usersList), {{ $canManageAdmins ? 'true' : 'false' }})">
    <div class="surface-card flex flex-wrap items-center justify-between gap-4 p-4">
        <div class="flex flex-wrap items-center gap-2">
            <input type="search" aria-label="Cari pengguna" x-model="search" placeholder="Cari nama atau username" class="k-input sm:w-64">
            <div class="inline-flex flex-wrap p-1 rounded-xl bg-[#F3EFE6] dark:bg-[#1B1F1B] border border-[#E5DFD3] dark:border-[#2A2F2A]">
                <template x-for="r in ['all','admin','panitia','ketua_kelas']" :key="r">
                    <button type="button" @click="filterRole = r"
                            :class="filterRole === r ? 'bg-white dark:bg-[#282E28] font-semibold' : 'text-[#6C726C]'"
                            class="px-2.5 py-2 rounded-lg text-xs" :aria-pressed="filterRole === r"
                            x-text="r === 'all' ? 'Semua' : roleLabel(r)"></button>
                </template>
            </div>
        </div>
        <button type="button" @click="openCreate()" class="k-btn-primary shrink-0"><i data-lucide="plus"></i>Tambah akun</button>
    </div>

    <div class="surface-card overflow-hidden divide-y divide-[#EFECE4] dark:divide-[#262C26]">
        <p class="panel-caption p-8 text-center text-sm" x-show="!filtered.length">Tidak ada pengguna yang cocok.</p>
        <template x-for="u in filtered" :key="u.id">
            <div class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-amber-500/15 dark:bg-amber-500/15 text-[#C2600A] dark:text-amber-300 flex items-center justify-center font-bold shrink-0"
                         x-text="(u.nama || 'U').charAt(0).toUpperCase()"></div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-bold text-sm truncate" x-text="u.nama"></p>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F3EFE6] dark:bg-zinc-800" x-text="roleLabel(u.role)"></span>
                            <span x-show="!u.aktif" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700">Nonaktif</span>
                        </div>
                        <p class="text-xs text-[#6C726C]" x-text="(u.kelas ? u.kelas + ' · ' : '') + '@' + u.username"></p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" @click="toggleAktif(u.id)" class="k-btn-secondary !px-3 !py-1.5 !text-xs"
                            x-text="u.aktif ? 'Nonaktifkan' : 'Aktifkan'"></button>
                    <button type="button" @click="openEdit(u)" class="k-btn-secondary !px-3 !py-1.5 !text-xs">Edit</button>
                    <button type="button" x-show="canManageAdmins" @click="hapus(u.id)" class="k-btn-secondary !px-3 !py-1.5 !text-xs !text-red-700">Hapus</button>
                </div>
            </div>
        </template>
    </div>

    {{-- Modal --}}
    <div x-show="showModal" style="display:none" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="surface-card w-full max-w-md max-h-[90dvh] overflow-y-auto" @click.stop>
            <div class="px-6 py-4 border-b border-[#EFECE4] dark:border-[#262C26] flex justify-between items-center">
                <h3 class="font-bold" x-text="editId ? 'Edit Pengguna' : 'Tambah Pengguna'"></h3>
                <button type="button" @click="showModal = false">&times;</button>
            </div>
            <form @submit.prevent="save()" class="p-6 space-y-4">
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nama *</label>
                        <input type="text" x-model="form.nama" required class="k-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kelas</label>
                        <input type="text" x-model="form.kelas" placeholder="XI IPA 1" class="k-input">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Username *</label>
                    <input type="text" x-model="form.username" required class="k-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1" x-text="editId ? 'Password (kosongkan jika tidak ubah)' : 'Password *'"></label>
                    <input type="password" x-model="form.password" :required="!editId" minlength="6" class="k-input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Role</label>
                        <select x-model="form.role" class="k-input">
                            <option value="ketua_kelas">Ketua Kelas</option>
                            <option x-show="canManageAdmins" value="panitia">Panitia</option>
                            <option x-show="canManageAdmins" value="admin">Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Status</label>
                        <select x-model="form.aktif" class="k-input">
                            <option :value="true">Aktif</option>
                            <option :value="false">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showModal = false" class="k-btn-secondary">Batal</button>
                    <button type="submit" :disabled="saving" class="k-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function manageUsers(initial, canManageAdmins) {
        return {
            users: initial || [],
            canManageAdmins,
            search: '',
            filterRole: 'all',
            showModal: false, editId: null, saving: false,
            form: { nama: '', kelas: '', username: '', password: '', role: 'ketua_kelas', aktif: true },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.users.filter(u => {
                    const mRole = this.filterRole === 'all' || u.role === this.filterRole;
                    const mQ = !q || (u.nama || '').toLowerCase().includes(q) || (u.username || '').toLowerCase().includes(q);
                    return mRole && mQ;
                });
            },
            roleLabel(r) {
                return r === 'admin' ? 'Admin' : (r === 'panitia' ? 'Panitia' : 'Ketua Kelas');
            },
            openCreate() {
                this.editId = null;
                this.form = { nama: '', kelas: '', username: '', password: '', role: 'ketua_kelas', aktif: true };
                this.showModal = true;
            },
            openEdit(u) {
                this.editId = u.id;
                this.form = { nama: u.nama, kelas: u.kelas || '', username: u.username, password: '', role: u.role, aktif: !!u.aktif };
                this.showModal = true;
            },
            async save() {
                this.saving = true;
                try {
                    const payload = { ...this.form, aktif: this.form.aktif === true || this.form.aktif === 'true' };
                    if (!payload.password) delete payload.password;
                    if (this.editId) {
                        const updated = await window.kurmaApi('PUT', `/users/${this.editId}`, payload);
                        this.users = this.users.map(u => u.id === updated.id ? updated : u);
                        window.kurmaToast('Data pengguna diperbarui.');
                    } else {
                        const created = await window.kurmaApi('POST', '/users', payload);
                        this.users.unshift(created);
                        window.kurmaToast('Pengguna ditambahkan.');
                    }
                    this.showModal = false;
                } catch (err) { window.kurmaToast(err.message, 'error'); }
                finally { this.saving = false; }
            },
            async toggleAktif(id) {
                try {
                    const res = await window.kurmaApi('PATCH', `/users/${id}/toggle-aktif`);
                    this.users = this.users.map(u => u.id === res.user.id ? res.user : u);
                    window.kurmaToast(res.message);
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            },
            async hapus(id) {
                if (!confirm('Hapus pengguna ini?')) return;
                try {
                    await window.kurmaApi('DELETE', `/users/${id}`);
                    this.users = this.users.filter(u => u.id !== id);
                    window.kurmaToast('Pengguna dihapus.');
                } catch (err) { window.kurmaToast(err.message, 'error'); }
            }
        };
    }
</script>
@endpush
@endsection
