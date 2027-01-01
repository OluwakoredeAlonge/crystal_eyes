{{-- Booking / check-in form. `pid` is an Alpine expression for the patient id. Emits a `booked` event on success. --}}
@props(['pid', 'schedule' => false])

<div class="flex flex-col gap-3" x-data="bookingForm(() => {!! $pid !!}, {{ $schedule ? 'true' : 'false' }})">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label class="lbl">Visit type
            <select class="inp" x-model="f.type" @change="if (f.type === 'Emergency') f.priority = 'urgent'"><template x-for="o in R.VISIT_TYPES"><option x-text="o"></option></template></select></label>
        <label class="lbl">Doctor
            <select class="inp" x-model.number="f.providerId"><template x-for="d in doctors" :key="d.id"><option :value="d.id" x-text="d.name"></option></template></select></label>
        <label class="lbl">Priority
            <select class="inp" x-model="f.priority"><option>routine</option><option>urgent</option><option>emergency</option></select></label>
        @if ($schedule)
            <label class="lbl">Date<input class="inp" type="date" x-model="f.date" :min="window.EMR.today"></label>
            <label class="lbl">Time<input class="inp" type="time" x-model="f.time"></label>
        @endif
    </div>
    <div class="alert bad" x-show="errors.length" x-cloak><div><template x-for="e in errors"><div x-text="e"></div></template></div></div>
    <div><button class="btn btn-primary" :disabled="busy || !f.providerId" @click="submit()">{{ $schedule ? 'Book appointment' : 'Check in to nursing queue' }}</button></div>
</div>
