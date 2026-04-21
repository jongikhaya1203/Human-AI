<?php
declare(strict_types=1);

namespace HumanAI\Modules\ProjectPlan;

use HumanAI\Core\Auth;
use HumanAI\Core\Controller;
use HumanAI\Core\Database;
use HumanAI\Core\Request;

final class ProjectPlanController extends Controller
{
    public function index(): string
    {
        $uid = (int) Auth::id();
        $plans = Database::all(
            'SELECT * FROM project_plans WHERE user_id = ? ORDER BY created_at DESC',
            [$uid]
        );
        return $this->view('project_plan/index', [
            'title' => 'Project plans',
            'plans' => $plans,
        ]);
    }

    public function create(): string
    {
        $uid = (int) Auth::id();
        $proposals = Database::all('SELECT id, title FROM proposals WHERE user_id = ? ORDER BY title', [$uid]);
        return $this->view('project_plan/edit', [
            'title'     => 'New project plan',
            'plan'      => null,
            'proposals' => $proposals,
        ]);
    }

    public function edit(string $id): string
    {
        $uid = (int) Auth::id();
        $plan = Database::one('SELECT * FROM project_plans WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$plan) {
            $this->flash('danger', 'Plan not found.');
            $this->redirect('/project-plans');
        }
        $proposals = Database::all('SELECT id, title FROM proposals WHERE user_id = ? ORDER BY title', [$uid]);
        return $this->view('project_plan/edit', [
            'title'     => 'Edit project plan',
            'plan'      => $plan,
            'proposals' => $proposals,
        ]);
    }

    public function store(): void
    {
        $uid = (int) Auth::id();
        [$data, $total] = $this->collect();
        if ($data['title'] === '') {
            $this->flash('danger', 'Title is required.');
            $this->redirect('/project-plans/create');
        }
        $id = Database::insert(
            'INSERT INTO project_plans (user_id, proposal_id, title, phases_json, tasks_json, cost_items_json, total_cost, currency, status)
             VALUES (?,?,?,?,?,?,?,?,?)',
            [
                $uid,
                $data['proposal_id'],
                $data['title'],
                $data['phases_json'],
                $data['tasks_json'],
                $data['cost_items_json'],
                $total,
                $data['currency'],
                $data['status'],
            ]
        );
        $this->flash('success', "Plan saved. Total cost: {$data['currency']} " . number_format($total, 2));
        $this->redirect('/project-plans/' . $id);
    }

    public function update(string $id): void
    {
        $uid = (int) Auth::id();
        [$data, $total] = $this->collect();
        Database::exec(
            'UPDATE project_plans
                SET proposal_id=?, title=?, phases_json=?, tasks_json=?, cost_items_json=?, total_cost=?, currency=?, status=?
              WHERE id=? AND user_id=?',
            [
                $data['proposal_id'],
                $data['title'],
                $data['phases_json'],
                $data['tasks_json'],
                $data['cost_items_json'],
                $total,
                $data['currency'],
                $data['status'],
                (int) $id, $uid,
            ]
        );
        $this->flash('success', 'Plan updated.');
        $this->redirect('/project-plans/' . (int) $id);
    }

    public function show(string $id): string
    {
        $uid = (int) Auth::id();
        $plan = Database::one('SELECT * FROM project_plans WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        if (!$plan) {
            $this->flash('danger', 'Plan not found.');
            $this->redirect('/project-plans');
        }
        return $this->view('project_plan/show', [
            'title'  => 'Plan · ' . $plan['title'],
            'plan'   => $plan,
            'phases' => json_decode($plan['phases_json']    ?? '[]', true) ?: [],
            'tasks'  => json_decode($plan['tasks_json']     ?? '[]', true) ?: [],
            'costs'  => json_decode($plan['cost_items_json']?? '[]', true) ?: [],
        ]);
    }

    public function delete(string $id): void
    {
        $uid = (int) Auth::id();
        Database::exec('DELETE FROM project_plans WHERE id = ? AND user_id = ?', [(int) $id, $uid]);
        $this->flash('success', 'Plan deleted.');
        $this->redirect('/project-plans');
    }

    /** @return array{0: array<string,mixed>, 1: float} */
    private function collect(): array
    {
        $title    = trim((string) Request::input('title', ''));
        $propId   = (int) Request::input('proposal_id', 0) ?: null;
        $currency = strtoupper(substr((string) Request::input('currency', 'USD'), 0, 10)) ?: 'USD';
        $status   = (string) Request::input('status', 'draft');
        if (!in_array($status, ['draft','active','done','cancelled'], true)) {
            $status = 'draft';
        }

        $phases = $this->rowsFromInput('phase_name', ['phase_name','phase_start','phase_end','phase_deliverables']);
        $tasks  = $this->rowsFromInput('task_name',  ['task_name','task_owner','task_duration']);
        $costs  = $this->rowsFromInput('cost_item',  ['cost_item','cost_qty','cost_unit_cost']);

        // Compute totals for cost items
        $total = 0.0;
        foreach ($costs as &$c) {
            $qty  = (float) ($c['cost_qty']       ?? 0);
            $unit = (float) ($c['cost_unit_cost'] ?? 0);
            $c['total'] = round($qty * $unit, 2);
            $total += $c['total'];
        }
        unset($c);

        return [[
            'proposal_id'      => $propId,
            'title'            => $title,
            'phases_json'      => json_encode($phases, JSON_UNESCAPED_UNICODE),
            'tasks_json'       => json_encode($tasks,  JSON_UNESCAPED_UNICODE),
            'cost_items_json'  => json_encode($costs,  JSON_UNESCAPED_UNICODE),
            'currency'         => $currency,
            'status'           => $status,
        ], round($total, 2)];
    }

    /**
     * Turn parallel arrays like phase_name[]=..., phase_start[]=... into rows.
     */
    private function rowsFromInput(string $anchor, array $fields): array
    {
        $anchorVals = (array) Request::input($anchor, []);
        $n = count($anchorVals);
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $row = [];
            $hasAny = false;
            foreach ($fields as $f) {
                $arr = (array) Request::input($f, []);
                $v = isset($arr[$i]) ? trim((string) $arr[$i]) : '';
                $row[$f] = $v;
                if ($v !== '') {
                    $hasAny = true;
                }
            }
            if ($hasAny) {
                $out[] = $row;
            }
        }
        return $out;
    }
}
