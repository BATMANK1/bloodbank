{{--
    The last call of one panel: raw request, raw response, status and time.
    $result is a WebServicesDemoService call array, or null when nothing was sent yet.
--}}
<div id="{{ $panel }}-result" class="mt-4 border-top pt-3" tabindex="-1">
    <h3 class="h6">{{ __('webservices.result.title') }}</h3>

    @if ($result === null)
        <p class="small text-body-secondary mb-0">{{ __('webservices.result.none') }}</p>
    @else
        @if ($result['response'] !== null)
            @php($ok = $result['response']['status'] < 400)
            <p class="d-flex flex-wrap gap-3 align-items-center">
                <span @class(['badge fs-6', 'text-bg-success' => $ok, 'text-bg-danger' => ! $ok])>
                    <i @class(['bi me-1', 'bi-check-circle' => $ok, 'bi-x-octagon' => ! $ok]) aria-hidden="true"></i>
                    {{ __('webservices.result.status') }}: <bdi>{{ $result['response']['status'] }} {{ $result['response']['reason'] }}</bdi>
                </span>
                <span><i class="bi bi-stopwatch me-1" aria-hidden="true"></i>{{ __('webservices.result.time', ['ms' => $result['duration_ms']]) }}</span>
            </p>
        @else
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ __('webservices.result.no_response', ['message' => $result['error']]) }}
            </div>
        @endif

        <h4 class="h6 mt-3">{{ __('webservices.result.request') }}</h4>
        <pre class="code-block" dir="ltr"><code>{{ $result['request']['line'] }}</code></pre>
        <details class="mb-2">
            <summary>{{ __('webservices.result.headers') }}</summary>
            <pre class="code-block mt-2" dir="ltr" tabindex="0" aria-label="{{ __('webservices.result.request').' – '.__('webservices.result.headers') }}"><code>{{ $result['request']['headers'] }}</code></pre>
        </details>
        @if ($result['request']['body'] !== null)
            <pre class="code-block" dir="ltr" tabindex="0" aria-label="{{ __('webservices.result.request').' – '.__('webservices.result.body') }}"><code data-highlight="{{ $result['request']['format'] }}">{{ $result['request']['body'] }}</code></pre>
        @endif

        @if ($result['response'] !== null)
            <h4 class="h6 mt-3">{{ __('webservices.result.response') }}</h4>
            <details class="mb-2">
                <summary>{{ __('webservices.result.headers') }}</summary>
                <pre class="code-block mt-2" dir="ltr" tabindex="0" aria-label="{{ __('webservices.result.response').' – '.__('webservices.result.headers') }}"><code>{{ $result['response']['headers'] ?: '—' }}</code></pre>
            </details>
            <pre class="code-block" dir="ltr" tabindex="0" aria-label="{{ __('webservices.result.response').' – '.__('webservices.result.body') }}"><code data-highlight="{{ $result['response']['format'] }}">{{ $result['response']['body'] }}</code></pre>
        @endif
    @endif
</div>
