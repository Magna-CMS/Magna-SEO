<?php

declare(strict_types=1);

namespace Magna\Seo\Subjects;

use Magna\Seo\Contracts\SeoSubjectSource;

/**
 * A subject together with the source that produced it — what a renderer needs
 * to look up the subject's per-entity override (the source names the model
 * class, the subject the model id) without knowing either.
 */
final readonly class ResolvedSubject
{
    public function __construct(
        public SeoSubjectSource $source,
        public SeoSubject $subject,
    ) {}
}
