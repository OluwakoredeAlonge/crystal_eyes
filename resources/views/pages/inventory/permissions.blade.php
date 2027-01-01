<x-app-layout title="Staff permissions">
<div class="flex flex-col gap-4" x-data="invPermissions()">
  <div><h1 class="text-2xl font-bold">Staff permissions</h1><p class="text-slate-500">Choose what each person can do in the inventory. Nobody can do anything here until it is ticked. Administrators always have everything.</p></div>
  <div class="grid gap-4 lg:grid-cols-[300px_1fr]">
    <div class="card h-fit"><div class="card-h"><h3>Staff</h3></div>
      <input class="inp mb-2" placeholder="Search staff…" x-model="sq" x-show="staff.length > 6">
      <div class="max-h-[60vh] overflow-y-auto"><template x-for="u in shownStaff" :key="u.id"><button class="w-full text-left rounded-lg px-3 py-2 flex items-center gap-2 hover:bg-slate-50" :class="sel && sel.id === u.id && 'bg-teal-50'" @click="select(u)">
        <div class="avatar" x-text="initials(u.name)"></div><div class="flex-1 min-w-0"><b class="block truncate" x-text="u.name"></b><span class="text-xs text-slate-500" x-text="u.role"></span></div><span class="badge" x-text="count(u)"></span></button></template>
        <div class="text-xs text-slate-500 px-3 py-2" x-show="sq && !shownStaff.length">Nobody matches</div></div>
      <div class="text-xs text-slate-500 mt-3 border-t border-slate-100 pt-2" x-show="admins.length">Administrators: <span x-text="admins.map(a => a.name).join(', ')"></span></div></div>

    <div class="flex flex-col gap-4" x-show="sel">
      <div class="card flex items-center gap-3"><div><b x-text="sel?.name"></b><div class="text-xs text-slate-500"><span x-text="sel?.title || sel?.role"></span> · <span x-text="draft.length"></span> permission(s) on</div></div><span class="flex-1"></span>
        <button class="btn" x-show="dirty" @click="select(sel)">Undo</button><button class="btn btn-primary" :disabled="!dirty || busy" @click="save()">Save changes</button></div>
      <template x-for="g in groups" :key="g.key"><div class="card"><div class="card-h"><h3 x-text="g.title"></h3><button class="text-xs text-teal-700" @click="flipGroup(g)" x-text="groupOn(g) ? 'Turn all off' : 'Turn all on'"></button></div>
        <template x-for="p in g.items" :key="p.name"><label class="flex items-start gap-3 py-2 border-t border-slate-100 cursor-pointer"><input type="checkbox" class="mt-1" :checked="has(p.name)" @change="flip(p.name)"><span><b x-text="p.label"></b><span class="block text-xs text-slate-500" x-text="p.help"></span></span></label></template></div></template>
    </div>
  </div>
</div>
</x-app-layout>
