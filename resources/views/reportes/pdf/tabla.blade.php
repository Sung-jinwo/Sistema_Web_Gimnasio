<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>
@page { margin: 20px; }
body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
h1 { font-size: 16px; color: #be185d; } table { width: 100%; border-collapse: collapse; table-layout: fixed; }
th, td { border: 1px solid #d1d5db; padding: 5px; overflow-wrap: break-word; word-wrap: break-word; }
th { background: #fce7f3; text-align: left; } thead { display: table-header-group; } tr { page-break-inside: avoid; }
</style></head><body>
<h1>{{ $title }}</h1><p>{{ count($rows) }} registros · Generado: {{ now()->format('d/m/Y H:i') }}</p>
<table><thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
<tbody>@forelse($rows as $row)<tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($headings) }}">Sin resultados.</td></tr>@endforelse</tbody></table>
</body></html>
