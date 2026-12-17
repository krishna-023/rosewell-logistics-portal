<?php

namespace App\Http\Controllers;

use App\Models\DispatchLoad;
use App\Support\LoadStatus;
use App\Support\OutlookLinks;
use Carbon\Carbon;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DispatchController extends Controller
{
    private const SORTABLE = ['work_day', 'sequence', 'driver', 'company', 'load_number', 'invoice_number', 'status_group', 'status', 'pickup', 'delivery', 'amount', 'remarks_amount', 'notes', 'applied_for_payment', 'invoice_status'];

    public function index(Request $request): ViewContract
    {
        return $this->renderIndex($request, false);
    }

    public function today(Request $request): ViewContract
    {
        return $this->renderIndex($request, true);
    }

    private function renderIndex(Request $request, bool $todayOnly): ViewContract
    {
        $base = $this->visibleQuery();
        if ($todayOnly) {
            $base->whereDate('work_day', today()->toDateString());
        } elseif ($request->filled('day')) {
            $base->whereDate('work_day', $request->string('day')->toString());
        }
        if ($request->filled('invoice_status')) $base->where('invoice_status', $request->string('invoice_status')->toString());
        if ($request->filled('driver')) {
            $driver = $request->string('driver')->toString();
            if ($driver === '__unassigned__') {
                $base->where(function ($query) {
                    $query->whereNull('driver')->orWhereRaw("TRIM(driver) = ''");
                });
            } else {
                $driver = strtoupper($driver);
                $base->where(function ($query) use ($driver) {
                    $query->whereRaw('UPPER(driver) = ?', [$driver])->orWhere('driver', 'like', '%'.$driver.'%');
                });
            }
        }
        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->toString().'%';
            $base->where(function ($query) use ($term) {
                foreach (['company', 'load_number', 'invoice_number', 'pickup', 'delivery', 'driver', 'sequence', 'status', 'invoice_status', 'notes'] as $column) {
                    $query->orWhere($column, 'like', $term);
                }
            });
        }

        $allMatching = $base->get();
        $summaryBase = $allMatching;
        $stats = ['All' => $allMatching->count()];
        foreach (LoadStatus::GROUPS as $statusGroup) {
            $stats[$statusGroup] = $allMatching->filter(fn (DispatchLoad $load) => LoadStatus::group($load->status) === $statusGroup)->count();
        }

        $group = $request->string('group', 'All')->toString();
        if ($group !== 'All' && in_array($group, LoadStatus::GROUPS, true)) {
            $allMatching = $allMatching->filter(fn (DispatchLoad $load) => LoadStatus::group($load->status) === $group);
        } else {
            $group = 'All';
        }

        // Today's page opens in SN order. Its visible "Today's #" is recalculated after sorting.
        $sort = $request->string('sort', $todayOnly ? 'sequence' : 'work_day')->toString();
        if (!in_array($sort, self::SORTABLE, true)) $sort = $todayOnly ? 'sequence' : 'work_day';
        $defaultDirection = $todayOnly ? 'asc' : 'desc';
        $direction = strtolower($request->string('direction', $defaultDirection)->toString()) === 'asc' ? 'asc' : 'desc';
        $allMatching = $this->sortLoads($allMatching, $sort, $direction);

        $boardTotals = [
            'amount' => (float) $allMatching->sum(fn (DispatchLoad $load) => (float) $load->amount),
            'paid' => $allMatching->where('applied_for_payment', true)->count(),
        ];
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 100;
        $loads = new LengthAwarePaginator(
            $allMatching->forPage($page, $perPage)->values(),
            $allMatching->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $summaryUrl = OutlookLinks::summary(
            $summaryBase,
            $todayOnly ? today()->toDateString() : ($request->filled('day') ? $request->string('day')->toString() : null),
            $request->filled('driver') && $request->string('driver')->toString() !== '__unassigned__' ? $request->string('driver')->toString() : null,
        );
        $days = $this->visibleQuery()->select('work_day')->distinct()->orderByDesc('work_day')->pluck('work_day');
        $drivers = $this->visibleQuery()->whereNotNull('driver')->whereRaw("TRIM(driver) <> ''")->distinct()->orderBy('driver')->pluck('driver')
            ->flatMap(fn ($driver) => LoadStatus::driverTokens($driver))->unique()->sort()->values();
        $unassignedQuery = $this->visibleQuery();
        if ($todayOnly) $unassignedQuery->whereDate('work_day', today()->toDateString());
        elseif ($request->filled('day')) $unassignedQuery->whereDate('work_day', $request->string('day')->toString());
        $unassignedLoadCount = $unassignedQuery->where(function ($query) {
            $query->whereNull('driver')->orWhereRaw("TRIM(driver) = ''");
        })->count();
        $invoiceStatuses = DispatchLoad::INVOICE_STATUSES;
        $role = auth()->user()->role;

        return view('dispatch.index', [
            'loads' => $loads,
            'stats' => $stats,
            'group' => $group,
            'sort' => $sort,
            'direction' => $direction,
            'days' => $days,
            'drivers' => $drivers,
            'invoiceStatuses' => $invoiceStatuses,
            'summaryUrl' => $summaryUrl,
            'boardTotals' => $boardTotals,
            'googleConfigured' => app(\App\Services\GoogleSheetsService::class)->isConfigured(),
            'googleUrl' => app(\App\Services\GoogleSheetsService::class)->spreadsheetUrl(),
            'role' => $role,
            'todayOnly' => $todayOnly,
            'currentIndexRoute' => $todayOnly ? 'dispatch.today' : 'dispatch.index',
            'todayLoadCount' => $this->visibleQuery()->whereDate('work_day', today()->toDateString())->count(),
            'unassignedLoadCount' => $unassignedLoadCount,
        ]);
    }

    public function create(): ViewContract
    {
        return view('dispatch.form', ['load' => new DispatchLoad(), 'isCopy' => false, 'driverOptions' => $this->driverOptions()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedLoad($request);
        $this->validateDispatcherWorkDay($data);
        $this->assertLoadNumberAvailable($data);
        DispatchLoad::create($data);
        return back()->with('status', 'Load saved.');
    }

    public function edit(DispatchLoad $load): ViewContract
    {
        $this->assertLoadAccessible($load);
        return view('dispatch.form', ['load' => $load, 'isCopy' => false, 'driverOptions' => $this->driverOptions()]);
    }

    public function update(Request $request, DispatchLoad $load): RedirectResponse
    {
        $this->assertLoadAccessible($load);
        $data = $this->validatedLoad($request);
        $this->validateDispatcherWorkDay($data);
        $this->assertLoadNumberAvailable($data, $load);
        $load->update($data);
        return back()->with('status', 'Load updated.');
    }

    public function updateStatus(Request $request, DispatchLoad $load): RedirectResponse
    {
        $this->assertLoadAccessible($load);
        $data = $request->validate(['status' => ['required', 'string', 'max:120']]);
        $load->update(['status' => $data['status']]);
        return back()->with('status', 'Status updated for '.$load->load_number.'.');
    }

    public function togglePaid(Request $request, DispatchLoad $load): RedirectResponse
    {
        $this->assertLoadAccessible($load);
        $load->update(['applied_for_payment' => $request->boolean('applied_for_payment')]);
        return back()->with('status', 'Payment status updated for '.$load->load_number.'.');
    }

    public function copy(DispatchLoad $load): RedirectResponse
    {
        $this->assertLoadAccessible($load);
        $copy = $load->replicate(['quote_request_id']);
        $copyNumber = $load->load_number ? $load->load_number.'-COPY' : null;
        if ($copyNumber) {
            $baseCopyNumber = $copyNumber;
            $suffix = 2;
            while (DispatchLoad::withTrashed()->where('load_number_key', DispatchLoad::normalizeLoadNumberKey($copyNumber))->exists()) {
                $copyNumber = $baseCopyNumber.'-'.$suffix++;
            }
        }
        $copy->load_number = $copyNumber;
        $copy->status = 'Pending';
        $copy->invoice_number = null;
        $copy->invoice_status = 'Not invoiced';
        $copy->notes = null;
        $copy->applied_for_payment = false;
        $copy->save();
        return redirect()->route('dispatch.loads.edit', $copy)->with('status', 'A copy of the load was created. Review it before saving.');
    }

    public function destroy(DispatchLoad $load): RedirectResponse
    {
        $this->assertLoadAccessible($load);
        DB::transaction(fn () => $load->delete());
        session()->put('last_deleted_load_ids', [$load->id]);
        return back()->with('status', 'Load moved to deleted records. You can undo this action.');
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'load_ids' => ['required', 'array', 'min:1', 'max:500'],
            'load_ids.*' => ['integer', 'distinct'],
            'status' => ['required', 'string', 'max:120'],
        ]);
        $count = $this->visibleQuery(DispatchLoad::whereIn('id', $data['load_ids']))->update(['status' => $data['status']]);
        return back()->with('status', $count.' load(s) updated to '.$data['status'].'.');
    }

    public function bulkPaid(Request $request): RedirectResponse
    {
        $data = $request->validate(['load_ids' => ['required', 'array', 'min:1', 'max:500'], 'load_ids.*' => ['integer', 'distinct']]);
        $count = $this->visibleQuery(DispatchLoad::whereIn('id', $data['load_ids']))->update(['applied_for_payment' => true]);
        return back()->with('status', $count.' load(s) marked as applied for payment.');
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate(['load_ids' => ['required', 'array', 'min:1', 'max:500'], 'load_ids.*' => ['integer', 'distinct']]);
        $ids = DispatchLoad::whereIn('id', $data['load_ids'])->pluck('id')->all();
        DispatchLoad::whereIn('id', $ids)->delete();
        session()->put('last_deleted_load_ids', $ids);
        return back()->with('status', count($ids).' load(s) moved to deleted records. You can undo this action.');
    }

    public function clearAll(): RedirectResponse
    {
        $ids = DispatchLoad::query()->pluck('id')->all();
        DispatchLoad::query()->delete();
        session()->put('last_deleted_load_ids', $ids);
        return redirect()->route('dispatch.index')->with('status', count($ids).' load(s) moved to deleted records. You can undo this action.');
    }

    public function undo(): RedirectResponse
    {
        $ids = session()->pull('last_deleted_load_ids', []);
        if (!$ids) return back()->with('error', 'There are no recently deleted loads to restore.');
        $count = $this->visibleQuery(DispatchLoad::onlyTrashed()->whereIn('id', $ids))->restore();
        return back()->with('status', $count.' load(s) restored.');
    }

    public function exportTsv(Request $request): \Illuminate\Http\Response
    {
        $loads = $this->filteredLoads($request);
        $rows = [['Work day', 'SN', 'Driver', 'Company', 'Load no.', 'Invoice no.', 'Status', 'Pickup', 'Delivery', 'Amount', 'Remarks $', 'Notes', 'Applied for payment', 'Invoice status']];
        foreach ($loads as $load) {
            $rows[] = [
                $load->work_day?->format('Y-m-d'), $load->sequence, $load->driver, $load->company,
                $load->load_number, $load->invoice_number, $load->status, $load->pickup, $load->delivery,
                $load->amount, $load->remarks_amount, $load->notes, $load->applied_for_payment ? 'Yes' : 'No', $load->invoice_status,
            ];
        }
        $text = implode("\n", array_map(fn ($row) => implode("\t", array_map(
            fn ($value) => str_replace(["\r", "\n", "\t"], ' ', (string) ($value ?? '')), $row
        )), $rows));
        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $loads = $this->filteredLoads($request);
        $filename = 'rosewell-dispatch-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($loads): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Work day', 'SN', 'Driver', 'Company', 'Load no.', 'Invoice no.', 'Status', 'Pickup', 'Delivery', 'Amount', 'Remarks $', 'Notes', 'Applied for payment', 'Invoice status']);
            foreach ($loads as $load) {
                fputcsv($out, [
                    $load->work_day?->format('Y-m-d'), $load->sequence, $load->driver, $load->company,
                    $load->load_number, $load->invoice_number, $load->status, $load->pickup, $load->delivery,
                    $load->amount, $load->remarks_amount, $load->notes, $load->applied_for_payment ? 'Yes' : 'No', $load->invoice_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        $loads = $this->filteredLoads($request);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Dispatch');
        $sheet->fromArray(['Work day', 'SN', 'Driver', 'Company', 'Load no.', 'Invoice no.', 'Status', 'Pickup', 'Delivery', 'Amount', 'Remarks $', 'Notes', 'Applied for payment', 'Invoice status'], null, 'A1');
        $row = 2;
        foreach ($loads as $load) {
            $sheet->fromArray([[
                $load->work_day?->format('Y-m-d'), $load->sequence, $load->driver, $load->company,
                $load->load_number, $load->invoice_number, $load->status, $load->pickup, $load->delivery,
                (float) $load->amount, (float) $load->remarks_amount, $load->notes, $load->applied_for_payment ? 'Yes' : 'No', $load->invoice_status,
            ]], null, 'A'.$row++);
        }
        $sheet->getStyle('A1:N1')->getFont()->setBold(true);
        foreach (range('A', 'N') as $column) $sheet->getColumnDimension($column)->setAutoSize(true);

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'rosewell-dispatch-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Dispatchers can see and operate on loads from today and the six preceding days.
     * Admins always receive the complete active dataset.
     */
    private function visibleQuery(?Builder $query = null): Builder
    {
        $query ??= DispatchLoad::query();
        if (auth()->user()?->role === 'dispatcher') {
            $query->whereBetween('work_day', [today()->subDays(6)->toDateString(), today()->toDateString()]);
        }
        return $query;
    }

    private function assertLoadAccessible(DispatchLoad $load): void
    {
        if (auth()->user()?->role === 'dispatcher') {
            $from = today()->subDays(6)->toDateString();
            $to = today()->toDateString();
            $day = $load->work_day?->format('Y-m-d');
            abort_unless($day && $day >= $from && $day <= $to, 404);
        }
    }

    private function driverOptions(): Collection
    {
        return $this->visibleQuery()->whereNotNull('driver')->where('driver', '<>', '')
            ->distinct()->orderBy('driver')->pluck('driver');
    }

    private function validateDispatcherWorkDay(array $data): void
    {
        if (auth()->user()?->role !== 'dispatcher') return;
        $day = Carbon::parse($data['work_day'])->toDateString();
        $from = today()->subDays(6)->toDateString();
        $to = today()->toDateString();
        if ($day < $from || $day > $to) {
            throw ValidationException::withMessages([
                'work_day' => 'Dispatchers may only create or update loads dated within the last 7 days, including today. Contact an administrator for older or future loads.',
            ]);
        }
    }

    /** Reject duplicates in the UI; the database unique index remains the final safeguard. */
    private function assertLoadNumberAvailable(array $data, ?DispatchLoad $ignore = null): void
    {
        $key = DispatchLoad::normalizeLoadNumberKey($data['load_number'] ?? null);
        if ($key === null) return;

        $query = DispatchLoad::withTrashed()->where('load_number_key', $key);
        if ($ignore) $query->where('id', '<>', $ignore->getKey());

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'load_number' => 'This load number already exists. Open the existing load instead of creating a duplicate.',
            ]);
        }
    }

    private function validatedLoad(Request $request): array
    {
        $data = $request->validate([
            'work_day' => ['required', 'date'],
            'sequence' => ['nullable', 'string', 'max:30'],
            'driver' => ['nullable', 'string', 'max:160'],
            'company' => ['required', 'string', 'max:190'],
            'load_number' => ['nullable', 'string', 'max:100'],
            'invoice_number' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'string', 'max:120'],
            'pickup' => ['nullable', 'string', 'max:190'],
            'delivery' => ['nullable', 'string', 'max:190'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'remarks_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'invoice_status' => ['nullable', 'string', 'in:'.implode(',', DispatchLoad::INVOICE_STATUSES)],
            'applied_for_payment' => ['sometimes', 'boolean'],
        ]);
        $data['driver'] = $data['driver'] ?? '';
        $data['amount'] = $data['amount'] ?? 0;
        $data['remarks_amount'] = $data['remarks_amount'] ?? 0;
        $data['invoice_status'] = $data['invoice_status'] ?? 'Not invoiced';
        $data['status'] = filled($data['status'] ?? null) ? $data['status'] : 'Pending';
        $data['applied_for_payment'] = $request->boolean('applied_for_payment');
        return $data;
    }

    private function filteredLoads(Request $request): Collection
    {
        $query = $this->visibleQuery();
        if ($request->filled('day')) $query->whereDate('work_day', $request->string('day')->toString());
        if ($request->filled('driver')) $query->where('driver', 'like', '%'.$request->string('driver')->toString().'%');
        if ($request->filled('invoice_status')) $query->where('invoice_status', $request->string('invoice_status')->toString());
        if ($request->filled('search')) {
            $term = '%'.$request->string('search')->toString().'%';
            $query->where(function ($q) use ($term) {
                foreach (['company', 'load_number', 'invoice_number', 'pickup', 'delivery', 'driver', 'sequence', 'status', 'invoice_status', 'notes'] as $column) $q->orWhere($column, 'like', $term);
            });
        }
        $loads = $query->get();
        $group = $request->string('group', 'All')->toString();
        if (in_array($group, LoadStatus::GROUPS, true)) $loads = $loads->filter(fn ($load) => LoadStatus::group($load->status) === $group);
        return $loads->values();
    }

    private function sortLoads(Collection $loads, string $sort, string $direction): Collection
    {
        $multiplier = $direction === 'asc' ? 1 : -1;
        return $loads->sort(function (DispatchLoad $a, DispatchLoad $b) use ($sort, $multiplier): int {
            if ($sort === 'status_group') {
                $left = array_search(LoadStatus::group($a->status), LoadStatus::GROUPS, true);
                $right = array_search(LoadStatus::group($b->status), LoadStatus::GROUPS, true);
            } else {
                $left = $a->{$sort};
                $right = $b->{$sort};
            }
            if ($left instanceof \Carbon\CarbonInterface) $left = $left->getTimestamp();
            if ($right instanceof \Carbon\CarbonInterface) $right = $right->getTimestamp();
            if (in_array($sort, ['amount', 'remarks_amount', 'applied_for_payment'], true)) $comparison = $left <=> $right;
            else $comparison = strnatcasecmp((string) $left, (string) $right);
            if ($comparison === 0) $comparison = strnatcasecmp((string) $a->driver, (string) $b->driver);
            return $comparison * $multiplier;
        })->values();
    }
}
