<table>
    <thead>
        <tr>
            <th colspan="2">{{ $group['title'] }}</th>
            <th class="num">{{ number_format((float) $group['total'], 0, '.', ' ') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse($group['lines'] as $line)
            <tr>
                <td class="code">{{ $line['code'] }}</td>
                <td>{{ $line['name'] }}</td>
                <td class="num">{{ number_format((float) $line['amount'], 0, '.', ' ') }}</td>
            </tr>
        @empty
            <tr>
                <td></td>
                <td class="empty">None</td>
                <td class="num">0</td>
            </tr>
        @endforelse
    </tbody>
</table>
