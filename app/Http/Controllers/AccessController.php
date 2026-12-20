<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\DashboardProfessionalRankings;
use App\Models\AdminGoal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AccessController
{
    private const UNITS = ['santa_quiteria' => 'Santa Quitéria', 'sobral' => 'Sobral'];

    public function index()
    {
        $professionals = DashboardProfessionalRankings::prepare(Request::create('/'), null)['professionals'] ?? [];

        return view('access', [
            'users' => User::orderBy('name')->get(),
            'professionals' => $professionals,
            'units' => self::UNITS,
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer|min:1',
            'role' => ['required', Rule::in(['manager', 'barber', 'disabled'])],
            'units' => 'required_if:role,manager|array|min:1',
            'units.*' => [Rule::in(array_keys(self::UNITS)), 'string', 'distinct'],
            'professional' => 'required_if:role,barber|nullable|string',
            'name' => 'required_without:id|nullable|string|max:100',
            'email' => 'required_without:id|nullable|email|max:254|unique:users',
            'password' => 'required_without:id|nullable|string|min:12|confirmed',
        ], ['*' => 'Confira os dados, o e-mail único, a senha e os vínculos.']);

        if (isset($data['id'])) {
            $user = User::findOrFail($data['id']);
        } else {
            $user = new User($request->only('name', 'email', 'password'));
        }
        abort_if($user->isDashboardAdmin(), 403);

        $access = ['role' => $data['role']];
        if ($data['role'] === 'barber') {
            $key = $data['professional'];
            $options = DashboardProfessionalRankings::prepare(Request::create('/'), null)['professionals'] ?? [];
            abort_unless(isset($options[$key]), 422);
            $access['professional'] = $key;
            $access['units'] = [explode(':', $key, 2)[0]];
        } elseif ($data['role'] === 'manager') {
            $access['units'] = array_values($data['units']);
        }
        $user->dashboard_access = $access;
        $user->save();

        return redirect()->route('users')->with('status', 'Permissões salvas.');
    }

    public function panel(Request $request)
    {
        $access = $request->user()->dashboard_access;
        $unit = $request->query('unit_id', $access['units'][0]);
        $professional = $access['professional'] ?? null;
        abort_unless(in_array($unit, $access['units'], true), 403);
        abort_if(array_diff(array_keys($request->query()), ['unit_id']), 403);

        // Only pass server-side scope to the report. Never send the full snapshot to Blade.
        $report = DashboardProfessionalRankings::prepare(Request::create('/'), $unit);
        $rows = collect($report['summary'] ?? [])->filter(fn ($row, $key) => str_starts_with($key, $unit.':') && (! $professional || $key === $professional)
        );
        $goals = AdminGoal::where('unit_id', $unit)
            ->where('professional_key', $professional ?? 'todos')
            ->where('period', now()->format('Y-m'))->get();

        return view('access', [
            'rows' => $rows, 'goals' => $goals, 'unit' => $unit,
            'units' => array_intersect_key(self::UNITS, array_flip($access['units'])),
            'period' => isset($report['from']) ? $report['from'].' a '.$report['to'] : '',
        ]);
    }
}
