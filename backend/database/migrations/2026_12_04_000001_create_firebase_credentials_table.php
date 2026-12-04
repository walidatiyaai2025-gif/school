<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('firebase_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('project_id', 100);
            $table->longText('service_account'); // encrypted by the Eloquent cast / APP_KEY
            $table->timestamp('last_verified_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('firebase_credentials');
    }
};
