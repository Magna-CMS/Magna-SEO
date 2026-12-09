<?php

declare(strict_types=1);

namespace Magna\Seo\Tests\Feature;

use DateTimeImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Magna\Seo\Contracts\ProvidesFeeds;
use Magna\Seo\Contracts\SeoSubjectSource;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Events\SubjectChanged;
use Magna\Seo\Llms\LlmsTxtGenerator;
use Magna\Seo\Registry\SeoSourceRegistry;
use Magna\Seo\Settings\SeoSettings;
use Magna\Seo\Subjects\SeoSubject;
use Magna\Testing\PluginTestCase;

/**
 * Content outside core entries (blog posts) reaches IndexNow and the generated
 * files through SEO's own SubjectChanged event; a source's feeds reach
 * llms.txt.
 */
final class SubjectChangedTest extends PluginTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePlugin('magna-cms/seo');
        Cache::flush();
    }

    public function test_a_changed_subject_is_submitted_to_indexnow_once_opted_in(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);

        event(new SubjectChanged('https://site.test/blog/ignored', 'test'));
        Http::assertNothingSent();

        $settings = SeoSettings::get();
        $settings->indexnow_auto_submit = true;
        $settings->save();

        event(new SubjectChanged('https://site.test/blog/hello', 'test'));

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'indexnow.org')
            && in_array('https://site.test/blog/hello', (array) $request['urlList'], true));
    }

    public function test_a_changed_subject_drops_the_cached_llms_txt(): void
    {
        $llms = $this->app->make(LlmsTxtGenerator::class);
        $llms->index();
        $this->assertTrue(Cache::has('seo:llms:txt'));

        event(new SubjectChanged('https://site.test/blog/hello'));

        $this->assertFalse(Cache::has('seo:llms:txt'));
    }

    public function test_llms_txt_lists_a_sources_feeds_in_its_section(): void
    {
        $this->app->make(SeoSourceRegistry::class)->register(new class implements ProvidesFeeds, SeoSubjectSource
        {
            public function handle(): string
            {
                return 'journal';
            }

            public function label(): string
            {
                return 'Journal';
            }

            public function resolve(string $id): ?SeoSubject
            {
                return null;
            }

            public function chunk(callable $callback, int $size = 500): void
            {
                $callback([new SeoSubject(
                    key: 'journal:1', type: SubjectType::Article, url: 'https://site.test/journal/one',
                    title: 'One', locale: 'en', indexable: true, updatedAt: new DateTimeImmutable, excerpt: 'First entry.',
                )]);
            }

            public function modelClass(): ?string
            {
                return null;
            }

            public function feeds(): array
            {
                return [['title' => 'Journal RSS feed', 'url' => 'https://site.test/journal/feed.xml']];
            }
        });

        $text = $this->app->make(LlmsTxtGenerator::class)->index();

        $this->assertStringContainsString(
            "## Journal\n\n- [One](https://site.test/journal/one): First entry.\n- [Journal RSS feed](https://site.test/journal/feed.xml)\n",
            $text,
        );
    }
}
