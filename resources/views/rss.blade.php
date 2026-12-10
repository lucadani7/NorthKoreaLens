{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $title }}</title>
        <link>{{ $link }}</link>
        <description>{{ $description }}</description>
        <language>{{ $language }}</language>
@if ($updated)
        <lastBuildDate>{{ $updated }}</lastBuildDate>
@endif
        <atom:link href="{{ $self }}" rel="self" type="application/rss+xml"/>
@foreach ($items as $item)
        <item>
            <title>{{ $item['title'] }}</title>
            <link>{{ $item['link'] }}</link>
            <guid isPermaLink="{{ isset($item['guid']) ? 'false' : 'true' }}">{{ $item['guid'] ?? $item['link'] }}</guid>
@if ($item['date'])
            <pubDate>{{ $item['date'] }}</pubDate>
@endif
@if ($item['section'])
            <category>{{ $item['section'] }}</category>
@endif
@if ($item['description'])
            <description>{{ $item['description'] }}</description>
@endif
        </item>
@endforeach
    </channel>
</rss>
