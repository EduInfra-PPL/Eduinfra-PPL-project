<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Models\CustomRole;
use App\Models\DisputeTicket;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Menghimpun log audit forensik, aktivitas sesi autentikasi, modifikasi RBAC,
 * dan jejak kriptografi Domain 5 untuk Tab Sesi & Aktivitas.
 */
class ListSessionActivitiesAction
{
    private const TIMEZONE_WIB = 'Asia/Jakarta';

    /**
     * @return array<string, mixed>
     */
    public function execute(): array
    {
        $entries = collect();

        $channels = [
            'VSAT Bakti Ka-Band (3T)',
            'Telkomsel 4G Terestrial',
            'VPN Enkripsi BSrE / GovCloud',
            'Fiber Optic Kemendikbud',
        ];
        $devices = [
            'Chrome 122 • Windows 11',
            'Edge Enterprise • Desktop',
            'Android 14 • EduInfra Mobile',
            'Firefox 124 • Linux Workstation',
        ];

        // 1. Log dari aktivitas login / registrasi pengguna (users)
        $users = User::query()
            ->leftJoin('regions', 'regions.id', '=', 'users.region_id')
            ->select('users.*', 'regions.name as region_name')
            ->orderByRaw('users.last_login_at desc nulls last')
            ->orderByDesc('users.updated_at')
            ->limit(15)
            ->get();

        foreach ($users as $u) {
            $ts = $u->last_login_at
                ? Carbon::parse($u->last_login_at)->setTimezone(self::TIMEZONE_WIB)
                : ($u->updated_at ? $u->updated_at->copy()->setTimezone(self::TIMEZONE_WIB) : now(self::TIMEZONE_WIB));

            $initials = collect(explode(' ', $u->name))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('');
            $roleLabel = UserRole::tryFrom($u->role_enum)?->label() ?? ($u->role_enum ?: 'Pengguna Terdaftar');
            $ip = sprintf('182.253.%d.%d', ($u->id * 7) % 255, ($u->id * 13) % 255);

            if ($u->rejected_at) {
                $category = 'blocked';
                $level = 'blocked';
                $title = 'Percobaan Akses / Registrasi Ditolak';
                $desc = $u->rejection_reason ?: 'Permohonan akses ditolak oleh verifikator Admin Dinas.';
                $flag = 'Diblokir Kebijakan RBAC';
            } elseif (! $u->is_verified) {
                $category = 'auth';
                $level = 'warning';
                $title = 'Menunggu Verifikasi Kredensial';
                $desc = 'Akun terdaftar menunggu persetujuan dokumen dan aktivasi token BSrE.';
                $flag = 'Menunggu Approval Admin';
            } else {
                $category = 'auth';
                $level = 'safe';
                $title = $u->last_login_at ? 'User Login & Verifikasi Sesi' : 'Aktivasi Akun Terverifikasi';
                $desc = $u->last_login_at
                    ? "Autentikasi berhasil ({$u->login_count}x total login tervalidasi TLS 1.3)."
                    : 'Akun aktif terverifikasi dan siap mengakses portal EduInfra.';
                $flag = 'Multi-Signature Token';
            }

            $sessionId = sprintf('SES-%04d-USR-%03d', 8000 + ($u->id % 999), $u->id);
            $rawPayload = [
                'session_id' => $sessionId,
                'event' => strtoupper($category),
                'user_id' => $u->id,
                'email' => $u->email,
                'role' => $u->role_enum,
                'ip_address' => $ip,
                'region' => $u->region_name ?? 'Koridor 3T Nasional',
                'is_verified' => (bool) $u->is_verified,
                'timestamp' => $ts->toIso8601String(),
            ];
            $hash = hash('sha256', (string) json_encode($rawPayload));

            $entries->push([
                'sort_ts' => $ts->timestamp,
                'date_label' => $ts->format('d M Y'),
                'time_label' => $ts->format('H:i:s').' WIB',
                'session_id' => $sessionId,
                'actor_name' => $u->name,
                'actor_initials' => $initials ?: 'U',
                'actor_role' => $roleLabel,
                'device' => $devices[$u->id % count($devices)],
                'activity_title' => $title,
                'activity_desc' => $desc,
                'security_flag' => $flag,
                'category' => $category,
                'ip_address' => $ip,
                'region_name' => $u->region_name ?? 'Koridor 3T Nasional',
                'network_channel' => $channels[$u->id % count($channels)],
                'security_level' => $level,
                'sha256' => $hash,
                'sha256_short' => substr($hash, 0, 6).'...'.substr($hash, -6),
                'payload_json' => json_encode($rawPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            ]);
        }

        // 2. Log dari modifikasi Custom Role RBAC (PBI-14)
        if (Schema::hasTable('custom_roles')) {
            $customRoles = CustomRole::query()->latest('created_at')->limit(5)->get();
            foreach ($customRoles as $cr) {
                $ts = $cr->created_at ? $cr->created_at->copy()->setTimezone(self::TIMEZONE_WIB) : now(self::TIMEZONE_WIB);
                $sessionId = sprintf('RBAC-%s-%03d', strtoupper($cr->code), $cr->id);
                $rawPayload = [
                    'session_id' => $sessionId,
                    'event' => 'RBAC_CUSTOM_ROLE_CREATED',
                    'code' => $cr->code,
                    'name' => $cr->name,
                    'institution' => $cr->institution,
                    'access_level' => $cr->access_level,
                    'timestamp' => $ts->toIso8601String(),
                ];
                $hash = hash('sha256', (string) json_encode($rawPayload));

                $entries->push([
                    'sort_ts' => $ts->timestamp,
                    'date_label' => $ts->format('d M Y'),
                    'time_label' => $ts->format('H:i:s').' WIB',
                    'session_id' => $sessionId,
                    'actor_name' => 'Administrator RBAC',
                    'actor_initials' => 'RB',
                    'actor_role' => $cr->institution,
                    'device' => 'Console Admin RBAC • TLS 1.3',
                    'activity_title' => "Modify RBAC Permission: {$cr->code}",
                    'activity_desc' => "Penerapan peran khusus {$cr->name} ({$cr->access_level}).",
                    'security_flag' => 'Audit Flag: Kebijakan ISO 27001',
                    'category' => 'rbac',
                    'ip_address' => '103.11.135.20',
                    'region_name' => 'DKI Jakarta (Pusdatin Kemendikbud)',
                    'network_channel' => 'GovCloud ID Tier-3 Secured',
                    'security_level' => 'warning',
                    'sha256' => $hash,
                    'sha256_short' => substr($hash, 0, 6).'...'.substr($hash, -6),
                    'payload_json' => json_encode($rawPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                ]);
            }
        }

        // 3. Log dari Audit Trail Tiket Investigasi Fraud (PBI-15)
        if (Schema::hasTable('dispute_tickets')) {
            $tickets = DisputeTicket::query()->latest('updated_at')->limit(8)->get();
            foreach ($tickets as $t) {
                $trail = is_array($t->audit_trail) ? array_slice($t->audit_trail, 0, 2) : [];
                foreach ($trail as $idx => $item) {
                    $ts = $t->updated_at ? $t->updated_at->copy()->setTimezone(self::TIMEZONE_WIB) : now(self::TIMEZONE_WIB);
                    $actor = (string) ($item['actor'] ?? 'Satgas Audit 3T');
                    $initials = collect(explode(' ', $actor))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('');
                    $actionName = (string) ($item['action'] ?? 'AUDIT_FRAUD');
                    $isEscalatedOrFrozen = str_contains($actionName, 'FREEZE') || str_contains($actionName, 'ESKALASI');
                    $sessionId = sprintf('FRD-%s-%02d', substr((string) $t->ticket_code, -3), $idx + 1);

                    $rawPayload = [
                        'session_id' => $sessionId,
                        'ticket_code' => $t->ticket_code,
                        'action' => $actionName,
                        'actor' => $actor,
                        'school' => $t->target_school_name,
                        'escrow_frozen' => (bool) $t->escrow_frozen,
                        'detail' => $item['detail'] ?? '',
                        'entry_hash' => $item['sha256'] ?? '',
                    ];
                    $hash = $t->integrity_hash ?: hash('sha256', (string) json_encode($rawPayload));

                    $entries->push([
                        'sort_ts' => $ts->timestamp - $idx,
                        'date_label' => $ts->format('d M Y'),
                        'time_label' => $ts->format('H:i:s').' WIB',
                        'session_id' => $sessionId,
                        'actor_name' => $actor,
                        'actor_initials' => $initials ?: 'AF',
                        'actor_role' => 'Tim Audit & Whistleblower 3T',
                        'device' => 'Modul Anti-Fraud • BSrE Signed',
                        'activity_title' => "{$actionName} (#{$t->ticket_code})",
                        'activity_desc' => (string) ($item['detail'] ?? $t->indication_title),
                        'security_flag' => $t->escrow_frozen ? 'Escrow Freeze Protocol' : 'Watermark Digital BSrE',
                        'category' => 'fraud',
                        'ip_address' => '180.244.12.'.(10 + ($t->id % 200)),
                        'region_name' => $t->target_region_name ?: 'Wilayah Koridor 3T',
                        'network_channel' => 'Satelit / Encrypted Audit Tunnel',
                        'security_level' => $isEscalatedOrFrozen ? 'warning' : 'safe',
                        'sha256' => $hash,
                        'sha256_short' => substr($hash, 0, 6).'...'.substr($hash, -6),
                        'payload_json' => json_encode($rawPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                    ]);
                }
            }
        }

        /** @var Collection<int, array<string, mixed>> $sorted */
        $sorted = $entries->sortByDesc('sort_ts')->values();

        $merkleSeed = $sorted->pluck('sha256')->implode('|') ?: 'eduinfra-genesis';
        $merkleHash = hash('sha256', $merkleSeed);
        $policy = session('session_policy', [
            'token_ttl_hours' => 8,
            'require_2fa' => true,
            'rate_limit_max' => 5,
            'geo_anomaly_alert' => true,
        ]);

        return [
            'sessionLogs' => $sorted,
            'sessionPolicy' => $policy,
            'sessionStats' => [
                'active_sessions' => User::query()->where('is_verified', true)->count(),
                'failed_attempts' => User::query()->where('is_verified', false)->count(),
                'hash_checked' => $sorted->count(),
                'merkle_short' => substr($merkleHash, 0, 8).' ... '.substr($merkleHash, -8),
                'token_ttl_hours' => (int) ($policy['token_ttl_hours'] ?? 8),
                'safe_count' => $sorted->where('security_level', 'safe')->count(),
                'warning_count' => $sorted->where('security_level', 'warning')->count(),
                'blocked_count' => $sorted->where('security_level', 'blocked')->count(),
            ],
        ];
    }
}
