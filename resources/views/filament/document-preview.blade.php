@php($record = $getRecord())
<div style="display:flex;flex-direction:column;gap:12px">
    @foreach ($record->documents as $doc)
        <a href="{{ route('documents.show', [$record, $doc]) }}" target="_blank">
            @if (str_starts_with($doc->mime, 'image/'))
                <img src="{{ route('documents.show', [$record, $doc]) }}" alt="{{ $doc->original_name }}"
                     style="width:100%;border-radius:10px;border:1px solid rgba(128,128,128,.3)">
            @else
                {{ $doc->original_name }}
            @endif
        </a>
        <span style="font-size:12px;opacity:.7">{{ $doc->original_name }} · read as {{ $doc->kind ?? 'not read yet' }}</span>
    @endforeach
</div>
