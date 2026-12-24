      <section id="databaseView" class="view hidden">
        <div class="ux-page-head pinx-db-page-head">
          <div>
            <div class="ux-page-kicker">Database / Tables <span id="tableBreadcrumb" class="hidden items-center gap-2 normal-case tracking-normal"><span>/</span><strong class="text-slate-100"></strong></span></div>
            <h2 class="ux-page-title">Database Studio</h2>
            <p class="ux-page-copy">Browse, filter, sort, resize columns, inspect rows &amp; relations, and manage schema on the active connection.</p>
          </div>
          <div class="ux-actions">
            <button id="toggleTablesPaneBtn" type="button" onclick="toggleTablesSidebar()" title="Toggle tables panel" class="ux-btn inline-flex items-center gap-2 max-xl:hidden"><?= inspector_icon('panel-left', 'h-4 w-4') ?><span>Tables</span></button>
            <button id="toggleDbFocusBtn" type="button" onclick="toggleDbFocusMode()" title="Expand database workspace (Fullscreen)" class="ux-btn inline-flex items-center gap-2"><?= inspector_icon('maximize-2', 'h-4 w-4') ?><span>Focus</span></button>
            <button type="button" onclick="openSchemaBuilder('table')" class="ux-btn ux-btn-primary inline-flex items-center gap-1.5"><?= inspector_icon('plus', 'h-4 w-4') ?><span>New Table</span></button>
            <button type="button" onclick="loadTables()" class="ux-btn inline-flex items-center gap-1.5"><?= inspector_icon('refresh-cw', 'h-4 w-4') ?><span>Refresh</span></button>
            <button type="button" onclick="runInspectorAction('migrate')" class="ux-btn ux-btn-success">Run Migrations</button>
          </div>
        </div>
        <div id="dbSplitShell" class="pinx-db-split">
          <aside id="dbTablesPane" class="ux-card pinx-db-sidebar relative flex min-h-[680px] flex-col p-3">
            <div class="mb-3 flex gap-2">
              <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute left-3 top-2.5 text-slate-500"><?= inspector_icon('search', 'h-4 w-4') ?></span>
                <input id="tableFilter" class="ux-filter w-full pl-9 text-sm" placeholder="Filter tables...">
              </div>
              <button type="button" onclick="loadTables({ autoOpen: false })" title="Refresh tables" class="ux-btn grid w-10 shrink-0 place-items-center px-0"><?= inspector_icon('refresh-cw', 'h-4 w-4') ?></button>
            </div>
            <div class="mb-2.5 flex items-center justify-between px-1 text-xs text-slate-400">
              <label class="inline-flex cursor-pointer items-center gap-2"><input id="tableListSelectAll" type="checkbox" class="h-3.5 w-3.5 rounded border-slate-600 bg-black/30 text-violet-500" onchange="toggleAllTableListSelection(this.checked)"><span class="font-semibold">Tables</span></label>
              <span id="tableCountDb" class="pinx-num rounded-full bg-white/10 px-2 py-0.5 text-[11px] font-bold text-slate-200"></span>
            </div>
            <div id="tableBulkActions" class="mb-3 flex gap-2">
              <button id="emptySelectedTablesBtn" type="button" onclick="emptySelectedTables()" disabled class="flex-1 rounded-xl border border-amber-300/25 bg-amber-500/10 px-2 py-1.5 text-xs font-bold text-amber-100 opacity-50 hover:bg-amber-500/20 disabled:cursor-not-allowed">Empty</button>
              <button id="dropSelectedTablesBtn" type="button" onclick="dropSelectedTables()" disabled class="flex-1 rounded-xl border border-rose-300/30 bg-rose-500/15 px-2 py-1.5 text-xs font-bold text-rose-100 opacity-50 hover:bg-rose-500/25 disabled:cursor-not-allowed">Drop</button>
            </div>
            <div id="tablesDb" class="pinx-scroller min-h-0 flex-1 space-y-1 overflow-auto pr-1"></div>
            <div class="ux-helper mt-3 text-[11px]">Drag the right border to resize • Double-click border to reset.</div>
          </aside>
          <div id="dbTablesResizer" class="pinx-resizer pinx-resizer-col max-xl:hidden" role="separator" aria-orientation="vertical" aria-label="Resize tables list" tabindex="0" title="Drag to resize • Double-click to reset"></div>
          <div id="databaseContent" class="ux-panel pinx-db-workspace flex min-h-[680px] min-w-0 flex-col text-slate-400">
            <div class="grid h-full min-h-[680px] place-items-center p-8 text-center">
              <div>
                <div class="mx-auto grid h-16 w-16 place-items-center rounded-3xl border border-violet-300/20 bg-violet-400/10 text-violet-200"><?= inspector_icon('database', 'h-7 w-7') ?></div>
                <div class="mt-4 text-lg font-black text-white">Select a table</div>
                <div class="mt-1 text-sm text-slate-500">Choose a table from the left sidebar to browse rows, filter columns, and inspect structure.</div>
              </div>
            </div>
          </div>
        </div>
      </section>
