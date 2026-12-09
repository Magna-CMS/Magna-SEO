<?php

declare(strict_types=1);

namespace Magna\Seo\Support;

use Magna\Seo\Contracts\SeoSubjectSource;
use Magna\Seo\Models\SeoMeta;
use Magna\Seo\Subjects\SeoSubject;

/**
 * Walks a source's subjects together with each one's stored override, loading
 * the overrides once per chunk rather than once per subject. The content list,
 * keyword coverage and link suggestions all read a source this way.
 */
final class SubjectOverrides
{
    public function __construct(private readonly SeoMetaRepository $meta) {}

    /**
     * @param  callable(SeoSubject): bool  $keep  which subjects to visit at all
     * @param  callable(SeoSubject, SeoMeta|null): void  $visit
     */
    public function each(SeoSubjectSource $source, callable $keep, callable $visit): void
    {
        $modelClass = $source->modelClass();

        $source->chunk(function (array $batch) use ($keep, $visit, $modelClass): void {
            $subjects = array_values(array_filter($batch, $keep));
            $overrides = $this->overridesFor($subjects, $modelClass);

            foreach ($subjects as $subject) {
                $visit($subject, $modelClass !== null && $subject->modelId !== null
                    ? ($overrides[$this->meta->key($modelClass, $subject->modelId)] ?? null)
                    : null);
            }
        });
    }

    /**
     * The subjects an editor has not pushed out of the index with a per-entity
     * noindex override. Overrides are read for the whole list in one bulk read;
     * a subject with no model id has no override and stays.
     *
     * @param  list<SeoSubject>  $subjects
     * @param  class-string|null  $modelClass
     * @return list<SeoSubject>
     */
    public function withoutNoindex(array $subjects, ?string $modelClass): array
    {
        $overrides = $this->overridesFor($subjects, $modelClass);

        if ($overrides === [] || $modelClass === null) {
            return $subjects;
        }

        return array_values(array_filter($subjects, function (SeoSubject $subject) use ($overrides, $modelClass): bool {
            if ($subject->modelId === null || $subject->modelId === '') {
                return true;
            }

            $override = $overrides[$this->meta->key($modelClass, $subject->modelId)] ?? null;

            return $override === null || (bool) $override->getAttribute('robots_index') !== false;
        }));
    }

    /**
     * @param  list<SeoSubject>  $subjects
     * @param  class-string|null  $modelClass
     * @return array<string, SeoMeta>
     */
    private function overridesFor(array $subjects, ?string $modelClass): array
    {
        if ($modelClass === null) {
            return [];
        }

        $pairs = [];
        foreach ($subjects as $subject) {
            if ($subject->modelId !== null && $subject->modelId !== '') {
                $pairs[] = [$modelClass, $subject->modelId];
            }
        }

        return $pairs === [] ? [] : $this->meta->forMany($pairs);
    }
}
