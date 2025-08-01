<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('parent_rewards', function (Blueprint $table) {
            $table->string('reward_message')->nullable()->after('image');
            $table->integer('reusable_count')->default(0)->after('reward_message');
            $table->boolean('is_active')->default(true)->after('reusable_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parent_rewards', function (Blueprint $table) {
            $table->dropColumn('reward_message');
            $table->dropColumn('reusable_count');
            $table->dropColumn('is_active');
        });
    }
};
