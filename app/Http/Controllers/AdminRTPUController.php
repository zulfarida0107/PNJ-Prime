<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\MitraEksternal;
use App\Models\Order;
use App\Models\PengaturanSistem;
use App\Models\PortalUser;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminRTPUController extends Controller
{
    /**
     * Memastikan hanya akun Admin RTPU (atau admin) yang mengakses modul ini,
     * dan mengembalikan profil PortalUser yang sesuai dari tabel `users`.
     */
    protected function resolvePortalUser(): PortalUser
    {
        $authUser = Auth::user();

        if ($authUser && ! in_array($authUser->role, ['rtpu', 'admin'], true)) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Admin RTPU.');
        }

        $portalUser = null;
        if ($authUser) {
            $portalUser = PortalUser::where('email', $authUser->email)->first();
        }

        if (! $portalUser) {
            $portalUser = PortalUser::where('email', 'admin.rtpu@pnj.ac.id')->firstOrFail();
        }

        return $portalUser;
    }

    /**
     * Data bersama untuk sidebar & navbar Admin RTPU.
     */
    protected function sharedLayoutData(PortalUser $portalUser): array
    {
        $pendingOrdersCount = Order::whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])->count();
        $pendingB2cCount = Order::where('segment', 'b2c')
            ->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])
            ->count();
        $pendingB2bCount = Order::where('segment', 'b2b')
            ->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])
            ->count();
        $pendingCurationCount = Product::whereIn('status', ['menunggu_kurasi_rtpu', 'menunggu_sk_pimpinan'])->count();
        $pendingKycCount = PortalUser::whereIn('role', ['mitra', 'b2b'])->where('kyc_status', 'pending')->count();
        $threads = $this->getPusatPesanThreads();
        $pendingNegoCount = collect($threads)->filter(fn ($t) => ($t['status'] ?? '') !== 'selesai')->count();

        return [
            'portalUser' => $portalUser,
            'pendingOrdersCount' => $pendingOrdersCount,
            'pendingB2cCount' => $pendingB2cCount,
            'pendingB2bCount' => $pendingB2bCount,
            'pendingCurationCount' => $pendingCurationCount,
            'pendingKycCount' => $pendingKycCount,
            'pendingNegoCount' => $pendingNegoCount,
        ];
    }

    /**
     * Deteksi apakah pesanan menggunakan pengiriman kurir/ekspedisi (JNE Reguler).
     */
    public static function isCourierDelivery(Order $order): bool
    {
        return $order->isCourierDelivery();
    }

    /**
     * Hitung nominal total pesanan (prioritaskan grand_total invoice jika sudah ada).
     */
    protected function computeOrderValue(Order $order): float
    {
        if ($order->invoice) {
            return (float) $order->invoice->grand_total;
        }

        $subtotal = (float) $order->items->sum('subtotal');

        return round($subtotal * 1.11, 2);
    }

    /**
     * Hitung struktur keuangan presisi (Tarif item, Diskon B2B, Ongkir, DPP, PPN 11%, PPh 23 2%, e-Meterai, Total 100% Lunas).
     */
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
            $grandTotal = $dppNet + $ppn - $pph23 + $emeterai;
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

    /**
     * Siapkan payload JSON lengkap untuk Modal Invoice 03c & Modal Detail Berkas (B2C / B2B).
     */
    protected function buildOrderPayload(Order $order): array
    {
        $financials = $this->calculateOrderFinancials($order);
        $inv = $order->invoice;
        $user = $order->user;
        $isB2b = $order->segment === 'b2b';
        $firstItem = $order->items->first();
        $companyOrName = $isB2b ? ($user?->company_name ?: ($user?->name ?? '-')) : ($user?->name ?? '-');
        $serviceSummary = $order->items
            ->map(fn ($i) => $i->product?->name ?? 'Item')
            ->filter()
            ->implode(', ');

        $itemsList = $order->items->map(function ($i) use ($isB2b) {
            $fallback = $isB2b ? ($i->product?->price_b2b ?? 0) : ($i->product?->price_b2c ?? 0);
            $unitPrice = (float) ($i->unit_price > 0 ? $i->unit_price : $fallback);

            return [
                'name' => $i->product?->name ?? '-',
                'code' => $i->product?->code ?? '-',
                'unit' => $i->product?->unit?->name ?? '-',
                'category' => $i->product?->category?->name ?? '-',
                'quantity' => (int) $i->quantity,
                'unit_price' => $unitPrice,
                'subtotal' => (float) ($i->subtotal > 0 ? $i->subtotal : ($unitPrice * $i->quantity)),
            ];
        })->values()->all();

        $actionUrl = $isB2b
            ? route('admin.rtpu.validasi-b2b.action', $order)
            : route('admin.rtpu.validasi-b2c.action', $order);

        $isCourier = self::isCourierDelivery($order);
        $isLab = $order->order_type === 'lab_reservation';
        $readyStatusLabel = $isLab
            ? 'Siap Digunakan'
            : ($isCourier ? 'Dalam Pengiriman (JNE)' : 'Siap Diambil');
        $markReadyLabel = $isLab
            ? 'Tandai Siap Digunakan'
            : ($isCourier ? 'Serahkan ke Kurir (JNE)' : 'Tandai Siap Diambil');

        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'segment' => $order->segment,
            'order_type' => $order->order_type,
            'status' => $order->status,
            'is_courier_delivery' => $isCourier,
            'delivery_method_label' => $isLab
                ? 'Reservasi Fasilitas Lab'
                : ($isCourier ? 'Ekspedisi JNE Reguler' : 'Ambil Mandiri (Gedung AA Lt. 2)'),
            'ready_status_label' => $readyStatusLabel,
            'mark_ready_label' => $markReadyLabel,
            'tracking_number' => $isCourier ? $order->courierTrackingNumber() : null,
            'created_at' => optional($order->created_at)->translatedFormat('d M Y, H:i') . ' WIB',
            'booking_date' => $order->booking_date ? $order->booking_date->translatedFormat('d M Y') : null,
            'booking_slot' => $order->booking_slot,
            'estimasi_hari' => $order->estimasi_hari ?? 7,
            'shipping_address' => $order->shipping_address ?: ($user?->address ?? '-'),
            'attachment_name' => $order->attachment_path ? basename($order->attachment_path) : null,
            'notes' => $order->notes ?: 'Tidak ada catatan tambahan.',
            'customer_name' => $companyOrName,
            'pic_name' => $user?->name ?? '-',
            'email' => $user?->email ?? '-',
            'phone' => $user?->phone ?? '-',
            'nim_nip' => $user?->nim_nip ?? '-',
            'prodi_unit' => $user?->prodi_unit ?? '-',
            'nib' => $user?->nib ?? '-',
            'npwp' => $user?->npwp ?? '-',
            'kyc_status' => $user?->kyc_status ?? 'pending',
            'primary_unit' => $firstItem?->product?->unit?->name ?? '-',
            'service_summary' => $serviceSummary ?: '-',
            'items' => $itemsList,
            'financials' => $financials,
            'has_invoice' => (bool) $inv,
            'invoice_number' => $inv?->invoice_number ?? $this->generateUniqueInvoiceNumber($order),
            'va_number' => $inv?->va_number ?? $this->generateVaNumber($order),
            'payment_method' => $inv?->payment_method ?? ($isB2b ? 'va_mandiri_blu' : 'qris'),
            'payment_status' => $inv?->payment_status ?? 'unpaid',
            'due_at' => optional($inv?->due_at)->format('Y-m-d') ?? now()->addDays(7)->format('Y-m-d'),
            'due_at_label' => $inv?->due_at ? $inv->due_at->translatedFormat('d M Y') : now()->addDays(7)->translatedFormat('d M Y'),
            'paid_at_label' => $inv?->paid_at ? $inv->paid_at->translatedFormat('d M Y, H:i') . ' WIB' : '-',
            'qr_pass_code' => $inv?->qr_pass_code,
            'apply_pph23' => $inv ? ((float) $inv->pph23_amount > 0) : $financials['pph23_applicable'],
            'apply_emeterai' => $inv ? ((float) $inv->emeterai_amount > 0) : $isB2b,
            'invoice_submit_url' => route('admin.rtpu.validasi-b2b.invoice', $order),
            'action_url' => $actionUrl,
            'print_invoice_url' => route('admin.rtpu.print.invoice', $order),
        ];
    }

    /**
     * Terapkan filter pencarian ?q=... pada query Order.
     */
    protected function applyOrderSearch($query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $query->where(function ($q) use ($search) {
            $q->where('order_code', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhere('segment', 'like', "%{$search}%")
                ->orWhere('order_type', 'like', "%{$search}%")
                ->orWhere('status', 'like', "%{$search}%")
                ->orWhereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nim_nip', 'like', "%{$search}%")
                        ->orWhere('prodi_unit', 'like', "%{$search}%");
                })
                ->orWhereHas('items.product', function ($p) use ($search) {
                    $p->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                })
                ->orWhereHas('invoice', fn ($inv) => $inv->where('invoice_number', 'like', "%{$search}%"));
        });
    }

    /**
     * Terapkan filter kategori (BRG / JSA / LAB) pada query Order.
     */
    protected function applyCategoryFilter($query, string $category): void
    {
        if (in_array($category, ['BRG', 'JSA', 'LAB'], true)) {
            $query->whereHas('items.product.category', fn ($c) => $c->where('code', $category));
        }
    }

    /**
     * Hitung jumlah order per kategori (Semua, BRG, JSA, LAB) untuk segmen tertentu atau semua.
     */
    protected function getCategoryCounts(?string $segment = null): array
    {
        $base = Order::query();
        if (in_array($segment, ['b2c', 'b2b'], true)) {
            $base->where('segment', $segment);
        }

        return [
            'semua' => (clone $base)->count(),
            'BRG' => (clone $base)->whereHas('items.product.category', fn ($c) => $c->where('code', 'BRG'))->count(),
            'JSA' => (clone $base)->whereHas('items.product.category', fn ($c) => $c->where('code', 'JSA'))->count(),
            'LAB' => (clone $base)->whereHas('items.product.category', fn ($c) => $c->where('code', 'LAB'))->count(),
        ];
    }

    /**
     * Ambil daftar log verifikasi terbaru untuk modal Log Verifikasi (B2C / B2B).
     */
    protected function getVerificationLogs(?string $segment = null)
    {
        $q = Order::with(['user', 'invoice', 'items.product.unit'])->latest('updated_at');
        if (in_array($segment, ['b2c', 'b2b'], true)) {
            $q->where('segment', $segment);
        }

        return $q->take(10)->get();
    }

    /**
     * Halaman 1: Dashboard Utama RTPU (Mockup 01).
     */
    public function dashboard(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $category = $request->query('category', 'semua');
        $tab = $request->query('tab', 'semua');
        $search = trim((string) $request->query('q', ''));

        // 4 KPI aktual database
        $totalOrders = Order::count();
        $recentOrdersToday = Order::where('created_at', '>=', now()->subDay())->count();
        $waitingValidationOrders = Order::whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])->count();
        $activeCatalogCount = Product::where('status', 'tayang')->count();
        $totalCatalogCount = Product::count();
        $validatedRevenue = (float) Invoice::where('payment_status', 'paid')->sum('grand_total');
        $totalInvoicedValue = (float) Invoice::sum('grand_total');

        $query = Order::with(['user', 'items.product.unit', 'items.product.category', 'invoice'])
            ->orderByRaw("CASE status
                WHEN 'menunggu_verifikasi' THEN 1
                WHEN 'menunggu_pembayaran' THEN 2
                WHEN 'diproses' THEN 3
                WHEN 'siap_diambil' THEN 4
                WHEN 'selesai' THEN 5
                WHEN 'dibatalkan' THEN 6
                ELSE 7 END")
            ->latest('updated_at');

        if ($tab === 'b2c') {
            $query->where('segment', 'b2c');
        } elseif ($tab === 'b2b') {
            $query->where('segment', 'b2b');
        } elseif ($tab === 'perlu_validasi') {
            $query->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran']);
        }

        $this->applyCategoryFilter($query, $category);
        $this->applyOrderSearch($query, $search);

        $recentOrders = $query->paginate(6)->withQueryString();
        $orderPayloads = [];
        foreach ($recentOrders as $ord) {
            $orderPayloads[$ord->id] = $this->buildOrderPayload($ord);
        }

        return view('admin-rtpu.dashboard', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'totalOrders' => $totalOrders,
                'recentOrdersToday' => $recentOrdersToday,
                'waitingValidationOrders' => $waitingValidationOrders,
                'activeCatalogCount' => $activeCatalogCount,
                'totalCatalogCount' => $totalCatalogCount,
                'validatedRevenue' => $validatedRevenue,
                'totalInvoicedValue' => $totalInvoicedValue,
                'recentOrders' => $recentOrders,
                'orderPayloads' => $orderPayloads,
                'categoryCounts' => $this->getCategoryCounts(),
                'activeCategory' => $category,
                'activeTab' => $tab,
                'search' => $search,
            ]
        ));
    }

    /**
     * Halaman 2: Semua Antrean Validasi Pesanan & Terbitkan Invoice (Mockup 02).
     */
    public function antrean(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $segment = $request->query('segment', 'semua');
        $status = $request->query('status', 'semua');
        $category = $request->query('category', 'semua');
        $unitId = $request->query('unit_id');
        $orderType = $request->query('order_type', 'semua');
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [5, 10, 20, 50], true)) {
            $perPage = 10;
        }
        $search = trim((string) $request->query('q', ''));

        $query = Order::with(['user', 'items.product.unit', 'items.product.category', 'invoice'])
            ->orderByRaw("CASE status
                WHEN 'menunggu_verifikasi' THEN 1
                WHEN 'menunggu_pembayaran' THEN 2
                WHEN 'diproses' THEN 3
                WHEN 'siap_diambil' THEN 4
                WHEN 'selesai' THEN 5
                WHEN 'dibatalkan' THEN 6
                ELSE 7 END")
            ->latest('created_at');

        if (in_array($segment, ['b2c', 'b2b'], true)) {
            $query->where('segment', $segment);
        }

        if ($status !== 'semua' && $status !== '') {
            if ($status === 'perlu_validasi') {
                $query->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran']);
            } else {
                $query->where('status', $status);
            }
        }

        if (in_array($orderType, ['ready_stock', 'pre_order', 'lab_reservation'], true)) {
            $query->where('order_type', $orderType);
        }

        if ($unitId) {
            $query->whereHas('items.product', fn ($p) => $p->where('unit_id', $unitId));
        }

        $this->applyCategoryFilter($query, $category);
        $this->applyOrderSearch($query, $search);

        $orders = $query->paginate($perPage)->withQueryString();
        $orderPayloads = [];
        foreach ($orders as $ord) {
            $orderPayloads[$ord->id] = $this->buildOrderPayload($ord);
        }

        $units = Unit::orderBy('name')->get();

        return view('admin-rtpu.antrean', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'orders' => $orders,
                'orderPayloads' => $orderPayloads,
                'units' => $units,
                'categoryCounts' => $this->getCategoryCounts($segment !== 'semua' ? $segment : null),
                'segment' => $segment,
                'status' => $status,
                'activeCategory' => $category,
                'selectedUnitId' => $unitId,
                'orderType' => $orderType,
                'perPage' => $perPage,
                'search' => $search,
            ]
        ));
    }

    /**
     * Halaman 3a: Verifikasi Pesanan Mahasiswa (B2C) — Full-Width (Mockup 03a).
     */
    public function validasiB2cIndex(Request $request): View
    {
        return $this->renderValidasiB2c($request, null);
    }

    /**
     * Halaman 3b: Verifikasi Pesanan B2C dengan auto-open modal detail untuk {order}.
     */
    public function validasiB2c(Request $request, Order $order): View|RedirectResponse
    {
        if ($order->segment !== 'b2c') {
            return redirect()->route('admin.rtpu.validasi-b2b', $order);
        }

        return $this->renderValidasiB2c($request, $order);
    }

    protected function renderValidasiB2c(Request $request, ?Order $focusOrder): View
    {
        $portalUser = $this->resolvePortalUser();

        $category = $request->query('category', 'semua');
        $search = trim((string) $request->query('q', ''));

        $query = Order::with(['user', 'items.product.unit', 'items.product.category', 'items.product.subCategory', 'invoice'])
            ->where('segment', 'b2c')
            ->orderByRaw("CASE status
                WHEN 'menunggu_verifikasi' THEN 1
                WHEN 'menunggu_pembayaran' THEN 2
                WHEN 'diproses' THEN 3
                WHEN 'siap_diambil' THEN 4
                WHEN 'selesai' THEN 5
                ELSE 6 END")
            ->latest('updated_at');

        $this->applyCategoryFilter($query, $category);
        $this->applyOrderSearch($query, $search);

        $b2cOrders = $query->paginate(8)->withQueryString();
        $orderPayloads = [];
        foreach ($b2cOrders as $ord) {
            $orderPayloads[$ord->id] = $this->buildOrderPayload($ord);
        }

        $autoOpenPayload = null;
        if ($focusOrder) {
            $focusOrder->load(['user', 'items.product.unit', 'items.product.category', 'items.product.subCategory', 'invoice']);
            $autoOpenPayload = $this->buildOrderPayload($focusOrder);
            $orderPayloads[$focusOrder->id] = $autoOpenPayload;
        }

        $b2cStats = [
            'pending' => Order::where('segment', 'b2c')->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])->count(),
            'total_items' => (int) DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->where('orders.segment', 'b2c')
                ->sum('order_items.quantity'),
            'active_items_processing' => (int) DB::table('order_items')
                ->join('orders', 'order_items.order_id', '=', 'orders.id')
                ->where('orders.segment', 'b2c')
                ->whereIn('orders.status', ['diproses', 'siap_diambil'])
                ->sum('order_items.quantity'),
            'active_va' => Invoice::whereHas('order', fn ($q) => $q->where('segment', 'b2c'))->count(),
            'total_b2c_orders' => Order::where('segment', 'b2c')->count(),
        ];

        return view('admin-rtpu.validasi-b2c', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'order' => $focusOrder,
                'b2cOrders' => $b2cOrders,
                'orderPayloads' => $orderPayloads,
                'autoOpenPayload' => $autoOpenPayload,
                'b2cStats' => $b2cStats,
                'categoryCounts' => $this->getCategoryCounts('b2c'),
                'activeCategory' => $category,
                'verificationLogs' => $this->getVerificationLogs('b2c'),
                'search' => $search,
            ]
        ));
    }

    /**
     * Eksekusi Aksi Validasi Pesanan B2C (Simpan Nyata ke Database).
     */
    public function actionB2c(Request $request, Order $order): RedirectResponse
    {
        $this->resolvePortalUser();

        if ($order->segment !== 'b2c') {
            return back()->with('error', 'Pesanan ini bukan termasuk kanal B2C.');
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'mark_paid_process', 'mark_ready', 'mark_done', 'reject'])],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'min:10', 'max:500'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi minimal 10 karakter.',
            'rejection_reason.min' => 'Alasan penolakan minimal 10 karakter agar jelas bagi pemesan.',
        ]);

        $order->load(['items.product', 'invoice']);
        $action = $validated['action'];
        $isCourier = self::isCourierDelivery($order);
        $isLab = $order->order_type === 'lab_reservation';

        DB::transaction(function () use ($order, $action, $validated, $isCourier, $isLab) {
            if ($action === 'approve') {
                if (! $order->invoice) {
                    $dpp = (float) $order->items->sum('subtotal');
                    $ppn = round($dpp * 0.11, 2);
                    $grandTotal = $dpp + $ppn;

                    Invoice::create([
                        'invoice_number' => $this->generateUniqueInvoiceNumber($order),
                        'order_id' => $order->id,
                        'dpp' => $dpp,
                        'discount_b2b' => 0,
                        'shipping_cost' => 0,
                        'ppn_amount' => $ppn,
                        'pph23_amount' => 0,
                        'emeterai_amount' => 0,
                        'grand_total' => $grandTotal,
                        'va_number' => $this->generateVaNumber($order),
                        'payment_method' => 'qris',
                        'payment_status' => 'unpaid',
                        'due_at' => now()->addDays(2),
                    ]);
                }

                $nextStatus = ($order->invoice && $order->invoice->payment_status === 'paid')
                    ? 'diproses'
                    : 'menunggu_pembayaran';

                $order->update([
                    'status' => $nextStatus,
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? 'Pesanan B2C telah diverifikasi dan disetujui Admin RTPU.'),
                ]);
            } elseif ($action === 'mark_paid_process') {
                if ($order->invoice) {
                    $order->invoice->update([
                        'payment_status' => 'paid',
                        'paid_at' => $order->invoice->paid_at ?? now(),
                        'qr_pass_code' => $order->invoice->qr_pass_code ?? ('QR-PNJ-PRIME-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT)),
                    ]);
                }

                $order->update([
                    'status' => 'diproses',
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? 'Pembayaran B2C terkonfirmasi lunas 100%. Pesanan diteruskan ke unit pengelola untuk diproses.'),
                ]);
            } elseif ($action === 'mark_ready') {
                $defaultReadyNote = $isCourier
                    ? 'Paket pesanan B2C telah diserahkan ke kurir JNE Reguler menuju alamat pemesan.'
                    : ($isLab
                        ? 'Reservasi laboratorium B2C telah siap digunakan sesuai jadwal.'
                        : 'Pesanan B2C telah selesai diproses unit dan siap diambil di loket Gedung AA Lt. 2 Unit RTPU.');

                $order->update([
                    'status' => 'siap_diambil',
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? $defaultReadyNote),
                ]);
            } elseif ($action === 'mark_done') {
                if ($order->invoice && $order->invoice->payment_status !== 'paid') {
                    $order->invoice->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                    ]);
                }

                $order->update([
                    'status' => 'selesai',
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? 'Pesanan B2C telah diselesaikan dan diserahterimakan.'),
                ]);
            } elseif ($action === 'reject') {
                if ($order->invoice && $order->invoice->payment_status === 'unpaid') {
                    $order->invoice->update(['payment_status' => 'expired']);
                }

                $order->update([
                    'status' => 'dibatalkan',
                    'notes' => $this->appendAdminNote($order->notes, 'DITOLAK ADMIN RTPU: ' . trim((string) $validated['rejection_reason'])),
                ]);
            }
        });

        $markReadyFlash = $isCourier
            ? 'Paket pesanan B2C telah diserahkan ke kurir JNE Reguler menuju alamat pemesan.'
            : ($isLab
                ? "Pesanan {$order->order_code} ditandai Siap Digunakan sesuai jadwal laboratorium."
                : "Pesanan {$order->order_code} ditandai Siap Diambil oleh pemesan.");

        $messages = [
            'approve' => "Pesanan B2C {$order->order_code} berhasil diverifikasi dan invoice resmi diterbitkan.",
            'mark_paid_process' => "Pembayaran pesanan {$order->order_code} terkonfirmasi lunas 100% dan status diperbarui menjadi Diproses.",
            'mark_ready' => $markReadyFlash,
            'mark_done' => "Pesanan {$order->order_code} telah ditandai Selesai.",
            'reject' => "Pesanan {$order->order_code} telah ditolak beserta catatan penolakan resmi.",
        ];

        return back()->with('success', $messages[$action]);
    }

    /**
     * Halaman 4a: Verifikasi Pesanan B2B — Full-Width (Mockup 03b).
     */
    public function validasiB2bIndex(Request $request): View
    {
        return $this->renderValidasiB2b($request, null);
    }

    /**
     * Halaman 4b: Verifikasi Pesanan B2B dengan auto-open modal detail untuk {order}.
     */
    public function validasiB2b(Request $request, Order $order): View|RedirectResponse
    {
        if ($order->segment !== 'b2b') {
            return redirect()->route('admin.rtpu.validasi-b2c', $order);
        }

        return $this->renderValidasiB2b($request, $order);
    }

    protected function renderValidasiB2b(Request $request, ?Order $focusOrder): View
    {
        $portalUser = $this->resolvePortalUser();

        $category = $request->query('category', 'semua');
        $search = trim((string) $request->query('q', ''));

        $query = Order::with(['user', 'items.product.unit', 'items.product.category', 'items.product.subCategory', 'invoice'])
            ->where('segment', 'b2b')
            ->orderByRaw("CASE status
                WHEN 'menunggu_verifikasi' THEN 1
                WHEN 'menunggu_pembayaran' THEN 2
                WHEN 'diproses' THEN 3
                WHEN 'siap_diambil' THEN 4
                WHEN 'selesai' THEN 5
                ELSE 6 END")
            ->latest('updated_at');

        $this->applyCategoryFilter($query, $category);
        $this->applyOrderSearch($query, $search);

        $b2bOrders = $query->paginate(8)->withQueryString();
        $orderPayloads = [];
        foreach ($b2bOrders as $ord) {
            $orderPayloads[$ord->id] = $this->buildOrderPayload($ord);
        }

        $autoOpenPayload = null;
        if ($focusOrder) {
            $focusOrder->load(['user', 'items.product.unit', 'items.product.category', 'items.product.subCategory', 'invoice']);
            $autoOpenPayload = $this->buildOrderPayload($focusOrder);
            $orderPayloads[$focusOrder->id] = $autoOpenPayload;
        }

        $b2bStats = [
            'pending' => Order::where('segment', 'b2b')->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])->count(),
            'queue_value' => (float) Invoice::whereHas('order', fn ($q) => $q->where('segment', 'b2b'))->sum('grand_total'),
            'issued_invoices' => Invoice::whereHas('order', fn ($q) => $q->where('segment', 'b2b'))->count(),
            'paid_revenue' => (float) Invoice::where('payment_status', 'paid')
                ->whereHas('order', fn ($q) => $q->where('segment', 'b2b'))
                ->sum('grand_total'),
            'total_b2b_orders' => Order::where('segment', 'b2b')->count(),
        ];

        return view('admin-rtpu.validasi-b2b', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'order' => $focusOrder,
                'b2bOrders' => $b2bOrders,
                'orderPayloads' => $orderPayloads,
                'autoOpenPayload' => $autoOpenPayload,
                'b2bStats' => $b2bStats,
                'categoryCounts' => $this->getCategoryCounts('b2b'),
                'activeCategory' => $category,
                'verificationLogs' => $this->getVerificationLogs('b2b'),
                'search' => $search,
            ]
        ));
    }

    /**
     * Terbitkan atau Perbarui Invoice Resmi B2B (100% Lunas, Tanpa DP).
     */
    public function issueInvoiceB2b(Request $request, Order $order): RedirectResponse
    {
        $this->resolvePortalUser();

        if ($order->segment !== 'b2b') {
            return back()->with('error', 'Penerbitan invoice korporasi hanya berlaku untuk pesanan B2B.');
        }

        $validated = $request->validate([
            'discount_type' => ['required', Rule::in(['nominal', 'percent'])],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'estimasi_hari' => ['nullable', 'integer', 'min:1', 'max:180'],
            'due_at' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(['va_mandiri_blu', 'qris'])],
            'apply_pph23' => ['nullable', 'boolean'],
            'apply_emeterai' => ['nullable', 'boolean'],
            'transfer_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'due_at.required' => 'Tanggal jatuh tempo pembayaran wajib diisi.',
            'due_at.date' => 'Format tanggal jatuh tempo tidak valid.',
            'payment_method.required' => 'Metode penerimaan BLU wajib dipilih.',
        ]);

        $order->load(['items.product.category', 'invoice']);

        $grossSubtotal = 0.0;
        foreach ($order->items as $item) {
            $b2bPrice = (float) ($item->unit_price > 0 ? $item->unit_price : ($item->product?->price_b2b ?? 0));
            $grossSubtotal += (float) ($item->subtotal > 0 ? $item->subtotal : ($b2bPrice * $item->quantity));
        }

        $discountInput = (float) ($validated['discount_value'] ?? 0);
        if ($validated['discount_type'] === 'percent') {
            $clampedPercent = min(max($discountInput, 0), 30);
            $discountAmount = round($grossSubtotal * ($clampedPercent / 100), 2);
        } else {
            $discountAmount = min($discountInput, $grossSubtotal);
        }

        $shippingCost = (float) ($validated['shipping_cost'] ?? 0);
        $dppNet = max(0, $grossSubtotal - $discountAmount + $shippingCost);
        $ppnAmount = round($dppNet * 0.11, 2);
        $pph23Amount = $request->boolean('apply_pph23') ? round($dppNet * 0.02, 2) : 0.0;
        $emeteraiAmount = $request->boolean('apply_emeterai') ? 10000.0 : 0.0;
        $grandTotal = max(0, $dppNet + $ppnAmount - $pph23Amount + $emeteraiAmount);

        $dueAt = Carbon::parse($validated['due_at'])->endOfDay();

        $invoiceNumber = DB::transaction(function () use (
            $order,
            $grossSubtotal,
            $discountAmount,
            $shippingCost,
            $ppnAmount,
            $pph23Amount,
            $emeteraiAmount,
            $grandTotal,
            $validated,
            $dueAt
        ) {
            $existingInvoice = $order->invoice()->first();
            $invoiceNumber = $existingInvoice?->invoice_number ?? $this->generateUniqueInvoiceNumber($order);
            $vaNumber = $existingInvoice?->va_number ?? $this->generateVaNumber($order);

            Invoice::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'invoice_number' => $invoiceNumber,
                    'dpp' => $grossSubtotal,
                    'discount_b2b' => $discountAmount,
                    'shipping_cost' => $shippingCost,
                    'ppn_amount' => $ppnAmount,
                    'pph23_amount' => $pph23Amount,
                    'emeterai_amount' => $emeteraiAmount,
                    'grand_total' => $grandTotal,
                    'va_number' => $vaNumber,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $existingInvoice?->payment_status === 'paid' ? 'paid' : 'unpaid',
                    'due_at' => $dueAt,
                ]
            );

            $orderUpdate = [
                'estimasi_hari' => $validated['estimasi_hari'] ?? $order->estimasi_hari ?? 7,
            ];

            if (! in_array($order->status, ['diproses', 'siap_diambil', 'selesai'], true)) {
                $orderUpdate['status'] = 'menunggu_pembayaran';
            }

            if (! empty($validated['transfer_notes'])) {
                $orderUpdate['notes'] = $this->appendAdminNote(
                    $order->notes,
                    'Catatan Invoice (' . $invoiceNumber . '): ' . trim((string) $validated['transfer_notes'])
                );
            }

            $order->update($orderUpdate);

            return $invoiceNumber;
        });

        return back()
            ->with('success', "Invoice resmi BLU {$invoiceNumber} (Skema 100% Lunas) berhasil diterbitkan dan tersimpan untuk pesanan {$order->order_code}.");
    }

    /**
     * Eksekusi Aksi Status Pesanan B2B (Pelunasan 100%, Proses, Siap Diambil, Selesai, Tolak).
     */
    public function actionB2b(Request $request, Order $order): RedirectResponse
    {
        $this->resolvePortalUser();

        if ($order->segment !== 'b2b') {
            return back()->with('error', 'Pesanan ini bukan termasuk kanal B2B.');
        }

        $validated = $request->validate([
            'action' => ['required', Rule::in(['confirm_paid', 'mark_ready', 'mark_done', 'reject'])],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'min:10', 'max:500'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi minimal 10 karakter.',
            'rejection_reason.min' => 'Alasan penolakan minimal 10 karakter.',
        ]);

        $order->load('invoice');
        $action = $validated['action'];

        DB::transaction(function () use ($order, $action, $validated) {
            if ($action === 'confirm_paid') {
                if ($order->invoice) {
                    $order->invoice->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                        'qr_pass_code' => $order->invoice->qr_pass_code ?? ('QR-PNJ-B2B-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT)),
                    ]);
                }

                $order->update([
                    'status' => 'diproses',
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? 'Pelunasan 100% BLU PNJ terkonfirmasi. Pesanan B2B mulai diproses unit.'),
                ]);
            } elseif ($action === 'mark_ready') {
                $order->update([
                    'status' => 'siap_diambil',
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? 'Hasil layanan/produk B2B siap diserahterimakan kepada mitra.'),
                ]);
            } elseif ($action === 'mark_done') {
                if ($order->invoice && $order->invoice->payment_status !== 'paid') {
                    $order->invoice->update([
                        'payment_status' => 'paid',
                        'paid_at' => now(),
                    ]);
                }

                $order->update([
                    'status' => 'selesai',
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? 'Pesanan B2B telah selesai dan berita acara serah terima tercatat.'),
                ]);
            } elseif ($action === 'reject') {
                if ($order->invoice && $order->invoice->payment_status === 'unpaid') {
                    $order->invoice->update(['payment_status' => 'expired']);
                }

                $order->update([
                    'status' => 'dibatalkan',
                    'notes' => $this->appendAdminNote($order->notes, 'DITOLAK ADMIN RTPU: ' . trim((string) $validated['rejection_reason'])),
                ]);
            }
        });

        $messages = [
            'confirm_paid' => "Pelunasan 100% pesanan B2B {$order->order_code} berhasil dikonfirmasi. Status diubah menjadi Diproses.",
            'mark_ready' => "Pesanan B2B {$order->order_code} ditandai Siap Diambil / Diserahterimakan.",
            'mark_done' => "Pesanan B2B {$order->order_code} telah ditandai Selesai.",
            'reject' => "Pesanan B2B {$order->order_code} telah ditolak beserta catatan penolakan resmi.",
        ];

        return back()->with('success', $messages[$action]);
    }

    /**
     * Ekspor Rekap Antrean Pesanan ke CSV (Kompatibel Excel, UTF-8 BOM).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $this->resolvePortalUser();

        $segment = $request->query('segment', 'semua');
        $status = $request->query('status', 'semua');
        $category = $request->query('category', 'semua');
        $unitId = $request->query('unit_id');
        $search = trim((string) $request->query('q', ''));

        $query = Order::with(['user', 'items.product.unit', 'invoice'])->latest('created_at');

        if (in_array($segment, ['b2c', 'b2b'], true)) {
            $query->where('segment', $segment);
        }

        if ($status !== 'semua' && $status !== '') {
            if ($status === 'perlu_validasi') {
                $query->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($unitId) {
            $query->whereHas('items.product', fn ($p) => $p->where('unit_id', $unitId));
        }

        $this->applyCategoryFilter($query, $category);
        $this->applyOrderSearch($query, $search);

        $orders = $query->get();
        $filename = 'pnj-prime-rtpu-antrean-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Pesanan',
                'Tanggal Pesan',
                'Kanal',
                'Pemesan / Instansi',
                'Unit Pengelola',
                'Tipe Order',
                'Nomor Invoice',
                'Status Pembayaran',
                'Nominal Total (Rp)',
                'Status Pesanan',
            ]);

            foreach ($orders as $order) {
                $primaryUnit = $order->items->first()?->product?->unit?->name ?? '-';
                $customerName = $order->segment === 'b2b'
                    ? ($order->user?->company_name ?: $order->user?->name ?? '-')
                    : ($order->user?->name ?? '-');

                fputcsv($handle, [
                    $order->order_code,
                    optional($order->created_at)->format('Y-m-d H:i'),
                    strtoupper($order->segment),
                    $customerName,
                    $primaryUnit,
                    $order->order_type,
                    $order->invoice?->invoice_number ?? 'Belum Terbit',
                    $order->invoice?->payment_status ?? 'unpaid',
                    $this->computeOrderValue($order),
                    $order->status,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Template Cetak / PDF 1: Laporan Operasional & Keuangan Resmi Admin RTPU (A4 Landscape).
     */
    public function printReport(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $segment = $request->query('segment', 'semua');
        $status = $request->query('status', 'semua');
        $category = $request->query('category', 'semua');
        $unitId = $request->query('unit_id');
        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $paymentStatus = trim((string) $request->query('payment_status', 'semua'));
        $source = trim((string) $request->query('source', ''));
        $search = trim((string) $request->query('q', ''));

        $query = Order::with(['user', 'items.product.unit', 'items.product.category', 'invoice'])->latest('created_at');

        if (in_array($segment, ['b2c', 'b2b'], true)) {
            $query->where('segment', $segment);
        }

        if ($status !== 'semua' && $status !== '') {
            if ($status === 'perlu_validasi') {
                $query->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran']);
            } else {
                $query->where('status', $status);
            }
        }

        if ($unitId) {
            $query->whereHas('items.product', fn ($p) => $p->where('unit_id', $unitId));
        }

        $this->applyFinancialDateAndPaymentFilters($query, $startDate, $endDate, $paymentStatus);
        $this->applyCategoryFilter($query, $category);
        $this->applyOrderSearch($query, $search);

        $orders = $query->get();

        $totalDpp = 0.0;
        $totalPpn = 0.0;
        $totalPph23 = 0.0;
        $totalEmeterai = 0.0;
        $orderFinancials = [];

        foreach ($orders as $ord) {
            $fin = $this->calculateOrderFinancials($ord);
            $orderFinancials[$ord->id] = $fin;
            $invStatus = $ord->invoice?->payment_status ?? 'unpaid';
            $isCancelled = $ord->status === 'dibatalkan' || $invStatus === 'expired';

            if (! $isCancelled) {
                $totalDpp += $fin['dpp_net'];
                $totalPpn += $fin['ppn_amount'];
                $totalPph23 += $fin['pph23_amount'];
                $totalEmeterai += $fin['emeterai_amount'];
            }
        }

        $summary = [
            'total_orders' => $orders->count(),
            'b2c_count' => $orders->where('segment', 'b2c')->count(),
            'b2b_count' => $orders->where('segment', 'b2b')->count(),
            'pending_count' => $orders->whereIn('status', ['menunggu_verifikasi', 'menunggu_pembayaran'])->count(),
            'pending_curation' => Product::whereIn('status', ['menunggu_kurasi_rtpu', 'menunggu_sk_pimpinan'])->count(),
            'validated_revenue' => $orders->sum(function (Order $o) {
                return ($o->invoice && $o->invoice->payment_status === 'paid')
                    ? (float) $o->invoice->grand_total
                    : 0.0;
            }),
            'total_gross_value' => $orders->sum(fn (Order $o) => $orderFinancials[$o->id]['grand_total'] ?? $this->computeOrderValue($o)),
            'total_dpp' => $totalDpp,
            'total_ppn' => $totalPpn,
            'total_pph23' => $totalPph23,
            'total_emeterai' => $totalEmeterai,
        ];

        $pimpinanRtpu = PortalUser::where('role', 'pimpinan_rtpu')->first();

        if ($source === 'keuangan' || $startDate !== '' || $endDate !== '' || $paymentStatus !== 'semua') {
            $reportTitle = match ($segment) {
                'b2c' => 'LAPORAN KEUANGAN & PENERIMAAN BLU KANAL B2C — UPA-RTPU',
                'b2b' => 'LAPORAN KEUANGAN & PENERIMAAN BLU KANAL B2B — UPA-RTPU',
                default => 'LAPORAN KEUANGAN & REKAP PENERIMAAN BLU — UPA-RTPU',
            };
        } else {
            $reportTitle = match ($segment) {
                'b2c' => 'LAPORAN OPERASIONAL TRANSAKSI KANAL B2C — UPA-RTPU',
                'b2b' => 'LAPORAN OPERASIONAL TRANSAKSI KANAL B2B — UPA-RTPU',
                default => 'LAPORAN OPERASIONAL & KEUANGAN PESANAN — UPA-RTPU',
            };
        }

        $periodLabel = 'Seluruh Periode Tercatat';
        if ($startDate !== '' && $endDate !== '') {
            $periodLabel = Carbon::parse($startDate)->translatedFormat('d M Y') . ' s.d. ' . Carbon::parse($endDate)->translatedFormat('d M Y');
        } elseif ($startDate !== '') {
            $periodLabel = 'Mulai ' . Carbon::parse($startDate)->translatedFormat('d M Y');
        } elseif ($endDate !== '') {
            $periodLabel = 'Sampai ' . Carbon::parse($endDate)->translatedFormat('d M Y');
        }

        return view('admin-rtpu.pdf.laporan', [
            'portalUser' => $portalUser,
            'pimpinanRtpu' => $pimpinanRtpu,
            'orders' => $orders,
            'orderFinancials' => $orderFinancials,
            'summary' => $summary,
            'reportTitle' => $reportTitle,
            'segment' => $segment,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'periodLabel' => $periodLabel,
            'printedAt' => now(),
        ]);
    }

    /**
     * Template Cetak / PDF 2: Dokumen Invoice Komersial Resmi PNJ Prime (A4 Portrait).
     */
    public function printInvoice(Order $order): View
    {
        $portalUser = $this->resolvePortalUser();

        $order->load(['user', 'items.product.unit', 'items.product.category', 'invoice']);

        $financials = $this->calculateOrderFinancials($order);
        $pimpinanRtpu = PortalUser::where('role', 'pimpinan_rtpu')->first();

        return view('admin-rtpu.pdf.invoice', [
            'portalUser' => $portalUser,
            'pimpinanRtpu' => $pimpinanRtpu,
            'order' => $order,
            'invoice' => $order->invoice,
            'financials' => $financials,
            'printedAt' => now(),
        ]);
    }

    /* =====================================================================
       BATCH 2A — MENU 1: KURASI PRODUK (FRAME 04, 04a, 04b)
       ===================================================================== */

    /**
     * Halaman Kurasi Produk & Validasi Usulan Baru dari Admin P3M.
     */
    public function kurasi(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $statusFilter = trim((string) $request->query('status', 'semua'));
        $unitId = $request->query('unit_id');
        $orderType = trim((string) $request->query('order_type', 'semua'));
        $search = trim((string) $request->query('q', ''));

        $kpis = [
            'waiting' => Product::where('status', 'menunggu_kurasi_rtpu')->count(),
            'waiting_sk' => Product::where('status', 'menunggu_sk_pimpinan')->count(),
            'revisi' => Product::where('status', 'revisi')->count(),
            'tayang' => Product::where('status', 'tayang')->count(),
            'ditolak' => Product::where('status', 'ditolak')->count(),
            'total_proposals' => Product::count(),
            'units_count' => Product::distinct('unit_id')->count('unit_id'),
        ];

        $query = Product::with(['unit', 'category', 'subCategory', 'submitter'])
            ->orderByRaw("CASE status
                WHEN 'menunggu_kurasi_rtpu' THEN 1
                WHEN 'menunggu_sk_pimpinan' THEN 2
                WHEN 'revisi' THEN 3
                WHEN 'ditolak' THEN 4
                WHEN 'draft' THEN 5
                WHEN 'tayang' THEN 6
                ELSE 7 END")
            ->latest('updated_at');

        if ($statusFilter === 'menunggu_kurasi') {
            $query->where('status', 'menunggu_kurasi_rtpu');
        } elseif (in_array($statusFilter, ['menunggu_sk_pimpinan', 'revisi', 'ditolak', 'tayang', 'draft'], true)) {
            $query->where('status', $statusFilter);
        }

        if ($unitId) {
            $query->where('unit_id', $unitId);
        }

        if (in_array($orderType, ['ready_stock', 'pre_order', 'lab_reservation'], true)) {
            $query->where('order_type', $orderType);
        }

        $this->applyProductSearch($query, $search);

        $products = $query->paginate(10)->withQueryString();
        $productPayloads = [];
        foreach ($products as $prod) {
            $productPayloads[$prod->id] = $this->buildProductPayload($prod);
        }

        $units = Unit::orderBy('name')->get();

        return view('admin-rtpu.kurasi', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'products' => $products,
                'productPayloads' => $productPayloads,
                'kpis' => $kpis,
                'units' => $units,
                'statusFilter' => $statusFilter,
                'selectedUnitId' => $unitId,
                'orderType' => $orderType,
                'search' => $search,
            ]
        ));
    }

    /**
     * Loloskan Kurasi Teknis & Teruskan Produk ke Pimpinan RTPU untuk Pengesahan SK Tarif (Modal 04a).
     */
    public function approveKurasi(Request $request, Product $product): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        if ($product->status === 'tayang') {
            return back()->with(
                'error',
                "Produk \"{$product->name}\" ({$product->code}) sudah disahkan dan sedang tayang di Katalog Publik & Mitra."
            );
        }

        if ($product->status === 'menunggu_sk_pimpinan') {
            return back()->with(
                'success',
                "Produk \"{$product->name}\" ({$product->code}) sudah berada pada antrean Otorisasi SK Tarif & HPP Pimpinan RTPU."
            );
        }

        $validated = $request->validate([
            'show_price' => ['nullable', 'boolean'],
            'curation_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $showPrice = $request->boolean('show_price', true);
        $noteInput = trim((string) ($validated['curation_notes'] ?? ''));
        $approvalNote = $noteInput !== ''
            ? 'Lolos kurasi teknis RTPU (' . $portalUser->name . ') dan diteruskan ke Pimpinan RTPU untuk pengesahan SK Tarif: ' . $noteInput
            : 'Lolos kurasi teknis Admin RTPU (' . $portalUser->name . ') dan diteruskan ke Pimpinan RTPU untuk pengesahan SK Tarif & HPP.';

        $product->update([
            'status' => 'menunggu_sk_pimpinan',
            'show_price' => $showPrice,
            'curation_notes' => $this->appendAdminNote($product->curation_notes, $approvalNote),
        ]);

        return back()->with(
            'success',
            "Produk \"{$product->name}\" ({$product->code}) lolos kurasi teknis RTPU dan telah diteruskan ke Pimpinan RTPU untuk pengesahan SK Tarif."
        );
    }

    /**
     * Kembalikan untuk Revisi ke Admin P3M atau Tolak Pengajuan (Modal 04b).
     */
    public function rejectKurasi(Request $request, Product $product): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['revisi', 'ditolak'])],
            'curation_notes' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'decision.required' => 'Pilih keputusan kurasi (Kembalikan Revisi atau Tolak Pengajuan).',
            'curation_notes.required' => 'Catatan revisi atau alasan penolakan wajib diisi.',
            'curation_notes.min' => 'Catatan revisi minimal 10 karakter agar jelas bagi Admin P3M.',
        ]);

        $decision = $validated['decision'];
        $prefix = $decision === 'revisi'
            ? 'REVISI KE ADMIN P3M (' . $portalUser->name . '): '
            : 'DITOLAK ADMIN RTPU (' . $portalUser->name . '): ';

        $product->update([
            'status' => $decision,
            'curation_notes' => $this->appendAdminNote($product->curation_notes, $prefix . trim($validated['curation_notes'])),
        ]);

        $message = $decision === 'revisi'
            ? "Produk \"{$product->name}\" ({$product->code}) dikembalikan ke Admin P3M dengan catatan revisi."
            : "Pengajuan produk \"{$product->name}\" ({$product->code}) telah ditolak dengan catatan resmi.";

        return back()->with('success', $message);
    }

    /* =====================================================================
       BATCH 2A — MENU 2: MANAJEMEN KATALOG PRODUK (FRAME 05, 05a–05g)
       ===================================================================== */

    /**
     * Halaman Manajemen Katalog Produk & Fasilitas Lab.
     */
    public function katalog(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $tab = trim((string) $request->query('tab', 'semua'));
        $unitId = $request->query('unit_id');
        $categoryId = $request->query('category_id');
        $search = trim((string) $request->query('q', ''));

        $kpis = [
            'total' => Product::count(),
            'active' => Product::where('status', 'tayang')->count(),
            'curation' => Product::whereIn('status', ['menunggu_kurasi_rtpu', 'menunggu_sk_pimpinan', 'revisi'])->count(),
            'archive' => Product::whereIn('status', ['draft', 'ditolak'])->count(),
        ];

        $tabCounts = [
            'semua' => $kpis['total'],
            'barang' => Product::whereIn('order_type', ['ready_stock', 'pre_order'])->count(),
            'lab' => Product::where('order_type', 'lab_reservation')->count(),
            'arsip' => $kpis['archive'],
        ];

        $query = Product::with(['unit', 'category', 'subCategory', 'submitter', 'orderItems.order.user'])
            ->orderByRaw("CASE status
                WHEN 'tayang' THEN 1
                WHEN 'menunggu_kurasi_rtpu' THEN 2
                WHEN 'menunggu_sk_pimpinan' THEN 3
                WHEN 'revisi' THEN 4
                WHEN 'draft' THEN 5
                WHEN 'ditolak' THEN 6
                ELSE 7 END")
            ->latest('updated_at');

        if ($tab === 'barang') {
            $query->whereIn('order_type', ['ready_stock', 'pre_order']);
        } elseif ($tab === 'lab') {
            $query->where('order_type', 'lab_reservation');
        } elseif ($tab === 'arsip') {
            $query->whereIn('status', ['draft', 'ditolak']);
        }

        if ($unitId) {
            $query->where('unit_id', $unitId);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $this->applyProductSearch($query, $search);

        $products = $query->paginate(10)->withQueryString();
        $productPayloads = [];
        foreach ($products as $prod) {
            $productPayloads[$prod->id] = $this->buildProductPayload($prod, true);
        }

        $units = Unit::orderBy('name')->get();
        $categories = Category::with('subCategories')->orderBy('id')->get();
        $subCategories = SubCategory::orderBy('name')->get();

        $nextSeq = (Product::max('id') ?? 0) + 1;
        $suggestedCode = sprintf('PRD-PNJ-%03d', $nextSeq);

        return view('admin-rtpu.katalog', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'products' => $products,
                'productPayloads' => $productPayloads,
                'kpis' => $kpis,
                'tabCounts' => $tabCounts,
                'activeTab' => $tab,
                'units' => $units,
                'categories' => $categories,
                'subCategories' => $subCategories,
                'selectedUnitId' => $unitId,
                'selectedCategoryId' => $categoryId,
                'search' => $search,
                'suggestedCode' => $suggestedCode,
            ]
        ));
    }

    /**
     * Tambah Produk / Fasilitas Baru langsung oleh Superadmin RTPU (Modal 05g).
     */
    public function storeKatalog(Request $request): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['nullable', 'string', 'max:40', 'unique:products,code'],
            'unit_id' => ['required', 'exists:units,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'sub_category_id' => [
                'required',
                Rule::exists('sub_categories', 'id')->where(
                    fn ($q) => $q->where('category_id', $request->input('category_id'))
                ),
            ],
            'order_type' => ['required', Rule::in(['ready_stock', 'pre_order', 'lab_reservation'])],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'price_b2c' => ['required', 'numeric', 'min:0'],
            'price_b2b' => ['nullable', 'numeric', 'min:0'],
            'hpp' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'show_price' => ['nullable', 'boolean'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'name.required' => 'Nama produk / layanan wajib diisi.',
            'code.unique' => 'Kode produk sudah digunakan, silakan gunakan kode lain.',
            'unit_id.required' => 'Unit pengelola wajib dipilih.',
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'sub_category_id.required' => 'Sub-kategori produk wajib dipilih.',
            'sub_category_id.exists' => 'Sub-kategori tidak sesuai dengan kategori yang dipilih.',
            'order_type.required' => 'Tipe order wajib dipilih.',
            'description.required' => 'Deskripsi singkat produk wajib diisi.',
            'price_b2c.required' => 'Tarif resmi BLU wajib diisi.',
            'stock.required' => 'Stok / kuota wajib diisi.',
            'video_url.url' => 'Format tautan video YouTube tidak valid (harus diawali http:// atau https://).',
            'image.image' => 'Thumbnail produk harus berupa file gambar (JPG, PNG, atau WEBP).',
            'image.max' => 'Ukuran thumbnail produk maksimal 5MB.',
        ]);

        $unit = Unit::findOrFail($validated['unit_id']);
        $code = trim((string) ($validated['code'] ?? ''));
        if ($code === '') {
            $code = $this->generateRtpuProductCode($unit->code, $validated['order_type']);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $priceB2c = (float) $validated['price_b2c'];
        $priceB2b = isset($validated['price_b2b']) && $validated['price_b2b'] !== ''
            ? (float) $validated['price_b2b']
            : ($validated['order_type'] === 'lab_reservation' ? $priceB2c : round($priceB2c * 0.9, 2));
        $hpp = isset($validated['hpp']) && $validated['hpp'] !== ''
            ? (float) $validated['hpp']
            : round($priceB2c * 0.7, 2);

        $product = Product::create([
            'unit_id' => $validated['unit_id'],
            'category_id' => $validated['category_id'],
            'sub_category_id' => $validated['sub_category_id'],
            'submitted_by' => $portalUser->id,
            'code' => strtoupper($code),
            'name' => trim($validated['name']),
            'description' => trim($validated['description']),
            'order_type' => $validated['order_type'],
            'hpp' => $hpp,
            'price_b2c' => $priceB2c,
            'price_b2b' => $priceB2b,
            'show_price' => $request->boolean('show_price', true),
            'stock' => (int) $validated['stock'],
            'image_path' => $imagePath,
            'video_url' => ! empty($validated['video_url']) ? trim($validated['video_url']) : null,
            'status' => 'tayang',
            'curation_notes' => $this->appendAdminNote(null, 'Ditambahkan langsung ke Katalog Aktif oleh Superadmin RTPU (' . $portalUser->name . ').'),
        ]);

        return back()->with(
            'success',
            "Produk baru \"{$product->name}\" ({$product->code}) berhasil ditambahkan dan langsung tayang di Katalog PNJ Prime."
        );
    }

    /**
     * Perbarui Data Produk / Fasilitas (Modal 05b).
     */
    public function updateKatalog(Request $request, Product $product): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:40', Rule::unique('products', 'code')->ignore($product->id)],
            'unit_id' => ['required', 'exists:units,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'sub_category_id' => [
                'required',
                Rule::exists('sub_categories', 'id')->where(
                    fn ($q) => $q->where('category_id', $request->input('category_id'))
                ),
            ],
            'order_type' => ['required', Rule::in(['ready_stock', 'pre_order', 'lab_reservation'])],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'price_b2c' => ['required', 'numeric', 'min:0'],
            'price_b2b' => ['nullable', 'numeric', 'min:0'],
            'hpp' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'show_price' => ['nullable', 'boolean'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'name.required' => 'Nama produk / layanan wajib diisi.',
            'code.required' => 'Kode produk wajib diisi.',
            'code.unique' => 'Kode produk sudah dipakai produk lain.',
            'sub_category_id.exists' => 'Sub-kategori tidak sesuai dengan kategori yang dipilih.',
            'video_url.url' => 'Format tautan video YouTube tidak valid.',
            'image.max' => 'Ukuran thumbnail produk maksimal 5MB.',
        ]);

        $imagePath = $product->image_path;
        if ($request->hasFile('image')) {
            if ($imagePath && str_starts_with($imagePath, 'products/') && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $priceB2c = (float) $validated['price_b2c'];
        $priceB2b = isset($validated['price_b2b']) && $validated['price_b2b'] !== ''
            ? (float) $validated['price_b2b']
            : ($validated['order_type'] === 'lab_reservation' ? $priceB2c : round($priceB2c * 0.9, 2));
        $hpp = isset($validated['hpp']) && $validated['hpp'] !== ''
            ? (float) $validated['hpp']
            : (float) $product->hpp;

        $product->update([
            'unit_id' => $validated['unit_id'],
            'category_id' => $validated['category_id'],
            'sub_category_id' => $validated['sub_category_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => trim($validated['description']),
            'order_type' => $validated['order_type'],
            'hpp' => $hpp,
            'price_b2c' => $priceB2c,
            'price_b2b' => $priceB2b,
            'show_price' => $request->boolean('show_price'),
            'stock' => (int) $validated['stock'],
            'image_path' => $imagePath,
            'video_url' => ! empty($validated['video_url']) ? trim($validated['video_url']) : null,
            'curation_notes' => $this->appendAdminNote($product->curation_notes, 'Diperbarui oleh Superadmin RTPU (' . $portalUser->name . ').'),
        ]);

        return back()->with(
            'success',
            "Perubahan pada produk \"{$product->name}\" ({$product->code}) berhasil disimpan ke katalog."
        );
    }

    /**
     * Toggle Cepat Visibilitas Harga Publik (show_price) langsung ke PostgreSQL.
     */
    public function togglePriceKatalog(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $this->resolvePortalUser();

        $newVal = $request->has('show_price')
            ? $request->boolean('show_price')
            : ! (bool) $product->show_price;

        $product->update(['show_price' => $newVal]);

        $label = $newVal ? 'ditampilkan di Katalog Publik' : 'disembunyikan (harga disesuaikan pada Invoice)';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'product_id' => $product->id,
                'show_price' => (bool) $product->show_price,
                'message' => "Visibilitas harga {$product->name} kini {$label}.",
            ]);
        }

        return back()->with('success', "Harga produk \"{$product->name}\" berhasil diubah menjadi {$label}.");
    }

    /**
     * Nonaktifkan / Aktifkan Kembali Produk (Modal 05e) — Menggunakan enum aman PostgreSQL (`tayang` <-> `draft`).
     */
    public function toggleStatusKatalog(Request $request, Product $product): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
            'custom_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($product->status === 'tayang') {
            $reason = trim((string) ($validated['reason'] ?? 'Penonaktifan sementara oleh Admin RTPU'));
            $extra = trim((string) ($validated['custom_note'] ?? ''));
            $fullReason = $extra !== '' ? "{$reason} — {$extra}" : $reason;

            $product->update([
                'status' => 'draft',
                'curation_notes' => $this->appendAdminNote(
                    $product->curation_notes,
                    "[ARSIP / NONAKTIF SEMENTARA oleh {$portalUser->name}] Alasan: {$fullReason}"
                ),
            ]);

            return back()->with(
                'success',
                "Produk \"{$product->name}\" ({$product->code}) berhasil dinonaktifkan sementara (dipindahkan ke Arsip / Nonaktif)."
            );
        }

        $product->update([
            'status' => 'tayang',
            'curation_notes' => $this->appendAdminNote(
                $product->curation_notes,
                "[DIAKTIFKAN KEMBALI oleh {$portalUser->name}] Produk kembali tayang di Katalog Publik & Mitra."
            ),
        ]);

        return back()->with(
            'success',
            "Produk \"{$product->name}\" ({$product->code}) berhasil diaktifkan kembali dan tayang di Katalog Publik & Mitra."
        );
    }

    /**
     * Hapus Produk (Modal 05f) dengan Proteksi Relasi Wajib terhadap `order_items`.
     */
    public function destroyKatalog(Product $product): RedirectResponse
    {
        $this->resolvePortalUser();

        $usageCount = $product->orderItems()->count();
        if ($usageCount > 0) {
            return back()->with(
                'error',
                "Penghapusan ditolak: Produk \"{$product->name}\" ({$product->code}) sudah digunakan dalam {$usageCount} riwayat pesanan. Silakan gunakan fitur Nonaktifkan / Arsipkan Produk agar jejak transaksi BLU tetap valid."
            );
        }

        $name = $product->name;
        $code = $product->code;

        if ($product->image_path && str_starts_with($product->image_path, 'products/') && Storage::disk('public')->exists($product->image_path)) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();

        return back()->with('success', "Produk \"{$name}\" ({$code}) berhasil dihapus permanen dari katalog.");
    }

    /* =====================================================================
       BATCH 2A — MENU 3: LAPORAN KEUANGAN & EKSPOR (FRAME 06)
       ===================================================================== */

    /**
     * Halaman Laporan Keuangan & Rekap Transaksi BLU (100% Lunas).
     */
    public function laporanKeuangan(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $segment = trim((string) $request->query('segment', 'semua'));
        $paymentStatus = trim((string) $request->query('payment_status', 'semua'));
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Order::with(['user', 'items.product.unit', 'items.product.category', 'invoice'])
            ->latest('created_at');

        if (in_array($segment, ['b2b', 'b2c'], true)) {
            $baseQuery->where('segment', $segment);
        }

        $this->applyFinancialDateAndPaymentFilters($baseQuery, $startDate, $endDate, $paymentStatus);
        $this->applyOrderSearch($baseQuery, $search);

        // Hitung agregat KPI akurat berdasarkan filter aktif (tanpa pagination)
        $allFilteredOrders = (clone $baseQuery)->get();

        $paidRevenue = 0.0;
        $paidCount = 0;
        $unpaidRevenue = 0.0;
        $unpaidCount = 0;
        $b2bCount = 0;
        $b2bValue = 0.0;
        $b2cCount = 0;
        $b2cValue = 0.0;
        $totalDpp = 0.0;
        $totalPpn = 0.0;
        $totalPph23 = 0.0;
        $totalEmeterai = 0.0;

        foreach ($allFilteredOrders as $ord) {
            $fin = $this->calculateOrderFinancials($ord);
            $invStatus = $ord->invoice?->payment_status ?? 'unpaid';
            $isCancelled = $ord->status === 'dibatalkan' || $invStatus === 'expired';

            if (! $isCancelled) {
                $totalDpp += $fin['dpp_net'];
                $totalPpn += $fin['ppn_amount'];
                $totalPph23 += $fin['pph23_amount'];
                $totalEmeterai += $fin['emeterai_amount'];
            }

            if ($ord->segment === 'b2b') {
                $b2bCount++;
                $b2bValue += $fin['grand_total'];
            } else {
                $b2cCount++;
                $b2cValue += $fin['grand_total'];
            }

            if ($invStatus === 'paid') {
                $paidRevenue += $fin['grand_total'];
                $paidCount++;
            } elseif (! $isCancelled) {
                $unpaidRevenue += $fin['grand_total'];
                $unpaidCount++;
            }
        }

        // Hitung jumlah pill status pembayaran pada filter tanggal/segmen/pencarian aktif
        $pillBase = Order::query();
        if (in_array($segment, ['b2b', 'b2c'], true)) {
            $pillBase->where('segment', $segment);
        }
        $this->applyFinancialDateAndPaymentFilters($pillBase, $startDate, $endDate, 'semua');
        $this->applyOrderSearch($pillBase, $search);

        $pillCounts = [
            'semua' => (clone $pillBase)->count(),
            'paid' => (clone $pillBase)->whereHas('invoice', fn ($i) => $i->where('payment_status', 'paid'))->count(),
            'unpaid' => (clone $pillBase)->where('status', '!=', 'dibatalkan')->where(function ($q) {
                $q->whereDoesntHave('invoice')
                    ->orWhereHas('invoice', fn ($i) => $i->where('payment_status', 'unpaid'));
            })->count(),
        ];

        $transactions = $baseQuery->paginate(10)->withQueryString();
        $orderPayloads = [];
        $transactionFinancials = [];
        foreach ($transactions as $ord) {
            $orderPayloads[$ord->id] = $this->buildOrderPayload($ord);
            $transactionFinancials[$ord->id] = $this->calculateOrderFinancials($ord);
        }

        $kpis = [
            'paid_revenue' => $paidRevenue,
            'paid_count' => $paidCount,
            'unpaid_revenue' => $unpaidRevenue,
            'unpaid_count' => $unpaidCount,
            'b2b_count' => $b2bCount,
            'b2b_value' => $b2bValue,
            'b2c_count' => $b2cCount,
            'b2c_value' => $b2cValue,
            'total_dpp' => $totalDpp,
            'total_ppn' => $totalPpn,
            'total_pph23' => $totalPph23,
            'total_emeterai' => $totalEmeterai,
            'total_tax_blu' => $totalPpn + $totalPph23,
        ];

        return view('admin-rtpu.laporan-keuangan', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'transactions' => $transactions,
                'orderPayloads' => $orderPayloads,
                'transactionFinancials' => $transactionFinancials,
                'kpis' => $kpis,
                'pillCounts' => $pillCounts,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'segment' => $segment,
                'paymentStatus' => $paymentStatus,
                'search' => $search,
            ]
        ));
    }

    /**
     * Ekspor Laporan Keuangan ke CSV UTF-8 BOM (Excel Friendly) sesuai filter aktif.
     */
    public function exportLaporanKeuanganCsv(Request $request): StreamedResponse
    {
        $this->resolvePortalUser();

        $startDate = trim((string) $request->query('start_date', ''));
        $endDate = trim((string) $request->query('end_date', ''));
        $segment = trim((string) $request->query('segment', 'semua'));
        $paymentStatus = trim((string) $request->query('payment_status', 'semua'));
        $search = trim((string) $request->query('q', ''));

        $query = Order::with(['user', 'items.product.unit', 'items.product.category', 'invoice'])
            ->latest('created_at');

        if (in_array($segment, ['b2b', 'b2c'], true)) {
            $query->where('segment', $segment);
        }

        $this->applyFinancialDateAndPaymentFilters($query, $startDate, $endDate, $paymentStatus);
        $this->applyOrderSearch($query, $search);

        $orders = $query->get();
        $filename = 'pnj-prime-laporan-keuangan-blu-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No. Invoice',
                'Kode Pesanan',
                'Tanggal Transaksi',
                'Pemesan / Instansi',
                'Segmen',
                'Layanan / Produk',
                'Metode Pembayaran',
                'Nominal DPP (Rp)',
                'Diskon B2B (Rp)',
                'Ongkir / Logistik (Rp)',
                'PPN 11% (Rp)',
                'PPh 23 2% (Rp)',
                'e-Meterai (Rp)',
                'Total Tagihan 100% Lunas (Rp)',
                'Status Pembayaran',
                'Waktu Pelunasan',
            ]);

            foreach ($orders as $order) {
                $fin = $this->calculateOrderFinancials($order);
                $customerName = $order->segment === 'b2b'
                    ? ($order->user?->company_name ?: ($order->user?->name ?? '-'))
                    : ($order->user?->name ?? '-');
                $services = $order->items->map(fn ($i) => $i->product?->name)->filter()->implode('; ');
                $inv = $order->invoice;
                $payStatus = match ($inv?->payment_status ?? 'unpaid') {
                    'paid' => 'Lunas 100%',
                    'expired' => 'Kedaluwarsa',
                    default => 'Menunggu Pembayaran',
                };
                $method = ($inv?->payment_method ?? ($order->segment === 'b2b' ? 'va_mandiri_blu' : 'qris')) === 'qris'
                    ? 'QRIS BLU PNJ'
                    : 'VA Mandiri BLU';

                fputcsv($handle, [
                    $inv?->invoice_number ?? 'Belum Terbit',
                    $order->order_code,
                    optional($order->created_at)->format('Y-m-d H:i'),
                    $customerName,
                    strtoupper($order->segment),
                    $services ?: '-',
                    $method,
                    $fin['dpp_net'],
                    $fin['discount_b2b'],
                    $fin['shipping_cost'],
                    $fin['ppn_amount'],
                    $fin['pph23_amount'],
                    $fin['emeterai_amount'],
                    $fin['grand_total'],
                    $payStatus,
                    $inv?->paid_at ? $inv->paid_at->format('Y-m-d H:i') : '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /* =====================================================================
       HELPER INTERNAL BATCH 2A
       ===================================================================== */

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
                ->orWhereHas('category', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$needle]))
                ->orWhereHas('subCategory', fn ($sc) => $sc->whereRaw('LOWER(name) LIKE ?', [$needle]));
        });
    }

    protected function applyFinancialDateAndPaymentFilters($query, string $startDate, string $endDate, string $paymentStatus): void
    {
        if ($startDate !== '') {
            try {
                $query->whereDate('created_at', '>=', Carbon::parse($startDate)->format('Y-m-d'));
            } catch (\Throwable $e) {
                // Abaikan format tanggal tidak valid
            }
        }

        if ($endDate !== '') {
            try {
                $query->whereDate('created_at', '<=', Carbon::parse($endDate)->format('Y-m-d'));
            } catch (\Throwable $e) {
                // Abaikan format tanggal tidak valid
            }
        }

        if ($paymentStatus === 'paid') {
            $query->whereHas('invoice', fn ($i) => $i->where('payment_status', 'paid'));
        } elseif ($paymentStatus === 'unpaid') {
            $query->where('status', '!=', 'dibatalkan')
                ->where(function ($q) {
                    $q->whereDoesntHave('invoice')
                        ->orWhereHas('invoice', fn ($i) => $i->where('payment_status', 'unpaid'));
                });
        } elseif ($paymentStatus === 'expired') {
            $query->whereHas('invoice', fn ($i) => $i->where('payment_status', 'expired'));
        }
    }

    protected function buildProductPayload(Product $product, bool $includeUsage = false): array
    {
        $isLab = $product->order_type === 'lab_reservation';
        $rateUnit = $isLab ? '/ Jam' : '/ Unit';
        $stockUnit = $isLab ? 'Slot / Jam' : 'Unit';

        $orderTypeLabel = match ($product->order_type) {
            'ready_stock' => 'Ready Stock',
            'pre_order' => 'Pre-Order',
            'lab_reservation' => 'Fasilitas Lab',
            default => $product->order_type,
        };

        $trlLabel = match ($product->order_type) {
            'ready_stock' => 'TRL 7 • Siap Kirim',
            'pre_order' => 'TRL 6 • 14 Hari Kerja',
            'lab_reservation' => 'TRL 7 • Reservasi Slot',
            default => 'TRL 6',
        };

        $estimasiLabel = match ($product->order_type) {
            'ready_stock' => 'Ready Stock • Siap Kirim',
            'pre_order' => 'Pre-Order • 14 Hari Kerja',
            'lab_reservation' => 'Reservasi Lab • Terjadwal',
            default => $orderTypeLabel,
        };

        $statusMeta = match ($product->status) {
            'tayang' => ['Tayang di Katalog', 'emerald'],
            'menunggu_kurasi_rtpu' => ['Menunggu Kurasi', 'amber'],
            'menunggu_sk_pimpinan' => ['Menunggu SK Pimpinan', 'sky'],
            'revisi' => ['Perlu Revisi', 'orange'],
            'draft' => ['Arsip / Nonaktif', 'slate'],
            'ditolak' => ['Ditolak', 'rose'],
            default => [$product->status, 'slate'],
        };

        $usageSummary = [
            'total_transactions' => 0,
            'total_quantity' => 0,
            'unit_label' => $isLab ? 'Jam' : 'Unit',
            'history' => [],
        ];

        $hasOrderItems = false;

        if ($includeUsage && $product->relationLoaded('orderItems')) {
            $items = $product->orderItems->sortByDesc('created_at');
            $hasOrderItems = $items->isNotEmpty();
            $usageSummary['total_transactions'] = $items->count();
            $usageSummary['total_quantity'] = (int) $items->sum('quantity');
            $usageSummary['history'] = $items->take(10)->map(function ($oi) use ($isLab) {
                $ord = $oi->order;
                $usr = $ord?->user;
                $isB2b = ($ord?->segment ?? 'b2c') === 'b2b';
                $customerName = $isB2b
                    ? ($usr?->company_name ?: ($usr?->name ?? 'Mitra Industri'))
                    : ($usr?->name ?? 'Pemesan PNJ');
                $customerSub = $isB2b
                    ? ('Mitra B2B • PIC: ' . ($usr?->name ?? '-'))
                    : ($usr?->prodi_unit ?? 'Sivitas PNJ');

                $ordStatusLabel = match ($ord?->status) {
                    'selesai' => 'Selesai',
                    'diproses' => 'Diproses',
                    'siap_diambil' => 'Siap Diambil',
                    'menunggu_pembayaran' => 'Menunggu Bayar',
                    'menunggu_verifikasi' => 'Menunggu Verifikasi',
                    'dibatalkan' => 'Dibatalkan',
                    default => $ord?->status ?? '-',
                };

                $qtyLabel = $isLab
                    ? ($oi->quantity . ' Jam' . ($ord?->booking_slot ? ' (' . $ord->booking_slot . ')' : ''))
                    : ($oi->quantity . ' Unit');

                return [
                    'order_code' => $ord?->order_code ?? '-',
                    'customer_name' => $customerName,
                    'customer_sub' => $customerSub,
                    'segment' => strtoupper($ord?->segment ?? 'B2C'),
                    'date_label' => optional($ord?->booking_date ?? $oi->created_at)->translatedFormat('d M Y') ?? '-',
                    'qty_label' => $qtyLabel,
                    'status' => $ord?->status ?? 'menunggu_verifikasi',
                    'status_label' => $ordStatusLabel,
                    'subtotal' => (float) $oi->subtotal,
                ];
            })->values()->all();
        }

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'description' => $product->description ?: 'Belum ada deskripsi teknis tertulis untuk produk ini.',
            'order_type' => $product->order_type,
            'order_type_label' => $orderTypeLabel,
            'trl_label' => $trlLabel,
            'estimasi_label' => $estimasiLabel,
            'unit_id' => $product->unit_id,
            'unit_name' => $product->unit?->name ?? '-',
            'unit_code' => $product->unit?->code ?? '-',
            'category_id' => $product->category_id,
            'category_name' => $product->category?->name ?? '-',
            'category_code' => $product->category?->code ?? '-',
            'sub_category_id' => $product->sub_category_id,
            'sub_category_name' => $product->subCategory?->name ?? '-',
            'submitter_name' => $product->submitter?->name ?? 'Admin Unit PNJ',
            'submitter_unit' => $product->submitter?->prodi_unit ?? ($product->unit?->name ?? 'UPA-RTPU PNJ'),
            'hpp' => (float) $product->hpp,
            'price_b2c' => (float) $product->price_b2c,
            'price_b2b' => (float) $product->price_b2b,
            'rate_unit' => $rateUnit,
            'stock' => (int) $product->stock,
            'stock_unit' => $stockUnit,
            'show_price' => (bool) $product->show_price,
            'image_url' => $product->resolved_image_url,
            'image_filename' => $product->image_path ? basename($product->image_path) : null,
            'video_url' => $product->video_url ?: '',
            'watch_video_url' => $product->resolved_watch_video_url,
            'status' => $product->status,
            'status_label' => $statusMeta[0],
            'status_tone' => $statusMeta[1],
            'curation_notes' => $product->curation_notes ?: 'Terverifikasi standar mutu dan tarif resmi BLU Politeknik Negeri Jakarta.',
            'updated_at_label' => optional($product->updated_at)->translatedFormat('d M Y') ?? '-',
            'created_at_label' => optional($product->created_at)->translatedFormat('d M Y, H:i') . ' WIB',
            'has_order_items' => $hasOrderItems,
            'usage' => $usageSummary,
            'approve_url' => route('admin.rtpu.kurasi.approve', $product),
            'reject_url' => route('admin.rtpu.kurasi.reject', $product),
            'update_url' => route('admin.rtpu.katalog.update', $product),
            'toggle_price_url' => route('admin.rtpu.katalog.toggle-price', $product),
            'toggle_status_url' => route('admin.rtpu.katalog.toggle-status', $product),
            'destroy_url' => route('admin.rtpu.katalog.destroy', $product),
        ];
    }

    protected function generateRtpuProductCode(string $unitCode, string $orderType): string
    {
        $prefix = $orderType === 'lab_reservation' ? 'LAB' : 'PRD';
        $unitSlug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $unitCode), 0, 3) ?: 'PNJ');
        $seq = (Product::max('id') ?? 0) + 1;

        do {
            $candidate = sprintf('%s-%s-%03d', $prefix, $unitSlug, $seq);
            $seq++;
        } while (Product::where('code', $candidate)->exists());

        return $candidate;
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
        return '8801' . now()->format('Ymd') . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    }

    protected function appendAdminNote(?string $existing, string $newNote): string
    {
        $stamp = '[' . now()->format('d/m/Y H:i') . ' WIB] ' . trim($newNote);
        $existing = trim((string) $existing);

        return $existing === '' ? $stamp : $existing . "\n" . $stamp;
    }

    /* =====================================================================
       BATCH 2B — MENU 4: VALIDASI MITRA (KYC) (FRAME 07)
       ===================================================================== */

    /**
     * Sinkronisasi ringan akun Mitra dari tabel `mitra_eksternal` (registrasi baru) ke `users`
     * agar selalu tampil dan dapat diverifikasi oleh Admin RTPU.
     */
    protected function syncRegisteredMitraToPortalUsers(): void
    {
        if (! Schema::hasTable('mitra_eksternal')) {
            return;
        }

        $eksternals = MitraEksternal::with('user')->get();
        foreach ($eksternals as $me) {
            $email = $me->user?->email;
            if (! $email) {
                continue;
            }

            $mappedKyc = match ($me->status_verifikasi_dokumen) {
                'terverif' => 'approved',
                'ditolak' => 'rejected',
                default => 'pending',
            };

            PortalUser::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $me->nama_pic ?: $me->nama_perusahaan,
                    'password' => $me->user->password ?: Hash::make('password'),
                    'role' => 'mitra',
                    'phone' => $me->no_telepon,
                    'address' => $me->alamat_perusahaan,
                    'company_name' => $me->nama_perusahaan,
                    'nib' => $me->nomor_identitas_lembaga,
                    'npwp' => $me->npwp_perusahaan,
                    'kyc_status' => $mappedKyc,
                ]
            );
        }
    }

    /**
     * Halaman Validasi Mitra Industri (KYC) — Split View Daftar & Panel Inspeksi Dokumen.
     */
    public function validasiMitra(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();
        $this->syncRegisteredMitraToPortalUsers();

        $statusFilter = trim((string) $request->query('status', 'semua'));
        $search = trim((string) $request->query('q', ''));
        $selectedId = (int) $request->query('selected', 0);

        $kpis = [
            'pending' => PortalUser::whereIn('role', ['mitra', 'b2b'])->where('kyc_status', 'pending')->count(),
            'approved' => PortalUser::whereIn('role', ['mitra', 'b2b'])->where('kyc_status', 'approved')->count(),
            'rejected' => PortalUser::whereIn('role', ['mitra', 'b2b'])->where('kyc_status', 'rejected')->count(),
            'total' => PortalUser::whereIn('role', ['mitra', 'b2b'])->count(),
        ];

        $query = PortalUser::query()
            ->whereIn('role', ['mitra', 'b2b'])
            ->orderByRaw("CASE kyc_status WHEN 'pending' THEN 1 WHEN 'rejected' THEN 2 WHEN 'approved' THEN 3 ELSE 4 END")
            ->latest('updated_at');

        if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
            $query->where('kyc_status', $statusFilter);
        }

        if ($search !== '') {
            $needle = '%' . Str::lower($search) . '%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(COALESCE(company_name, \'\')) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(npwp, \'\')) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(nib, \'\')) LIKE ?', [$needle]);
            });
        }

        $mitras = $query->get();

        // Petakan metadata dokumen dari tabel `mitra_eksternal` jika tersedia berdasarkan email
        $mitraDocsByEmail = [];
        if (Schema::hasTable('mitra_eksternal') && $mitras->isNotEmpty()) {
            $emails = $mitras->pluck('email')->filter()->all();
            $legacyUsers = User::whereIn('email', $emails)->with('mitraEksternal')->get();
            foreach ($legacyUsers as $lu) {
                if ($lu->mitraEksternal) {
                    $mitraDocsByEmail[Str::lower($lu->email)] = $lu->mitraEksternal;
                }
            }
        }

        $sessionNotes = session('rtpu_kyc_notes', []);
        $mitraPayloads = [];
        foreach ($mitras as $m) {
            $me = $mitraDocsByEmail[Str::lower($m->email)] ?? null;
            $mitraPayloads[$m->id] = $this->buildMitraKycPayload($m, $me, $sessionNotes[$m->id] ?? null);
        }

        $activeMitraId = $selectedId > 0 && isset($mitraPayloads[$selectedId])
            ? $selectedId
            : ($mitras->first()?->id ?? null);

        return view('admin-rtpu.validasi-mitra', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'mitras' => $mitras,
                'mitraPayloads' => $mitraPayloads,
                'activeMitraId' => $activeMitraId,
                'kpis' => $kpis,
                'statusFilter' => $statusFilter,
                'search' => $search,
            ]
        ));
    }

    /**
     * Setujui & Verifikasi KYC Mitra B2B secara nyata ke PostgreSQL.
     */
    public function approveMitra(Request $request, PortalUser $user): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        if (! in_array($user->role, ['mitra', 'b2b'], true)) {
            return back()->with('error', 'Akun yang dipilih bukan akun Mitra Industri B2B.');
        }

        $validated = $request->validate([
            'approval_note' => ['nullable', 'string', 'max:500'],
        ]);

        $noteText = trim((string) ($validated['approval_note'] ?? ''));
        $finalNote = $noteText !== ''
            ? 'Disetujui oleh ' . $portalUser->name . ': ' . $noteText
            : 'Dokumen legalitas (KTP PIC, NPWP, & NIB) diverifikasi lengkap oleh ' . $portalUser->name . '.';

        DB::transaction(function () use ($user, $finalNote) {
            $user->update(['kyc_status' => 'approved']);

            if (Schema::hasTable('mitra_eksternal')) {
                $legacyUser = User::where('email', $user->email)->first();
                if ($legacyUser && $legacyUser->mitraEksternal) {
                    $legacyUser->mitraEksternal->update([
                        'status_verifikasi_dokumen' => 'terverif',
                        'catatan_verifikasi' => Str::limit($finalNote, 250, ''),
                    ]);
                }
            }
        });

        $notes = session('rtpu_kyc_notes', []);
        $notes[$user->id] = [
            'status' => 'approved',
            'note' => $finalNote,
            'updated_at' => now()->translatedFormat('d M Y, H:i') . ' WIB',
        ];
        session(['rtpu_kyc_notes' => $notes]);

        $companyLabel = $user->company_name ?: $user->name;

        return redirect()
            ->route('admin.rtpu.validasi-mitra', ['selected' => $user->id])
            ->with('success', "Mitra Industri \"{$companyLabel}\" berhasil diverifikasi dan disetujui (KYC Terverifikasi).");
    }

    /**
     * Tolak / Minta Perbaikan KYC Mitra B2B dengan catatan alasan wajib.
     */
    public function rejectMitra(Request $request, PortalUser $user): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        if (! in_array($user->role, ['mitra', 'b2b'], true)) {
            return back()->with('error', 'Akun yang dipilih bukan akun Mitra Industri B2B.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'rejection_reason.required' => 'Catatan alasan penolakan / perbaikan KYC wajib diisi.',
            'rejection_reason.min' => 'Catatan alasan penolakan minimal 10 karakter agar jelas bagi PIC Mitra.',
        ]);

        $reason = trim($validated['rejection_reason']);
        $finalNote = 'PERLU PERBAIKAN / DITOLAK (' . $portalUser->name . '): ' . $reason;

        DB::transaction(function () use ($user, $finalNote) {
            $user->update(['kyc_status' => 'rejected']);

            if (Schema::hasTable('mitra_eksternal')) {
                $legacyUser = User::where('email', $user->email)->first();
                if ($legacyUser && $legacyUser->mitraEksternal) {
                    $legacyUser->mitraEksternal->update([
                        'status_verifikasi_dokumen' => 'ditolak',
                        'catatan_verifikasi' => Str::limit($finalNote, 250, ''),
                    ]);
                }
            }
        });

        $notes = session('rtpu_kyc_notes', []);
        $notes[$user->id] = [
            'status' => 'rejected',
            'note' => $finalNote,
            'updated_at' => now()->translatedFormat('d M Y, H:i') . ' WIB',
        ];
        session(['rtpu_kyc_notes' => $notes]);

        $companyLabel = $user->company_name ?: $user->name;

        return redirect()
            ->route('admin.rtpu.validasi-mitra', ['selected' => $user->id])
            ->with('success', "Pengajuan KYC \"{$companyLabel}\" ditandai Ditolak / Perlu Perbaikan beserta catatan resmi.");
    }

    protected function resolvePublicStorageDoc(?string $path): ?array
    {
        $clean = trim((string) ($path ?? ''));
        if ($clean === '') {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', $clean), '/');
        $storageRelative = str_starts_with($normalized, 'storage/') ? $normalized : ('storage/' . $normalized);

        if (! is_file(public_path($storageRelative))) {
            return null;
        }

        $ext = strtolower(pathinfo($storageRelative, PATHINFO_EXTENSION));

        return [
            'url' => asset($storageRelative),
            'filename' => basename($storageRelative),
            'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true),
            'is_pdf' => $ext === 'pdf',
        ];
    }

    protected function buildMitraKycPayload(PortalUser $mitra, ?MitraEksternal $me, ?array $sessionNote): array
    {
        $catatanRaw = (string) ($me?->catatan_verifikasi ?? '');
        $nibPath = null;
        $profilPath = null;

        if ($catatanRaw !== '') {
            if (preg_match('/NIB:([^|\s]+)/', $catatanRaw, $mNib)) {
                $nibPath = $mNib[1];
            }
            if (preg_match('/Profil:([^|\s]+)/', $catatanRaw, $mProf)) {
                $profilPath = $mProf[1];
            }
        }

        $ktpDoc = $this->resolvePublicStorageDoc($me?->dokumen_ktp);
        $npwpDoc = $this->resolvePublicStorageDoc($me?->dokumen_npwp);
        $nibDoc = $this->resolvePublicStorageDoc($nibPath);
        $profilDoc = $this->resolvePublicStorageDoc($profilPath);

        $nikValue = $me?->nomor_identitas_lembaga
            ?: ($mitra->nim_nip ?: ('3276' . str_pad((string) ($mitra->id * 10293847), 12, '0', STR_PAD_LEFT)));
        $npwpValue = $mitra->npwp ?: ($me?->npwp_perusahaan ?: '-');
        $nibValue = $mitra->nib ?: '-';
        $hasDemoKyc = $mitra->nib || $mitra->npwp;

        $statusMeta = match ($mitra->kyc_status) {
            'approved' => ['Terverifikasi', 'emerald'],
            'rejected' => ['Ditolak / Perlu Perbaikan', 'rose'],
            default => ['Menunggu Verifikasi', 'amber'],
        };

        $ordersCount = $mitra->orders()->count();

        return [
            'id' => $mitra->id,
            'reg_code' => sprintf('KYC-PNJ-2026-%03d', $mitra->id),
            'company_name' => $mitra->company_name ?: $mitra->name,
            'pic_name' => $mitra->name,
            'email' => $mitra->email,
            'phone' => $mitra->phone ?: ($me?->no_telepon ?: '-'),
            'address' => $mitra->address ?: ($me?->alamat_perusahaan ?: 'Belum dilengkapi'),
            'nik' => $nikValue,
            'npwp' => $npwpValue,
            'nib' => $nibValue,
            'kyc_status' => $mitra->kyc_status,
            'status_label' => $statusMeta[0],
            'status_tone' => $statusMeta[1],
            'registered_at' => optional($mitra->created_at)->translatedFormat('d M Y') ?? '-',
            'updated_at' => optional($mitra->updated_at)->translatedFormat('d M Y, H:i') . ' WIB',
            'orders_count' => $ordersCount,
            'note' => $sessionNote['note'] ?? ($catatanRaw !== '' && ! str_starts_with($catatanRaw, '2FA:') ? $catatanRaw : null),
            'note_updated_at' => $sessionNote['updated_at'] ?? null,
            'docs' => [
                'ktp' => [
                    'title' => 'Foto KTP Penanggung Jawab (PIC)',
                    'file' => $ktpDoc,
                    'fallback_status' => $hasDemoKyc ? 'Dokumen Terlampir (Data Demo)' : 'Belum Diunggah',
                    'is_demo' => ! $ktpDoc && $hasDemoKyc,
                ],
                'npwp' => [
                    'title' => 'Kartu / Dokumen NPWP Badan',
                    'file' => $npwpDoc,
                    'fallback_status' => $npwpValue !== '-' ? 'Dokumen Terlampir (Data Demo)' : 'Belum Diunggah',
                    'is_demo' => ! $npwpDoc && $npwpValue !== '-',
                ],
                'nib' => [
                    'title' => 'Dokumen Nomor Induk Berusaha (NIB)',
                    'file' => $nibDoc,
                    'fallback_status' => $nibValue !== '-' ? 'Dokumen Terlampir (Data Demo)' : 'Opsional — Belum Diunggah',
                    'is_demo' => ! $nibDoc && $nibValue !== '-',
                ],
                'profil' => [
                    'title' => 'Profil Perusahaan (PDF)',
                    'file' => $profilDoc,
                    'fallback_status' => 'Opsional — Belum Diunggah',
                    'is_demo' => false,
                ],
            ],
            'approve_url' => route('admin.rtpu.validasi-mitra.approve', $mitra),
            'reject_url' => route('admin.rtpu.validasi-mitra.reject', $mitra),
        ];
    }

    /* =====================================================================
       BATCH 2B — MENU 5: PUSAT PESAN & NEGO ONGKIR B2B (FRAME 08)
       ===================================================================== */

    protected function defaultPusatPesanThreads(): array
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
                'original_expedition' => 'JNE Trucking Standard',
                'adjusted_shipping' => 450000,
                'selected_expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                'last_message' => 'Budi Santoso: "Baik Pak, apakah ongkir kargo pihak ketiga sudah termasuk packing kayu?"',
                'time_label' => 'Baru saja',
                'date_label' => 'Hari ini, 28 Oktober 2026',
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
     * Eksekusi operasi baca-validasi-tulis pada file JSON thread bersama di bawah kunci eksklusif (LOCK_EX)
     * agar request ganda bersamaan (race condition) terserialisasi dengan aman.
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

    protected function recordDeletedThreadId(string $threadId): void
    {
        $deleted = $this->readSharedJsonFile($this->rtpuDeletedThreadsFilePath());
        $list = is_array($deleted) ? array_values(array_unique(array_filter($deleted, 'is_string'))) : [];
        if (! in_array($threadId, $list, true)) {
            $list[] = $threadId;
            $this->writeSharedJsonFile($this->rtpuDeletedThreadsFilePath(), $list);
        }
    }

    /**
     * Deduplikasi 5 detik + idempotency `client_msg_id` untuk pesan teks dan kartu penyesuaian ongkir.
     */
    protected function isDuplicateThreadMessage(
        array $thread,
        string $type,
        string $sender,
        string $body,
        ?string $clientMsgId,
        ?float $shippingCost = null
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

        if ($type === 'shipping_adjustment') {
            return ($last['type'] ?? '') === 'shipping_adjustment'
                && $shippingCost !== null
                && abs((float) ($last['new_cost'] ?? -1) - $shippingCost) < 0.01;
        }

        return ($last['type'] ?? '') === $type
            && ($last['sender'] ?? '') === $sender
            && trim((string) ($last['body'] ?? '')) === trim($body);
    }

    protected function getPusatPesanThreads(): array
    {
        $path = $this->rtpuThreadsFilePath();
        $threads = $this->readSharedJsonFile($path);
        if ($threads === null) {
            $threads = $this->defaultPusatPesanThreads();
            $this->savePusatPesanThreads($threads);
        }

        return $threads;
    }

    protected function savePusatPesanThreads(array $threads): void
    {
        $this->writeSharedJsonFile($this->rtpuThreadsFilePath(), $threads);
    }

    protected function defaultPusatPesanLogs(): array
    {
        return [
            [
                'ref_code' => '#INV-ADJ-ONGKIR-2026-092',
                'order_code' => '#ORD-B2B-2026-092',
                'company' => 'PT Inovasi Teknologi Nusantara',
                'expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                'original_cost' => 1250000,
                'new_cost' => 450000,
                'savings' => 800000,
                'admin_name' => 'Hendra Kusuma, S.T.',
                'timestamp' => '28 Okt 2026, 10:46 WIB',
            ],
            [
                'ref_code' => '#INV-ADJ-ONGKIR-2026-089',
                'order_code' => '#ORD-B2B-2026-089',
                'company' => 'PT Wijaya Karya Beton Tbk',
                'expedition' => 'Kargo Rekanan / Ekspedisi Pihak Ketiga',
                'original_cost' => 1600000,
                'new_cost' => 650000,
                'savings' => 950000,
                'admin_name' => 'Hendra Kusuma, S.T.',
                'timestamp' => '28 Okt 2026, 09:30 WIB',
            ],
            [
                'ref_code' => '#INV-ADJ-ONGKIR-2026-081',
                'order_code' => '#ORD-B2B-2026-081',
                'company' => 'PT Astra Otoparts Divisi R&D',
                'expedition' => 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)',
                'original_cost' => 450000,
                'new_cost' => 0,
                'savings' => 450000,
                'admin_name' => 'Hendra Kusuma, S.T.',
                'timestamp' => '27 Okt 2026, 14:12 WIB',
            ],
        ];
    }

    protected function getPusatPesanLogs(): array
    {
        $logs = $this->readSharedJsonFile($this->rtpuNegoLogsFilePath());
        if (! is_array($logs)) {
            $logs = $this->defaultPusatPesanLogs();
            $this->savePusatPesanLogs($logs);
        }

        return $logs;
    }

    protected function savePusatPesanLogs(array $logs): void
    {
        $this->writeSharedJsonFile($this->rtpuNegoLogsFilePath(), $logs);
    }

    /**
     * Halaman Pusat Pesan & Nego Ongkir B2B — Layout 3 Kolom Proporsional (Frame 08).
     */
    public function pusatPesan(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();
        $threads = $this->getPusatPesanThreads();
        $negoLogs = $this->getPusatPesanLogs();

        $rawTab = trim((string) $request->query('tab', 'aktif'));
        $tab = in_array($rawTab, ['aktif', 'nego_ongkir', 'selesai'], true) ? $rawTab : 'aktif';
        $requestedThread = trim((string) $request->query('thread', ''));
        $search = trim((string) $request->query('q', ''));

        $activeCount = collect($threads)->filter(fn ($t) => ($t['status'] ?? '') !== 'selesai')->count();
        $negoCount = collect($threads)->filter(fn ($t) => ($t['status'] ?? '') === 'nego_ongkir')->count();
        $resolvedCount = collect($threads)->filter(fn ($t) => ($t['status'] ?? '') === 'selesai')->count();

        $filteredThreads = collect($threads)->filter(function ($t) use ($tab, $search) {
            $status = (string) ($t['status'] ?? 'nego_ongkir');
            if ($tab === 'aktif' && $status === 'selesai') {
                return false;
            }
            if ($tab === 'nego_ongkir' && $status !== 'nego_ongkir') {
                return false;
            }
            if ($tab === 'selesai' && $status !== 'selesai') {
                return false;
            }
            if ($search !== '') {
                $hay = Str::lower(($t['company'] ?? '') . ' ' . ($t['order_code'] ?? '') . ' ' . ($t['pic'] ?? '') . ' ' . ($t['product_summary'] ?? ''));
                if (! str_contains($hay, Str::lower($search))) {
                    return false;
                }
            }

            return true;
        })->all();

        $activeThreadId = ($requestedThread !== '' && isset($threads[$requestedThread]))
            ? $requestedThread
            : array_key_first($filteredThreads);
        $activeThread = ($activeThreadId !== null && isset($threads[$activeThreadId]))
            ? $threads[$activeThreadId]
            : null;

        return view('admin-rtpu.pusat-pesan', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'threads' => $filteredThreads,
                'activeThread' => $activeThread,
                'negoLogs' => $negoLogs,
                'activeTab' => $tab,
                'activeCount' => $activeCount,
                'negoCount' => $negoCount,
                'resolvedCount' => $resolvedCount,
                'search' => $search,
            ]
        ));
    }

    /**
     * Kirim balasan pesan teks ke Mitra B2B pada thread aktif (tersimpan persisten di JSON bersama dengan LOCK_EX & deduplikasi 5 detik).
     */
    public function sendPesan(Request $request): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $validated = $request->validate([
            'thread_id' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'min:2', 'max:1500'],
            'client_msg_id' => ['nullable', 'string', 'max:120'],
        ], [
            'message.required' => 'Pesan balasan tidak boleh kosong.',
            'message.min' => 'Pesan balasan minimal 2 karakter.',
        ]);

        $threadId = $validated['thread_id'];
        $body = trim($validated['message']);
        $senderLabel = 'Admin RTPU (' . $portalUser->name . ')';
        $clientMsgId = trim((string) ($validated['client_msg_id'] ?? ''));

        $result = $this->withRtpuThreadsLock(function () use ($threadId, $body, $senderLabel, $clientMsgId) {
            $threads = $this->getPusatPesanThreads();

            if (! isset($threads[$threadId])) {
                return ['status' => 'not_found'];
            }

            if ($this->isDuplicateThreadMessage($threads[$threadId], 'admin', $senderLabel, $body, $clientMsgId)) {
                return [
                    'status' => 'duplicate',
                    'company' => $threads[$threadId]['company'] ?? 'Mitra B2B',
                    'thread_status' => $threads[$threadId]['status'] ?? 'aktif',
                ];
            }

            $threads[$threadId]['messages'][] = [
                'type' => 'admin',
                'sender' => $senderLabel,
                'time' => now()->format('H:i') . ' WIB',
                'sent_at' => time(),
                'client_msg_id' => $clientMsgId !== '' ? $clientMsgId : (string) Str::uuid(),
                'body' => $body,
            ];
            $threads[$threadId]['last_message'] = 'Anda: "' . Str::limit($body, 55) . '"';
            $threads[$threadId]['time_label'] = 'Baru saja';

            $updatedThread = $threads[$threadId];
            unset($threads[$threadId]);
            $threads = [$threadId => $updatedThread] + $threads;

            $this->savePusatPesanThreads($threads);

            return [
                'status' => 'saved',
                'company' => $updatedThread['company'] ?? 'Mitra B2B',
                'thread_status' => $updatedThread['status'] ?? 'aktif',
            ];
        });

        if (($result['status'] ?? '') === 'not_found') {
            return back()->with('error', 'Thread percakapan mitra tidak ditemukan.');
        }

        $redirectTab = ($result['thread_status'] ?? '') === 'selesai' ? 'selesai' : 'aktif';

        return redirect()
            ->route('admin.rtpu.pusat-pesan', ['tab' => $redirectTab, 'thread' => $threadId])
            ->with('success', 'Pesan berhasil dikirim ke ' . ($result['company'] ?? 'Mitra B2B') . '.');
    }

    /**
     * Terbitkan Penyesuaian Tarif Ongkir Manual pada thread B2B aktif (LOCK_EX + deduplikasi 5 detik + ACC resmi checkout).
     */
    public function adjustShipping(Request $request): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $allowedExpeditions = [
            'Kargo Rekanan / Ekspedisi Pihak Ketiga',
            'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)',
        ];

        $validated = $request->validate([
            'thread_id' => ['required', 'string', 'max:120'],
            'expedition' => ['required', Rule::in($allowedExpeditions)],
            'new_shipping_cost' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
            'client_msg_id' => ['nullable', 'string', 'max:120'],
        ], [
            'expedition.required' => 'Pilih ekspedisi alternatif terlebih dahulu.',
            'expedition.in' => 'Opsi ekspedisi alternatif tidak valid. Pilih Kargo Rekanan / Ekspedisi Pihak Ketiga atau Ambil Mandiri.',
            'new_shipping_cost.required' => 'Tarif ongkir baru wajib diisi.',
            'new_shipping_cost.numeric' => 'Tarif ongkir baru harus berupa angka yang valid.',
            'new_shipping_cost.min' => 'Tarif ongkir tidak boleh bernilai negatif.',
        ]);

        $threadId = $validated['thread_id'];
        $isSelfPickup = $validated['expedition'] === 'Ambil Mandiri (Self Pick-Up di Gedung RTPU PNJ Depok)';
        $newCost = $isSelfPickup ? 0.0 : (float) $validated['new_shipping_cost'];
        $noteText = trim((string) ($validated['notes'] ?? ''));
        $clientMsgId = trim((string) ($validated['client_msg_id'] ?? ''));

        $displayExpedition = $isSelfPickup
            ? 'Ambil Mandiri — Gedung RTPU PNJ Depok'
            : 'Kargo Rekanan / Ekspedisi Pihak Ketiga';
        $defaultNote = $isSelfPickup
            ? 'Tarif Rp 0 — Pembeli mengambil langsung di Gedung RTPU PNJ Depok (bebas biaya ekspedisi).'
            : 'Tarif ongkir khusus ekspedisi pihak ketiga diterbitkan melalui konsol Admin RTPU BLU PNJ.';

        $result = $this->withRtpuThreadsLock(function () use (
            $portalUser,
            $validated,
            $threadId,
            $isSelfPickup,
            $newCost,
            $noteText,
            $clientMsgId,
            $displayExpedition,
            $defaultNote
        ) {
            $threads = $this->getPusatPesanThreads();

            if (! isset($threads[$threadId])) {
                return ['status' => 'not_found'];
            }

            if ($this->isDuplicateThreadMessage($threads[$threadId], 'shipping_adjustment', '', '', $clientMsgId, $newCost)) {
                return [
                    'status' => 'duplicate',
                    'ref_code' => $threads[$threadId]['approved_ref_code'] ?? '#INV-ADJ-ONGKIR',
                    'company' => $threads[$threadId]['company'] ?? 'Mitra B2B',
                ];
            }

            $originalCost = (float) ($threads[$threadId]['original_shipping'] ?? 0);
            $savings = max(0, $originalCost - $newCost);
            $logs = $this->getPusatPesanLogs();
            $refSuffix = substr(preg_replace('/[^0-9]/', '', (string) ($threads[$threadId]['order_code'] ?? '')), -3) ?: '099';
            $refCode = '#INV-ADJ-ONGKIR-' . now()->format('Y') . '-' . $refSuffix . '-' . str_pad((string) (count($logs) + 1), 2, '0', STR_PAD_LEFT);
            $finalNote = $noteText !== '' ? $noteText : $defaultNote;

            $threads[$threadId]['messages'][] = [
                'type' => 'shipping_adjustment',
                'ref_code' => $refCode,
                'status_badge' => 'Disetujui Admin RTPU',
                'new_cost' => $newCost,
                'savings' => $savings,
                'expedition' => $displayExpedition,
                'note' => $finalNote,
                'time' => now()->format('H:i') . ' WIB',
                'sent_at' => time(),
                'client_msg_id' => $clientMsgId !== '' ? $clientMsgId : (string) Str::uuid(),
            ];
            $threads[$threadId]['status'] = 'tarif_disesuaikan';
            $threads[$threadId]['approval_status'] = 'approved';
            $threads[$threadId]['adjusted_shipping'] = $newCost;
            $threads[$threadId]['approved_ref_code'] = $refCode;
            $threads[$threadId]['approved_expedition_option'] = $isSelfPickup ? 'ambil_mandiri' : 'kargo_rekanan';
            $threads[$threadId]['approved_at'] = now()->toIso8601String();
            $threads[$threadId]['approved_at_label'] = now()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';
            $threads[$threadId]['approved_note'] = $finalNote;
            $threads[$threadId]['selected_expedition'] = $validated['expedition'];
            $threads[$threadId]['last_message'] = $isSelfPickup
                ? 'Penyesuaian ongkir disetujui: Rp 0 (Ambil Mandiri — Gedung RTPU PNJ Depok)'
                : 'Penyesuaian ongkir disetujui: Rp ' . number_format($newCost, 0, ',', '.');
            $threads[$threadId]['time_label'] = 'Baru saja';
            unset($threads[$threadId]['resolved_at'], $threads[$threadId]['resolved_at_label'], $threads[$threadId]['resolved_by']);

            $updatedThread = $threads[$threadId];
            unset($threads[$threadId]);
            $threads = [$threadId => $updatedThread] + $threads;

            $this->savePusatPesanThreads($threads);

            array_unshift($logs, [
                'ref_code' => $refCode,
                'order_code' => $updatedThread['order_code'],
                'company' => $updatedThread['company'],
                'expedition' => $validated['expedition'],
                'original_cost' => $originalCost,
                'new_cost' => $newCost,
                'savings' => $savings,
                'admin_name' => $portalUser->name,
                'timestamp' => now()->translatedFormat('d M Y, H:i') . ' WIB',
            ]);
            $this->savePusatPesanLogs($logs);

            return [
                'status' => 'saved',
                'ref_code' => $refCode,
                'company' => $updatedThread['company'] ?? 'Mitra B2B',
            ];
        });

        if (($result['status'] ?? '') === 'not_found') {
            return back()->with('error', 'Thread percakapan mitra tidak ditemukan.');
        }

        $refCode = $result['ref_code'] ?? '#INV-ADJ-ONGKIR';
        $company = $result['company'] ?? 'Mitra B2B';

        return redirect()
            ->route('admin.rtpu.pusat-pesan', ['tab' => 'aktif', 'thread' => $threadId])
            ->with('success', "Penyesuaian tarif ongkir ({$refCode}) sebesar Rp " . number_format($newCost, 0, ',', '.') . " ({$displayExpedition}) berhasil disetujui & diterbitkan untuk {$company}.");
    }

    /**
     * Tandai thread diskusi sebagai Selesai (tersinkron ke JSON bersama & Portal Mitra).
     */
    public function resolveThread(Request $request): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $validated = $request->validate([
            'thread_id' => ['required', 'string', 'max:120'],
        ]);

        $threadId = $validated['thread_id'];

        $result = $this->withRtpuThreadsLock(function () use ($threadId, $portalUser) {
            $threads = $this->getPusatPesanThreads();
            if (! isset($threads[$threadId])) {
                return ['status' => 'not_found'];
            }

            $currentStatus = (string) ($threads[$threadId]['status'] ?? 'nego_ongkir');
            if ($currentStatus !== 'selesai') {
                $threads[$threadId]['previous_status'] = $currentStatus;
            }
            $threads[$threadId]['status'] = 'selesai';
            $threads[$threadId]['resolved_at'] = now()->toIso8601String();
            $threads[$threadId]['resolved_at_label'] = now()->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';
            $threads[$threadId]['resolved_by'] = $portalUser->name;
            $threads[$threadId]['time_label'] = 'Selesai';

            $this->savePusatPesanThreads($threads);

            return [
                'status' => 'saved',
                'company' => $threads[$threadId]['company'] ?? 'Mitra B2B',
            ];
        });

        if (($result['status'] ?? '') === 'not_found') {
            return back()->with('error', 'Thread percakapan mitra tidak ditemukan.');
        }

        return redirect()
            ->route('admin.rtpu.pusat-pesan', ['tab' => 'selesai', 'thread' => $threadId])
            ->with('success', 'Diskusi bersama ' . ($result['company'] ?? 'Mitra B2B') . ' telah ditandai selesai.');
    }

    /**
     * Buka kembali thread diskusi yang sebelumnya berstatus Selesai.
     */
    public function reopenThread(Request $request): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'thread_id' => ['required', 'string', 'max:120'],
        ]);

        $threadId = $validated['thread_id'];

        $result = $this->withRtpuThreadsLock(function () use ($threadId) {
            $threads = $this->getPusatPesanThreads();
            if (! isset($threads[$threadId])) {
                return ['status' => 'not_found'];
            }

            $prev = (string) ($threads[$threadId]['previous_status'] ?? '');
            if ($prev === '' || $prev === 'selesai') {
                $prev = ($threads[$threadId]['approval_status'] ?? '') === 'pending'
                    ? 'nego_ongkir'
                    : (($threads[$threadId]['adjusted_shipping'] ?? null) !== null ? 'tarif_disesuaikan' : 'nego_ongkir');
            }

            $threads[$threadId]['status'] = $prev;
            $threads[$threadId]['time_label'] = 'Dibuka kembali';
            unset($threads[$threadId]['resolved_at'], $threads[$threadId]['resolved_at_label'], $threads[$threadId]['resolved_by']);

            $updatedThread = $threads[$threadId];
            unset($threads[$threadId]);
            $threads = [$threadId => $updatedThread] + $threads;

            $this->savePusatPesanThreads($threads);

            return [
                'status' => 'saved',
                'company' => $updatedThread['company'] ?? 'Mitra B2B',
            ];
        });

        if (($result['status'] ?? '') === 'not_found') {
            return back()->with('error', 'Thread percakapan mitra tidak ditemukan.');
        }

        return redirect()
            ->route('admin.rtpu.pusat-pesan', ['tab' => 'aktif', 'thread' => $threadId])
            ->with('success', 'Diskusi bersama ' . ($result['company'] ?? 'Mitra B2B') . ' berhasil dibuka kembali.');
    }

    /**
     * Hapus thread percakapan dari penyimpanan JSON bersama (membersihkan chat uji coba/arsip).
     */
    public function deleteThread(Request $request): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'thread_id' => ['required', 'string', 'max:120'],
            'return_tab' => ['nullable', Rule::in(['aktif', 'nego_ongkir', 'selesai'])],
        ]);

        $threadId = $validated['thread_id'];
        $returnTab = $validated['return_tab'] ?? 'aktif';

        $result = $this->withRtpuThreadsLock(function () use ($threadId) {
            $threads = $this->getPusatPesanThreads();
            if (! isset($threads[$threadId])) {
                return ['status' => 'not_found'];
            }

            $company = $threads[$threadId]['company'] ?? $threadId;
            $orderCode = $threads[$threadId]['order_code'] ?? '';
            unset($threads[$threadId]);

            $this->savePusatPesanThreads($threads);
            $this->recordDeletedThreadId($threadId);

            return [
                'status' => 'deleted',
                'company' => $company,
                'order_code' => $orderCode,
            ];
        });

        if (($result['status'] ?? '') === 'not_found') {
            return redirect()
                ->route('admin.rtpu.pusat-pesan', ['tab' => $returnTab])
                ->with('error', 'Thread percakapan tidak ditemukan atau sudah dihapus.');
        }

        return redirect()
            ->route('admin.rtpu.pusat-pesan', ['tab' => $returnTab])
            ->with('success', 'Diskusi ' . trim(($result['company'] ?? '') . ' ' . ($result['order_code'] ?? '')) . ' berhasil dihapus.');
    }

    /* =====================================================================
       BATCH 2B — MENU 6: MASTER DATA (FRAME 09) — CRUD NYATA POSTGRESQL
       ===================================================================== */

    /**
     * Halaman Manajemen Master Data (Unit Pengelola, Kategori, & Sub-Kategori).
     */
    public function masterData(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $activeSection = trim((string) $request->query('section', 'semua'));
        $categoryFilter = $request->query('category_id');
        $search = trim((string) $request->query('q', ''));

        $units = Unit::withCount('products')->orderBy('id')->get();
        $categories = Category::withCount(['subCategories', 'products'])->orderBy('id')->get();

        $subQuery = SubCategory::with('category')->withCount('products')->orderBy('id');
        if ($categoryFilter) {
            $subQuery->where('category_id', $categoryFilter);
        }
        $subCategories = $subQuery->get();

        $counters = [
            'units' => Unit::count(),
            'categories' => Category::count(),
            'sub_categories' => SubCategory::count(),
            'products' => Product::count(),
        ];

        return view('admin-rtpu.master-data', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'units' => $units,
                'categories' => $categories,
                'subCategories' => $subCategories,
                'counters' => $counters,
                'activeSection' => $activeSection,
                'selectedCategoryId' => $categoryFilter,
                'search' => $search,
            ]
        ));
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:units,code'],
            'name' => ['required', 'string', 'max:120'],
        ], [
            'code.required' => 'Kode unit pengelola wajib diisi.',
            'code.unique' => 'Kode unit pengelola sudah terdaftar.',
            'name.required' => 'Nama unit / jurusan wajib diisi.',
        ]);

        $unit = Unit::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Unit pengelola \"{$unit->name}\" ({$unit->code}) berhasil ditambahkan ke Master Data.");
    }

    public function updateUnit(Request $request, Unit $unit): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('units', 'code')->ignore($unit->id)],
            'name' => ['required', 'string', 'max:120'],
        ], [
            'code.required' => 'Kode unit pengelola wajib diisi.',
            'code.unique' => 'Kode unit pengelola sudah digunakan unit lain.',
            'name.required' => 'Nama unit / jurusan wajib diisi.',
        ]);

        $unit->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Data unit pengelola \"{$unit->name}\" ({$unit->code}) berhasil diperbarui.");
    }

    public function destroyUnit(Unit $unit): RedirectResponse
    {
        $this->resolvePortalUser();

        $productCount = $unit->products()->count();
        if ($productCount > 0) {
            return back()->with(
                'error',
                "Penghapusan ditolak: Unit \"{$unit->name}\" ({$unit->code}) masih digunakan oleh {$productCount} produk/fasilitas di katalog. Pindahkan produk terkait terlebih dahulu."
            );
        }

        $name = $unit->name;
        $code = $unit->code;
        $unit->delete();

        return back()->with('success', "Unit pengelola \"{$name}\" ({$code}) berhasil dihapus dari Master Data.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:categories,code'],
            'name' => ['required', 'string', 'max:100'],
        ], [
            'code.required' => 'Kode kategori produk wajib diisi.',
            'code.unique' => 'Kode kategori produk sudah terdaftar.',
            'name.required' => 'Nama kategori produk wajib diisi.',
        ]);

        $category = Category::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Kategori produk \"{$category->name}\" ({$category->code}) berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('categories', 'code')->ignore($category->id)],
            'name' => ['required', 'string', 'max:100'],
        ], [
            'code.required' => 'Kode kategori produk wajib diisi.',
            'code.unique' => 'Kode kategori sudah digunakan kategori lain.',
            'name.required' => 'Nama kategori produk wajib diisi.',
        ]);

        $category->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Kategori produk \"{$category->name}\" ({$category->code}) berhasil diperbarui.");
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $this->resolvePortalUser();

        $subCount = $category->subCategories()->count();
        $productCount = $category->products()->count();

        if ($subCount > 0 || $productCount > 0) {
            return back()->with(
                'error',
                "Penghapusan ditolak: Kategori \"{$category->name}\" ({$category->code}) masih memiliki {$subCount} sub-kategori dan {$productCount} produk/fasilitas terkait."
            );
        }

        $name = $category->name;
        $code = $category->code;
        $category->delete();

        return back()->with('success', "Kategori produk \"{$name}\" ({$code}) berhasil dihapus dari Master Data.");
    }

    public function storeSubCategory(Request $request): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:25', 'unique:sub_categories,code'],
            'name' => ['required', 'string', 'max:120'],
        ], [
            'category_id.required' => 'Kategori induk wajib dipilih.',
            'category_id.exists' => 'Kategori induk tidak valid.',
            'code.required' => 'Kode sub-kategori wajib diisi.',
            'code.unique' => 'Kode sub-kategori sudah terdaftar.',
            'name.required' => 'Nama sub-kategori wajib diisi.',
        ]);

        $subCategory = SubCategory::create([
            'category_id' => $validated['category_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Sub-kategori \"{$subCategory->name}\" ({$subCategory->code}) berhasil ditambahkan.");
    }

    public function updateSubCategory(Request $request, SubCategory $subCategory): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:25', Rule::unique('sub_categories', 'code')->ignore($subCategory->id)],
            'name' => ['required', 'string', 'max:120'],
        ], [
            'category_id.required' => 'Kategori induk wajib dipilih.',
            'code.required' => 'Kode sub-kategori wajib diisi.',
            'code.unique' => 'Kode sub-kategori sudah digunakan sub-kategori lain.',
            'name.required' => 'Nama sub-kategori wajib diisi.',
        ]);

        $subCategory->update([
            'category_id' => $validated['category_id'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
        ]);

        return back()->with('success', "Sub-kategori \"{$subCategory->name}\" ({$subCategory->code}) berhasil diperbarui.");
    }

    public function destroySubCategory(SubCategory $subCategory): RedirectResponse
    {
        $this->resolvePortalUser();

        $productCount = $subCategory->products()->count();
        if ($productCount > 0) {
            return back()->with(
                'error',
                "Penghapusan ditolak: Sub-kategori \"{$subCategory->name}\" ({$subCategory->code}) masih digunakan oleh {$productCount} produk/fasilitas di katalog."
            );
        }

        $name = $subCategory->name;
        $code = $subCategory->code;
        $subCategory->delete();

        return back()->with('success', "Sub-kategori \"{$name}\" ({$code}) berhasil dihapus dari Master Data.");
    }

    /* =====================================================================
       BATCH 2B — MENU 7: PENGATURAN ADMIN & KONFIGURASI BLU (FRAME 10)
       ===================================================================== */

    protected function loadBluConfig(): array
    {
        $defaults = [
            'ppn_rate' => 11,
            'pph23_rate' => 2,
            'emeterai_fee' => 10000,
            'va_mandiri_account' => '157-00-0987654-3 (RPL 019 PNJ BLU Mandiri)',
            'payment_scheme' => '100% Lunas (Tanpa Uang Muka)',
            'updated_at' => null,
        ];

        if (! Schema::hasTable('pengaturan_sistem')) {
            return array_merge($defaults, session('rtpu_blu_config', []));
        }

        $rows = PengaturanSistem::whereIn('nama_kunci', [
            'tarif_ppn_blu',
            'tarif_pph23_blu',
            'biaya_emeterai_blu',
            'rekening_va_mandiri_blu',
        ])->get()->keyBy('nama_kunci');

        if ($rows->isEmpty()) {
            return array_merge($defaults, session('rtpu_blu_config', []));
        }

        $latestUpdated = $rows->max('updated_at');

        return [
            'ppn_rate' => isset($rows['tarif_ppn_blu']) ? (float) $rows['tarif_ppn_blu']->nilai : $defaults['ppn_rate'],
            'pph23_rate' => isset($rows['tarif_pph23_blu']) ? (float) $rows['tarif_pph23_blu']->nilai : $defaults['pph23_rate'],
            'emeterai_fee' => isset($rows['biaya_emeterai_blu']) ? (float) $rows['biaya_emeterai_blu']->nilai : $defaults['emeterai_fee'],
            'va_mandiri_account' => isset($rows['rekening_va_mandiri_blu']) ? trim((string) $rows['rekening_va_mandiri_blu']->keterangan) : $defaults['va_mandiri_account'],
            'payment_scheme' => $defaults['payment_scheme'],
            'updated_at' => $latestUpdated ? Carbon::parse($latestUpdated)->translatedFormat('d M Y, H:i') . ' WIB' : null,
        ];
    }

    /**
     * Halaman Pengaturan Sistem, Profil Admin RTPU, RBAC Staf, Parameter BLU & Status Integrasi API.
     */
    public function pengaturan(Request $request): View
    {
        $portalUser = $this->resolvePortalUser();

        $roleFilter = trim((string) $request->query('role', 'semua'));
        $search = trim((string) $request->query('q', ''));

        $staffQuery = PortalUser::query()
            ->whereIn('role', ['admin_rtpu', 'admin_p3m', 'pimpinan_rtpu', 'direktur'])
            ->orderByRaw("CASE role WHEN 'admin_rtpu' THEN 1 WHEN 'pimpinan_rtpu' THEN 2 WHEN 'admin_p3m' THEN 3 WHEN 'direktur' THEN 4 ELSE 5 END")
            ->orderBy('name');

        if (in_array($roleFilter, ['admin_rtpu', 'admin_p3m', 'pimpinan_rtpu', 'direktur'], true)) {
            $staffQuery->where('role', $roleFilter);
        }

        if ($search !== '') {
            $needle = '%' . Str::lower($search) . '%';
            $staffQuery->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(nim_nip, \'\')) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(prodi_unit, \'\')) LIKE ?', [$needle]);
            });
        }

        $staffUsers = $staffQuery->get();

        // Cocokkan status aktif dari tabel `user` (auth) berdasarkan email
        $legacyStatusByEmail = User::whereIn('email', $staffUsers->pluck('email')->all())
            ->pluck('status_akun', 'email')
            ->mapWithKeys(fn ($val, $key) => [Str::lower($key) => $val])
            ->all();

        $bluConfig = $this->loadBluConfig();
        $totalInternalUsers = PortalUser::whereIn('role', ['admin_rtpu', 'admin_p3m', 'pimpinan_rtpu', 'direktur'])->count();

        return view('admin-rtpu.pengaturan', array_merge(
            $this->sharedLayoutData($portalUser),
            [
                'staffUsers' => $staffUsers,
                'legacyStatusByEmail' => $legacyStatusByEmail,
                'totalInternalUsers' => $totalInternalUsers,
                'bluConfig' => $bluConfig,
                'roleFilter' => $roleFilter,
                'search' => $search,
            ]
        ));
    }

    /**
     * Perbarui Profil Admin RTPU aktif secara nyata ke tabel `users` & `user`.
     */
    public function updateProfil(Request $request): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();
        $authUser = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($portalUser->id),
                Rule::unique('user', 'email')->ignore($authUser?->id_pengguna, 'id_pengguna'),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'prodi_unit' => ['nullable', 'string', 'max:120'],
            'nim_nip' => ['nullable', 'string', 'max:50'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email institusi wajib diisi.',
            'email.email' => 'Format email institusi tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
        ]);

        DB::transaction(function () use ($portalUser, $authUser, $validated) {
            $portalUser->update([
                'name' => trim($validated['name']),
                'email' => trim($validated['email']),
                'phone' => trim((string) ($validated['phone'] ?? '')) ?: $portalUser->phone,
                'prodi_unit' => trim((string) ($validated['prodi_unit'] ?? '')) ?: $portalUser->prodi_unit,
                'nim_nip' => trim((string) ($validated['nim_nip'] ?? '')) ?: $portalUser->nim_nip,
            ]);

            if ($authUser) {
                $authUser->update([
                    'nama_lengkap' => trim($validated['name']),
                    'email' => trim($validated['email']),
                    'no_telepon' => trim((string) ($validated['phone'] ?? '')) ?: $authUser->no_telepon,
                    'saic_id' => trim((string) ($validated['nim_nip'] ?? '')) ?: $authUser->saic_id,
                ]);
            }
        });

        return back()->with('success', 'Profil akun Admin RTPU berhasil diperbarui dan disinkronkan ke basis data.');
    }

    /**
     * Ubah Kata Sandi Admin RTPU aktif dengan validasi current_password & min. 8 karakter.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();
        $authUser = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $existingHash = $authUser?->password ?: $portalUser->password;
        if (! $existingHash || ! Hash::check($validated['current_password'], $existingHash)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }

        DB::transaction(function () use ($portalUser, $authUser, $validated) {
            $portalUser->update(['password' => $validated['password']]);
            if ($authUser) {
                $authUser->update(['password' => $validated['password']]);
            }
        });

        return back()->with('success', 'Kata sandi akun Admin RTPU berhasil diperbarui.');
    }

    /**
     * Simpan Parameter Operasional & Perpajakan BLU ke tabel `pengaturan_sistem`.
     */
    public function updateBluConfig(Request $request): RedirectResponse
    {
        $this->resolvePortalUser();
        $authUser = Auth::user();

        $validated = $request->validate([
            'ppn_rate' => ['required', 'numeric', 'min:0', 'max:25'],
            'pph23_rate' => ['required', 'numeric', 'min:0', 'max:15'],
            'emeterai_fee' => ['required', 'numeric', 'min:0', 'max:100000'],
            'va_mandiri_account' => ['required', 'string', 'max:180'],
        ], [
            'ppn_rate.required' => 'Tarif PPN BLU wajib diisi.',
            'pph23_rate.required' => 'Tarif PPh 23 wajib diisi.',
            'emeterai_fee.required' => 'Nominal bea e-Meterai wajib diisi.',
            'va_mandiri_account.required' => 'Nomor rekening VA Mandiri BLU wajib diisi.',
        ]);

        if (Schema::hasTable('pengaturan_sistem')) {
            $now = now();
            $updaterId = $authUser?->id_pengguna;

            $entries = [
                'tarif_ppn_blu' => [
                    'kategori' => 'pajak',
                    'nilai' => (float) $validated['ppn_rate'],
                    'dasar_hukum' => 'UU HPP No. 7 Tahun 2021 — PPN Standar BLU PNJ',
                    'keterangan' => 'Tarif PPN resmi (%) untuk transaksi komersial B2C & B2B 100% Lunas.',
                ],
                'tarif_pph23_blu' => [
                    'kategori' => 'pajak',
                    'nilai' => (float) $validated['pph23_rate'],
                    'dasar_hukum' => 'PMK PPh Pasal 23 — Jasa Pengujian & Reservasi Lab B2B',
                    'keterangan' => 'Tarif pemotongan PPh 23 (%) untuk layanan jasa dan fasilitas lab B2B.',
                ],
                'biaya_emeterai_blu' => [
                    'kategori' => 'pajak',
                    'nilai' => (float) $validated['emeterai_fee'],
                    'dasar_hukum' => 'UU Bea Meterai No. 10 Tahun 2020',
                    'keterangan' => 'Biaya bea e-Meterai otomatis (Rp) untuk dokumen invoice & BAST B2B.',
                ],
                'rekening_va_mandiri_blu' => [
                    'kategori' => 'operasional',
                    'nilai' => 100,
                    'dasar_hukum' => 'SK Rektor PNJ — Rekening Penerimaan Kas BLU 100% Lunas',
                    'keterangan' => trim($validated['va_mandiri_account']),
                ],
            ];

            DB::transaction(function () use ($entries, $updaterId, $now) {
                foreach ($entries as $key => $data) {
                    PengaturanSistem::updateOrCreate(
                        ['nama_kunci' => $key],
                        array_merge($data, [
                            'status_berlaku' => 'aktif',
                            'updated_by' => $updaterId,
                            'updated_at' => $now,
                        ])
                    );
                }
            });
        }

        session([
            'rtpu_blu_config' => [
                'ppn_rate' => (float) $validated['ppn_rate'],
                'pph23_rate' => (float) $validated['pph23_rate'],
                'emeterai_fee' => (float) $validated['emeterai_fee'],
                'va_mandiri_account' => trim($validated['va_mandiri_account']),
                'payment_scheme' => '100% Lunas (Tanpa Uang Muka)',
                'updated_at' => now()->translatedFormat('d M Y, H:i') . ' WIB',
            ],
        ]);

        return back()->with('success', 'Parameter perpajakan & rekening resmi Kas BLU (Skema 100% Lunas) berhasil disimpan.');
    }

    /**
     * Tambah Pengguna Internal Baru (Staf / Pimpinan) ke tabel `users` & sinkron ke tabel `user`.
     */
    public function storeStaffUser(Request $request): RedirectResponse
    {
        $this->resolvePortalUser();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:150',
                'regex:/@pnj\.ac\.id$/i',
                'unique:users,email',
                'unique:user,email',
            ],
            'nim_nip' => ['nullable', 'digits:18'],
            'phone' => ['required', 'string', 'max:20'],
            'prodi_unit' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in(['admin_rtpu', 'admin_p3m', 'pimpinan_rtpu', 'direktur'])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'email.required' => 'Email institusi wajib diisi.',
            'email.email' => 'Format email institusi tidak valid.',
            'email.regex' => 'Email pengguna internal wajib menggunakan domain resmi @pnj.ac.id.',
            'email.unique' => 'Email institusi tersebut sudah terdaftar dalam sistem.',
            'nim_nip.digits' => 'NIP Pegawai harus terdiri dari tepat 18 digit angka.',
            'phone.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'role.required' => 'Peran (Role) internal wajib dipilih.',
            'role.in' => 'Peran (Role) internal tidak valid.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi awal minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi awal tidak cocok.',
        ]);

        $cleanEmail = Str::lower(trim($validated['email']));
        $cleanName = trim($validated['name']);
        $cleanPhone = Str::limit(preg_replace('/[^0-9+]/', '', $validated['phone']) ?: $validated['phone'], 20, '');
        $cleanNip = ! empty($validated['nim_nip']) ? trim((string) $validated['nim_nip']) : null;

        $defaultUnit = match ($validated['role']) {
            'admin_rtpu' => 'UPA-RTPU Politeknik Negeri Jakarta',
            'admin_p3m' => 'P3M Politeknik Negeri Jakarta',
            'pimpinan_rtpu' => 'Pimpinan UPA-RTPU PNJ',
            'direktur' => 'Direktorat Politeknik Negeri Jakarta',
            default => 'Politeknik Negeri Jakarta',
        };
        $cleanUnit = trim((string) ($validated['prodi_unit'] ?? '')) ?: $defaultUnit;

        $legacyRole = match ($validated['role']) {
            'admin_rtpu' => 'rtpu',
            'admin_p3m' => 'p3m',
            'pimpinan_rtpu', 'direktur' => 'pimpinan',
            default => 'rtpu',
        };

        $staff = DB::transaction(function () use ($cleanName, $cleanEmail, $cleanNip, $cleanPhone, $cleanUnit, $validated, $legacyRole) {
            $portal = PortalUser::create([
                'name' => $cleanName,
                'email' => $cleanEmail,
                'email_verified_at' => now(),
                'password' => $validated['password'],
                'role' => $validated['role'],
                'nim_nip' => $cleanNip,
                'prodi_unit' => $cleanUnit,
                'phone' => $cleanPhone,
                'address' => 'Kampus PNJ Depok',
                'kyc_status' => 'approved',
            ]);

            $ssoPrefix = strtoupper($legacyRole);
            User::create([
                'sso_id' => 'SSO-' . $ssoPrefix . '-' . str_pad((string) $portal->id, 3, '0', STR_PAD_LEFT),
                'auth_provider' => 'sso_pnj',
                'saic_id' => $cleanNip,
                'email' => $cleanEmail,
                'password' => $validated['password'],
                'nama_lengkap' => $cleanName,
                'no_telepon' => $cleanPhone,
                'role' => $legacyRole,
                'status_akun' => 'aktif',
            ]);

            return $portal;
        });

        return back()->with('success', "Pengguna internal \"{$staff->name}\" ({$staff->email}) berhasil ditambahkan dengan status aktif.");
    }

    /**
     * Toggle aman status akses staf internal (`aktif` <-> `nonaktif`) tanpa menonaktifkan akun sendiri.
     */
    public function toggleStaffStatus(Request $request, PortalUser $user): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        if ($user->id === $portalUser->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Admin RTPU yang sedang aktif digunakan.');
        }

        $legacyUser = User::where('email', $user->email)->first();
        if (! $legacyUser) {
            return back()->with('error', 'Akun pengguna internal ini belum terhubung pada tabel autentikasi.');
        }

        $nextStatus = $legacyUser->status_akun === 'aktif' ? 'nonaktif' : 'aktif';
        $legacyUser->update(['status_akun' => $nextStatus]);

        $statusLabel = $nextStatus === 'aktif' ? 'diaktifkan kembali' : 'dinonaktifkan sementara';

        return back()->with('success', "Status akses pengguna \"{$user->name}\" berhasil {$statusLabel}.");
    }
}
