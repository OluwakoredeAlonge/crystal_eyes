{{-- Sticky patient banner. Expects `p` (patient) in the Alpine scope; slot = right-aligned actions/badges. --}}
<div class="pbar">
    <div class="avatar !w-11 !h-11 !text-base" x-text="initials(p.name)"></div>
    <div><h2 class="text-base font-bold" x-text="p.name"></h2><span class="text-slate-500 text-xs" x-text="p.mrn"></span></div>
    <div class="meta">
        <div><span>Age / Sex</span><b x-text="ageOf(p.dob) + 'y · ' + p.sex"></b></div>
        <div><span>Phone</span><b x-text="p.phone"></b></div>
        <div><span>Payer</span><b x-text="p.insurance || '—'"></b></div>
        <div><span>Systemic</span><b x-text="p.systemic.join(', ') || 'None'"></b></div>
        <div><span>Eyewear</span><b x-text="[p.wearsGlasses && 'Glasses', p.contactLenses && 'Contacts'].filter(Boolean).join(' + ') || 'None'"></b></div>
    </div>
    <span class="badge b-bad" x-show="p.allergies.length" x-text="'⚠ Allergy: ' + p.allergies.join(', ')"></span>
    <span class="flex-1"></span>
    {{ $slot }}
</div>
