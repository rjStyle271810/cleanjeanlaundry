@if((request()->is('admin') || request()->is('admin/*')) && auth()->check())
    @include('errors.admin-404')
@else
    @include('errors.frontend-404')
@endif
