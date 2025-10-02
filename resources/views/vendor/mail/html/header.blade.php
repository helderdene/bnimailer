@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@php
    // Use a static hosted version of the logo for email compatibility
    // This SVG data URL contains the BNI Eagles logo
    $logoUrl = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjYwIiB2aWV3Qm94PSIwIDAgMjAwIDYwIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPg0KICA8cmVjdCB3aWR0aD0iMjAwIiBoZWlnaHQ9IjYwIiBmaWxsPSJ3aGl0ZSIvPg0KICA8dGV4dCB4PSIxMCIgeT0iNDAiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIzMCIgZm9udC13ZWlnaHQ9ImJvbGQiIGZpbGw9IiNDQzAwMDAiPkJOSTwvdGV4dD4NCiAgPGNpcmNsZSBjeD0iODUiIGN5PSIzMCIgcj0iMyIgZmlsbD0iIzAwNjYzMyIvPg0KICA8dGV4dCB4PSI5NSIgeT0iNDAiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIyNCIgZmlsbD0iIzY2NjY2NiI+RWFnbGVzPC90ZXh0Pg0KPC9zdmc+';

    // Alternative: Use production URL when available
    $appUrl = config('app.url');
    if (!str_contains($appUrl, 'localhost') && !str_contains($appUrl, '.test') && !str_contains($appUrl, '127.0.0.1')) {
        $logoUrl = $appUrl . '/bni.png';
    }
@endphp
<img src="{{ $logoUrl }}" alt="BNI Eagles" style="max-height: 60px; width: auto; display: block;">
</a>
</td>
</tr>
