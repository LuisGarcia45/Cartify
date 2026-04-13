<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('access_level')->default(User::ACCESS_LEVEL_PROFESSIONAL)->after('email_verified_at');
        });

        DB::table('users')
            ->where('is_admin', true)
            ->update(['access_level' => User::ACCESS_LEVEL_SYSTEM_ADMIN]);

        $multiOwnerIds = DB::table('restaurants')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('user_id');

        if ($multiOwnerIds->isNotEmpty()) {
            DB::table('users')
                ->whereIn('id', $multiOwnerIds)
                ->where('is_admin', false)
                ->update(['access_level' => User::ACCESS_LEVEL_COMPLETE]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('access_level');
        });
    }
};