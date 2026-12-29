<ul>
    @foreach($records as $record)
        <li><a href="{{ $url($record) }}">{{ $record->title }}</a></li>
    @endforeach
</ul>
{{ $records->links() }}
