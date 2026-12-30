<table>
    <thead>
    <tr>
        <th>Check</th>
        <th>Required</th>
        <th>Current</th>
        <th>Status</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($report['checks'] as $check)
        <tr>
            <td>{{ $check['name'] ?? ($check['path'] ?? 'Check') }}</td>
            <td>
                @if (array_key_exists('required', $check) && is_bool($check['required']))
                    {{ $check['required'] ? 'Yes' : 'Optional' }}
                @else
                    {{ $check['required'] ?? '—' }}
                @endif
            </td>
            <td>
                @if (isset($check['current']))
                    {{ $check['current'] }}
                @elseif (isset($check['loaded']))
                    {{ $check['loaded'] ? 'loaded' : 'missing' }}
                @elseif (isset($check['writable']))
                    {{ $check['writable'] ? 'writable' : 'not writable' }}
                @else
                    —
                @endif
            </td>
            <td>
                @if ($check['passed'])
                    <span class="badge badge-ok">Passed</span>
                @else
                    <span class="badge badge-fail">Failed</span>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

@if ($report['passed'])
    <div class="alert alert-ok">All checks passed. You can continue.</div>
@else
    <div class="alert alert-error">One or more checks failed. Resolve them before continuing. See INSTALLATION.md for manual guidance.</div>
@endif
