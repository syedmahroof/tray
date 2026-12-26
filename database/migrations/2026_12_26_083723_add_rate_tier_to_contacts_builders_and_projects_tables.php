<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each table, and the column the customer type sits after.
     *
     * @var array<string, string>
     */
    private const TABLES = ['contacts' => 'gst_number', 'builders' => 'gst_number', 'projects' => 'gst_number'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::TABLES as $name => $after) {
            Schema::table($name, function (Blueprint $table) use ($after) {
                $table->string('rate_tier', 2)->nullable()->after($after);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (array_keys(self::TABLES) as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('rate_tier');
            });
        }
    }
};
