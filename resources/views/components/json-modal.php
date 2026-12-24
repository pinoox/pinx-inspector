  <div id="jsonModal" class="fixed inset-0 hidden items-center justify-center bg-black/70 p-4 backdrop-blur-sm" style="z-index:70">
    <div id="jsonModalWindow" class="pinx-modal-window flex w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-white/10 bg-[#0a1320] shadow-2xl">
      <div class="flex items-center justify-between gap-3 border-b border-white/10 px-5 py-3.5">
        <div class="min-w-0">
          <strong id="jsonModalTitle" class="block truncate text-sm font-black text-white">JSON Viewer</strong>
          <div id="jsonModalSubtitle" class="text-xs text-slate-400">Structured payload inspector</div>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
          <button type="button" onclick="copyText($('jsonViewerContent')?.textContent || '')" title="Copy JSON" class="inline-flex h-8 items-center gap-1.5 rounded-xl border border-white/10 bg-white/5 px-2.5 text-xs font-bold text-slate-200 hover:bg-white/10"><?= inspector_icon('copy', 'h-3.5 w-3.5') ?><span>Copy</span></button>
          <button type="button" onclick="toggleModalExpand('jsonModalWindow')" title="Expand / restore window" aria-label="Expand window" class="grid h-8 w-8 place-items-center rounded-xl border border-white/10 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white"><?= inspector_icon('maximize-2', 'h-4 w-4') ?></button>
          <button type="button" onclick="closeJsonViewer()" title="Close (Esc)" aria-label="Close" class="grid h-8 w-8 place-items-center rounded-xl border border-white/10 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white"><?= inspector_icon('x', 'h-4 w-4') ?></button>
        </div>
      </div>
      <pre id="jsonViewerContent" class="pinx-scroller max-h-[75vh] min-h-0 flex-1 overflow-auto p-4 text-xs leading-relaxed text-slate-200"></pre>
    </div>
  </div>