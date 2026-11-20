<?php

namespace App\Livewire\Facilities;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Support\FacilityAvailability;
use App\Support\StagingDemoMode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Katalog fasilitas publik. Semua filter dijalankan di database;
 * state filter disimpan di query string agar bisa dibagikan/di-refresh.
 */
class FacilityCatalog extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'kategori', except: '')]
    public string $category = '';

    #[Url(as: 'kapasitas', except: '')]
    public string $minCapacity = '';

    #[Url(as: 'tanggal', except: '')]
    public string $date = '';

    #[Url(as: 'mulai', except: '')]
    public string $startTime = '';

    #[Url(as: 'selesai', except: '')]
    public string $endTime = '';

    /** Konteks pemohon eksternal: hanya tawarkan fasilitas allow_external. */
    #[Url(as: 'eksternal', except: false)]
    public bool $external = false;

    public bool $showExternalOption = true;

    public function mount(bool $showExternalOption = true): void
    {
        if (auth()->check() && auth()->user()->hasAnyRole(['student', 'advisor', 'leadership'])) {
            $this->showExternalOption = false;
            $this->external = false;
        } else {
            $this->showExternalOption = $showExternalOption;
        }
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'category', 'minCapacity', 'date', 'startTime', 'endTime']);
        $this->external = false;
        $this->resetPage();
    }

    public function render(): View
    {
        [$window, $filterErrors] = FacilityAvailability::parseWindow($this->date, $this->startTime, $this->endTime);

        $facilities = null;
        $categories = collect();
        $loadError = false;

        try {
            $demo = app(StagingDemoMode::class);
            $categoriesQuery = FacilityCategory::query();
            if ($demo->shouldHideGrahaFromVisitor(request())) {
                $categoriesQuery->whereHas('facilities', function ($query) use ($demo): void {
                    $query->active();
                    $demo->constrainVisitorFacilities($query, request());
                });
            }
            $categories = $categoriesQuery->orderBy('name')->get(['id', 'name']);

            $query = Facility::query()->active()
                ->select([
                    'facilities.id', 'facilities.facility_category_id', 'facilities.code', 'facilities.name',
                    'facilities.description', 'facilities.location', 'facilities.capacity', 'facilities.rental_price',
                    'facilities.requires_payment', 'facilities.allow_external', 'facilities.opening_time',
                    'facilities.closing_time', 'facilities.terms',
                ])
                ->with([
                    'category:id,name',
                    'images:id,facility_id,image_path,is_primary,created_at',
                ]);
            $demo->constrainVisitorFacilities($query, request());

            $term = trim($this->search);
            if ($term !== '') {
                $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';
                $query->whereRaw('LOWER(facilities.name) LIKE ?', [$like]);
            }

            // Nilai bukan UUID dibuang agar PostgreSQL tidak melempar error cast.
            if ($this->category !== '' && Str::isUuid($this->category)) {
                $query->where('facilities.facility_category_id', $this->category);
            }

            if ($this->minCapacity !== '' && ctype_digit($this->minCapacity)) {
                $query->where('facilities.capacity', '>=', (int) $this->minCapacity);
            }

            if ($this->external) {
                $query->where('facilities.allow_external', true);
            }

            if ($window) {
                FacilityAvailability::constrain($query, $window['start'], $window['end']);
            }

            $facilities = $query->orderBy('facilities.name')->paginate(9);
        } catch (QueryException $e) {
            report($e);
            $loadError = true;
        }

        return view('livewire.facilities.facility-catalog', [
            'facilities' => $facilities,
            'categories' => $categories,
            'filterErrors' => $filterErrors,
            'window' => $window,
            'loadError' => $loadError,
            'capacityOptions' => Facility::CAPACITY_OPTIONS,
            'showExternalOption' => $this->showExternalOption,
            'isStudent' => auth()->check() && auth()->user()->hasAnyRole(['student', 'advisor', 'leadership']),
            'detailQuery' => $window ? array_filter([
                'tanggal' => $this->date, 'mulai' => $this->startTime, 'selesai' => $this->endTime,
            ]) : [],
        ]);
    }
}
