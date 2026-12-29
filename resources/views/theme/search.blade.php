<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>Search | Clean Jean Laundry</title></head>
<body><main><h1>Search results for {{ $term }}</h1><ul>
@foreach($pages as $page)
    <li><a href="{{ \App\Support\ContentPermalink::url($page) }}">{{ $page->title }}</a></li>
@endforeach
</ul>{{ $pages->links() }}</main></body>
</html>
