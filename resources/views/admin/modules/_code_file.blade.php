{{-- One package source file, collapsible, with its full code and a copy button. --}}
<details class="code-file">
    <summary>
        <i class="bi bi-file-earmark-code text-muted"></i>
        <span class="mono-sm">{{ $file['name'] }}</span>
        <span class="text-muted ms-auto" style="font-size:.68rem">{{ strlen($file['source']) > 1024 ? round(strlen($file['source']) / 1024, 1) . ' KB' : strlen($file['source']) . ' B' }}</span>
    </summary>
    <div class="code-body">
        <button class="btn btn-sm btn-outline-light position-absolute" style="top:.75rem;right:1.25rem;z-index:2"
                onclick="copyBlock(this)" title="Copy code"><i class="bi bi-clipboard"></i></button>
        <pre class="iop-code mb-0">{{ $file['source'] }}</pre>
    </div>
</details>
