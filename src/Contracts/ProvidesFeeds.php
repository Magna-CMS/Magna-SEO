<?php

declare(strict_types=1);

namespace Magna\Seo\Contracts;

/**
 * An optional companion to {@see SeoSubjectSource} for a source that publishes
 * syndication feeds (RSS, Atom). The feeds are listed in llms.txt under the
 * source's own section, so a reader of the index finds the machine-readable
 * stream of that content as well as its pages.
 */
interface ProvidesFeeds
{
    /**
     * @return list<array{title: string, url: string}> Absolute feed URLs.
     */
    public function feeds(): array;
}
