<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Courier details on an order, and a history of every status / payment / shipping change. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('courier_name', 120)->nullable();
            $table->string('tracking_url', 500)->nullable();
            $table->date('estimated_delivery')->nullable();
        });

        Schema::create('order_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->index();      // status | payment | shipping | note
            $table->string('from_value')->nullable();
            $table->string('to_value')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // Give every existing order a starting entry so its timeline is not empty.
        foreach (DB::table('orders')->select('id', 'status', 'created_at')->get() as $order) {
            DB::table('order_histories')->insert([
                'order_id' => $order->id, 'type' => 'status', 'from_value' => null, 'to_value' => 'pending',
                'note' => 'Order placed', 'created_at' => $order->created_at,
            ]);
            if ($order->status !== 'pending') {
                DB::table('order_histories')->insert([
                    'order_id' => $order->id, 'type' => 'status', 'from_value' => 'pending', 'to_value' => $order->status,
                    'note' => 'Status before history was recorded', 'created_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_histories');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['courier_name', 'tracking_url', 'estimated_delivery']));
    }
};