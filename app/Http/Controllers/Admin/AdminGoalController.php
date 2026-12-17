<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminGoal;
use App\Models\AdminProfessionalWorkday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class AdminGoalController extends Controller
{
    public function storeWorkdays(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'schedule_unit' => ['required', Rule::in(['santa_quiteria', 'sobral'])],
            'schedule_period' => ['required', 'date_format:Y-m'],
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*' => ['present', 'array'],
            'schedules.*.*' => ['integer', 'between:0,7'],
        ]);
        $validator->after(function ($validator) use ($request): void {
            $unit = $request->input('schedule_unit');
            if (! in_array($unit, ['santa_quiteria', 'sobral'], true)) return;
            $candidate = Request::create('/admin/dashboard', 'GET', array_merge($request->query(), ['unit_id' => $unit]));
            $available = DashboardProfessionalRankings::prepare($candidate, $unit)['professionals'] ?? [];
            foreach (array_keys($request->input('schedules', [])) as $professional) {
                if (! is_string($professional) || ! isset($available[$professional]) || ! str_starts_with($professional, $unit.':')) {
                    $validator->errors()->add('schedules', 'A lista contém um profissional que não pertence à unidade selecionada.');
                    break;
                }
            }
        });
        $data = $validator->validate();
        \Illuminate\Support\Facades\DB::transaction(function () use ($data): void {
            foreach ($data['schedules'] as $professional => $weekdays) {
                $weekdays = array_values(array_unique(array_filter(array_map('intval', $weekdays), fn ($day) => $day >= 1 && $day <= 7)));
                sort($weekdays);
                AdminProfessionalWorkday::updateOrCreate(
                    ['unit_id' => $data['schedule_unit'], 'professional_key' => $professional, 'period' => $data['schedule_period']],
                    ['weekdays' => $weekdays],
                );
            }
        });

        $query = array_filter([
            'unit_id' => $data['schedule_unit'],
            'schedule_unit' => $data['schedule_unit'],
            'schedule_period' => $data['schedule_period'],
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()->to(route('admin.dashboard', $query).'#configuracao')->with('status', 'Dias de trabalho salvos para o mês selecionado.');
    }

    public function professionals(Request $request)
    {
        $unit = $request->query('unit');
        abort_unless(in_array($unit, ['santa_quiteria', 'sobral'], true), 422);
        $source = DashboardProfessionalRankings::prepare(Request::create('/admin/dashboard', 'GET', ['unit_id' => $unit]), $unit);
        $rows = [];
        foreach (($source['professionals'] ?? []) as $key => $label) {
            $rows[] = ['key' => $key, 'label' => $label];
        }

        return response()->json(['professionals' => $rows]);
    }

    public function store(Request $request): RedirectResponse
    {
        $inputGoals = $request->input('goals');
        if (! is_array($inputGoals)) {
            $inputGoals = [$request->input('metric_key') => $request->input('target_value')];
        }
        $validator = Validator::make($request->all(), [
            'goal_unit' => ['required', Rule::in(array_keys(AdminGoal::UNITS))],
            'professional_key' => ['required', 'string', 'max:96'],
            'goal_period' => ['required', 'date_format:Y-m'],
            'goals' => ['array'],
            'goals.*' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'metric_key' => ['nullable', Rule::in(array_keys(AdminGoal::METRICS))],
            'target_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ], [
            'goal_unit.required' => 'Selecione a unidade da meta.',
            'goal_period.date_format' => 'Informe o mês da meta no formato AAAA-MM.',
            'metric_key.required' => 'Selecione o indicador da meta.',
            'target_value.required' => 'Informe o valor da meta.',
            'target_value.numeric' => 'O valor da meta deve ser numérico.',
            'target_value.min' => 'A meta não pode ser negativa.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $goals = $request->input('goals');
            if (! is_array($goals)) {
                $goals = [$request->input('metric_key') => $request->input('target_value')];
            }
            $goals = array_filter($goals, fn ($value) => $value !== null && $value !== '');
            if ($goals === []) {
                $validator->errors()->add('goals', 'Informe pelo menos uma meta.');
            }
            foreach ($goals as $metric => $value) {
                if (! isset(AdminGoal::METRICS[$metric]) || ! is_numeric($value)) {
                    $validator->errors()->add('goals', 'Confira os indicadores e valores informados.');
                    continue;
                }
                if (in_array($metric, AdminGoal::INTEGER_METRICS, true) && floor((float) $value) !== (float) $value) {
                    $validator->errors()->add('goals', 'Clientes e ativações devem ser números inteiros.');
                }
                if (in_array($metric, AdminGoal::PERCENT_METRICS, true) && (float) $value > 100) {
                    $validator->errors()->add('goals', 'Cada percentual deve estar entre 0 e 100.');
                    if ($request->filled('metric_key')) {
                        $validator->errors()->add('target_value', 'Cada percentual deve estar entre 0 e 100.');
                    }
                }
            }
            $pillarTotal = array_sum(array_map('floatval', array_intersect_key($goals, array_flip(AdminGoal::PERCENT_METRICS))));
            if ($pillarTotal > 100.00001) {
                $validator->errors()->add('goals', 'A soma dos quatro pilares não pode ultrapassar 100%.');
                if ($request->filled('metric_key')) {
                    $validator->errors()->add('target_value', 'A soma das metas de composição não pode ultrapassar 100%.');
                }
            }
            if ($request->filled('metric_key') && isset(AdminGoal::METRICS[$request->input('metric_key')])
                && in_array($request->input('metric_key'), AdminGoal::PERCENT_METRICS, true)
                && is_numeric($request->input('target_value'))) {
                $alreadySet = AdminGoal::query()->where('unit_id', $request->input('goal_unit'))
                    ->where('professional_key', $request->input('professional_key', 'todos'))
                    ->where('period', $request->input('goal_period'))
                    ->whereIn('metric_key', AdminGoal::PERCENT_METRICS)
                    ->where('metric_key', '!=', $request->input('metric_key'))->sum('target_value');
                if ((float) $alreadySet + (float) $request->input('target_value') > 100.00001) {
                    $validator->errors()->add('target_value', 'A soma das metas de composição não pode ultrapassar 100%.');
                }
            }
            $unit = $request->input('goal_unit');
            $professional = $request->input('professional_key');
            if ($unit === 'todas' && $professional !== 'todos') {
                $validator->errors()->add('professional_key', 'Selecione uma unidade para cadastrar meta individual.');
            } elseif ($unit !== 'todas' && $professional !== 'todos') {
                $candidateRequest = Request::create('/admin/dashboard', 'GET', array_merge($request->query(), ['unit_id' => $unit]));
                $available = DashboardProfessionalRankings::prepare($candidateRequest, $unit)['professionals'] ?? [];
                if (! isset($available[$professional]) || ! str_starts_with($professional, $unit.':')) {
                    $validator->errors()->add('professional_key', 'Profissional não encontrado para a unidade selecionada.');
                }
            }
        });

        $data = $validator->validate();
        $goals = is_array($request->input('goals')) ? $request->input('goals') : [$request->input('metric_key') => $request->input('target_value')];
        DB::transaction(function () use ($data, $goals): void {
            foreach ($goals as $metric => $value) {
                if ($value === null || $value === '') continue;
                AdminGoal::updateOrCreate(
                    ['unit_id' => $data['goal_unit'], 'professional_key' => $data['professional_key'], 'period' => $data['goal_period'], 'metric_key' => $metric],
                    ['target_value' => $value],
                );
            }
        });

        return $this->backToGoals($request, $data['goal_period'], $data['goal_unit'], $data['professional_key'])
            ->with('status', 'Meta salva.');
    }

    public function destroy(Request $request, AdminGoal $goal): RedirectResponse
    {
        $period = $goal->period;
        $unit = $goal->unit_id;
        $professional = $goal->professional_key;
        $goal->delete();

        return $this->backToGoals($request, $period, $unit, $professional)->with('status', 'Meta removida.');
    }

    private function backToGoals(Request $request, string $period, string $unit, string $professional): RedirectResponse
    {
        $query = array_filter([
            'month' => $request->query('month'),
            'unit_id' => $request->query('unit_id'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'indicator_id' => $request->query('indicator_id'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'goal_period' => $period,
            'goal_unit' => $unit,
            'goal_professional' => $professional,
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()->to(route('admin.dashboard', $query).'#metas');
    }
}
