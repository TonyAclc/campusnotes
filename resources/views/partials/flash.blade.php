{{-- One-off feedback after a form posts: "status" for success, "error" for a refused action. --}}
@if (session('status') || session('error'))
    <div class="container flash">
        @if (session('status'))
            <x-notice tone="success" role="status">{{ session('status') }}</x-notice>
        @endif

        @if (session('error'))
            <x-notice tone="error" role="alert">{{ session('error') }}</x-notice>
        @endif
    </div>
@endif
