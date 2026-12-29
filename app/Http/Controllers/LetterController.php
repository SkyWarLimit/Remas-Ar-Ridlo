<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLetterRequest;
use App\Models\AppSetting;
use App\Models\Letter;
use App\Models\Period;
use App\Services\LetterNumberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterController extends Controller
{
    public function __construct(
        private readonly LetterNumberService $letterNumberService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Letter::class);

        $user = $request->user();
        $year = $request->integer('year');
        $letterType = strtoupper($request->string('letter_type')->trim()->toString());
        $search = $request->string('search')->trim()->toString();

        $letters = Letter::query()
            ->with(['creator:id,name', 'period:id,name'])
            ->when($year > 0, fn ($q) => $q->where('year', $year))
            ->when($letterType !== '', fn ($q) => $q->where('letter_type', $letterType))
            ->when($search !== '', function ($q) use ($search): void {
                $pattern = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw('LOWER(letter_number) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(recipient) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(subject) LIKE ?', [$pattern]);
                });
            })
            ->orderByDesc('year')
            ->orderByDesc('sequence_no')
            ->paginate(15)
            ->withQueryString();

        $availableYears = Letter::query()
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->all();

        $availableTypes = Letter::query()
            ->select('letter_type')
            ->distinct()
            ->orderBy('letter_type')
            ->pluck('letter_type')
            ->all();

        return Inertia::render('Letters/Index', [
            'letters' => $letters,
            'periods' => Period::query()->orderByDesc('id')->get(['id', 'name', 'is_active']),
            'preview' => $this->letterNumberService->previewNextNumber($letterType !== '' ? $letterType : 'UND'),
            'letterFormat' => AppSetting::query()->where('key', 'letter_format')->value('value'),
            'availableYears' => $availableYears,
            'availableTypes' => $availableTypes,
            'filters' => [
                'year' => $year > 0 ? $year : null,
                'letter_type' => $letterType,
                'search' => $search,
            ],
            'canCreate' => $user->can('create', Letter::class),
        ]);
    }

    public function previewNumber(Request $request): JsonResponse
    {
        Gate::authorize('create', Letter::class);

        $type = $request->string('letter_type')->trim()->toString();
        if ($type === '') {
            $type = 'UND';
        }

        try {
            $preview = $this->letterNumberService->previewNextNumber($type);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($preview);
    }

    public function store(StoreLetterRequest $request): RedirectResponse
    {
        Gate::authorize('create', Letter::class);

        $validated = $request->validated();
        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('letters', 'local')
            : null;

        $letter = $this->letterNumberService->createLetter(
            [
                'period_id' => $validated['period_id'] ?? null,
                'letter_type' => $validated['letter_type'],
                'recipient' => $validated['recipient'],
                'subject' => $validated['subject'],
                'payload' => $validated['payload'] ?? null,
                'file_path' => $filePath,
            ],
            $request->user()
        );

        return redirect()
            ->route('letters.show', $letter)
            ->with('success', "Surat berhasil dibuat dengan nomor {$letter->letter_number}.");
    }

    public function show(Letter $letter): Response
    {
        Gate::authorize('view', $letter);

        $letter->load(['creator:id,name', 'period:id,name']);

        return Inertia::render('Letters/Show', [
            'letter' => $letter,
            'hasFile' => $letter->file_path !== null && Storage::disk('local')->exists($letter->file_path),
            'canUpdate' => Gate::allows('update', $letter),
            'canDelete' => Gate::allows('delete', $letter),
        ]);
    }

    public function update(Request $request, Letter $letter): RedirectResponse
    {
        Gate::authorize('update', $letter);

        $validated = $request->validate([
            'period_id' => ['sometimes', 'nullable', 'integer', 'exists:periods,id'],
            'recipient' => ['sometimes', 'required', 'string', 'max:200'],
            'subject' => ['sometimes', 'required', 'string', 'max:255'],
            'payload' => ['sometimes', 'nullable', 'array'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $oldPath = $letter->file_path;
        $data = collect($validated)->except('file')->all();

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('letters', 'local');
        }

        $this->letterNumberService->updateLetter($letter, $data, $request->user());

        if (
            isset($data['file_path'])
            && $oldPath !== null
            && $oldPath !== $data['file_path']
            && Storage::disk('local')->exists($oldPath)
        ) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Isi surat berhasil diperbarui (nomor surat tetap terkunci).');
    }

    public function download(Letter $letter): StreamedResponse
    {
        Gate::authorize('view', $letter);

        if ($letter->file_path === null || ! Storage::disk('local')->exists($letter->file_path)) {
            abort(404, 'File PDF surat belum tersedia.');
        }

        $safeName = str_replace(['/', '\\'], '-', $letter->letter_number).'.pdf';

        return Storage::disk('local')->download($letter->file_path, $safeName);
    }

    public function destroy(Request $request, Letter $letter): RedirectResponse
    {
        Gate::authorize('delete', $letter);

        $filePath = $letter->file_path;

        $this->letterNumberService->deleteLetter($letter, $request->user());

        if ($filePath !== null && Storage::disk('local')->exists($filePath)) {
            Storage::disk('local')->delete($filePath);
        }

        return redirect()
            ->route('letters.index')
            ->with('success', 'Arsip surat berhasil dihapus.');
    }
}