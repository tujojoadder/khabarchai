<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_request_id')->constrained('support_requests')->cascadeOnDelete();
            $table->string('sender_type', 20);
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->text('message');
            $table->string('status', 20)->nullable();
            $table->timestamps();
        });
        DB::table('support_requests')->whereNotNull('admin_reply')->orderBy('id')->chunkById(200, function ($tickets) {
            foreach ($tickets as $ticket) {
                DB::table('support_messages')->insert([
                    'support_request_id' => $ticket->id, 'sender_type' => 'admin', 'sender_id' => null,
                    'message' => $ticket->admin_reply, 'status' => $ticket->status,
                    'created_at' => $ticket->replied_at ?? $ticket->updated_at,
                    'updated_at' => $ticket->replied_at ?? $ticket->updated_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
    }
};
