<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What a task can be about, besides a customer.
     *
     * @var list<string>
     */
    private const COLUMNS = ['contact_id', 'builder_id', 'project_id', 'enquiry_id', 'quotation_id'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $after = 'customer_id';

            foreach (self::COLUMNS as $column) {
                $table->foreignId($column)->nullable()->after($after)->constrained()->nullOnDelete();
                $after = $column;
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->dropConstrainedForeignId($column);
            }
        });
    }
};
