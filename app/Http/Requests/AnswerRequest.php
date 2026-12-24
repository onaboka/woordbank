<?php

namespace App\Http\Requests;

use App\Enums\TaskType;
use App\Models\PracticeRound;
use App\Models\PracticeTask;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AnswerRequest extends FormRequest
{
    private ?PracticeTask $task = null;

    public function authorize(): bool
    {
        return (bool) Gate::authorize('update', $this->route('round'));
    }

    public function task(): PracticeTask
    {
        /** @var PracticeRound $round */
        $round = $this->route('round');

        return $this->task ??= $round->tasks()->where('position', $this->route('position'))->firstOrFail();
    }

    /** "Show answer" is only there for the translation task. */
    public function wantsAnswer(): bool
    {
        return $this->task()->type === TaskType::Translate && $this->boolean('show');
    }

    public function rules(): array
    {
        if ($this->wantsAnswer()) {
            return [];
        }

        $prompt = $this->task()->prompt;

        return match ($this->task()->type) {
            TaskType::Translate, TaskType::Question => ['answer' => ['required', 'string', 'max:300']],
            TaskType::Gap => ['answer' => ['required', 'string', Rule::in($prompt['options'])]],
            TaskType::Article => ['answer' => ['required', 'string', Rule::in(['de', 'het'])]],
            TaskType::Build => [
                'answer' => ['bail', 'required', 'array', 'list', $this->sameWords($prompt['tokens'])],
                'answer.*' => ['string'],
            ],
        };
    }

    public function messages(): array
    {
        return ['answer.required' => 'Write or choose an answer first.'];
    }

    /** @param list<string> $tokens */
    private function sameWords(array $tokens): Closure
    {
        return function (string $attribute, array $value, Closure $fail) use ($tokens): void {
            $value = array_filter($value, is_string(...));
            sort($value);
            sort($tokens);

            if ($value !== $tokens) {
                $fail('Use every word one time.');
            }
        };
    }
}
