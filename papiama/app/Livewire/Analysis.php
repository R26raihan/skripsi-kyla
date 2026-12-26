<?php

namespace App\Livewire;

use App\Services\DummyAnalyticsService;
use App\Services\GeminiAnalysisService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Analisis')]
class Analysis extends Component
{
    public const TABS = [
        'format' => 'Format',
        'category' => 'Kategori',
        'hashtag' => 'Hashtag',
        'caption' => 'Panjang Caption',
        'timing' => 'Waktu Posting',
    ];

    #[Url(except: 'format')]
    public string $tab = 'format';

    public int $period = 90;

    public string $heatmapFormat = '';

    public string $aiQuestion = '';

    public ?array $aiInsight = null;

    public ?string $aiError = null;

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, self::TABS)) {
            $this->tab = $tab;
            $this->resetAiState();
        }
    }

    public function updatedPeriod(): void
    {
        $this->resetAiState();
    }

    public function updatedHeatmapFormat(): void
    {
        $this->resetAiState();
    }

    public function generateAiInsight(DummyAnalyticsService $analytics, GeminiAnalysisService $gemini): void
    {
        $this->aiError = null;

        $result = $gemini->analyze(
            tab: $this->tab,
            period: $this->period,
            analytics: $analytics,
            heatmapFormat: $this->tab === 'timing' ? $this->heatmapFormat : null,
            customQuestion: trim($this->aiQuestion) !== '' ? trim($this->aiQuestion) : null,
        );

        if (! ($result['ok'] ?? false)) {
            $this->aiInsight = null;
            $this->aiError = $result['error'] ?? 'Gagal menghasilkan analisis AI.';

            return;
        }

        $this->aiInsight = $result;
    }

    public function resetAiState(): void
    {
        $this->aiInsight = null;
        $this->aiError = null;
    }

    public function render(DummyAnalyticsService $service, GeminiAnalysisService $gemini)
    {
        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'format';
        }

        return view('livewire.analysis', [
            'tabs' => self::TABS,
            'formats' => DummyAnalyticsService::FORMATS,
            'aiConfigured' => $gemini->isConfigured(),
            'aiModel' => $gemini->model(),
            'groupData' => $this->tab !== 'timing' ? $service->getGroupAnalysis($this->tab, $this->period) : null,
            'heatmapData' => $this->tab === 'timing'
                ? $service->getPostingHeatmap($this->period, $this->heatmapFormat !== '' ? $this->heatmapFormat : null)
                : null,
        ]);
    }
}
