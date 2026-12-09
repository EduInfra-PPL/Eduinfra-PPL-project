<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Domain 5: Tata Kelola Akun, Keamanan & Eskalasi Pengaduan.
     * Entitas 15 PRD: dispute_tickets (PBI-15 — Investigasi Dugaan Fraud).
     */
    public function up(): void
    {
        Schema::create('dispute_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 30)->unique();

            // Relasi polimorfik & referensi lintas domain (AGENT_RULE.md Section 5)
            $table->string('reference_type', 120)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('repair_projects')->nullOnDelete();
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();

            // Aktor pelapor & investigator
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_label', 150)->nullable();
            $table->foreignId('investigator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assigned_team', 180)->nullable();

            // Snapshot informasi target terlapor
            $table->string('target_school_name', 180)->nullable();
            $table->string('target_region_name', 180)->nullable();
            $table->string('target_vendor_name', 180)->nullable();
            $table->unsignedBigInteger('project_value')->default(0);
            $table->unsignedBigInteger('potential_loss_amount')->default(0);

            // Klasifikasi risiko & indikasi pelanggaran
            $table->string('risk_level', 20)->default('sedang')->comment('kritis, tinggi, sedang');
            $table->unsignedTinyInteger('anomaly_score')->default(75);
            $table->string('risk_note', 150)->nullable();
            $table->json('violation_types')->nullable();
            $table->string('indication_title', 200);
            $table->text('claim_detail');

            // Bukti digital & chain of custody SHA-256
            $table->string('evidence_summary', 220)->nullable();
            $table->json('evidence_files')->nullable();
            $table->string('integrity_hash', 64)->nullable();

            // Status penanganan & protokol penindakan darurat
            $table->string('status', 30)->default('Open')->comment('Open, Under_Investigation, Resolved, Dismissed');
            $table->string('handling_stage', 100)->default('Audit Forensik Lapangan');
            $table->string('next_action_note', 220)->nullable();
            $table->text('verdict')->nullable();
            $table->boolean('escrow_frozen')->default(false);
            $table->boolean('sp1_issued')->default(false);
            $table->boolean('blacklist_recommended')->default(false);
            $table->boolean('irjen_escalated')->default(false);

            // Audit trail forensik append-only
            $table->json('audit_trail')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
            $table->index('status');
            $table->index('risk_level');
            $table->index('school_id');
            $table->index('project_id');
            $table->index('investigator_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispute_tickets');
    }
};
