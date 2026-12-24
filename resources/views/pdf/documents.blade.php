{{-- several documents in one PDF, one per page (e.g. the delivery notes selected in the list), 2026-11-27 --}}
<!DOCTYPE html>
<html>
<head>
@include('pdf._head')
</head>
<body>
@php $cadres = $societe->usesCadres($docs[0]['title'] ?? ''); @endphp
@if ($cadres)
@include('pdf._footer_cadres', ['title' => $docs[0]['title'] ?? ''])
@else
@include('pdf._footer')
@include('pdf._watermark', $docs[0] ?? [])
@endif
@foreach ($docs as $doc)
    <div @if (! $loop->last) style="page-break-after: always;" @endif>
        @include($cadres ? 'pdf._cadres' : 'pdf._body', $doc)
    </div>
@endforeach
</body>
</html>
