<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveRoutineScheduleRequest;
use App\Models\RoutineSchedule;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class RoutineScheduleController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RoutineSchedule::class);

        $user = $request->user();
        $scheduleType = $request->string('schedule_type')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();
        $trashed = $request->string('trashed')->trim()->toString();

        $query = RoutineSchedule::query()
            ->with('creator:id,name')
            ->when($scheduleType !== '', fn ($q) => $q->where('schedule_type', $scheduleType))
            ->when(
                in_array($status, ['draft', 'published', 'cancelled'], true),
                fn ($q) => $q->where('status', $status)
            )
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw("LOWER(COALESCE(speaker_name, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(imam_name, '')) LIKE ?", [$pattern])
                        ->orWhereRaw("LOWER(COALESCE(topic, '')) LIKE ?", [$pattern]);
                });
            });

        if ($user->isAdmin() && $trashed === 'only') {
            $query->onlyTrashed();
        } elseif ($user->isAdmin() && $trashed === 'with') {
            $query->withTrashed();
        }

        $schedules = $query
            ->orderByDesc('event_date')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Schedules/Index', [
            'schedules' => $schedules,
            'filters' => [
                'schedule_type' => $scheduleType,
                'status' => $status,
                'search' => $search,
                'trashed' => $user->isAdmin() ? $trashed : '',
            ],
            'canCreate' => $user->can('create', RoutineSchedule::class),
        ]);
    }

    public function store(SaveRoutineScheduleRequest $request): RedirectResponse
    {
        Gate::authorize('create', RoutineSchedule::class);

        $validated = $request->validated();
        $posterPath = $request->hasFile('poster')
            ? $request->file('poster')->store('posters/schedules', 'public')
            : null;

        DB::transaction(function () use ($validated, $posterPath, $request): void {
            $schedule = RoutineSchedule::create([
                'schedule_type' => $validated['schedule_type'],
                'event_date' => $validated['event_date'],
                'start_time' => $validated['start_time'] ?? null,
                'speaker_name' => $validated['speaker_name'] ?? null,
                'imam_name' => $validated['imam_name'] ?? null,
                'muadzin_name' => $validated['muadzin_name'] ?? null,
                'topic' => $validated['topic'] ?? null,
                'location' => $validated['location'] ?? null,
                'poster_path' => $posterPath,
                'note' => $validated['note'] ?? null,
                'status' => $validated['status'],
                'created_by' => $request->user()->id,
            ]);

            $this->activityLog->log(
                'routine_schedule.created',
                $schedule,
                null,
                [
                    'schedule_type' => $schedule->schedule_type,
                    'event_date' => $schedule->event_date?->toDateString(),
                    'status' => $schedule->status,
                ],
                $request->user()
            );
        });

        return back()->with('success', 'Jadwal rutin berhasil ditambahkan.');
    }

    public function update(SaveRoutineScheduleRequest $request, RoutineSchedule $routineSchedule): RedirectResponse
    {
        Gate::authorize('update', $routineSchedule);

        $validated = $request->validated();
        $oldPoster = $routineSchedule->poster_path;
        $newPoster = $request->hasFile('poster')
            ? $request->file('poster')->store('posters/schedules', 'public')
            : $oldPoster;

        DB::transaction(function () use ($routineSchedule, $validated, $newPoster, $request): void {
            $oldValues = [
                'schedule_type' => $routineSchedule->schedule_type,
                'event_date' => $routineSchedule->event_date?->toDateString(),
                'speaker_name' => $routineSchedule->speaker_name,
                'status' => $routineSchedule->status,
            ];

            $routineSchedule->update([
                'schedule_type' => $validated['schedule_type'],
                'event_date' => $validated['event_date'],
                'start_time' => $validated['start_time'] ?? null,
                'speaker_name' => $validated['speaker_name'] ?? null,
                'imam_name' => $validated['imam_name'] ?? null,
                'muadzin_name' => $validated['muadzin_name'] ?? null,
                'topic' => $validated['topic'] ?? null,
                'location' => $validated['location'] ?? null,
                'poster_path' => $newPoster,
                'note' => $validated['note'] ?? null,
                'status' => $validated['status'],
            ]);

            $this->activityLog->log(
                'routine_schedule.updated',
                $routineSchedule,
                $oldValues,
                [
                    'schedule_type' => $routineSchedule->schedule_type,
                    'event_date' => $routineSchedule->event_date?->toDateString(),
                    'speaker_name' => $routineSchedule->speaker_name,
                    'status' => $routineSchedule->status,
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

        return back()->with('success', 'Jadwal rutin berhasil diperbarui.');
    }

    public function destroy(Request $request, RoutineSchedule $routineSchedule): RedirectResponse
    {
        Gate::authorize('delete', $routineSchedule);

        DB::transaction(function () use ($routineSchedule, $request): void {
            $routineSchedule->delete();

            $this->activityLog->log(
                'routine_schedule.deleted',
                $routineSchedule,
                ['deleted_at' => null],
                ['deleted_at' => $routineSchedule->deleted_at?->toIso8601String()],
                $request->user()
            );
        });

        return back()->with('success', 'Jadwal rutin berhasil diarsipkan.');
    }

    public function restore(Request $request, RoutineSchedule $routineSchedule): RedirectResponse
    {
        Gate::authorize('restore', $routineSchedule);

        DB::transaction(function () use ($routineSchedule, $request): void {
            $oldDeletedAt = $routineSchedule->deleted_at?->toIso8601String();
            $routineSchedule->restore();

            $this->activityLog->log(
                'routine_schedule.restored',
                $routineSchedule,
                ['deleted_at' => $oldDeletedAt],
                ['deleted_at' => null],
                $request->user()
            );
        });

        return back()->with('success', 'Jadwal rutin berhasil dipulihkan.');
    }
}