# Add Block Filter to Mergers Listing Page (like Merger Rules)

## Goal
Add the same **Block dropdown filter** that already exists on the Merger Rules page (`BlockMergerRules/Index.vue`) to the Mergers listing page (`Mergers/Index.vue`), backed by `MergerController` + `MergerService`.

## Reference pattern (copy exactly)
- `app/Http/Controllers/BlockMergerRuleController.php:12-28` — reads `block_id`, filters query, passes `blocks` + `filters`.
- `resources/js/Pages/BlockMergerRules/Index.vue:16-27, 83-86` — `selectedBlockId` ref + `filterByBlock()` using `router.get(..., { preserveState: true, preserveScroll: true })`, and the `<select>` with `All Blocks` + `v-for="b in blocks"`.

## Tasks

### 1. Backend — `app/Http/Controllers/MergerController.php` (`index`, lines 20-29)
- Add `block_id` to filters: `$filters = $request->only(['block_id', 'sort', 'direction']);`
- Load blocks for the dropdown (same as Merger Rules): `$blocks = Block::orderBy('name')->get(['id','name']);` (add `use App\Models\Block;`).
- Pass `blocks` into `Inertia::render('Mergers/Index', [...])` alongside `mergers` and `filters`.

### 2. Backend — `app/Services/MergerService.php` (`getAllMergers`, lines 14-27)
- When `$filters['block_id']` is filled, add `$query->where('society_id', $filters['block_id']);` (Merger's block FK is `society_id`).
- Keep existing `orderBy(...)->paginate($perPage)->appends(request()->query())` so the filter persists across pagination.

### 3. Frontend — `resources/js/Pages/Mergers/Index.vue`
- Add prop `blocks: Array` to `defineProps`.
- Add `const selectedBlockId = ref(props.filters?.block_id || '');`.
- Add `filterByBlock()`:
  `router.get(route('mergers.index'), { block_id: selectedBlockId.value || undefined, sort: props.filters?.sort, direction: props.filters?.direction }, { preserveState: true, preserveScroll: true });`
- In the header row (lines 51-61), add the `<select v-model="selectedBlockId" @change="filterByBlock" class="input text-sm py-1.5">` with `All Blocks` + `v-for="b in blocks"` options (`:value="b.id"`), placed next to the "New Merger" button (mirror Merger Rules layout).

## Validation
- Open `/mergers`:
  - Selecting a Block narrows the list; "All Blocks" resets it.
  - Pagination `Showing x to y of N` updates and keeps the selected block.
  - Column sort still works.
- Run `npm run lint` / `npm run build` if available.

## Notes / decisions
- Scope narrowed to the **Block dropdown only**, matching the Merger Rules page (per user clarification). No search box / status filter.
- No DB migration needed — `society_id` column already exists on `invoice_merge`.