<?php

namespace App\Services;

use App\Models\DataDeletionRequest;
use App\Models\MitraEksternal;
use App\Models\Order;
use App\Models\Pesanan;
use App\Models\PortalUser;
use App\Models\ProfilPerorangan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DataPrivacyService
{
    /**
     * Status transaksi pada tabel `orders` yang dianggap masih aktif / berjalan.
     */
    public const ACTIVE_ORDER_STATUSES = [
        'menunggu_verifikasi',
        'menunggu_pembayaran',
        'diproses',
        'siap_diambil',
    ];

    /**
     * Status transaksi pada tabel legacy `pesanan` yang dianggap masih aktif / berjalan.
     */
    public const ACTIVE_LEGACY_PESANAN_STATUSES = [
        'draft',
        'menunggu_dp',
        'menunggu_pelunasan',
        'diproses',
    ];

    /**
     * Petakan akun auth (`user`) ke baris persisten di tabel `users` (`PortalUser`).
     * Jika pengguna belum memiliki baris di tabel `users` (mis. mitra baru daftar KYC),
     * sinkronkan secara aman agar foreign key `data_deletion_requests.user_id` selalu valid.
     */
    public function resolvePortalUserForAuth(User $authUser): PortalUser
    {
        $normalizedEmail = mb_strtolower(trim((string) $authUser->email));

        $existing = PortalUser::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($existing) {
            return $existing;
        }

        $mappedRole = match ($authUser->role) {
            'mitra' => 'mitra',
            'p3m' => 'admin_p3m',
            'rtpu', 'admin' => 'admin_rtpu',
            'pimpinan' => 'pimpinan_rtpu',
            default => 'mahasiswa',
        };

        $mitraEksternal = Schema::hasTable('mitra_eksternal')
            ? MitraEksternal::where('id_user', $authUser->id_pengguna)->first()
            : null;

        $kycStatus = 'approved';
        if ($mappedRole === 'mitra') {
            $kycStatus = match ($mitraEksternal?->status_verifikasi_dokumen) {
                'terverif', 'terverifikasi', 'approved' => 'approved',
                'ditolak', 'rejected' => 'rejected',
                default => 'pending',
            };
        }

        return PortalUser::create([
            'name' => $mitraEksternal?->nama_pic ?: $authUser->nama_lengkap,
            'email' => $authUser->email,
            'password' => $authUser->password ?: Hash::make(Str::random(32)),
            'role' => $mappedRole,
            'nim_nip' => $authUser->saic_id,
            'prodi_unit' => $mappedRole === 'mahasiswa' ? 'Politeknik Negeri Jakarta' : null,
            'phone' => $mitraEksternal?->no_telepon ?: $authUser->no_telepon,
            'address' => $mitraEksternal?->alamat_perusahaan,
            'company_name' => $mitraEksternal?->nama_perusahaan,
            'nib' => $mitraEksternal?->nomor_identitas_lembaga,
            'npwp' => $mitraEksternal?->npwp_perusahaan,
            'kyc_status' => $kycStatus,
        ]);
    }

    /**
     * Cari pasangan baris tabel `user` (autentikasi) berdasarkan `PortalUser`.
     */
    public function findMatchingAuthUser(PortalUser $portalUser): ?User
    {
        if (! Schema::hasTable('user')) {
            return null;
        }

        $email = mb_strtolower(trim((string) $portalUser->email));
        if ($email === '') {
            return null;
        }

        return User::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();
    }

    /**
     * Periksa apakah pengguna masih memiliki pesanan / sewa lab yang aktif (belum selesai).
     *
     * @return array{
     *     has_active_transactions: bool,
     *     active_orders_count: int,
     *     active_lab_count: int,
     *     active_legacy_count: int,
     *     total_active_count: int,
     *     completed_orders_count: int,
     *     active_order_codes: array<int, string>
     * }
     */
    public function getActiveTransactionsSummary(PortalUser $portalUser, ?User $authUser = null): array
    {
        $activeOrders = collect();
        $completedCount = 0;

        if (Schema::hasTable('orders')) {
            $activeOrders = Order::query()
                ->where('user_id', $portalUser->id)
                ->whereIn('status', self::ACTIVE_ORDER_STATUSES)
                ->orderByDesc('created_at')
                ->get(['id', 'order_code', 'order_type', 'status']);

            $completedCount = Order::query()
                ->where('user_id', $portalUser->id)
                ->whereIn('status', ['selesai', 'dibatalkan'])
                ->count();
        }

        $activeLabCount = $activeOrders->where('order_type', 'lab_reservation')->count();
        $activeProductCount = $activeOrders->where('order_type', '!=', 'lab_reservation')->count();
        $activeCodes = $activeOrders->pluck('order_code')->filter()->values()->all();

        $activeLegacyCount = 0;
        $resolvedAuthUser = $authUser ?? $this->findMatchingAuthUser($portalUser);
        if ($resolvedAuthUser && Schema::hasTable('pesanan')) {
            $legacyOrders = Pesanan::query()
                ->where('id_user_pembeli', $resolvedAuthUser->id_pengguna)
                ->whereIn('status_pesanan', self::ACTIVE_LEGACY_PESANAN_STATUSES)
                ->get(['id_pesanan', 'no_invoice']);

            $activeLegacyCount = $legacyOrders->count();
            foreach ($legacyOrders as $legacyOrder) {
                if (! empty($legacyOrder->no_invoice)) {
                    $activeCodes[] = (string) $legacyOrder->no_invoice;
                }
            }
        }

        $totalActive = $activeOrders->count() + $activeLegacyCount;

        return [
            'has_active_transactions' => $totalActive > 0,
            'active_orders_count' => $activeProductCount,
            'active_lab_count' => $activeLabCount,
            'active_legacy_count' => $activeLegacyCount,
            'total_active_count' => $totalActive,
            'completed_orders_count' => $completedCount,
            'active_order_codes' => array_values(array_unique($activeCodes)),
        ];
    }

    /**
     * Kumpulkan seluruh path file fisik dokumen pribadi / legalitas KYC milik pengguna
     * (KTP, NPWP, NIB, Akta, Profil Perusahaan, Foto Profil).
     *
     * @return array<int, string>
     */
    public function collectUserDocumentPaths(PortalUser $portalUser, ?User $authUser = null): array
    {
        $paths = [];

        $pushPath = static function (?string $raw) use (&$paths): void {
            $clean = trim((string) ($raw ?? ''));
            if ($clean === '' || str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
                return;
            }

            $normalized = ltrim(str_replace('\\', '/', $clean), '/');
            if (str_starts_with($normalized, 'storage/')) {
                $normalized = substr($normalized, strlen('storage/'));
            }

            // Hindari path traversal atau penghapusan direktori umum
            if ($normalized !== '' && ! str_contains($normalized, '..')) {
                $paths[] = $normalized;
            }
        };

        // 1. Cek kolom dokumen / foto profil opsional pada tabel `users`
        $optionalUserColumns = [
            'profile_photo_path',
            'avatar',
            'foto_profil',
            'dokumen_ktp',
            'dokumen_npwp',
            'dokumen_nib',
            'dokumen_akta',
            'ktp_path',
            'npwp_path',
            'nib_path',
            'akta_path',
        ];
        foreach ($optionalUserColumns as $col) {
            if (Schema::hasColumn('users', $col)) {
                $pushPath($portalUser->getAttribute($col));
            }
        }

        // 2. Cek dokumen legalitas pada `mitra_eksternal` & `profil_perorangan`
        $resolvedAuthUser = $authUser ?? $this->findMatchingAuthUser($portalUser);
        if ($resolvedAuthUser) {
            if (Schema::hasTable('mitra_eksternal')) {
                $mitra = MitraEksternal::where('id_user', $resolvedAuthUser->id_pengguna)->first();
                if ($mitra) {
                    $pushPath($mitra->dokumen_ktp);
                    $pushPath($mitra->dokumen_npwp);

                    foreach (['dokumen_nib', 'dokumen_akta', 'dokumen_profil', 'foto_profil'] as $extraCol) {
                        if (Schema::hasColumn('mitra_eksternal', $extraCol)) {
                            $pushPath($mitra->getAttribute($extraCol));
                        }
                    }

                    // Parse path NIB / Profil / Akta yang disimpan di catatan_verifikasi (format AuthController::registerMitra)
                    $catatan = (string) ($mitra->catatan_verifikasi ?? '');
                    if ($catatan !== '') {
                        if (preg_match_all('/(?:NIB|Profil|Akta):([^|\s]+)/i', $catatan, $matches)) {
                            foreach ($matches[1] as $matchedPath) {
                                $pushPath($matchedPath);
                            }
                        }
                    }
                }
            }

            if (Schema::hasTable('profil_perorangan')) {
                $profil = ProfilPerorangan::where('id_user', $resolvedAuthUser->id_pengguna)->first();
                if ($profil) {
                    $pushPath($profil->dokumen_ktp);
                    $pushPath($profil->dokumen_npwp);
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Setujui pengajuan penghapusan data pribadi:
     * 1. Validasi status pending & tidak ada transaksi/sewa lab aktif.
     * 2. Hapus file fisik dokumen pribadi/KYC di Laravel Storage.
     * 3. Anonimkan seluruh PII pada `users`, `user`, `mitra_eksternal`, `profil_perorangan`.
     * 4. Nonaktifkan & soft-delete akun (tanpa hard-delete agar FK invoice/pesanan BLU utuh).
     * 5. Perbarui status pengajuan & catat ke `audit_logs` bila tersedia.
     *
     * @return array{deleted_files: array<int, string>, anonymized_email: string}
     */
    public function approveAndAnonymize(
        DataDeletionRequest $deletionRequest,
        PortalUser $adminPortalUser,
        ?string $adminNotes = null
    ): array {
        if (! $deletionRequest->isPending()) {
            throw new RuntimeException('Pengajuan penghapusan data ini sudah diproses sebelumnya.');
        }

        $targetPortalUser = PortalUser::withTrashed()->findOrFail($deletionRequest->user_id);
        $targetAuthUser = $this->findMatchingAuthUser($targetPortalUser);

        $txSummary = $this->getActiveTransactionsSummary($targetPortalUser, $targetAuthUser);
        if ($txSummary['has_active_transactions']) {
            $codesText = implode(', ', array_slice($txSummary['active_order_codes'], 0, 5));
            throw new RuntimeException(
                'Persetujuan diblokir: Pengguna masih memiliki ' . $txSummary['total_active_count']
                . ' transaksi/sewa lab aktif yang belum selesai'
                . ($codesText !== '' ? " ({$codesText})" : '')
                . '. Harap selesaikan atau batalkan seluruh transaksi aktif terlebih dahulu.'
            );
        }

        $documentPaths = $this->collectUserDocumentPaths($targetPortalUser, $targetAuthUser);
        $timestamp = now();
        $anonymizedName = "Pengguna Terhapus #{$targetPortalUser->id}";
        $anonymizedEmail = $this->buildUniqueAnonymizedEmail($targetPortalUser->id);
        $randomPasswordHash = Hash::make(Str::random(48));

        $finalNotes = trim((string) ($adminNotes ?? ''));
        if ($finalNotes === '') {
            $finalNotes = 'Pengajuan disetujui sesuai UU PDP (UU No. 27 Tahun 2022). Data pribadi telah dianonimkan, dokumen legalitas dihapus, dan akun dinonaktifkan secara permanen.';
        }

        $deletedFiles = [];

        DB::transaction(function () use (
            $deletionRequest,
            $adminPortalUser,
            $targetPortalUser,
            $targetAuthUser,
            $timestamp,
            $anonymizedName,
            $anonymizedEmail,
            $randomPasswordHash,
            $finalNotes
        ): void {
            // 1. Anonimkan baris pada tabel `users` (`PortalUser`)
            $portalUpdate = [
                'name' => $anonymizedName,
                'email' => $anonymizedEmail,
                'password' => $randomPasswordHash,
                'nim_nip' => null,
                'prodi_unit' => null,
                'phone' => null,
                'address' => null,
                'company_name' => null,
                'nib' => null,
                'npwp' => null,
                'remember_token' => null,
                'email_verified_at' => null,
                'anonymized_at' => $timestamp,
            ];

            foreach (['profile_photo_path', 'avatar', 'foto_profil', 'dokumen_ktp', 'dokumen_npwp', 'dokumen_nib', 'dokumen_akta'] as $optCol) {
                if (Schema::hasColumn('users', $optCol)) {
                    $portalUpdate[$optCol] = null;
                }
            }

            $targetPortalUser->forceFill($portalUpdate)->save();
            if (! $targetPortalUser->trashed()) {
                $targetPortalUser->delete();
            }

            // 2. Anonimkan baris pada tabel autentikasi `user` (`User`) & nonaktifkan akun
            if ($targetAuthUser) {
                $authAnonymizedEmail = $this->buildUniqueAuthEmail($targetPortalUser->id, $targetAuthUser->id_pengguna);

                $targetAuthUser->forceFill([
                    'sso_id' => null,
                    'saic_id' => null,
                    'email' => $authAnonymizedEmail,
                    'password' => $randomPasswordHash,
                    'nama_lengkap' => $anonymizedName,
                    'no_telepon' => '-',
                    'status_akun' => 'nonaktif',
                    'anonymized_at' => $timestamp,
                ])->save();

                if (! $targetAuthUser->trashed()) {
                    $targetAuthUser->delete();
                }

                // 3. Anonimkan profil mitra (`mitra_eksternal`) bila ada — patuhi NOT NULL & UNIQUE PostgreSQL
                if (Schema::hasTable('mitra_eksternal')) {
                    $mitra = MitraEksternal::where('id_user', $targetAuthUser->id_pengguna)->first();
                    if ($mitra) {
                        $mitraUpdate = [
                            'nama_perusahaan' => "Mitra Terhapus #{$targetPortalUser->id}",
                            'nama_pic' => $anonymizedName,
                            'npwp_perusahaan' => Str::limit("ANON-{$mitra->id_mitra}-{$targetPortalUser->id}", 30, ''),
                            'nomor_identitas_lembaga' => null,
                            'no_telepon' => '-',
                            'alamat_perusahaan' => '-',
                            'dokumen_ktp' => '',
                            'dokumen_npwp' => '',
                            'catatan_verifikasi' => 'Dianonimkan & dokumen dihapus sesuai UU PDP pada ' . $timestamp->format('Y-m-d H:i'),
                        ];

                        foreach (['dokumen_nib', 'dokumen_akta', 'dokumen_profil', 'foto_profil'] as $extraCol) {
                            if (Schema::hasColumn('mitra_eksternal', $extraCol)) {
                                $mitraUpdate[$extraCol] = null;
                            }
                        }

                        $mitra->forceFill($mitraUpdate)->save();
                    }
                }

                // 4. Anonimkan profil perorangan (`profil_perorangan`) bila ada
                if (Schema::hasTable('profil_perorangan')) {
                    $profil = ProfilPerorangan::where('id_user', $targetAuthUser->id_pengguna)->first();
                    if ($profil) {
                        $profil->forceFill([
                            'alamat_lengkap' => '-',
                            'kota' => '-',
                            'provinsi' => '-',
                            'kode_pos' => '-',
                            'dokumen_ktp' => '',
                            'dokumen_npwp' => '',
                            'catatan_verifikasi' => 'Dianonimkan sesuai UU PDP pada ' . $timestamp->format('Y-m-d H:i'),
                        ])->save();
                    }
                }
            }

            // 5. Hapus seluruh sesi aktif pengguna pada tabel `sessions` agar langsung logout
            if (Schema::hasTable('sessions')) {
                $sessionUserIds = array_values(array_unique(array_filter([
                    $targetPortalUser->id,
                    $targetAuthUser?->id_pengguna,
                ])));

                if ($sessionUserIds !== []) {
                    DB::table('sessions')->whereIn('user_id', $sessionUserIds)->delete();
                }
            }

            // 6. Perbarui status pengajuan penghapusan data
            $deletionRequest->update([
                'status' => DataDeletionRequest::STATUS_APPROVED,
                'admin_notes' => $finalNotes,
                'processed_by' => $adminPortalUser->id,
                'processed_at' => $timestamp,
            ]);

            // 7. Catat ke tabel `audit_logs` apabila tersedia di proyek
            $this->recordAuditLogIfAvailable(
                'uu_pdp_data_deletion_approved',
                $adminPortalUser->id,
                $targetPortalUser->id,
                "Admin RTPU menyetujui penghapusan & anonimisasi data pribadi untuk User #{$targetPortalUser->id} (Request #{$deletionRequest->id})."
            );
        });

        // 8. Hapus file fisik dokumen pribadi / KYC setelah transaksi DB berhasil commit
        foreach ($documentPaths as $path) {
            if ($this->deleteStorageFileIfExists($path)) {
                $deletedFiles[] = $path;
            }
        }

        return [
            'deleted_files' => $deletedFiles,
            'anonymized_email' => $anonymizedEmail,
        ];
    }

    /**
     * Tolak pengajuan penghapusan data pribadi dengan catatan wajib dari Admin RTPU.
     */
    public function rejectRequest(
        DataDeletionRequest $deletionRequest,
        PortalUser $adminPortalUser,
        string $adminNotes
    ): void {
        if (! $deletionRequest->isPending()) {
            throw new RuntimeException('Pengajuan penghapusan data ini sudah diproses sebelumnya.');
        }

        $cleanNotes = trim($adminNotes);
        if ($cleanNotes === '') {
            throw new RuntimeException('Catatan alasan penolakan wajib diisi.');
        }

        DB::transaction(function () use ($deletionRequest, $adminPortalUser, $cleanNotes): void {
            $deletionRequest->update([
                'status' => DataDeletionRequest::STATUS_REJECTED,
                'admin_notes' => $cleanNotes,
                'processed_by' => $adminPortalUser->id,
                'processed_at' => now(),
            ]);

            $this->recordAuditLogIfAvailable(
                'uu_pdp_data_deletion_rejected',
                $adminPortalUser->id,
                $deletionRequest->user_id,
                "Admin RTPU menolak pengajuan penghapusan data User #{$deletionRequest->user_id} (Request #{$deletionRequest->id}): {$cleanNotes}"
            );
        });
    }

    /**
     * Label role yang mudah dibaca untuk tampilan Admin RTPU.
     */
    public function formatRoleLabel(?string $role): string
    {
        return match ($role) {
            'mahasiswa', 'mhs' => 'Pembeli B2C (Mahasiswa)',
            'dosen' => 'Pembeli B2C (Dosen)',
            'mitra', 'b2b' => 'Mitra Industri (B2B)',
            'admin_p3m', 'p3m' => 'Admin P3M',
            'admin_rtpu', 'rtpu' => 'Admin RTPU',
            'pimpinan_rtpu', 'pimpinan' => 'Pimpinan RTPU',
            'direktur' => 'Direktur PNJ',
            default => ucfirst((string) ($role ?? 'Pengguna')),
        };
    }

    protected function buildUniqueAnonymizedEmail(int $portalUserId): string
    {
        $base = "deleted_{$portalUserId}@anonymized.local";
        $exists = PortalUser::withTrashed()
            ->where('email', $base)
            ->where('id', '!=', $portalUserId)
            ->exists();

        if (! $exists) {
            return $base;
        }

        return "deleted_{$portalUserId}_" . Str::lower(Str::random(6)) . '@anonymized.local';
    }

    protected function buildUniqueAuthEmail(int $portalUserId, int $authUserId): string
    {
        $base = "deleted_{$portalUserId}@anonymized.local";
        $exists = User::withTrashed()
            ->where('email', $base)
            ->where('id_pengguna', '!=', $authUserId)
            ->exists();

        if (! $exists) {
            return $base;
        }

        return "deleted_{$portalUserId}_u{$authUserId}@anonymized.local";
    }

    protected function deleteStorageFileIfExists(string $relativePath): bool
    {
        $deleted = false;

        foreach (['public', 'local'] as $disk) {
            try {
                if (Storage::disk($disk)->exists($relativePath)) {
                    Storage::disk($disk)->delete($relativePath);
                    $deleted = true;
                }
            } catch (\Throwable) {
                // Abaikan jika disk tertentu tidak terkonfigurasi
            }
        }

        return $deleted;
    }

    /**
     * Catat jejak audit ke tabel `audit_logs` hanya jika tabel tersebut tersedia di database.
     */
    protected function recordAuditLogIfAvailable(
        string $action,
        int $actorUserId,
        int $targetUserId,
        string $description
    ): void {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        $payload = [];
        $now = now();

        if (Schema::hasColumn('audit_logs', 'user_id')) {
            $payload['user_id'] = $actorUserId;
        }
        if (Schema::hasColumn('audit_logs', 'action')) {
            $payload['action'] = $action;
        }
        if (Schema::hasColumn('audit_logs', 'event')) {
            $payload['event'] = $action;
        }
        if (Schema::hasColumn('audit_logs', 'description')) {
            $payload['description'] = $description;
        }
        if (Schema::hasColumn('audit_logs', 'details')) {
            $payload['details'] = $description;
        }
        if (Schema::hasColumn('audit_logs', 'auditable_type')) {
            $payload['auditable_type'] = PortalUser::class;
        }
        if (Schema::hasColumn('audit_logs', 'auditable_id')) {
            $payload['auditable_id'] = $targetUserId;
        }
        if (Schema::hasColumn('audit_logs', 'ip_address')) {
            $payload['ip_address'] = request()?->ip();
        }
        if (Schema::hasColumn('audit_logs', 'created_at')) {
            $payload['created_at'] = $now;
        }
        if (Schema::hasColumn('audit_logs', 'updated_at')) {
            $payload['updated_at'] = $now;
        }

        if ($payload !== []) {
            DB::table('audit_logs')->insert($payload);
        }
    }
}
