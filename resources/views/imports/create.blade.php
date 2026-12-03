@extends('layouts.app')

@section('title', 'Import leads')
@section('heading', 'Import leads from CSV')
@section('lede', 'Every row goes through the same rules as a single lead. Rows that fail validation are listed by row number and skipped, the rest still import.')
@section('actions')
    <a class="btn btn-quiet" href="{{ route('leads.index') }}">Back to leads</a>
@endsection

@section('content')
    @php($report = session('import_report'))

    @if ($report)
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Last import</h2>
                <span class="badge badge-{{ $report['errors'] === [] ? 'ok' : 'warn' }}">{{ $report['summary'] }}</span>
            </div>

            @if ($report['truncated'])
                <p class="hint">The file had more than 2000 rows. Only the first 2000 were imported.</p>
            @endif

            @if ($report['errors'] !== [])
                <h3 class="sub-title">Rejected rows</h3>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr><th class="num">Row</th><th>Reason</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($report['errors'] as $error)
                            <tr>
                                <td class="num">{{ $error['row'] }}</td>
                                <td>{{ $error['message'] }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($report['created'] !== [])
                <h3 class="sub-title">Imported</h3>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr><th class="num">Lead</th><th>Name</th><th>Owner</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($report['created'] as $row)
                            <tr>
                                <td class="num">#{{ $row['id'] }}</td>
                                <td><a class="link-strong" href="{{ route('leads.show', $row['id']) }}">{{ $row['name'] }}</a></td>
                                <td>{{ $row['assignee'] ?? 'Waiting in the queue' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <div class="grid grid-main">
        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Upload a file</h2>
            </div>
            <form method="post" action="{{ route('imports.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="field">
                    <label for="file">CSV file</label>
                    <input id="file" name="file" type="file" accept=".csv,text/csv" required>
                    <p class="hint">Up to 4 MB, comma or semicolon separated, first row is the header.</p>
                </div>
                <button type="submit" class="btn btn-primary">Import and route</button>
            </form>
        </section>

        <section class="card">
            <div class="card-head">
                <h2 class="card-title">Columns</h2>
            </div>
            <p class="meta">Only <strong>name</strong> is required. Extra columns are ignored.</p>
            <ul class="plain-list plain-list-tight">
                @foreach ($columns as $column)
                    <li><code class="code">{{ $column }}</code></li>
                @endforeach
            </ul>
            <p class="hint">A sample file lives at <code class="code">database/samples/leads.csv</code> in the repository.</p>
        </section>
    </div>
@endsection
