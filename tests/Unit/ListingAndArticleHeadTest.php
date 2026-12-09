<?php

declare(strict_types=1);

namespace Magna\Seo\Tests\Unit;

use DateTimeImmutable;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Head\HeadHtmlRenderer;
use Magna\Seo\Head\HeadPayload;
use Magna\Seo\Meta\IndexabilityPolicy;
use Magna\Seo\Meta\MetaResolver;
use Magna\Seo\Meta\TemplateEngine;
use Magna\Seo\Schema\Nodes\ArticleNodeFactory;
use Magna\Seo\Schema\Nodes\BlogNodeFactory;
use Magna\Seo\Schema\Nodes\IdentityNodeFactory;
use Magna\Seo\Schema\Nodes\WebPageNodeFactory;
use Magna\Seo\Schema\SchemaGraphBuilder;
use Magna\Seo\Settings\SeoSettings;
use Magna\Seo\Subjects\SeoAuthor;
use Magna\Seo\Subjects\SeoSubject;
use PHPUnit\Framework\TestCase;

/**
 * What a content source's raw extras turn into: an article's author, section,
 * keywords and series; a listing's CollectionPage / Blog nodes, rel prev/next
 * and RSS alternate.
 */
final class ListingAndArticleHeadTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $raw
     */
    private function subject(SubjectType $type, array $raw = [], ?SeoAuthor $author = null): SeoSubject
    {
        return new SeoSubject(
            key: 'k',
            type: $type,
            url: 'https://site.test/blog?page=2',
            title: 'Listing',
            locale: 'en',
            indexable: true,
            updatedAt: new DateTimeImmutable('2026-12-01T00:00:00+00:00'),
            publishedAt: new DateTimeImmutable('2026-11-30T00:00:00+00:00'),
            author: $author,
            raw: $raw,
        );
    }

    private function settings(): SeoSettings
    {
        $settings = new SeoSettings;
        $settings->organization_name = 'Acme';

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{head: HeadPayload, graph: list<array<string, mixed>>}
     */
    private function render(SubjectType $type, array $raw = [], ?SeoAuthor $author = null): array
    {
        $subject = $this->subject($type, $raw, $author);
        $settings = $this->settings();
        $head = (new MetaResolver(new TemplateEngine, new IndexabilityPolicy(true)))->resolve($subject, null, $settings);
        $graph = (new SchemaGraphBuilder([
            new IdentityNodeFactory, new WebPageNodeFactory, new ArticleNodeFactory, new BlogNodeFactory,
        ], 'https://site.test'))->build($subject, $head, $settings);

        return ['head' => $head, 'graph' => $graph['@graph'] ?? []];
    }

    /**
     * @param  list<array<string, mixed>>  $graph
     * @return array<string, mixed>|null
     */
    private function node(array $graph, string $type): ?array
    {
        foreach ($graph as $node) {
            if (($node['@type'] ?? null) === $type) {
                return $node;
            }
        }

        return null;
    }

    public function test_an_article_carries_its_author_section_keywords_and_series(): void
    {
        ['head' => $head, 'graph' => $graph] = $this->render(SubjectType::Article, [
            'article_section' => 'Guides',
            'keywords' => ['php', ' ', 'laravel'],
            'series' => ['name' => 'Getting started'],
        ], new SeoAuthor('Ada', 'https://site.test/blog/author/ada'));

        $this->assertSame('https://site.test/blog/author/ada', $head->metaProperties['article:author']);
        $this->assertSame('Guides', $head->metaProperties['article:section']);
        $this->assertSame('2026-11-30T00:00:00+00:00', $head->metaProperties['article:published_time']);

        $article = $this->node($graph, 'BlogPosting');
        $this->assertNotNull($article);
        $this->assertSame('Guides', $article['articleSection']);
        $this->assertSame('php, laravel', $article['keywords']);
        $this->assertSame(['@type' => 'CreativeWorkSeries', 'name' => 'Getting started'], $article['isPartOf']);
        $this->assertSame(['@type' => 'Person', 'name' => 'Ada', 'url' => 'https://site.test/blog/author/ada'], $article['author']);
    }

    public function test_an_author_without_a_page_is_named_instead(): void
    {
        ['head' => $head] = $this->render(SubjectType::Article, [], new SeoAuthor('Ada'));

        $this->assertSame('Ada', $head->metaProperties['article:author']);
    }

    public function test_a_listing_is_a_collection_page_with_prev_next_and_a_feed(): void
    {
        ['head' => $head, 'graph' => $graph] = $this->render(SubjectType::Archive, [
            'pagination' => ['prev' => 'https://site.test/blog', 'next' => 'javascript:alert(1)'],
            'feeds' => [['url' => 'https://site.test/blog/feed.xml', 'title' => 'Blog RSS feed']],
        ]);

        $this->assertSame('https://site.test/blog', $head->links['prev']);
        $this->assertArrayNotHasKey('next', $head->links, 'an unsafe URL never reaches an attribute');
        $this->assertSame('https://site.test/blog?page=2', $head->links['canonical']);
        $this->assertNotNull($this->node($graph, 'CollectionPage'));
        $this->assertNull($this->node($graph, 'WebPage'));
        $this->assertNull($this->node($graph, 'Blog'), 'only the front listing is a Blog');

        $html = (new HeadHtmlRenderer)->render($head);
        $this->assertStringContainsString(
            '<link rel="alternate" type="application/rss+xml" title="Blog RSS feed" href="https://site.test/blog/feed.xml">',
            $html,
        );
        $this->assertSame([['href' => 'https://site.test/blog/feed.xml', 'title' => 'Blog RSS feed', 'type' => 'application/rss+xml']], $head->toArray()['feeds'] ?? null);
    }

    public function test_the_front_listing_is_a_blog_listing_its_posts(): void
    {
        ['graph' => $graph] = $this->render(SubjectType::Archive, [
            'collection_type' => 'Blog',
            'items' => [['title' => 'First', 'url' => 'https://site.test/blog/first'], 'junk'],
        ]);

        $blog = $this->node($graph, 'Blog');
        $this->assertNotNull($blog);
        $this->assertSame('https://site.test/blog?page=2#blog', $blog['@id']);
        $this->assertSame([['@type' => 'BlogPosting', 'headline' => 'First', 'url' => 'https://site.test/blog/first']], $blog['blogPost']);
        $this->assertSame(['@id' => 'https://site.test/#identity'], $blog['publisher']);
    }

    public function test_a_payload_without_feeds_keeps_its_delivery_shape(): void
    {
        ['head' => $head] = $this->render(SubjectType::Page);

        $this->assertArrayNotHasKey('feeds', $head->toArray());
    }
}
