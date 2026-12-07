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
        Schema::table('chats', function (Blueprint $table) {
            $table->unsignedBigInteger('private_user_low_id')->nullable();
            $table->unsignedBigInteger('private_user_high_id')->nullable();

            $table->unique(['private_user_low_id', 'private_user_high_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            $table->dropUnique(['private_user_low_id', 'private_user_high_id']);
            $table->dropColumn('private_user_low_id');
            $table->dropColumn('private_user_high_id');
        });
    }
};
