<?php

namespace App\Livewire\Planner;

use App\Models\ContentPlan;
use App\Services\ContentPlannerService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Perencana Konten')]
class Index extends Component
{
    // ------------------------------------------------------------------
    // Filter daftar
    // ------------------------------------------------------------------
    public string $filterStatus = '';

    public string $filterFormat = '';

    public string $filterCategory = '';

    public string $search = '';

    // ------------------------------------------------------------------
    // Modal & formulir
    // ------------------------------------------------------------------
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $format = 'reels';

    public string $status = 'ide';

    public string $brief = '';

    public string $caption = '';

    public string $hashtags = '';

    public string $pic = '';

    public string $notes = '';

    public string $scheduledDate = '';

    public string $scheduledTime = '10:00';

    public string $categoryId = '';

    public string $accountId = '';

    public ?int $confirmingDeleteId = null;

    public ?string $toastMessage = null;

    /** Dibuka dari kalender lewat tombol "+" pada sebuah tanggal (?date=Y-m-d). */
    public function mount(?string $date = null): void
    {
        // Livewire hanya meneruskan route parameter ke mount(), bukan query string,
        // jadi ?date= dari tombol "+" kalender dibaca langsung dari request.
        $date ??= request()->query('date');

        if (is_string($date) && $date !== '' && strtotime($date) !== false) {
            $this->openCreate(Carbon::parse($date, ContentPlannerService::TIMEZONE)->toDateString());
        }
    }

    public function openCreate(?string $date = null): void
    {
        $this->reset([
            'editingId', 'title', 'brief', 'caption', 'hashtags', 'pic', 'notes', 'categoryId',
        ]);

        $this->format = 'reels';
        $this->status = 'ide';
        $this->scheduledDate = $date ?: Carbon::now(ContentPlannerService::TIMEZONE)->toDateString();
        $this->scheduledTime = '10:00';
        $this->accountId = (string) (app(ContentPlannerService::class)->defaultAccountId() ?? '');

        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEdit(int $id, ContentPlannerService $planner): void
    {
        $plan = $planner->find($id);

        if (! $plan) {
            return;
        }

        $scheduled = $plan->scheduled_for?->timezone(ContentPlannerService::TIMEZONE);

        $this->editingId = $plan->id;
        $this->title = $plan->title;
        $this->format = $plan->format;
        $this->status = $plan->status;
        $this->brief = (string) $plan->brief;
        $this->caption = (string) $plan->caption;
        $this->hashtags = implode(', ', $plan->hashtags ?? []);
        $this->pic = (string) $plan->pic;
        $this->notes = (string) $plan->notes;
        $this->scheduledDate = $scheduled?->toDateString() ?? '';
        $this->scheduledTime = $scheduled?->format('H:i') ?? '10:00';
        $this->categoryId = (string) ($plan->category_id ?? '');
        $this->accountId = (string) ($plan->instagram_account_id ?? '');

        $this->resetValidation();
        $this->showModal = true;
    }

    public function save(ContentPlannerService $planner): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'format' => 'required|in:foto,carousel,reels',
            'status' => 'required|in:'.implode(',', array_keys(ContentPlan::STATUSES)),
            'scheduledDate' => 'nullable|date',
            'scheduledTime' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'pic' => 'nullable|string|max:100',
            'brief' => 'nullable|string|max:2000',
            'caption' => 'nullable|string|max:2200',
            'notes' => 'nullable|string|max:2000',
        ], [
            'title.required' => 'Judul konten wajib diisi.',
            'format.in' => 'Format harus Foto, Carousel, atau Reels.',
            'scheduledDate.date' => 'Tanggal tayang tidak valid.',
            'scheduledTime.regex' => 'Jam tayang harus format 24 jam, mis. 19:30.',
            'caption.max' => 'Caption Instagram maksimal 2.200 karakter.',
        ]);

        $planner->save([
            'instagram_account_id' => $this->accountId,
            'category_id' => $this->categoryId,
            'title' => $this->title,
            'format' => $this->format,
            'status' => $this->status,
            'brief' => $this->brief,
            'caption' => $this->caption,
            'hashtags' => $this->hashtags,
            'pic' => $this->pic,
            'notes' => $this->notes,
            'scheduled_date' => $this->scheduledDate,
            'scheduled_time' => $this->scheduledTime,
        ], $this->editingId);

        $this->toastMessage = $this->editingId
            ? "Rencana \"{$this->title}\" diperbarui."
            : "Rencana \"{$this->title}\" ditambahkan.";

        $this->showModal = false;
    }

    public function setStatus(int $id, string $status, ContentPlannerService $planner): void
    {
        $plan = $planner->updateStatus($id, $status);

        if ($plan) {
            $this->toastMessage = "\"{$plan->title}\" dipindahkan ke {$plan->statusLabel()}.";
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
    }

    public function delete(ContentPlannerService $planner): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $plan = $planner->find($this->confirmingDeleteId);
        $planner->delete($this->confirmingDeleteId);

        $this->toastMessage = $plan ? "Rencana \"{$plan->title}\" dihapus." : 'Rencana dihapus.';
        $this->confirmingDeleteId = null;
    }

    public function resetFilters(): void
    {
        $this->reset(['filterStatus', 'filterFormat', 'filterCategory', 'search']);
    }

    public function render(ContentPlannerService $planner)
    {
        return view('livewire.planner.index', [
            'plans' => $planner->plans([
                'status' => $this->filterStatus,
                'format' => $this->filterFormat,
                'category_id' => $this->filterCategory,
                'search' => trim($this->search),
            ]),
            'statusCounts' => $planner->statusCounts(),
            'overdueCount' => $planner->overdueCount(),
            'categories' => $planner->categories(),
            'accounts' => $planner->accounts(),
            'statuses' => $planner->statuses(),
            'formats' => $planner->formats(),
        ]);
    }
}
