<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/** One button to clear every Laravel cache (for after an update on the live server). */
class CacheController extends Controller
{
    /** What is cleared, in order: label => artisan command */
    private const STEPS = [
        'Application cache' => 'cache:clear',
        'Config cache'      => 'config:clear',
        'Route cache'       => 'route:clear',
        'View cache'        => 'view:clear',
        'Event cache'       => 'event:clear',
        'Compiled files'    => 'clear-compiled',
    ];

    public function index()
    {
        return view('admin.cache.index', ['steps' => array_keys(self::STEPS)]);
    }

    public function clear(): RedirectResponse
    {
        $failed = [];

        foreach (self::STEPS as $label => $command) {
            try {
                Artisan::call($command);
            } catch (\Throwable $e) {
                $failed[] = $label;
                Log::warning("Clear cache: {$command} failed: " . $e->getMessage());
            }
        }

        if ($failed) {
            return back()->with('error', 'Some caches could not be cleared: ' . implode(', ', $failed) . '. Please check the server logs.');
        }

        return back()->with('success', 'All caches cleared. The website will show the latest data now.');
    }
}
