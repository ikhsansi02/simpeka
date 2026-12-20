@if (isset($class))
    <div class="{{ $class }}">
@endif

@if (isset($onEachSide))
    {{ $paginator->onEachSide($onEachSide)->links() }}
@else
    {{ $paginator->links() }}
@endif

@if (isset($class))
    </div>
@endif
