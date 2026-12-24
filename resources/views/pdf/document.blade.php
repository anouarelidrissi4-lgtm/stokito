<!DOCTYPE html>
<html>
<head>
@include('pdf._head')
</head>
<body>
@php $cadres = $societe->usesCadres($title ?? ''); @endphp
@if ($cadres)
@include('pdf._footer_cadres')
@else
@include('pdf._footer')
@include('pdf._watermark')
@endif
@include($cadres ? 'pdf._cadres' : 'pdf._body')
</body>
</html>
