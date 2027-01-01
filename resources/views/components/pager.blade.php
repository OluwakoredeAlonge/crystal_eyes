{{-- Prev / Next for any list. `meta` is an Alpine expression giving { current_page, last_page, total }; `go` is the function that opens a page. --}}
@props(['meta' => 'meta', 'go' => 'load'])
<div class="flex items-center gap-2 mt-3" x-show="{{ $meta }}.last_page > 1" x-cloak>
  <button type="button" class="btn btn-sm" :disabled="{{ $meta }}.current_page <= 1" @click="{{ $go }}({{ $meta }}.current_page - 1)">← Prev</button>
  <span class="text-xs text-slate-500" x-text="`Page ${ {{ $meta }}.current_page } of ${ {{ $meta }}.last_page }` + ({{ $meta }}.total ? ` · ${ {{ $meta }}.total } in all` : '')"></span>
  <button type="button" class="btn btn-sm" :disabled="{{ $meta }}.current_page >= {{ $meta }}.last_page" @click="{{ $go }}({{ $meta }}.current_page + 1)">Next →</button>
</div>
