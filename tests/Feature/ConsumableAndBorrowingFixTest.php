<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\Borrowing;
use App\Models\Consumable;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ConsumableAndBorrowingFixTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $student;
    protected Location $location;
    protected Consumable $consumable;
    protected Asset $asset;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::create([
            'name' => 'Lab Komputer 1',
            'floor' => '1',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Lab',
            'username' => 'adminlab',
            'email' => 'adminlab@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'gender' => 'Perempuan',
            'location_id' => $this->location->id,
        ]);

        $this->student = User::create([
            'name' => 'Sindi Siswa',
            'username' => 'sindisiswa',
            'email' => 'sindi@example.com',
            'password' => Hash::make('password123'),
            'role' => 'siswa',
            'gender' => 'Perempuan',
            'class_name' => 'XI Farmasi 1',
        ]);

        $this->consumable = Consumable::create([
            'name' => 'Kertas HVS A4',
            'kategori' => 'ATK',
            'sumber_dana' => 'Dana BOS',
            'stock' => 5,
            'unit' => 'rim',
            'location_id' => $this->location->id,
        ]);

        $assetType = AssetType::create([
            'name' => 'Proyektor',
            'code_prefix' => 'PRJ',
            'kategori' => 'Asset TI',
        ]);

        $this->asset = Asset::create([
            'asset_code' => 'PRJ-2026-0001',
            'asset_type_id' => $assetType->id,
            'kategori' => 'Asset TI',
            'brand' => 'Epson',
            'model' => 'EB-X500',
            'purchase_year' => 2025,
            'price' => 6500000,
            'condition' => 'Baik',
            'status' => 'Aktif',
            'location_id' => $this->location->id,
        ]);
    }

    public function test_consumable_transaction_rejects_negative_or_zero_quantity(): void
    {
        $responseNegative = $this->actingAs($this->admin)->post(route('consumables.storeTransaction', $this->consumable), [
            'type' => 'in',
            'quantity' => -5,
            'transaction_date' => now()->toDateString(),
        ]);
        $responseNegative->assertSessionHasErrors('quantity');
        $this->assertEquals(5, $this->consumable->fresh()->stock);

        $responseZero = $this->actingAs($this->admin)->post(route('consumables.storeTransaction', $this->consumable), [
            'type' => 'out',
            'quantity' => 0,
            'transaction_date' => now()->toDateString(),
        ]);
        $responseZero->assertSessionHasErrors('quantity');
        $this->assertEquals(5, $this->consumable->fresh()->stock);
    }

    public function test_consumable_outgoing_transaction_cannot_make_stock_negative(): void
    {
        $response = $this->actingAs($this->admin)->post(route('consumables.storeTransaction', $this->consumable), [
            'type' => 'out',
            'quantity' => 10,
            'transaction_date' => now()->toDateString(),
        ]);

        $response->assertSessionHas('error');
        $response->assertSessionHasErrors('quantity');
        $this->assertEquals(5, $this->consumable->fresh()->stock);
    }

    public function test_borrowing_search_filter_works_by_asset_name_brand_model_code_and_borrower(): void
    {
        Borrowing::create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->student->id,
            'borrow_date' => now()->toDateString(),
            'expected_return_date' => now()->addDays(2)->toDateString(),
            'status' => 'pending',
        ]);

        foreach (['Proyektor', 'Epson', 'EB-X500', 'PRJ-2026-0001', 'Sindi'] as $keyword) {
            $response = $this->actingAs($this->admin)->get(route('borrowings.index', [
                'search' => $keyword,
            ]));

            $response->assertOk();
            $response->assertSee('Epson - EB-X500');
            $response->assertSee('Sindi Siswa');
        }
    }

    public function test_borrowing_detail_displays_asset_type_name(): void
    {
        $borrowing = Borrowing::create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->student->id,
            'borrow_date' => now()->toDateString(),
            'expected_return_date' => now()->addDays(2)->toDateString(),
            'status' => 'borrowed',
        ]);

        $response = $this->actingAs($this->admin)->get(route('borrowings.show', $borrowing));

        $response->assertOk();
        $response->assertSee('Proyektor');
        $response->assertSee('PRJ-2026-0001');
    }

    public function test_pdf_report_shows_sumber_dana_and_only_latest_borrower(): void
    {
        $this->asset->update(['sumber_dana' => 'Hibah Komite']);

        $firstBorrower = User::create([
            'name' => 'Peminjam Lama',
            'username' => 'peminjamlama',
            'email' => 'lama@example.com',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'gender' => 'Laki-laki',
        ]);

        // Peminjaman pertama (lama)
        Borrowing::create([
            'asset_id' => $this->asset->id,
            'user_id' => $firstBorrower->id,
            'borrow_date' => now()->subDays(10)->toDateString(),
            'expected_return_date' => now()->subDays(8)->toDateString(),
            'actual_return_date' => now()->subDays(8)->toDateString(),
            'status' => 'returned',
        ]);

        // Peminjaman terakhir (harus tampil)
        Borrowing::create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->student->id,
            'borrow_date' => now()->subDays(1)->toDateString(),
            'expected_return_date' => now()->addDays(1)->toDateString(),
            'status' => 'borrowed',
        ]);

        // Pengajuan ditolak setelahnya (tidak boleh menimpa peminjam terakhir)
        Borrowing::create([
            'asset_id' => $this->asset->id,
            'user_id' => $firstBorrower->id,
            'borrow_date' => now()->toDateString(),
            'expected_return_date' => now()->addDays(2)->toDateString(),
            'status' => 'rejected',
        ]);

        $assets = Asset::with(['location', 'assetType'])->get();
        $latestBorrowings = Borrowing::whereIn('status', ['borrowed', 'returned'])
            ->whereIn('id', function ($sub) {
                $sub->selectRaw('MAX(id)')
                    ->from('borrowings')
                    ->whereIn('status', ['borrowed', 'returned'])
                    ->groupBy('asset_id');
            })
            ->with('user')
            ->get()
            ->keyBy('asset_id');

        $html = view('reports.pdf', [
            'assets' => $assets,
            'statistics' => [
                'total_assets' => $assets->count(),
                'active_count' => $assets->count(),
                'inactive_count' => 0,
                'total_value' => $assets->sum('price'),
                'by_location' => [],
                'by_type' => [],
            ],
            'maintenances' => collect(),
            'latestBorrowings' => $latestBorrowings,
            'appliedFilters' => [],
        ])->render();

        $this->assertStringContainsString('Sumber Dana', $html);
        $this->assertStringContainsString('Hibah Komite', $html);
        $this->assertStringContainsString('Peminjam Terakhir', $html);
        $this->assertStringContainsString('Sindi Siswa', $html);
        $this->assertStringNotContainsString('Peminjam Lama', $html);
    }

    public function test_excel_export_includes_sumber_dana_latest_borrower_and_filters(): void
    {
        $this->asset->update(['sumber_dana' => 'Dana BOS']);

        Borrowing::create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->student->id,
            'borrow_date' => now()->toDateString(),
            'expected_return_date' => now()->addDays(2)->toDateString(),
            'status' => 'borrowed',
        ]);

        $export = new \App\Exports\AssetsExport(
            Asset::query()->where('purchase_year', 2025)
                ->whereHas('assetType', fn ($q) => $q->where('kategori', 'Asset TI'))
        );

        $rows = $export->collection();
        $this->assertCount(1, $rows);

        $mapped = $export->map($rows->first());
        $this->assertContains('Dana BOS', $mapped);
        $this->assertContains('Sindi Siswa', $mapped);
        $this->assertContains('Dipinjam', $mapped);

        $response = $this->actingAs($this->admin)->get(route('reports.excel', [
            'kategori' => 'Asset TI',
            'year' => 2025,
        ]));
        $response->assertOk();
    }

    public function test_waka_borrowing_requires_admin_approval_and_only_sees_own_history(): void
    {
        $waka = User::create([
            'name' => 'Waka Kurikulum',
            'username' => 'waka1',
            'email' => 'waka1@example.com',
            'password' => Hash::make('password123'),
            'role' => 'waka',
            'gender' => 'Laki-laki',
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'username' => 'superadmin1',
            'email' => 'superadmin1@example.com',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'gender' => 'Laki-laki',
        ]);

        // Peminjaman milik siswa lain (tidak boleh terlihat oleh waka)
        $otherBorrowing = Borrowing::create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->student->id,
            'borrow_date' => now()->subDays(3)->toDateString(),
            'expected_return_date' => now()->subDay()->toDateString(),
            'actual_return_date' => now()->subDay()->toDateString(),
            'status' => 'returned',
            'notes' => 'Dipinjam siswa',
        ]);

        // 1. Keterangan wajib saat mengajukan peminjaman
        $resMissingNotes = $this->actingAs($waka)->post(route('borrowings.store'), [
            'asset_id' => $this->asset->id,
            'borrow_date' => now()->toDateString(),
            'expected_return_date' => now()->addDay()->toDateString(),
        ]);
        $resMissingNotes->assertSessionHasErrors('notes');

        // 2. Pengajuan oleh Waka wajib berstatus pending (menunggu ACC admin), tidak langsung borrowed
        $resValid = $this->actingAs($waka)->post(route('borrowings.store'), [
            'asset_id' => $this->asset->id,
            'borrow_date' => now()->toDateString(),
            'expected_return_date' => now()->addDay()->toDateString(),
            'notes' => 'Rapat evaluasi kurikulum',
        ]);
        $resValid->assertRedirect(route('borrowings.index'));

        $wakaBorrowing = Borrowing::where('user_id', $waka->id)->latest('id')->first();
        $this->assertNotNull($wakaBorrowing);
        $this->assertEquals('pending', $wakaBorrowing->status);
        $this->assertNull($wakaBorrowing->approved_by);

        // 3. Waka hanya melihat riwayat peminjamannya sendiri, bukan milik siswa lain
        $wakaIndex = $this->actingAs($waka)->get(route('borrowings.index'));
        $wakaIndex->assertOk();
        $wakaIndex->assertSee('Waka Kurikulum');
        $wakaIndex->assertDontSee('Sindi Siswa');

        // 4. Super Admin melihat semua riwayat peminjaman
        $superAdminIndex = $this->actingAs($superAdmin)->get(route('borrowings.index'));
        $superAdminIndex->assertOk();
        $superAdminIndex->assertSee('Waka Kurikulum');
        $superAdminIndex->assertSee('Sindi Siswa');

        // 5. Waka tidak bisa mengakses detail peminjaman orang lain
        $this->actingAs($waka)->get(route('borrowings.show', $otherBorrowing))
            ->assertRedirect(route('dashboard'));
    }

    public function test_consumable_request_page_renders_and_requires_notes(): void
    {
        // Halaman form pengajuan via tombol utama dengan dropdown pilih barang
        $formResponse = $this->actingAs($this->student)->get(route('consumables.request.form'));
        $formResponse->assertOk();
        $formResponse->assertSee('Ajukan Permintaan Barang');
        $formResponse->assertSee('Pilih Barang Habis Pakai');
        $formResponse->assertSee('Kertas HVS A4');

        // Halaman form dengan barang yang sudah dipilih langsung dari baris tabel
        $pageResponse = $this->actingAs($this->student)->get(route('consumables.request.create', $this->consumable));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Ajukan Permintaan Barang');
        $pageResponse->assertSee('Kertas HVS A4');

        // Keterangan wajib diisi
        $missingNotes = $this->actingAs($this->student)->post(route('consumables.request.submit'), [
            'consumable_id' => $this->consumable->id,
            'quantity' => 1,
            'request_date' => now()->toDateString(),
        ]);
        $missingNotes->assertSessionHasErrors('notes');

        // Pengajuan valid via dropdown berhasil
        $validReq = $this->actingAs($this->student)->post(route('consumables.request.submit'), [
            'consumable_id' => $this->consumable->id,
            'quantity' => 2,
            'request_date' => now()->toDateString(),
            'notes' => 'Keperluan cetak modul praktikum',
        ]);
        $validReq->assertRedirect(route('consumables.index'));
        $validReq->assertSessionHas('success');
    }
}
