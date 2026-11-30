<x-app-layout :title="'Tambah Unit Baru'">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-5 sm:gap-6">
                <a href="{{ route('locations.index') }}" class="group inline-flex items-center justify-center w-11 h-11 bg-white hover:bg-gray-50 active:bg-gray-100 text-gray-600 hover:text-blue-600 rounded-2xl border border-gray-200 shadow-sm hover:shadow transition-all duration-200 active:scale-95 flex-shrink-0" title="Kembali" aria-label="Kembali">
                    <svg class="w-5 h-5 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                </a>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 tracking-tight">Tambah Unit Baru</h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">Tambahkan unit atau ruangan baru ke dalam sistem</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sm:p-8">
                <form method="POST" action="{{ route('locations.store') }}">
                    @csrf

                    <div class="space-y-4">
                        <!-- Nama Unit -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Unit *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required 
                                placeholder="Contoh: Ruang IT, Ruang Server, Unit Radiologi"
                                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 
                                {{ $errors->has('name') ? 'border-red-500' : 'border-gray-300' }}">
                            @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Lantai -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Lantai</label>
                            <input type="text" name="floor" value="{{ old('floor') }}" 
                                placeholder="Contoh: Lantai 1, Lantai 2, Basement"
                                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 
                                {{ $errors->has('floor') ? 'border-red-500' : 'border-gray-300' }}">
                            @error('floor')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">Opsional: Informasi lantai lokasi unit berada</p>
                        </div>

                        <!-- Deskripsi -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                            <textarea name="description" rows="4" 
                                placeholder="Contoh: Ruangan untuk menyimpan server dan perangkat jaringan di lantai 2"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 {{ $errors->has('description') ? 'border-red-500' : '' }}">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">Opsional: Tambahkan informasi detail tentang unit ini (lokasi, fungsi, dll)</p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-2">
                        <a href="{{ route('locations.index') }}" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors">
                            Batal
                        </a>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            Simpan Unit
                        </button>
                    </div>
                </form>
            </div>
        </div>
</x-app-layout>