<?php

declare(strict_types=1);

namespace Magna\Seo\Schema\Nodes;

use Magna\Seo\Contracts\SchemaNodeFactory;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Schema\SchemaContext;

/**
 * A Blog node for a blog's front listing: an archive subject whose source marks
 * it `raw['collection_type'] = 'Blog'`. It names the blog, points at the page it
 * lives on, credits the site identity as publisher and lists the posts on the
 * page by URL (`raw['items']`), so the graph says "this site has a blog, and
 * these are its posts" rather than only "here is a page of links".
 *
 * Every other subject — including category and tag listings, which the WebPage
 * factory already types as CollectionPage — gets nothing from this factory.
 */
final class BlogNodeFactory implements SchemaNodeFactory
{
    /** How many posts are listed by reference; a page of a listing is never longer. */
    private const MAX_ITEMS = 50;

    public function make(SchemaContext $context): array
    {
        $subject = $context->subject;

        if ($subject->type !== SubjectType::Archive || ($subject->raw['collection_type'] ?? null) !== 'Blog') {
            return [];
        }

        $node = ['@type' => 'Blog'];

        if ($context->canonical !== null) {
            $node['@id'] = $context->canonical.'#blog';
            $node['url'] = $context->canonical;
        }

        $node['name'] = $subject->title;
        $node['inLanguage'] = $subject->locale;

        if ($context->description !== null) {
            $node['description'] = $context->description;
        }

        if ($context->webPageId !== null) {
            $node['mainEntityOfPage'] = ['@id' => $context->webPageId];
        }

        if ($context->hasIdentity) {
            $node['publisher'] = ['@id' => $context->identityId];
        }

        $posts = $this->posts($subject->raw['items'] ?? null);
        if ($posts !== []) {
            $node['blogPost'] = $posts;
        }

        return [$node];
    }

    /**
     * @return list<array{'@type': string, headline: string, url: string}>
     */
    private function posts(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $posts = [];
        foreach ($items as $item) {
            if (! is_array($item) || ! is_string($item['url'] ?? null) || ! is_string($item['title'] ?? null)) {
                continue;
            }

            $posts[] = ['@type' => 'BlogPosting', 'headline' => $item['title'], 'url' => $item['url']];

            if (count($posts) >= self::MAX_ITEMS) {
                break;
            }
        }

        return $posts;
    }
}
