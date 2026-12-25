<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The tables whose rows each belong to one company.
     *
     * @var array<string, list<string>>
     */
    private array $owned = [
        'branches' => [],
        'suppliers' => ['name'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            // Visiting this address shows this company's records only.
            $table->string('domain')->nullable()->unique();
            // Products are common: a company sees all of them, or only the
            // brands listed for it in brand_company.
            $table->boolean('sees_all_products')->default(true);
            $table->timestamps();
        });

        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'company_id']);
        });

        Schema::create('brand_company', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'brand_id']);
        });

        $mainCompanyId = DB::table('companies')->insertGetId([
            'name' => 'Build Tech', 'domain' => null, 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('companies')->insert([
            'name' => 'Long Last', 'domain' => 'longlast.kaptechengineering.com', 'sees_all_products' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ($this->owned as $name => $uniqueColumns) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained();
            });

            DB::table($name)->update(['company_id' => $mainCompanyId]);

            Schema::table($name, function (Blueprint $table) use ($uniqueColumns) {
                $table->foreignId('company_id')->nullable(false)->change();

                // Each company keeps its own list, so a name only has
                // to be unique within it.
                foreach ($uniqueColumns as $column) {
                    $table->dropUnique([$column]);
                    $table->unique(['company_id', $column]);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new RuntimeException('Companies hold their own copies of records and cannot be merged back. Restore a backup instead.');
    }
};
