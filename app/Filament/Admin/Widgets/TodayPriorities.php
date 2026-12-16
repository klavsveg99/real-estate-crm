<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\KnowledgeArticleResource;
use App\Filament\Concerns\HasUndoableNotifications;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeAssignment;
use App\Models\KnowledgeCompletion;
use App\Models\Task;
use App\Models\Viewing;
use App\Services\Notices\NoticeCenter;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;

/**
 * "Šodien jāizdara" - notikumu saraksts bez fiksētām kolonnām. Katrs
 * ieraksts pats nes sev līdzi datus (nosaukums, lauki, saite), tāpēc
 * uzdevumus, apskates, mācību piešķīrumus un aizveramos paziņojumus (līdi,
 * novecojuši īpašumi) var rādīt vienā plūsmā. Paziņojumu aizvēršana
 * sinhronizējas ar augšējā labā stūra paziņojumiem (notification_dismissals).
 */
class TodayPriorities extends Widget
{
    use HasUndoableNotifications;

    protected string $view = 'filament.admin.widgets.today-priorities';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    /** Rāda uzreiz ar lapu, lai paziņojumi ir redzami bez papildu ielādes. */
    protected static bool $isLazy = false;

    /** Kad true, rāda tikai šī lietotāja uzdevumus. */
    public bool $showOnlyMine = false;

    public function toggleOnlyMine(): void
    {
        $this->showOnlyMine = ! $this->showOnlyMine;
    }

    #[On('notices-changed')]
    public function noticesChanged(): void
    {
        // Atkārtots renderējums pēc paziņojuma aizvēršanas.
    }

    public function dismiss(string $key): void
    {
        $user = auth()->user();

        if ($user) {
            app(NoticeCenter::class)->dismiss($user, $key);
        }

        $this->dispatch('notices-changed');
    }

    /** Ātrā darbība: atzīmēt uzdevumu kā izpildītu. */
    public function completeTask(int $taskId): void
    {
        $task = Task::query()
            ->when($this->scopeToUser(), fn ($q) => $q->where('assigned_user_id', auth()->id()))
            ->find($taskId);

        if (! $task || $task->completed_at !== null) {
            return;
        }

        $task->update(['completed_at' => now()]);

        $this->notifyUndoable('Uzdevums izpildīts', 'task-completed', ['id' => $task->id]);
    }

    /** Ātrā darbība: atzīmēt apskati kā notikušu. */
    public function completeViewing(int $viewingId): void
    {
        $viewing = Viewing::query()
            ->when($this->scopeToUser(), fn ($q) => $q->where('agent_user_id', auth()->id()))
            ->find($viewingId);

        if (! $viewing || $viewing->status !== 'scheduled') {
            return;
        }

        $viewing->update(['status' => 'done']);

        $this->notifyUndoable('Apskate atzīmēta kā notikusi', 'viewing-done', ['id' => $viewing->id]);
    }

    /** Atzīmēt paša lietotāja zināšanu materiāla piešķīrumu kā pabeigtu. */
    public function completeKnowledgeAssignment(int $assignmentId): void
    {
        $assignment = KnowledgeAssignment::query()
            ->where('assigned_user_id', auth()->id())
            ->whereNull('completed_at')
            ->find($assignmentId);

        if (! $assignment) {
            return;
        }

        $assignment->update(['completed_at' => now()]);

        $this->notifyUndoable('Materiāls pabeigts', 'knowledge-assignment-completed', ['id' => $assignment->id]);
    }

    /** Atzīmēt obligāto saturu kā pabeigtu. */
    public function completeMandatoryKnowledge(int $articleId): void
    {
        $user = auth()->user();

        if (! $user || $user->isPhoto()) {
            return;
        }

        $article = KnowledgeArticle::query()
            ->whereKey($articleId)
            ->where('is_public', true)
            ->first();

        if (! $article) {
            return;
        }

        $completion = KnowledgeCompletion::query()->firstOrNew([
            'knowledge_article_id' => $article->id,
            'user_id' => $user->id,
        ]);

        if ($completion->exists && $completion->completed_at !== null) {
            return;
        }

        $completion->completed_at = now();
        $completion->save();

        $this->notifyUndoable('Obligātais saturs pabeigts', 'mandatory-knowledge-completed', ['id' => $completion->id]);
    }

    /**
     * Atsauc iepriekšējo ātro darbību. Ieraksts tiek meklēts no jauna ar to
     * pašu tvērumu, ar kādu tas tika atzīmēts, lai no notikuma datiem
     * nevarētu mainīt svešus ierakstus.
     *
     * @param  array<string, mixed>  $data
     */
    protected function applyUndo(string $action, array $data): bool
    {
        $id = (int) ($data['id'] ?? 0);

        $record = match ($action) {
            'task-completed' => Task::query()
                ->when($this->scopeToUser(), fn ($q) => $q->where('assigned_user_id', auth()->id()))
                ->find($id),
            'viewing-done' => Viewing::query()
                ->when($this->scopeToUser(), fn ($q) => $q->where('agent_user_id', auth()->id()))
                ->find($id),
            'knowledge-assignment-completed' => KnowledgeAssignment::query()
                ->where('assigned_user_id', auth()->id())
                ->find($id),
            'mandatory-knowledge-completed' => KnowledgeCompletion::query()
                ->where('user_id', auth()->id())
                ->find($id),
            default => null,
        };

        if (! $record) {
            return false;
        }

        if ($record instanceof Task) {
            $record->update(['completed_at' => null]);
        } elseif ($record instanceof Viewing) {
            $record->update(['status' => 'scheduled']);
        } elseif ($record instanceof KnowledgeCompletion) {
            $record->delete();
        } else {
            $record->update(['completed_at' => null]);
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getNotifications(): array
    {
        $records = array_merge(
            $this->noticeNotifications(),
            $this->taskNotifications(),
            $this->viewingNotifications(),
            $this->knowledgeNotifications(),
        );

        usort($records, function (array $a, array $b): int {
            // Paziņojumi (bez laika) ir pirmie.
            $aTime = $a['timestamp'] instanceof Carbon ? $a['timestamp']->getTimestamp() : -1;
            $bTime = $b['timestamp'] instanceof Carbon ? $b['timestamp']->getTimestamp() : -1;

            return $aTime <=> $bTime;
        });

        return array_values($records);
    }

    public function hasNotifications(): bool
    {
        return $this->getNotifications() !== [];
    }

    /**
     * Aizveramie paziņojumi (līdi + novecojuši īpašumi) no NoticeCenter.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function noticeNotifications(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        return array_map(fn (array $notice): array => [
            'key' => $notice['key'],
            'type' => $notice['type'],
            // "Šodien jāizdara" tipos nekrāsojam - tikai nokavētiem
            // uzdevumiem paliek sarkanais statuss zemāk.
            'type_color' => 'gray',
            'icon' => $notice['icon'],
            'urgent' => $notice['urgent'],
            'title' => $notice['title'],
            'url' => $notice['url'],
            'fields' => $notice['fields'],
            'timestamp' => null,
            'dismissable' => true,
        ], app(NoticeCenter::class)->forUser($user));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function taskNotifications(): array
    {
        $today = now()->toDateString();

        return Task::query()
            ->whereNull('completed_at')
            ->when($this->scopeToUser(), fn ($q) => $q->where('assigned_user_id', auth()->id()))
            ->where(function ($q) use ($today): void {
                $q->whereDate('due_at', $today)
                    ->orWhere(function ($q2): void {
                        $q2->whereNotNull('due_at')->where('due_at', '<', now());
                    });
            })
            ->with(['assignedTo', 'client'])
            ->get()
            ->map(function (Task $task): array {
                $overdue = $task->isOverdue();

                return [
                    'key' => 'task-'.$task->id,
                    'task_id' => $task->id,
                    'type' => 'Uzdevums',
                    // Tipa birka vienmēr neitrāli pelēka; nokavējumu izceļ
                    // statuss "Nokavēts", ikona un kartītes sarkanā mala.
                    'type_color' => 'gray',
                    'icon' => $overdue ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-clipboard-document-check',
                    'urgent' => $overdue,
                    'title' => $task->title,
                    'url' => route('filament.admin.resources.tasks.edit', $task),
                    'fields' => array_values(array_filter([
                        ['label' => 'Laiks', 'value' => $task->due_display],
                        $task->assignedTo ? ['label' => 'Aģents', 'value' => $task->assignedTo->name] : null,
                        $task->client ? ['label' => 'Klients', 'value' => $task->client->name] : null,
                    ])),
                    'status' => $overdue ? 'Nokavēts' : 'Plānots',
                    'status_color' => $overdue ? 'danger' : 'gray',
                    'timestamp' => $task->effectiveDueAt(),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function viewingNotifications(): array
    {
        return Viewing::query()
            // Neizpildītas apskates līdz šodienai (ieskaitot): gan šodienas,
            // gan nokavētās. Paliek sarakstā ar statusu "Ieplānota", līdz
            // statuss mainīts vai apskate dzēsta.
            ->where('status', 'scheduled')
            ->where('scheduled_at', '<=', now()->endOfDay())
            ->when($this->scopeToUser(), fn ($q) => $q->where('agent_user_id', auth()->id()))
            ->with(['agent', 'client', 'property'])
            ->orderBy('scheduled_at')
            ->get()
            ->map(function (Viewing $viewing): array {
                $overdue = $viewing->isOverdue();

                return [
                    'key' => 'viewing-'.$viewing->id,
                    'viewing_id' => $viewing->id,
                    'type' => 'Apskate',
                    'type_color' => 'gray',
                    'icon' => $overdue ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-map-pin',
                    'urgent' => $overdue,
                    'title' => $viewing->property?->title ?? 'Īpašums',
                    'url' => route('filament.admin.resources.viewings.edit', $viewing),
                    'fields' => array_values(array_filter([
                        ['label' => 'Laiks', 'value' => $viewing->scheduled_display],
                        $viewing->agent ? ['label' => 'Aģents', 'value' => $viewing->agent->name] : null,
                        $viewing->client ? ['label' => 'Klients', 'value' => $viewing->client->name] : null,
                    ])),
                    'status' => $overdue ? 'Nokavēts' : 'Ieplānota',
                    'status_color' => $overdue ? 'danger' : 'gray',
                    'timestamp' => $viewing->effectiveScheduledAt(),
                ];
            })
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    protected function knowledgeNotifications(): array
    {
        $user = auth()->user();

        // Administratoram zināšanu bāze šajā sarakstā netiek rādīta: viņš to
        // pārvalda, nevis mācās, un materiāli tikai aizņem vietu darba sarakstā.
        if (! $user || $user->can('manage')) {
            return [];
        }

        // Materiāli ir personiski: rāda tikai šim lietotājam piešķirtos.
        $assignments = KnowledgeAssignment::query()
            ->where('assigned_user_id', $user?->id)
            ->whereNull('completed_at')
            // Dzēsts (soft-deleted) materiāls vairs nav pieejams; tā
            // piešķīrums nedrīkst izraisīt kļūdu pārskatā.
            ->whereHas('article')
            ->with(['article'])
            ->get()
            ->map(function (KnowledgeAssignment $assignment): array {
                return [
                    'key' => 'knowledge-'.$assignment->id,
                    'knowledge_assignment_id' => $assignment->id,
                    'type' => 'Piešķirts materiāls',
                    'type_color' => 'gray',
                    'icon' => 'heroicon-o-academic-cap',
                    'urgent' => false,
                    'title' => $assignment->article->title,
                    'url' => KnowledgeArticleResource::getUrl('view', ['record' => $assignment->article]),
                    'fields' => array_values(array_filter([
                        $assignment->due_at ? ['label' => 'Termiņš', 'value' => $assignment->due_at->locale('lv')->translatedFormat('d.m.Y')] : null,
                    ])),
                    'status' => null,
                    'status_color' => 'gray',
                    'timestamp' => $assignment->due_at ?? $assignment->created_at,
                ];
            })
            ->all();

        if (! $user || $user->isPhoto()) {
            return $assignments;
        }

        // Obligātais saturs ir automātiski piešķirts visiem (izņemot
        // fotogrāfus), līdz lietotājs to pabeidz. Ja materiāls jau ir
        // individuāli piešķirts, to rāda piešķīruma ieraksts, nevis divreiz.
        $mandatory = KnowledgeArticle::query()
            ->where('is_public', true)
            ->whereDoesntHave(
                'assignments',
                fn ($query) => $query->where('assigned_user_id', $user->id),
            )
            ->whereDoesntHave(
                'completions',
                fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->whereNotNull('completed_at'),
            )
            ->get()
            ->map(fn (KnowledgeArticle $article): array => [
                'key' => 'knowledge-mandatory-'.$article->id,
                'knowledge_article_id' => $article->id,
                'type' => 'Obligāts saturs',
                'type_color' => 'gray',
                'icon' => 'heroicon-o-academic-cap',
                'urgent' => false,
                'title' => $article->title,
                'url' => KnowledgeArticleResource::getUrl('view', ['record' => $article]),
                'fields' => [],
                'status' => null,
                'status_color' => 'gray',
                'timestamp' => $article->updated_at ?? $article->created_at,
            ])
            ->all();

        return array_merge($assignments, $mandatory);
    }

    /** Vai uzdevumu/apskašu sarakstu ierobežot tikai ar šo lietotāju. */
    protected function scopeToUser(): bool
    {
        return $this->showOnlyMine || ! auth()->user()?->can('manage');
    }
}
