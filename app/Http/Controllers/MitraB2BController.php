<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\MitraEksternal;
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
     * Katalog Produk & Layanan Riset B2B dengan filter dinamis dan tarif komersial price_b2b.
     */
    public function katalog(Request $request): View
    {
        $mitra = $this->resolveMitraUser();

        $searchQuery = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $categoryId = $request->query('category_id');
        $subCategoryId = $request->query('sub_category_id');
        $orderType = $request->query('order_type');

        $units = Unit::query()->orderBy('name')->get();
        $categories = Category::query()->orderBy('id')->get();
        $subCategories = SubCategory::query()->with('category')->orderBy('name')->get();

        $query = Product::query()
            ->with(['unit', 'category', 'subCategory'])
            ->where('status', 'tayang');

        if ($unitId) {
            $query->where('unit_id', $unitId);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($subCategoryId) {
            $query->where('sub_category_id', $subCategoryId);
        }

        if ($orderType && in_array($orderType, ['ready_stock', 'pre_order', 'lab_reservation'], true)) {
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
        $totalPublishedCount = Product::query()->where('status', 'tayang')->count();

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
     * Halaman detail produk / layanan riset B2B beserta simulasi pajak komersial (PPN 11%, PPh 23, e-Meterai, BAST).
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

        $relatedProducts = Product::query()
            ->with(['unit', 'category'])
            ->where('status', 'tayang')
            ->where('id', '!=', $item->id)
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$item->category_id])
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

        return view('mitra.detail', [
            'mitra' => $mitra,
            'product' => $item,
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

        return view('mitra.profil', [
            'mitra' => $mitra,
            'mitraEksternal' => $mitraEksternal,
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

        return redirect()
            ->route('b2b.profil')
            ->with('success', 'Profil kontak PIC dan alamat penagihan perusahaan berhasil diperbarui.');
    }

    /**
     * Halaman Checkout Ready Stock B2B (Jalur Pengiriman Otomatis & Jalur Manual/Nego Ongkir).
     */
    public function checkoutReadyStock(Request $request, string $product): View
    {
        $mitra = $this->resolveMitraUser();
        $item = $this->resolvePublishedProduct($product, 'ready_stock');
        $maxStock = max(1, (int) $item->stock);
        $initialQty = max(1, min((int) $request->query('qty', 1), $maxStock));
        $initialMode = $request->query('mode') === 'manual' ? 'manual' : 'otomatis';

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
        $defaultAutoShipping = 250000.0;
        $taxBreakdown = $this->calculateCommercialTaxBreakdown(
            $unitPrice * $initialQty,
            $defaultAutoShipping,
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
            'taxBreakdown' => $taxBreakdown,
            'activeOrder' => $activeOrder,
            'activeFinancials' => $activeFinancials,
            'activeMeta' => $activeMeta,
            'initialModal' => (string) $request->query('modal', ''),
            'searchQuery' => trim((string) $request->query('q', '')),
        ]);
    }

    /**
     * Proses simpan pesanan Ready Stock B2B (Jalur Otomatis maupun Jalur Manual/Nego Ongkir) ke orders, order_items, dan invoices.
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
            'courier_option' => ['required', Rule::in(['jne_jtr', 'kargo_rekanan', 'ambil_mandiri'])],
            'shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:50000000'],
            'pic_name' => ['required', 'string', 'max:120'],
            'pic_phone' => ['required', 'string', 'max:30'],
            'pic_email' => ['required', 'email', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'drop_point' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:250'],
            'nego_reference' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', Rule::in(['va_mandiri_blu', 'qris'])],
        ], [
            'quantity.required' => 'Jumlah pemesanan wajib diisi.',
            'quantity.max' => "Jumlah melebihi stok gudang tersedia ({$maxQty} unit).",
            'pic_name.required' => 'Nama PIC penerima wajib diisi.',
            'pic_phone.required' => 'Nomor telepon PIC wajib diisi.',
            'pic_email.required' => 'Email notifikasi pengiriman wajib diisi.',
            'shipping_address.required' => 'Alamat lengkap pengiriman wajib diisi.',
        ]);

        $qty = (int) $validated['quantity'];
        $shippingMode = $validated['shipping_mode'];
        $courierOption = $validated['courier_option'];
        $paymentMethod = $validated['payment_method'] ?? 'va_mandiri_blu';

        if ($courierOption === 'ambil_mandiri') {
            $shippingCost = 0.0;
            $courierLabel = 'Ambil Mandiri (Self Pick-Up Gedung RTPU PNJ Depok)';
        } elseif ($shippingMode === 'manual') {
            $shippingCost = round((float) ($validated['shipping_cost'] ?? 450000), 2);
            $courierLabel = 'Kargo Rekanan / Tarif Manual Nego RTPU';
        } else {
            // Tarif ekspedisi otomatis berjenjang berdasarkan jumlah unit
            $shippingCost = $qty >= 10 ? 450000.0 : ($qty >= 5 ? 350000.0 : 250000.0);
            $courierLabel = 'JNE Trucking (JTR) - Kargo Presisi Otomatis';
        }

        $unitPrice = (float) $item->price_b2b;
        $dpp = round($unitPrice * $qty, 2);
        $isServiceOrLab = $this->isServiceOrLabProduct($item);
        $tax = $this->calculateCommercialTaxBreakdown($dpp, $shippingCost, 0.0, $isServiceOrLab);

        $orderNoteLines = array_filter([
            '[JALUR_PENGIRIMAN: ' . strtoupper($shippingMode) . ' | ' . $courierLabel . ']',
            '[PIC_PENERIMA: ' . $validated['pic_name'] . ' (' . $validated['pic_phone'] . ' / ' . $validated['pic_email'] . ')]',
            ! empty($validated['drop_point']) ? '[DROP_POINT: ' . trim($validated['drop_point']) . ']' : null,
            ! empty($validated['nego_reference']) ? '[NOTA_NEGO: ' . trim($validated['nego_reference']) . ']' : null,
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
                'invoice_number' => $this->generateInvoiceNumber($createdOrder),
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

        $modalTarget = $shippingMode === 'manual' ? 'va' : 'proforma';

        if ($request->expectsJson()) {
            $inv = $order->invoice;

            return response()->json([
                'message' => 'Pesanan Ready Stock B2B berhasil dibuat.',
                'order_id' => $order->id,
                'order_code' => $order->order_code,
                'invoice_number' => $inv->invoice_number,
                'va_number' => $inv->va_number,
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
    public function pesananDetail(Request $request, string $order): View
    {
        $mitra = $this->resolveMitraUser();
        $ord = $this->resolveMitraOrder($order);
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
            $qrCode = $ord->invoice->qr_pass_code
                ?? ('QR-PNJ-B2B-' . str_pad((string) $ord->id, 4, '0', STR_PAD_LEFT));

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

        if ($request->expectsJson()) {
            $trxRef = 'TRX-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $ord->id, 4, '0', STR_PAD_LEFT);

            return response()->json([
                'message' => 'Pembayaran 100% Lunas berhasil diverifikasi!',
                'order_id' => $ord->id,
                'order_code' => $ord->order_code,
                'order_status' => $ord->status,
                'invoice_number' => $ord->invoice->invoice_number,
                'va_number' => $ord->invoice->va_number,
                'trx_ref' => $trxRef,
                'paid_at_label' => $ord->invoice->paid_at?->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
                'grand_total' => (float) $ord->invoice->grand_total,
                'detail_url' => route('b2b.pesanan.detail', $ord->id),
            ]);
        }

        return redirect()
            ->route('b2b.pesanan.detail', $ord->id)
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

    protected function generateInvoiceNumber(Order $order): string
    {
        return 'INV-PNJ-' . now()->format('Ymd') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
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
     * Ekstrak metadata terstruktur (jalur pengiriman, BAST, penolakan, & ulasan mitra) dari kolom `orders.notes`.
     */
    protected function parseOrderMetadata(?string $notes): array
    {
        $text = (string) $notes;
        $meta = [
            'shipping_mode' => 'otomatis',
            'courier_label' => 'JNE Trucking (JTR)',
            'bast_number' => null,
            'rejection_reason' => null,
            'review' => null,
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
}
