@foreach (['status', 'success', 'delete'] as $key)
    @if (session($key))
        <p class="notice notice-success" role="status"><x-ui.icon name="check" /> {{ session($key) }}</p>
    @endif
@endforeach
@foreach (['error', 'error1'] as $key)
    @if (session($key))<p class="notice notice-error" role="alert">{{ session($key) }}</p>@endif
@endforeach
@if ($errors->getBag('default')->any())
    <div class="notice notice-error" role="alert" tabindex="-1" data-error-summary>
        <div>
            <strong>Review the highlighted information.</strong>
            <ul class="mb-0">
                @foreach ($errors->getBag('default')->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    </div>
@endif
