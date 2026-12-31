{{-- Isi graf sebagai jadual, untuk pembaca skrin. --}}
<table>
    <caption>{{ $caption }}</caption>
    <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
    <tbody>@foreach ($rows as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
</table>
