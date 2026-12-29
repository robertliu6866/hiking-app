<?php

namespace App\Livewire;

use App\Models\BaiyueProgress;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class BaiyueProgressPanel extends Component
{
    public User $user;

    public string $peakName = '';

    public string $recordStatus = BaiyueProgress::STATUS_PLANNED;

    public ?string $completedAt = null;

    public function mount(): void
    {
        $this->user = auth()->user();
    }

    public function choosePath(string $path): void
    {
        abort_unless(in_array($path, ['casual', 'baiyue'], true), 422);

        $this->user->update(['hiking_path' => $path]);
        $this->user = $this->user->fresh();

        session()->flash('success', $path === 'baiyue'
            ? '已切換為百岳計畫模式'
            : '已切換為休閒出發模式');
    }

    public function saveProgress(): void
    {
        $peakNames = collect(config('baiyue.peaks'))->pluck('name')->all();

        $validated = $this->validate([
            'peakName' => ['required', 'string', Rule::in($peakNames)],
            'recordStatus' => ['required', Rule::in([
                BaiyueProgress::STATUS_PLANNED,
                BaiyueProgress::STATUS_COMPLETED,
            ])],
            'completedAt' => ['nullable', 'date', 'before_or_equal:today', 'required_if:recordStatus,'.BaiyueProgress::STATUS_COMPLETED],
        ]);

        BaiyueProgress::updateOrCreate(
            ['user_id' => $this->user->id, 'peak_name' => $validated['peakName']],
            [
                'status' => $validated['recordStatus'],
                'completed_at' => $validated['recordStatus'] === BaiyueProgress::STATUS_COMPLETED
                    ? $validated['completedAt']
                    : null,
            ],
        );

        $this->reset('peakName', 'completedAt');
        $this->recordStatus = BaiyueProgress::STATUS_PLANNED;
        session()->flash('success', '百岳進度已更新');
    }

    public function removeProgress(int $progressId): void
    {
        BaiyueProgress::query()
            ->where('user_id', $this->user->id)
            ->whereKey($progressId)
            ->delete();

        session()->flash('success', '已移除這筆百岳紀錄');
    }

    public function render(): View
    {
        $progress = $this->user->baiyueProgress()
            ->orderByDesc('status')
            ->orderByDesc('completed_at')
            ->orderBy('peak_name')
            ->get();

        return view('livewire.baiyue-progress-panel', [
            'progress' => $progress,
            'completedCount' => $progress->where('status', BaiyueProgress::STATUS_COMPLETED)->count(),
            'plannedCount' => $progress->where('status', BaiyueProgress::STATUS_PLANNED)->count(),
            'peaks' => config('baiyue.peaks'),
        ]);
    }
}
