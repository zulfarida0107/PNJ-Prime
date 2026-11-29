<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\Order;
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
        $pendingKycCount = PortalUser::where('role', 'mitra')->where('kyc_status', 'pending')->count();

        return [
            'portalUser' => $portalUser,
            'pendingOrdersCount' => $pendingOrdersCount,
            'pendingB2cCount' => $pendingB2cCount,
            'pendingB2bCount' => $pendingB2bCount,
            'pendingCurationCount' => $pendingCurationCount,
            'pendingKycCount' => $pendingKycCount,
        ];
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

        return [
            'id' => $order->id,
            'order_code' => $order->order_code,
            'segment' => $order->segment,
            'order_type' => $order->order_type,
            'status' => $order->status,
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
            'invoice_number' => $inv?->invoice_number ?? $this->generateInvoiceNumber($order),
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

        DB::transaction(function () use ($order, $action, $validated) {
            if ($action === 'approve') {
                if (! $order->invoice) {
                    $dpp = (float) $order->items->sum('subtotal');
                    $ppn = round($dpp * 0.11, 2);
                    $grandTotal = $dpp + $ppn;

                    Invoice::create([
                        'invoice_number' => $this->generateInvoiceNumber($order),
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
                $order->update([
                    'status' => 'siap_diambil',
                    'notes' => $this->appendAdminNote($order->notes, $validated['admin_note'] ?? 'Pesanan B2C telah selesai diproses unit dan siap diambil/digunakan.'),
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

        $messages = [
            'approve' => "Pesanan B2C {$order->order_code} berhasil diverifikasi dan invoice resmi diterbitkan.",
            'mark_paid_process' => "Pembayaran pesanan {$order->order_code} terkonfirmasi lunas 100% dan status diperbarui menjadi Diproses.",
            'mark_ready' => "Pesanan {$order->order_code} ditandai Siap Diambil oleh pemesan.",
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

        $invoiceNumber = $order->invoice?->invoice_number ?? $this->generateInvoiceNumber($order);
        $vaNumber = $order->invoice?->va_number ?? $this->generateVaNumber($order);
        $dueAt = Carbon::parse($validated['due_at'])->endOfDay();

        DB::transaction(function () use (
            $order,
            $invoiceNumber,
            $grossSubtotal,
            $discountAmount,
            $shippingCost,
            $ppnAmount,
            $pph23Amount,
            $emeteraiAmount,
            $grandTotal,
            $vaNumber,
            $validated,
            $dueAt
        ) {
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
                    'payment_status' => $order->invoice?->payment_status === 'paid' ? 'paid' : 'unpaid',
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

        foreach ($orders as $ord) {
            $fin = $this->calculateOrderFinancials($ord);
            $totalDpp += $fin['dpp_net'];
            $totalPpn += $fin['ppn_amount'];
            $totalPph23 += $fin['pph23_amount'];
            $totalEmeterai += $fin['emeterai_amount'];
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
            'total_gross_value' => $orders->sum(fn (Order $o) => $this->computeOrderValue($o)),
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
            'waiting' => Product::whereIn('status', ['menunggu_kurasi_rtpu', 'menunggu_sk_pimpinan'])->count(),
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
            $query->whereIn('status', ['menunggu_kurasi_rtpu', 'menunggu_sk_pimpinan']);
        } elseif (in_array($statusFilter, ['revisi', 'ditolak', 'tayang', 'draft'], true)) {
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
     * Setujui & Tayangkan Produk ke Katalog Publik & Mitra (Modal 04a).
     */
    public function approveKurasi(Request $request, Product $product): RedirectResponse
    {
        $portalUser = $this->resolvePortalUser();

        $validated = $request->validate([
            'show_price' => ['nullable', 'boolean'],
            'curation_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $showPrice = $request->boolean('show_price', true);
        $noteInput = trim((string) ($validated['curation_notes'] ?? ''));
        $approvalNote = $noteInput !== ''
            ? 'Disetujui & ditayangkan oleh ' . $portalUser->name . ': ' . $noteInput
            : 'Disetujui & ditayangkan oleh Admin RTPU (' . $portalUser->name . '). Produk kini aktif di Katalog Publik & Mitra.';

        $product->update([
            'status' => 'tayang',
            'show_price' => $showPrice,
            'curation_notes' => $this->appendAdminNote($product->curation_notes, $approvalNote),
        ]);

        return back()->with(
            'success',
            "Produk \"{$product->name}\" ({$product->code}) berhasil disetujui dan kini tayang di Katalog Publik & Mitra PNJ Prime."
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
            'menunggu_sk_pimpinan' => ['Menunggu Pengesahan', 'sky'],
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

    protected function generateInvoiceNumber(Order $order): string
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

    protected function appendAdminNote(?string $existing, string $newNote): string
    {
        $stamp = '[' . now()->format('d/m/Y H:i') . ' WIB] ' . trim($newNote);
        $existing = trim((string) $existing);

        return $existing === '' ? $stamp : $existing . "\n" . $stamp;
    }
}
