<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use App\Models\Period;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Event::class);

        $user = $request->user();
        $periodId = $request->integer('period_id');
        $category = $request->string('event_category')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();
        $trashed = $request->string('trashed')->trim()->toString();

        $query = Event::query()
            ->with('period:id,name')
            ->withCount('sessions')
            ->when($periodId > 0, fn ($q) => $q->where('period_id', $periodId))
            ->when($category !== '', fn ($q) => $q->where('event_category', $category))
            ->when(
                in_array($status, ['draft', 'published', 'completed', 'cancelled'], true),
                fn ($q) => $q->where('status', $status)
            )
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->whereRaw('LOWER(title) LIKE ?', [$pattern]);
            });

        if ($user->isAdmin() && $trashed === 'only') {
            $query->onlyTrashed();
        } elseif ($user->isAdmin() && $trashed === 'with') {
            $query->withTrashed();
        }

        $events = $query
            ->orderByDesc('start_date')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Events/Index', [
            'events' => $events,
            'periods' => Period::query()->orderByDesc('id')->get(['id', 'name', 'is_active']),
            'filters' => [
                'period_id' => $periodId > 0 ? $periodId : null,
                'event_category' => $category,
                'status' => $status,
                'search' => $search,
                'trashed' => $user->isAdmin() ? $trashed : '',
            ],
            'canCreate' => $user->can('create', Event::class),
        ]);
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $validated = $request->validated();
        $posterPath = $request->hasFile('poster')
            ? $request->file('poster')->store('posters/events', 'public')
            : null;

        $event = DB::transaction(function () use ($validated, $posterPath, $request): Event {
            $event = Event::create([
                'period_id' => $validated['period_id'] ?? null,
                'title' => trim($validated['title']),
                'slug' => $this->generateUniqueSlug($validated['title']),
                'event_category' => $validated['event_category'],
                'description' => $validated['description'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'location' => $validated['location'] ?? null,
                'poster_path' => $posterPath,
                'status' => $validated['status'],
                'settings' => $validated['settings'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            if (! empty($validated['sessions'])) {
                $event->sessions()->createMany($this->normalizeSessions($validated['sessions']));
            }

            $this->activityLog->log(
                'event.created',
                $event,
                null,
                [
                    'title' => $event->title,
                    'event_category' => $event->event_category,
                    'status' => $event->status,
                    'sessions_count' => count($validated['sessions'] ?? []),
                ],
                $request->user()
            );

            return $event;
        });

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event berhasil dibuat.');
    }

    public function show(Event $event): Response
    {
        Gate::authorize('view', $event);

        $event->load(['period:id,name', 'creator:id,name', 'sessions']);

        return Inertia::render('Events/Show', [
            'event' => $event,
            'periods' => Period::query()->orderByDesc('id')->get(['id', 'name', 'is_active']),
            'canUpdate' => Gate::allows('update', $event),
            'canDelete' => Gate::allows('delete', $event),
        ]);
    }

    public function update(SaveEventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validated();
        $oldPoster = $event->poster_path;
        $newPoster = $request->hasFile('poster')
            ? $request->file('poster')->store('posters/events', 'public')
            : $oldPoster;

        DB::transaction(function () use ($event, $validated, $newPoster, $request): void {
            $oldValues = [
                'title' => $event->title,
                'event_category' => $event->event_category,
                'start_date' => $event->start_date?->toDateString(),
                'status' => $event->status,
            ];

            $event->update([
                'period_id' => $validated['period_id'] ?? null,
                'title' => trim($validated['title']),
                'event_category' => $validated['event_category'],
                'description' => $validated['description'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'location' => $validated['location'] ?? null,
                'poster_path' => $newPoster,
                'status' => $validated['status'],
                'settings' => $validated['settings'] ?? null,
            ]);

            if ($request->exists('sessions')) {
                $event->sessions()->delete();
                if (! empty($validated['sessions'])) {
                    $event->sessions()->createMany($this->normalizeSessions($validated['sessions']));
                }
            }

            $this->activityLog->log(
                'event.updated',
                $event,
                $oldValues,
                [
                    'title' => $event->title,
                    'event_category' => $event->event_category,
                    'start_date' => $event->start_date?->toDateString(),
                    'status' => $event->status,
                ],
                $request->user()
            );
        });

        if (
            $newPoster !== $oldPoster
            && $oldPoster !== null
            && Storage::disk('public')->exists($oldPoster)
        ) {
            Storage::disk('public')->delete($oldPoster);
        }

        return back()->with('success', 'Data event berhasil diperbarui.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        DB::transaction(function () use ($event, $request): void {
            $event->delete();

            $this->activityLog->log(
                'event.deleted',
                $event,
                ['deleted_at' => null],
                ['deleted_at' => $event->deleted_at?->toIso8601String()],
                $request->user()
            );
        });

        return redirect()
            ->route('events.index')
            ->with('success', 'Event berhasil diarsipkan.');
    }

    public function restore(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('restore', $event);

        DB::transaction(function () use ($event, $request): void {
            $oldDeletedAt = $event->deleted_at?->toIso8601String();
            $event->restore();

            $this->activityLog->log(
                'event.restored',
                $event,
                ['deleted_at' => $oldDeletedAt],
                ['deleted_at' => null],
                $request->user()
            );
        });

        return back()->with('success', 'Event berhasil dipulihkan.');
    }

    private function normalizeSessions(array $sessions): array
    {
        return array_values(array_map(fn (array $session, int $index): array => [
            'title' => trim($session['title']),
            'session_date' => $session['session_date'] ?? null,
            'start_time' => $session['start_time'] ?? null,
            'end_time' => $session['end_time'] ?? null,
            'location' => $session['location'] ?? null,
            'speaker_name' => $session['speaker_name'] ?? null,
            'description' => $session['description'] ?? null,
            'extra_info' => $session['extra_info'] ?? null,
            'sort_order' => $index,
        ], $sessions, array_keys($sessions)));
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'event';
        }

        $slug = $base;
        $counter = 2;

        while (
            Event::withTrashed()
                ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}