<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table): void {
            $table->index('province');
        });

        Schema::table('toll_roads', function (Blueprint $table): void {
            $table->index('name');
        });

        Schema::table('toll_gates', function (Blueprint $table): void {
            $table->index('name');
        });

        Schema::table('toll_connections', function (Blueprint $table): void {
            $table->index('exit_gate_id');
        });

        Schema::table('toll_tariffs', function (Blueprint $table): void {
            $table->index(['valid_from', 'valid_until']);
        });
    }

    public function down(): void
    {
        Schema::table('toll_tariffs', function (Blueprint $table): void {
            $table->dropIndex(['valid_from', 'valid_until']);
        });

        Schema::table('toll_connections', function (Blueprint $table): void {
            $table->dropIndex(['exit_gate_id']);
        });

        Schema::table('toll_gates', function (Blueprint $table): void {
            $table->dropIndex(['name']);
        });

        Schema::table('toll_roads', function (Blueprint $table): void {
            $table->dropIndex(['name']);
        });

        Schema::table('locations', function (Blueprint $table): void {
            $table->dropIndex(['province']);
        });
    }
};
