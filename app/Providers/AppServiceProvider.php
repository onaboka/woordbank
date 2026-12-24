<?php

namespace App\Providers;

use App\Services\Ai\AiDriver;
use App\Services\Ai\AnthropicDriver;
use App\Services\Ai\FakeDriver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiDriver::class, fn (): AiDriver => match (config('services.ai.driver')) {
            'fake' => new FakeDriver,
            'anthropic' => new AnthropicDriver(
                config('services.ai.key'),
                config('services.ai.model'),
                config('services.ai.timeout'),
            ),
            default => throw new InvalidArgumentException('AI_DRIVER must be "fake" or "anthropic".'),
        });
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
