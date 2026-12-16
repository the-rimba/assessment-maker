<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Rimba\AssessmentMaker\Models\Assessment;
use Rimba\AssessmentMaker\Models\AssessmentAttempt;
use Rimba\MediaLibrary\Models\Media;

final class MigrateAssessmentMediaCommand extends Command
{
    protected $signature = 'assessment-maker:migrate-media {--commit : Persist changes, not a dry run}';

    protected $description = 'Convert legacy assessment image paths to Media Library UUID references.';

    public function handle(): int
    {
        $commit = (bool) $this->option('commit');
        $changed = 0;
        $failures = [];
        foreach ([Assessment::class, AssessmentAttempt::class] as $model) {
            $model::query()->orderBy('id')->chunkById(100, function ($records) use ($commit, &$changed, &$failures): void {
                foreach ($records as $record) {
                    try {
                        if ($commit) {
                            DB::transaction(function () use ($record, &$changed): void {
                                $content = $record->content ?? [];
                                $converted = $this->convert($record->schema ?? [], $content, true);
                                if ($content !== $converted) {
                                    $record->forceFill(['content' => $converted])->save();
                                    $changed++;
                                }
                            });
                        } else {
                            $content = $record->content ?? [];
                            if ($this->convert($record->schema ?? [], $content, false) !== $content) {
                                $changed++;
                            }
                        }
                    } catch (\Throwable $e) {
                        $failures[] = get_class($record).' '.$record->getKey().': '.$e->getMessage();
                    }
                }
            });
        }
        foreach ($failures as $message) {
            $this->error($message);
        }
        $this->info(($commit ? 'Converted ' : 'Would convert ').$changed.' assessment/attempt content records.');

        return $failures === [] ? self::SUCCESS : self::FAILURE;
    }

    private function convert(array $schema, array $content, bool $persist): array
    {
        foreach ($schema as $field) {
            $name = $field['data']['name'] ?? null;
            if (! is_string($name)) {
                continue;
            }
            if (($field['type'] ?? null) === 'image' && is_string($content[$name] ?? null)) {
                $content[$name] = $this->imageId($content[$name], $persist);
            }
            if (($field['type'] ?? null) !== 'questions' || ! is_array($content[$name] ?? null)) {
                continue;
            }
            foreach ($content[$name] as &$block) {
                if (is_string($block['data']['image'] ?? null)) {
                    $block['data']['image'] = $this->imageId($block['data']['image'], $persist);
                }
            }
            unset($block);
        }

        return $content;
    }

    private function imageId(string $value, bool $persist): string
    {
        if ($value === '') {
            return $value;
        }
        if (Str::isUuid($value)) {
            $media = Media::query()->find($value);
            if (! $media || $media->kind !== 'image') {
                throw new \RuntimeException('Missing or non-image media UUID '.$value);
            }

            return $value;
        }
        $disk = 'public';
        $existing = Media::query()->where('disk', $disk)->where('path', $value)->first();
        if ($existing) {
            if ($existing->kind !== 'image') {
                throw new \RuntimeException('Existing media for path is not an image: '.$value);
            }

            return (string) $existing->getKey();
        }
        if (! Storage::disk($disk)->exists($value)) {
            throw new \RuntimeException('Legacy image missing: '.$value);
        }
        $mime = Storage::disk($disk)->mimeType($value);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            throw new \RuntimeException('Legacy path is not a supported image: '.$value);
        }
        if (! $persist) {
            return '00000000-0000-4000-8000-000000000000';
        }

        return (string) Media::query()->create([
            'caption' => basename($value), 'disk' => $disk, 'path' => $value,
            'mime_type' => $mime, 'size' => Storage::disk($disk)->size($value),
        ])->getKey();
    }
}
