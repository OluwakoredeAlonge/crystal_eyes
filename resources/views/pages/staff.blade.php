<x-app-layout title="Staff & access">
<div class="flex flex-col gap-4" x-data="staffPage()">
  <div class="flex items-center gap-3"><div><h1 class="text-2xl font-bold">Staff &amp; access</h1><p class="text-slate-500">Add the people who work here, choose their role, and reset a password when someone is locked out.</p></div><span class="flex-1"></span>
    <a class="btn" href="{{ route('inventory.permissions') }}"><span x-html="I('shield',16)"></span>Permissions by person</a>
    <button class="btn btn-primary" @click="openForm(null)"><span x-html="I('plus',16)"></span>Add staff member</button></div>
  <div class="flex items-center gap-3"><input class="inp !w-72" placeholder="Search name or email…" x-model="q"></div>

  <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>Person</th><th>Role</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
    <tbody><template x-for="u in rows" :key="u.id"><tr :class="u.isActive ? '' : 'opacity-60'">
      <td><div class="flex items-center gap-3"><div class="avatar" x-text="initials(u.name)"></div><div><b x-text="u.name"></b> <span class="badge" x-show="u.isOwner">Owner</span>
        <div class="text-xs text-slate-500" x-text="u.email"></div></div></div></td>
      <td><span x-text="roleLabel(u.role)"></span><div class="text-xs text-slate-500" x-text="u.title || ''"></div></td>
      <td><span class="badge" :class="statusOf(u)[1]" x-text="statusOf(u)[0]"></span>
        <div class="text-xs text-slate-500 mt-0.5" x-show="!u.fullAccess && u.permissions.length" x-text="u.permissions.length + ' inventory permission(s)'"></div></td>
      <td class="text-right whitespace-nowrap">
        <button class="btn btn-sm" @click="openForm(u)">Edit</button>
        <button class="btn btn-sm" x-show="u.id !== $store.emr.user.id" @click="confirmReset(u)">Reset password</button>
        <button class="btn btn-sm" x-show="!u.isOwner" @click="toggleActive(u)" x-text="u.isActive ? 'Switch off' : 'Switch on'"></button></td></tr></template></tbody></table>
    <div class="empty" x-show="loading">Loading…</div>
    <div class="empty" x-show="!loading && !rows.length">Nobody matches</div></div>
  <x-pager meta="pmeta" go="page = " />

  {{-- add / edit --}}
  <div class="modal-bg" x-show="modal==='form'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:760px">
    <h2 class="text-lg font-bold mb-1" x-text="f.id ? 'Edit staff member' : 'Add staff member'"></h2>
    <p class="text-sm text-slate-500 mb-3" x-show="!f.id">A temporary password is created for them. You will see it once; they must choose their own when they first sign in.</p>
    <div class="alert bad mb-3" x-show="errors.length"><template x-for="e in errors"><div x-text="e"></div></template></div>
    <div class="grid gap-3 sm:grid-cols-2">
      <div><label class="lbl">Full name</label><input class="inp" x-model="f.name"></div>
      <div><label class="lbl">Email (their login)</label><input class="inp" type="email" x-model="f.email"></div>
      <div><label class="lbl">Role</label><select class="inp" x-model="f.role" :disabled="f.isOwner"><template x-for="r in roles" :key="r.value"><option :value="r.value" x-text="r.label"></option></template></select></div>
      <div><label class="lbl">Job title (optional)</label><input class="inp" x-model="f.title" placeholder="e.g. Triage Nurse"></div>
    </div>
    <p class="text-xs text-slate-500 mt-2" x-show="f.isOwner">The owner always has full access and cannot be switched off.</p>
    <p class="text-xs text-slate-500 mt-2" x-show="!f.isOwner && f.role==='admin'">Clinic managers always have every inventory permission.</p>
    <div class="mt-4" x-show="showPermissions">
      <h3 class="font-bold mb-1">What can they do with stock, sales and purchasing?</h3><p class="text-xs text-slate-500 mb-2">Nothing is allowed until ticked. You can change this any time.</p>
      <template x-for="g in groups" :key="g.key"><div class="mb-2"><div class="text-[11px] uppercase tracking-wide text-slate-500 font-bold mb-1" x-text="g.title"></div>
        <div class="grid sm:grid-cols-2 gap-x-4"><template x-for="p in g.items" :key="p.name"><label class="flex items-start gap-2 py-1 cursor-pointer" :title="p.help"><input type="checkbox" class="mt-1" :checked="has(p.name)" @change="flip(p.name)"><span class="text-sm" x-text="p.label"></span></label></template></div></div></template>
    </div>
    <div class="flex justify-end gap-2 mt-4"><button class="btn" @click="modal=null">Cancel</button><button class="btn btn-primary" :disabled="busy" @click="save()" x-text="f.id ? 'Save changes' : 'Create account'"></button></div>
  </div></div>

  {{-- reset confirmation --}}
  <div class="modal-bg" x-show="modal==='reset'" x-cloak @click.self="modal=null" @keydown.escape.window="modal=null"><div class="modal" style="max-width:480px">
    <h2 class="text-lg font-bold mb-2">Reset password?</h2>
    <p class="text-slate-600"><b x-text="target?.name"></b> will be signed out everywhere and given a new temporary password, which you will see once. They must choose their own at next sign-in.</p>
    <div class="flex justify-end gap-2 mt-4"><button class="btn" @click="modal=null">Cancel</button><button class="btn btn-primary" :disabled="busy" @click="reset()">Reset password</button></div>
  </div></div>

  {{-- one-time credentials --}}
  <div class="modal-bg" x-show="modal==='cred'" x-cloak><div class="modal" style="max-width:520px">
    <h2 class="text-lg font-bold mb-1" x-text="cred?.created ? 'Account created' : 'Password reset'"></h2>
    <p class="text-slate-600 mb-3">Give this to <b x-text="cred?.user.name"></b> now. <b>It will not be shown again.</b> They sign in with <b x-text="cred?.user.email"></b> and will be asked to choose their own password.</p>
    <div class="flex items-center gap-2 rounded-lg bg-slate-100 border border-slate-200 p-3"><code class="flex-1 text-lg font-bold tracking-wide select-all" x-text="cred?.password"></code>
      <button class="btn btn-sm" @click="copy()" x-text="copied ? 'Copied' : 'Copy'"></button></div>
    <div class="flex justify-end mt-4"><button class="btn btn-primary" @click="modal=null; cred=null">I have passed it on</button></div>
  </div></div>
</div>
</x-app-layout>
