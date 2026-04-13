<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->string('cta_style', 20)->default('solid')->after('cta_url');
            $table->string('content_alignment', 20)->default('left')->after('layout_variant');
            $table->string('image_fit', 20)->default('cover')->after('image_frame');
            $table->string('decoration_style', 20)->default('none')->after('image_fit');
        });

        DB::table('public_menu_promotions')->update([
            'cta_style' => 'solid',
            'content_alignment' => 'left',
            'image_fit' => 'cover',
            'decoration_style' => 'none',
        ]);
    }

    public function down(): void
    {
        Schema::table('public_menu_promotions', function (Blueprint $table) {
            $table->dropColumn([
                'cta_style',
                'content_alignment',
                'image_fit',
                'decoration_style',
            ]);
        });
    }
};