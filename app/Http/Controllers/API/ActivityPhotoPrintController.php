<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ActivityMedia;
use App\Models\Child;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ActivityPhotoPrintController extends Controller
{
    private const MAX_PHOTOS = 10;

    private function authorizePhotoPrinting(): void
    {
        if (! in_array(auth()->user()?->role, ['admin', 'teacher'], true)) {
            abort(403, 'Forbidden');
        }
    }

    public function children()
    {
        $this->authorizePhotoPrinting();

        $children = Child::query()
            ->whereHas('activities.media', function ($query) {
                $query->where('media_type', 'photo');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $children]);
    }

    public function photos(Request $request)
    {
        $this->authorizePhotoPrinting();

        $validated = $request->validate([
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:40'],
        ]);

        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;
        $query = ActivityMedia::query()
            ->where('media_type', 'photo')
            ->whereHas('activity', function ($activityQuery) use (
                $validated,
                $dateFrom,
                $dateTo
            ) {
                $activityQuery->whereHas('children', function ($childQuery) use ($validated) {
                    $childQuery->where('children.id', $validated['child_id']);
                });

                if ($dateFrom || $dateTo) {
                    $activityQuery->where(function ($dateQuery) use ($dateFrom, $dateTo) {
                        $dateQuery->where(function ($eventDateQuery) use ($dateFrom, $dateTo) {
                            $eventDateQuery->whereNotNull('therapy_date');

                            if ($dateFrom) {
                                $eventDateQuery->whereDate('therapy_date', '>=', $dateFrom);
                            }

                            if ($dateTo) {
                                $eventDateQuery->whereDate('therapy_date', '<=', $dateTo);
                            }
                        })->orWhere(function ($postedDateQuery) use ($dateFrom, $dateTo) {
                            $postedDateQuery->whereNull('therapy_date');

                            if ($dateFrom) {
                                $postedDateQuery->whereDate('created_at', '>=', $dateFrom);
                            }

                            if ($dateTo) {
                                $postedDateQuery->whereDate('created_at', '<=', $dateTo);
                            }
                        });
                    });
                }

            })
            ->with([
                'activity:id,therapy_date,created_at,program_category_id,activity_content_type_id',
                'activity.programCategory:id,name',
                'activity.contentType:id,name',
            ])
            ->orderByDesc('activity_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        $perPage = min((int) ($validated['per_page'] ?? 20), 40);
        $photos = $query->paginate($perPage);

        $photos->through(function (ActivityMedia $photo) {
            $activity = $photo->activity;

            return [
                'id' => $photo->id,
                'activity_id' => $photo->activity_id,
                'file_path' => $photo->file_path,
                'mime_type' => $photo->mime_type,
                'sort_order' => $photo->sort_order,
                'activity' => [
                    'id' => $activity?->id,
                    'date' => $activity?->therapy_date
                        ?: $activity?->created_at?->toDateString(),
                    'program_category' => $activity?->programCategory?->name,
                    'content_type' => $activity?->contentType?->name,
                ],
            ];
        });

        return response()->json($photos);
    }

    public function downloadPdf(Request $request)
    {
        $this->authorizePhotoPrinting();

        $validated = $request->validate([
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'photo_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHOTOS],
            'photo_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $photoIds = array_map('intval', $validated['photo_ids']);
        $photosById = ActivityMedia::query()
            ->whereIn('id', $photoIds)
            ->where('media_type', 'photo')
            ->whereHas('activity.children', function ($query) use ($validated) {
                $query->where('children.id', $validated['child_id']);
            })
            ->get()
            ->keyBy('id');

        if ($photosById->count() !== count($photoIds)) {
            throw ValidationException::withMessages([
                'photo_ids' => 'One or more selected photos are not available for this child.',
            ]);
        }

        $disk = Storage::disk(config('filesystems.default'));
        $images = [];

        foreach ($photoIds as $photoId) {
            $photo = $photosById->get($photoId);

            if (! $photo || ! $disk->exists($photo->file_path)) {
                throw ValidationException::withMessages([
                    'photo_ids' => 'One or more selected photo files are no longer available.',
                ]);
            }

            $contents = $disk->get($photo->file_path);
            $imageInfo = @getimagesizefromstring($contents);
            $mimeType = $imageInfo['mime'] ?? $photo->mime_type;

            if (! is_string($mimeType) || ! str_starts_with($mimeType, 'image/')) {
                throw ValidationException::withMessages([
                    'photo_ids' => 'One or more selected files are not supported image files.',
                ]);
            }

            $images[] = [
                'data_uri' => 'data:'.$mimeType.';base64,'.base64_encode($contents),
            ];
        }

        $pages = array_chunk($images, 4);

        return Pdf::loadView('pdf.activity-photo-print', [
            'pages' => $pages,
        ])
            ->setPaper('a4', 'portrait')
            ->download('activity-photos.pdf');
    }
}
