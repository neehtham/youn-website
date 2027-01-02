@switch($type)
    @case('paragraph')
        <p>{!! $data['text'] ?? '' !!}</p>
        @break
    @case('header')
        @if ((int) ($data['level'] ?? 2) === 3)
            <h3>{!! $data['text'] ?? '' !!}</h3>
        @else
            <h2>{!! $data['text'] ?? '' !!}</h2>
        @endif
        @break
    @case('image')
        @if (filled(data_get($data, 'file.url')))
            <figure>
                <img src="{{ $data['file']['url'] }}" alt="{{ strip_tags($data['alt'] ?? $data['caption'] ?? '') }}" loading="lazy">
                @if (filled($data['caption'] ?? null))
                    <figcaption>{{ strip_tags($data['caption']) }}</figcaption>
                @endif
            </figure>
        @endif
        @break
    @case('quote')
        <blockquote>
            <p>{!! $data['text'] ?? '' !!}</p>
            @if (filled($data['caption'] ?? null))
                <cite>{{ strip_tags($data['caption']) }}</cite>
            @endif
        </blockquote>
        @break
    @case('list')
        @include('content.list', ['items' => $data['items'] ?? [], 'ordered' => ($data['style'] ?? '') === 'ordered'])
        @break
    @case('delimiter')
        <hr>
        @break
@endswitch
