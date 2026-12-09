<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('excursions', fn (Blueprint $t) => $t->boolean('allows_stay')->default(false));
        Schema::table('bookings', function (Blueprint $t) {
            foreach (['full_price_cents', 'adult_deposit_cents', 'child_deposit_cents'] as $col) {
                $t->unsignedBigInteger($col)->nullable();
            }
        });
        Schema::create('guest_profiles', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('name')->nullable();
            $t->string('phone', 64)->nullable();
        });
        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedInteger('capacity');
        });
        Schema::create('stays', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->string('source');
            $t->string('state')->index();
            $t->string('name');
            $t->string('email')->nullable()->index();
            $t->string('phone', 64)->nullable();
            $t->text('comment')->nullable();
            $t->date('arrival');
            $t->date('departure');
            $t->date('original_trip_date')->nullable();
            $t->unsignedInteger('residents');
            $t->timestamps();
        });
        Schema::create('stay_terms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('stay_id')->constrained()->cascadeOnDelete();
            $t->string('status')->index();
            $t->date('arrival');
            $t->date('departure');
            $t->date('trip_date')->nullable();
            $t->unsignedBigInteger('price_cents');
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('room_stay_terms', function (Blueprint $t) {
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->foreignId('terms_id')->constrained('stay_terms')->cascadeOnDelete();
            $t->primary(['room_id', 'terms_id']);
        });
        Schema::table('payments', fn (Blueprint $t) => $t->foreignId('terms_id')->nullable()->constrained('stay_terms')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $t) => $t->dropConstrainedForeignId('terms_id'));
        foreach (['room_stay_terms', 'stay_terms', 'stays', 'rooms', 'guest_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn(['full_price_cents', 'adult_deposit_cents', 'child_deposit_cents']));
        Schema::table('excursions', fn (Blueprint $t) => $t->dropColumn('allows_stay'));
    }
};
