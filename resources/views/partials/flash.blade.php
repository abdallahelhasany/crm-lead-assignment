@if (session('status'))
    <div class="alert alert-ok" role="status">
        <strong>{{ session('status') }}</strong>
        @if (session('status_detail'))
            <span class="alert-detail">{{ session('status_detail') }}</span>
        @endif
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>{{ $errors->first() }}</strong>
        @if ($errors->count() > 1)
            <ul class="alert-list">
                @foreach ($errors->all() as $error)
                    @continue($loop->first)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
