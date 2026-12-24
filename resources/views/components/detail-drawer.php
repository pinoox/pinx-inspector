  <div id="detailDrawer" class="fixed inset-0 z-50 hidden bg-black/55 backdrop-blur-sm">
    <button type="button" onclick="closeDetailDrawer()" class="absolute inset-0 h-full w-full cursor-default" aria-label="Close details"></button>
    <aside id="detailDrawerPanel" class="pinx-drawer-panel absolute right-0 top-0 flex h-full flex-col border-l border-white/10 bg-[#07111f] shadow-[0_28px_120px_rgba(0,0,0,.6)]">
      <div id="detailDrawerResizer" class="pinx-resizer pinx-resizer-drawer" role="separator" aria-orientation="vertical" aria-label="Resize detail drawer" tabindex="0" title="Drag left edge to resize • Double-click to reset"></div>
      <div class="flex items-center justify-between gap-3 border-b border-white/10 px-5 py-4">
        <div class="min-w-0">
          <div id="detailDrawerEyebrow" class="text-xs font-bold uppercase tracking-wider text-violet-300">Inspector Details</div>
          <div id="detailDrawerTitle" class="mt-1 truncate text-lg font-black text-white">Details</div>
        </div>
        <div class="flex shrink-0 items-center gap-1.5">
          <button id="detailDrawerExpandBtn" type="button" onclick="toggleDetailDrawerExpand()" title="Expand / restore drawer" aria-label="Expand or restore drawer" class="grid h-9 w-9 place-items-center rounded-xl border border-white/10 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white"><?= inspector_icon('maximize-2', 'h-4 w-4') ?></button>
          <button type="button" onclick="closeDetailDrawer()" title="Close (Esc)" aria-label="Close details" class="grid h-9 w-9 place-items-center rounded-xl border border-white/10 bg-white/5 text-slate-300 hover:bg-white/10 hover:text-white"><?= inspector_icon('x', 'h-4 w-4') ?></button>
        </div>
      </div>
      <div id="detailDrawerBody" class="pinx-scroller min-h-0 flex-1 overflow-auto p-4"></div>
    </aside>
  </div>