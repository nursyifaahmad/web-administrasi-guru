<?php

namespace App\Http\Controllers;

use App\Services\ChangelogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UpdateLogController extends Controller
{
    public function index(Request $request, ChangelogService $changelogService): View
    {
        $all = $changelogService->parseEntries();
        $type = in_array($request->query('type'), ['all', 'major', 'minor', 'patch'], true)
            ? (string) $request->query('type')
            : 'all';
        $q = trim((string) $request->query('q', ''));
        $keyword = mb_strtolower($q, 'UTF-8');

        $filtered = array_values(array_filter($all, function (array $entry) use ($type, $keyword): bool {
            if ($type !== 'all' && $entry['type'] !== $type) {
                return false;
            }
            if ($keyword !== '' && ! str_contains($entry['search_blob'], $keyword)) {
                return false;
            }

            return true;
        }));

        return view('workspace.update-logs.index', [
            'appVersion' => 'v' . ltrim((string) config('app.version', '1.6.0'), 'vV'),
            'totalReleases' => count($all),
            'minorCount' => count(array_filter($all, fn (array $e): bool => in_array($e['type'], ['major', 'minor'], true))),
            'patchCount' => count(array_filter($all, fn (array $e): bool => $e['type'] === 'patch')),
            'entries' => $filtered,
            'activeType' => $type,
            'searchQuery' => $q,
        ]);
    }
}
