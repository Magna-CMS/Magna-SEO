<?php

declare(strict_types=1);

namespace Magna\Seo\Tests\Unit;

use DateTimeImmutable;
use Magna\Seo\Contracts\ResolvesSubjectsByPath;
use Magna\Seo\Contracts\SeoSubjectSource;
use Magna\Seo\Enums\SubjectType;
use Magna\Seo\Registry\SeoSourceRegistry;
use Magna\Seo\Subjects\SeoSubject;
use Magna\Seo\Tests\Support\FakeSeoSubjectSource;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

require_once dirname(__DIR__).'/Support/FakeSeoSubjectSource.php';

/**
 * SeoSourceRegistry::resolvePath — how a renderer finds the subject for a URL
 * it does not own.
 */
final class PathResolutionTest extends TestCase
{
    /**
     * A source answering one path, or throwing for every path.
     *
     * @param  array<string, string>  $paths  path => title
     */
    private function pathSource(string $handle, array $paths, bool $throws = false): SeoSubjectSource
    {
        return new class($handle, $paths, $throws) implements ResolvesSubjectsByPath, SeoSubjectSource
        {
            /** @var list<int> */
            public array $pages = [];

            /** @param array<string, string> $paths */
            public function __construct(private string $handle, private array $paths, private bool $throws) {}

            public function handle(): string
            {
                return $this->handle;
            }

            public function label(): string
            {
                return $this->handle;
            }

            public function resolve(string $id): ?SeoSubject
            {
                return null;
            }

            public function chunk(callable $callback, int $size = 500): void {}

            public function modelClass(): ?string
            {
                return null;
            }

            public function subjectForPath(string $path, int $page = 1): ?SeoSubject
            {
                if ($this->throws) {
                    throw new RuntimeException('broken');
                }
                $this->pages[] = $page;

                return isset($this->paths[$path]) ? new SeoSubject(
                    key: $this->handle.':'.$path,
                    type: SubjectType::Article,
                    url: 'https://site.test'.$path,
                    title: $this->paths[$path],
                    locale: 'en',
                    indexable: true,
                    updatedAt: new DateTimeImmutable,
                ) : null;
            }
        };
    }

    public function test_the_source_owning_the_path_answers_with_itself_attached(): void
    {
        $registry = new SeoSourceRegistry(new NullLogger);
        $registry->register(new FakeSeoSubjectSource('pages'));
        $registry->register($this->pathSource('news', ['/news/hello' => 'Hello']));
        $blog = $this->pathSource('blog', ['/blog/hello' => 'Blog hello']);
        $registry->register($blog);

        $resolved = $registry->resolvePath('/blog/hello', 3);

        $this->assertNotNull($resolved);
        $this->assertSame($blog, $resolved->source);
        $this->assertSame('Blog hello', $resolved->subject->title);
        $this->assertSame([3], $blog->pages);
        $this->assertNull($registry->resolvePath('/nobody/claims/this'));
    }

    public function test_a_broken_source_is_skipped_not_fatal(): void
    {
        $registry = new SeoSourceRegistry(new NullLogger);
        $registry->register($this->pathSource('aaa', [], throws: true));
        $registry->register($this->pathSource('bbb', ['/x' => 'X']));

        $this->assertSame('X', $registry->resolvePath('/x')?->subject->title);
    }
}
