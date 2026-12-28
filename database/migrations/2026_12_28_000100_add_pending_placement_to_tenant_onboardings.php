<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_onboardings')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if (! $this->tenancyIdIsNullable()) {
            if ($driver !== 'sqlite') {
                Schema::table('tenant_onboardings', function (Blueprint $table) {
                    $table->dropForeign(['tenancy_id']);
                });
            }

            Schema::table('tenant_onboardings', function (Blueprint $table) {
                $table->unsignedBigInteger('tenancy_id')->nullable()->change();
            });

            if ($driver !== 'sqlite') {
                Schema::table('tenant_onboardings', function (Blueprint $table) {
                    $table->foreign('tenancy_id')->references('id')->on('tenancies')->nullOnDelete();
                });
            }
        }

        Schema::table('tenant_onboardings', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_onboardings', 'property_id')) {
                $table->foreignId('property_id')->nullable()->after('tenancy_id')->constrained('properties')->nullOnDelete();
            }

            if (! Schema::hasColumn('tenant_onboardings', 'room_id')) {
                $table->foreignId('room_id')->nullable()->after('property_id')->constrained('rooms')->nullOnDelete();
            }

            if (! Schema::hasColumn('tenant_onboardings', 'move_in_on')) {
                $table->date('move_in_on')->nullable()->after('room_id');
            }

            if (! Schema::hasColumn('tenant_onboardings', 'visits_per_week')) {
                $table->unsignedTinyInteger('visits_per_week')->default(0)->after('move_in_on');
            }
        });

        if (! Schema::hasIndex('tenant_onboardings', ['property_id', 'status'])) {
            Schema::table('tenant_onboardings', function (Blueprint $table) {
                $table->index(['property_id', 'status']);
            });
        }

        if (! Schema::hasIndex('tenant_onboardings', ['room_id', 'status'])) {
            Schema::table('tenant_onboardings', function (Blueprint $table) {
                $table->index(['room_id', 'status']);
            });
        }

        $rows = DB::table('tenant_onboardings')
            ->join('tenancies', 'tenancies.id', '=', 'tenant_onboardings.tenancy_id')
            ->select([
                'tenant_onboardings.id',
                'tenancies.property_id',
                'tenancies.room_id',
                'tenancies.started_on',
                'tenancies.visits_per_week',
            ])
            ->get();

        foreach ($rows as $row) {
            DB::table('tenant_onboardings')->where('id', $row->id)->update([
                'property_id' => $row->property_id,
                'room_id' => $row->room_id,
                'move_in_on' => $row->started_on,
                'visits_per_week' => $row->visits_per_week ?? 0,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_onboardings')) {
            return;
        }

        Schema::table('tenant_onboardings', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_onboardings', 'property_id')) {
                $table->dropForeign(['property_id']);
            }
            if (Schema::hasColumn('tenant_onboardings', 'room_id')) {
                $table->dropForeign(['room_id']);
            }
            if (Schema::hasIndex('tenant_onboardings', ['property_id', 'status'])) {
                $table->dropIndex(['property_id', 'status']);
            }
            if (Schema::hasIndex('tenant_onboardings', ['room_id', 'status'])) {
                $table->dropIndex(['room_id', 'status']);
            }
            $columns = array_values(array_filter([
                Schema::hasColumn('tenant_onboardings', 'property_id') ? 'property_id' : null,
                Schema::hasColumn('tenant_onboardings', 'room_id') ? 'room_id' : null,
                Schema::hasColumn('tenant_onboardings', 'move_in_on') ? 'move_in_on' : null,
                Schema::hasColumn('tenant_onboardings', 'visits_per_week') ? 'visits_per_week' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    private function tenancyIdIsNullable(): bool
    {
        foreach (Schema::getColumns('tenant_onboardings') as $column) {
            if (($column['name'] ?? null) === 'tenancy_id') {
                return (bool) ($column['nullable'] ?? false);
            }
        }

        return false;
    }
};
