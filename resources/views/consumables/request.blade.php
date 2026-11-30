<x-app-layout :title="'Ajukan Permintaan Barang'">
    @php
        $consumableItems = $consumables->map(fn ($item) => [
            'id' => (string) $item->id,
            'name' => $item->name,
            'location' => $item->location->name ?? 'Aset Umum',
            'stock' => (int) $item->stock,
            'unit' => $item->unit,
        ])->values();
    @endphp

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Header Halaman -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-5 sm:gap-6">
                <a href="{{ route('consumables.index') }}" class="group inline-flex items-center justify-center w-11 h-11 bg-white hover:bg-gray-50 active:bg-gray-100 text-gray-600 hover:text-blue-600 rounded-2xl border border-gray-200 shadow-sm hover:shadow transition-all duration-200 active:scale-95 flex-shrink-0" title="Kembali" aria-label="Kembali">
                    <svg class="w-5 h-5 transition-transform duration-200 group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                </a>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 tracking-tight">Ajukan Permintaan Barang</h1>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">Ajukan kebutuhan barang ke admin ruangan</p>
                </div>
            </div>
        </div>

        <!-- Kartu Formulir Utama -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden"
             x-data="{
                items: @js($consumableItems),
                selectedId: @js((string) ($selectedConsumableId ?? '')),
                get selectedItem() {
                    return this.items.find(i => i.id === String(this.selectedId)) || null;
                }
             }">
            <form action="{{ route('consumables.request.submit') }}" method="POST" class="p-6 sm:p-8 space-y-6">
                @csrf

                <!-- Dropdown Pilih Barang -->
                <div>
                    <label for="consumable_id" class="block text-sm font-medium text-gray-700 mb-2">
                        Pilih Barang Habis Pakai <span class="text-red-500">*</span>
                    </label>
                    <select name="consumable_id" id="consumable_id" x-model="selectedId" required
                            class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors bg-white text-gray-900 text-sm">
                        <option value="">-- Pilih Barang yang Akan Diajukan --</option>
                        @forelse($consumables as $item)
                            <option value="{{ $item->id }}">
                                {{ $item->name }} — {{ $item->location->name ?? 'Aset Umum' }} (Stok: {{ $item->stock }} {{ $item->unit }})
                            </option>
                        @empty
                            <option value="" disabled>Tidak ada barang habis pakai yang tersedia saat ini</option>
                        @endforelse
                    </select>
                    @error('consumable_id')
                        <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Detail Barang Terpilih -->
                <div x-show="selectedItem" x-cloak class="p-4 sm:p-5 bg-slate-50 border border-slate-200/80 rounded-xl text-sm space-y-2.5">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-gray-500">Barang:</span>
                        <span class="font-bold text-gray-900 text-right" x-text="selectedItem ? selectedItem.name : '-'">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-gray-500">Lokasi / Pengelola:</span>
                        <span class="font-semibold text-gray-800 text-right" x-text="selectedItem ? selectedItem.location : '-'">-</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-gray-500">Stok Tersedia:</span>
                        <span class="font-bold text-emerald-600 text-right" x-text="selectedItem ? (selectedItem.stock + ' ' + selectedItem.unit) : '-'">-</span>
                    </div>
                </div>

                <!-- Grid Input -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Jumlah Yang Diajukan -->
                    <div>
                        <label for="quantity" class="block text-sm font-medium text-gray-700 mb-2">
                            Jumlah Yang Diajukan <span class="text-red-500">*</span>
                        </label>
                        <div class="flex items-stretch">
                            <input type="number" name="quantity" id="quantity" min="1" :max="selectedItem ? selectedItem.stock : null" step="1"
                                   value="{{ old('quantity', 1) }}" required
                                   onkeydown="if(['-','+','e','E','.',','].includes(event.key)) event.preventDefault()"
                                   class="block w-full min-w-0 px-4 py-2.5 border border-r-0 border-gray-300 rounded-l-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors bg-white text-gray-900 text-sm font-semibold">
                            <span class="inline-flex items-center px-4 bg-gray-100 border border-gray-300 rounded-r-lg text-sm font-semibold text-gray-600"
                                  x-text="selectedItem ? selectedItem.unit : 'unit'">
                                unit
                            </span>
                        </div>
                        @error('quantity')
                            <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tanggal Permintaan -->
                    <div>
                        <label for="request_date" class="block text-sm font-medium text-gray-700 mb-2">
                            Tanggal Permintaan <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="request_date" id="request_date"
                               value="{{ old('request_date', date('Y-m-d')) }}" required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors bg-white text-gray-900 text-sm">
                        @error('request_date')
                            <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Keperluan / Keterangan (Wajib) -->
                    <div class="md:col-span-2">
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                            Keperluan / Keterangan <span class="text-red-500">*</span>
                        </label>
                        <textarea name="notes" id="notes" rows="3" required
                                  placeholder="Contoh: Praktikum Farmakologi kelas XI atau kegiatan ekstrakurikuler."
                                  class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors bg-white text-gray-900 text-sm">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Footer Tombol Aksi -->
                <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                    <a href="{{ route('consumables.index') }}" class="px-6 py-2.5 bg-white text-gray-700 rounded-lg hover:bg-gray-50 transition-all text-sm font-medium border border-gray-300">
                        Batal
                    </a>
                    <button type="submit" @if($consumables->isEmpty()) disabled @endif class="px-6 py-2.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition-all text-sm font-medium shadow-sm hover:shadow-md">
                        Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
