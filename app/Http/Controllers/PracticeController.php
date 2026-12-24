<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Enums\TaskType;
use App\Enums\Verdict;
use App\Http\Requests\AnswerRequest;
use App\Http\Requests\StartPracticeRequest;
use App\Models\PracticeRound;
use App\Models\PracticeTask;
use App\Services\Ai\AiUnavailable;
use App\Services\Practice\AnswerChecker;
use App\Services\Practice\AnswerRecorder;
use App\Services\Practice\RoundBuilder;
use App\Services\Practice\RoundResults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PracticeController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('practice/Index', ['hasWords' => $request->user()->words()->exists()]);
    }

    public function store(StartPracticeRequest $request, RoundBuilder $builder): RedirectResponse
    {
        $round = $builder->start(
            $request->user(),
            $request->enum('type', TaskType::class),
            $request->enum('language', Language::class),
            $request->word(),
        );

        return redirect()->route('practice.task', [$round, 1]);
    }

    public function show(PracticeRound $round, int $position): Response|RedirectResponse
    {
        Gate::authorize('view', $round);

        $tasks = $round->tasks()->get();
        $task = $tasks->firstWhere('position', $position) ?? abort(404);
        $next = $tasks->firstWhere('verdict', null)?->position;

        // Tasks open one after another.
        if ($next !== null && $position > $next) {
            return redirect()->route('practice.task', [$round, $next]);
        }

        return Inertia::render('practice/Task', [
            'round' => ['id' => $round->id, 'total' => $tasks->count()],
            'task' => $this->task($task),
        ]);
    }

    public function answer(AnswerRequest $request, PracticeRound $round, int $position, AnswerChecker $checker, AnswerRecorder $recorder): RedirectResponse
    {
        $task = $request->task();
        $answer = $request->wantsAnswer() ? null : $request->validated('answer');

        try {
            $result = $answer === null
                ? [
                    'verdict' => Verdict::Wrong->value,
                    'explanation' => 'You will see this word again in your next round.',
                    'corrected' => $task->solution['translation'],
                ]
                : $checker->check($request->user(), $task, $answer);
        } catch (AiUnavailable $exception) {
            // Nothing is saved, so the answer does not count as wrong.
            return back()->withErrors(['ai' => $exception->getMessage()]);
        }

        $recorder->record($task, $answer, $result);

        return redirect()->route('practice.task', [$round, $position]);
    }

    public function results(PracticeRound $round, RoundResults $results): Response|RedirectResponse
    {
        Gate::authorize('view', $round);

        $open = $round->tasks()->whereNull('verdict')->first();

        if ($open) {
            return redirect()->route('practice.task', [$round, $open->position]);
        }

        return Inertia::render('practice/Results', $results->for($round));
    }

    /**
     * The solution is never part of this. Only after an answer does the user see the correction.
     *
     * @return array<string, mixed>
     */
    private function task(PracticeTask $task): array
    {
        $last = collect($task->attempts)->last();

        return [
            ...$task->only('id', 'position', 'type', 'prompt'),
            'feedback' => $last ? collect($last)->only('answer', 'verdict', 'explanation', 'corrected')->all() : null,
        ];
    }
}
