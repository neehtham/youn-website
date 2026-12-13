@if($ordered)<ol>@else<ul>@endif
@foreach($items as $item)
    <li>
        {!! is_array($item) ? ($item['content'] ?? '') : $item !!}
        @if(is_array($item) && !empty($item['items']))
            @include('content.list', ['items' => $item['items'], 'ordered' => $ordered])
        @endif
    </li>
@endforeach
@if($ordered)</ol>@else</ul>@endif
