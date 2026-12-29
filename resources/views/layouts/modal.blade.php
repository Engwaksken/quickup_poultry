{{-- A page's content without the sidebar and header, for showing inside a pop-up. --}}
<div data-modal-fragment data-title="@yield('title')">
    @yield('content')
    @stack('scripts')
</div>
