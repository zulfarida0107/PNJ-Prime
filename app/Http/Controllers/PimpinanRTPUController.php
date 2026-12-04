<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HistoriApproval;
use App\Models\Invoice;
use App\Models\KategoriProduk;
use App\Models\Order;
use App\Models\PengaturanSistem;
use App\Models\PortalUser;
use App\Models\Product;
use App\Models\ProdukLayanan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PimpinanRTPUController extends Controller
{
    /* =====================================================================
       RESOLUSI AKTOR, RBAC & PROTEKSI READ-ONLY DIREKTUR
       ===================================================================== */

    /**
     * Memvalidasi autentikasi role Pimpinan RTPU / Direktur PNJ dan mengembalikan
     * konteks aktor lengkap (`authUser`, `portalUser`, `isDirektur`).
     */
    protected function resolveActorContext(): array
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();

        if (! $authUser || ! in_array($authUser->role, ['pimpinan', 'admin'], true)) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Pimpinan Unit UPA-RTPU dan Direksi PNJ.');
        }

        $portalUser = PortalUser::where('email', $authUser->email)->first();

        $emailLower = Str::lower((string) $authUser->email);
        $nameLower = Str::lower((string) ($portalUser?->name ?? $authUser->nama_lengkap ?? ''));
        $isDirektur = ($portalUser && $portalUser->role === 'direktur')
            || str_contains($emailLower, 'direktur')
            || str_contains($emailLower, 'wadir')
            || str_contains($nameLower, 'direktur');

        if (! $portalUser) {
            $fallbackRole = $isDirektur ? 'direktur' : 'pimpinan_rtpu';
            $portalUser = PortalUser::where('role', $fallbackRole)->first();

            if (! $portalUser) {
                $portalUser = new PortalUser([
                    'name' => $authUser->nama_lengkap ?: ($isDirektur ? 'Direktur PNJ' : 'Kepala Unit UPA-RTPU PNJ'),
                    'email' => $authUser->email,
                    'role' => $fallbackRole,
                    'nim_nip' => $authUser->saic_id,
                    'prodi_unit' => $isDirektur ? 'Direktorat Politeknik Negeri Jakarta' : 'Kepala UPA-RTPU PNJ',
                    'phone' => $authUser->no_telepon,
                ]);
            }
        }

        return [
            'authUser' => $authUser,
            'portalUser' => $portalUser,
            'isDirektur' => $isDirektur,
        ];
    }

    /**
     * Memastikan hanya Pimpinan RTPU (bukan Direktur Read-Only) yang dapat mengakses
     * portal aksi atau mengeksekusi mutasi otorisasi.
     */
    protected function guardPimpinanRtpu(bool $isMutation = false): array|RedirectResponse
    {
        $ctx = $this->resolveActorContext();

        if ($ctx['isDirektur']) {
            if ($isMutation) {
                abort(403, 'Akses ditolak. Akun Direktur / Wadir PNJ berada dalam Mode Pantau (Read-Only) dan tidak diizinkan melakukan otorisasi atau perubahan data.');
            }

            return redirect()
                ->route('pimpinan.direktur')
                ->with('info', 'Akun Direksi aktif dalam Mode Pantau (Read-Only). Seluruh ringkasan kinerja BLU ditampilkan pada Portal Eksekutif Direksi.');
        }

        return $ctx;
    }

    /**
     * Entry-point cerdas dari `/dashboard-pimpinan` atau `/pimpinan`:
     * mengarahkan Direktur ke Portal Monitoring Read-Only dan Pimpinan RTPU ke Command Center.
     */
    public function entryPoint(): RedirectResponse
    {
        $ctx = $this->resolveActorContext();

        if ($ctx['isDirektur']) {
            return redirect()->route('pimpinan.direktur');
        }

        return redirect()->route('pimpinan.dashboard');
    }

    /**
     * Data bersama untuk sidebar & topbar Portal Pimpinan RTPU.
     */
    protected function sharedRtpuLayoutData(PortalUser $portalUser): array
    {
        $skQueueCount = Product::whereIn('status', ['menunggu_sk_pimpinan', 'menunggu_kurasi_rtpu'])->count();
        $b2bQueueCount = $this->countPendingB2bApprovals();

        return [
            'portalUser' => $portalUser,
            'skQueueCount' => $skQueueCount,
            'b2bQueueCount' => $b2bQueueCount,
            'totalDispositionQueue' => $skQueueCount + $b2bQueueCount,
        ];
    }

    /* =====================================================================
       PORTAL A — PIMPINAN RTPU (ACTION-FIRST COMMAND CENTER)
       ===================================================================== */

    /**
     * Halaman 1: Beranda & Meja Disposisi Pimpinan RTPU.
     */
    public function dashboard(Request $request): View|RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(false);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        $portalUser = $ctx['portalUser'];
        $activeTab = trim((string) $request->query('tab', 'sk_tarif'));
        if (! in_array($activeTab, ['sk_tarif', 'preorder_b2b'], true)) {
            $activeTab = 'sk_tarif';
        }
        $search = trim((string) $request->query('q', ''));

        $analytics = $this->buildFinancialAnalytics('2026', 'semua');

        // Antrean SK Tarif prioritas (menunggu_sk_pimpinan lebih dulu, lalu menunggu_kurasi_rtpu)
        $skQuery = Product::with(['unit', 'category', 'subCategory', 'submitter'])
            ->whereIn('status', ['menunggu_sk_pimpinan', 'menunggu_kurasi_rtpu'])
            ->orderByRaw("CASE status WHEN 'menunggu_sk_pimpinan' THEN 1 WHEN 'menunggu_kurasi_rtpu' THEN 2 ELSE 3 END")
            ->latest('updated_at');

        $this->applyProductSearch($skQuery, $search);
        $skQueueItems = $skQuery->take(8)->get();

        // Antrean Pre-Order & Kemitraan B2B prioritas
        $b2bAll = Order::with(['user', 'items.product.unit', 'items.product.category', 'invoice'])
            ->where('segment', 'b2b')
            ->latest('updated_at')
            ->get();

        $b2bQueueItems = $b2bAll
            ->filter(fn (Order $ord) => $this->isOrderPendingPimpinanApproval($ord))
            ->when($search !== '', fn (Collection $col) => $this->filterOrdersCollectionBySearch($col, $search))
            ->take(8)
            ->values();

        // Payload modal untuk interaksi langsung di Meja Disposisi
        $skPayloads = [];
        foreach ($skQueueItems as $prod) {
            $skPayloads[$prod->id] = $this->buildProductDecisionPayload($prod);
        }

        $b2bPayloads = [];
        foreach ($b2bQueueItems as $ord) {
            $b2bPayloads[$ord->id] = $this->buildB2bOrderPayload($ord);
        }

        $recentDecisions = $this->getRecentDecisionLogs(5);

        $kpis = [
            'sk_pending' => Product::whereIn('status', ['menunggu_sk_pimpinan', 'menunggu_kurasi_rtpu'])->count(),
            'sk_ready_exact' => Product::where('status', 'menunggu_sk_pimpinan')->count(),
            'b2b_pending' => $this->countPendingB2bApprovals(),
            'realized_revenue' => $analytics['kpis']['realized_revenue'],
            'pending_revenue' => $analytics['kpis']['pending_revenue'],
            'active_products' => $analytics['kpis']['active_products'],
            'verified_mitra' => $analytics['kpis']['verified_mitra'],
            'target_pnbp' => $analytics['kpis']['target_pnbp'],
            'target_percent' => $analytics['kpis']['target_percent'],
        ];

        return view('pimpinan.dashboard', array_merge(
            $this->sharedRtpuLayoutData($portalUser),
            [
                'kpis' => $kpis,
                'activeTab' => $activeTab,
                'search' => $search,
                'skQueueItems' => $skQueueItems,
                'b2bQueueItems' => $b2bQueueItems,
                'skPayloads' => $skPayloads,
                'b2bPayloads' => $b2bPayloads,
                'recentDecisions' => $recentDecisions,
                'analytics' => $analytics,
            ]
        ));
    }

    /**
     * Halaman 2: Otorisasi SK Tarif & HPP (Tab: Menunggu Pengesahan | SK Terbit / Tayang | Dikembalikan Revisi).
     */
    public function skTarif(Request $request): View|RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(false);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        $portalUser = $ctx['portalUser'];
        $tab = trim((string) $request->query('tab', 'menunggu'));
        if (! in_array($tab, ['menunggu', 'tayang', 'revisi'], true)) {
            $tab = 'menunggu';
        }
        $unitId = $request->query('unit_id');
        $search = trim((string) $request->query('q', ''));

        $tabCounts = [
            'menunggu' => Product::whereIn('status', ['menunggu_sk_pimpinan', 'menunggu_kurasi_rtpu'])->count(),
            'tayang' => Product::where('status', 'tayang')->count(),
            'revisi' => Product::whereIn('status', ['revisi', 'ditolak'])->count(),
        ];

        $query = Product::with(['unit', 'category', 'subCategory', 'submitter']);

        if ($tab === 'menunggu') {
            $query->whereIn('status', ['menunggu_sk_pimpinan', 'menunggu_kurasi_rtpu'])
                ->orderByRaw("CASE status WHEN 'menunggu_sk_pimpinan' THEN 1 WHEN 'menunggu_kurasi_rtpu' THEN 2 ELSE 3 END");
        } elseif ($tab === 'tayang') {
            $query->where('status', 'tayang');
        } else {
            $query->whereIn('status', ['revisi', 'ditolak']);
        }

        if ($unitId) {
            $query->where('unit_id', $unitId);
        }

        $this->applyProductSearch($query, $search);

        $products = $query->latest('updated_at')->paginate(10)->withQueryString();

        $productPayloads = [];
        foreach ($products as $prod) {
            $productPayloads[$prod->id] = $this->buildProductDecisionPayload($prod);
        }

        $allActive = Product::where('status', 'tayang')->get();
        $avgMarginPct = $allActive->count() > 0
            ? round($allActive->avg(function (Product $p) {
                $hpp = (float) $p->hpp;
                $b2b = (float) $p->price_b2b;

                return $hpp > 0 ? (($b2b - $hpp) / $hpp) * 100 : 0;
            }), 1)
            : 0.0;

        $units = Unit::orderBy('name')->get();

        return view('pimpinan.sk-tarif', array_merge(
            $this->sharedRtpuLayoutData($portalUser),
            [
                'products' => $products,
                'productPayloads' => $productPayloads,
                'tabCounts' => $tabCounts,
                'activeTab' => $tab,
                'units' => $units,
                'selectedUnitId' => $unitId,
                'search' => $search,
                'avgMarginPct' => $avgMarginPct,
            ]
        ));
    }

    /**
     * Aksi Backend Nyata 1: Setujui & Sahkan SK Tarif (Produk aktif/tayang + catat HistoriApproval + No. SK).
     */
    public function approveSkTarif(Request $request, Product $product): RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(true);
        /** @var PortalUser $portalUser */
        $portalUser = $ctx['portalUser'];
        /** @var User $authUser */
        $authUser = $ctx['authUser'];

        $validated = $request->validate([
            'price_b2b' => ['required', 'numeric', 'min:1000'],
            'price_b2c' => ['required', 'numeric', 'min:1000'],
            'hpp' => ['nullable', 'numeric', 'min:0'],
            'catatan_pimpinan' => ['nullable', 'string', 'max:1000'],
        ], [
            'price_b2b.required' => 'Harga katalog B2B wajib diisi.',
            'price_b2b.numeric' => 'Harga katalog B2B harus berupa angka valid.',
            'price_b2b.min' => 'Harga katalog B2B minimal Rp 1.000.',
            'price_b2c.required' => 'Harga katalog B2C wajib diisi.',
            'price_b2c.numeric' => 'Harga katalog B2C harus berupa angka valid.',
            'price_b2c.min' => 'Harga katalog B2C minimal Rp 1.000.',
        ]);

        $finalHpp = isset($validated['hpp']) && $validated['hpp'] !== ''
            ? (float) $validated['hpp']
            : (float) $product->hpp;
        $finalB2b = (float) $validated['price_b2b'];
        $finalB2c = (float) $validated['price_b2c'];

        if ($finalHpp > 0 && ($finalB2b < $finalHpp || $finalB2c < $finalHpp)) {
            return back()
                ->withInput()
                ->withErrors(['price_b2b' => 'Harga katalog B2B maupun B2C yang disahkan tidak boleh lebih rendah dari HPP per unit (Rp ' . number_format($finalHpp, 0, ',', '.') . ').']);
        }

        $marginRp = max(0, $finalB2b - $finalHpp);
        $marginPct = $finalHpp > 0 ? round(($marginRp / $finalHpp) * 100, 1) : 0.0;
        $skNumber = $this->generateSkNumber($product);
        $extraNote = trim((string) ($validated['catatan_pimpinan'] ?? ''));

        $noteBody = sprintf(
            '[SK TERBIT: %s] Disahkan secara final oleh %s (Kepala Unit UPA-RTPU PNJ). HPP: Rp %s | Tarif B2B: Rp %s | Tarif B2C: Rp %s | Margin: +%s%% (Skema Royalti 70/15/15 SK Direktur No. 128/2026).%s',
            $skNumber,
            $portalUser->name,
            number_format($finalHpp, 0, ',', '.'),
            number_format($finalB2b, 0, ',', '.'),
            number_format($finalB2c, 0, ',', '.'),
            number_format($marginPct, 1, '.', ''),
            $extraNote !== '' ? ' Catatan: ' . $extraNote : ''
        );

        DB::transaction(function () use ($product, $finalHpp, $finalB2b, $finalB2c, $noteBody, $authUser, $skNumber) {
            $product->update([
                'hpp' => $finalHpp,
                'price_b2b' => $finalB2b,
                'price_b2c' => $finalB2c,
                'show_price' => true,
                'status' => 'tayang',
                'curation_notes' => $this->appendNote($product->curation_notes, $noteBody),
            ]);

            $this->recordLegacyApprovalHistory(
                $product,
                $authUser,
                'Pengesahan SK Tarif Pimpinan RTPU (' . $skNumber . ')',
                $noteBody,
                'disetujui'
            );
        });

        return back()
            ->with('success', "SK Tarif {$skNumber} untuk produk \"{$product->name}\" ({$product->code}) resmi disahkan dan ditayangkan ke etalase katalog PNJ Prime.")
            ->with('approved_sk_product_id', $product->id)
            ->with('approved_sk_number', $skNumber)
            ->with('approved_sk_product_name', $product->name);
    }

    /**
     * Aksi Backend Nyata 2: Kembalikan ke Admin RTPU untuk Revisi (Catatan revisi wajib diisi).
     */
    public function reviseSkTarif(Request $request, Product $product): RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(true);
        /** @var PortalUser $portalUser */
        $portalUser = $ctx['portalUser'];
        /** @var User $authUser */
        $authUser = $ctx['authUser'];

        $validated = $request->validate([
            'catatan_revisi' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'catatan_revisi.required' => 'Catatan revisi wajib diisi sebelum mengembalikan pengajuan ke Admin RTPU.',
            'catatan_revisi.min' => 'Catatan revisi minimal 10 karakter agar arahan perbaikan jelas bagi Admin RTPU.',
        ]);

        $revisiText = trim($validated['catatan_revisi']);
        $noteBody = "[REVISI PIMPINAN RTPU] Dikembalikan ke Admin RTPU oleh {$portalUser->name}: {$revisiText}";

        DB::transaction(function () use ($product, $noteBody, $authUser) {
            $product->update([
                'status' => 'revisi',
                'curation_notes' => $this->appendNote($product->curation_notes, $noteBody),
            ]);

            $this->recordLegacyApprovalHistory(
                $product,
                $authUser,
                'Revisi SK Tarif oleh Pimpinan RTPU',
                $noteBody,
                'revisi'
            );
        });

        return back()->with(
            'success',
            "Pengajuan SK Tarif produk \"{$product->name}\" ({$product->code}) telah dikembalikan ke Admin RTPU dengan catatan revisi."
        );
    }

    /**
     * Cetak Dokumen Resmi SK Tarif (PDF 1 Halaman A4 Portrait Ber-Kop PNJ).
     */
    public function printSkTarif(Product $product): View|RedirectResponse
    {
        $ctx = $this->resolveActorContext();
        $portalUser = $ctx['portalUser'];

        $product->load(['unit', 'category', 'subCategory', 'submitter']);
        $payload = $this->buildProductDecisionPayload($product);
        $pimpinanRtpu = PortalUser::where('role', 'pimpinan_rtpu')->first() ?: $portalUser;

        return view('pimpinan.pdf.sk-tarif', [
            'product' => $product,
            'payload' => $payload,
            'pimpinanRtpu' => $pimpinanRtpu,
            'printedAt' => now(),
        ]);
    }

    /**
     * Halaman 3: Approval Pre-Order & Kemitraan B2B (Tab: Perlu Approval | Disetujui | Ditolak/Revisi).
     */
    public function approvalB2b(Request $request): View|RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(false);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        $portalUser = $ctx['portalUser'];
        $tab = trim((string) $request->query('tab', 'pending'));
        if (! in_array($tab, ['pending', 'approved', 'rejected'], true)) {
            $tab = 'pending';
        }
        $search = trim((string) $request->query('q', ''));

        $allB2b = Order::with(['user', 'items.product.unit', 'items.product.category', 'invoice'])
            ->where('segment', 'b2b')
            ->latest('updated_at')
            ->get();

        $pendingCol = $allB2b->filter(fn (Order $o) => $this->isOrderPendingPimpinanApproval($o))->values();
        $approvedCol = $allB2b->filter(fn (Order $o) => $o->status !== 'dibatalkan' && $this->isOrderApprovedByPimpinan($o))->values();
        $rejectedCol = $allB2b->filter(fn (Order $o) => $o->status === 'dibatalkan')->values();

        $tabCounts = [
            'pending' => $pendingCol->count(),
            'approved' => $approvedCol->count(),
            'rejected' => $rejectedCol->count(),
        ];

        $selectedCollection = match ($tab) {
            'approved' => $approvedCol,
            'rejected' => $rejectedCol,
            default => $pendingCol,
        };

        if ($search !== '') {
            $selectedCollection = $this->filterOrdersCollectionBySearch($selectedCollection, $search)->values();
        }

        $orderPayloads = [];
        foreach ($selectedCollection as $ord) {
            $orderPayloads[$ord->id] = $this->buildB2bOrderPayload($ord);
        }

        $totalB2bContractValue = $allB2b
            ->reject(fn (Order $o) => $o->status === 'dibatalkan')
            ->sum(fn (Order $o) => $this->calculateOrderFinancials($o)['grand_total']);

        $pendingB2bValue = $pendingCol->sum(fn (Order $o) => $this->calculateOrderFinancials($o)['grand_total']);

        return view('pimpinan.approval-b2b', array_merge(
            $this->sharedRtpuLayoutData($portalUser),
            [
                'orders' => $selectedCollection,
                'orderPayloads' => $orderPayloads,
                'tabCounts' => $tabCounts,
                'activeTab' => $tab,
                'search' => $search,
                'totalB2bContractValue' => $totalB2bContractValue,
                'pendingB2bValue' => $pendingB2bValue,
            ]
        ));
    }

    /**
     * Aksi Backend Nyata B2B 1: Setujui & Izinkan Penerbitan Invoice BLU.
     */
    public function approveB2b(Request $request, Order $order): RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(true);
        /** @var PortalUser $portalUser */
        $portalUser = $ctx['portalUser'];

        if ($order->segment !== 'b2b') {
            return back()->with('error', 'Pesanan ini bukan termasuk pengajuan Pre-Order / Kemitraan B2B.');
        }

        $validated = $request->validate([
            'catatan_disposisi' => ['nullable', 'string', 'max:1000'],
        ]);

        $order->load(['items.product.category', 'invoice']);
        $financials = $this->calculateOrderFinancials($order);
        $extraNote = trim((string) ($validated['catatan_disposisi'] ?? ''));

        $noteBody = sprintf(
            '[DISPOSISI PIMPINAN: DISETUJUI] Disetujui oleh %s (Kepala Unit UPA-RTPU). Izin penerbitan Invoice BLU 100%% Lunas sebesar Rp %s diberikan.%s',
            $portalUser->name,
            number_format($financials['grand_total'], 0, ',', '.'),
            $extraNote !== '' ? ' Arahan: ' . $extraNote : ''
        );

        DB::transaction(function () use ($order, $financials, $noteBody) {
            if (! $order->invoice) {
                Invoice::create([
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'order_id' => $order->id,
                    'dpp' => $financials['gross_subtotal'],
                    'discount_b2b' => $financials['discount_b2b'],
                    'shipping_cost' => $financials['shipping_cost'],
                    'ppn_amount' => $financials['ppn_amount'],
                    'pph23_amount' => $financials['pph23_amount'],
                    'emeterai_amount' => $financials['emeterai_amount'],
                    'grand_total' => $financials['grand_total'],
                    'va_number' => $this->generateVaNumber($order),
                    'payment_method' => 'va_mandiri_blu',
                    'payment_status' => 'unpaid',
                    'due_at' => now()->addDays(7),
                ]);
            }

            $nextStatus = in_array($order->status, ['diproses', 'siap_diambil', 'selesai'], true)
                ? $order->status
                : 'menunggu_pembayaran';

            $order->update([
                'status' => $nextStatus,
                'notes' => $this->appendNote($order->notes, $noteBody),
            ]);
        });

        return back()->with(
            'success',
            "Pengajuan B2B {$order->order_code} berhasil disetujui. Izin penerbitan Invoice BLU resmi telah aktif di sistem."
        );
    }

    /**
     * Aksi Backend Nyata B2B 2: Minta Revisi / Kembalikan Pengajuan B2B (Catatan wajib diisi).
     */
    public function reviseB2b(Request $request, Order $order): RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(true);
        /** @var PortalUser $portalUser */
        $portalUser = $ctx['portalUser'];

        if ($order->segment !== 'b2b') {
            return back()->with('error', 'Pesanan ini bukan termasuk pengajuan Pre-Order / Kemitraan B2B.');
        }

        $validated = $request->validate([
            'catatan_revisi' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'catatan_revisi.required' => 'Catatan permintaan revisi wajib diisi.',
            'catatan_revisi.min' => 'Catatan permintaan revisi minimal 10 karakter agar jelas bagi Admin RTPU dan Mitra.',
        ]);

        $order->load('invoice');
        $noteBody = "[REVISI PIMPINAN B2B] Permintaan revisi oleh {$portalUser->name}: " . trim($validated['catatan_revisi']);

        DB::transaction(function () use ($order, $noteBody) {
            if ($order->invoice && $order->invoice->payment_status === 'unpaid') {
                $order->invoice->update(['payment_status' => 'expired']);
            }

            $order->update([
                'status' => 'dibatalkan',
                'notes' => $this->appendNote($order->notes, $noteBody),
            ]);
        });

        return back()->with(
            'success',
            "Pengajuan B2B {$order->order_code} dikembalikan dengan catatan permintaan revisi resmi."
        );
    }

    /**
     * Halaman 4: Laporan Pendapatan BLU (Pimpinan RTPU).
     */
    public function laporan(Request $request): View|RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(false);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        $portalUser = $ctx['portalUser'];
        $period = trim((string) $request->query('period', 'semua'));
        $source = trim((string) $request->query('source', 'semua'));
        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $search = trim((string) $request->query('q', ''));

        $analytics = $this->buildFinancialAnalytics($period, $source, $startDate, $endDate, $search);

        return view('pimpinan.laporan', array_merge(
            $this->sharedRtpuLayoutData($portalUser),
            [
                'analytics' => $analytics,
                'transactions' => $analytics['filtered_orders'],
                'orderFinancials' => $analytics['order_financials'],
                'period' => $period,
                'source' => $source,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'search' => $search,
            ]
        ));
    }

    /**
     * Ekspor Laporan Pendapatan BLU (CSV Excel sep=; dengan CRLF & ASCII bersih) untuk Pimpinan RTPU.
     */
    public function exportLaporanCsv(Request $request): StreamedResponse|RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(false);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        return $this->streamBluRevenueCsv($request, 'pnj-prime-laporan-pendapatan-blu-rtpu');
    }

    /**
     * Cetak Laporan Pendapatan BLU (PDF 1 Halaman A4 Portrait Ber-Kop PNJ) untuk Pimpinan RTPU.
     */
    public function printLaporan(Request $request): View|RedirectResponse
    {
        $ctx = $this->guardPimpinanRtpu(false);
        if ($ctx instanceof RedirectResponse) {
            return $ctx;
        }

        $portalUser = $ctx['portalUser'];
        $period = trim((string) $request->query('period', 'semua'));
        $source = trim((string) $request->query('source', 'semua'));
        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $search = trim((string) $request->query('q', ''));

        $analytics = $this->buildFinancialAnalytics($period, $source, $startDate, $endDate, $search);
        $pimpinanRtpu = PortalUser::where('role', 'pimpinan_rtpu')->first() ?: $portalUser;

        return view('pimpinan.pdf.laporan-blu', [
            'portalUser' => $portalUser,
            'pimpinanRtpu' => $pimpinanRtpu,
            'analytics' => $analytics,
            'transactions' => $analytics['filtered_orders'],
            'orderFinancials' => $analytics['order_financials'],
            'periodLabel' => $this->resolvePeriodLabel($period, $startDate, $endDate),
            'sourceLabel' => $this->resolveSourceLabel($source),
            'printedAt' => now(),
        ]);
    }

    /* =====================================================================
       PORTAL B — DIREKTUR / WADIR (MONITORING-FIRST 100% READ-ONLY)
       ===================================================================== */

    /**
     * Halaman Tunggal Portal Eksekutif Direksi (Monitoring-First Read-Only — Mockup 32).
     */
    public function direktur(Request $request): View
    {
        $ctx = $this->resolveActorContext();
        /** @var PortalUser $portalUser */
        $portalUser = $ctx['portalUser'];

        $period = trim((string) $request->query('period', '2026'));
        if (! in_array($period, ['2026', 'semua', 'semester_1', 'semester_2'], true)) {
            $period = '2026';
        }
        $search = trim((string) $request->query('q', ''));

        $analytics = $this->buildFinancialAnalytics($period, 'semua', '', '', $search);

        return view('pimpinan.direktur', [
            'portalUser' => $portalUser,
            'isDirektur' => true,
            'period' => $period,
            'periodLabel' => $this->resolvePeriodLabel($period),
            'search' => $search,
            'analytics' => $analytics,
            'transactions' => $analytics['filtered_orders'],
            'orderFinancials' => $analytics['order_financials'],
        ]);
    }

    /**
     * Ekspor Laporan Eksekutif Direksi (CSV Excel sep=; dengan CRLF & ASCII bersih — Read-Only).
     */
    public function exportDirekturCsv(Request $request): StreamedResponse
    {
        $this->resolveActorContext();

        return $this->streamBluRevenueCsv($request, 'pnj-prime-laporan-eksekutif-direksi-blu');
    }

    /**
     * Cetak Laporan Eksekutif Direksi (PDF 1 Halaman A4 Portrait Ber-Kop Direktorat PNJ — Read-Only).
     */
    public function printDirekturLaporan(Request $request): View
    {
        $ctx = $this->resolveActorContext();
        /** @var PortalUser $portalUser */
        $portalUser = $ctx['portalUser'];

        $period = trim((string) $request->query('period', '2026'));
        $search = trim((string) $request->query('q', ''));

        $analytics = $this->buildFinancialAnalytics($period, 'semua', '', '', $search);
        $direkturUser = PortalUser::where('role', 'direktur')->first() ?: $portalUser;

        return view('pimpinan.pdf.laporan-direktur', [
            'portalUser' => $portalUser,
            'direkturUser' => $direkturUser,
            'analytics' => $analytics,
            'transactions' => $analytics['filtered_orders'],
            'orderFinancials' => $analytics['order_financials'],
            'periodLabel' => $this->resolvePeriodLabel($period),
            'printedAt' => now(),
        ]);
    }

    /* =====================================================================
       ENGINE ANALITIK FINANSIAL BLU, 4 PILAR, GRAFIK 12 BULAN & EKSPOR CSV
       ===================================================================== */

    protected function buildFinancialAnalytics(
        string $period = '2026',
        string $source = 'semua',
        string $startDate = '',
        string $endDate = '',
        string $search = ''
    ): array {
        $query = Order::with(['user', 'items.product.unit', 'items.product.category', 'items.product.subCategory', 'invoice'])
            ->latest('created_at');

        // Filter periode
        if ($startDate !== '') {
            try {
                $query->whereDate('created_at', '>=', Carbon::parse($startDate)->format('Y-m-d'));
            } catch (Throwable $e) {
                // Abaikan tanggal tidak valid
            }
        }
        if ($endDate !== '') {
            try {
                $query->whereDate('created_at', '<=', Carbon::parse($endDate)->format('Y-m-d'));
            } catch (Throwable $e) {
                // Abaikan tanggal tidak valid
            }
        }
        if ($startDate === '' && $endDate === '') {
            if ($period === 'semester_1') {
                $query->whereMonth('created_at', '>=', 1)->whereMonth('created_at', '<=', 6);
            } elseif ($period === 'semester_2') {
                $query->whereMonth('created_at', '>=', 7)->whereMonth('created_at', '<=', 12);
            } elseif ($period === 'q1') {
                $query->whereMonth('created_at', '>=', 1)->whereMonth('created_at', '<=', 3);
            } elseif ($period === 'q2') {
                $query->whereMonth('created_at', '>=', 4)->whereMonth('created_at', '<=', 6);
            } elseif ($period === 'q3') {
                $query->whereMonth('created_at', '>=', 7)->whereMonth('created_at', '<=', 9);
            } elseif ($period === 'q4') {
                $query->whereMonth('created_at', '>=', 10)->whereMonth('created_at', '<=', 12);
            }
        }

        // Filter sumber pendapatan
        if ($source === 'barang') {
            $query->where('order_type', 'ready_stock');
        } elseif ($source === 'pre_order') {
            $query->where('order_type', 'pre_order');
        } elseif ($source === 'lab') {
            $query->where(function ($q) {
                $q->where('order_type', 'lab_reservation')
                    ->orWhereHas('items.product.category', fn ($c) => $c->where('code', 'LAB'));
            });
        } elseif ($source === 'jasa') {
            $query->whereHas('items.product.category', fn ($c) => $c->where('code', 'JSA'));
        }

        $orders = $query->get();
        if ($search !== '') {
            $orders = $this->filterOrdersCollectionBySearch($orders, $search)->values();
        }

        $orderFinancials = [];
        $realizedRevenue = 0.0;
        $pendingRevenue = 0.0;
        $totalContractValue = 0.0;
        $totalDpp = 0.0;
        $totalPpn = 0.0;
        $totalPph23 = 0.0;
        $totalEmeterai = 0.0;
        $paidTransactions = 0;
        $b2bCount = 0;
        $b2cCount = 0;

        // 4 Pilar Komersialisasi (dihitung nyata dari order aktif)
        $pillarsRaw = [
            'barang' => [
                'key' => 'barang',
                'title' => 'Penjualan Modul & Produk Ready Stock',
                'color' => '#00877A',
                'amount' => 0.0,
                'count' => 0,
                'units' => [],
            ],
            'lab' => [
                'key' => 'lab',
                'title' => 'Sewa Lab, Workshop CNC & Fasilitas PNJ',
                'color' => '#006E63',
                'amount' => 0.0,
                'count' => 0,
                'units' => [],
            ],
            'pre_order' => [
                'key' => 'pre_order',
                'title' => 'Pre-Order Fabrikasi & Produk Inovasi (MTO)',
                'color' => '#0F766E',
                'amount' => 0.0,
                'count' => 0,
                'units' => [],
            ],
            'jasa' => [
                'key' => 'jasa',
                'title' => 'Layanan Jasa Pengujian & Konsultansi Teknis',
                'color' => '#64748B',
                'amount' => 0.0,
                'count' => 0,
                'units' => [],
            ],
        ];

        // Seri 12 bulan untuk 4 kategori grafik (Semua, Produk Barang, Sewa Lab & Fasilitas, Layanan Jasa)
        $monthlySeries = [
            'semua' => array_fill(1, 12, 0.0),
            'barang' => array_fill(1, 12, 0.0),
            'lab' => array_fill(1, 12, 0.0),
            'jasa' => array_fill(1, 12, 0.0),
        ];

        foreach ($orders as $ord) {
            $fin = $this->calculateOrderFinancials($ord);
            $orderFinancials[$ord->id] = $fin;

            $invStatus = $ord->invoice?->payment_status ?? 'unpaid';
            $isCancelled = $ord->status === 'dibatalkan' || $invStatus === 'expired';
            if ($isCancelled) {
                continue;
            }

            $val = $fin['grand_total'];
            $totalContractValue += $val;
            $totalDpp += $fin['dpp_net'];
            $totalPpn += $fin['ppn_amount'];
            $totalPph23 += $fin['pph23_amount'];
            $totalEmeterai += $fin['emeterai_amount'];

            if ($ord->segment === 'b2b') {
                $b2bCount++;
            } else {
                $b2cCount++;
            }

            if ($invStatus === 'paid') {
                $realizedRevenue += $val;
                $paidTransactions++;
            } else {
                $pendingRevenue += $val;
            }

            // Tentukan pilar & bucket kategori
            $firstProduct = $ord->items->first()?->product;
            $catCode = $firstProduct?->category?->code ?? 'BRG';
            $unitName = $firstProduct?->unit?->name;

            $pillarKey = $this->resolvePillarKey($ord->order_type, $catCode);
            $pillarsRaw[$pillarKey]['amount'] += $val;
            $pillarsRaw[$pillarKey]['count']++;
            if ($unitName && ! in_array($unitName, $pillarsRaw[$pillarKey]['units'], true)) {
                $pillarsRaw[$pillarKey]['units'][] = $unitName;
            }

            // Kelompokkan ke bulan transaksi (paid_at diprioritaskan, lalu created_at)
            $txDate = $ord->invoice?->paid_at ?? $ord->created_at ?? now();
            $monthIndex = (int) $txDate->format('n');
            $monthlySeries['semua'][$monthIndex] += $val;

            if ($catCode === 'JSA') {
                $monthlySeries['jasa'][$monthIndex] += $val;
            } elseif ($ord->order_type === 'lab_reservation' || $catCode === 'LAB') {
                $monthlySeries['lab'][$monthIndex] += $val;
            } else {
                $monthlySeries['barang'][$monthIndex] += $val;
            }
        }

        // Hitung persentase 4 pilar
        $pillarDenominator = max(1.0, $totalContractValue);
        $pillars = [];
        foreach ($pillarsRaw as $p) {
            $pct = $totalContractValue > 0 ? round(($p['amount'] / $pillarDenominator) * 100, 1) : 0.0;
            $unitsSummary = count($p['units']) > 0
                ? 'Unit Kontributor: ' . implode(', ', array_slice($p['units'], 0, 3))
                : 'Belum ada transaksi tercatat pada pilar ini';
            $pillars[] = [
                'key' => $p['key'],
                'title' => $p['title'],
                'color' => $p['color'],
                'amount' => $p['amount'],
                'amount_short' => $this->formatRupiahShort($p['amount']),
                'count' => $p['count'],
                'percent' => $pct,
                'subtitle' => $unitsSummary,
            ];
        }

        // Target PNBP RBA dari pengaturan_sistem (fallback terukur dan realistis berbasis skala data aktual)
        $targetPnbp = $this->resolveTargetPnbp($realizedRevenue, $totalContractValue);
        $activeRevenueBase = $realizedRevenue > 0 ? $realizedRevenue : $totalContractValue;
        $targetPercent = $targetPnbp > 0 ? round(($activeRevenueBase / $targetPnbp) * 100, 1) : 0.0;
        $projectedYearEnd = $realizedRevenue + round($pendingRevenue * 0.85, 2);

        // Siapkan garis target RBA bulanan (bertumbuh bertahap Jan–Des)
        $monthlyTarget = [];
        $baseMonthlyTarget = $targetPnbp / 12;
        for ($m = 1; $m <= 12; $m++) {
            $weight = 0.72 + (($m - 1) * (0.56 / 11));
            $monthlyTarget[$m] = round($baseMonthlyTarget * $weight, 0);
        }

        // Bangun payload grafik terstruktur untuk 4 tab kategori
        $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $chartDatasets = [];
        foreach ($monthlySeries as $key => $valuesByMonth) {
            $values = array_values($valuesByMonth);
            $targets = $key === 'semua'
                ? array_values($monthlyTarget)
                : array_map(fn ($v) => round($v * ($key === 'barang' ? 0.45 : ($key === 'lab' ? 0.35 : 0.20)), 0), array_values($monthlyTarget));

            $maxVal = max(array_merge($values, $targets, [1000000]));
            $peakVal = max($values);
            $peakIdx = array_search($peakVal, $values, true);
            $peakIdx = $peakIdx === false ? 0 : (int) $peakIdx;
            $sumVal = array_sum($values);
            $activeMonths = max(1, count(array_filter($values, fn ($v) => $v > 0)));
            $avgMonthly = $sumVal / $activeMonths;
            $variance = $sumVal - array_sum($targets);

            $chartDatasets[$key] = [
                'values' => $values,
                'targets' => $targets,
                'max_scale' => $maxVal,
                'peak_index' => $peakIdx,
                'peak_month' => $monthLabels[$peakIdx],
                'peak_value' => $peakVal,
                'peak_short' => $this->formatRupiahShort($peakVal),
                'avg_monthly' => $avgMonthly,
                'avg_short' => $this->formatRupiahShort($avgMonthly),
                'total_value' => $sumVal,
                'variance' => $variance,
            ];
        }

        $activeProductsCount = Product::where('status', 'tayang')->count();
        $totalProductsCount = Product::count();
        $verifiedMitraCount = PortalUser::whereIn('role', ['mitra', 'b2b'])->where('kyc_status', 'approved')->count();
        $totalMitraCount = PortalUser::whereIn('role', ['mitra', 'b2b'])->count();

        return [
            'kpis' => [
                'realized_revenue' => $realizedRevenue,
                'realized_short' => $this->formatRupiahShort($realizedRevenue),
                'pending_revenue' => $pendingRevenue,
                'pending_short' => $this->formatRupiahShort($pendingRevenue),
                'total_contract_value' => $totalContractValue,
                'total_contract_short' => $this->formatRupiahShort($totalContractValue),
                'total_transactions' => $b2bCount + $b2cCount,
                'paid_transactions' => $paidTransactions,
                'b2b_count' => $b2bCount,
                'b2c_count' => $b2cCount,
                'total_dpp' => $totalDpp,
                'total_ppn' => $totalPpn,
                'total_pph23' => $totalPph23,
                'total_emeterai' => $totalEmeterai,
                'target_pnbp' => $targetPnbp,
                'target_short' => $this->formatRupiahShort($targetPnbp),
                'target_percent' => $targetPercent,
                'projected_year_end' => $projectedYearEnd,
                'projected_short' => $this->formatRupiahShort($projectedYearEnd),
                'active_products' => $activeProductsCount,
                'total_products' => $totalProductsCount,
                'verified_mitra' => $verifiedMitraCount,
                'total_mitra' => $totalMitraCount,
            ],
            'pillars' => $pillars,
            'month_labels' => $monthLabels,
            'chart_datasets' => $chartDatasets,
            'filtered_orders' => $orders,
            'order_financials' => $orderFinancials,
        ];
    }

    /**
     * Stream CSV Excel-ready dengan baris pembuka `sep=;\r\n` tanpa UTF-8 BOM,
     * delimiter `;`, line ending `\r\n`, dan teks ASCII bersih.
     */
    protected function streamBluRevenueCsv(Request $request, string $filePrefix): StreamedResponse
    {
        $period = trim((string) $request->query('period', 'semua'));
        $source = trim((string) $request->query('source', 'semua'));
        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $search = trim((string) $request->query('q', ''));

        $analytics = $this->buildFinancialAnalytics($period, $source, $startDate, $endDate, $search);
        $orders = $analytics['filtered_orders'];
        $financialsMap = $analytics['order_financials'];

        $filename = $filePrefix . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders, $financialsMap) {
            $handle = fopen('php://output', 'w');

            // Tulis tepat "sep=;\r\n" pada byte ke-0 (tanpa UTF-8 BOM) agar Excel otomatis memecah kolom
            fwrite($handle, "sep=;\r\n");

            $this->writeExcelCsvRow($handle, [
                'Nomor Invoice',
                'Kode Pesanan',
                'Tanggal Transaksi',
                'Kanal',
                'Pemesan / Mitra Industri',
                'Unit Pengelola',
                'Produk / Layanan',
                'Sumber Pendapatan',
                'DPP Bersih (Rp)',
                'PPN 11% (Rp)',
                'PPh 23 2% (Rp)',
                'e-Meterai (Rp)',
                'Total Tagihan BLU (Rp)',
                'Status Pembayaran',
                'Status Pesanan',
            ]);

            foreach ($orders as $order) {
                $fin = $financialsMap[$order->id] ?? $this->calculateOrderFinancials($order);
                $firstProduct = $order->items->first()?->product;
                $customerName = $order->segment === 'b2b'
                    ? ($order->user?->company_name ?: ($order->user?->name ?? '-'))
                    : ($order->user?->name ?? '-');
                $unitName = $firstProduct?->unit?->name ?? '-';
                $services = $order->items->map(fn ($i) => $i->product?->name)->filter()->implode(' | ');
                $sourceLabel = $this->resolveOrderSourceLabel($order->order_type, $firstProduct?->category?->code);
                $payStatus = match ($order->invoice?->payment_status ?? 'unpaid') {
                    'paid' => 'Lunas 100%',
                    'expired' => 'Kedaluwarsa',
                    default => 'Menunggu Pelunasan',
                };

                $this->writeExcelCsvRow($handle, [
                    $order->invoice?->invoice_number ?? 'Belum Terbit',
                    $order->order_code,
                    optional($order->created_at)->format('Y-m-d H:i'),
                    strtoupper($order->segment),
                    $customerName,
                    $unitName,
                    $services ?: '-',
                    $sourceLabel,
                    (int) round((float) $fin['dpp_net']),
                    (int) round((float) $fin['ppn_amount']),
                    (int) round((float) $fin['pph23_amount']),
                    (int) round((float) $fin['emeterai_amount']),
                    (int) round((float) $fin['grand_total']),
                    $payStatus,
                    $this->translateOrderStatus($order->status),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Tulis satu baris CSV standar Excel dengan delimiter `;`, line ending `\r\n`,
     * dan sanitasi karakter ke ASCII bersih.
     *
     * @param  resource  $handle
     * @param  array<int, mixed>  $row
     */
    protected function writeExcelCsvRow($handle, array $row): void
    {
        $escaped = array_map(function ($cell): string {
            $clean = $this->sanitizeCsvAscii($cell);
            if (str_contains($clean, ';') || str_contains($clean, '"') || str_contains($clean, "\n") || str_contains($clean, "\r")) {
                return '"' . str_replace('"', '""', $clean) . '"';
            }

            return $clean;
        }, $row);

        fwrite($handle, implode(';', $escaped) . "\r\n");
    }

    /**
     * Normalisasi nilai sel CSV menjadi teks ASCII bersih (mengganti em-dash, en-dash,
     * tanda kutip tipografis, dan karakter non-ASCII agar tampil rapi di Microsoft Excel).
     */
    protected function sanitizeCsvAscii(mixed $value): string
    {
        $text = (string) ($value ?? '');
        $text = str_replace(
            ["\u{2014}", "\u{2013}", "\u{2011}", "\u{2212}", "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}", "\u{2026}", "\u{2022}", "\u{00A0}"],
            ['-', '-', '-', '-', '"', '"', "'", "'", '...', '-', ' '],
            $text
        );
        $text = Str::ascii($text);
        $text = preg_replace('/[\r\n]+/', ' ', $text) ?? $text;
        $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?? $text;

        return trim($text);
    }

    /* =====================================================================
       HELPER PAYLOAD MODAL 31 (SK TARIF), MODAL B2B, & HISTORI APPROVAL
       ===================================================================== */

    protected function buildProductDecisionPayload(Product $product): array
    {
        $hpp = (float) $product->hpp;
        $priceB2b = (float) $product->price_b2b;
        $priceB2c = (float) $product->price_b2c;
        $marginRp = max(0, $priceB2b - $hpp);
        $marginPct = $hpp > 0 ? round(($marginRp / $hpp) * 100, 1) : 0.0;

        $royaltyInovator = round($marginRp * 0.70, 0);
        $royaltyRtpu = round($marginRp * 0.15, 0);
        $royaltyLab = max(0, $marginRp - $royaltyInovator - $royaltyRtpu);

        $isLab = $product->order_type === 'lab_reservation';
        $rateUnit = $isLab ? '/ Sesi' : '/ Unit';
        $curationScore = $this->computeCurationScore($product);
        $skNumber = $this->extractSkNumber($product);

        $statusLabel = match ($product->status) {
            'menunggu_sk_pimpinan' => 'Siap Disahkan',
            'menunggu_kurasi_rtpu' => 'Tahap Kurasi RTPU',
            'tayang' => 'SK Terbit / Tayang',
            'revisi' => 'Dikembalikan Revisi',
            'ditolak' => 'Ditolak',
            default => 'Draf',
        };

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'description' => $product->description ?: 'Produk inovasi hilirisasi riset terapan Politeknik Negeri Jakarta.',
            'unit_name' => $product->unit?->name ?? 'Unit Pengelola PNJ',
            'unit_code' => $product->unit?->code ?? 'PNJ',
            'category_name' => $product->category?->name ?? 'Barang',
            'category_code' => $product->category?->code ?? 'BRG',
            'sub_category_name' => $product->subCategory?->name ?? 'Inovasi',
            'order_type' => $product->order_type,
            'order_type_label' => $this->resolveOrderSourceLabel($product->order_type, $product->category?->code),
            'rate_unit' => $rateUnit,
            'submitter_name' => $product->submitter?->name ?? 'Admin P3M PNJ',
            'curation_score' => $curationScore['score'],
            'curation_grade' => $curationScore['grade'],
            'status' => $product->status,
            'status_label' => $statusLabel,
            'hpp' => $hpp,
            'hpp_breakdown' => $this->buildHppBreakdown($product),
            'price_b2b' => $priceB2b,
            'price_b2c' => $priceB2c,
            'margin_rp' => $marginRp,
            'margin_pct' => $marginPct,
            'royalty_inovator' => $royaltyInovator,
            'royalty_rtpu' => $royaltyRtpu,
            'royalty_lab' => $royaltyLab,
            'stock' => (int) $product->stock,
            'sk_number' => $skNumber,
            'curation_notes' => $product->curation_notes ?: 'Lolos verifikasi administratif dan teknis Admin RTPU.',
            'updated_at_label' => optional($product->updated_at)->translatedFormat('d M Y, H:i') . ' WIB',
            'approve_url' => route('pimpinan.sk-tarif.approve', $product),
            'revise_url' => route('pimpinan.sk-tarif.revise', $product),
            'print_sk_url' => route('pimpinan.sk-tarif.print', $product),
        ];
    }

    protected function buildHppBreakdown(Product $product): array
    {
        $total = round((float) $product->hpp, 0);
        $catCode = $product->category?->code ?? 'BRG';

        if ($product->order_type === 'lab_reservation' || $catCode === 'LAB') {
            $p1 = round($total * 0.55, 0);
            $p2 = round($total * 0.30, 0);
            $p3 = max(0, $total - $p1 - $p2);

            return [
                ['label' => 'Operasional Mesin & Daya', 'amount' => $p1, 'desc' => 'Utilitas daya, perawatan & kalibrasi'],
                ['label' => 'Teknisi & Operator Lab', 'amount' => $p2, 'desc' => 'Pendampingan laboran bersertifikat'],
                ['label' => 'Bahan Habis Pakai & QC', 'amount' => $p3, 'desc' => 'Consumables & lembar hasil uji'],
            ];
        }

        if ($catCode === 'JSA') {
            $p1 = round($total * 0.50, 0);
            $p2 = round($total * 0.35, 0);
            $p3 = max(0, $total - $p1 - $p2);

            return [
                ['label' => 'Instrumentasi & Pengujian', 'amount' => $p1, 'desc' => 'Alat uji berstandar SNI / ASTM'],
                ['label' => 'Tim Analis & Ahli Lab', 'amount' => $p2, 'desc' => 'Honorarium penguji & validator'],
                ['label' => 'Sertifikasi & Pelaporan', 'amount' => $p3, 'desc' => 'Dokumen laporan & verifikasi mutu'],
            ];
        }

        $p1 = round($total * 0.65, 0);
        $p2 = round($total * 0.24, 0);
        $p3 = max(0, $total - $p1 - $p2);

        return [
            ['label' => 'Komponen & Bahan Baku', 'amount' => $p1, 'desc' => 'Material utama, PCB & modul sensor'],
            ['label' => 'Fabrikasi & Perakitan Lab', 'amount' => $p2, 'desc' => 'Jasa perakitan mesin Lab PNJ'],
            ['label' => 'QC, Kalibrasi & Kemasan', 'amount' => $p3, 'desc' => 'Uji beban, enclosure & finishing'],
        ];
    }

    protected function computeCurationScore(Product $product): array
    {
        $score = 86;
        if (strlen((string) $product->description) >= 80) {
            $score += 3;
        }
        if ($product->image_path) {
            $score += 2;
        }
        if ((float) $product->hpp > 0 && (float) $product->price_b2b > (float) $product->hpp) {
            $score += 3;
        }
        if ($product->status === 'menunggu_sk_pimpinan' || $product->status === 'tayang') {
            $score += 2;
        }
        $score = min(98, $score);

        $grade = $score >= 90 ? 'Sangat Layak' : ($score >= 80 ? 'Layak' : 'Perlu Evaluasi');

        return ['score' => $score, 'grade' => $grade];
    }

    protected function calculateOrderFinancials(Order $order): array
    {
        $itemsSubtotal = 0.0;
        $hasServiceOrLab = $order->order_type === 'lab_reservation';
        $isB2b = $order->segment === 'b2b';

        foreach ($order->items as $item) {
            $fallbackPrice = $isB2b ? ($item->product?->price_b2b ?? 0) : ($item->product?->price_b2c ?? 0);
            $unitPrice = (float) ($item->unit_price > 0 ? $item->unit_price : $fallbackPrice);
            $lineTotal = (float) ($item->subtotal > 0 ? $item->subtotal : ($unitPrice * $item->quantity));
            $itemsSubtotal += $lineTotal;

            $catCode = $item->product?->category?->code;
            if (in_array($catCode, ['JSA', 'LAB'], true)) {
                $hasServiceOrLab = true;
            }
        }

        if ($order->invoice) {
            $inv = $order->invoice;
            $grossSubtotal = (float) $inv->dpp > 0 ? (float) $inv->dpp : $itemsSubtotal;
            $discount = (float) $inv->discount_b2b;
            $shipping = (float) $inv->shipping_cost;
            $dppNet = max(0, $grossSubtotal - $discount + $shipping);
            $ppn = (float) $inv->ppn_amount;
            $pph23 = (float) $inv->pph23_amount;
            $emeterai = (float) $inv->emeterai_amount;
            $grandTotal = (float) $inv->grand_total;
        } else {
            $grossSubtotal = $itemsSubtotal;
            $discount = 0.0;
            $shipping = 0.0;
            $dppNet = $grossSubtotal;
            $ppn = round($dppNet * 0.11, 2);
            $pph23 = ($isB2b && $hasServiceOrLab) ? round($dppNet * 0.02, 2) : 0.0;
            $emeterai = $isB2b ? 10000.0 : 0.0;
            $grandTotal = max(0, $dppNet + $ppn - $pph23 + $emeterai);
        }

        return [
            'gross_subtotal' => $grossSubtotal,
            'discount_b2b' => $discount,
            'shipping_cost' => $shipping,
            'dpp_net' => $dppNet,
            'ppn_amount' => $ppn,
            'pph23_amount' => $pph23,
            'emeterai_amount' => $emeterai,
            'grand_total' => $grandTotal,
            'pph23_applicable' => $hasServiceOrLab,
        ];
    }

    protected function buildB2bOrderPayload(Order $order): array
    {
        $financials = $this->calculateOrderFinancials($order);
        $user = $order->user;
        $inv = $order->invoice;

        $itemsList = $order->items->map(function ($item) {
            $unitPrice = (float) ($item->unit_price > 0 ? $item->unit_price : ($item->product?->price_b2b ?? 0));

            return [
                'name' => $item->product?->name ?? '-',
                'code' => $item->product?->code ?? '-',
                'unit' => $item->product?->unit?->name ?? '-',
                'category' => $item->product?->category?->name ?? '-',
                'quantity' => (int) $item->quantity,
                'unit_price' => $unitPrice,
                'subtotal' => (float) ($item->subtotal > 0 ? $item->subtotal : ($unitPrice * $item->quantity)),
            ];
        })->values()->all();

        $approvalState = $order->status === 'dibatalkan'
            ? 'rejected'
            : ($this->isOrderApprovedByPimpinan($order) ? 'approved' : 'pending');

        $approvalStateLabel = match ($approvalState) {
            'approved' => 'Disetujui — Izin Invoice Aktif',
            'rejected' => 'Ditolak / Diminta Revisi',
            default => 'Menunggu Approval Pimpinan RTPU',
        };

        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'order_type' => $order->order_type,
            'order_type_label' => $this->resolveOrderSourceLabel($order->order_type, $order->items->first()?->product?->category?->code),
            'status' => $order->status,
            'status_label' => $this->translateOrderStatus($order->status),
            'approval_state' => $approvalState,
            'approval_state_label' => $approvalStateLabel,
            'company_name' => $user?->company_name ?: ($user?->name ?? 'Mitra Industri B2B'),
            'pic_name' => $user?->name ?? '-',
            'email' => $user?->email ?? '-',
            'phone' => $user?->phone ?? '-',
            'npwp' => $user?->npwp ?? '-',
            'nib' => $user?->nib ?? '-',
            'kyc_status' => $user?->kyc_status ?? 'approved',
            'shipping_address' => $order->shipping_address ?: ($user?->address ?? '-'),
            'created_at_label' => optional($order->created_at)->translatedFormat('d M Y, H:i') . ' WIB',
            'booking_date' => $order->booking_date ? $order->booking_date->translatedFormat('d M Y') : null,
            'booking_slot' => $order->booking_slot,
            'estimasi_hari' => $order->estimasi_hari ?? 7,
            'attachment_name' => $order->attachment_path ? basename($order->attachment_path) : null,
            'notes' => $order->notes ?: 'Pengajuan telah melewati pemeriksaan kelengkapan awal Admin RTPU.',
            'total_qty' => (int) $order->items->sum('quantity'),
            'items' => $itemsList,
            'financials' => $financials,
            'invoice_number' => $inv?->invoice_number ?? 'Akan diterbitkan otomatis',
            'va_number' => $inv?->va_number ?? $this->generateVaNumber($order),
            'payment_status' => $inv?->payment_status ?? 'unpaid',
            'approve_url' => route('pimpinan.approval-b2b.approve', $order),
            'revise_url' => route('pimpinan.approval-b2b.revise', $order),
        ];
    }

    protected function getRecentDecisionLogs(int $limit = 5): array
    {
        $logs = collect();
        $seenProductTitles = [];

        // 1. Produk yang sudah disahkan atau dikembalikan revisi
        $recentProducts = Product::with('unit')
            ->whereIn('status', ['tayang', 'revisi', 'ditolak'])
            ->latest('updated_at')
            ->take(6)
            ->get();

        foreach ($recentProducts as $prod) {
            $normalizedTitle = Str::lower(trim((string) $prod->name));
            if ($normalizedTitle !== '') {
                $seenProductTitles[$normalizedTitle] = true;
                $seenProductTitles[Str::lower(trim(Str::limit((string) $prod->name, 200, '')))] = true;
            }

            $isApproved = $prod->status === 'tayang';
            $skNo = $isApproved ? $this->extractSkNumber($prod) : null;
            $logs->push([
                'type' => 'SK Tarif',
                'title' => $prod->name,
                'meta' => ($prod->unit?->name ?? 'Unit PNJ') . ($skNo ? ' • ' . $skNo : ' • ' . $prod->code),
                'status_label' => $isApproved ? 'SK Disahkan' : ($prod->status === 'revisi' ? 'Diminta Revisi' : 'Ditolak'),
                'tone' => $isApproved ? 'emerald' : ($prod->status === 'revisi' ? 'amber' : 'rose'),
                'timestamp' => $prod->updated_at ?? now(),
                'time_label' => optional($prod->updated_at)->translatedFormat('d M Y, H:i') . ' WIB',
                'dedup_key' => 'product|' . $normalizedTitle,
            ]);
        }

        // 2. Order B2B yang telah mendapat keputusan disposisi
        $recentB2b = Order::with('user')
            ->where('segment', 'b2b')
            ->latest('updated_at')
            ->take(5)
            ->get();

        foreach ($recentB2b as $ord) {
            if ($ord->status === 'dibatalkan' || $this->isOrderApprovedByPimpinan($ord)) {
                $isApproved = $ord->status !== 'dibatalkan';
                $logs->push([
                    'type' => 'Approval B2B',
                    'title' => ($ord->user?->company_name ?: $ord->user?->name ?? 'Mitra B2B') . ' (' . $ord->order_code . ')',
                    'meta' => $isApproved ? 'Izin penerbitan Invoice BLU aktif' : 'Dikembalikan untuk revisi penawaran',
                    'status_label' => $isApproved ? 'Disetujui' : 'Revisi B2B',
                    'tone' => $isApproved ? 'teal' : 'rose',
                    'timestamp' => $ord->updated_at ?? now(),
                    'time_label' => optional($ord->updated_at)->translatedFormat('d M Y, H:i') . ' WIB',
                    'dedup_key' => 'order|' . $ord->id,
                ]);
            }
        }

        // 3. Sinkronisasi histori_approval jika ada entri (skip produk yang sudah tercatat pada SK Tarif di atas)
        try {
            if (Schema::hasTable('histori_approval')) {
                $histEntries = HistoriApproval::with('produk')->latest('tanggal_review')->take(4)->get();
                foreach ($histEntries as $h) {
                    $histTitle = trim((string) ($h->produk?->nama_produk ?? $h->tahap_review));
                    $normalizedHistTitle = Str::lower($histTitle);

                    if ($normalizedHistTitle !== '' && isset($seenProductTitles[$normalizedHistTitle])) {
                        continue;
                    }

                    $isRev = Str::contains(Str::lower((string) $h->tahap_review), ['revisi', 'tolak']);
                    $logs->push([
                        'type' => 'Log Otorisasi',
                        'title' => $histTitle,
                        'meta' => $h->tahap_review,
                        'status_label' => $isRev ? 'Revisi' : 'Tercatat',
                        'tone' => $isRev ? 'amber' : 'teal',
                        'timestamp' => $h->tanggal_review ?? now(),
                        'time_label' => optional($h->tanggal_review)->translatedFormat('d M Y, H:i') . ' WIB',
                        'dedup_key' => 'product|' . $normalizedHistTitle,
                    ]);
                }
            }
        } catch (Throwable $e) {
            // Abaikan bila tabel legacy belum tersedia
        }

        return $logs
            ->sortByDesc('timestamp')
            ->unique(fn ($item) => $item['dedup_key'] ?? Str::lower(trim((string) $item['title'])))
            ->take($limit)
            ->map(function ($item) {
                unset($item['dedup_key']);

                return $item;
            })
            ->values()
            ->all();
    }

    protected function recordLegacyApprovalHistory(
        Product $product,
        User $authUser,
        string $tahapReview,
        string $catatan,
        string $legacyStatus
    ): void {
        try {
            if (! Schema::hasTable('histori_approval') || ! Schema::hasTable('produk_layanan')) {
                return;
            }

            $legacyProduct = ProdukLayanan::where('nama_produk', $product->name)->first();
            if (! $legacyProduct && Schema::hasTable('kategori_produk')) {
                $kategori = KategoriProduk::first();
                if ($kategori) {
                    $legacyProduct = ProdukLayanan::create([
                        'id_kategori' => $kategori->id_kategori_produk,
                        'id_user_pengusul' => $authUser->id_pengguna,
                        'nama_produk' => Str::limit($product->name, 200, ''),
                        'deskripsi_lengkap' => $product->description ?: $product->name,
                        'is_preorder' => $product->order_type === 'pre_order',
                        'is_bookable' => $product->order_type === 'lab_reservation',
                        'status_pengajuan' => $legacyStatus,
                    ]);
                }
            } elseif ($legacyProduct) {
                $legacyProduct->update(['status_pengajuan' => $legacyStatus]);
            }

            if ($legacyProduct) {
                HistoriApproval::create([
                    'id_produk' => $legacyProduct->id_produk,
                    'id_user_reviewer' => $authUser->id_pengguna,
                    'tahap_review' => Str::limit($tahapReview, 100, ''),
                    'catatan_revisi' => $catatan,
                    'tanggal_review' => now(),
                ]);
            }
        } catch (Throwable $e) {
            // Jangan menggagalkan transaksi utama `products` jika skema legacy berbeda
        }
    }

    /* =====================================================================
       UTILITY HELPERS
       ===================================================================== */

    protected function isOrderApprovedByPimpinan(Order $order): bool
    {
        if (in_array($order->status, ['diproses', 'siap_diambil', 'selesai'], true)) {
            return true;
        }

        if ($order->invoice && $order->invoice->payment_status === 'paid') {
            return true;
        }

        return str_contains((string) $order->notes, '[DISPOSISI PIMPINAN: DISETUJUI]');
    }

    protected function isOrderPendingPimpinanApproval(Order $order): bool
    {
        return $order->segment === 'b2b'
            && in_array($order->status, ['menunggu_verifikasi', 'menunggu_pembayaran'], true)
            && ! $this->isOrderApprovedByPimpinan($order);
    }

    protected function countPendingB2bApprovals(): int
    {
        return Order::with('invoice')
            ->where('segment', 'b2b')
            ->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])
            ->get()
            ->filter(fn (Order $o) => $this->isOrderPendingPimpinanApproval($o))
            ->count();
    }

    protected function generateSkNumber(Product $product): string
    {
        return sprintf('SK-TARIF/UPA-RTPU/PNJ/%s/%03d', now()->format('Y'), $product->id);
    }

    protected function extractSkNumber(Product $product): ?string
    {
        if (preg_match('/\[SK TERBIT:\s*([^\]]+)\]/', (string) $product->curation_notes, $matches) === 1) {
            return trim($matches[1]);
        }

        if ($product->status === 'tayang') {
            $year = optional($product->updated_at ?? now())->format('Y');

            return sprintf('SK-TARIF/UPA-RTPU/PNJ/%s/%03d', $year, $product->id);
        }

        return null;
    }

    protected function resolveTargetPnbp(float $realizedRevenue, float $totalContractValue): float
    {
        try {
            if (Schema::hasTable('pengaturan_sistem')) {
                $row = PengaturanSistem::where('nama_kunci', 'target_pnbp_blu')->first();
                if ($row && (float) $row->nilai > 0) {
                    return (float) $row->nilai;
                }
            }
        } catch (Throwable $e) {
            // Lanjut ke baseline dinamis
        }

        $reference = max($realizedRevenue, $totalContractValue);
        if ($reference <= 0) {
            return 10000000.0;
        }

        return (float) max(5000000, ceil(($reference * 1.15) / 1000000) * 1000000);
    }

    protected function resolvePillarKey(string $orderType, ?string $categoryCode): string
    {
        if ($categoryCode === 'JSA') {
            return 'jasa';
        }
        if ($orderType === 'lab_reservation' || $categoryCode === 'LAB') {
            return 'lab';
        }
        if ($orderType === 'pre_order') {
            return 'pre_order';
        }

        return 'barang';
    }

    protected function resolveOrderSourceLabel(string $orderType, ?string $categoryCode): string
    {
        if ($categoryCode === 'JSA') {
            return 'Layanan Jasa Pengujian';
        }

        return match ($orderType) {
            'ready_stock' => 'Produk Barang',
            'pre_order' => 'Pre-Order',
            'lab_reservation' => 'Sewa Lab & Fasilitas',
            default => ucfirst(str_replace('_', ' ', $orderType)),
        };
    }

    protected function resolveSourceLabel(string $source): string
    {
        return match ($source) {
            'barang' => 'Produk Barang (Ready Stock)',
            'pre_order' => 'Pre-Order & Fabrikasi',
            'lab' => 'Sewa Lab & Fasilitas',
            'jasa' => 'Layanan Jasa Pengujian',
            default => 'Semua Sumber Pendapatan',
        };
    }

    protected function resolvePeriodLabel(string $period, string $startDate = '', string $endDate = ''): string
    {
        if ($startDate !== '' && $endDate !== '') {
            try {
                return Carbon::parse($startDate)->translatedFormat('d M Y') . ' s.d. ' . Carbon::parse($endDate)->translatedFormat('d M Y');
            } catch (Throwable $e) {
                // fallback
            }
        }

        return match ($period) {
            '2026' => 'Tahun Kalender 2026 (Jan – Des)',
            'semester_1' => 'Semester I 2026 (Jan – Jun)',
            'semester_2' => 'Semester II 2026 (Jul – Des)',
            'q1' => 'Kuartal I 2026 (Jan – Mar)',
            'q2' => 'Kuartal II 2026 (Apr – Jun)',
            'q3' => 'Kuartal III 2026 (Jul – Sep)',
            'q4' => 'Kuartal IV 2026 (Okt – Des)',
            default => 'Seluruh Periode Tercatat',
        };
    }

    protected function translateOrderStatus(string $status): string
    {
        return match ($status) {
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'menunggu_pembayaran' => 'Menunggu Pelunasan',
            'diproses' => 'Diproses Unit',
            'siap_diambil' => 'Siap Diambil',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Revisi / Dibatalkan',
            default => $status,
        };
    }

    protected function formatRupiahShort(float $amount): string
    {
        $abs = abs($amount);
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        if ($abs >= 1_000_000_000) {
            return $prefix . number_format($abs / 1_000_000_000, 2, ',', '.') . ' Miliar';
        }
        if ($abs >= 1_000_000) {
            return $prefix . number_format($abs / 1_000_000, 2, ',', '.') . ' Juta';
        }
        if ($abs >= 1_000) {
            return $prefix . number_format($abs, 0, ',', '.');
        }

        return $prefix . number_format($abs, 0, ',', '.');
    }

    protected function applyProductSearch($query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $needle = '%' . Str::lower($search) . '%';
        $query->where(function ($q) use ($needle) {
            $q->whereRaw('LOWER(name) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(code) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$needle])
                ->orWhereHas('unit', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$needle]))
                ->orWhereHas('category', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$needle]));
        });
    }

    protected function filterOrdersCollectionBySearch(Collection $orders, string $search): Collection
    {
        $needle = Str::lower(trim($search));
        if ($needle === '') {
            return $orders;
        }

        return $orders->filter(function (Order $ord) use ($needle) {
            $haystack = Str::lower(implode(' ', [
                $ord->order_code,
                $ord->invoice?->invoice_number ?? '',
                $ord->user?->company_name ?? '',
                $ord->user?->name ?? '',
                $ord->notes ?? '',
                $ord->items->map(fn ($i) => ($i->product?->name ?? '') . ' ' . ($i->product?->unit?->name ?? ''))->implode(' '),
            ]));

            return str_contains($haystack, $needle);
        });
    }

    protected function generateInvoiceNumber(): string
    {
        $datePart = now()->format('Ymd');
        $seq = (Invoice::max('id') ?? 0) + 1;

        do {
            $candidate = sprintf('INV-PNJ-%s-%04d', $datePart, $seq);
            $seq++;
        } while (Invoice::where('invoice_number', $candidate)->exists());

        return $candidate;
    }

    protected function generateVaNumber(Order $order): string
    {
        return '8801' . now()->format('Ymd') . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    }

    protected function appendNote(?string $existing, string $newNote): string
    {
        $stamp = '[' . now()->format('d/m/Y H:i') . ' WIB] ' . trim($newNote);
        $existing = trim((string) $existing);

        return $existing === '' ? $stamp : $existing . "\n" . $stamp;
    }
}
