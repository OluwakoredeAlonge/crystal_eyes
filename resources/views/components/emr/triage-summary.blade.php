{{-- Read-only nursing summary. `t` is the Alpine expression holding the triage object (default: `t`). --}}
@props(['t' => 't'])

<div class="flex flex-col gap-3" x-show="{{ $t }}" x-cloak>
    <template x-if="{{ $t }}">
        <div class="flex flex-col gap-3">
            <div class="alert bad" x-show="{{ $t }}.redFlags.length"><span x-html="I('alert')"></span><div><b>Red flags reported:</b> <span x-text="{{ $t }}.redFlags.join('; ')"></span></div></div>
            <div class="flex flex-wrap gap-2 items-center">
                <span class="badge" :class="prioClass({{ $t }}.priority)" x-text="prioLabel({{ $t }}.priority)"></span>
                <span class="badge b-brand" x-show="{{ $t }}.laterality" x-text="'Eye: ' + {{ $t }}.laterality"></span>
                <span class="badge" x-show="{{ $t }}.onset" x-text="'Onset: ' + {{ $t }}.onset"></span>
                <span class="badge" x-show="{{ $t }}.duration" x-text="'Duration: ' + {{ $t }}.duration"></span>
                <span class="badge" x-text="'Pain ' + {{ $t }}.pain + '/10'"></span>
            </div>
            <div><b>Chief complaint:</b> <span x-text="{{ $t }}.chiefComplaint || '—'"></span></div>
            <div class="text-xs text-slate-500" x-show="{{ $t }}.symptoms.length" x-text="'Associated: ' + {{ $t }}.symptoms.join(', ')"></div>
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th></th><th>VA sc</th><th>VA cc</th><th>Pinhole</th><th>Near</th><th>IOP</th><th>Pupil</th><th>Autoref</th><th>K1/K2 @</th></tr></thead>
                    <tbody>
                    <template x-for="e in ['OD','OS']" :key="e">
                        <tr>
                            <td><span class="badge" :class="e === 'OD' ? 'b-od' : 'b-os'" x-text="e"></span></td>
                            <td class="va-big" x-text="{{ $t }}.va[e].scDist || '—'"></td>
                            <td class="va-big" x-text="{{ $t }}.va[e].ccDist || '—'"></td>
                            <td x-text="{{ $t }}.va[e].ph || '—'"></td>
                            <td x-text="{{ $t }}.va[e].nearCc || {{ $t }}.va[e].nearSc || '—'"></td>
                            <td :class="iopHigh({{ $t }}.iop[e]) && 'iop-hi'" x-text="{{ $t }}.iop[e] ? {{ $t }}.iop[e] + ' mmHg' : '—'"></td>
                            <td x-text="{{ $t }}.pupils[e].size ? {{ $t }}.pupils[e].size + ' mm, ' + {{ $t }}.pupils[e].reaction : '—'"></td>
                            <td class="mono" x-text="fmtRx({{ $t }}.autoref[e])"></td>
                            <td class="mono" x-text="{{ $t }}.kerato[e].k1 ? {{ $t }}.kerato[e].k1 + '/' + {{ $t }}.kerato[e].k2 + ' @ ' + {{ $t }}.kerato[e].axis : '—'"></td>
                        </tr>
                    </template>
                    </tbody>
                </table>
            </div>
            <div class="text-xs text-slate-500" x-text="'IOP by ' + {{ $t }}.iopMethod + ({{ $t }}.iopTime ? ' at ' + {{ $t }}.iopTime : '') + ' · RAPD: ' + {{ $t }}.rapd + ' · Colour: ' + {{ $t }}.colorVision.OD + '/' + {{ $t }}.colorVision.OS + ' · EOM: ' + {{ $t }}.eom + ' · Fields: ' + {{ $t }}.confrontation.OD + '/' + {{ $t }}.confrontation.OS"></div>
            <div class="text-xs text-slate-500" x-text="'Vitals — BP ' + ({{ $t }}.vitals.bp || '—') + ' · Pulse ' + ({{ $t }}.vitals.pulse || '—') + ' · Temp ' + ({{ $t }}.vitals.temp || '—') + ' · SpO₂ ' + ({{ $t }}.vitals.spo2 || '—') + ' · RBS ' + ({{ $t }}.vitals.rbs || '—') + ' · Wt ' + ({{ $t }}.vitals.weight || '—')"></div>
            <div class="alert info" x-show="{{ $t }}.notes" x-text="'Nurse note: ' + {{ $t }}.notes"></div>
            <div class="text-xs text-slate-500" x-show="{{ $t }}.nurse" x-text="'Triaged by ' + {{ $t }}.nurse"></div>
        </div>
    </template>
</div>
