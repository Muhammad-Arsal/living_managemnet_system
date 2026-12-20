<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('status', 20)->default('looking')->after('email');
            $table->index('status');
        });

        $currentTenantIds = DB::table('tenancies')
            ->whereNull('ended_on')
            ->pluck('tenant_id');

        if ($currentTenantIds->isNotEmpty()) {
            DB::table('tenants')
                ->whereIn('id', $currentTenantIds)
                ->update(['status' => 'current']);
        }

        $pastTenantIds = DB::table('tenancies')
            ->whereNotNull('ended_on')
            ->when(
                $currentTenantIds->isNotEmpty(),
                fn ($query) => $query->whereNotIn('tenant_id', $currentTenantIds)
            )
            ->distinct()
            ->pluck('tenant_id');

        if ($pastTenantIds->isNotEmpty()) {
            DB::table('tenants')
                ->whereIn('id', $pastTenantIds)
                ->update(['status' => 'past']);
        }
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
