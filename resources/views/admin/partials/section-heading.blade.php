<div class="section-heading">
    <div>
        <h2>{{ $title }}</h2>
        <p>{{ $description }}</p>
    </div>
    @isset($url)
        <a href="{{ $url }}">{!! $linkText !!}</a>
    @endisset
</div>
