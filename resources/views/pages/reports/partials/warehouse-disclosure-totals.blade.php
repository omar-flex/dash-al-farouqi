<tr style="background: #eaeaea; font-weight: bold;">
    @foreach($columns as $key)
        @if($columnDefinitions[$key]['total'])
            <td class="text-danger">{{ $formatTotal($key, $customer->totals[$key] ?? 0) }}</td>
        @else
            <td></td>
        @endif
    @endforeach
</tr>
