<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ListSessionActivitiesAction;
use App\Actions\Auth\ListUsersAction;
use App\Actions\Fraud\ListDisputeTicketsAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserDirectoryController extends Controller
{
    public function index(
        Request $request,
        ListUsersAction $list,
        ListDisputeTicketsAction $fraudList,
        ListSessionActivitiesAction $sessionList
    ): View {
        $status = in_array($request->query('status'), ['approved', 'pending', 'rejected'], true)
            ? $request->query('status')
            : 'all';
        $search = $request->query('q');
        $tab = in_array($request->query('tab'), ['users', 'rbac', 'fraud', 'sessions'], true)
            ? $request->query('tab')
            : 'users';

        $customRoles = collect();
        if (Schema::hasTable('custom_roles')) {
            $customRoles = CustomRole::query()->orderBy('name')->get()->toBase();
        }

        $sessionCustomRoles = session('custom_roles', []);
        if (!empty($sessionCustomRoles)) {
            $existingCodes = $customRoles->pluck('code')->all();
            foreach ($sessionCustomRoles as $role) {
                $code = data_get($role, 'code');
                if ($code && !in_array($code, $existingCodes, true)) {
                    $customRoles->push((object) $role);
                }
            }
        }

        $fraudData = Schema::hasTable('dispute_tickets')
            ? $fraudList->execute($request->only(['segment', 'risk', 'category', 'region', 'fraud_q']))
            : [];

        $sessionData = $sessionList->execute();

        return view('admin.users.index', array_merge([
            'status' => $status,
            'search' => $search,
            'tab' => $tab,
            'users' => $list->execute($status, $search),
            'counts' => $list->counts(),
            'roles' => UserRole::cases(),
            'customRoles' => $customRoles,
        ], $fraudData, $sessionData));
    }

    public function updateSessionPolicy(Request $request)
    {
        $validated = $request->validate([
            'token_ttl_hours' => ['required', 'integer', 'min:1', 'max:24'],
            'rate_limit_max' => ['required', 'integer', 'min:3', 'max:20'],
            'require_2fa' => ['nullable', 'boolean'],
        ]);

        session([
            'session_policy' => [
                'token_ttl_hours' => (int) $validated['token_ttl_hours'],
                'rate_limit_max' => (int) $validated['rate_limit_max'],
                'require_2fa' => (bool) ($validated['require_2fa'] ?? false),
                'geo_anomaly_alert' => true,
            ],
        ]);

        return redirect()->route('admin.users.index', ['tab' => 'sessions'])
            ->with('status', 'Kebijakan keamanan sesi & batas token berhasil diperbarui.');
    }

    public function storeCustomRole(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:10'],
            'institution' => ['required', 'string', 'max:150'],
            'access_level' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:1000'],
            'permissions' => ['nullable', 'array'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['created_by'] = auth()->id();

        if (Schema::hasTable('custom_roles')) {
            CustomRole::updateOrCreate(
                ['code' => $validated['code']],
                $validated
            );
            session()->forget('custom_roles');
        } else {
            $existing = session('custom_roles', []);
            $existing[$validated['code']] = (object) $validated;
            session(['custom_roles' => $existing]);
        }

        return redirect()->route('admin.users.index', ['tab' => 'rbac'])
            ->with('status', "Peran khusus baru \"{$validated['code']} - {$validated['name']}\" berhasil ditambahkan ke Matriks RBAC.");
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role_enum' => ['required', 'string'],
        ]);

        $user->forceFill([
            'role_enum' => $validated['role_enum'],
        ])->save();

        return redirect()->back()->with('status', "Peran RBAC untuk {$user->name} berhasil diperbarui.");
    }

    public function exportAuditLog(): StreamedResponse
    {
        $users = User::query()
            ->leftJoin('regions', 'regions.id', '=', 'users.region_id')
            ->select('users.*', 'regions.name as region_name')
            ->orderBy('users.id')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="audit-log-keamanan-eduinfra-'.date('Ymd-His').'.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($users) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID Pengguna',
                'Nama Lengkap',
                'Email',
                'Nomor Identitas (NIP/NIK)',
                'Nomor Seluler',
                'Peran RBAC (role_enum)',
                'Kartu Pendaftaran',
                'Instansi / Satuan Kerja',
                'Wilayah Koridor 3T',
                'Status Verifikasi',
                'Waktu Registrasi',
                'Terakhir Login',
                'Total Frekuensi Login',
            ]);

            foreach ($users as $u) {
                fputcsv($handle, [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->identity_number ?? '-',
                    $u->phone ?? '-',
                    $u->role_enum ?? 'belum_ditetapkan',
                    $u->registration_role ?? '-',
                    $u->organization ?? '-',
                    $u->region_name ?? 'Nasional',
                    $u->is_verified ? 'Aktif & Terverifikasi' : ($u->rejected_at ? 'Ditolak' : 'Menunggu Verifikasi'),
                    $u->created_at ? $u->created_at->format('Y-m-d H:i:s') : '-',
                    $u->last_login_at ?? 'Belum pernah',
                    $u->login_count ?? 0,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
