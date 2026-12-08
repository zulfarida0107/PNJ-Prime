<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom `anonymized_at` dan `deleted_at` (SoftDeletes) pada tabel `users`
     * serta tabel autentikasi `user` secara 100% kompatibel PostgreSQL.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'anonymized_at')) {
                    $table->timestamp('anonymized_at')->nullable();
                }

                if (! Schema::hasColumn('users', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }

        if (Schema::hasTable('user')) {
            Schema::table('user', function (Blueprint $table) {
                if (! Schema::hasColumn('user', 'anonymized_at')) {
                    $table->timestamp('anonymized_at')->nullable();
                }

                if (! Schema::hasColumn('user', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('users', 'anonymized_at')) {
                    $columns[] = 'anonymized_at';
                }
                if (Schema::hasColumn('users', 'deleted_at')) {
                    $columns[] = 'deleted_at';
                }
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('user')) {
            Schema::table('user', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('user', 'anonymized_at')) {
                    $columns[] = 'anonymized_at';
                }
                if (Schema::hasColumn('user', 'deleted_at')) {
                    $columns[] = 'deleted_at';
                }
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
