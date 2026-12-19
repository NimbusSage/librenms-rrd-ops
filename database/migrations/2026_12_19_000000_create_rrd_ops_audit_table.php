<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('rrd_ops_audit', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->unsignedInteger('device_id')->nullable()->index();
            $table->string('action', 64);
            $table->string('result', 16);
            $table->text('source_path')->nullable();
            $table->text('target_path')->nullable();
            $table->text('detail')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rrd_ops_audit');
    }
};
