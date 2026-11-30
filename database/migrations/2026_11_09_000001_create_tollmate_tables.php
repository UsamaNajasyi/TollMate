<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_classes', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->index();
            $table->string('province')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('toll_roads', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('operator')->nullable();
            $table->text('source_note')->nullable();
            $table->boolean('is_demo')->default(true);
            $table->timestamps();
        });

        Schema::create('toll_gates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('toll_road_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
            $table->index(['location_id', 'toll_road_id']);
        });

        Schema::create('toll_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('toll_road_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_gate_id')->constrained('toll_gates')->cascadeOnDelete();
            $table->foreignId('exit_gate_id')->constrained('toll_gates')->cascadeOnDelete();
            $table->decimal('distance_km', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['entry_gate_id', 'exit_gate_id']);
            $table->index(['is_active', 'toll_road_id']);
        });

        Schema::create('toll_tariffs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('toll_connection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_class_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->boolean('is_demo')->default(true);
            $table->timestamps();
            $table->index(['vehicle_class_id', 'valid_from', 'valid_until']);
            $table->index(['toll_connection_id', 'vehicle_class_id']);
            $table->unique(['toll_connection_id', 'vehicle_class_id', 'valid_from'], 'toll_tariff_connection_class_start_unique');
        });

        Schema::create('routes', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('origin_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_id')->constrained('locations')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['origin_id', 'destination_id', 'is_active']);
        });

        Schema::create('route_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('toll_connection_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->timestamps();
            $table->unique(['route_id', 'sequence']);
        });

        Schema::create('search_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('origin_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('vehicle_class_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('balance')->nullable();
            $table->unsignedInteger('total_fare');
            $table->json('route_snapshot');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_histories');
        Schema::dropIfExists('route_details');
        Schema::dropIfExists('routes');
        Schema::dropIfExists('toll_tariffs');
        Schema::dropIfExists('toll_connections');
        Schema::dropIfExists('toll_gates');
        Schema::dropIfExists('toll_roads');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('vehicle_classes');
    }
};
