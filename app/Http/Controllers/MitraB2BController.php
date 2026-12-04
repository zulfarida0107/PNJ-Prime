<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\MitraEksternal;
use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PortalUser;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MitraB2BController extends Controller
{
    public const DEMO_MITRA_EMAIL = 'budi@inovasiteknologi.co.id';

    /**
     * Dashboard utama Mitra Industri (B2B):
     * Menampilkan KPI, status pesanan/invoice, dan otomatis beralih ke Empty State jika belum ada transaksi.
     */
    public function dashboard(Request $request): View
    {
        return view('mitra.dashboard', $this->getDashboardData($request));
    }

    /**
     * Mengambil data Dashboard Mitra B2B (dapat dipanggil dari controller maupun fallback /dashboard-mitra).
     */
    public function getDashboardData(Request $request): array
    {
        $mitra = $this->resolveMitraUser();
        $searchQuery = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', 'all'));

        $orders = collect();
        if ($mitra && isset($mitra->id) && $mitra->id > 0) {
            $orders = Order::query()
                ->with(['items.product.unit', 'items.product.category', 'invoice'])
                ->where('user_id', $mitra->id)
                ->where('segment', 'b2b')
                ->latest('created_at')
                ->get();
        }

        // Opsi preview empty state via query ?empty=1 tanpa menghapus data seeder
        if ($request->boolean('empty')) {
            $orders = collect();
        }

        $activeStatuses = ['menunggu_verifikasi', 'menunggu_pembayaran', 'diproses', 'siap_diambil'];

        $pesananAktifCount = $orders->whereIn('status', $activeStatuses)->count();
        $labTersewaCount = $orders
            ->where('order_type', 'lab_reservation')
            ->where('status', '!=', 'dibatalkan')
            ->count();

        $nonCancelledOrders = $orders->where('status', '!=', 'dibatalkan');
        $totalTransaksiCount = $nonCancelledOrders->count();
        $totalTransaksiNilai = $nonCancelledOrders->sum(fn ($order) => (float) ($order->invoice?->grand_total ?? 0));

        $unpaidOrders = $orders->filter(
            fn ($order) => $order->status !== 'dibatalkan' && $order->invoice && $order->invoice->payment_status === 'unpaid'
        );
        $tagihanBerjalanCount = $unpaidOrders->count();
        $tagihanBerjalanNilai = $unpaidOrders->sum(fn ($order) => (float) $order->invoice->grand_total);

        return [
            'mitra' => $mitra,
            'orders' => $orders,
            'searchQuery' => $searchQuery,
            'statusFilter' => $statusFilter,
            'kpis' => [
                'pesanan_aktif' => $pesananAktifCount,
                'lab_tersewa' => $labTersewaCount,
                'total_transaksi_count' => $totalTransaksiCount,
                'total_transaksi_nilai' => $totalTransaksiNilai,
                'tagihan_berjalan_count' => $tagihanBerjalanCount,
                'tagihan_berjalan_nilai' => $tagihanBerjalanNilai,
            ],
        ];
    }

    /**
     * Katalog Produk Riset B2B (Hanya produk fisik: ready_stock & pre_order; fasilitas lab dikelola di /b2b/reservasi-lab).
     */
    public function katalog(Request $request): View
    {
        $mitra = $this->resolveMitraUser();

        $searchQuery = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $categoryId = $request->query('category_id');
        $subCategoryId = $request->query('sub_category_id');
        $rawOrderType = $request->query('order_type');
        $orderType = in_array($rawOrderType, ['ready_stock', 'pre_order'], true) ? $rawOrderType : null;

        $units = Unit::query()->orderBy('name')->get();
        $categories = Category::query()
            ->where('code', '!=', 'LAB')
            ->orderBy('id')
            ->get();
        $subCategories = SubCategory::query()
            ->with('category')
            ->whereHas('category', fn ($q) => $q->where('code', '!=', 'LAB'))
            ->orderBy('name')
            ->get();

        $query = Product::query()
            ->with(['unit', 'category', 'subCategory'])
            ->where('status', 'tayang')
            ->whereIn('order_type', ['ready_stock', 'pre_order']);

        if ($unitId) {
            $query->where('unit_id', $unitId);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($subCategoryId) {
            $query->where('sub_category_id', $subCategoryId);
        }

        if ($orderType !== null) {
            $query->where('order_type', $orderType);
        }

        if ($searchQuery !== '') {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'like', '%' . $searchQuery . '%')
                    ->orWhere('code', 'like', '%' . $searchQuery . '%')
                    ->orWhere('description', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', '%' . $searchQuery . '%'))
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%' . $searchQuery . '%'))
                    ->orWhereHas('subCategory', fn ($sc) => $sc->where('name', 'like', '%' . $searchQuery . '%'));
            });
        }

        $products = $query->orderBy('id')->get();
        $totalPublishedCount = Product::query()
            ->where('status', 'tayang')
            ->whereIn('order_type', ['ready_stock', 'pre_order'])
            ->count();

        return view('mitra.katalog', [
            'mitra' => $mitra,
            'products' => $products,
            'totalPublishedCount' => $totalPublishedCount,
            'units' => $units,
            'categories' => $categories,
            'subCategories' => $subCategories,
            'filters' => [
                'q' => $searchQuery,
                'unit_id' => $unitId,
                'category_id' => $categoryId,
                'sub_category_id' => $subCategoryId,
                'order_type' => $orderType,
            ],
            'searchQuery' => $searchQuery,
        ]);
    }

    /**
     * Halaman detail produk / layanan riset B2B (Rich Product Landing) beserta simulasi pajak komersial (PPN 11%, PPh 23, e-Meterai, BAST).
     */
    public function detail(Request $request, string $product): View
    {
        $mitra = $this->resolveMitraUser();

        $item = Product::query()
            ->with(['unit', 'category', 'subCategory', 'submitter'])
            ->where('status', 'tayang')
            ->where(function ($q) use ($product) {
                $q->where('id', $product)->orWhere('code', $product);
            })
            ->firstOrFail();

        $relatedQuery = Product::query()
            ->with(['unit', 'category', 'subCategory'])
            ->where('status', 'tayang')
            ->where('id', '!=', $item->id);

        if ($item->order_type === 'lab_reservation') {
            $relatedQuery->where('order_type', 'lab_reservation');
        } else {
            $relatedQuery->whereIn('order_type', ['ready_stock', 'pre_order']);
        }

        $relatedProducts = $relatedQuery
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$item->category_id])
            ->orderBy('id')
            ->limit(3)
            ->get();

        $isServiceOrLab = in_array($item->category?->code, ['JSA', 'LAB'], true)
            || $item->order_type === 'lab_reservation';

        $dpp = (float) $item->price_b2b;
        $ppnRate = 0.11;
        $pph23Rate = $isServiceOrLab ? 0.02 : 0.0;
        $emeteraiAmount = 10000.0;

        $ppnAmount = round($dpp * $ppnRate);
        $pph23Amount = round($dpp * $pph23Rate);
        $grandTotal = $dpp + $ppnAmount - $pph23Amount + $emeteraiAmount;

        $detailMeta = $this->resolveB2BProductMeta($item);
        $richDetail = $this->buildB2BProductDetailData($item, $detailMeta);

        return view('mitra.detail', [
            'mitra' => $mitra,
            'product' => $item,
            'detailMeta' => $detailMeta,
            'richDetail' => $richDetail,
            'relatedProducts' => $relatedProducts,
            'isServiceOrLab' => $isServiceOrLab,
            'taxBreakdown' => [
                'dpp' => $dpp,
                'ppn_rate' => $ppnRate,
                'ppn_amount' => $ppnAmount,
                'pph23_rate' => $pph23Rate,
                'pph23_amount' => $pph23Amount,
                'emeterai_amount' => $emeteraiAmount,
                'grand_total' => $grandTotal,
            ],
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Halaman profil akun perusahaan Mitra Industri B2B (NIB, NPWP, KYC status, PIC, alamat penagihan).
     */
    public function profil(Request $request): View
    {
        $mitra = $this->resolveMitraUser();
        $mitraEksternal = null;

        if (Auth::check()) {
            $mitraEksternal = MitraEksternal::query()
                ->where('id_user', Auth::user()->id_pengguna)
                ->first();
        }

        $rawTab = strtolower(trim((string) $request->query('tab', 'profil')));
        $activeTab = in_array($rawTab, ['profil', 'keamanan', 'pajak'], true) ? $rawTab : 'profil';

        return view('mitra.profil', [
            'mitra' => $mitra,
            'mitraEksternal' => $mitraEksternal,
            'activeTab' => $activeTab,
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Pembaruan data kontak PIC dan alamat penagihan perusahaan mitra.
     */
    public function updateProfil(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama PIC wajib diisi.',
            'phone.required' => 'Nomor telepon PIC wajib diisi.',
            'address.required' => 'Alamat penagihan perusahaan wajib diisi.',
        ]);

        $mitra = $this->resolveMitraUser();

        if ($mitra instanceof PortalUser && $mitra->exists) {
            $mitra->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
            ]);
        }

        if (Auth::check()) {
            $authUser = Auth::user();
            $authUser->update([
                'no_telepon' => substr(preg_replace('/[^0-9+]/', '', $validated['phone']), 0, 20),
            ]);

            MitraEksternal::query()
                ->where('id_user', $authUser->id_pengguna)
                ->update([
                    'nama_pic' => $validated['name'],
                    'no_telepon' => substr(preg_replace('/[^0-9+]/', '', $validated['phone']), 0, 20),
                    'alamat_perusahaan' => $validated['address'],
                ]);
        }

        $redirectRoute = $request->routeIs('b2b.pengaturan.*') ? 'b2b.pengaturan' : 'b2b.profil';

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Profil kontak PIC dan alamat penagihan perusahaan berhasil diperbarui.');
    }

    /**
     * Halaman Checkout Ready Stock B2B (Jalur Pengiriman Otomatis & Jalur Manual/Nego Ongkir Resmi ACC Admin RTPU).
     */
    public function checkoutReadyStock(Request $request, string $product): View
    {
        $mitra = $this->resolveMitraUser();
        $item = $this->resolvePublishedProduct($product, 'ready_stock');
        $maxStock = max(1, (int) $item->stock);
        $initialQty = max(1, min((int) $request->query('qty', 1), $maxStock));

        $negoThread = $this->findCheckoutShippingNegotiation($mitra, (int) $item->id);
        $shippingNegotiation = $this->formatCheckoutNegotiationPayload($negoThread);
        $isApprovedNego = $shippingNegotiation !== null && ($shippingNegotiation['approval_status'] ?? '') === 'approved';
        $initialMode = $isApprovedNego ? 'manual' : 'otomatis';

        $activeOrder = null;
        if ($request->filled('order')) {
            try {
                $activeOrder = $this->resolveMitraOrder((string) $request->query('order'));
            } catch (\Throwable $e) {
                $activeOrder = null;
            }
        }

        $isServiceOrLab = $this->isServiceOrLabProduct($item);
        $unitPrice = (float) $item->price_b2b;
        $defaultAutoShipping = $initialQty >= 10 ? 450000.0 : ($initialQty >= 5 ? 350000.0 : 250000.0);
        $effectiveInitialShipping = $isApprovedNego
            ? (float) $shippingNegotiation['adjusted_shipping']
            : $defaultAutoShipping;

        $taxBreakdown = $this->calculateCommercialTaxBreakdown(
            $unitPrice * $initialQty,
            $effectiveInitialShipping,
            0.0,
            $isServiceOrLab
        );

        $activeFinancials = $activeOrder ? $this->computeOrderFinancials($activeOrder) : null;
        $activeMeta = $activeOrder ? $this->parseOrderMetadata($activeOrder->notes) : [];

        return view('mitra.checkout-ready-stock', [
            'mitra' => $mitra,
            'product' => $item,
            'initialQty' => $initialQty,
            'initialMode' => $initialMode,
            'isServiceOrLab' => $isServiceOrLab,
            'defaultAutoShipping' => $defaultAutoShipping,
            'shippingNegotiation' => $shippingNegotiation,
            'taxBreakdown' => $taxBreakdown,
            'activeOrder' => $activeOrder,
            'activeFinancials' => $activeFinancials,
            'activeMeta' => $activeMeta,
            'initialModal' => (string) $request->query('modal', ''),
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Proses simpan pesanan Ready Stock B2B (Jalur Otomatis maupun Jalur Manual/Nego Ongkir yang telah di-ACC Admin RTPU).
     */
    public function storeReadyStock(Request $request, string $product): RedirectResponse|JsonResponse
    {
        $mitra = $this->ensurePersistableMitraUser();
        $item = $this->resolvePublishedProduct($product, 'ready_stock');

        if ((int) $item->stock < 1) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Stok produk saat ini sedang habis.'], 422);
            }

            return back()->with('error', 'Stok produk saat ini sedang habis.');
        }

        $maxQty = max(1, (int) $item->stock);
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:' . $maxQty],
            'shipping_mode' => ['required', Rule::in(['otomatis', 'manual'])],
            'courier_option' => ['required', Rule::in(['kurir_standar', 'kargo_rekanan', 'ambil_mandiri'])],
            'shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:50000000'],
            'pic_name' => ['required', 'string', 'max:120'],
            'pic_phone' => ['required', 'string', 'max:30'],
            'pic_email' => ['required', 'email', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'drop_point' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:250'],
            'nego_reference' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', Rule::in(['va_mandiri_blu', 'va_mandiri', 'qris'])],
        ], [
            'quantity.required' => 'Jumlah pemesanan wajib diisi.',
            'quantity.max' => "Jumlah melebihi stok gudang tersedia ({$maxQty} unit).",
            'pic_name.required' => 'Nama PIC penerima wajib diisi.',
            'pic_phone.required' => 'Nomor telepon PIC wajib diisi.',
            'pic_email.required' => 'Email notifikasi pengiriman wajib diisi.',
            'shipping_address.required' => 'Alamat lengkap pengiriman wajib diisi.',
        ]);

        $qty = (int) $validated['quantity'];
        $requestedShippingMode = $validated['shipping_mode'];
        $rawPaymentMethod = $validated['payment_method'] ?? 'va_mandiri_blu';
        $paymentMethod = $rawPaymentMethod === 'qris' ? 'qris' : 'va_mandiri_blu';

        // Validasi server-side: tarif manual / ambil mandiri HANYA boleh diterapkan jika sudah di-ACC resmi Admin RTPU
        $approvedThread = $this->findCheckoutShippingNegotiation($mitra, (int) $item->id);
        $approvedNego = $this->formatCheckoutNegotiationPayload($approvedThread);
        $hasValidApproval = $approvedNego !== null
            && ($approvedNego['approval_status'] ?? '') === 'approved'
            && $approvedNego['adjusted_shipping'] !== null;

        $negoRefFinal = '';
        if ($requestedShippingMode === 'manual' && $hasValidApproval) {
            $shippingMode = 'manual';
            $courierOption = $approvedNego['courier_option'];
            $shippingCost = round((float) $approvedNego['adjusted_shipping'], 2);
            $negoRefFinal = (string) ($approvedNego['ref_code'] ?? '');
            $courierLabel = $courierOption === 'ambil_mandiri'
                ? 'Ambil Mandiri di Gedung RTPU PNJ Depok (Rp 0 — ACC Admin RTPU)'
                : 'Kargo Rekanan Manual (ACC Resmi Admin RTPU)';
        } else {
            $shippingMode = 'otomatis';
            $courierOption = 'kurir_standar';
            $shippingCost = $qty >= 10 ? 450000.0 : ($qty >= 5 ? 350000.0 : 250000.0);
            $courierLabel = 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan';
        }

        $unitPrice = (float) $item->price_b2b;
        $dpp = round($unitPrice * $qty, 2);
        $isServiceOrLab = $this->isServiceOrLabProduct($item);
        $tax = $this->calculateCommercialTaxBreakdown($dpp, $shippingCost, 0.0, $isServiceOrLab);

        $orderNoteLines = array_filter([
            '[JALUR_PENGIRIMAN: ' . strtoupper($shippingMode) . ' | ' . $courierLabel . ']',
            '[PIC_PENERIMA: ' . $validated['pic_name'] . ' (' . $validated['pic_phone'] . ' / ' . $validated['pic_email'] . ')]',
            ! empty($validated['drop_point']) ? '[DROP_POINT: ' . trim($validated['drop_point']) . ']' : null,
            $negoRefFinal !== '' ? '[NOTA_NEGO: ' . $negoRefFinal . ']' : null,
            ! empty($validated['notes']) ? trim($validated['notes']) : null,
        ]);

        $order = DB::transaction(function () use (
            $mitra,
            $item,
            $qty,
            $unitPrice,
            $dpp,
            $shippingCost,
            $tax,
            $paymentMethod,
            $validated,
            $orderNoteLines
        ) {
            $orderCode = $this->generateOrderCode('RS');

            $createdOrder = Order::create([
                'order_code' => $orderCode,
                'user_id' => $mitra->id,
                'segment' => 'b2b',
                'order_type' => 'ready_stock',
                'status' => 'menunggu_pembayaran',
                'booking_date' => null,
                'booking_slot' => null,
                'attachment_path' => null,
                'notes' => implode("\n", $orderNoteLines),
                'shipping_address' => trim($validated['shipping_address'])
                    . (! empty($validated['drop_point']) ? ' — Drop Point: ' . trim($validated['drop_point']) : ''),
                'estimasi_hari' => 2,
            ]);

            OrderItem::create([
                'order_id' => $createdOrder->id,
                'product_id' => $item->id,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $dpp,
            ]);

            if ($item->stock >= $qty) {
                $item->decrement('stock', $qty);
            }

            Invoice::create([
                'invoice_number' => $this->generateUniqueInvoiceNumber($createdOrder),
                'order_id' => $createdOrder->id,
                'dpp' => $dpp,
                'discount_b2b' => 0,
                'shipping_cost' => $shippingCost,
                'ppn_amount' => $tax['ppn_amount'],
                'pph23_amount' => $tax['pph23_amount'],
                'emeterai_amount' => $tax['emeterai_amount'],
                'grand_total' => $tax['grand_total'],
                'va_number' => $this->generateVaNumber($createdOrder),
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'due_at' => Carbon::now()->addDay(),
                'paid_at' => null,
                'qr_pass_code' => null,
            ]);

            return $createdOrder->load(['items.product.unit', 'invoice', 'user']);
        });

        $modalTarget = $shippingMode === 'manual'
            ? ($paymentMethod === 'qris' ? 'qris' : 'va')
            : 'proforma';

        if ($request->expectsJson()) {
            $inv = $order->invoice;
            $trxRef = 'TRX-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
            $qrisRef = 'QRIS-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);

            return response()->json([
                'message' => 'Pesanan Ready Stock B2B berhasil dibuat.',
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'invoice_number' => $inv->invoice_number,
                'va_number' => $inv->va_number,
                'payment_method' => $inv->payment_method,
                'qris_nmid' => 'ID1026008941201',
                'qris_ref' => $qrisRef,
                'trx_ref' => $trxRef,
                'modal_target' => $modalTarget,
                'quantity' => $qty,
                'dpp' => (float) $inv->dpp,
                'shipping_cost' => (float) $inv->shipping_cost,
                'ppn_amount' => (float) $inv->ppn_amount,
                'pph23_amount' => (float) $inv->pph23_amount,
                'emeterai_amount' => (float) $inv->emeterai_amount,
                'grand_total' => (float) $inv->grand_total,
                'grand_total_words' => $this->terbilang((int) round((float) $inv->grand_total)) . ' Rupiah',
                'due_at_label' => $inv->due_at?->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'created_at_label' => $order->created_at?->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'courier_label' => $courierLabel,
                'shipping_mode' => $shippingMode,
                'pay_url' => route('b2b.pesanan.bayar', $order->id),
                'detail_url' => route('b2b.pesanan.detail', $order->id),
                'redirect_url' => route('b2b.checkout.ready-stock', [
                    'product' => $item->id,
                    'order' => $order->id,
                    'modal' => $modalTarget,
                    'mode' => $shippingMode,
                ]),
            ]);
        }

        return redirect()->route('b2b.checkout.ready-stock', [
            'product' => $item->id,
            'order' => $order->id,
            'modal' => $modalTarget,
            'mode' => $shippingMode,
        ]);
    }

    /**
     * Halaman Checkout Pre-Order B2B (Form 06a, Modal Konfirmasi 06b, dan State Sukses 06c).
     */
    public function checkoutPreOrder(Request $request, string $product): View
    {
        $mitra = $this->resolveMitraUser();
        $item = $this->resolvePublishedProduct($product, 'pre_order');
        $maxQuota = max(20, (int) $item->stock);
        $initialQty = max(1, min((int) $request->query('qty', 1), $maxQuota));

        $submittedOrder = null;
        if ($request->filled('submitted')) {
            try {
                $submittedOrder = $this->resolveMitraOrder((string) $request->query('submitted'));
            } catch (\Throwable $e) {
                $submittedOrder = null;
            }
        }

        $isServiceOrLab = $this->isServiceOrLabProduct($item);
        $unitPrice = (float) $item->price_b2b;
        $taxBreakdown = $this->calculateCommercialTaxBreakdown(
            $unitPrice * $initialQty,
            0.0,
            0.0,
            $isServiceOrLab
        );

        $submittedFinancials = $submittedOrder ? $this->computeOrderFinancials($submittedOrder) : null;

        return view('mitra.checkout-preorder', [
            'mitra' => $mitra,
            'product' => $item,
            'initialQty' => $initialQty,
            'maxQuota' => $maxQuota,
            'isServiceOrLab' => $isServiceOrLab,
            'taxBreakdown' => $taxBreakdown,
            'submittedOrder' => $submittedOrder,
            'submittedFinancials' => $submittedFinancials,
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Simpan Pengajuan Pre-Order B2B ke database (`orders` + `order_items`), menunggu verifikasi Admin RTPU.
     */
    public function storePreOrder(Request $request, string $product): RedirectResponse
    {
        $mitra = $this->ensurePersistableMitraUser();
        $item = $this->resolvePublishedProduct($product, 'pre_order');
        $maxQuota = max(20, (int) $item->stock);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:' . $maxQuota],
            'pic_name' => ['required', 'string', 'max:120'],
            'pic_phone' => ['required', 'string', 'max:30'],
            'pic_email' => ['required', 'email', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'technical_notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,zip,doc,docx,png,jpg,jpeg', 'max:5120'],
        ], [
            'quantity.required' => 'Kuantitas pengajuan Pre-Order wajib diisi.',
            'quantity.max' => "Maksimal kuota pengajuan per batch adalah {$maxQuota} unit.",
            'pic_name.required' => 'Nama PIC lapangan wajib diisi.',
            'pic_phone.required' => 'Nomor telepon PIC wajib diisi.',
            'pic_email.required' => 'Email PIC wajib diisi.',
            'shipping_address.required' => 'Alamat pengiriman / instalasi mitra wajib diisi.',
            'attachment.mimes' => 'Lampiran TOR/spesifikasi harus berformat PDF, ZIP, DOC/DOCX, PNG, atau JPG.',
            'attachment.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $qty = (int) $validated['quantity'];
        $unitPrice = (float) $item->price_b2b;
        $subtotal = round($unitPrice * $qty, 2);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('orders/preorder', 'public');
        }

        $noteLines = array_filter([
            '[TIPE: PRE_ORDER_B2B | SKEMA: 100% LUNAS PASCA INVOICE]',
            '[PIC_LAPANGAN: ' . $validated['pic_name'] . ' (' . $validated['pic_phone'] . ' / ' . $validated['pic_email'] . ')]',
            ! empty($validated['technical_notes']) ? trim($validated['technical_notes']) : 'Sesuai standar spesifikasi teknis katalog riset BLU PNJ.',
        ]);

        $order = DB::transaction(function () use ($mitra, $item, $qty, $unitPrice, $subtotal, $validated, $attachmentPath, $noteLines) {
            $orderCode = $this->generateOrderCode('PO');

            $createdOrder = Order::create([
                'order_code' => $orderCode,
                'user_id' => $mitra->id,
                'segment' => 'b2b',
                'order_type' => 'pre_order',
                'status' => 'menunggu_verifikasi',
                'booking_date' => null,
                'booking_slot' => null,
                'attachment_path' => $attachmentPath,
                'notes' => implode("\n", $noteLines),
                'shipping_address' => trim($validated['shipping_address']),
                'estimasi_hari' => $qty >= 5 ? 14 : 7,
            ]);

            OrderItem::create([
                'order_id' => $createdOrder->id,
                'product_id' => $item->id,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ]);

            return $createdOrder;
        });

        return redirect()->route('b2b.checkout.pre-order', [
            'product' => $item->id,
            'submitted' => $order->id,
        ])->with('success', "Pengajuan Pre-Order {$order->order_code} berhasil dikirim ke antrean verifikasi RTPU PNJ.");
    }

    /**
     * Halaman Pemesanan Fasilitas & Laboratorium B2B (Mockup 09 + Modal 09b-09e).
     */
    public function reservasiLabIndex(Request $request): View
    {
        $mitra = $this->resolveMitraUser();
        $searchQuery = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $selectedDate = trim((string) $request->query('date', ''));
        $focusLabId = $request->query('lab');

        $units = Unit::query()->orderBy('name')->get();

        $query = Product::query()
            ->with(['unit', 'category', 'subCategory'])
            ->where('status', 'tayang')
            ->where('order_type', 'lab_reservation');

        if ($unitId) {
            $query->where('unit_id', $unitId);
        }

        if ($searchQuery !== '') {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'like', '%' . $searchQuery . '%')
                    ->orWhere('code', 'like', '%' . $searchQuery . '%')
                    ->orWhere('description', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', '%' . $searchQuery . '%'));
            });
        }

        $labs = $query->orderBy('id')->get();
        $sessions = $this->getLabSessionDefinitions();

        $labPayloads = [];
        foreach ($labs as $lab) {
            $facilityMeta = $this->getLabFacilityMetadata($lab);
            $tax = $this->calculateCommercialTaxBreakdown((float) $lab->price_b2b, 0.0, 0.0, true);
            $lab->setAttribute('facility_meta', $facilityMeta);

            $labPayloads[$lab->id] = [
                'id' => $lab->id,
                'code' => $lab->code,
                'name' => $lab->name,
                'unit_name' => $lab->unit?->name ?? 'UPA-RTPU PNJ',
                'unit_code' => $lab->unit?->code ?? 'RTPU',
                'description' => $lab->description,
                'price_b2b' => (float) $lab->price_b2b,
                'show_price' => (bool) ($lab->show_price ?? true),
                'stock' => (int) $lab->stock,
                'location' => $facilityMeta['location'],
                'capacity' => $facilityMeta['capacity'],
                'badge_label' => $facilityMeta['badge_label'],
                'spec_primary' => $facilityMeta['spec_primary'],
                'spec_secondary' => $facilityMeta['spec_secondary'],
                'tax' => $tax,
                'availability_url' => route('b2b.reservasi.availability', $lab->id),
                'store_url' => route('b2b.reservasi.store', $lab->id),
                'detail_url' => route('b2b.detail', $lab->id),
            ];
        }

        return view('mitra.reservasi-lab', [
            'mitra' => $mitra,
            'labs' => $labs,
            'labPayloads' => $labPayloads,
            'sessions' => $sessions,
            'units' => $units,
            'filters' => [
                'q' => $searchQuery,
                'unit_id' => $unitId,
                'date' => $selectedDate,
            ],
            'focusLabId' => $focusLabId ? (int) $focusLabId : null,
            'searchQuery' => $searchQuery,
        ]);
    }

    /**
     * Cek ketersediaan slot kalender & sesi laboratorium berbasis database per bulan (JSON untuk Modal 09b & 09c).
     */
    public function reservasiLabAvailability(Request $request, string $product): JsonResponse
    {
        $lab = $this->resolvePublishedProduct($product, 'lab_reservation');
        $monthParam = trim((string) $request->query('month', now()->format('Y-m')));

        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable $e) {
            $monthStart = now()->startOfMonth();
        }

        $monthEnd = $monthStart->copy()->endOfMonth();
        $sessions = $this->getLabSessionDefinitions();
        $totalSessions = count($sessions);

        $activeOrders = Order::query()
            ->where('order_type', 'lab_reservation')
            ->where('status', '!=', 'dibatalkan')
            ->whereNotNull('booking_date')
            ->whereBetween('booking_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->whereHas('items', fn ($q) => $q->where('product_id', $lab->id))
            ->get(['id', 'order_code', 'booking_date', 'booking_slot', 'status']);

        $bookedByDate = [];
        foreach ($activeOrders as $ord) {
            $dateStr = $ord->booking_date?->toDateString();
            if (! $dateStr) {
                continue;
            }
            $slotKey = $this->normalizeSlotKey($ord->booking_slot);
            if (! isset($bookedByDate[$dateStr])) {
                $bookedByDate[$dateStr] = [];
            }
            if (! in_array($slotKey, $bookedByDate[$dateStr], true)) {
                $bookedByDate[$dateStr][] = $slotKey;
            }
        }

        $today = now()->startOfDay();
        $days = [];
        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $dateStr = $cursor->toDateString();
            $bookedKeys = $bookedByDate[$dateStr] ?? [];
            $isPast = $cursor->lt($today);
            $isWeekend = $cursor->isWeekend();
            $remaining = ($isPast || $isWeekend) ? 0 : max(0, $totalSessions - count($bookedKeys));

            $days[$dateStr] = [
                'date' => $dateStr,
                'is_past' => $isPast,
                'is_weekend' => $isWeekend,
                'booked_slots' => $bookedKeys,
                'remaining' => $remaining,
                'is_full' => ! $isPast && ! $isWeekend && $remaining === 0,
            ];

            $cursor->addDay();
        }

        return response()->json([
            'lab_id' => $lab->id,
            'month' => $monthStart->format('Y-m'),
            'month_label' => $monthStart->locale('id')->translatedFormat('F Y'),
            'total_sessions' => $totalSessions,
            'days' => $days,
        ]);
    }

    /**
     * Simpan Pengajuan Reservasi Fasilitas Lab B2B dengan proteksi DB::transaction() + lockForUpdate() anti double booking.
     */
    public function storeReservasiLab(Request $request, string $product): RedirectResponse|JsonResponse
    {
        $mitra = $this->ensurePersistableMitraUser();
        $lab = $this->resolvePublishedProduct($product, 'lab_reservation');
        $sessions = $this->getLabSessionDefinitions();
        $sessionMap = collect($sessions)->keyBy('key');

        $validated = $request->validate([
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'session_key' => ['required', Rule::in($sessionMap->keys()->all())],
            'pic_name' => ['required', 'string', 'max:120'],
            'pic_phone' => ['required', 'string', 'max:30'],
            'pic_email' => ['required', 'email', 'max:120'],
            'research_topic' => ['required', 'string', 'min:10', 'max:600'],
            'agree_k3' => ['accepted'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,zip,doc,docx,dxf,step,stp,png,jpg,jpeg', 'max:5120'],
        ], [
            'booking_date.required' => 'Tanggal reservasi laboratorium wajib dipilih.',
            'booking_date.after_or_equal' => 'Tanggal reservasi tidak boleh berada di masa lalu.',
            'session_key.required' => 'Sesi waktu penggunaan laboratorium wajib dipilih.',
            'pic_name.required' => 'Nama PIC penanggung jawab mitra wajib diisi.',
            'pic_phone.required' => 'Nomor kontak WhatsApp PIC wajib diisi.',
            'pic_email.required' => 'Alamat email resmi PIC wajib diisi.',
            'research_topic.required' => 'Topik dan tujuan riset atau pengujian wajib diisi.',
            'research_topic.min' => 'Deskripsikan topik riset minimal 10 karakter.',
            'agree_k3.accepted' => 'Anda wajib menyetujui pernyataan kepatuhan SOP K3 Laboratorium PNJ.',
            'attachment.mimes' => 'Format dokumen lampiran harus PDF, ZIP, DOC/DOCX, CAD (DXF/STEP), PNG, atau JPG.',
            'attachment.max' => 'Ukuran file lampiran maksimal 5 MB.',
        ]);

        $bookingDateCarbon = Carbon::parse($validated['booking_date'])->startOfDay();
        if ($bookingDateCarbon->isWeekend()) {
            $msg = 'Layanan laboratorium reguler beroperasi pada hari kerja (Senin–Jumat). Silakan pilih tanggal hari kerja.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $selectedSession = $sessionMap->get($validated['session_key']);
        $facilityMeta = $this->getLabFacilityMetadata($lab);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('orders/lab', 'public');
        }

        $unitPrice = (float) $lab->price_b2b;
        $tax = $this->calculateCommercialTaxBreakdown($unitPrice, 0.0, 0.0, true);

        $cleanTopic = str_replace(["\r", "\n"], ' ', trim($validated['research_topic']));
        $noteLines = array_filter([
            '[TIPE: RESERVASI_LAB_B2B | SKEMA: 100% LUNAS PASCA VERIFIKASI]',
            '[PIC_LAB: ' . trim($validated['pic_name']) . ' | ' . trim($validated['pic_phone']) . ' | ' . trim($validated['pic_email']) . ']',
            '[TEKNISI_LAB: ' . $selectedSession['technician'] . ' (' . $selectedSession['technician_role'] . ')]',
            '[LOKASI_LAB: ' . $facilityMeta['location'] . ']',
            '[TOPIK_RISET: ' . $cleanTopic . ']',
            'Kepatuhan SOP K3 Laboratorium BLU PNJ disetujui secara digital oleh PIC Mitra.',
        ]);

        $conflictMessage = null;
        $order = DB::transaction(function () use (
            $mitra,
            $lab,
            $bookingDateCarbon,
            $selectedSession,
            $unitPrice,
            $attachmentPath,
            $noteLines,
            &$conflictMessage
        ) {
            // Kunci baris produk lab terlebih dahulu untuk mencegah race condition double booking
            Product::query()->where('id', $lab->id)->lockForUpdate()->firstOrFail();

            $existingOrders = Order::query()
                ->where('order_type', 'lab_reservation')
                ->where('status', '!=', 'dibatalkan')
                ->whereDate('booking_date', $bookingDateCarbon->toDateString())
                ->whereHas('items', fn ($q) => $q->where('product_id', $lab->id))
                ->lockForUpdate()
                ->get();

            foreach ($existingOrders as $existing) {
                if ($this->normalizeSlotKey($existing->booking_slot) === $selectedSession['key']) {
                    $dateLabel = $bookingDateCarbon->locale('id')->translatedFormat('l, d F Y');
                    $conflictMessage = "Slot {$selectedSession['slot_value']} pada {$dateLabel} sudah dipesan oleh pengguna lain. Silakan pilih sesi atau tanggal lain.";

                    return null;
                }
            }

            $orderCode = $this->generateOrderCode('RES-LAB');

            $createdOrder = Order::create([
                'order_code' => $orderCode,
                'user_id' => $mitra->id,
                'segment' => 'b2b',
                'order_type' => 'lab_reservation',
                'status' => 'menunggu_verifikasi',
                'booking_date' => $bookingDateCarbon->toDateString(),
                'booking_slot' => $selectedSession['slot_value'],
                'attachment_path' => $attachmentPath,
                'notes' => implode("\n", $noteLines),
                'shipping_address' => $mitra->address ?: 'Kampus Politeknik Negeri Jakarta, Depok',
                'estimasi_hari' => 1,
            ]);

            OrderItem::create([
                'order_id' => $createdOrder->id,
                'product_id' => $lab->id,
                'quantity' => 1,
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice,
            ]);

            return $createdOrder->load(['items.product.unit', 'user']);
        });

        if ($conflictMessage !== null || ! $order) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $conflictMessage ?? 'Slot jadwal sudah terisi.'], 409);
            }

            return back()->with('error', $conflictMessage ?? 'Slot jadwal sudah terisi.');
        }

        $dateFormatted = $bookingDateCarbon->locale('id')->translatedFormat('l, d F Y');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengajuan reservasi fasilitas laboratorium berhasil dikirim ke antrean verifikasi RTPU PNJ.',
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'lab_name' => $lab->name,
                'unit_name' => $lab->unit?->name ?? 'UPA-RTPU PNJ',
                'location' => $facilityMeta['location'],
                'booking_date_label' => $dateFormatted,
                'booking_slot' => $order->booking_slot,
                'grand_total' => $tax['grand_total'],
                'detail_url' => route('b2b.reservasi.detail', $order->id),
                'pesanan_url' => route('b2b.pesanan.index', ['type' => 'lab_reservation']),
            ]);
        }

        return redirect()
            ->route('b2b.reservasi.detail', $order->id)
            ->with('success', "Pengajuan reservasi {$order->order_code} berhasil dikirim ke antrean verifikasi Admin RTPU.");
    }

    /**
     * Halaman Pelacakan Status Reservasi Laboratorium — State 1 s.d. 4 (Mockup 10a, 10b, 11, 12 + Modals).
     */
    public function reservasiDetail(Request $request, string $order): View|RedirectResponse
    {
        $mitra = $this->resolveMitraUser();
        $ord = $this->resolveMitraOrder($order);

        if ($ord->order_type !== 'lab_reservation') {
            return redirect()->route('b2b.pesanan.detail', array_filter([
                'order' => $ord->id,
                'modal' => $request->query('modal'),
            ]));
        }

        $firstItem = $ord->items->first();
        $labProduct = $firstItem?->product;
        $financials = $this->computeOrderFinancials($ord);
        $meta = $this->parseOrderMetadata($ord->notes);
        $facilityMeta = $labProduct ? $this->getLabFacilityMetadata($labProduct) : [
            'location' => 'Gedung Laboratorium Terpadu PNJ, Kampus UI Depok',
            'capacity' => '12 Personil',
            'badge_label' => 'Fasilitas Lab PNJ',
            'spec_primary' => 'Standar Uji Industri',
            'spec_secondary' => 'Pendampingan Teknisi Bersertifikat',
        ];

        $bastDate = $ord->booking_date ?? $ord->updated_at ?? now();

        return view('mitra.reservasi-detail', [
            'mitra' => $mitra,
            'order' => $ord,
            'product' => $labProduct,
            'financials' => $financials,
            'meta' => $meta,
            'facilityMeta' => $facilityMeta,
            'grandTotalWords' => $this->terbilang((int) round($financials['grand_total'])) . ' Rupiah',
            'bastDateWords' => $this->formatIndonesianDateWords($bastDate),
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Pembatalan pengajuan reservasi lab sebelum pelunasan oleh Mitra B2B pemilik pesanan.
     */
    public function batalReservasiLab(Request $request, string $order): RedirectResponse
    {
        $ord = $this->resolveMitraOrder($order);

        if ($ord->order_type !== 'lab_reservation') {
            return back()->with('error', 'Aksi ini khusus untuk pesanan Reservasi Fasilitas Laboratorium.');
        }

        if (! in_array($ord->status, ['menunggu_verifikasi', 'menunggu_pembayaran'], true)) {
            return back()->with('error', 'Reservasi yang sudah lunas atau selesai tidak dapat dibatalkan secara mandiri.');
        }

        DB::transaction(function () use ($ord) {
            if ($ord->invoice && $ord->invoice->payment_status === 'unpaid') {
                $ord->invoice->update(['payment_status' => 'expired']);
            }

            $ord->update([
                'status' => 'dibatalkan',
                'notes' => $this->appendOrderNote(
                    $ord->notes,
                    'Dibatalkan oleh Mitra B2B pada ' . now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB.'
                ),
            ]);
        });

        return redirect()
            ->route('b2b.reservasi.detail', $ord->id)
            ->with('info', "Pengajuan reservasi {$ord->order_code} telah dibatalkan dan slot jadwal dibuka kembali.");
    }

    /**
     * Konfirmasi penyelesaian sesi lab & penerbitan BAST Digital (saat status siap_diambil).
     */
    public function selesaiReservasiLab(Request $request, string $order): RedirectResponse
    {
        $ord = $this->resolveMitraOrder($order);

        if ($ord->order_type !== 'lab_reservation') {
            return back()->with('error', 'Aksi ini khusus untuk pesanan Reservasi Fasilitas Laboratorium.');
        }

        if ($ord->status !== 'siap_diambil') {
            return back()->with('error', 'Sesi laboratorium belum ditandai siap serah terima BAST oleh petugas RTPU.');
        }

        $unitCode = $ord->items->first()?->product?->unit?->code ?? 'LAB';
        $bastNumber = 'BAST/LAB-' . $unitCode . '/' . now()->format('Y') . '/' . str_pad((string) $ord->id, 4, '0', STR_PAD_LEFT);

        $ord->update([
            'status' => 'selesai',
            'notes' => $this->appendOrderNote(
                $ord->notes,
                "[BAST_DIGITAL: {$bastNumber} | Disahkan Mitra pada " . now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB]'
            ),
        ]);

        return redirect()
            ->route('b2b.reservasi.detail', $ord->id)
            ->with('success', "Pelaksanaan sesi laboratorium selesai dan dokumen BAST {$bastNumber} telah diterbitkan.");
    }

    /**
     * Halaman Status Pesanan & Riwayat Transaksi Mitra B2B (tab filter status, tipe order, dan live search).
     */
    public function pesananIndex(Request $request): View
    {
        $mitra = $this->resolveMitraUser();
        $searchQuery = trim((string) $request->query('q', ''));
        $activeStatus = trim((string) $request->query('status', 'all'));
        $activeType = trim((string) $request->query('type', 'all'));

        $orders = collect();
        if ($mitra && isset($mitra->id) && $mitra->id > 0) {
            $orders = Order::query()
                ->with(['items.product.unit', 'items.product.category', 'invoice', 'user'])
                ->where('user_id', $mitra->id)
                ->where('segment', 'b2b')
                ->latest('created_at')
                ->get();
        }

        $orders->each(function (Order $ord) {
            $ord->setAttribute('computed_financials', $this->computeOrderFinancials($ord));
            $ord->setAttribute('parsed_meta', $this->parseOrderMetadata($ord->notes));
        });

        $statusCounts = [
            'all' => $orders->count(),
            'menunggu_verifikasi' => $orders->where('status', 'menunggu_verifikasi')->count(),
            'menunggu_pembayaran' => $orders->where('status', 'menunggu_pembayaran')->count(),
            'diproses' => $orders->where('status', 'diproses')->count(),
            'siap_diambil' => $orders->where('status', 'siap_diambil')->count(),
            'selesai' => $orders->where('status', 'selesai')->count(),
            'dibatalkan' => $orders->where('status', 'dibatalkan')->count(),
        ];

        $typeCounts = [
            'all' => $orders->count(),
            'ready_stock' => $orders->where('order_type', 'ready_stock')->count(),
            'pre_order' => $orders->where('order_type', 'pre_order')->count(),
            'lab_reservation' => $orders->where('order_type', 'lab_reservation')->count(),
        ];

        return view('mitra.pesanan', [
            'mitra' => $mitra,
            'orders' => $orders,
            'statusCounts' => $statusCounts,
            'typeCounts' => $typeCounts,
            'activeStatus' => $activeStatus,
            'activeType' => $activeType,
            'searchQuery' => $searchQuery,
        ]);
    }

    /**
     * Ekspor Rekap Transaksi B2B Mitra ke CSV (Kompatibel Excel, UTF-8 BOM).
     */
    public function pesananExport(Request $request): StreamedResponse
    {
        $mitra = $this->resolveMitraUser();
        $orders = collect();

        if ($mitra && isset($mitra->id) && $mitra->id > 0) {
            $orders = Order::query()
                ->with(['items.product.unit', 'invoice'])
                ->where('user_id', $mitra->id)
                ->where('segment', 'b2b')
                ->latest('created_at')
                ->get();
        }

        $filename = 'pnj-prime-b2b-riwayat-pesanan-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Pesanan',
                'Tanggal Pengajuan',
                'Tipe Order',
                'Produk / Layanan',
                'Kuantitas',
                'Status Pesanan',
                'Nomor Invoice',
                'Status Pembayaran',
                'DPP (Rp)',
                'Ongkos Kirim (Rp)',
                'PPN 11% (Rp)',
                'PPh 23 (Rp)',
                'e-Meterai (Rp)',
                'Grand Total 100% Lunas (Rp)',
            ]);

            foreach ($orders as $order) {
                $firstItem = $order->items->first();
                $fin = $this->computeOrderFinancials($order);

                fputcsv($handle, [
                    $order->order_code,
                    optional($order->created_at)->format('Y-m-d H:i'),
                    $order->order_type,
                    $firstItem?->product?->name ?? 'Pesanan B2B',
                    $order->items->sum('quantity'),
                    $order->status,
                    $order->invoice?->invoice_number ?? 'Belum Terbit',
                    $order->invoice?->payment_status ?? 'unpaid',
                    number_format($fin['dpp'], 0, '', ''),
                    number_format($fin['shipping_cost'], 0, '', ''),
                    number_format($fin['ppn_amount'], 0, '', ''),
                    number_format($fin['pph23_amount'], 0, '', ''),
                    number_format($fin['emeterai_amount'], 0, '', ''),
                    number_format($fin['grand_total'], 0, '', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Halaman Pelacakan Detail Pesanan Multi-State (State A s/d State E dalam 1 file Blade).
     */
    public function pesananDetail(Request $request, string $order): View|RedirectResponse
    {
        $mitra = $this->resolveMitraUser();
        $ord = $this->resolveMitraOrder($order);

        if ($ord->order_type === 'lab_reservation') {
            return redirect()->route('b2b.reservasi.detail', array_filter([
                'order' => $ord->id,
                'modal' => $request->query('modal'),
            ]));
        }

        $financials = $this->computeOrderFinancials($ord);
        $meta = $this->parseOrderMetadata($ord->notes);

        return view('mitra.pesanan-detail', [
            'mitra' => $mitra,
            'order' => $ord,
            'financials' => $financials,
            'meta' => $meta,
            'grandTotalWords' => $this->terbilang((int) round($financials['grand_total'])) . ' Rupiah',
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Verifikasi & Konfirmasi Pelunasan Pembayaran 100% VA Mandiri BLU / QRIS.
     */
    public function bayarPesanan(Request $request, string $order): RedirectResponse|JsonResponse
    {
        $ord = $this->resolveMitraOrder($order);

        if (! $ord->invoice) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Invoice resmi belum diterbitkan oleh Admin RTPU.'], 422);
            }

            return back()->with('error', 'Invoice resmi belum diterbitkan oleh Admin RTPU.');
        }

        DB::transaction(function () use ($ord) {
            $paidAt = $ord->invoice->paid_at ?? now();
            $defaultQr = $ord->order_type === 'lab_reservation'
                ? ('PASS-LAB-' . now()->format('Y') . '-' . str_pad((string) $ord->id, 4, '0', STR_PAD_LEFT))
                : ('QR-PNJ-B2B-' . str_pad((string) $ord->id, 4, '0', STR_PAD_LEFT));
            $qrCode = $ord->invoice->qr_pass_code ?: $defaultQr;

            $ord->invoice->update([
                'payment_status' => 'paid',
                'paid_at' => $paidAt,
                'qr_pass_code' => $qrCode,
            ]);

            if (in_array($ord->status, ['menunggu_verifikasi', 'menunggu_pembayaran'], true)) {
                $ord->update([
                    'status' => 'diproses',
                    'notes' => $this->appendOrderNote(
                        $ord->notes,
                        'Pelunasan penuh 100% (' . $ord->invoice->invoice_number . ') terverifikasi otomatis oleh sistem Kas BLU PNJ.'
                    ),
                ]);
            }
        });

        $ord->refresh()->load(['invoice', 'items.product.unit']);
        $detailRouteName = $ord->order_type === 'lab_reservation' ? 'b2b.reservasi.detail' : 'b2b.pesanan.detail';

        if ($request->expectsJson()) {
            $trxRef = 'TRX-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $ord->id, 4, '0', STR_PAD_LEFT);

            return response()->json([
                'message' => 'Pembayaran 100% Lunas berhasil diverifikasi.',
                'order_id' => $ord->id,
                'order_code' => $ord->order_code,
                'order_status' => $ord->status,
                'invoice_number' => $ord->invoice->invoice_number,
                'va_number' => $ord->invoice->va_number,
                'payment_method' => $ord->invoice->payment_method,
                'trx_ref' => $trxRef,
                'paid_at_label' => $ord->invoice->paid_at?->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'grand_total' => (float) $ord->invoice->grand_total,
                'detail_url' => route($detailRouteName, $ord->id),
            ]);
        }

        return redirect()
            ->route($detailRouteName, $ord->id)
            ->with('payment_success', true)
            ->with('success', "Pelunasan penuh 100% untuk pesanan {$ord->order_code} berhasil diverifikasi.");
    }

    /**
     * Konfirmasi Serah Terima Barang / Hasil Produksi & Tanda Tangan Digital BAST (State D -> State E).
     */
    public function terimaPesanan(Request $request, string $order): RedirectResponse
    {
        $ord = $this->resolveMitraOrder($order);

        if ($ord->status !== 'siap_diambil') {
            return back()->with('error', 'Pesanan belum berada pada tahap Siap Diambil / Dikirim.');
        }

        $bastNumber = '#BAST-PNJ-' . now()->format('Y') . '-' . str_pad((string) $ord->id, 4, '0', STR_PAD_LEFT);

        $ord->update([
            'status' => 'selesai',
            'notes' => $this->appendOrderNote(
                $ord->notes,
                "[BAST_DIGITAL: {$bastNumber} | Diterima Mitra pada " . now()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB]'
            ),
        ]);

        return redirect()
            ->route('b2b.pesanan.detail', $ord->id)
            ->with('success', "Serah terima pesanan {$ord->order_code} dan BAST digital {$bastNumber} berhasil dikonfirmasi.");
    }

    /**
     * Simpan Ulasan & Penilaian Layanan B2B (State E Modal 08b.1).
     */
    public function kirimUlasan(Request $request, string $order): RedirectResponse
    {
        $ord = $this->resolveMitraOrder($order);

        if ($ord->status !== 'selesai') {
            return back()->with('error', 'Ulasan hanya dapat dikirim untuk pesanan yang telah selesai.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'aspects' => ['nullable', 'array'],
            'aspects.*' => ['string', 'max:80'],
            'review' => ['required', 'string', 'min:15', 'max:500'],
            'show_company' => ['nullable', 'boolean'],
        ], [
            'rating.required' => 'Skor bintang kepuasan wajib dipilih.',
            'review.required' => 'Ulasan teknis dan kualitas layanan wajib diisi.',
            'review.min' => 'Ulasan minimal 15 karakter agar informatif bagi tim RTPU.',
            'review.max' => 'Ulasan maksimal 500 karakter.',
        ]);

        $aspectsStr = ! empty($validated['aspects'])
            ? implode(', ', $validated['aspects'])
            : 'Kualitas Layanan Prima';
        $publicFlag = $request->boolean('show_company') ? 'Publik' : 'Anonim';
        $cleanReview = str_replace(["\r", "\n"], ' ', trim($validated['review']));

        $reviewLine = sprintf(
            '[ULASAN_MITRA: %d/5 | Aspek: %s | Visibilitas: %s | Tanggal: %s | Komentar: %s]',
            (int) $validated['rating'],
            $aspectsStr,
            $publicFlag,
            now()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
            $cleanReview
        );

        $ord->update([
            'notes' => $this->appendOrderNote($ord->notes, $reviewLine),
        ]);

        return redirect()
            ->route('b2b.pesanan.detail', $ord->id)
            ->with('success', 'Terima kasih! Ulasan dan penilaian resmi mitra B2B Anda telah tersimpan.');
    }

    /**
     * Resolusi produk berstatus tayang (beserta validasi opsional order_type).
     */
    protected function resolvePublishedProduct(string $product, ?string $expectedOrderType = null): Product
    {
        $query = Product::query()
            ->with(['unit', 'category', 'subCategory', 'submitter'])
            ->where('status', 'tayang')
            ->where(function ($q) use ($product) {
                if (ctype_digit($product)) {
                    $q->where('id', (int) $product)->orWhere('code', $product);
                } else {
                    $q->where('code', $product);
                }
            });

        if ($expectedOrderType !== null) {
            $query->where('order_type', $expectedOrderType);
        }

        return $query->firstOrFail();
    }

    /**
     * Resolusi pesanan B2B milik mitra yang sedang aktif.
     */
    protected function resolveMitraOrder(string $order): Order
    {
        $mitra = $this->resolveMitraUser();

        $query = Order::query()
            ->with(['user', 'items.product.unit', 'items.product.category', 'items.product.subCategory', 'invoice'])
            ->where('segment', 'b2b')
            ->where(function ($q) use ($order) {
                if (ctype_digit($order)) {
                    $q->where('id', (int) $order)->orWhere('order_code', $order);
                } else {
                    $q->where('order_code', $order);
                }
            });

        if ($mitra && isset($mitra->id) && $mitra->id > 0) {
            $query->where('user_id', $mitra->id);
        }

        return $query->firstOrFail();
    }

    /**
     * Pastikan akun mitra memiliki ID valid di tabel `users` sebelum insert ke `orders`.
     */
    protected function ensurePersistableMitraUser(): PortalUser
    {
        $mitra = $this->resolveMitraUser();
        if ($mitra->exists && $mitra->id > 0) {
            return $mitra;
        }

        return PortalUser::query()->updateOrCreate(
            ['email' => $mitra->email],
            [
                'name' => $mitra->name ?: 'Mitra Industri',
                'password' => bcrypt(Str::random(24)),
                'role' => 'mitra',
                'phone' => $mitra->phone,
                'address' => $mitra->address,
                'company_name' => $mitra->company_name,
                'nib' => $mitra->nib,
                'npwp' => $mitra->npwp,
                'kyc_status' => $mitra->kyc_status ?: 'approved',
            ]
        );
    }

    protected function isServiceOrLabProduct(Product $product): bool
    {
        return in_array($product->category?->code, ['JSA', 'LAB'], true)
            || $product->order_type === 'lab_reservation';
    }

    /**
     * Hitung rincian pajak komersial B2B standar BLU PNJ (PPN 11%, PPh 23 2% jasa/lab, e-Meterai Rp 10.000).
     */
    protected function calculateCommercialTaxBreakdown(
        float $dpp,
        float $shippingCost,
        float $discountB2b,
        bool $isServiceOrLab
    ): array {
        $dppNet = max(0.0, $dpp - $discountB2b + $shippingCost);
        $ppnAmount = round($dppNet * 0.11);
        $pph23Amount = $isServiceOrLab ? round($dppNet * 0.02) : 0.0;
        $emeteraiAmount = 10000.0;
        $grandTotal = max(0.0, $dppNet + $ppnAmount - $pph23Amount + $emeteraiAmount);

        return [
            'dpp' => $dpp,
            'discount_b2b' => $discountB2b,
            'shipping_cost' => $shippingCost,
            'dpp_net' => $dppNet,
            'ppn_rate' => 0.11,
            'ppn_amount' => $ppnAmount,
            'pph23_rate' => $isServiceOrLab ? 0.02 : 0.0,
            'pph23_amount' => $pph23Amount,
            'emeterai_amount' => $emeteraiAmount,
            'grand_total' => $grandTotal,
            'pph23_applicable' => $isServiceOrLab,
        ];
    }

    /**
     * Ambil ringkasan finansial dari Invoice terbit atau kalkulasi estimasi dari item pesanan.
     */
    protected function computeOrderFinancials(Order $order): array
    {
        $hasServiceOrLab = $order->order_type === 'lab_reservation';
        $itemsSubtotal = 0.0;

        foreach ($order->items as $item) {
            $unitPrice = (float) ($item->unit_price > 0 ? $item->unit_price : ($item->product?->price_b2b ?? 0));
            $itemsSubtotal += (float) ($item->subtotal > 0 ? $item->subtotal : ($unitPrice * $item->quantity));
            if ($item->product && $this->isServiceOrLabProduct($item->product)) {
                $hasServiceOrLab = true;
            }
        }

        if ($order->invoice) {
            $inv = $order->invoice;
            $dpp = (float) $inv->dpp > 0 ? (float) $inv->dpp : $itemsSubtotal;
            $discount = (float) $inv->discount_b2b;
            $shipping = (float) $inv->shipping_cost;

            return [
                'dpp' => $dpp,
                'discount_b2b' => $discount,
                'shipping_cost' => $shipping,
                'dpp_net' => max(0.0, $dpp - $discount + $shipping),
                'ppn_amount' => (float) $inv->ppn_amount,
                'pph23_amount' => (float) $inv->pph23_amount,
                'emeterai_amount' => (float) $inv->emeterai_amount,
                'grand_total' => (float) $inv->grand_total,
                'pph23_applicable' => $hasServiceOrLab || (float) $inv->pph23_amount > 0,
            ];
        }

        return $this->calculateCommercialTaxBreakdown($itemsSubtotal, 0.0, 0.0, $hasServiceOrLab);
    }

    protected function generateOrderCode(string $prefix = 'ORD'): string
    {
        $datePart = now()->format('Ymd');
        $seq = str_pad((string) (Order::query()->max('id') + 1), 4, '0', STR_PAD_LEFT);
        $rand = strtoupper(Str::random(3));

        return "{$prefix}-{$datePart}-{$seq}{$rand}";
    }

    protected function generateUniqueInvoiceNumber(?Order $order = null): string
    {
        return Invoice::generateUniqueInvoiceNumber($order, 'INV-PNJ');
    }

    protected function generateInvoiceNumber(Order $order): string
    {
        return $this->generateUniqueInvoiceNumber($order);
    }

    protected function generateVaNumber(Order $order): string
    {
        return '8941' . now()->format('Ymd') . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    }

    protected function appendOrderNote(?string $existing, string $newNote): string
    {
        $newNote = trim($newNote);
        if ($newNote === '') {
            return (string) $existing;
        }

        $existing = trim((string) $existing);

        return $existing === '' ? $newNote : ($existing . "\n" . $newNote);
    }

    /**
     * Ekstrak metadata terstruktur (jalur pengiriman, reservasi lab, BAST, penolakan, & ulasan mitra) dari kolom `orders.notes`.
     */
    protected function parseOrderMetadata(?string $notes): array
    {
        $text = (string) $notes;
        $meta = [
            'shipping_mode' => 'otomatis',
            'courier_label' => 'Ekspedisi Kargo Terdaftar',
            'bast_number' => null,
            'rejection_reason' => null,
            'review' => null,
            'lab_pic_name' => null,
            'lab_pic_phone' => null,
            'lab_pic_email' => null,
            'lab_technician' => null,
            'lab_location' => null,
            'lab_topic' => null,
            'clean_notes' => [],
        ];

        foreach (preg_split('/\r?\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^\[JALUR_PENGIRIMAN:\s*(OTOMATIS|MANUAL)\s*\|\s*(.+?)\]$/i', $line, $m)) {
                $meta['shipping_mode'] = strtolower($m[1]);
                $meta['courier_label'] = trim($m[2]);
            } elseif (preg_match('/^\[BAST_DIGITAL:\s*([^\|]+)\|/', $line, $m)) {
                $meta['bast_number'] = trim($m[1]);
            } elseif (preg_match('/^\[PIC_LAB:\s*([^\|]+)\|\s*([^\|]+)\|\s*(.+?)\]$/', $line, $m)) {
                $meta['lab_pic_name'] = trim($m[1]);
                $meta['lab_pic_phone'] = trim($m[2]);
                $meta['lab_pic_email'] = trim($m[3]);
            } elseif (preg_match('/^\[TEKNISI_LAB:\s*(.+?)\]$/', $line, $m)) {
                $meta['lab_technician'] = trim($m[1]);
            } elseif (preg_match('/^\[LOKASI_LAB:\s*(.+?)\]$/', $line, $m)) {
                $meta['lab_location'] = trim($m[1]);
            } elseif (preg_match('/^\[TOPIK_RISET:\s*(.+?)\]$/', $line, $m)) {
                $meta['lab_topic'] = trim($m[1]);
            } elseif (preg_match('/^\[ULASAN_MITRA:\s*(\d)\/5\s*\|\s*Aspek:\s*([^\|]+)\|\s*Visibilitas:\s*([^\|]+)\|\s*Tanggal:\s*([^\|]+)\|\s*Komentar:\s*(.+?)\]$/', $line, $m)) {
                $meta['review'] = [
                    'rating' => (int) $m[1],
                    'aspects' => trim($m[2]),
                    'visibility' => trim($m[3]),
                    'date' => trim($m[4]),
                    'comment' => trim($m[5]),
                ];
            } elseif (str_starts_with($line, 'DITOLAK ADMIN RTPU:')) {
                $meta['rejection_reason'] = trim(substr($line, strlen('DITOLAK ADMIN RTPU:')));
            } elseif (! str_starts_with($line, '[TIPE:') && ! str_starts_with($line, '[PIC_') && ! str_starts_with($line, '[DROP_POINT:') && ! str_starts_with($line, '[NOTA_NEGO:')) {
                $meta['clean_notes'][] = $line;
            }
        }

        return $meta;
    }

    /**
     * Definisi sesi operasional laboratorium standar BLU PNJ (selalu menggunakan istilah Sesi).
     */
    protected function getLabSessionDefinitions(): array
    {
        return [
            [
                'key' => 'sesi_pagi',
                'code' => 'Sesi 1: Sesi Pagi',
                'short_label' => 'Sesi Pagi',
                'time_range' => '08:00 - 12:00 WIB',
                'slot_value' => 'Sesi Pagi (08:00 - 12:00 WIB)',
                'duration_label' => '4 Jam / Sesi',
                'description' => 'Optimal untuk kalibrasi instrumen, pengujian sensor dasar, dan preparasi sampel riset terstruktur.',
                'technician' => 'Ir. Hendra Prasetyo',
                'technician_role' => 'Laboran Senior Bersertifikat',
                'technician_initials' => 'HP',
                'popular' => false,
            ],
            [
                'key' => 'sesi_siang',
                'code' => 'Sesi 2: Sesi Siang',
                'short_label' => 'Sesi Siang',
                'time_range' => '13:00 - 17:00 WIB',
                'slot_value' => 'Sesi Siang (13:00 - 17:00 WIB)',
                'duration_label' => '4 Jam / Sesi',
                'description' => 'Prioritas pengujian intensif, pemesinan CNC, otomasi industri, dan pendampingan penuh teknisi.',
                'technician' => 'Bambang Sujarwo, S.T.',
                'technician_role' => 'Teknisi Fabrikasi & Analis BNSP',
                'technician_initials' => 'BS',
                'popular' => true,
            ],
            [
                'key' => 'sesi_sore',
                'code' => 'Sesi 3: Sesi Sore',
                'short_label' => 'Sesi Sore',
                'time_range' => '17:30 - 20:30 WIB',
                'slot_value' => 'Sesi Sore (17:30 - 20:30 WIB)',
                'duration_label' => '3 Jam / Sesi',
                'description' => 'Khusus sesi pengujian lanjutan, validasi komputasi, dan riset kolaborasi industri terjadwal.',
                'technician' => 'Dedi Kurniawan, M.T.',
                'technician_role' => 'Pranata Laboratorium Ahli',
                'technician_initials' => 'DK',
                'popular' => false,
            ],
        ];
    }

    /**
     * Normalisasi label slot lama/baru ke kunci sesi baku agar deteksi ketersediaan kalender konsisten.
     */
    protected function normalizeSlotKey(?string $slot): string
    {
        $val = strtolower(trim((string) $slot));
        if (str_contains($val, 'pagi') || str_contains($val, '08:00') || str_contains($val, '09:00')) {
            return 'sesi_pagi';
        }
        if (str_contains($val, 'siang') || str_contains($val, '13:00')) {
            return 'sesi_siang';
        }
        if (str_contains($val, 'sore') || str_contains($val, '16:45') || str_contains($val, '17:30')) {
            return 'sesi_sore';
        }

        return 'sesi_pagi';
    }

    /**
     * Metadata lokasi, kapasitas, dan akreditasi teknis untuk kartu fasilitas laboratorium.
     */
    protected function getLabFacilityMetadata(Product $lab): array
    {
        $byCode = [
            'LAB-SPL-001' => [
                'badge_label' => 'ISO/IEC 17025',
                'location' => 'Gedung Laboratorium Sipil Lt. 2, Kampus UI Depok',
                'capacity' => 'Kapasitas 15 Personil',
                'spec_primary' => 'Uji Tarik, Kuat Tekan & Metalografi',
                'spec_secondary' => 'Standar Uji SNI / ASTM Terkalibrasi',
                'default_technician' => 'Ir. Hendra Prasetyo (Laboran Senior)',
            ],
            'LAB-TIK-002' => [
                'badge_label' => 'Studio Komputasi',
                'location' => 'Gedung Direktorat TIK Lt. 3, Kampus UI Depok',
                'capacity' => 'Kapasitas 20 Workstation',
                'spec_primary' => 'Dual Display 4K Terkalibrasi Warna',
                'spec_secondary' => 'Perangkat Lunak CAD & Rendering 3D',
                'default_technician' => 'Dedi Kurniawan, M.T. (Pranata Lab TIK)',
            ],
            'LAB-MSN-003' => [
                'badge_label' => 'Rekayasa Presisi',
                'location' => 'Gedung Workshop Mesin Lt. 1, Kampus PNJ Depok',
                'capacity' => 'Kapasitas 10 Personil',
                'spec_primary' => 'CNC Milling 5-Axis & Turning Presisi',
                'spec_secondary' => 'Toleransi Mikron & Operator BNSP',
                'default_technician' => 'Bambang Sujarwo, S.T. (Teknisi BNSP)',
            ],
            'LAB-ELK-004' => [
                'badge_label' => 'Otomasi Industri',
                'location' => 'Gedung Direktorat Riset Terapan Lt. 3, PNJ Depok',
                'capacity' => 'Kapasitas 12 Personil',
                'spec_primary' => 'Robot Industri 6-DOF & PLC SCADA',
                'spec_secondary' => 'Kalibrasi Sensor & Kontrol Aktuator',
                'default_technician' => 'Bambang Sujarwo, S.T. (Teknisi BNSP)',
            ],
            'LAB-TIK-005' => [
                'badge_label' => 'HPC & AI Cluster',
                'location' => 'Gedung TIK Lt. 2, Ruang Server & Benchmarking #201',
                'capacity' => 'Klaster GPU Terdedikasi',
                'spec_primary' => 'GPU Workstation Deep Learning & CFD/FEA',
                'spec_secondary' => 'Jaringan 1 Gbps & Pendampingan Admin',
                'default_technician' => 'Dedi Kurniawan, M.T. (Pranata Lab TIK)',
            ],
            'PRD-MSN-003' => [
                'badge_label' => 'Fabrikasi Presisi',
                'location' => 'Bengkel Manufaktur Teknik Mesin, Kampus PNJ Depok',
                'capacity' => 'Kapasitas 12 Personil',
                'spec_primary' => 'Pemesinan Presisi, TIG/MIG & Metrologi',
                'spec_secondary' => 'Inspeksi Dimensi & Operator Tersertifikasi',
                'default_technician' => 'Bambang Sujarwo, S.T. (Teknisi BNSP)',
            ],
        ];

        if (isset($byCode[$lab->code])) {
            return $byCode[$lab->code];
        }

        return [
            'badge_label' => $lab->unit?->code ?? 'Fasilitas BLU',
            'location' => 'Gedung ' . ($lab->unit?->name ?? 'Laboratorium Terpadu') . ', Kampus UI Depok',
            'capacity' => 'Kapasitas ' . max(6, (int) $lab->stock * 2) . ' Personil',
            'spec_primary' => $lab->subCategory?->name ?? 'Pengujian & Riset Terapan',
            'spec_secondary' => 'Pendampingan Teknisi Lab Resmi PNJ',
            'default_technician' => 'Bambang Sujarwo, S.T. (Kepala Teknisi Lab)',
        ];
    }

    /**
     * Format tanggal ke kalimat resmi dokumen Berita Acara Serah Terima (BAST) berbahasa Indonesia.
     */
    protected function formatIndonesianDateWords(Carbon $date): string
    {
        $dayName = $date->copy()->locale('id')->translatedFormat('l');
        $monthName = $date->copy()->locale('id')->translatedFormat('F');
        $dayWord = $this->terbilang((int) $date->format('j'));
        $yearWord = $this->terbilang((int) $date->format('Y'));

        return sprintf(
            '%s tanggal %s bulan %s tahun %s (%s)',
            $dayName,
            $dayWord,
            $monthName,
            $yearWord,
            $date->format('d-m-Y')
        );
    }

    /**
     * Konversi nominal angka menjadi terbilang Bahasa Indonesia untuk dokumen Invoice & Kuitansi.
     */
    protected function terbilang(int $number): string
    {
        $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($number < 0) {
            return 'Minus ' . $this->terbilang(abs($number));
        }
        if ($number === 0) {
            return 'Nol';
        }
        if ($number < 12) {
            return $words[$number];
        }
        if ($number < 20) {
            return $this->terbilang($number - 10) . ' Belas';
        }
        if ($number < 100) {
            return trim($this->terbilang(intdiv($number, 10)) . ' Puluh ' . ($number % 10 !== 0 ? $this->terbilang($number % 10) : ''));
        }
        if ($number < 200) {
            return trim('Seratus ' . ($number - 100 !== 0 ? $this->terbilang($number - 100) : ''));
        }
        if ($number < 1000) {
            return trim($this->terbilang(intdiv($number, 100)) . ' Ratus ' . ($number % 100 !== 0 ? $this->terbilang($number % 100) : ''));
        }
        if ($number < 2000) {
            return trim('Seribu ' . ($number - 1000 !== 0 ? $this->terbilang($number - 1000) : ''));
        }
        if ($number < 1000000) {
            return trim($this->terbilang(intdiv($number, 1000)) . ' Ribu ' . ($number % 1000 !== 0 ? $this->terbilang($number % 1000) : ''));
        }
        if ($number < 1000000000) {
            return trim($this->terbilang(intdiv($number, 1000000)) . ' Juta ' . ($number % 1000000 !== 0 ? $this->terbilang($number % 1000000) : ''));
        }

        return trim($this->terbilang(intdiv($number, 1000000000)) . ' Miliar ' . ($number % 1000000000 !== 0 ? $this->terbilang($number % 1000000000) : ''));
    }

    /* =====================================================================
       BATCH 2B — TAHAP 2: NOTIFIKASI, INBOX SINKRON RTPU, BANTUAN & KEAMANAN
       ===================================================================== */

    /**
     * Pusat Notifikasi Mitra B2B (13, 13a, 13b) — 3 Tab (Semua, Belum Dibaca, Sistem) dalam 1 Blade.
     */
    public function notifikasiIndex(Request $request): View
    {
        $mitra = $this->resolveMitraUser();
        $activeTab = trim((string) $request->query('tab', 'semua'));
        if (! in_array($activeTab, ['semua', 'belum_dibaca', 'sistem'], true)) {
            $activeTab = 'semua';
        }

        $activeSystemSub = trim((string) $request->query('sub', 'semua'));
        if (! in_array($activeSystemSub, ['semua', 'keamanan', 'pemeliharaan', 'kebijakan', 'pembaruan'], true)) {
            $activeSystemSub = 'semua';
        }

        $notifications = $this->buildMitraNotifications($mitra);

        $counts = [
            'semua' => count($notifications),
            'belum_dibaca' => count(array_filter($notifications, fn (array $n) => ! $n['is_read'])),
            'sistem' => count(array_filter($notifications, fn (array $n) => $n['is_system'])),
        ];

        $systemSubCounts = [
            'semua' => $counts['sistem'],
            'keamanan' => count(array_filter($notifications, fn (array $n) => $n['is_system'] && $n['system_sub'] === 'keamanan')),
            'pemeliharaan' => count(array_filter($notifications, fn (array $n) => $n['is_system'] && $n['system_sub'] === 'pemeliharaan')),
            'kebijakan' => count(array_filter($notifications, fn (array $n) => $n['is_system'] && $n['system_sub'] === 'kebijakan')),
            'pembaruan' => count(array_filter($notifications, fn (array $n) => $n['is_system'] && $n['system_sub'] === 'pembaruan')),
        ];

        return view('mitra.notifikasi', [
            'mitra' => $mitra,
            'notifications' => $notifications,
            'counts' => $counts,
            'systemSubCounts' => $systemSubCounts,
            'activeTab' => $activeTab,
            'activeSystemSub' => $activeSystemSub,
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Tandai seluruh notifikasi Mitra B2B sebagai sudah dibaca.
     */
    public function notifikasiMarkAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $mitra = $this->resolveMitraUser();
        $notifications = $this->buildMitraNotifications($mitra);
        $allIds = array_column($notifications, 'id');

        $sessionKey = 'b2b_notif_read_ids_' . ($mitra->id ?: 'demo');
        $existingRead = session($sessionKey, []);
        session([$sessionKey => array_values(array_unique(array_merge($existingRead, $allIds)))]);

        if (Auth::check() && Schema::hasTable('notifikasi')) {
            Notifikasi::query()
                ->where('id_penerima', Auth::user()->id_pengguna)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
                'message' => 'Seluruh notifikasi telah ditandai sudah dibaca.',
            ]);
        }

        return back()->with('success', 'Seluruh notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca / diabaikan.
     */
    public function notifikasiMarkRead(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $mitra = $this->resolveMitraUser();
        $sessionKey = 'b2b_notif_read_ids_' . ($mitra->id ?: 'demo');
        $readIds = session($sessionKey, []);
        if (! in_array($id, $readIds, true)) {
            $readIds[] = $id;
            session([$sessionKey => $readIds]);
        }

        if (str_starts_with($id, 'db-') && Auth::check() && Schema::hasTable('notifikasi')) {
            $dbId = (int) substr($id, 3);
            if ($dbId > 0) {
                Notifikasi::query()
                    ->where('id_notif', $dbId)
                    ->where('id_penerima', Auth::user()->id_pengguna)
                    ->update(['is_read' => true]);
            }
        }

        $unreadCount = $this->getMitraUnreadNotifCount($mitra);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $id,
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('info', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Hitung jumlah notifikasi belum dibaca untuk badge sidebar & navbar.
     */
    public function getMitraUnreadNotifCount(?PortalUser $mitra = null): int
    {
        $resolved = $mitra ?? $this->resolveMitraUser();
        $items = $this->buildMitraNotifications($resolved);

        return count(array_filter($items, fn (array $n) => ! $n['is_read']));
    }

    /**
     * Bangun daftar notifikasi terpadu (pesanan nyata, tabel notifikasi DB, & sistem).
     */
    public function buildMitraNotifications(PortalUser $mitra): array
    {
        $sessionKey = 'b2b_notif_read_ids_' . ($mitra->id ?: 'demo');
        $readIds = session($sessionKey, []);
        $items = [];

        // 1. Notifikasi dari database tabel `notifikasi` jika tersedia untuk akun login
        if (Auth::check() && Schema::hasTable('notifikasi')) {
            $dbRows = Notifikasi::query()
                ->where('id_penerima', Auth::user()->id_pengguna)
                ->latest('created_at')
                ->limit(15)
                ->get();

            foreach ($dbRows as $row) {
                $notifId = 'db-' . $row->id_notif;
                $isSystem = in_array($row->jenis_notif, ['sistem', 'sla'], true);
                $catMap = match ($row->jenis_notif) {
                    'bayar' => ['Tagihan & Invoice', 'sky'],
                    'verifikasi' => ['Kepatuhan & KYC', 'amber'],
                    'sistem' => ['Pembaruan Layanan', 'teal'],
                    'sla' => ['Pemeliharaan Sistem', 'amber'],
                    default => ['Status Pesanan', 'teal'],
                };

                $items[] = [
                    'id' => $notifId,
                    'title' => $row->judul,
                    'body' => $row->pesan,
                    'category_label' => $catMap[0],
                    'category_tone' => $catMap[1],
                    'icon' => $isSystem ? 'system' : 'order',
                    'time_label' => $row->created_at ? $row->created_at->locale('id')->diffForHumans() : 'Baru saja',
                    'sort_ts' => $row->created_at ? $row->created_at->timestamp : now()->timestamp,
                    'is_read' => (bool) $row->is_read || in_array($notifId, $readIds, true),
                    'is_system' => $isSystem,
                    'system_sub' => $isSystem ? ($row->jenis_notif === 'sla' ? 'pemeliharaan' : 'pembaruan') : null,
                    'primary_cta' => [
                        'label' => 'Buka Tautan Terkait',
                        'url' => $row->url_tujuan ?: route('b2b.pesanan.index'),
                        'modal' => null,
                    ],
                ];
            }
        }

        // 2. Notifikasi operasional dinamis dari transaksi & reservasi aktual milik Mitra login
        if ($mitra->id > 0) {
            $orders = Order::query()
                ->with(['items.product', 'invoice'])
                ->where('user_id', $mitra->id)
                ->where('segment', 'b2b')
                ->latest('updated_at')
                ->limit(12)
                ->get();

            foreach ($orders as $order) {
                $productName = $order->items->first()?->product?->name ?? 'Produk / Layanan Riset B2B';
                $isLab = $order->order_type === 'lab_reservation';
                $detailUrl = $isLab
                    ? route('b2b.reservasi.detail', $order->id)
                    : route('b2b.pesanan.detail', $order->id);
                $invoiceUrl = $isLab
                    ? route('b2b.reservasi.detail', [$order->id, 'modal' => 'invoice'])
                    : route('b2b.pesanan.detail', [$order->id, 'modal' => 'invoice']);
                $notifId = 'ord-' . $order->id . '-' . $order->status;
                $ts = $order->updated_at ?? $order->created_at ?? now();

                if ($order->status === 'menunggu_pembayaran') {
                    $invNo = $order->invoice?->invoice_number ?? $order->order_code;
                    $items[] = [
                        'id' => $notifId,
                        'title' => $isLab ? 'Invoice Reservasi Lab Terbit' : 'Pesanan Divalidasi — Invoice Resmi Terbit',
                        'body' => $isLab
                            ? "Invoice {$invNo} untuk reservasi {$productName} (#{$order->order_code}) telah diterbitkan. Selesaikan pelunasan 100% melalui Virtual Account Mandiri Kas BLU untuk mengunci jadwal sesi."
                            : "Pengajuan {$productName} (#{$order->order_code}) telah divalidasi Admin RTPU. Invoice {$invNo} siap dilunasi 100% melalui Virtual Account Mandiri Kas BLU.",
                        'category_label' => $isLab ? 'Reservasi Lab' : 'Status Pesanan',
                        'category_tone' => $isLab ? 'sky' : 'teal',
                        'icon' => $isLab ? 'invoice' : 'order',
                        'time_label' => $ts->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
                        'sort_ts' => $ts->timestamp,
                        'is_read' => in_array($notifId, $readIds, true),
                        'is_system' => false,
                        'system_sub' => null,
                        'primary_cta' => [
                            'label' => 'Bayar Sekarang',
                            'url' => $invoiceUrl,
                            'modal' => null,
                        ],
                    ];
                } elseif ($order->status === 'menunggu_verifikasi') {
                    $items[] = [
                        'id' => $notifId,
                        'title' => $isLab ? 'Pengajuan Reservasi Lab Sedang Diverifikasi' : 'Pengajuan Pesanan Masuk Antrean RTPU',
                        'body' => "Permohonan {$productName} (#{$order->order_code}) telah diterima sistem UPA-RTPU PNJ dan sedang ditinjau kelayakan teknis serta ketersediaannya.",
                        'category_label' => $isLab ? 'Reservasi Lab' : 'Status Pesanan',
                        'category_tone' => 'amber',
                        'icon' => $isLab ? 'lab' : 'order',
                        'time_label' => $ts->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
                        'sort_ts' => $ts->timestamp,
                        'is_read' => in_array($notifId, $readIds, true),
                        'is_system' => false,
                        'system_sub' => null,
                        'primary_cta' => [
                            'label' => $isLab ? 'Pantau Verifikasi Lab' : 'Lihat Detail Pesanan',
                            'url' => $detailUrl,
                            'modal' => null,
                        ],
                    ];
                } elseif (in_array($order->status, ['diproses', 'siap_diambil'], true)) {
                    $items[] = [
                        'id' => $notifId,
                        'title' => $isLab ? 'Jadwal Lab Terkunci & QR Gate Pass Aktif' : 'Pesanan Dalam Tahap Produksi / Penyiapan',
                        'body' => $isLab
                            ? "Pelunasan reservasi {$productName} (#{$order->order_code}) terverifikasi. QR Gate Pass akses laboratorium telah aktif dan dapat diunduh sebagai file PNG."
                            : "Pembayaran pesanan {$productName} (#{$order->order_code}) telah lunas 100%. Unit pelaksana PNJ sedang menyiapkan pesanan sesuai jadwal.",
                        'category_label' => $isLab ? 'Reservasi Lab' : 'Status Pesanan',
                        'category_tone' => 'teal',
                        'icon' => $isLab ? 'qr' : 'order',
                        'time_label' => $ts->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
                        'sort_ts' => $ts->timestamp,
                        'is_read' => in_array($notifId, $readIds, true),
                        'is_system' => false,
                        'system_sub' => null,
                        'primary_cta' => [
                            'label' => $isLab ? 'Buka QR Gate Pass' : 'Lacak Progres Pesanan',
                            'url' => $isLab ? route('b2b.reservasi.detail', [$order->id, 'modal' => 'qr']) : $detailUrl,
                            'modal' => null,
                        ],
                    ];
                } elseif ($order->status === 'selesai') {
                    $items[] = [
                        'id' => $notifId,
                        'title' => $isLab ? 'Sesi Lab Selesai & Dokumen BAST Terbit' : 'Pesanan Selesai & BAST Tersedia',
                        'body' => "Transaksi {$productName} (#{$order->order_code}) telah selesai dilaksanakan. Berita Acara Serah Terima (BAST) resmi BLU PNJ siap ditinjau dan dicetak.",
                        'category_label' => $isLab ? 'Reservasi Lab' : 'Status Pesanan',
                        'category_tone' => 'emerald',
                        'icon' => 'bast',
                        'time_label' => $ts->locale('id')->translatedFormat('d M Y, H:i') . ' WIB',
                        'sort_ts' => $ts->timestamp,
                        'is_read' => true, // Riwayat selesai default sudah dibaca
                        'is_system' => false,
                        'system_sub' => null,
                        'primary_cta' => [
                            'label' => 'Pratinjau Dokumen BAST',
                            'url' => $isLab ? route('b2b.reservasi.detail', [$order->id, 'modal' => 'bast']) : $detailUrl,
                            'modal' => null,
                        ],
                    ];
                }
            }
        }

        // 3. Notifikasi Kepatuhan & Pajak Mitra
        $kycId = 'compliance-npwp-2026';
        $items[] = [
            'id' => $kycId,
            'title' => $mitra->kyc_status === 'approved'
                ? 'Verifikasi NPWP 16 Digit & Profil Pajak Aktif'
                : 'Lengkapi Verifikasi Berkas Legalitas (KYC & NPWP)',
            'body' => $mitra->kyc_status === 'approved'
                ? 'Data NPWP perusahaan Anda (' . ($mitra->npwp ?: 'terdaftar') . ') telah aktif pada sistem billing BLU PNJ untuk penerbitan Faktur Pajak PPN 11%, PPh 23, dan e-Meterai otomatis.'
                : 'Akun mitra Anda masih memerlukan validasi berkas NPWP/NIB oleh Admin UPA-RTPU agar seluruh transaksi komersial B2B berjalan lancar.',
            'category_label' => 'Kepatuhan & Pajak',
            'category_tone' => 'amber',
            'icon' => 'compliance',
            'time_label' => 'Kemarin, 14:00 WIB',
            'sort_ts' => now()->subDay()->setTime(14, 0)->timestamp,
            'is_read' => in_array($kycId, $readIds, true) || $mitra->kyc_status === 'approved',
            'is_system' => false,
            'system_sub' => null,
            'primary_cta' => [
                'label' => 'Tinjau Profil & Pajak',
                'url' => route('b2b.profil', ['tab' => 'pajak']),
                'modal' => null,
            ],
        ];

        // 4. Notifikasi Kategori SISTEM (4 Sub-Filter: keamanan, pemeliharaan, kebijakan, pembaruan)
        $systemItems = [
            [
                'id' => 'sys-sec-login',
                'title' => 'Aktivitas Login Portal Mitra Terdeteksi',
                'body' => 'Sesi login terotorisasi terdeteksi untuk akun ' . $mitra->email . ' pada Portal Mitra B2B PNJ Prime. Jika Anda tidak mengenali sesi ini, segera perbarui kata sandi pada menu Keamanan Akun.',
                'category_label' => 'Keamanan Akun',
                'category_tone' => 'sky',
                'icon' => 'security',
                'time_label' => '15 menit yang lalu',
                'sort_ts' => now()->subMinutes(15)->timestamp,
                'default_unread' => true,
                'system_sub' => 'keamanan',
                'primary_cta' => [
                    'label' => 'Tinjau Keamanan Akun',
                    'url' => route('b2b.profil', ['tab' => 'keamanan']),
                    'modal' => null,
                ],
            ],
            [
                'id' => 'sys-sec-tls',
                'title' => 'Standar Enkripsi Dokumen Faktur & BAST Diperkuat',
                'body' => 'Seluruh dokumen elektronik (Invoice BLU, QR Gate Pass, dan BAST) kini menggunakan penandaan kode validasi unik untuk mempermudah audit pengadaan perusahaan.',
                'category_label' => 'Keamanan Akun',
                'category_tone' => 'sky',
                'icon' => 'security',
                'time_label' => '3 hari yang lalu',
                'sort_ts' => now()->subDays(3)->timestamp,
                'default_unread' => false,
                'system_sub' => 'keamanan',
                'primary_cta' => [
                    'label' => 'Kelola Profil Legal',
                    'url' => route('b2b.profil'),
                    'modal' => null,
                ],
            ],
            [
                'id' => 'sys-maint-sim',
                'title' => 'Jadwal Pemeliharaan Berkala Server SIM-PNJ',
                'body' => 'Portal layanan reservasi laboratorium dan sinkronisasi Virtual Account Bank Mandiri Kas BLU akan menjalani pemeliharaan rutin pada Minggu pukul 01:00 - 04:00 WIB. Transaksi di luar jendela waktu tersebut berjalan normal.',
                'category_label' => 'Pemeliharaan Sistem',
                'category_tone' => 'amber',
                'icon' => 'maintenance',
                'time_label' => 'Kemarin, 19:00 WIB',
                'sort_ts' => now()->subDay()->setTime(19, 0)->timestamp,
                'default_unread' => false,
                'system_sub' => 'pemeliharaan',
                'primary_cta' => [
                    'label' => 'Lihat Informasi Layanan',
                    'url' => route('b2b.bantuan.index'),
                    'modal' => 'maintenance',
                ],
            ],
            [
                'id' => 'sys-policy-blu',
                'title' => 'Pembaruan Pedoman Layanan & Perpajakan BLU 2026/2027',
                'body' => 'Politeknik Negeri Jakarta menetapkan skema pelunasan penuh 100% melalui VA Mandiri Kas BLU dengan rincian otomatis DPP, PPN 11%, PPh Pasal 23 (2% jasa/lab), dan e-Meterai Rp 10.000 pada setiap invoice resmi.',
                'category_label' => 'Kebijakan & Legal',
                'category_tone' => 'teal',
                'icon' => 'policy',
                'time_label' => '2 hari yang lalu',
                'sort_ts' => now()->subDays(2)->timestamp,
                'default_unread' => false,
                'system_sub' => 'kebijakan',
                'primary_cta' => [
                    'label' => 'Baca Ringkasan Kebijakan',
                    'url' => route('b2b.bantuan.index'),
                    'modal' => 'policy',
                ],
            ],
            [
                'id' => 'sys-update-lab',
                'title' => 'Pembaruan Layanan: QR Gate Pass PNG & Negosiasi Ongkir Manual',
                'body' => 'Kini Mitra B2B dapat mengunduh QR Gate Pass laboratorium dalam format PNG beresolusi tinggi serta mengajukan negosiasi Kargo Rekanan atau Ambil Mandiri (Rp 0) langsung melalui Inbox sinkron Admin RTPU.',
                'category_label' => 'Pembaruan Layanan',
                'category_tone' => 'emerald',
                'icon' => 'update',
                'time_label' => '4 hari yang lalu',
                'sort_ts' => now()->subDays(4)->timestamp,
                'default_unread' => false,
                'system_sub' => 'pembaruan',
                'primary_cta' => [
                    'label' => 'Buka Sewa Fasilitas Lab',
                    'url' => route('b2b.reservasi.index'),
                    'modal' => null,
                ],
            ],
        ];

        foreach ($systemItems as $sys) {
            $isRead = ! $sys['default_unread'] || in_array($sys['id'], $readIds, true);
            $items[] = [
                'id' => $sys['id'],
                'title' => $sys['title'],
                'body' => $sys['body'],
                'category_label' => $sys['category_label'],
                'category_tone' => $sys['category_tone'],
                'icon' => $sys['icon'],
                'time_label' => $sys['time_label'],
                'sort_ts' => $sys['sort_ts'],
                'is_read' => $isRead,
                'is_system' => true,
                'system_sub' => $sys['system_sub'],
                'primary_cta' => $sys['primary_cta'],
            ];
        }

        // Urutkan: belum dibaca paling atas lalu terbaru
        usort($items, function (array $a, array $b) {
            if ($a['is_read'] !== $b['is_read']) {
                return $a['is_read'] ? 1 : -1;
            }

            return $b['sort_ts'] <=> $a['sort_ts'];
        });

        return $items;
    }

    protected function rtpuThreadsFilePath(): string
    {
        return storage_path('app/private/rtpu_b2b_threads_v2.json');
    }

    protected function rtpuThreadsLockPath(): string
    {
        return storage_path('app/private/rtpu_b2b_threads_v2.lock');
    }

    protected function rtpuDeletedThreadsFilePath(): string
    {
        return storage_path('app/private/rtpu_b2b_deleted_threads_v2.json');
    }

    protected function rtpuNegoLogsFilePath(): string
    {
        return storage_path('app/private/rtpu_b2b_nego_logs_v2.json');
    }

    protected function readSharedJsonFile(string $path): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            return null;
        }

        return $decoded;
    }

    protected function writeSharedJsonFile(string $path, array $data): void
    {
        $directory = dirname($path);
        if (! is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded !== false) {
            @file_put_contents($path, $encoded, LOCK_EX);
        }
    }

    /**
     * Kunci eksklusif (LOCK_EX) untuk siklus baca-deduplikasi-tulis pada file JSON thread bersama.
     */
    protected function withRtpuThreadsLock(callable $callback): mixed
    {
        $lockPath = $this->rtpuThreadsLockPath();
        $directory = dirname($lockPath);
        if (! is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $handle = @fopen($lockPath, 'c+');
        if (! $handle) {
            return $callback();
        }

        try {
            @flock($handle, LOCK_EX);

            return $callback();
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }

    protected function getDeletedThreadIds(): array
    {
        $deleted = $this->readSharedJsonFile($this->rtpuDeletedThreadsFilePath());

        return is_array($deleted) ? array_values(array_filter($deleted, 'is_string')) : [];
    }

    /**
     * Deduplikasi 5 detik + idempotency `client_msg_id` pada pesan dalam thread.
     */
    protected function isDuplicateThreadMessage(
        array $thread,
        string $type,
        string $sender,
        string $body,
        ?string $clientMsgId
    ): bool {
        $messages = $thread['messages'] ?? [];
        if (! is_array($messages) || empty($messages)) {
            return false;
        }

        $cleanClientId = trim((string) ($clientMsgId ?? ''));
        if ($cleanClientId !== '') {
            foreach ($messages as $m) {
                if (isset($m['client_msg_id']) && (string) $m['client_msg_id'] === $cleanClientId) {
                    return true;
                }
            }
        }

        $last = end($messages);
        if (! is_array($last)) {
            return false;
        }

        $sentAt = isset($last['sent_at']) ? (int) $last['sent_at'] : 0;
        $withinWindow = $sentAt > 0 && (time() - $sentAt) >= 0 && (time() - $sentAt) <= 5;
        if (! $withinWindow) {
            return false;
        }

        return ($last['type'] ?? '') === $type
            && ($last['sender'] ?? '') === $sender
            && trim((string) ($last['body'] ?? '')) === trim($body);
    }

    /**
     * Deduplikasi 5 detik + idempotency `client_msg_id` untuk pembuatan thread diskusi baru.
     */
    protected function findDuplicateCreatedThread(
        array $allThreads,
        string $companyName,
        string $subject,
        string $body,
        ?string $clientMsgId
    ): ?string {
        $cleanClientId = trim((string) ($clientMsgId ?? ''));
        $nowTs = time();

        foreach ($allThreads as $tid => $t) {
            if ($cleanClientId !== '') {
                if (($t['created_client_msg_id'] ?? '') === $cleanClientId) {
                    return (string) $tid;
                }
                foreach ($t['messages'] ?? [] as $m) {
                    if (isset($m['client_msg_id']) && (string) $m['client_msg_id'] === $cleanClientId) {
                        return (string) $tid;
                    }
                }
            }

            $createdAtTs = isset($t['created_at_ts']) ? (int) $t['created_at_ts'] : 0;
            $firstMsg = $t['messages'][0] ?? null;
            $firstSentAt = is_array($firstMsg) && isset($firstMsg['sent_at']) ? (int) $firstMsg['sent_at'] : $createdAtTs;

            if ($firstSentAt > 0 && ($nowTs - $firstSentAt) >= 0 && ($nowTs - $firstSentAt) <= 5) {
                if (
                    Str::lower(trim((string) ($t['company'] ?? ''))) === Str::lower(trim($companyName))
                    && trim((string) ($t['product_summary'] ?? '')) === trim($subject)
                    && trim((string) ($firstMsg['body'] ?? '')) === trim($body)
                ) {
                    return (string) $tid;
                }
            }
        }

        return null;
    }

    protected function saveSyncedRtpuThreads(array $threads): void
    {
        $this->writeSharedJsonFile($this->rtpuThreadsFilePath(), $threads);
    }

    protected function defaultSyncedRtpuThreads(): array
    {
        return [
            'pt-itn' => [
                'id' => 'pt-itn',
                'initials' => 'ITN',
                'company' => 'PT Inovasi Teknologi Nusantara',
                'pic' => 'Budi Santoso',
                'phone' => '0812-9876-5432',
                'order_code' => '#ORD-B2B-2026-092',
                'status' => 'nego_ongkir',
                'product_summary' => 'Modul IoT Smart Monitoring (10 Unit)',
                'weight_kg' => 85,
                'destination' => 'GIIC Delta Silicon, Cikarang',
                'original_shipping' => 1250000,
                'original_expedition' => 'Tarif Ekspedisi Otomatis',
                'adjusted_shipping' => 450000,
                'selected_expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                'last_message' => 'Admin RTPU menerbitkan penyesuaian ongkir Kargo Rekanan sebesar Rp 450.000.',
                'time_label' => 'Baru saja',
                'date_label' => 'Hari ini, ' . now()->locale('id')->translatedFormat('d F Y'),
                'messages' => [
                    [
                        'type' => 'mitra',
                        'sender' => 'Budi Santoso (PT Inovasi Teknologi Nusantara)',
                        'time' => '10:42 WIB',
                        'body' => 'Selamat siang Admin RTPU, kami ingin memesan 10 unit Modul IoT Smart Monitoring untuk dikirim ke kawasan industri Cikarang. Di sistem ongkir ekspedisi otomatis terhitung cukup besar, apakah bisa diajukan penyesuaian tarif menggunakan kargo rekanan pihak ketiga?',
                    ],
                    [
                        'type' => 'admin',
                        'sender' => 'Admin RTPU (Hendra Kusuma)',
                        'time' => '10:45 WIB',
                        'body' => 'Selamat siang Pak Budi. Setelah kami cek berat total 85 kg dan rute Cikarang, kami bisa bantu alihkan ke Kargo Rekanan / Ekspedisi Pihak Ketiga (Indah Cargo) dengan tarif khusus Rp 450.000. Kami terbitkan nota penyesuaian ongkirnya sekarang ya Pak.',
                    ],
                    [
                        'type' => 'shipping_adjustment',
                        'ref_code' => '#INV-ADJ-ONGKIR-2026-092',
                        'status_badge' => 'Menunggu Checkout Mitra',
                        'new_cost' => 450000,
                        'savings' => 800000,
                        'expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                        'note' => 'Indah Cargo — termasuk packing kayu standar laboratorium & asuransi pengiriman.',
                        'time' => '10:46 WIB',
                    ],
                ],
            ],
            'pt-wika' => [
                'id' => 'pt-wika',
                'initials' => 'WKB',
                'company' => 'PT Wijaya Karya Beton Tbk',
                'pic' => 'Pratama Putra',
                'phone' => '0813-4411-9020',
                'order_code' => '#ORD-B2B-2026-089',
                'status' => 'tarif_disesuaikan',
                'product_summary' => 'Jasa Uji Kuat Tekan & Karakterisasi Beton (15 Sampel)',
                'weight_kg' => 140,
                'destination' => 'Kawasan Industri KIIC, Karawang',
                'original_shipping' => 1600000,
                'original_expedition' => 'JNE Trucking Standard',
                'adjusted_shipping' => 650000,
                'selected_expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                'last_message' => 'Pratama: "Terima kasih, invoice revisi ongkir sudah kami terima dan segera diproses."',
                'time_label' => '1 jam lalu',
                'date_label' => 'Hari ini, 28 Oktober 2026',
                'messages' => [
                    [
                        'type' => 'mitra',
                        'sender' => 'Pratama Putra (PT Wijaya Karya Beton Tbk)',
                        'time' => '09:15 WIB',
                        'body' => 'Halo Admin RTPU, untuk pengembalian 15 spesimen uji beton ke pabrik Karawang apakah bisa memakai kargo rekanan pihak ketiga agar biaya kargo lebih efisien?',
                    ],
                    [
                        'type' => 'admin',
                        'sender' => 'Admin RTPU (Hendra Kusuma)',
                        'time' => '09:28 WIB',
                        'body' => 'Bisa Pak Pratama, kami jadwalkan pengiriman via Dakotacargo rekanan PNJ besok pagi dengan tarif Rp 650.000 sudah termasuk bongkar muat dan packing aman.',
                    ],
                    [
                        'type' => 'shipping_adjustment',
                        'ref_code' => '#INV-ADJ-ONGKIR-2026-089',
                        'status_badge' => 'Disepakati Mitra',
                        'new_cost' => 650000,
                        'savings' => 950000,
                        'expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                        'note' => 'Dakotacargo Kargo Darat — pengantaran disertai BAST resmi BLU PNJ.',
                        'time' => '09:30 WIB',
                    ],
                    [
                        'type' => 'mitra',
                        'sender' => 'Pratama Putra (PT Wijaya Karya Beton Tbk)',
                        'time' => '09:41 WIB',
                        'body' => 'Terima kasih, invoice revisi ongkir sudah kami terima dan segera kami lunasi 100% via VA Mandiri BLU.',
                    ],
                ],
            ],
            'pt-dharma' => [
                'id' => 'pt-dharma',
                'initials' => 'DPT',
                'company' => 'PT Dharma Polimetal Tbk',
                'pic' => 'Sutrisno',
                'phone' => '0811-8890-3321',
                'order_code' => '#ORD-B2B-2026-095',
                'status' => 'nego_ongkir',
                'product_summary' => 'Fabrikasi Komponen Presisi CNC 5-Axis (20 Unit)',
                'weight_kg' => 110,
                'destination' => 'Kawasan Industri Jababeka, Cikarang Barat',
                'original_shipping' => 1450000,
                'original_expedition' => 'JNE Trucking Standard',
                'adjusted_shipping' => null,
                'selected_expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                'last_message' => 'Sutrisno: "Halo admin, untuk pengiriman 20 komponen CNC apakah bisa nego ongkir?"',
                'time_label' => '2 jam lalu',
                'date_label' => 'Hari ini, 28 Oktober 2026',
                'messages' => [
                    [
                        'type' => 'mitra',
                        'sender' => 'Sutrisno (PT Dharma Polimetal Tbk)',
                        'time' => '08:20 WIB',
                        'body' => 'Halo admin, untuk pengiriman 20 komponen presisi CNC 5-Axis ke Cikarang Barat berat total sekitar 110 kg. Ongkir sistem Rp 1.450.000, apakah bisa dinegosiasikan menggunakan ekspedisi pihak ketiga atau kami ambil mandiri di Gedung RTPU PNJ Depok?',
                    ],
                ],
            ],
            'pt-astra' => [
                'id' => 'pt-astra',
                'initials' => 'AOP',
                'company' => 'PT Astra Otoparts Divisi R&D',
                'pic' => 'Rian Hidayat',
                'phone' => '0812-7700-4521',
                'order_code' => '#ORD-B2B-2026-081',
                'status' => 'terkirim',
                'product_summary' => 'Paket Cetak Katalog Teknis & Suvenir Promosi TGP (250 Set)',
                'weight_kg' => 28,
                'destination' => 'Ambil Mandiri — Gedung RTPU PNJ Depok',
                'original_shipping' => 450000,
                'original_expedition' => 'JNE Trucking Standard',
                'adjusted_shipping' => 0,
                'selected_expedition' => 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)',
                'last_message' => 'Rian: "Paket cetak & suvenir telah kami ambil langsung di Gedung RTPU dengan aman."',
                'time_label' => 'Kemarin',
                'date_label' => 'Kemarin, 27 Oktober 2026',
                'messages' => [
                    [
                        'type' => 'mitra',
                        'sender' => 'Rian Hidayat (PT Astra Otoparts Divisi R&D)',
                        'time' => '14:10 WIB',
                        'body' => 'Selamat siang Admin RTPU, paket cetak katalog teknis & suvenir Jurusan TGP telah kami ambil langsung di Gedung RTPU PNJ Depok dengan kondisi lengkap dan aman. Terima kasih atas opsi ambil mandiri Rp 0-nya.',
                    ],
                    [
                        'type' => 'shipping_adjustment',
                        'ref_code' => '#INV-ADJ-ONGKIR-2026-081',
                        'status_badge' => 'Selesai Diambil',
                        'new_cost' => 0,
                        'savings' => 450000,
                        'expedition' => 'Ambil Mandiri — Gedung RTPU PNJ Depok',
                        'note' => 'Tarif Rp 0 — Pengambilan langsung oleh kurir internal mitra di loket Gedung RTPU PNJ Depok.',
                        'time' => '14:12 WIB',
                    ],
                    [
                        'type' => 'admin',
                        'sender' => 'Admin RTPU (Hendra Kusuma)',
                        'time' => '14:25 WIB',
                        'body' => 'Sama-sama Pak Rian. BAST digital dan faktur pajak telah terarsip pada sistem BLU PNJ Prime.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Inisialisasi & sinkronisasi thread Pusat Pesan dua arah dengan AdminRTPUController (`storage/app/private/rtpu_b2b_threads_v2.json`).
     */
    protected function loadSyncedRtpuThreads(PortalUser $mitra): array
    {
        $threads = $this->readSharedJsonFile($this->rtpuThreadsFilePath());
        $dirty = false;

        if ($threads === null) {
            $threads = $this->defaultSyncedRtpuThreads();
            $dirty = true;
        }

        $deletedThreadIds = $this->getDeletedThreadIds();

        // Pastikan seluruh pesanan nyata milik Mitra login juga memiliki thread sinkron di `rtpu_b2b_threads_v2.json`
        $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
        $picName = $mitra->name ?: 'Budi Santoso';
        $initials = collect(preg_split('/\s+/', trim($companyName)))
            ->filter(fn ($w) => ! in_array(strtoupper($w), ['PT', 'CV', 'UD', 'TBK']))
            ->take(3)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'MTR';

        if ($mitra->id > 0) {
            $mitraOrders = Order::query()
                ->with(['items.product.unit', 'invoice'])
                ->where('user_id', $mitra->id)
                ->where('segment', 'b2b')
                ->latest('created_at')
                ->limit(8)
                ->get();

            foreach ($mitraOrders as $ord) {
                $tid = 'ord-' . $ord->id;
                if (in_array($tid, $deletedThreadIds, true)) {
                    continue;
                }
                if (isset($threads[$tid])) {
                    if (($threads[$tid]['order_id'] ?? null) !== $ord->id || ($threads[$tid]['order_type'] ?? null) !== $ord->order_type) {
                        $threads[$tid]['order_id'] = $ord->id;
                        $threads[$tid]['order_type'] = $ord->order_type;
                        $dirty = true;
                    }
                    continue;
                }

                $firstItem = $ord->items->first();
                $product = $firstItem?->product;
                $qty = max(1, (int) $ord->items->sum('quantity'));
                $isLab = $ord->order_type === 'lab_reservation';
                $meta = $this->parseOrderMetadata($ord->notes);
                $shipCost = (float) ($ord->shipping_cost ?? 0);

                $defaultBody = $isLab
                    ? 'Halo Admin RTPU, kami mengajukan koordinasi jadwal dan persiapan instrumen untuk reservasi ' . ($product?->name ?? 'Fasilitas Lab PNJ') . ' (' . ($ord->booking_slot ?: 'Sesi Terjadwal') . ').'
                    : 'Halo Admin RTPU, kami ingin berkoordinasi mengenai spesifikasi teknis dan opsi pengiriman (Kargo Rekanan / Ambil Mandiri Rp 0) untuk pesanan ' . ($product?->name ?? 'Produk Riset B2B') . ' (' . $qty . ' unit).';

                $adminReply = $isLab
                    ? 'Terima kasih Bapak/Ibu ' . $picName . '. Tim UPA-RTPU dan teknisi ' . ($product?->unit?->name ?? 'Laboratorium PNJ') . ' telah menerima detail jadwal Anda. Silakan sampaikan kebutuhan khusus instrumen atau berkas teknis melalui ruang diskusi ini.'
                    : 'Terima kasih Bapak/Ibu ' . $picName . '. Pesanan #' . $ord->order_code . ' tercatat di sistem UPA-RTPU PNJ. Silakan ajukan preferensi Kargo Rekanan (tarif manual) atau Ambil Mandiri di Gedung RTPU PNJ Depok (Rp 0) bila diperlukan.';

                $threads[$tid] = [
                    'id' => $tid,
                    'order_id' => $ord->id,
                    'order_type' => $ord->order_type,
                    'initials' => $initials,
                    'company' => $companyName,
                    'pic' => $picName,
                    'phone' => $mitra->phone ?: '0812-9876-5432',
                    'order_code' => '#' . $ord->order_code,
                    'status' => $meta['shipping_mode'] === 'manual' ? 'nego_ongkir' : ($ord->status === 'selesai' ? 'terkirim' : 'tarif_disesuaikan'),
                    'product_summary' => ($product?->name ?? 'Pesanan B2B PNJ') . ' (' . $qty . ' ' . ($isLab ? 'Sesi' : 'Unit') . ')',
                    'weight_kg' => $isLab ? 0 : max(10, $qty * 8),
                    'destination' => $isLab
                        ? ($meta['lab_location'] ?: 'Kampus Politeknik Negeri Jakarta, Depok')
                        : ($mitra->address ?: 'Alamat Perusahaan Mitra'),
                    'original_shipping' => $isLab ? 0 : ($shipCost > 0 ? $shipCost : 450000),
                    'original_expedition' => $isLab ? 'Penggunaan Fasilitas On-Site PNJ' : 'Tarif Ekspedisi Otomatis',
                    'adjusted_shipping' => $isLab ? 0 : ($shipCost > 0 ? $shipCost : null),
                    'selected_expedition' => $isLab
                        ? 'Penggunaan Fasilitas Lab PNJ'
                        : ($shipCost == 0.0
                            ? 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)'
                            : 'Kargo Rekanan / Ekspedisi Pihak Ketiga'),
                    'last_message' => 'Admin RTPU: "' . Str::limit($adminReply, 65) . '"',
                    'time_label' => $ord->updated_at ? $ord->updated_at->locale('id')->diffForHumans() : 'Hari ini',
                    'date_label' => ($ord->created_at ?? now())->locale('id')->translatedFormat('d F Y'),
                    'messages' => [
                        [
                            'type' => 'mitra',
                            'sender' => $picName . ' (' . $companyName . ')',
                            'time' => ($ord->created_at ?? now())->format('H:i') . ' WIB',
                            'body' => $defaultBody,
                        ],
                        [
                            'type' => 'admin',
                            'sender' => 'Admin RTPU (Tim Layanan B2B PNJ)',
                            'time' => ($ord->created_at ?? now())->addMinutes(12)->format('H:i') . ' WIB',
                            'body' => $adminReply,
                        ],
                    ],
                ];
                $dirty = true;
            }
        }

        if ($dirty || ! is_file($this->rtpuThreadsFilePath())) {
            $this->saveSyncedRtpuThreads($threads);
        }

        return $threads;
    }

    /**
     * Filter thread dari pool sinkron RTPU khusus milik perusahaan Mitra yang sedang login.
     */
    protected function filterMitraOwnedThreads(array $allThreads, PortalUser $mitra): array
    {
        $companyLower = Str::lower(trim((string) ($mitra->company_name ?: 'PT Inovasi Teknologi Nusantara')));
        $ownedOrderIds = $mitra->id > 0
            ? Order::query()->where('user_id', $mitra->id)->where('segment', 'b2b')->pluck('id')->all()
            : [];

        $result = [];
        foreach ($allThreads as $tid => $t) {
            $tCompany = Str::lower(trim((string) ($t['company'] ?? '')));
            $tOrderId = isset($t['order_id']) ? (int) $t['order_id'] : null;

            $isOwner = ($tOrderId !== null && in_array($tOrderId, $ownedOrderIds, true))
                || ($tCompany !== '' && $tCompany === $companyLower)
                || str_starts_with((string) $tid, 'mitra-' . ($mitra->id ?: 'demo') . '-');

            if (! $isOwner) {
                continue;
            }

            // Sanitasi label tampilan ekspedisi bawaan RTPU agar 100% sesuai aturan branding Mitra B2B
            if (isset($t['original_expedition']) && ! in_array((string) $t['original_expedition'], [
                'Penggunaan Fasilitas Lab PNJ',
                'Simulasi Tarif Kurir Standar / Pengiriman Reguler',
                'Ambil Mandiri di Gedung RTPU PNJ Depok (Rp 0)',
                'Kargo Rekanan / Ekspedisi Pihak Ketiga',
            ], true)) {
                $t['original_expedition'] = 'Simulasi Tarif Kurir Standar / Pengiriman Reguler';
            }

            // Tentukan kategori tab tampilan Mitra & status Selesai
            $orderType = $t['order_type'] ?? null;
            $isResolved = ($t['status'] ?? '') === 'selesai';
            $t['is_resolved'] = $isResolved;

            if ($orderType === 'lab_reservation') {
                $t['mitra_category'] = 'lab';
                $t['mitra_category_label'] = 'Reservasi Lab';
            } elseif (($t['status'] ?? '') === 'nego_ongkir' || ($t['source'] ?? '') === 'checkout_ready_stock') {
                $t['mitra_category'] = 'nego_ongkir';
                $t['mitra_category_label'] = 'Nego Ongkir';
            } else {
                $t['mitra_category'] = 'pesanan';
                $t['mitra_category_label'] = 'Pre-Order & Produk';
            }

            if ($tOrderId !== null && in_array($tOrderId, $ownedOrderIds, true)) {
                $t['detail_url'] = $orderType === 'lab_reservation'
                    ? route('b2b.reservasi.detail', $tOrderId)
                    : route('b2b.pesanan.detail', $tOrderId);
                $t['detail_label'] = $orderType === 'lab_reservation' ? 'Lacak & QR Pass' : 'Detail Pesanan';
            } elseif (! empty($t['product_id']) && ($t['source'] ?? '') === 'checkout_ready_stock') {
                $t['detail_url'] = route('b2b.checkout.ready-stock', (int) $t['product_id']);
                $t['detail_label'] = 'Kembali ke Checkout';
            } else {
                $t['detail_url'] = route('b2b.pesanan.index');
                $t['detail_label'] = 'Lihat Daftar Pesanan';
            }

            $result[$tid] = $t;
        }

        return $result;
    }

    /**
     * Cari thread negosiasi ongkir Checkout Ready Stock terbaru milik Mitra untuk produk tertentu.
     */
    protected function findCheckoutShippingNegotiation(PortalUser $mitra, int $productId): ?array
    {
        $allThreads = $this->readSharedJsonFile($this->rtpuThreadsFilePath());
        if (! is_array($allThreads) || empty($allThreads)) {
            return null;
        }

        $companyLower = Str::lower(trim((string) ($mitra->company_name ?: 'PT Inovasi Teknologi Nusantara')));
        $mitraPrefix = 'nego-rs-p' . $productId . '-u' . ($mitra->id ?: 'demo');

        foreach ($allThreads as $tid => $t) {
            $tProductId = isset($t['product_id']) ? (int) $t['product_id'] : 0;
            if ($tProductId !== $productId) {
                continue;
            }

            $tCompany = Str::lower(trim((string) ($t['company'] ?? '')));
            $isOwner = ($tCompany !== '' && $tCompany === $companyLower)
                || str_starts_with((string) $tid, $mitraPrefix);

            if (! $isOwner) {
                continue;
            }

            if (! empty($t['approval_status']) || ($t['source'] ?? '') === 'checkout_ready_stock') {
                return $t;
            }
        }

        return null;
    }

    /**
     * Format payload status negosiasi ongkir Checkout Ready Stock untuk tampilan Blade & endpoint JSON Cek Status ACC.
     */
    protected function formatCheckoutNegotiationPayload(?array $thread): ?array
    {
        if (! is_array($thread)) {
            return null;
        }

        $approvalStatus = (string) ($thread['approval_status'] ?? 'pending');
        if (! in_array($approvalStatus, ['pending', 'approved'], true)) {
            $approvalStatus = ($thread['adjusted_shipping'] ?? null) !== null ? 'approved' : 'pending';
        }

        $adjusted = isset($thread['adjusted_shipping']) && $thread['adjusted_shipping'] !== null
            ? (float) $thread['adjusted_shipping']
            : null;
        $selectedExp = (string) ($thread['selected_expedition'] ?? 'Kargo Rekanan / Ekspedisi Pihak Ketiga');
        $isSelfPickup = ($thread['approved_expedition_option'] ?? '') === 'ambil_mandiri'
            || str_contains(Str::lower($selectedExp), 'ambil mandiri')
            || ($approvalStatus === 'approved' && $adjusted !== null && $adjusted <= 0.0);

        $courierOption = $approvalStatus === 'approved'
            ? ($isSelfPickup ? 'ambil_mandiri' : 'kargo_rekanan')
            : (string) ($thread['proposed_courier_option'] ?? 'kargo_rekanan');

        $messages = array_slice($thread['messages'] ?? [], -6);

        return [
            'thread_id' => (string) ($thread['id'] ?? ''),
            'order_code' => (string) ($thread['order_code'] ?? ''),
            'approval_status' => $approvalStatus,
            'thread_status' => (string) ($thread['status'] ?? 'nego_ongkir'),
            'adjusted_shipping' => $adjusted,
            'proposed_shipping' => isset($thread['proposed_shipping']) && $thread['proposed_shipping'] !== null
                ? (float) $thread['proposed_shipping']
                : null,
            'proposed_courier_option' => (string) ($thread['proposed_courier_option'] ?? 'kargo_rekanan'),
            'proposed_notes' => (string) ($thread['proposed_notes'] ?? ''),
            'courier_option' => $courierOption,
            'expedition_label' => $isSelfPickup
                ? 'Ambil Mandiri — Gedung RTPU PNJ Depok (Rp 0)'
                : 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
            'ref_code' => (string) ($thread['approved_ref_code'] ?? ''),
            'approved_note' => (string) ($thread['approved_note'] ?? ''),
            'approved_at_label' => (string) ($thread['approved_at_label'] ?? ''),
            'inbox_url' => route('b2b.inbox.index', ['thread' => (string) ($thread['id'] ?? '')]),
            'messages' => $messages,
        ];
    }

    /**
     * Ajukan Penyesuaian Tarif Ongkir dari widget Checkout Ready Stock ke Admin RTPU (POST/AJAX -> rtpu_b2b_threads_v2.json).
     */
    public function submitShippingNegotiation(Request $request, string $product): JsonResponse
    {
        $mitra = $this->resolveMitraUser();
        $item = $this->resolvePublishedProduct($product, 'ready_stock');

        $validated = $request->validate([
            'courier_option' => ['required', Rule::in(['kargo_rekanan', 'ambil_mandiri'])],
            'proposed_cost' => ['nullable', 'numeric', 'min:0', 'max:50000000'],
            'proposed_courier' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:' . max(1, (int) $item->stock)],
            'destination' => ['nullable', 'string', 'max:500'],
            'client_msg_id' => ['nullable', 'string', 'max:120'],
        ], [
            'courier_option.required' => 'Pilih opsi penyesuaian tarif (Kargo Rekanan Manual atau Ambil Mandiri Rp 0).',
            'proposed_cost.numeric' => 'Usulan nominal ongkir harus berupa angka yang valid.',
        ]);

        $courierOption = $validated['courier_option'];
        $isSelfPickup = $courierOption === 'ambil_mandiri';
        if (! $isSelfPickup && ($validated['proposed_cost'] === null || $validated['proposed_cost'] === '')) {
            return response()->json([
                'message' => 'Masukkan usulan nominal ongkir Kargo Rekanan Manual terlebih dahulu.',
            ], 422);
        }

        $qty = max(1, (int) ($validated['quantity'] ?? 1));
        $autoRate = $qty >= 10 ? 450000.0 : ($qty >= 5 ? 350000.0 : 250000.0);
        $proposedCost = $isSelfPickup ? 0.0 : round((float) $validated['proposed_cost'], 2);
        $courierName = trim((string) ($validated['proposed_courier'] ?? ''));
        $notes = trim((string) ($validated['notes'] ?? ''));
        $destination = trim((string) ($validated['destination'] ?? '')) ?: ($mitra->address ?: 'Alamat Perusahaan Mitra');
        $clientMsgId = trim((string) ($validated['client_msg_id'] ?? ''));

        $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
        $picName = $mitra->name ?: 'Budi Santoso';
        $initials = collect(preg_split('/\s+/', trim($companyName)))
            ->filter(fn ($w) => ! in_array(strtoupper($w), ['PT', 'CV', 'UD', 'TBK']))
            ->take(3)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'MTR';

        $senderLabel = $picName . ' (' . $companyName . ')';
        $optionDesc = $isSelfPickup
            ? 'Ambil Mandiri di Gedung RTPU PNJ Depok (Rp 0)'
            : ('Kargo Rekanan Manual' . ($courierName !== '' ? ' — ' . $courierName : '') . ' (Usulan: Rp ' . number_format($proposedCost, 0, ',', '.') . ')');

        $messageBody = 'Pengajuan penyesuaian tarif ongkir Checkout Ready Stock untuk ' . $item->name . ' (' . $qty . ' Unit). '
            . 'Opsi diajukan: ' . $optionDesc . '.'
            . ($notes !== '' ? ' Catatan Mitra: ' . $notes : '');

        $threadPayload = $this->withRtpuThreadsLock(function () use (
            $mitra,
            $item,
            $qty,
            $autoRate,
            $courierOption,
            $isSelfPickup,
            $proposedCost,
            $notes,
            $destination,
            $clientMsgId,
            $companyName,
            $picName,
            $initials,
            $senderLabel,
            $messageBody
        ) {
            $allThreads = $this->loadSyncedRtpuThreads($mitra);
            $existing = $this->findCheckoutShippingNegotiation($mitra, (int) $item->id);
            $tid = $existing ? (string) $existing['id'] : ('nego-rs-p' . $item->id . '-u' . ($mitra->id ?: 'demo'));

            if (isset($allThreads[$tid]) && $this->isDuplicateThreadMessage($allThreads[$tid], 'mitra', $senderLabel, $messageBody, $clientMsgId)) {
                return $allThreads[$tid];
            }

            $newMessage = [
                'type' => 'mitra',
                'sender' => $senderLabel,
                'time' => now()->format('H:i') . ' WIB',
                'sent_at' => time(),
                'client_msg_id' => $clientMsgId !== '' ? $clientMsgId : (string) Str::uuid(),
                'body' => $messageBody,
            ];

            if (isset($allThreads[$tid])) {
                $allThreads[$tid]['messages'][] = $newMessage;
                $allThreads[$tid]['status'] = 'nego_ongkir';
                $allThreads[$tid]['approval_status'] = 'pending';
                $allThreads[$tid]['adjusted_shipping'] = null;
                $allThreads[$tid]['approved_ref_code'] = null;
                $allThreads[$tid]['approved_at'] = null;
                $allThreads[$tid]['approved_at_label'] = null;
                $allThreads[$tid]['approved_note'] = null;
                $allThreads[$tid]['proposed_courier_option'] = $courierOption;
                $allThreads[$tid]['proposed_shipping'] = $proposedCost;
                $allThreads[$tid]['proposed_notes'] = $notes;
                $allThreads[$tid]['product_id'] = (int) $item->id;
                $allThreads[$tid]['product_code'] = $item->code;
                $allThreads[$tid]['product_name'] = $item->name;
                $allThreads[$tid]['product_summary'] = $item->name . ' (' . $qty . ' Unit — Checkout Ready Stock)';
                $allThreads[$tid]['weight_kg'] = max(10, $qty * 8);
                $allThreads[$tid]['destination'] = $destination;
                $allThreads[$tid]['original_shipping'] = $autoRate;
                $allThreads[$tid]['selected_expedition'] = $isSelfPickup
                    ? 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)'
                    : 'Kargo Rekanan / Ekspedisi Pihak Ketiga';
                $allThreads[$tid]['last_message'] = $picName . ': "' . Str::limit($messageBody, 70) . '"';
                $allThreads[$tid]['time_label'] = 'Baru saja';
                unset($allThreads[$tid]['resolved_at'], $allThreads[$tid]['resolved_at_label'], $allThreads[$tid]['resolved_by']);

                $updatedThread = $allThreads[$tid];
                unset($allThreads[$tid]);
                $allThreads = [$tid => $updatedThread] + $allThreads;
            } else {
                $updatedThread = [
                    'id' => $tid,
                    'source' => 'checkout_ready_stock',
                    'product_id' => (int) $item->id,
                    'product_code' => $item->code,
                    'product_name' => $item->name,
                    'order_id' => null,
                    'order_type' => 'ready_stock',
                    'initials' => $initials,
                    'company' => $companyName,
                    'pic' => $picName,
                    'phone' => $mitra->phone ?: '0812-9876-5432',
                    'order_code' => '#NEGO-RS-' . $item->code,
                    'status' => 'nego_ongkir',
                    'approval_status' => 'pending',
                    'proposed_courier_option' => $courierOption,
                    'proposed_shipping' => $proposedCost,
                    'proposed_notes' => $notes,
                    'product_summary' => $item->name . ' (' . $qty . ' Unit — Checkout Ready Stock)',
                    'weight_kg' => max(10, $qty * 8),
                    'destination' => $destination,
                    'original_shipping' => $autoRate,
                    'original_expedition' => 'Simulasi Tarif Kurir Standar / Ekspedisi Rekanan',
                    'adjusted_shipping' => null,
                    'approved_ref_code' => null,
                    'approved_at' => null,
                    'approved_at_label' => null,
                    'approved_note' => null,
                    'selected_expedition' => $isSelfPickup
                        ? 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)'
                        : 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                    'last_message' => $picName . ': "' . Str::limit($messageBody, 70) . '"',
                    'time_label' => 'Baru saja',
                    'date_label' => 'Hari ini, ' . now()->locale('id')->translatedFormat('d F Y'),
                    'created_at_ts' => time(),
                    'created_client_msg_id' => $clientMsgId !== '' ? $clientMsgId : (string) Str::uuid(),
                    'messages' => [$newMessage],
                ];
                $allThreads = [$tid => $updatedThread] + $allThreads;
            }

            $this->saveSyncedRtpuThreads($allThreads);

            return $updatedThread;
        });

        return response()->json([
            'ok' => true,
            'message' => 'Pengajuan penyesuaian tarif telah dikirim ke Pusat Pesan Admin RTPU. Ongkir checkout akan diperbarui otomatis setelah disetujui (ACC) oleh Admin RTPU.',
            'negotiation' => $this->formatCheckoutNegotiationPayload($threadPayload),
        ]);
    }

    /**
     * Cek Status ACC Penyesuaian Tarif Ongkir Checkout Ready Stock dari Admin RTPU (GET/AJAX).
     */
    public function checkShippingNegotiationStatus(Request $request, string $product): JsonResponse
    {
        $mitra = $this->resolveMitraUser();
        $item = $this->resolvePublishedProduct($product, 'ready_stock');
        $thread = $this->findCheckoutShippingNegotiation($mitra, (int) $item->id);
        $negotiation = $this->formatCheckoutNegotiationPayload($thread);

        if ($negotiation === null) {
            return response()->json([
                'ok' => true,
                'found' => false,
                'approval_status' => 'none',
                'message' => 'Belum ada pengajuan penyesuaian ongkir untuk produk ini.',
                'negotiation' => null,
            ]);
        }

        $isApproved = ($negotiation['approval_status'] ?? '') === 'approved';

        return response()->json([
            'ok' => true,
            'found' => true,
            'approval_status' => $negotiation['approval_status'],
            'message' => $isApproved
                ? 'Admin RTPU telah menyetujui (ACC) tarif ongkir sebesar Rp ' . number_format((float) $negotiation['adjusted_shipping'], 0, ',', '.') . ' (' . $negotiation['expedition_label'] . '). Tarif resmi telah diterapkan ke rincian checkout.'
                : 'Pengajuan masih berstatus Menunggu ACC Admin RTPU. Ongkir checkout tetap menggunakan tarif standar hingga disetujui.',
            'negotiation' => $negotiation,
        ]);
    }

    /**
     * Hitung jumlah thread aktif untuk badge sidebar Inbox (tidak menghitung thread Selesai).
     */
    public function getMitraInboxCount(?PortalUser $mitra = null): int
    {
        $resolved = $mitra ?? $this->resolveMitraUser();
        $allThreads = $this->loadSyncedRtpuThreads($resolved);
        $owned = $this->filterMitraOwnedThreads($allThreads, $resolved);

        return count(array_filter($owned, fn (array $t) => ($t['status'] ?? '') === 'nego_ongkir'));
    }

    /**
     * Halaman Inbox Pesan & Diskusi Mitra B2B (14) — Sinkron dua arah dengan Pusat Pesan Admin RTPU.
     */
    public function inboxIndex(Request $request): View
    {
        $mitra = $this->resolveMitraUser();
        $allThreads = $this->loadSyncedRtpuThreads($mitra);
        $mitraThreads = $this->filterMitraOwnedThreads($allThreads, $mitra);

        $activeCategory = trim((string) $request->query('kategori', 'semua'));
        if (! in_array($activeCategory, ['semua', 'nego_ongkir', 'pesanan', 'lab', 'selesai'], true)) {
            $activeCategory = 'semua';
        }

        $search = trim((string) $request->query('q', ''));
        $requestedThread = trim((string) $request->query('thread', ''));

        $activeOnly = array_filter($mitraThreads, fn (array $t) => ! ($t['is_resolved'] ?? false));
        $resolvedOnly = array_filter($mitraThreads, fn (array $t) => (bool) ($t['is_resolved'] ?? false));

        $counts = [
            'semua' => count($activeOnly),
            'nego_ongkir' => count(array_filter($activeOnly, fn (array $t) => $t['mitra_category'] === 'nego_ongkir')),
            'pesanan' => count(array_filter($activeOnly, fn (array $t) => $t['mitra_category'] === 'pesanan')),
            'lab' => count(array_filter($activeOnly, fn (array $t) => $t['mitra_category'] === 'lab')),
            'selesai' => count($resolvedOnly),
        ];

        $filteredThreads = array_filter($mitraThreads, function (array $t) use ($activeCategory, $search) {
            $isResolved = (bool) ($t['is_resolved'] ?? false);
            if ($activeCategory === 'selesai') {
                if (! $isResolved) {
                    return false;
                }
            } elseif ($activeCategory === 'semua') {
                if ($isResolved) {
                    return false;
                }
            } else {
                if ($isResolved || $t['mitra_category'] !== $activeCategory) {
                    return false;
                }
            }

            if ($search !== '') {
                $hay = Str::lower(implode(' ', [
                    $t['product_summary'] ?? '',
                    $t['order_code'] ?? '',
                    $t['last_message'] ?? '',
                    $t['mitra_category_label'] ?? '',
                ]));
                if (! str_contains($hay, Str::lower($search))) {
                    return false;
                }
            }

            return true;
        });

        $activeThreadId = ($requestedThread !== '' && isset($mitraThreads[$requestedThread]))
            ? $requestedThread
            : array_key_first($filteredThreads);
        $activeThread = $activeThreadId ? ($mitraThreads[$activeThreadId] ?? null) : null;

        $mitraOrders = $mitra->id > 0
            ? Order::query()
                ->with(['items.product'])
                ->where('user_id', $mitra->id)
                ->where('segment', 'b2b')
                ->latest('created_at')
                ->limit(15)
                ->get()
            : collect();

        return view('mitra.inbox', [
            'mitra' => $mitra,
            'threads' => $filteredThreads,
            'activeThread' => $activeThread,
            'counts' => $counts,
            'activeCategory' => $activeCategory,
            'mitraOrders' => $mitraOrders,
            'searchQuery' => $search,
        ]);
    }

    /**
     * Kirim pesan balasan &/atau usulan negosiasi pengiriman Mitra ke Admin RTPU (LOCK_EX + deduplikasi 5 detik).
     */
    public function inboxSend(Request $request): RedirectResponse
    {
        $mitra = $this->resolveMitraUser();

        $validated = $request->validate([
            'thread_id' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:2', 'max:1500'],
            'shipping_proposal' => ['nullable', Rule::in(['none', 'manual_kargo', 'ambil_mandiri'])],
            'proposed_courier' => ['nullable', 'string', 'max:120'],
            'proposed_cost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'client_msg_id' => ['nullable', 'string', 'max:120'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.min' => 'Pesan minimal 2 karakter.',
        ]);

        $threadId = $validated['thread_id'];
        $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
        $picName = $mitra->name ?: 'Budi Santoso';
        $senderLabel = $picName . ' (' . $companyName . ')';
        $body = trim($validated['message']);
        $proposal = $validated['shipping_proposal'] ?? 'none';
        $clientMsgId = trim((string) ($validated['client_msg_id'] ?? ''));

        if ($proposal === 'ambil_mandiri') {
            $body .= ' [USULAN PENGIRIMAN: Ambil Mandiri di Gedung RTPU PNJ Depok — Rp 0]';
        } elseif ($proposal === 'manual_kargo') {
            $courierText = trim((string) ($validated['proposed_courier'] ?? '')) ?: 'Kargo Rekanan Pilihan Mitra';
            $costNum = isset($validated['proposed_cost']) && $validated['proposed_cost'] !== ''
                ? (float) $validated['proposed_cost']
                : null;
            $costText = $costNum !== null ? ' (Usulan Tarif: Rp ' . number_format($costNum, 0, ',', '.') . ')' : '';
            $body .= ' [USULAN PENGIRIMAN: Kargo Rekanan / Ongkir Manual — ' . $courierText . $costText . ']';
        }

        $result = $this->withRtpuThreadsLock(function () use (
            $mitra,
            $threadId,
            $senderLabel,
            $picName,
            $body,
            $proposal,
            $validated,
            $clientMsgId
        ) {
            $allThreads = $this->loadSyncedRtpuThreads($mitra);
            $ownedThreads = $this->filterMitraOwnedThreads($allThreads, $mitra);

            if (! isset($ownedThreads[$threadId]) || ! isset($allThreads[$threadId])) {
                return ['status' => 'not_found'];
            }

            if ($this->isDuplicateThreadMessage($allThreads[$threadId], 'mitra', $senderLabel, $body, $clientMsgId)) {
                return [
                    'status' => 'duplicate',
                    'linked_order_id' => 0,
                ];
            }

            if ($proposal === 'ambil_mandiri') {
                $allThreads[$threadId]['status'] = 'nego_ongkir';
                $allThreads[$threadId]['approval_status'] = 'pending';
                $allThreads[$threadId]['proposed_courier_option'] = 'ambil_mandiri';
                $allThreads[$threadId]['proposed_shipping'] = 0.0;
                $allThreads[$threadId]['selected_expedition'] = 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)';
            } elseif ($proposal === 'manual_kargo') {
                $allThreads[$threadId]['status'] = 'nego_ongkir';
                $allThreads[$threadId]['approval_status'] = 'pending';
                $allThreads[$threadId]['proposed_courier_option'] = 'kargo_rekanan';
                if (isset($validated['proposed_cost']) && $validated['proposed_cost'] !== '') {
                    $allThreads[$threadId]['proposed_shipping'] = (float) $validated['proposed_cost'];
                }
                $allThreads[$threadId]['selected_expedition'] = 'Kargo Rekanan / Ekspedisi Pihak Ketiga';
            } elseif (($allThreads[$threadId]['status'] ?? '') === 'selesai') {
                // Jika Mitra mengirim pesan baru pada thread yang sudah selesai, buka kembali secara otomatis
                $allThreads[$threadId]['status'] = ($allThreads[$threadId]['previous_status'] ?? 'tarif_disesuaikan') !== 'selesai'
                    ? ($allThreads[$threadId]['previous_status'] ?? 'tarif_disesuaikan')
                    : 'tarif_disesuaikan';
            }

            unset($allThreads[$threadId]['resolved_at'], $allThreads[$threadId]['resolved_at_label'], $allThreads[$threadId]['resolved_by']);

            $allThreads[$threadId]['messages'][] = [
                'type' => 'mitra',
                'sender' => $senderLabel,
                'time' => now()->format('H:i') . ' WIB',
                'sent_at' => time(),
                'client_msg_id' => $clientMsgId !== '' ? $clientMsgId : (string) Str::uuid(),
                'body' => $body,
            ];
            $allThreads[$threadId]['last_message'] = $picName . ': "' . Str::limit($body, 70) . '"';
            $allThreads[$threadId]['time_label'] = 'Baru saja';

            $updatedThread = $allThreads[$threadId];
            unset($allThreads[$threadId]);
            $allThreads = [$threadId => $updatedThread] + $allThreads;

            $this->saveSyncedRtpuThreads($allThreads);

            return [
                'status' => 'saved',
                'linked_order_id' => isset($updatedThread['order_id']) ? (int) $updatedThread['order_id'] : 0,
            ];
        });

        if (($result['status'] ?? '') === 'not_found') {
            return redirect()
                ->route('b2b.inbox.index')
                ->with('error', 'Percakapan tidak ditemukan atau bukan milik perusahaan Anda.');
        }

        // Catat ringkasan koordinasi ke `orders.notes` jika thread terhubung ke pesanan nyata di DB
        $linkedOrderId = (int) ($result['linked_order_id'] ?? 0);
        if (($result['status'] ?? '') === 'saved' && $linkedOrderId > 0 && $mitra->id > 0) {
            $order = Order::query()
                ->where('id', $linkedOrderId)
                ->where('user_id', $mitra->id)
                ->first();
            if ($order && $proposal !== 'none') {
                $tag = $proposal === 'ambil_mandiri'
                    ? '[NEGO_ONGKIR_MITRA: Mengajukan Ambil Mandiri di Gedung RTPU PNJ Depok (Rp 0)]'
                    : '[NEGO_ONGKIR_MITRA: Mengajukan Kargo Rekanan / Input Ongkir Manual via Inbox RTPU]';
                $order->update([
                    'notes' => $this->appendNoteLine($order->notes, $tag),
                ]);
            }
        }

        return redirect()
            ->route('b2b.inbox.index', ['thread' => $threadId])
            ->with('success', 'Pesan Anda telah dikirim dan tersinkron ke Pusat Pesan Admin UPA-RTPU PNJ.');
    }

    /**
     * Buat thread diskusi baru dari Mitra B2B yang langsung sinkron ke Pusat Pesan Admin RTPU (LOCK_EX + deduplikasi 5 detik).
     */
    public function inboxCreateThread(Request $request): RedirectResponse
    {
        $mitra = $this->resolveMitraUser();

        $validated = $request->validate([
            'order_id' => ['nullable', 'integer'],
            'topic_category' => ['required', Rule::in(['nego_ongkir', 'pre_order', 'lab_reservation'])],
            'subject' => ['required', 'string', 'min:4', 'max:160'],
            'message' => ['required', 'string', 'min:5', 'max:1500'],
            'client_msg_id' => ['nullable', 'string', 'max:120'],
        ], [
            'subject.required' => 'Judul / topik diskusi wajib diisi.',
            'message.required' => 'Isi pesan awal wajib diisi minimal 5 karakter.',
        ]);

        $companyName = $mitra->company_name ?: 'PT Inovasi Teknologi Nusantara';
        $picName = $mitra->name ?: 'Budi Santoso';
        $initials = collect(preg_split('/\s+/', trim($companyName)))
            ->filter(fn ($w) => ! in_array(strtoupper($w), ['PT', 'CV', 'UD', 'TBK']))
            ->take(3)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'MTR';

        $linkedOrder = null;
        if (! empty($validated['order_id']) && $mitra->id > 0) {
            $linkedOrder = Order::query()
                ->with('items.product')
                ->where('id', (int) $validated['order_id'])
                ->where('user_id', $mitra->id)
                ->first();
        }

        $subject = trim($validated['subject']);
        $body = trim($validated['message']);
        $clientMsgId = trim((string) ($validated['client_msg_id'] ?? ''));
        $isNego = $validated['topic_category'] === 'nego_ongkir';
        $isLab = $validated['topic_category'] === 'lab_reservation' || ($linkedOrder?->order_type === 'lab_reservation');

        $tid = $this->withRtpuThreadsLock(function () use (
            $mitra,
            $companyName,
            $picName,
            $initials,
            $linkedOrder,
            $subject,
            $body,
            $clientMsgId,
            $isNego,
            $isLab
        ) {
            $allThreads = $this->loadSyncedRtpuThreads($mitra);

            $duplicateTid = $this->findDuplicateCreatedThread($allThreads, $companyName, $subject, $body, $clientMsgId);
            if ($duplicateTid !== null) {
                return $duplicateTid;
            }

            $newTid = 'mitra-' . ($mitra->id ?: 'demo') . '-' . now()->format('YmdHis');
            if (isset($allThreads[$newTid])) {
                $newTid .= '-' . Str::lower(Str::random(4));
            }

            $finalClientId = $clientMsgId !== '' ? $clientMsgId : (string) Str::uuid();
            $newThread = [
                'id' => $newTid,
                'order_id' => $linkedOrder?->id,
                'order_type' => $linkedOrder?->order_type ?? ($isLab ? 'lab_reservation' : 'pre_order'),
                'initials' => $initials,
                'company' => $companyName,
                'pic' => $picName,
                'phone' => $mitra->phone ?: '0812-9876-5432',
                'order_code' => $linkedOrder ? ('#' . $linkedOrder->order_code) : ('#DISKUSI-' . now()->format('mdHi')),
                'status' => $isNego ? 'nego_ongkir' : 'tarif_disesuaikan',
                'approval_status' => $isNego ? 'pending' : null,
                'product_summary' => $subject,
                'weight_kg' => $isLab ? 0 : 25,
                'destination' => $mitra->address ?: 'Alamat Perusahaan Mitra',
                'original_shipping' => $linkedOrder ? (float) ($linkedOrder->shipping_cost ?? 0) : ($isNego ? 450000 : 0),
                'original_expedition' => $isLab ? 'Penggunaan Fasilitas Lab PNJ' : 'Tarif Ekspedisi Otomatis',
                'adjusted_shipping' => null,
                'selected_expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                'last_message' => $picName . ': "' . Str::limit($body, 70) . '"',
                'time_label' => 'Baru saja',
                'date_label' => 'Hari ini, ' . now()->locale('id')->translatedFormat('d F Y'),
                'created_at_ts' => time(),
                'created_client_msg_id' => $finalClientId,
                'messages' => [
                    [
                        'type' => 'mitra',
                        'sender' => $picName . ' (' . $companyName . ')',
                        'time' => now()->format('H:i') . ' WIB',
                        'sent_at' => time(),
                        'client_msg_id' => $finalClientId,
                        'body' => $body,
                    ],
                ],
            ];

            $allThreads = [$newTid => $newThread] + $allThreads;
            $this->saveSyncedRtpuThreads($allThreads);

            return $newTid;
        });

        return redirect()
            ->route('b2b.inbox.index', ['thread' => $tid])
            ->with('success', 'Diskusi baru berhasil dibuka dan tersinkron langsung ke Pusat Pesan Admin RTPU.');
    }

    /**
     * Halaman Pusat Bantuan Mitra B2B (15).
     */
    public function bantuanIndex(Request $request): View
    {
        $mitra = $this->resolveMitraUser();

        $faqs = [
            [
                'id' => 'faq-pengadaan',
                'category' => 'Pengadaan B2B',
                'question' => 'Bagaimana prosedur pengadaan produk Ready Stock dan Pre-Order (Make-to-Order) B2B?',
                'answer' => 'Pilih produk melalui Katalog Riset B2B. Untuk Ready Stock, Anda dapat langsung memilih jalur pengiriman dan menerbitkan pesanan 100% Lunas. Untuk Pre-Order (Make-to-Order), ajukan spesifikasi teknis dan lampiran gambar kerja (PDF/STEP/CAD); Admin UPA-RTPU akan memverifikasi kelayakan teknis dalam 1-2 hari kerja sebelum menerbitkan Invoice resmi.',
                'link_label' => 'Buka Status Pesanan',
                'link_url' => route('b2b.pesanan.index'),
                'updated' => 'Diperbarui: Kebijakan BLU PNJ 2026',
            ],
            [
                'id' => 'faq-reservasi-lab',
                'category' => 'Reservasi Lab',
                'question' => 'Bagaimana alur pemesanan fasilitas laboratorium, pemilihan Sesi, dan penerbitan QR Gate Pass?',
                'answer' => 'Buka menu Sewa Fasilitas Lab, pilih laboratorium yang dibutuhkan, tentukan tanggal pada kalender ketersediaan real-time, lalu pilih Sesi Pagi (08:00 - 12:00 WIB) atau Sesi Siang (13:00 - 17:00 WIB). Setelah jadwal diverifikasi Admin RTPU dan invoice dilunasi 100%, QR Gate Pass digital otomatis aktif dan dapat diunduh sebagai file PNG untuk akses masuk laboratorium.',
                'link_label' => 'Buka Sewa Fasilitas Lab',
                'link_url' => route('b2b.reservasi.index'),
                'updated' => 'Diperbarui: SOP Layanan Lab RTPU',
            ],
            [
                'id' => 'faq-pembayaran',
                'category' => 'Pembayaran BLU',
                'question' => 'Apakah tersedia skema uang muka (DP) atau wajib pelunasan 100%?',
                'answer' => 'Sesuai tata kelola keuangan Badan Layanan Umum (BLU) Politeknik Negeri Jakarta, seluruh transaksi komersial B2B menerapkan skema 100% Lunas tanpa uang muka (DP). Pembayaran dilakukan melalui Virtual Account Bank Mandiri Kas BLU (kode institusi 8801 / 88290) atau QRIS Resmi BLU dengan verifikasi otomatis.',
                'link_label' => 'Pantau Tagihan & Invoice',
                'link_url' => route('b2b.pesanan.index'),
                'updated' => 'Diperbarui: SK Tarif PNBP BLU PNJ',
            ],
            [
                'id' => 'faq-pajak',
                'category' => 'Perpajakan & BAST',
                'question' => 'Bagaimana perhitungan PPN 11%, PPh Pasal 23 (2%), e-Meterai, dan penerbitan BAST?',
                'answer' => 'Setiap Invoice resmi BLU PNJ menghitung otomatis Dasar Pengenaan Pajak (DPP) dikurangi diskon kemitraan (jika berlaku), ditambah PPN 11%, dipotong PPh Pasal 23 sebesar 2% khusus komponen jasa pengujian & reservasi laboratorium, serta dibubuhi biaya e-Meterai Rp 10.000. Berita Acara Serah Terima (BAST) resmi diterbitkan setelah pesanan atau sesi lab tuntas.',
                'link_label' => 'Cek NPWP & Profil Pajak',
                'link_url' => route('b2b.profil', ['tab' => 'pajak']),
                'updated' => 'Diperbarui: UU HPP & PMK PPh 23',
            ],
            [
                'id' => 'faq-logistik',
                'category' => 'Pengiriman & Ongkir',
                'question' => 'Bagaimana cara mengajukan Kargo Rekanan (ongkir manual) atau Ambil Mandiri di PNJ (Rp 0)?',
                'answer' => 'Untuk pengiriman unit berdimensi besar atau kebutuhan efisiensi ongkir, Mitra dapat memilih opsi Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok) dengan tarif Rp 0, atau mengajukan negosiasi Kargo Rekanan / Ekspedisi Pihak Ketiga (tarif manual) melalui menu Inbox / Pesan yang terhubung langsung ke konsol Admin UPA-RTPU.',
                'link_label' => 'Buka Inbox Negosiasi Ongkir',
                'link_url' => route('b2b.inbox.index', ['kategori' => 'nego_ongkir']),
                'updated' => 'Diperbarui: SOP Logistik UPA-RTPU',
            ],
            [
                'id' => 'faq-kyc',
                'category' => 'Akun & KYC',
                'question' => 'Bagaimana prosedur pembaruan data PIC, alamat penagihan, serta perubahan NPWP/NIB?',
                'answer' => 'Pembaruan nama Penanggung Jawab (PIC), nomor WhatsApp/telepon, alamat penagihan, dan kata sandi akun dapat dilakukan mandiri melalui menu Pengaturan Akun. Khusus perubahan nama entitas hukum, NPWP 16 digit, atau NIB OSS RBA memerlukan verifikasi ulang berkas legalitas oleh Admin UPA-RTPU maksimal 2x24 jam kerja.',
                'link_label' => 'Buka Pengaturan Akun',
                'link_url' => route('b2b.profil'),
                'updated' => 'Diperbarui: Pedoman KYC Mitra B2B',
            ],
        ];

        return view('mitra.bantuan', [
            'mitra' => $mitra,
            'faqs' => $faqs,
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Pembaruan kata sandi akun Mitra B2B (Tab Keamanan pada Pengaturan Akun / Profil Perusahaan).
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $redirectRoute = $request->routeIs('b2b.pengaturan.*') ? 'b2b.pengaturan' : 'b2b.profil';

        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route($redirectRoute, ['tab' => 'keamanan'])
                ->withErrors($validator)
                ->with('error', 'Gagal memperbarui kata sandi. Periksa kembali isian formulir Anda.');
        }

        $validated = $validator->validated();
        $mitra = $this->resolveMitraUser();
        $authUser = Auth::user();

        $samePortalEmail = $authUser !== null
            && $mitra instanceof PortalUser
            && $mitra->exists
            && strcasecmp((string) $mitra->email, (string) $authUser->email) === 0;

        $existingHash = $authUser?->password ?: ($samePortalEmail ? $mitra->password : null);

        if (! $existingHash || ! Hash::check($validated['current_password'], $existingHash)) {
            return redirect()
                ->route($redirectRoute, ['tab' => 'keamanan'])
                ->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])
                ->with('error', 'Kata sandi saat ini tidak sesuai.');
        }

        $hashedPassword = Hash::make($validated['password']);
        $targetEmail = mb_strtolower(trim((string) ($authUser?->email ?: $mitra->email)));

        DB::transaction(function () use ($authUser, $targetEmail, $hashedPassword) {
            if ($authUser && Schema::hasTable($authUser->getTable()) && Schema::hasColumn($authUser->getTable(), 'password')) {
                $payload = ['password' => $hashedPassword];
                if (Schema::hasColumn($authUser->getTable(), 'updated_at')) {
                    $payload['updated_at'] = now();
                }
                DB::table($authUser->getTable())
                    ->where($authUser->getKeyName(), $authUser->getKey())
                    ->update($payload);
            }

            if ($targetEmail !== '' && Schema::hasTable('users') && Schema::hasColumn('users', 'password')) {
                $payload = ['password' => $hashedPassword];
                if (Schema::hasColumn('users', 'updated_at')) {
                    $payload['updated_at'] = now();
                }
                DB::table('users')
                    ->whereRaw('LOWER(email) = ?', [$targetEmail])
                    ->update($payload);
            }

            if ($targetEmail !== '' && Schema::hasTable('portal_users') && Schema::hasColumn('portal_users', 'password')) {
                $payload = ['password' => $hashedPassword];
                if (Schema::hasColumn('portal_users', 'updated_at')) {
                    $payload['updated_at'] = now();
                }
                DB::table('portal_users')
                    ->whereRaw('LOWER(email) = ?', [$targetEmail])
                    ->update($payload);
            }
        });

        $authUser?->refresh();

        return redirect()
            ->route($redirectRoute, ['tab' => 'keamanan'])
            ->with('success', 'Kata sandi akun Mitra B2B berhasil diperbarui dan disinkronkan.');
    }

    /**
     * Memetakan user yang sedang login (tabel `user`) ke profil modular Mitra (`users` / `PortalUser`),
     * dengan fallback aman ke akun demo Budi Santoso / PT Inovasi Teknologi Nusantara.
     */
    public function resolveMitraUser(): PortalUser
    {
        $authUser = Auth::user();

        if ($authUser) {
            $portalUser = PortalUser::query()
                ->where('email', $authUser->email)
                ->first();

            if ($portalUser) {
                return $portalUser;
            }

            $mitraEksternal = MitraEksternal::query()
                ->where('id_user', $authUser->id_pengguna)
                ->first();

            if ($mitraEksternal) {
                $kycMapped = match ($mitraEksternal->status_verifikasi_dokumen) {
                    'terverifikasi', 'disetujui', 'approved' => 'approved',
                    'ditolak', 'rejected' => 'rejected',
                    default => 'pending',
                };

                $virtual = new PortalUser([
                    'name' => $mitraEksternal->nama_pic ?: $authUser->nama_lengkap,
                    'email' => $authUser->email,
                    'role' => 'mitra',
                    'phone' => $mitraEksternal->no_telepon ?: $authUser->no_telepon,
                    'address' => $mitraEksternal->alamat_perusahaan,
                    'company_name' => $mitraEksternal->nama_perusahaan,
                    'nib' => $mitraEksternal->nomor_identitas_lembaga,
                    'npwp' => $mitraEksternal->npwp_perusahaan,
                    'kyc_status' => $kycMapped,
                ]);
                $virtual->id = 0;

                return $virtual;
            }
        }

        $demoMitra = PortalUser::query()
            ->where('email', self::DEMO_MITRA_EMAIL)
            ->first();

        if ($demoMitra) {
            return $demoMitra;
        }

        $fallback = new PortalUser([
            'name' => 'Budi Santoso',
            'email' => self::DEMO_MITRA_EMAIL,
            'role' => 'mitra',
            'phone' => '081298765432',
            'address' => 'Jl. Raya Industri No. 88, Kawasan Jababeka, Cikarang',
            'company_name' => 'PT Inovasi Teknologi Nusantara',
            'nib' => '1234567890123',
            'npwp' => '0123456789012345',
            'kyc_status' => 'approved',
        ]);
        $fallback->id = 0;

        return $fallback;
    }

    /**
     * Metadata tampilan deterministik (TRL, estimasi, badge, CTA) untuk halaman Rich Product Landing B2B.
     *
     * @return array<string, mixed>
     */
    protected function resolveB2BProductMeta(Product $product): array
    {
        $isCnc = $product->code === 'PRD-MSN-005';

        return match ($product->order_type) {
            'pre_order' => [
                'trl_level' => 6,
                'trl_label' => 'TRL 6',
                'trl_status' => 'Demonstrasi Prototipe',
                'readiness_pct' => 85,
                'order_label' => 'Pre-Order B2B',
                'order_pill' => 'bg-sky-50 text-sky-700 border-sky-200',
                'order_dot' => 'bg-sky-500',
                'estimasi' => $isCnc ? '14 Hari Kerja' : '7 Hari Kerja',
                'satuan' => 'Unit',
                'stok_label' => 'Kuota Produksi',
                'cta_label' => 'Ajukan Pre-Order B2B',
                'price_label' => 'ESTIMASI NILAI INVESTASI / PRE-ORDER',
                'alur' => 'Pengajuan Pre-Order → Validasi RTPU → Pembayaran 100% Lunas',
            ],
            'lab_reservation' => [
                'trl_level' => 7,
                'trl_label' => 'TRL 7',
                'trl_status' => 'Tervalidasi Industri',
                'readiness_pct' => 92,
                'order_label' => 'Reservasi Lab',
                'order_pill' => 'bg-[#E6F4F2] text-[#00877A] border-teal-200',
                'order_dot' => 'bg-[#00877A]',
                'estimasi' => 'Sesi Operasional 4 Jam',
                'satuan' => 'Sesi',
                'stok_label' => 'Slot Tersedia',
                'cta_label' => 'Ajukan Reservasi Slot Lab',
                'price_label' => 'TARIF RESMI SEWA FASILITAS LAB',
                'alur' => 'Pilih Tanggal/Sesi & Lampirkan CAD/SOP → Validasi → 100% Lunas',
            ],
            default => [
                'trl_level' => 7,
                'trl_label' => 'TRL 7',
                'trl_status' => 'Siap Operasional Industri',
                'readiness_pct' => 95,
                'order_label' => 'Tersedia Ready Stock',
                'order_pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'order_dot' => 'bg-emerald-500',
                'estimasi' => 'Siap Kirim (1–2 Hari Kerja)',
                'satuan' => 'Unit',
                'stok_label' => 'Stok Tersedia',
                'cta_label' => 'Pesan Sekarang',
                'price_label' => 'HARGA UNIT RESMI / READY STOCK',
                'alur' => 'Checkout Langsung & Terbitkan Invoice 100% Lunas',
            ],
        };
    }

    /**
     * Data terstruktur Rich Product Landing untuk Detail Produk B2B (Poster, Galeri, Fitur, Peneliti, Legalitas, Spesifikasi).
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    protected function buildB2BProductDetailData(Product $product, array $meta): array
    {
        $isLab = $product->order_type === 'lab_reservation';
        $isCnc = $product->code === 'PRD-MSN-005';
        $unitName = $product->unit?->name ?? 'UPA-RTPU Politeknik Negeri Jakarta';
        $categoryName = $product->category?->name ?? 'Barang';
        $subCategoryName = $product->subCategory?->name ?? 'Produk Riset';

        $profiles = $this->b2bProductProfiles();
        $profile = $profiles[$product->code] ?? null;

        // 1. Poster Produk & Blueprint / Skematik
        $cncPosterRel = 'images/products/mesin-cnc-poster.png';
        if ($isCnc && is_file(public_path($cncPosterRel))) {
            $poster = [
                'has_dedicated_poster' => true,
                'url' => asset($cncPosterRel),
                'download_url' => asset($cncPosterRel),
                'download_name' => 'Poster-Mesin-CNC-5-Axis-PNJ-Prime.png',
                'heading' => 'POSTER PRODUK & BLUEPRINT',
                'badge' => 'Drawing Ver 2.2',
                'caption' => 'Poster Produk & Blueprint Mesin CNC 5-Axis Presisi Tinggi — Jurusan Teknik Mesin PNJ',
                'metric_1_label' => 'Kecepatan Spindle',
                'metric_1_value' => '24.000 RPM HF',
                'metric_2_label' => 'Akurasi Posisi',
                'metric_2_value' => '±0,02 mm (5-Axis)',
            ];
        } else {
            $fallbackUrl = $product->resolved_image_url;
            $poster = [
                'has_dedicated_poster' => false,
                'url' => $fallbackUrl,
                'download_url' => $fallbackUrl,
                'download_name' => 'Poster-' . $product->code . '-PNJ-Prime.png',
                'heading' => $product->order_type === 'pre_order' ? 'POSTER PRODUK & BLUEPRINT' : 'FOTO PRODUK & SKEMATIK HARDWARE',
                'badge' => $profile['poster_badge'] ?? 'Verifikasi HD',
                'caption' => 'Dokumentasi Teknis ' . $product->name . ' — ' . $unitName,
                'metric_1_label' => $profile['poster_metric_1_label'] ?? $meta['stok_label'],
                'metric_1_value' => $profile['poster_metric_1_value'] ?? ($product->stock . ' ' . $meta['satuan']),
                'metric_2_label' => $profile['poster_metric_2_label'] ?? 'Kesiapan & Estimasi',
                'metric_2_value' => $profile['poster_metric_2_value'] ?? ($meta['trl_label'] . ' • ' . $meta['estimasi']),
            ];
        }

        // 2. Galeri Produk & Hasil Uji Komponen (tervalidasi file fisik, 0 broken image)
        $gallery = [];
        if ($isCnc) {
            $cncCandidates = [
                [
                    'path' => 'images/products/mesin-cnc-5axis.png',
                    'title' => '1. Spindle Head 24.000 RPM & Rangka 5-Axis',
                    'caption' => 'Unit Utama Mesin CNC 5-Axis Presisi Tinggi — Rangka rigid berperedam getaran Jurusan Teknik Mesin PNJ.',
                    'tag' => 'KOMPONEN UTAMA',
                    'object_position' => 'object-center',
                ],
                [
                    'path' => 'images/products/mesin-cnc-galeri-1.png',
                    'title' => '2. Hasil Uji Pemesinan Kontur Presisi (Batch 1)',
                    'caption' => 'Validasi hasil pemotongan kontur 5-sumbu simultan pada aluminium & polimer teknik.',
                    'tag' => 'HASIL UJI 01',
                    'object_position' => 'object-center',
                ],
                [
                    'path' => 'images/products/mesin-cnc-galeri-2.png',
                    'title' => '3. Detail Perakitan & Kalibrasi Geometri (Batch 2)',
                    'caption' => 'Pengujian akurasi posisi ±0,02 mm dan repeatability ±0,008 mm di Lab Manufaktur Presisi PNJ.',
                    'tag' => 'HASIL UJI 02',
                    'object_position' => 'object-center',
                ],
            ];
            foreach ($cncCandidates as $c) {
                if (is_file(public_path($c['path']))) {
                    $gallery[] = [
                        'url' => asset($c['path']),
                        'title' => $c['title'],
                        'caption' => $c['caption'],
                        'tag' => $c['tag'],
                        'object_position' => $c['object_position'],
                    ];
                }
            }
        }

        if (empty($gallery) && $product->resolved_image_url !== null) {
            $mainUrl = $product->resolved_image_url;
            $gallery = [
                [
                    'url' => $mainUrl,
                    'title' => '1. Unit Utama: ' . $product->name,
                    'caption' => $product->name . ' — Dokumentasi resmi terverifikasi ' . $unitName . '.',
                    'tag' => 'KOMPONEN UTAMA',
                    'object_position' => 'object-center',
                ],
                [
                    'url' => $mainUrl,
                    'title' => '2. Detail Modul & Konstruksi Perangkat',
                    'caption' => 'Tampilan detail komponen, antarmuka koneksi, dan kualitas perakitan ' . $product->name . '.',
                    'tag' => 'DETAIL MODUL',
                    'object_position' => 'object-left-top',
                ],
                [
                    'url' => $mainUrl,
                    'title' => '3. Pengujian Laboratorium & Validasi Mutu',
                    'caption' => 'Lolos kurasi teknis LPPM & UPA-RTPU PNJ siap implementasi operasional mitra industri.',
                    'tag' => 'HASIL UJI LAB',
                    'object_position' => 'object-right-bottom',
                ],
            ];
        }

        $patentCode = $profile['cert_code'] ?? 'IDP0000' . str_pad((string) (84000 + $product->id * 73), 5, '0', STR_PAD_LEFT);

        $features = $profile['features'] ?? [
            ['icon' => 'target', 'title' => 'Riset Terapan Siap Hilirisasi', 'description' => 'Dikembangkan dan diuji langsung di laboratorium Politeknik Negeri Jakarta untuk kebutuhan operasional industri.', 'tag' => 'Tervalidasi Lab'],
            ['icon' => 'shield', 'title' => 'Lolos Kurasi LPPM & RTPU', 'description' => 'Melewati penjaminan mutu teknis, kalibrasi standar, dan dokumentasi resmi pengadaan korporat BLU PNJ.', 'tag' => 'Kurasi Resmi'],
            ['icon' => 'zap', 'title' => 'Dukungan Teknis & Pelatihan', 'description' => 'Dilengkapi panduan instalasi, dokumentasi teknis, serta pendampingan implementasi oleh tim peneliti unit.', 'tag' => 'Full Support'],
            ['icon' => 'activity', 'title' => 'Kepatuhan Pajak & BAST B2B', 'description' => 'Skema pembayaran 100% Lunas dilengkapi Faktur Pajak PPN 11%, e-Meterai PERURI, dan BAST resmi BLU.', 'tag' => 'Siap Audit B2B'],
        ];

        $highlights = $profile['highlights'] ?? [
            ['icon' => 'factory', 'title' => 'Efisiensi Operasional Industri', 'description' => 'Meningkatkan produktivitas, presisi proses, dan efisiensi biaya operasional lini industri mitra.'],
            ['icon' => 'cog', 'title' => 'Substitusi Teknologi Impor', 'description' => 'Rekayasa dalam negeri dengan jaminan ketersediaan suku cadang dan dukungan teknis lokal.'],
            ['icon' => 'heart', 'title' => 'Kualitas Terukur & Andal', 'description' => 'Melalui tahap Quality Control dan kalibrasi laboratorium sebelum serah terima ke mitra.'],
            ['icon' => 'graduation', 'title' => 'Dokumentasi & Garansi Resmi', 'description' => 'Dilengkapi manual operasional, sertifikat uji mutu, serta dokumen BAST resmi BLU PNJ.'],
        ];

        $researcher = $profile['researcher'] ?? $this->resolveB2BUnitResearcher($product);

        $specifications = $profile['specifications'] ?? [
            ['parameter' => 'Kode Katalog Resmi', 'value' => $product->code, 'method' => 'Registri Produk UPA-RTPU PNJ'],
            ['parameter' => 'Unit Pengelola', 'value' => $unitName, 'method' => 'Politeknik Negeri Jakarta'],
            ['parameter' => 'Kategori & Sub-Kategori', 'value' => $categoryName . ' / ' . $subCategoryName, 'method' => 'Klasifikasi Katalog PNJ Prime'],
            ['parameter' => 'Tingkat Kesiapan Teknologi', 'value' => $meta['trl_label'] . ' (' . $meta['readiness_pct'] . '% Siap Hilirisasi)', 'method' => 'Asesmen LPPM & UPA-RTPU PNJ'],
            ['parameter' => $meta['stok_label'], 'value' => $product->stock . ' ' . $meta['satuan'], 'method' => 'Pembaruan Real-Time Gudang RTPU'],
            ['parameter' => 'Skema Transaksi & Estimasi', 'value' => '100% Lunas • ' . $meta['estimasi'], 'method' => 'VA Mandiri BLU / QRIS + BAST Resmi'],
        ];

        $legalDocuments = [
            [
                'key' => 'sertifikat',
                'title' => $profile['doc_1_title'] ?? 'Sertifikat Paten & Kalibrasi Mutu',
                'subtitle' => $patentCode . ' • Terverifikasi BLU',
                'action_type' => 'modal',
                'doc_number' => $patentCode,
                'issuer' => 'DJKI Kemenkumham RI & Sentra HKI PNJ',
                'status' => 'Aktif & Berlaku Resmi',
                'summary' => "Karya inovasi {$product->name} tercatat resmi atas nama Politeknik Negeri Jakarta dan siap dihilirisasi melalui skema pengadaan komersial BLU UPA-RTPU PNJ.",
            ],
            [
                'key' => 'laporan_uji',
                'title' => $profile['doc_2_title'] ?? 'Laporan Uji Laboratorium & Manual Teknis',
                'subtitle' => 'Verifikasi Teknis LPPM & RTPU • 2026',
                'action_type' => 'modal',
                'doc_number' => 'QA-' . $product->code . '-2026',
                'issuer' => 'Unit Penunjang Akademik RTPU & LPPM PNJ',
                'status' => 'Lolos Kurasi Teknis (' . $meta['trl_label'] . ')',
                'summary' => $product->public_curation_summary,
            ],
            [
                'key' => 'brosur',
                'title' => 'Brosur Spesifikasi Teknis & Tarif B2B (PDF)',
                'subtitle' => 'Siap Cetak / Unduh A4 • Tarif Resmi BLU',
                'action_type' => 'print',
                'doc_number' => 'BRS-' . $product->code,
                'issuer' => 'PNJ Prime Enterprise Portal',
                'status' => 'Tersedia Langsung',
                'summary' => 'Unduh atau cetak brosur resmi spesifikasi teknis, kalkulasi tarif komersial B2B, dan kelengkapan dokumen pengadaan BLU PNJ.',
            ],
        ];

        return [
            'is_lab' => $isLab,
            'is_cnc' => $isCnc,
            'hero' => [
                'program_badge' => 'Riset Unggulan Vokasi 2026',
                'trl_badge' => $meta['trl_label'] . ' • ' . $meta['trl_status'],
                'cert_badge' => 'Paten / HKI: ' . $patentCode,
                'eyebrow' => $profile['eyebrow'] ?? strtoupper($categoryName . ' • ' . $subCategoryName . ' • ' . $meta['order_label']),
                'summary' => $profile['hero_summary'] ?? Str::limit((string) $product->description, 200),
                'video_cta_label' => $profile['video_cta_label'] ?? 'Tonton Video Demo Produk',
                'verified_label' => 'Terverifikasi Lab & UPA-RTPU PNJ',
            ],
            'poster' => $poster,
            'gallery' => $gallery,
            'features' => $features,
            'industry_context' => $profile['industry_context'] ?? "Inovasi {$product->name} dikembangkan oleh tim peneliti {$unitName} Politeknik Negeri Jakarta untuk menjawab kebutuhan efisiensi industri nasional. Setiap unit melewati tahap kurasi mutu LPPM dan UPA-RTPU PNJ sehingga siap diimplementasikan di lingkungan operasional mitra korporat.",
            'highlights' => $highlights,
            'info_banner' => [
                'title' => 'Fasilitas Insentif Pajak (Super Tax Deduction hingga 300%)',
                'body' => 'Berdasarkan PP No. 45 Tahun 2019 & PMK No. 153/2020, mitra industri yang mengadopsi dan mengembangkan inovasi riset terapan bersama Politeknik Negeri Jakarta berpotensi memperoleh pengurangan penghasilan bruto hingga 300% sesuai ketentuan perpajakan yang berlaku.',
            ],
            'researcher' => $researcher,
            'legal_documents' => $legalDocuments,
            'specifications' => $specifications,
            'cta_banner' => [
                'eyebrow' => 'KEMITRAAN INDUSTRI TERBUKA',
                'title' => $profile['cta_title'] ?? ('Siap Mengadopsi ' . $product->name . ' untuk Lini Operasional Anda?'),
                'subtitle' => $product->order_type === 'pre_order'
                    ? 'Ajukan penawaran dan pengadaan Pre-Order resmi BLU PNJ dengan skema pelunasan penuh 100% via VA Mandiri BLU / QRIS, faktur pajak PPN 11%, e-Meterai, dan pendampingan implementasi.'
                    : 'Unit Ready Stock resmi BLU Politeknik Negeri Jakarta dengan pengiriman cepat, kelengkapan faktur pajak PPN 11%, e-Meterai PERURI, garansi laboratorium, dan BAST resmi.',
            ],
        ];
    }

    /**
     * Profil konten kaya per kode produk fisik untuk halaman Detail B2B (mengacu Mockup 04 & 06).
     *
     * @return array<string, array<string, mixed>>
     */
    protected function b2bProductProfiles(): array
    {
        return [
            'PRD-ELK-001' => [
                'cert_code' => 'IDP000084210',
                'eyebrow' => 'SOLUSI SMART AGRICULTURE & AGRO-TEKNOLOGI NASIONAL',
                'video_cta_label' => 'Tonton Video Demo: Pemasangan Sensor IoT',
                'poster_badge' => 'Drawing Rev 2.0',
                'hero_summary' => 'Sistem pemantauan lahan pertanian presisi secara real-time. Dilengkapi sensor kelembapan, pH, EC, dan suhu tanah terintegrasi dengan konektivitas LoRaWAN untuk efisiensi irigasi dan pemupukan skala industri.',
                'poster_metric_1_label' => 'Sensor Probe',
                'poster_metric_1_value' => 'Moisture, pH, EC & Temp',
                'poster_metric_2_label' => 'Transmisi Data',
                'poster_metric_2_value' => 'LoRaWAN & MQTT Open',
                'industry_context' => 'Modul Smart Sensor IoT untuk Agrikultur (V2.0) dikembangkan oleh Laboratorium Riset Terapan Teknik Elektro Politeknik Negeri Jakarta sebagai solusi smart farming berbiaya efisien. Modul ini mengatasi pemupukan berlebih dan irigasi tidak terukur dengan menyediakan data kondisi tanah secara real-time langsung ke dasbor operasional perusahaan perkebunan maupun greenhouse modern.',
                'doc_1_title' => 'Sertifikat Kalibrasi Sensor & HKI',
                'doc_2_title' => 'Manual Instalasi LoRaWAN & Hasil Uji Lahan',
                'cta_title' => 'Siap Menerapkan Smart Agriculture Presisi pada Lahan atau Fasilitas Riset Anda?',
                'features' => [
                    ['icon' => 'activity', 'title' => 'Sensor NPK, EC & pH Presisi', 'description' => 'Akurasi pembacaan nutrisi dan kelembapan tanah tingkat industri untuk optimasi irigasi dan pemupukan.', 'tag' => 'Akurasi ±0,1 pH / ±2% RH'],
                    ['icon' => 'zap', 'title' => 'Konektivitas LoRaWAN Jarak Jauh', 'description' => 'Transmisi data stabil hingga radius 5 km (LoS), ideal untuk area perkebunan luas tanpa sinyal seluler.', 'tag' => 'Radius Jangkauan 5 Km'],
                    ['icon' => 'target', 'title' => 'Konsumsi Daya Sangat Rendah', 'description' => 'Ditenagai baterai LiFePO4 6000 mAh dan dukungan panel surya mini untuk operasi kontinu tanpa perawatan.', 'tag' => 'Solar Powered • 24/7'],
                    ['icon' => 'shield', 'title' => 'Sertifikasi IP65 Weatherproof', 'description' => 'Desain casing polikarbonat tangguh tahan debu, hujan deras, dan paparan sinar UV di lapangan.', 'tag' => 'Ingress Protection IP65'],
                ],
                'highlights' => [
                    ['icon' => 'factory', 'title' => 'Desain Kompak & Tahan Cuaca', 'description' => 'Material polikarbonat anti-UV tahan kondisi lahan terbuka dan greenhouse lembap.'],
                    ['icon' => 'cog', 'title' => 'Kalibrasi Sensor Terverifikasi', 'description' => 'Setiap probe dikalibrasi dengan larutan buffer standar laboratorium sebelum dikirim.'],
                    ['icon' => 'heart', 'title' => 'Integrasi Dashboard & API Mudah', 'description' => 'RESTful API & MQTT siap terhubung ke server cloud maupun ERP agribisnis mitra.'],
                    ['icon' => 'graduation', 'title' => 'Monitoring Multi-Lahan Real-Time', 'description' => 'Mendukung notifikasi ambang batas kelembapan dan integrasi aktuator irigasi otomatis.'],
                ],
                'researcher' => [
                    'role_label' => 'KETUA TIM RISET',
                    'badge' => 'Terverifikasi PNJ',
                    'initials' => 'AS',
                    'name' => 'Dr. Ir. Agus Santoso, M.T.',
                    'title' => 'Koordinator Lab Otomasi & Sensor Cerdas — Teknik Elektro PNJ',
                    'credentials' => '11 HKI Terdaftar & Riset Hilirisasi',
                    'quote' => 'Kami siap mendampingi mitra industri mulai dari kustomisasi node sensor, kalibrasi di lokasi lahan, hingga pelatihan teknis operator secara langsung.',
                    'email' => 'agus.santoso@elektro.pnj.ac.id',
                    'location' => 'Gd. Laboratorium Teknik Elektro Lt. 1, Kampus PNJ Depok',
                ],
                'specifications' => [
                    ['parameter' => 'Parameter Pengukuran', 'value' => 'Kelembapan (0–100%), pH (3–9), EC, Suhu (-10~65°C)', 'method' => 'Probe Sensor Multi-Parameter Stainless 316L'],
                    ['parameter' => 'Protokol Komunikasi', 'value' => 'LoRaWAN (Frekuensi AS923 Indonesia) & Wi-Fi / MQTT', 'method' => 'Uji Transmisi Outdoor Jarak Jauh'],
                    ['parameter' => 'Kapasitas Baterai & Daya', 'value' => 'LiFePO4 6000 mAh + Input Solar Panel 5V/6W', 'method' => 'Pengujian Daya Operasional Kontinu 14 Hari'],
                    ['parameter' => 'Material Casing', 'value' => 'Polikarbonat Tahan UV (IP65 Weatherproof)', 'method' => 'Uji Semprot Air & Debu IEC 60529'],
                    ['parameter' => 'Akurasi Pengukuran', 'value' => '±2% RH / ±0,1 pH / ±0,5°C', 'method' => 'Validasi Komparatif Meter Referensi Lab'],
                    ['parameter' => 'Integrasi & Garansi', 'value' => 'REST API / JSON Webhook + Garansi Resmi BLU PNJ', 'method' => 'Dokumentasi Integrasi & BAST Resmi'],
                ],
            ],

            'PRD-MSN-005' => [
                'cert_code' => 'IDP000084521',
                'eyebrow' => 'SOLUSI MANUFAKTUR MIKRO-PRESISI NASIONAL',
                'video_cta_label' => 'Tonton Video Demo: Operasi Unit 5-Axis',
                'poster_badge' => 'Drawing Ver 2.2',
                'hero_summary' => 'Solusi substitusi impor teknologi fabrikasi 5-sumbu simultan dengan telemetri sensorik cerdas, efisiensi konsumsi daya 1.500W, dan akurasi ±0,02 mm untuk industri manufaktur presisi hingga pendidikan vokasi.',
                'poster_metric_1_label' => 'Kecepatan Spindle',
                'poster_metric_1_value' => '24.000 RPM HF',
                'poster_metric_2_label' => 'Akurasi Posisi',
                'poster_metric_2_value' => '±0,02 mm (5-Axis)',
                'industry_context' => 'Mesin CNC 5-Axis Presisi Tinggi Skala UMKM ini dikembangkan oleh Laboratorium Manufaktur Presisi Jurusan Teknik Mesin Politeknik Negeri Jakarta untuk menjawab ketergantungan industri nasional pada mesin multi-sumbu impor berharga ratusan juta rupiah. Arsitektur rangka rigid berperedam getaran dipadukan kontroler 5-sumbu simultan dan modul telemetri IoT memungkinkan pemesinan impeller, cetakan mikro, komponen alat kesehatan, dan part mekanik kompleks dengan biaya operasional jauh lebih ekonomis.',
                'doc_1_title' => 'Sertifikat Paten IDP000084521 & ISO 17025',
                'doc_2_title' => 'Laporan Uji Laser Akurasi & Spesifikasi CAM',
                'cta_title' => 'Siap Mengadopsi Mesin CNC 5-Axis Vokasi untuk Lini Produksi Anda?',
                'features' => [
                    ['icon' => 'target', 'title' => '5-Axis Simultaneous Precision', 'description' => 'Akurasi posisi ±0,02 mm dengan interpolasi 5-sumbu simultan untuk kontur geometri mikro yang kompleks.', 'tag' => 'ISO 230-2 • Low Tolerance'],
                    ['icon' => 'activity', 'title' => 'IoT Real-Time Telemetry', 'description' => 'Sensor vibrasi dan suhu bantalan spindle terhubung via MQTT/Modbus untuk pemantauan beban real-time.', 'tag' => 'Edge Telemetry Analytics'],
                    ['icon' => 'zap', 'title' => 'Efisiensi Daya & Desain Ringkas', 'description' => 'Konsumsi daya puncak hemat 1.500 Watt (1-fasa 220V), ideal untuk bengkel IKM, lab R&D, dan workshop.', 'tag' => 'Hemat Listrik Hingga 40%'],
                    ['icon' => 'shield', 'title' => 'Kalibrasi ISO 17025 & BAST', 'description' => 'Disertai laporan verifikasi laser interferometer, garansi servis 1 tahun, pelatihan CAM, dan BAST BLU PNJ.', 'tag' => 'Legalitas & Sertifikasi Lengkap'],
                ],
                'highlights' => [
                    ['icon' => 'factory', 'title' => 'IKM & Bengkel Fabrikasi Prototipe', 'description' => 'Menerima pesanan komponen presisi kompleks tanpa outsourcing berbiaya tinggi.'],
                    ['icon' => 'heart', 'title' => 'Alat Kesehatan & Dental Prostetik', 'description' => 'Fabrikasi cetakan instrumen medis dan part polimer teknik berakurasi tinggi.'],
                    ['icon' => 'cog', 'title' => 'Otomotif & Dirgantara Ringan', 'description' => 'Pemesinan impeller turbin mini, bracket aluminium, dan housing elektronik presisi.'],
                    ['icon' => 'graduation', 'title' => 'Pendidikan Vokasi & R&D Industri', 'description' => 'Media praktikum CAD/CAM 5-sumbu modern sekaligus unit rapid prototyping tim engineering.'],
                ],
                'researcher' => [
                    'role_label' => 'KETUA TIM RISET',
                    'badge' => 'Terverifikasi PNJ',
                    'initials' => 'HW',
                    'name' => 'Dr. Hendra Wijaya, M.T.',
                    'title' => 'Kepala Laboratorium Manufaktur Presisi — Jurusan Teknik Mesin PNJ',
                    'credentials' => '14 Paten Terdaftar & Hilirisasi',
                    'quote' => 'Kami siap mendampingi mitra industri mulai dari kustomisasi fixture, kalibrasi ISO di lokasi pabrik, hingga pelatihan teknis operator CAM secara langsung.',
                    'email' => 'hendra.wijaya@mesin.pnj.ac.id',
                    'location' => 'Gd. Workshop Teknik Mesin Lt. 1, Kampus PNJ Depok',
                ],
                'specifications' => [
                    ['parameter' => 'Amplop Kerja (Working Volume)', 'value' => '300 × 300 × 200 mm (X / Y / Z)', 'method' => 'Rotasi A: ±120°, C: 360° Continuous'],
                    ['parameter' => 'Kecepatan Putar Spindle', 'value' => 'Up to 24.000 RPM (Brushless HF Motor)', 'method' => 'Closed-Loop Water Cooling System'],
                    ['parameter' => 'Akurasi & Ketelitian Berulang', 'value' => '±0,02 mm (Posisi) / ±0,008 mm (Repeat)', 'method' => 'Kalibrasi Laser Interferometer ISO 230-2'],
                    ['parameter' => 'Controller & Firmware', 'value' => '5-Axis Industrial Motion Controller', 'method' => 'Standar G-Code ISO 6983 (Fusion 360 / Mastercam)'],
                    ['parameter' => 'Protokol Komunikasi IoT', 'value' => 'MQTT, OPC-UA, Modbus TCP/IP, Ethernet / Wi-Fi', 'method' => 'Integrasi Cloud Dashboard PNJ Prime'],
                    ['parameter' => 'Kompatibilitas Material Kerja', 'value' => 'Aluminium 6061/7075, Kuningan, Delrin, Akrilik', 'method' => 'Lolos Uji Pemotongan Kontinu 24 Jam'],
                    ['parameter' => 'Daya & Catu Listrik', 'value' => '1.500 Watt (Peak) — 220V Single Phase 50Hz', 'method' => 'MCB 16A & Emergency Stop IEC 60204-1'],
                ],
            ],

            'PRD-ELK-002' => [
                'cert_code' => 'IDP000089114',
                'eyebrow' => 'SOLUSI OTOMASI LOGISTIK & INTRALOGISTIK INDUSTRI',
                'video_cta_label' => 'Tonton Video Demo: Navigasi AGV LiDAR',
                'poster_badge' => 'TRL 7 Verified',
                'hero_summary' => 'Kendaraan pemindah material otonom kapasitas 250 kg dengan navigasi LiDAR SLAM 360° dan integrasi WMS untuk otomasi logistik gudang dan lantai pabrik modern.',
                'poster_metric_1_label' => 'Kapasitas Angkut',
                'poster_metric_1_value' => '250 kg Payload',
                'poster_metric_2_label' => 'Navigasi Utama',
                'poster_metric_2_value' => 'LiDAR SLAM 360°',
                'features' => [
                    ['icon' => 'target', 'title' => 'Navigasi LiDAR SLAM Tanpa Rel', 'description' => 'Memetakan rute gudang secara dinamis tanpa perlu pemasangan pita magnetik atau modifikasi lantai.', 'tag' => 'Autonomous SLAM'],
                    ['icon' => 'shield', 'title' => 'Safety Anti-Tabrakan 360°', 'description' => 'Kombinasi safety laser scanner, sensor ultrasonik, dan bumper darurat mematuhi standar ISO 3691-4.', 'tag' => 'ISO 3691-4 Safety'],
                    ['icon' => 'zap', 'title' => 'Baterai LiFePO4 8 Jam Operasi', 'description' => 'Sistem manajemen baterai pintar (BMS) dengan pengisian cepat dan opsi auto-docking station.', 'tag' => 'Fast Charging'],
                    ['icon' => 'activity', 'title' => 'Konektivitas Fleet & WMS', 'description' => 'Antarmuka REST API & WebSocket siap sinkron dengan sistem manajemen gudang (WMS) dan ERP.', 'tag' => 'WMS Ready'],
                ],
                'specifications' => [
                    ['parameter' => 'Kapasitas Beban Maksimum', 'value' => '250 kg (Flat Deck / Towing Hook)', 'method' => 'Uji Beban Dinamis 125% Kapasitas'],
                    ['parameter' => 'Sistem Navigasi', 'value' => '2D LiDAR SLAM + IMU + Odometri Dual-Wheel', 'method' => 'Akurasi Docking ±15 mm'],
                    ['parameter' => 'Kecepatan Operasional', 'value' => '0,2 – 1,2 m/detik (Adaptif Zona Aman)', 'method' => 'Uji Manuver Koridor Lebar 1,4 m'],
                    ['parameter' => 'Baterai & Durasi Kerja', 'value' => 'LiFePO4 48V 40Ah (Durasi hingga 8 Jam)', 'method' => 'Siklus > 2.000 Charge Cycles'],
                    ['parameter' => 'Sistem Keselamatan', 'value' => 'Laser Safety Zone 360°, E-Stop, Beacon', 'method' => 'Referensi Standar ISO 3691-4'],
                    ['parameter' => 'Antarmuka Komunikasi', 'value' => 'Wi-Fi Dual-Band 5GHz, REST API, MQTT', 'method' => 'Integrasi Fleet Dashboard PNJ'],
                ],
            ],

            'PRD-TIK-003' => [
                'cert_code' => 'EC00202618842',
                'eyebrow' => 'SOLUSI QUALITY CONTROL & EDGE COMPUTER VISION',
                'video_cta_label' => 'Tonton Video Demo: Inspeksi Vision AI',
                'poster_badge' => 'Edge AI v2.4',
                'hero_summary' => 'Unit inspeksi visual otomatis berbasis Edge AI dan kamera industri berkecepatan tinggi dengan akurasi deteksi cacat di atas 98% langsung di lini konveyor manufaktur.',
                'poster_metric_1_label' => 'Akurasi Deteksi',
                'poster_metric_1_value' => '> 98,4% mAP',
                'poster_metric_2_label' => 'Kecepatan Inferensi',
                'poster_metric_2_value' => 'Up to 60 FPS',
                'features' => [
                    ['icon' => 'target', 'title' => 'Deteksi Cacat Real-Time >98%', 'description' => 'Mendeteksi goresan, retak mikro, salah label, dan kelengkapan produk secara otomatis di konveyor.', 'tag' => 'Edge Vision AI'],
                    ['icon' => 'zap', 'title' => 'Latensi Inferensi Ultra-Rendah', 'description' => 'Berjalan lokal pada perangkat Edge GPU tanpa ketergantungan internet dengan kecepatan hingga 60 FPS.', 'tag' => '60 FPS Local'],
                    ['icon' => 'activity', 'title' => 'Dasbor Analitik & PLC Trigger', 'description' => 'Terhubung langsung ke PLC/pneumatic ejector untuk pemilahan otomatis dan log statistik harian.', 'tag' => 'PLC Trigger'],
                    ['icon' => 'shield', 'title' => 'Retraining SKU Fleksibel', 'description' => 'Mendukung penambahan SKU produk baru secara cepat oleh tim QC internal perusahaan mitra.', 'tag' => 'Multi-SKU Ready'],
                ],
                'specifications' => [
                    ['parameter' => 'Unit Komputasi Edge', 'value' => 'Industrial Edge AI Box (GPU Tensor Accelerator)', 'method' => 'Uji Inferensi Kontinu 7×24 Jam'],
                    ['parameter' => 'Kamera & Pencahayaan', 'value' => 'Global Shutter 5 MP GigE + Dome LED Ring', 'method' => 'Kalibrasi Fokus & Distorsi Lensa'],
                    ['parameter' => 'Akurasi Klasifikasi', 'value' => '≥ 98,4% (Precision & Recall Tervalidasi)', 'method' => 'Dataset Uji Lini Manufaktur PNJ'],
                    ['parameter' => 'Kecepatan Pemrosesan', 'value' => '30 – 60 Frame per Detik (< 18 ms/frame)', 'method' => 'Benchmark TensorRT FP16'],
                    ['parameter' => 'Antarmuka Otomasi', 'value' => 'Digital I/O 24V (PLC), Modbus TCP, Ethernet', 'method' => 'Uji Integrasi Pneumatic Rejector'],
                    ['parameter' => 'Pelaporan & Audit', 'value' => 'Ekspor CSV/PDF, Log Foto Anomali Terarsip', 'method' => 'Dasbor Web Lokal & Cloud Opsional'],
                ],
            ],

            'PRD-TIK-002' => [
                'cert_code' => 'EC00202615091',
                'eyebrow' => 'SOLUSI MANAJEMEN ENERGI & AUDIT ISO 50001',
                'video_cta_label' => 'Tonton Video Demo: Monitoring Energi 3-Fasa',
                'poster_badge' => 'ISO 50001 Ready',
                'hero_summary' => 'Platform pemantauan konsumsi daya listrik 3-fasa berbasis gateway Modbus/MQTT dan analitik beban puncak untuk menekan pemborosan energi mesin pabrik sesuai standar ISO 50001.',
                'poster_metric_1_label' => 'Sistem Kelistrikan',
                'poster_metric_1_value' => '3-Fasa 380V/400V',
                'poster_metric_2_label' => 'Standar Audit',
                'poster_metric_2_value' => 'Dukungan ISO 50001',
                'features' => [
                    ['icon' => 'activity', 'title' => 'Pemantauan 3-Fasa Real-Time', 'description' => 'Memantau tegangan, arus, faktor daya, kWh, dan harmonisa tiap panel mesin pabrik secara bersamaan.', 'tag' => 'Power Quality'],
                    ['icon' => 'zap', 'title' => 'Deteksi Anomali & Beban Puncak', 'description' => 'Notifikasi otomatis via Telegram/email saat beban mendekati batas tarif WBP atau lonjakan tidak wajar.', 'tag' => 'Smart Alert'],
                    ['icon' => 'target', 'title' => 'Gateway Modbus & SCADA Ready', 'description' => 'Kompatibel dengan power meter standar RS485 Modbus RTU/TCP serta siap integrasi SCADA pabrik.', 'tag' => 'SCADA Ready'],
                    ['icon' => 'shield', 'title' => 'Laporan Siap Audit ISO 50001', 'description' => 'Menghasilkan laporan intensitas energi harian, bulanan, dan estimasi emisi karbon secara otomatis.', 'tag' => 'ISO 50001'],
                ],
                'specifications' => [
                    ['parameter' => 'Konfigurasi Panel', 'value' => '3-Fasa 4-Kawat (380/400 VAC, CT 100A–1000A)', 'method' => 'Akurasi Energi Kelas 0.5S IEC 62053'],
                    ['parameter' => 'Gateway Komunikasi', 'value' => 'Industrial ARM Gateway (RS485, Ethernet, 4G)', 'method' => 'Uji Ketahanan Transmisi Buffer Offline'],
                    ['parameter' => 'Protokol Standar', 'value' => 'Modbus RTU/TCP, MQTT TLS, REST API', 'method' => 'Enkripsi Data TLS 1.2+'],
                    ['parameter' => 'Interval Sampling', 'value' => '1 – 60 Detik (Dapat Dikonfigurasi)', 'method' => 'Penyimpanan Time-Series Terindeks'],
                    ['parameter' => 'Notifikasi Anomali', 'value' => 'Email, Webhook, Telegram Bot Alert', 'method' => 'Threshold Multi-Level per Panel'],
                    ['parameter' => 'Estimasi Implementasi', 'value' => 'Perakitan & Kalibrasi Panel 7 Hari Kerja', 'method' => 'Termasuk Commissioning & Training'],
                ],
            ],

            'PRD-MSN-004' => [
                'cert_code' => 'IDP000086309',
                'eyebrow' => 'MATERIAL KOMPOSIT RINGAN RAMAH LINGKUNGAN',
                'video_cta_label' => 'Tonton Video Demo: Uji Komposit Serat Alam',
                'poster_badge' => 'ASTM D3039',
                'hero_summary' => 'Panel komposit ramah lingkungan berpenguat serat alam rami/kenaf dengan bobot 35% lebih ringan untuk komponen interior, penutup baterai, dan bodi kendaraan listrik.',
                'poster_metric_1_label' => 'Reduksi Bobot',
                'poster_metric_1_value' => '35% Lebih Ringan',
                'poster_metric_2_label' => 'Penguat Alami',
                'poster_metric_2_value' => 'Serat Rami / Kenaf',
                'features' => [
                    ['icon' => 'zap', 'title' => '35% Lebih Ringan dari Baja Tipis', 'description' => 'Rasio kekuatan terhadap berat optimal untuk meningkatkan efisiensi jarak tempuh kendaraan listrik.', 'tag' => 'Lightweight EV'],
                    ['icon' => 'shield', 'title' => 'Kekuatan Tarik & Impak Teruji', 'description' => 'Setiap batch produksi dilengkapi lembar hasil uji tarik dan lentur laboratorium berstandar ASTM D3039.', 'tag' => 'ASTM D3039'],
                    ['icon' => 'target', 'title' => 'Kustomisasi Dimensi & Cetakan', 'description' => 'Diproduksi melalui metode vacuum infusion sesuai profil cetakan interior atau casing baterai mitra.', 'tag' => 'Custom Mold'],
                    ['icon' => 'activity', 'title' => 'Material Ramah Lingkungan', 'description' => 'Memanfaatkan serat alam lokal terbarukan guna mendukung target TKDN dan pengurangan jejak karbon.', 'tag' => 'TKDN & ESG'],
                ],
                'specifications' => [
                    ['parameter' => 'Komposisi Penguat & Matriks', 'value' => 'Serat Rami / Kenaf Teralkalisasi + Epoksi Industri', 'method' => 'Proses Vacuum Assisted Resin Infusion'],
                    ['parameter' => 'Densitas Material', 'value' => '1,22 – 1,30 g/cm³ (35% Lebih Ringan)', 'method' => 'Uji Densitas ASTM D792'],
                    ['parameter' => 'Kekuatan Tarik (Tensile)', 'value' => '115 – 145 MPa', 'method' => 'Uji Tarik UTM ASTM D3039'],
                    ['parameter' => 'Kekuatan Lentur (Flexural)', 'value' => '155 – 180 MPa', 'method' => 'Uji Lentur 3-Titik ASTM D790'],
                    ['parameter' => 'Ketebalan Panel Standar', 'value' => '2,5 – 8,0 mm (Kustom sesuai gambar teknik)', 'method' => 'Toleransi Ketebalan ±0,3 mm'],
                    ['parameter' => 'Ketahanan Termal', 'value' => 'Stabil hingga 110°C (Flame-Retardant Opsional)', 'method' => 'Uji Panas & Uji Bakar UL-94'],
                ],
            ],
        ];
    }

    /**
     * Profil default Ketua Tim Riset berdasarkan unit jurusan pengelola.
     *
     * @return array<string, string>
     */
    protected function resolveB2BUnitResearcher(Product $product): array
    {
        $unitCode = strtoupper((string) ($product->unit?->code ?? 'PNJ'));

        return match ($unitCode) {
            'MESIN' => [
                'role_label' => 'KETUA TIM RISET',
                'badge' => 'Terverifikasi PNJ',
                'initials' => 'HW',
                'name' => 'Dr. Hendra Wijaya, M.T.',
                'title' => 'Kepala Laboratorium Manufaktur Presisi — Teknik Mesin PNJ',
                'credentials' => '14 Paten Terdaftar & Hilirisasi',
                'quote' => 'Setiap perangkat Teknik Mesin PNJ melalui uji akurasi ketat agar siap langsung dioperasikan pada lini industri mitra.',
                'email' => 'hendra.wijaya@mesin.pnj.ac.id',
                'location' => 'Gd. Workshop Teknik Mesin Lt. 1, Kampus PNJ Depok',
            ],
            'ELEKTRO' => [
                'role_label' => 'KETUA TIM RISET',
                'badge' => 'Terverifikasi PNJ',
                'initials' => 'AS',
                'name' => 'Dr. Ir. Agus Santoso, M.T.',
                'title' => 'Koordinator Riset Otomasi & IoT — Teknik Elektro PNJ',
                'credentials' => '11 HKI & Proyek Otomasi Industri',
                'quote' => 'Kami memastikan seluruh sistem elektronika, sensor, dan robotika telah tervalidasi keandalannya dengan dokumentasi integrasi lengkap.',
                'email' => 'agus.santoso@elektro.pnj.ac.id',
                'location' => 'Gd. Laboratorium Teknik Elektro Lt. 1, Kampus PNJ Depok',
            ],
            'TIK' => [
                'role_label' => 'KETUA TIM RISET',
                'badge' => 'Terverifikasi PNJ',
                'initials' => 'RN',
                'name' => 'Dr. Rina Nurhayati, M.Kom.',
                'title' => 'Kepala Lab Rekayasa Cerdas & AI — Jurusan TIK PNJ',
                'credentials' => '16 Hak Cipta Perangkat Lunak & AI',
                'quote' => 'Solusi Vision AI dan analitik energi kami dirancang modular agar mudah diintegrasikan dengan infrastruktur eksisting mitra.',
                'email' => 'rina.nurhayati@tik.pnj.ac.id',
                'location' => 'Gd. Jurusan TIK & Lab Terpadu, Kampus PNJ Depok',
            ],
            default => [
                'role_label' => 'KETUA TIM RISET',
                'badge' => 'Terverifikasi PNJ',
                'initials' => 'RP',
                'name' => 'Tim Kurasi & Hilirisasi UPA-RTPU PNJ',
                'title' => 'Unit Penunjang Akademik RTPU — Politeknik Negeri Jakarta',
                'credentials' => 'Terverifikasi LPPM & BLU PNJ',
                'quote' => 'UPA-RTPU PNJ mendampingi mitra industri mulai dari kajian spesifikasi teknis hingga serah terima BAST resmi BLU PNJ.',
                'email' => 'rtpu@pnj.ac.id',
                'location' => 'Gd. Direktorat & UPA-RTPU, Kampus PNJ Depok',
            ],
        };
    }
}
