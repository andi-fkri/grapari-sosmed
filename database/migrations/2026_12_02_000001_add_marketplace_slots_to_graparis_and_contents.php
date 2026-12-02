<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('graparis', function (Blueprint $table) {
            $table->string('marketplace_1_name')->nullable()->after('address');
            $table->unsignedInteger('marketplace_1_posts')->default(0)->after('marketplace_1_name');
            $table->string('marketplace_2_name')->nullable()->after('marketplace_1_posts');
            $table->unsignedInteger('marketplace_2_posts')->default(0)->after('marketplace_2_name');
            $table->string('marketplace_3_name')->nullable()->after('marketplace_2_posts');
            $table->unsignedInteger('marketplace_3_posts')->default(0)->after('marketplace_3_name');
        });

        Schema::table('social_contents', function (Blueprint $table) {
            $table->unsignedTinyInteger('marketplace_slot')->default(1)->after('grapari_id');
            $table->unsignedTinyInteger('post_slot')->nullable()->after('marketplace_slot');
        });
    }

    public function down(): void
    {
        Schema::table('social_contents', function (Blueprint $table) {
            $table->dropColumn(['marketplace_slot', 'post_slot']);
        });

        Schema::table('graparis', function (Blueprint $table) {
            $table->dropColumn([
                'marketplace_1_name',
                'marketplace_1_posts',
                'marketplace_2_name',
                'marketplace_2_posts',
                'marketplace_3_name',
                'marketplace_3_posts',
            ]);
        });
    }
};
