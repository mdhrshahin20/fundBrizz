<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * A live health snapshot of the platform's core dependencies for the super-admin.
 * Each check runs a cheap probe and reports ok / warn / down with a note.
 */
class SystemHealthController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/system', [
            'checks' => [
                $this->check('Database', function (): bool {
                    DB::connection()->getPdo();

                    return true;
                }),
                $this->check('Cache', function (): bool {
                    Cache::put('health.ping', '1', 5);

                    return Cache::get('health.ping') === '1';
                }),
                $this->check('Storage', fn (): bool => Storage::disk('local')->put('health.txt', 'ok')
                    && Storage::disk('local')->exists('health.txt')),
                $this->configured('Queue', config('queue.default') !== null, (string) config('queue.default')),
                $this->configured(
                    'Stripe billing',
                    filled(config('cashier.secret')),
                    filled(config('cashier.secret')) ? 'Configured' : 'Keys not set',
                ),
                $this->configured('Mail', config('mail.default') !== null, (string) config('mail.default')),
            ],
            'runtime' => [
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
                'environment' => app()->environment(),
                'debug' => (bool) config('app.debug'),
            ],
        ]);
    }

    /**
     * Run a probe and classify the outcome.
     *
     * @return array{name: string, status: string, note: string}
     */
    private function check(string $name, callable $probe): array
    {
        try {
            $ok = (bool) $probe();

            return ['name' => $name, 'status' => $ok ? 'ok' : 'down', 'note' => $ok ? 'Operational' : 'Not responding'];
        } catch (Throwable $e) {
            return ['name' => $name, 'status' => 'down', 'note' => class_basename($e)];
        }
    }

    /**
     * Report a configuration-driven dependency (warn when unconfigured).
     *
     * @return array{name: string, status: string, note: string}
     */
    private function configured(string $name, bool $ok, string $note): array
    {
        return ['name' => $name, 'status' => $ok ? 'ok' : 'warn', 'note' => $note];
    }
}
