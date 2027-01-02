{{-- Patient queue table. `rows` is an Alpine expression returning visits; the parent scope supplies
     role, checkIn(v), noShow(v) and callIn(v) (see resources/js/pages/queues.js). --}}
@props(['rows', 'empty' => 'No patients in this list'])

<div>
    <div class="empty" x-show="!({!! $rows !!}).length" x-cloak>{{ $empty }}</div>
    <div class="overflow-x-auto">
        <table class="tbl" x-show="({!! $rows !!}).length" x-cloak>
            <thead><tr><th>Time</th><th>Patient</th><th>Visit</th><th>Complaint / pre-tests</th><th>Priority</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <template x-for="v in sortQueue({!! $rows !!})" :key="v.id">
                <tr class="click" @click="window.location.href = url('/patients/' + v.patientId)">
                    <td class="mono" x-text="v.time"></td>
                    <td>
                        <div class="flex items-center gap-2.5">
                            <div class="avatar" x-text="initials(v.patient.name)"></div>
                            <div><b x-text="v.patient.name"></b><div class="text-xs text-slate-500" x-text="v.patient.mrn + ', ' + ageOf(v.patient.dob) + 'y ' + v.patient.sex"></div></div>
                        </div>
                    </td>
                    <td><span x-text="v.type"></span><div class="text-xs text-slate-500" x-text="v.provider"></div></td>
                    <td class="max-w-[280px]">
                        <div class="text-xs" x-show="v.triage?.chiefComplaint" x-text="(v.triage?.chiefComplaint || '').slice(0, 70) + ((v.triage?.chiefComplaint || '').length > 70 ? '…' : '')"></div>
                        <span class="text-xs text-slate-500" x-show="v.triage === null && ['scheduled','waiting','triage'].includes(v.status)">Not yet triaged</span>
                        <div class="text-xs text-slate-500" x-show="v.triage?.completedAt">VA <span x-text="(v.triage?.va.OD.scDist || v.triage?.va.OD.ccDist || '—') + ' / ' + (v.triage?.va.OS.scDist || v.triage?.va.OS.ccDist || '—')"></span> · IOP <span :class="(iopHigh(v.triage?.iop.OD) || iopHigh(v.triage?.iop.OS)) && 'iop-hi'" x-text="(v.triage?.iop.OD || '—') + '/' + (v.triage?.iop.OS || '—')"></span></div>
                        <span class="badge b-bad" x-show="v.triage?.redFlags?.length" x-text="'Flag: ' + (v.triage?.redFlags || [])[0]"></span>
                    </td>
                    <td><span class="badge" :class="prioClass(v.priority)" x-text="prioLabel(v.priority)"></span></td>
                    <td><span class="badge" :class="statusClass(v.status)" x-text="statusLabel(v.status)"></span><div class="text-xs text-slate-500" x-show="v.checkedInAt" x-text="'in ' + fmtTime(v.checkedInAt)"></div></td>
                    <td class="text-right whitespace-nowrap" @click.stop>
                        <button class="btn btn-sm" x-show="v.status === 'scheduled' && ['nurse','frontdesk'].includes(role)" @click="checkIn(v)">Check in</button>
                        <button class="btn btn-sm btn-ghost" x-show="v.status === 'scheduled' && ['nurse','frontdesk'].includes(role)" @click="noShow(v)">No show</button>
                        <a class="btn btn-sm btn-primary" x-show="['waiting','triage'].includes(v.status) && role === 'nurse'" :href="url('/triage/' + v.id)" x-text="v.status === 'triage' ? 'Continue triage' : 'Start triage'"></a>
                        <a class="btn btn-sm" x-show="v.status === 'ready' && role === 'nurse'" :href="url('/triage/' + v.id)">Edit triage</a>
                        <button class="btn btn-sm btn-primary" x-show="v.status === 'ready' && role === 'doctor'" @click="callIn(v)">Call in</button>
                        <a class="btn btn-sm btn-primary" x-show="v.status === 'in-consult' && role === 'doctor'" :href="url('/consult/' + v.id)">Resume</a>
                        <a class="btn btn-sm" x-show="v.status === 'completed' && role === 'doctor'" :href="url('/consult/' + v.id)">View</a>
                    </td>
                </tr>
            </template>
            </tbody>
        </table>
    </div>
</div>
