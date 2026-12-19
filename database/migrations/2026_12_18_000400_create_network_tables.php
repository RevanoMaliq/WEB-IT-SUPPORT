<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ip_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('locations');
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('ip_address', 45)->index();
            $table->string('subnet', 45)->nullable();
            $table->string('gateway', 45)->nullable();
            $table->string('dns', 100)->nullable();
            $table->string('vlan', 30)->nullable();
            $table->string('mac_address', 17)->nullable();
            $table->string('hostname', 150)->nullable();
            $table->string('type', 20)->default('static');
            $table->string('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('network_links', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 20)->default('vpn');
            $table->foreignId('from_location_id')->constrained('locations');
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('router_device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('provider', 100)->nullable();
            $table->string('protocol', 50)->nullable();
            $table->string('endpoint', 150)->nullable();
            $table->string('local_subnet', 100)->nullable();
            $table->string('remote_subnet', 100)->nullable();
            $table->string('tunnel_ip', 100)->nullable();
            $table->string('bandwidth', 50)->nullable();
            $table->string('circuit_id', 100)->nullable();
            $table->string('status', 20)->default('aktif');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('network_documents', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('type', 20)->index();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('version', 30)->nullable();
            $table->date('document_date')->nullable();
            $table->longText('content')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_documents');
        Schema::dropIfExists('network_links');
        Schema::dropIfExists('ip_addresses');
    }
};
