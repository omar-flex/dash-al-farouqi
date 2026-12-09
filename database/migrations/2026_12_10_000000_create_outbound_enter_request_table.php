<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An outbound declaration can release stock from several inbound declarations.
 *
 * `outbounds.enter_request_id` stays as the primary (first) inbound; this table
 * holds every inbound of the outbound, the primary one included.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbound_enter_request', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outbound_id')->constrained('outbounds')->cascadeOnDelete();
            $table->foreignId('enter_request_id')->constrained('enter_requests')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['outbound_id', 'enter_request_id']);
        });

        // Every existing outbound keeps its single inbound.
        DB::statement(
            'INSERT INTO outbound_enter_request (outbound_id, enter_request_id, created_at, updated_at) '
            .'SELECT id, enter_request_id, created_at, updated_at FROM outbounds WHERE enter_request_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('outbound_enter_request');
    }
};
