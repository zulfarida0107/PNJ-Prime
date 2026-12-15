<?php

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use App\Models\Order;
use App\Models\PortalUser;
use App\Models\Product;
use App\Services\DataPrivacyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AdminRTPUDataPrivacyController extends Controller
{
    public function __construct(
        protected DataPrivacyService $privacyService
    ) {}

    /**
     * Halaman daftar pengajuan penghapusan data pribadi (UU PDP) untuk Admin RTPU.
     */
    public function index(Request $request): View
    {
        $adminPortalUser = $this->resolveAdminPortalUser();

        $statusFilter = trim((string) $request->query('status', 'semua'));
        $search = trim((string) $request->query('q', ''));

        $kpis = [
            'total' => DataDeletionRequest::count(),
            'pending' => DataDeletionRequest::where('status', DataDeletionRequest::STATUS_PENDING)->count(),
            'approved' => DataDeletionRequest::where('status', DataDeletionRequest::STATUS_APPROVED)->count(),
            'rejected' => DataDeletionRequest::where('status', DataDeletionRequest::STATUS_REJECTED)->count(),
        ];

        $query = DataDeletionRequest::query()
            ->with(['user', 'processor'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'rejected' THEN 2 WHEN 'approved' THEN 3 ELSE 4 END")
            ->latest('created_at');

        if (in_array($statusFilter, [
            DataDeletionRequest::STATUS_PENDING,
            DataDeletionRequest::STATUS_APPROVED,
            DataDeletionRequest::STATUS_REJECTED,
        ], true)) {
            $query->where('status', $statusFilter);
        } else {
            $statusFilter = 'semua';
        }

        if ($search !== '') {
            $needle = '%' . Str::lower($search) . '%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(reason) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(admin_notes, '')) LIKE ?", [$needle])
                    ->orWhereHas('user', function ($uq) use ($needle) {
                        $uq->withTrashed()
                            ->where(function ($inner) use ($needle) {
                                $inner->whereRaw('LOWER(name) LIKE ?', [$needle])
                                    ->orWhereRaw('LOWER(email) LIKE ?', [$needle])
                                    ->orWhereRaw("LOWER(COALESCE(company_name, '')) LIKE ?", [$needle]);
                            });
                    });
            });
        }

        $requests = $query->paginate(15)->withQueryString();

        $requestMeta = [];
        foreach ($requests as $item) {
            $targetUser = $item->user;
            if ($targetUser) {
                $txSummary = $this->privacyService->getActiveTransactionsSummary($targetUser);
                $docPaths = $item->isPending()
                    ? $this->privacyService->collectUserDocumentPaths($targetUser)
                    : [];

                $requestMeta[$item->id] = [
                    'role_label' => $this->privacyService->formatRoleLabel($targetUser->role),
                    'tx_summary' => $txSummary,
                    'doc_count' => count($docPaths),
                    'is_anonymized' => $targetUser->anonymized_at !== null || $targetUser->trashed(),
                ];
            } else {
                $requestMeta[$item->id] = [
                    'role_label' => 'Pengguna',
                    'tx_summary' => [
                        'has_active_transactions' => false,
                        'active_orders_count' => 0,
                        'active_lab_count' => 0,
                        'active_legacy_count' => 0,
                        'total_active_count' => 0,
                        'completed_orders_count' => 0,
                        'active_order_codes' => [],
                    ],
                    'doc_count' => 0,
                    'is_anonymized' => true,
                ];
            }
        }

        return view('admin-rtpu.privasi-data', array_merge(
            $this->sharedLayoutData($adminPortalUser),
            [
                'requests' => $requests,
                'requestMeta' => $requestMeta,
                'kpis' => $kpis,
                'statusFilter' => $statusFilter,
                'search' => $search,
            ]
        ));
    }

    /**
     * Setujui pengajuan & lakukan anonimisasi data + penghapusan file KYC/dokumen pribadi.
     */
    public function approve(Request $request, DataDeletionRequest $deletionRequest): RedirectResponse
    {
        $adminPortalUser = $this->resolveAdminPortalUser();

        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'admin_notes.max' => 'Catatan admin maksimal 1000 karakter.',
        ]);

        try {
            $result = $this->privacyService->approveAndAnonymize(
                $deletionRequest,
                $adminPortalUser,
                $validated['admin_notes'] ?? null
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.rtpu.privasi-data', $request->only(['status', 'q']))
                ->with('error', $e->getMessage());
        }

        $fileCount = count($result['deleted_files']);
        $fileMsg = $fileCount > 0
            ? " {$fileCount} berkas dokumen pribadi/KYC berhasil dihapus dari penyimpanan."
            : '';

        return redirect()
            ->route('admin.rtpu.privasi-data')
            ->with('success', "Pengajuan #PDP-{$deletionRequest->id} disetujui. Data pribadi telah dianonimkan ({$result['anonymized_email']}), akun dinonaktifkan, dan catatan invoice BLU tetap terjaga secara anonim.{$fileMsg}");
    }

    /**
     * Tolak pengajuan penghapusan data dengan catatan wajib dari Admin RTPU.
     */
    public function reject(Request $request, DataDeletionRequest $deletionRequest): RedirectResponse
    {
        $adminPortalUser = $this->resolveAdminPortalUser();

        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'admin_notes.required' => 'Catatan alasan penolakan wajib diisi.',
            'admin_notes.min' => 'Catatan alasan penolakan minimal 5 karakter agar jelas bagi pemohon.',
            'admin_notes.max' => 'Catatan alasan penolakan maksimal 1000 karakter.',
        ]);

        try {
            $this->privacyService->rejectRequest(
                $deletionRequest,
                $adminPortalUser,
                $validated['admin_notes']
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->route('admin.rtpu.privasi-data', $request->only(['status', 'q']))
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rtpu.privasi-data')
            ->with('success', "Pengajuan #PDP-{$deletionRequest->id} telah ditolak beserta alasan penolakan untuk pemohon.");
    }

    protected function resolveAdminPortalUser(): PortalUser
    {
        $authUser = Auth::user();

        if (! $authUser || ! in_array($authUser->role, ['rtpu', 'admin'], true)) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Admin RTPU.');
        }

        $portalUser = PortalUser::whereRaw('LOWER(email) = ?', [mb_strtolower((string) $authUser->email)])->first();

        if (! $portalUser) {
            $portalUser = PortalUser::where('email', 'admin.rtpu@pnj.ac.id')->first()
                ?? $this->privacyService->resolvePortalUserForAuth($authUser);
        }

        return $portalUser;
    }

    /**
     * Data badge sidebar yang konsisten dengan layout `admin-rtpu.layouts.app`.
     *
     * @return array<string, mixed>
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
        $pendingPrivacyCount = Schema::hasTable('data_deletion_requests')
            ? DataDeletionRequest::where('status', DataDeletionRequest::STATUS_PENDING)->count()
            : 0;

        return [
            'portalUser' => $portalUser,
            'pendingOrdersCount' => $pendingOrdersCount,
            'pendingB2cCount' => $pendingB2cCount,
            'pendingB2bCount' => $pendingB2bCount,
            'pendingCurationCount' => $pendingCurationCount,
            'pendingKycCount' => $pendingKycCount,
            'pendingNegoCount' => 0,
            'pendingPrivacyCount' => $pendingPrivacyCount,
        ];
    }
}
