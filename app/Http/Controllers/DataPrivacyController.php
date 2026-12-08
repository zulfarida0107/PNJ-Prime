<?php

namespace App\Http\Controllers;

use App\Models\DataDeletionRequest;
use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\PortalUser;
use App\Models\User;
use App\Services\DataPrivacyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DataPrivacyController extends Controller
{
    public function __construct(
        protected DataPrivacyService $privacyService
    ) {}

    /**
     * Halaman Privasi Data (UU PDP) untuk Pembeli B2C (Mahasiswa/Dosen) & Mitra B2B Eksternal.
     */
    public function index(Request $request): View
    {
        $segment = $this->resolveSegment($request);
        [$authUser, $portalUser] = $this->resolveAuthorizedContext($segment);

        $pendingRequest = DataDeletionRequest::query()
            ->where('user_id', $portalUser->id)
            ->where('status', DataDeletionRequest::STATUS_PENDING)
            ->latest('created_at')
            ->first();

        $latestRejectedRequest = DataDeletionRequest::query()
            ->where('user_id', $portalUser->id)
            ->where('status', DataDeletionRequest::STATUS_REJECTED)
            ->latest('processed_at')
            ->latest('updated_at')
            ->first();

        $requestHistory = DataDeletionRequest::query()
            ->with('processor')
            ->where('user_id', $portalUser->id)
            ->latest('created_at')
            ->get();

        $txSummary = $this->privacyService->getActiveTransactionsSummary($portalUser, $authUser);

        $commonData = [
            'segment' => $segment,
            'authUser' => $authUser,
            'portalUser' => $portalUser,
            'pendingRequest' => $pendingRequest,
            'latestRejectedRequest' => $latestRejectedRequest,
            'requestHistory' => $requestHistory,
            'txSummary' => $txSummary,
            'storeRoute' => $segment === 'b2b' ? route('b2b.privasi.store') : route('b2c.privasi.store'),
            'cancelRouteName' => $segment === 'b2b' ? 'b2b.privasi.cancel' : 'b2c.privasi.cancel',
            'backRoute' => $segment === 'b2b' ? route('b2b.profil') : route('b2c.pengaturan'),
            'backLabel' => $segment === 'b2b' ? 'Kembali ke Pengaturan Akun & Profil' : 'Kembali ke Pengaturan Akun',
        ];

        if ($segment === 'b2b') {
            return view('mitra.privasi-data', array_merge($commonData, [
                'mitra' => $portalUser,
                'searchQuery' => '',
            ]));
        }

        $unreadNotifCount = Notifikasi::where('id_penerima', $authUser->id_pengguna)
            ->where('is_read', false)
            ->count();

        $unpaidCount = Order::where('user_id', $portalUser->id)
            ->where('segment', 'b2c')
            ->where('status', 'menunggu_pembayaran')
            ->count();

        return view('Mahasiswa atau Dosen (B2C).privasi-data', array_merge($commonData, [
            'unreadNotifCount' => $unreadNotifCount,
            'unpaidCount' => $unpaidCount,
        ]));
    }

    /**
     * Proses pengajuan penghapusan data pribadi (UU PDP) dengan validasi Hash::check password.
     */
    public function store(Request $request): RedirectResponse
    {
        $segment = $this->resolveSegment($request);
        [$authUser, $portalUser] = $this->resolveAuthorizedContext($segment);

        $hasPending = DataDeletionRequest::query()
            ->where('user_id', $portalUser->id)
            ->where('status', DataDeletionRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            return back()->with('error', 'Anda masih memiliki pengajuan penghapusan data yang sedang menunggu verifikasi Admin RTPU.');
        }

        $validated = $request->validate([
            'reason_category' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'confirm_permanent' => ['accepted'],
            'current_password' => ['required', 'string'],
        ], [
            'reason.required' => 'Alasan pengajuan penghapusan data pribadi wajib diisi.',
            'reason.min' => 'Alasan penghapusan minimal 10 karakter agar jelas bagi tim verifikasi Admin RTPU.',
            'reason.max' => 'Alasan penghapusan maksimal 1000 karakter.',
            'confirm_permanent.accepted' => 'Anda wajib mencentang persetujuan bahwa penghapusan bersifat permanen dan akun tidak dapat digunakan kembali.',
            'current_password.required' => 'Konfirmasi kata sandi saat ini wajib diisi.',
        ]);

        $passwordHash = (string) ($authUser->password ?: $portalUser->password);
        if ($passwordHash === '' || ! Hash::check($validated['current_password'], $passwordHash)) {
            return back()
                ->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai. Mohon periksa kembali kata sandi Anda.'])
                ->withInput($request->except('current_password'));
        }

        $category = trim((string) ($validated['reason_category'] ?? ''));
        $detailReason = trim($validated['reason']);
        $combinedReason = ($category !== '' && ! str_starts_with($detailReason, '[' . $category . ']'))
            ? "[{$category}] {$detailReason}"
            : $detailReason;

        DataDeletionRequest::create([
            'user_id' => $portalUser->id,
            'reason' => $combinedReason,
            'status' => DataDeletionRequest::STATUS_PENDING,
        ]);

        $indexRoute = $segment === 'b2b' ? 'b2b.privasi.index' : 'b2c.privasi.index';

        return redirect()
            ->route($indexRoute)
            ->with('success', 'Pengajuan penghapusan data pribadi Anda telah diterima dan kini berstatus Menunggu Verifikasi Admin RTPU.');
    }

    /**
     * Batalkan pengajuan penghapusan data yang masih berstatus pending.
     */
    public function cancel(Request $request, DataDeletionRequest $deletionRequest): RedirectResponse
    {
        $segment = $this->resolveSegment($request);
        [, $portalUser] = $this->resolveAuthorizedContext($segment);

        if ((int) $deletionRequest->user_id !== (int) $portalUser->id) {
            abort(403, 'Anda tidak berwenang membatalkan pengajuan milik pengguna lain.');
        }

        if (! $deletionRequest->isPending()) {
            return back()->with('error', 'Hanya pengajuan berstatus Menunggu Verifikasi yang dapat dibatalkan.');
        }

        $deletionRequest->delete();

        $indexRoute = $segment === 'b2b' ? 'b2b.privasi.index' : 'b2c.privasi.index';

        return redirect()
            ->route($indexRoute)
            ->with('success', 'Pengajuan penghapusan data pribadi Anda telah dibatalkan.');
    }

    protected function resolveSegment(Request $request): string
    {
        return $request->routeIs('b2b.*') ? 'b2b' : 'b2c';
    }

    /**
     * @return array{0: User, 1: PortalUser}
     */
    protected function resolveAuthorizedContext(string $segment): array
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        if (! $authUser instanceof User) {
            abort(403, 'Sesi autentikasi tidak valid.');
        }

        if ($segment === 'b2b') {
            if (! in_array($authUser->role, ['mitra', 'admin'], true)) {
                abort(403, 'Akses ditolak. Halaman ini khusus untuk Mitra Industri B2B.');
            }
        } else {
            if (! in_array($authUser->role, ['mhs', 'dosen', 'admin'], true)) {
                abort(403, 'Akses ditolak. Halaman ini khusus untuk Mahasiswa & Dosen PNJ (B2C).');
            }
        }

        $portalUser = $this->privacyService->resolvePortalUserForAuth($authUser);

        return [$authUser, $portalUser];
    }
}
