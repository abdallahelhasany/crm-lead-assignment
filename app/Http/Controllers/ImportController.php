<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportLeadsRequest;
use App\Services\CsvLeadImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ImportController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', \App\Models\Lead::class);

        return view('imports.create', [
            'columns' => ['name', 'email', 'phone', 'company', 'region', 'source', 'product', 'message'],
        ]);
    }

    public function store(ImportLeadsRequest $request, CsvLeadImporter $importer): RedirectResponse
    {
        $this->authorize('create', \App\Models\Lead::class);

        $path = $request->file('file')?->getRealPath();

        if (! is_string($path)) {
            return back()->withErrors(['file' => 'The upload did not arrive. Try again.']);
        }

        try {
            $report = $importer->import($path, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        return redirect()
            ->route('imports.create')
            ->with('status', 'Import finished. '.$report->summary())
            ->with('import_report', [
                'summary' => $report->summary(),
                'assigned' => $report->assigned,
                'queued' => $report->queued,
                'truncated' => $report->truncated,
                'errors' => $report->errors,
                'created' => collect($report->created)->map(fn ($lead) => [
                    'id' => $lead->getKey(),
                    'name' => $lead->name,
                    'assignee' => $lead->assignee?->name,
                ])->all(),
            ]);
    }
}
